<?php
/**
 * REST API class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_REST_API {
    
    private static $instance = null;
    private $namespace = 'students/v1';
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('rest_api_init', array($this, 'register_routes'));
    }
    
    public function register_routes() {
        // Students endpoints
        register_rest_route($this->namespace, '/students', array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array($this, 'get_students'),
                'permission_callback' => array($this, 'check_view_permission'),
                'args' => $this->get_students_args()
            ),
            array(
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => array($this, 'create_student'),
                'permission_callback' => array($this, 'check_edit_permission'),
                'args' => $this->get_student_schema()
            )
        ));
        
        register_rest_route($this->namespace, '/students/(?P<id>\d+)', array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array($this, 'get_student'),
                'permission_callback' => array($this, 'check_view_permission'),
                'args' => array(
                    'id' => array(
                        'validate_callback' => function($param, $request, $key) {
                            return is_numeric($param);
                        }
                    )
                )
            ),
            array(
                'methods' => WP_REST_Server::EDITABLE,
                'callback' => array($this, 'update_student'),
                'permission_callback' => array($this, 'check_edit_permission'),
                'args' => $this->get_student_schema()
            ),
            array(
                'methods' => WP_REST_Server::DELETABLE,
                'callback' => array($this, 'delete_student'),
                'permission_callback' => array($this, 'check_delete_permission'),
                'args' => array(
                    'id' => array(
                        'validate_callback' => function($param, $request, $key) {
                            return is_numeric($param);
                        }
                    )
                )
            )
        ));
        
        // Student hours endpoints
        register_rest_route($this->namespace, '/students/(?P<id>\d+)/hours', array(
            array(
                'methods' => WP_REST_Server::READABLE,
                'callback' => array($this, 'get_student_hours'),
                'permission_callback' => array($this, 'check_view_permission'),
                'args' => $this->get_hours_args()
            ),
            array(
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => array($this, 'create_student_hour'),
                'permission_callback' => array($this, 'check_edit_permission'),
                'args' => $this->get_hour_schema()
            )
        ));
        
        register_rest_route($this->namespace, '/students/(?P<student_id>\d+)/hours/(?P<id>\d+)', array(
            array(
                'methods' => WP_REST_Server::EDITABLE,
                'callback' => array($this, 'update_student_hour'),
                'permission_callback' => array($this, 'check_edit_permission'),
                'args' => $this->get_hour_schema()
            ),
            array(
                'methods' => WP_REST_Server::DELETABLE,
                'callback' => array($this, 'delete_student_hour'),
                'permission_callback' => array($this, 'check_edit_permission')
            )
        ));
        
        // FluentCRM search endpoint
        register_rest_route($this->namespace, '/crm-search', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array($this, 'search_crm_contacts'),
            'permission_callback' => array($this, 'check_edit_permission'),
            'args' => array(
                'q' => array(
                    'required' => true,
                    'type' => 'string',
                    'sanitize_callback' => 'sanitize_text_field'
                )
            )
        ));
        
        // Import endpoints
        register_rest_route($this->namespace, '/import/(?P<type>hours|exams|seminars)', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array($this, 'import_csv'),
            'permission_callback' => array($this, 'check_import_permission'),
            'args' => array(
                'type' => array(
                    'required' => true,
                    'enum' => array('hours', 'exams', 'seminars')
                )
            )
        ));
    }
    
    public function get_students($request) {
        $args = array(
            'per_page' => $request->get_param('per_page') ?: 20,
            'page' => $request->get_param('page') ?: 1,
            'search' => $request->get_param('search') ?: '',
            'status' => $request->get_param('status') ?: '',
            'orderby' => $request->get_param('orderby') ?: 'created_at',
            'order' => $request->get_param('order') ?: 'DESC'
        );
        
        $students = Student_Manager_Database::get_students($args);
        $total = Student_Manager_Database::count_students($args);
        
        $data = array();
        foreach ($students as $student) {
            $data[] = $this->prepare_student_for_response($student);
        }
        
        $response = rest_ensure_response($data);
        $response->header('X-WP-Total', $total);
        $response->header('X-WP-TotalPages', ceil($total / $args['per_page']));
        
        return $response;
    }
    
    public function get_student($request) {
        $id = $request->get_param('id');
        $student = Student_Manager_Database::get_student($id);
        
        if (!$student) {
            return new WP_Error('student_not_found', __('Student not found.', 'student-manager'), array('status' => 404));
        }
        
        return rest_ensure_response($this->prepare_student_for_response($student));
    }
    
    public function create_student($request) {
        $data = $this->prepare_student_for_database($request);
        
        // Validate that at least one identifier is provided (more flexible)
        if (empty($data['user_id']) && empty($data['subscriber_id']) && empty($data['email']) && empty($data['internal_code']) && empty($data['full_name']) && empty($data['first_name'])) {
            return new WP_Error('missing_required_field', __('At least one identifier (WordPress user, FluentCRM contact, email, internal code, or name) is required.', 'student-manager'), array('status' => 400));
        }
        
        $student_id = Student_Manager_Database::save_student($data);
        
        if (!$student_id) {
            return new WP_Error('create_failed', __('Failed to create student.', 'student-manager'), array('status' => 500));
        }
        
        // Log the action
        Student_Manager_Audit_Logger::log('student', $student_id, 'create', $data);
        
        $student = Student_Manager_Database::get_student($student_id);
        return rest_ensure_response($this->prepare_student_for_response($student));
    }
    
    public function update_student($request) {
        $id = $request->get_param('id');
        $student = Student_Manager_Database::get_student($id);
        
        if (!$student) {
            return new WP_Error('student_not_found', __('Student not found.', 'student-manager'), array('status' => 404));
        }
        
        $data = $this->prepare_student_for_database($request);
        $data['id'] = $id;
        
        $result = Student_Manager_Database::save_student($data);
        
        if (!$result) {
            return new WP_Error('update_failed', __('Failed to update student.', 'student-manager'), array('status' => 500));
        }
        
        // Log the action
        Student_Manager_Audit_Logger::log('student', $id, 'update', $data);
        
        $updated_student = Student_Manager_Database::get_student($id);
        return rest_ensure_response($this->prepare_student_for_response($updated_student));
    }
    
    public function delete_student($request) {
        $id = $request->get_param('id');
        $student = Student_Manager_Database::get_student($id);
        
        if (!$student) {
            return new WP_Error('student_not_found', __('Student not found.', 'student-manager'), array('status' => 404));
        }
        
        $result = Student_Manager_Database::delete_student($id);
        
        if (!$result) {
            return new WP_Error('delete_failed', __('Failed to delete student.', 'student-manager'), array('status' => 500));
        }
        
        // Log the action
        Student_Manager_Audit_Logger::log('student', $id, 'delete');
        
        return rest_ensure_response(array('deleted' => true));
    }
    
    public function get_student_hours($request) {
        $student_id = $request->get_param('id');
        $student = Student_Manager_Database::get_student($student_id);
        
        if (!$student) {
            return new WP_Error('student_not_found', __('Student not found.', 'student-manager'), array('status' => 404));
        }
        
        $args = array(
            'per_page' => $request->get_param('per_page') ?: 50,
            'page' => $request->get_param('page') ?: 1,
            'date_from' => $request->get_param('date_from') ?: '',
            'date_to' => $request->get_param('date_to') ?: '',
            'type' => $request->get_param('type') ?: ''
        );
        
        $hours = Student_Manager_Database::get_student_hours($student_id, $args);
        
        return rest_ensure_response($hours);
    }
    
    public function search_crm_contacts($request) {
        $search = $request->get_param('q');
        $results = Student_Manager_FluentCRM_Integration::search_contacts($search);
        
        return rest_ensure_response($results);
    }
    
    public function import_csv($request) {
        $type = $request->get_param('type');
        
        // This will be implemented in the CSV importer class
        $result = Student_Manager_CSV_Importer::process_import($type, $request);
        
        if (is_wp_error($result)) {
            return $result;
        }
        
        return rest_ensure_response($result);
    }
    
    private function prepare_student_for_response($student) {
        $user = $student->user_id ? get_user_by('id', $student->user_id) : null;
        
        return array(
            'id' => (int) $student->id,
            'user_id' => $student->user_id ? (int) $student->user_id : null,
            'subscriber_id' => $student->subscriber_id ? (int) $student->subscriber_id : null,
            'internal_code' => $student->internal_code,
            'status' => $student->status,
            'total_hours' => (float) $student->total_hours,
            'name' => $user ? ($user->display_name ?: ($user->first_name . ' ' . $user->last_name)) : ($student->full_name ?: trim($student->first_name . ' ' . $student->last_name) ?: ($student->internal_code ?: __('Unknown', 'student-manager'))),
            'email' => $user ? $user->user_email : '',
            'created_at' => $student->created_at,
            'updated_at' => $student->updated_at
        );
    }
    
    private function prepare_student_for_database($request) {
        $data = array();
        
        $fields = array('user_id', 'subscriber_id', 'internal_code', 'status');
        
        foreach ($fields as $field) {
            if ($request->has_param($field)) {
                $value = $request->get_param($field);
                if (in_array($field, array('user_id', 'subscriber_id')) && $value) {
                    $data[$field] = (int) $value;
                } else {
                    $data[$field] = sanitize_text_field($value);
                }
            }
        }
        
        return $data;
    }
    
    private function get_students_args() {
        return array(
            'per_page' => array(
                'type' => 'integer',
                'minimum' => 1,
                'maximum' => 100,
                'default' => 20
            ),
            'page' => array(
                'type' => 'integer',
                'minimum' => 1,
                'default' => 1
            ),
            'search' => array(
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field'
            ),
            'status' => array(
                'type' => 'string',
                'enum' => array('active', 'archived', 'suspended')
            ),
            'orderby' => array(
                'type' => 'string',
                'enum' => array('id', 'created_at', 'updated_at', 'total_hours'),
                'default' => 'created_at'
            ),
            'order' => array(
                'type' => 'string',
                'enum' => array('ASC', 'DESC'),
                'default' => 'DESC'
            )
        );
    }
    
    private function get_student_schema() {
        return array(
            'user_id' => array(
                'type' => 'integer',
                'minimum' => 1
            ),
            'subscriber_id' => array(
                'type' => 'integer',
                'minimum' => 1
            ),
            'internal_code' => array(
                'type' => 'string',
                'maxLength' => 64,
                'sanitize_callback' => 'sanitize_text_field'
            ),
            'status' => array(
                'type' => 'string',
                'enum' => array('active', 'archived', 'suspended'),
                'default' => 'active'
            )
        );
    }
    
    private function get_hours_args() {
        return array(
            'per_page' => array(
                'type' => 'integer',
                'minimum' => 1,
                'maximum' => 100,
                'default' => 50
            ),
            'page' => array(
                'type' => 'integer',
                'minimum' => 1,
                'default' => 1
            ),
            'date_from' => array(
                'type' => 'string',
                'format' => 'date'
            ),
            'date_to' => array(
                'type' => 'string',
                'format' => 'date'
            ),
            'type' => array(
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field'
            )
        );
    }
    
    private function get_hour_schema() {
        return array(
            'date' => array(
                'type' => 'string',
                'format' => 'date',
                'required' => true
            ),
            'type' => array(
                'type' => 'string',
                'required' => true,
                'sanitize_callback' => 'sanitize_text_field'
            ),
            'practice_minutes' => array(
                'type' => 'integer',
                'minimum' => 0,
                'required' => false
            ),
            'note' => array(
                'type' => 'string',
                'sanitize_callback' => 'sanitize_textarea_field'
            )
        );
    }
    
    public function check_view_permission($request) {
        return Student_Manager_Capabilities::current_user_can_view_reports();
    }
    
    public function check_edit_permission($request) {
        return Student_Manager_Capabilities::current_user_can_edit_students();
    }
    
    public function check_delete_permission($request) {
        return Student_Manager_Capabilities::current_user_can_delete_students();
    }
    
    public function check_import_permission($request) {
        return Student_Manager_Capabilities::current_user_can_import_students();
    }
}
