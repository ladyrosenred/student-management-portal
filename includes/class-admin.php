<?php
/**
 * Admin interface class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_Admin {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_notices', array($this, 'show_update_notice'));
        add_action('wp_ajax_dismiss_update_notice', array($this, 'ajax_dismiss_update_notice'));
        add_action('wp_ajax_student_search_users', array($this, 'ajax_search_users'));
        add_action('wp_ajax_student_search_crm', array($this, 'ajax_search_crm'));
        add_action('wp_ajax_save_student', array($this, 'ajax_save_student'));
        add_action('wp_ajax_delete_student', array($this, 'ajax_delete_student'));
        add_action('wp_ajax_generate_report', array($this, 'ajax_generate_report'));
        add_action('wp_ajax_save_settings', array($this, 'ajax_save_settings'));
        add_action('wp_ajax_save_hours', array($this, 'ajax_save_hours'));
        add_action('wp_ajax_delete_hours', array($this, 'ajax_delete_hours'));
        add_action('wp_ajax_save_exam', array($this, 'ajax_save_exam'));
        add_action('wp_ajax_delete_exam', array($this, 'ajax_delete_exam'));
        add_action('wp_ajax_save_seminar', array($this, 'ajax_save_seminar'));
        add_action('wp_ajax_delete_seminar', array($this, 'ajax_delete_seminar'));
        add_action('wp_ajax_save_tuition_fee', array($this, 'ajax_save_tuition_fee'));
        add_action('wp_ajax_delete_tuition_fee', array($this, 'ajax_delete_tuition_fee'));
        add_action('wp_ajax_get_parent_fees', array($this, 'ajax_get_parent_fees'));
        add_action('wp_ajax_save_exam_type', array($this, 'ajax_save_exam_type'));
        add_action('wp_ajax_delete_exam_type', array($this, 'ajax_delete_exam_type'));
        add_action('wp_ajax_save_display_options', array($this, 'ajax_save_display_options'));
        add_action('wp_ajax_reset_display_options', array($this, 'ajax_reset_display_options'));
        
        // AJAX handlers for dynamic table updates
        add_action('wp_ajax_get_student_hours', array($this, 'ajax_get_student_hours'));
        add_action('wp_ajax_get_student_exams', array($this, 'ajax_get_student_exams'));
        add_action('wp_ajax_get_student_seminars', array($this, 'ajax_get_student_seminars'));
        add_action('wp_ajax_get_student_tuition_fees', array($this, 'ajax_get_student_tuition_fees'));
        
        // Global seminars AJAX handlers
        add_action('wp_ajax_get_global_seminars', array($this, 'ajax_get_global_seminars'));
        add_action('wp_ajax_save_global_seminar', array($this, 'ajax_save_global_seminar'));
        add_action('wp_ajax_delete_global_seminar', array($this, 'ajax_delete_global_seminar'));
        add_action('wp_ajax_get_seminar_participants', array($this, 'ajax_get_seminar_participants'));
        add_action('wp_ajax_assign_seminar_to_students', array($this, 'ajax_assign_seminar_to_students'));
        add_action('wp_ajax_get_available_students', array($this, 'ajax_get_available_students'));
        add_action('wp_ajax_search_students', array($this, 'ajax_search_students'));
        add_action('wp_ajax_bulk_update_participated', array($this, 'ajax_bulk_update_participated'));
        add_action('wp_ajax_update_seminar_field', array($this, 'ajax_update_seminar_field'));
        add_action('wp_ajax_remove_seminar_participant', array($this, 'ajax_remove_seminar_participant'));
    }
    
    public function add_admin_menu() {
        if (!Student_Manager_Capabilities::current_user_can_view_reports()) {
            return;
        }
        
        add_menu_page(
            __('Students', 'student-manager'),
            __('Students', 'student-manager'),
            'view_student_reports',
            'student-manager',
            array($this, 'students_page'),
            'dashicons-admin-users',
            30
        );
        
        add_submenu_page(
            'student-manager',
            __('All Students', 'student-manager'),
            __('All Students', 'student-manager'),
            'view_student_reports',
            'student-manager',
            array($this, 'students_page')
        );
        
        if (Student_Manager_Capabilities::current_user_can_edit_students()) {
            add_submenu_page(
                'student-manager',
                __('Add New Student', 'student-manager'),
                __('Add New Student', 'student-manager'),
                'edit_students',
                'student-manager-add',
                array($this, 'add_student_page')
            );
        }
        
        if (Student_Manager_Capabilities::current_user_can_import_students()) {
            add_submenu_page(
                'student-manager',
                __('Import CSV', 'student-manager'),
                __('Import CSV', 'student-manager'),
                'import_students',
                'student-manager-import',
                array($this, 'import_page')
            );
        }
        
        if (Student_Manager_Capabilities::current_user_can_view_reports()) {
            add_submenu_page(
                'student-manager',
                __('Reports', 'student-manager'),
                __('Reports', 'student-manager'),
                'view_student_reports',
                'student-manager-reports',
                array($this, 'reports_page')
            );
        }
        
        // Global Seminars menu
        if (Student_Manager_Capabilities::current_user_can_edit_students()) {
            add_submenu_page(
                'student-manager',
                __('Seminars', 'student-manager'),
                __('Seminars', 'student-manager'),
                'edit_students',
                'student-manager-global-seminars',
                array($this, 'global_seminars_page')
            );
        }
        
        if (current_user_can('manage_options')) {
            add_submenu_page(
                'student-manager',
                __('Settings', 'student-manager'),
                __('Settings', 'student-manager'),
                'manage_options',
                'student-manager-settings',
                array($this, 'settings_page')
            );
        }
    }
    
    public function enqueue_scripts($hook) {
        if (strpos($hook, 'student-manager') === false) {
            return;
        }
        
        wp_enqueue_script('jquery');
        wp_enqueue_script('jquery-ui-datepicker');
        wp_enqueue_script('select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', array('jquery'), '4.1.0', true);
        
        wp_enqueue_style('jquery-ui-datepicker', 'https://code.jquery.com/ui/1.12.1/themes/ui-lightness/jquery-ui.css');
        wp_enqueue_style('select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css', array(), '4.1.0');
        wp_enqueue_style('tailwindcss', 'https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css', array(), '2.2.19');
        
        wp_enqueue_script(
            'student-manager-admin',
            STUDENT_MANAGER_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery', 'select2'),
            STUDENT_MANAGER_VERSION,
            true
        );
        
        wp_enqueue_style(
            'student-manager-admin',
            STUDENT_MANAGER_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            STUDENT_MANAGER_VERSION
        );
        
        wp_enqueue_style(
            'student-manager-modal',
            STUDENT_MANAGER_PLUGIN_URL . 'assets/css/modal.css',
            array(),
            STUDENT_MANAGER_VERSION
        );
        
        wp_localize_script('student-manager-admin', 'studentManager', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('student_manager_nonce'),
            'strings' => array(
                'confirmDelete' => __('Are you sure you want to delete this student?', 'student-manager'),
                'searchUsers' => __('Search users...', 'student-manager'),
                'searchCRM' => __('Search FluentCRM contacts...', 'student-manager'),
                'errorOccurred' => __('An error occurred', 'student-manager'),
                'previewFailed' => __('Preview failed', 'student-manager'),
                'importFailed' => __('Import failed', 'student-manager'),
                'confirmImport' => __('Are you sure you want to import this data?', 'student-manager')
            )
        ));
    }
    
    public function students_page() {
        $action = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : 'list';
        $student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;
        
        switch ($action) {
            case 'edit':
                if ($student_id && Student_Manager_Capabilities::current_user_can_edit_students()) {
                    $this->edit_student_page($student_id);
                } else {
                    $this->students_list_page();
                }
                break;
            case 'view':
                if ($student_id) {
                    $this->view_student_page($student_id);
                } else {
                    $this->students_list_page();
                }
                break;
            default:
                $this->students_list_page();
                break;
        }
    }
    
    private function students_list_page() {
        $per_page = 20;
        $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
        $status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
        $orderby = isset($_GET['orderby']) ? sanitize_text_field($_GET['orderby']) : 'created_at';
        $order = isset($_GET['order']) ? sanitize_text_field($_GET['order']) : 'DESC';
        
        // Validate orderby values
        $allowed_orderby = array('full_name', 'email', 'status', 'created_at', 'updated_at');
        if (!in_array($orderby, $allowed_orderby)) {
            $orderby = 'created_at';
        }
        
        // Validate order values
        $order = strtoupper($order);
        if (!in_array($order, array('ASC', 'DESC'))) {
            $order = 'DESC';
        }
        
        $args = array(
            'per_page' => $per_page,
            'page' => $current_page,
            'search' => $search,
            'status' => $status,
            'orderby' => $orderby,
            'order' => $order
        );
        
        $students = Student_Manager_Database::get_students($args);
        $total_students = Student_Manager_Database::count_students($args);
        $total_pages = ceil($total_students / $per_page);
        
        include STUDENT_MANAGER_PLUGIN_DIR . 'templates/admin/students-list.php';
    }
    
    private function edit_student_page($student_id) {
        $student = Student_Manager_Database::get_student($student_id);
        if (!$student) {
            wp_die(__('Student not found.', 'student-manager'));
        }
        
        include STUDENT_MANAGER_PLUGIN_DIR . 'templates/admin/student-form.php';
    }
    
    private function view_student_page($student_id) {
        $student = Student_Manager_Database::get_student($student_id);
        if (!$student) {
            wp_die(__('Student not found.', 'student-manager'));
        }
        
        // Get related data
        $hours = Student_Manager_Database::get_student_hours($student_id);
        $courses = Student_Manager_Courses::get_all_courses();
        
        include STUDENT_MANAGER_PLUGIN_DIR . 'templates/admin/student-view.php';
    }
    
    public function add_student_page() {
        if (!Student_Manager_Capabilities::current_user_can_edit_students()) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        
        $student = null;
        include STUDENT_MANAGER_PLUGIN_DIR . 'templates/admin/student-form.php';
    }
    
    public function import_page() {
        if (!Student_Manager_Capabilities::current_user_can_import_students()) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        
        include STUDENT_MANAGER_PLUGIN_DIR . 'templates/admin/import.php';
    }
    
    public function reports_page() {
        if (!Student_Manager_Capabilities::current_user_can_view_reports()) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        
        include STUDENT_MANAGER_PLUGIN_DIR . 'templates/admin/reports.php';
    }
    
    public function ajax_search_users() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        $search = sanitize_text_field($_POST['search']);
        
        $users = get_users(array(
            'search' => '*' . $search . '*',
            'search_columns' => array('display_name', 'user_email'),
            'number' => 20
        ));
        
        $results = array();
        foreach ($users as $user) {
            $results[] = array(
                'id' => $user->ID,
                'text' => $user->display_name . ' (' . $user->user_email . ')'
            );
        }
        
        wp_send_json_success($results);
    }
    
    public function ajax_search_crm() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        $search = sanitize_text_field($_POST['search']);
        
        // This will be implemented in the FluentCRM integration class
        $results = Student_Manager_FluentCRM_Integration::search_contacts($search);
        
        wp_send_json_success($results);
    }
    
    public function ajax_save_student() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_edit_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        $data = array();
        
        if (isset($_POST['id']) && $_POST['id']) {
            $data['id'] = intval($_POST['id']);
        }
        
        if (isset($_POST['user_id']) && $_POST['user_id']) {
            $data['user_id'] = intval($_POST['user_id']);
        }
        
        if (isset($_POST['subscriber_id']) && $_POST['subscriber_id']) {
            $data['subscriber_id'] = intval($_POST['subscriber_id']);
        }
        
        if (isset($_POST['internal_code'])) {
            $data['internal_code'] = sanitize_text_field($_POST['internal_code']);
        }
        
        if (isset($_POST['status'])) {
            $data['status'] = sanitize_text_field($_POST['status']);
        }
        
        if (isset($_POST['year_level_id']) && $_POST['year_level_id']) {
            $data['year_level_id'] = intval($_POST['year_level_id']);
        }
        
        // Personal information fields
        if (isset($_POST['first_name'])) {
            $data['first_name'] = sanitize_text_field($_POST['first_name']);
        }
        
        if (isset($_POST['last_name'])) {
            $data['last_name'] = sanitize_text_field($_POST['last_name']);
        }
        
        if (isset($_POST['full_name'])) {
            $data['full_name'] = sanitize_text_field($_POST['full_name']);
        }
        
        if (isset($_POST['birth_name'])) {
            $data['birth_name'] = sanitize_text_field($_POST['birth_name']);
        }
        
        if (isset($_POST['mother_name'])) {
            $data['mother_name'] = sanitize_text_field($_POST['mother_name']);
        }
        
        if (isset($_POST['email'])) {
            $data['email'] = sanitize_email($_POST['email']);
        }
        
        if (isset($_POST['phone'])) {
            $data['phone'] = sanitize_text_field($_POST['phone']);
        }
        
        if (isset($_POST['birth_date'])) {
            $data['birth_date'] = sanitize_text_field($_POST['birth_date']);
        }
        
        if (isset($_POST['birth_place'])) {
            $data['birth_place'] = sanitize_text_field($_POST['birth_place']);
        }
        
        // Address information fields
        if (isset($_POST['address'])) {
            $data['address'] = sanitize_textarea_field($_POST['address']);
        }
        
        if (isset($_POST['city'])) {
            $data['city'] = sanitize_text_field($_POST['city']);
        }
        
        if (isset($_POST['postal_code'])) {
            $data['postal_code'] = sanitize_text_field($_POST['postal_code']);
        }
        
        if (isset($_POST['country'])) {
            $data['country'] = sanitize_text_field($_POST['country']);
        }
        
        // Validate that at least one identifier is provided (more flexible)
        if (empty($data['user_id']) && empty($data['subscriber_id']) && empty($data['email']) && empty($data['internal_code']) && empty($data['full_name']) && empty($data['first_name'])) {
            wp_send_json_error(__('At least one identifier (WordPress user, FluentCRM contact, email, internal code, or name) must be provided.', 'student-manager'));
        }
        
        $student_id = Student_Manager_Database::save_student($data);
        
        error_log('Admin: save_student returned ID: ' . ($student_id ? $student_id : 'false'));
        
        if ($student_id) {
            // Log the action
            Student_Manager_Audit_Logger::log(
                'student',
                $student_id,
                isset($data['id']) ? 'update' : 'create',
                $data
            );
            
            wp_send_json_success(array(
                'student_id' => $student_id,
                'message' => __('Student saved successfully.', 'student-manager')
            ));
        } else {
            wp_send_json_error(__('Failed to save student.', 'student-manager'));
        }
    }
    
    public function ajax_delete_student() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_delete_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        $student_id = intval($_POST['student_id']);
        
        if (Student_Manager_Database::delete_student($student_id)) {
            // Log the action
            Student_Manager_Audit_Logger::log('student', $student_id, 'delete');
            
            wp_send_json_success(__('Student deleted successfully.', 'student-manager'));
        } else {
            wp_send_json_error(__('Failed to delete student.', 'student-manager'));
        }
    }
    
    public function ajax_generate_report() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_view_reports()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        $report_type = sanitize_text_field($_POST['report_type']);
        $date_from = sanitize_text_field($_POST['date_from']);
        $date_to = sanitize_text_field($_POST['date_to']);
        $student_status = sanitize_text_field($_POST['student_status']);
        
        $report_html = $this->generate_report($report_type, $date_from, $date_to, $student_status);
        
        wp_send_json_success(array('html' => $report_html));
    }
    
    private function generate_report($type, $date_from, $date_to, $status) {
        global $wpdb;
        
        $html = '<div class="report-output">';
        $html .= '<h3>' . sprintf(__('%s Report', 'student-manager'), ucfirst($type)) . '</h3>';
        
        if ($date_from && $date_to) {
            $html .= '<p>' . sprintf(__('Period: %s to %s', 'student-manager'), $date_from, $date_to) . '</p>';
        }
        
        switch ($type) {
            case 'summary':
                $html .= $this->generate_summary_report($date_from, $date_to, $status);
                break;
            case 'hours':
                $html .= $this->generate_hours_report($date_from, $date_to, $status);
                break;
            case 'exams':
                $html .= $this->generate_exams_report($date_from, $date_to, $status);
                break;
            case 'seminars':
                $html .= $this->generate_seminars_report($date_from, $date_to, $status);
                break;
        }
        
        $html .= '</div>';
        
        return $html;
    }
    
    private function generate_summary_report($date_from, $date_to, $status) {
        global $wpdb;
        
        $where_conditions = array('s.deleted_at IS NULL');
        $params = array();
        
        if ($status) {
            $where_conditions[] = 's.status = %s';
            $params[] = $status;
        }
        
        $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
        
        $sql = "SELECT s.*, 
                       CASE 
                           WHEN u.display_name IS NOT NULL AND u.display_name != '' THEN u.display_name
                           WHEN u.ID IS NOT NULL THEN CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))
                           WHEN s.full_name IS NOT NULL AND s.full_name != '' THEN s.full_name
                           WHEN s.first_name IS NOT NULL OR s.last_name IS NOT NULL THEN CONCAT(COALESCE(s.first_name, ''), ' ', COALESCE(s.last_name, ''))
                           ELSE COALESCE(s.internal_code, 'Unknown')
                       END as name,
                       COALESCE(u.user_email, s.email, '') as email
                FROM {$wpdb->prefix}insp_students s
                LEFT JOIN {$wpdb->users} u ON s.user_id = u.ID
                $where_clause
                ORDER BY s.total_hours DESC";
        
        if (!empty($params)) {
            $students = $wpdb->get_results($wpdb->prepare($sql, $params));
        } else {
            $students = $wpdb->get_results($sql);
        }
        
        $html = '<table class="wp-list-table widefat fixed striped">';
        $html .= '<thead><tr>';
        $html .= '<th>' . __('Name', 'student-manager') . '</th>';
        $html .= '<th>' . __('Email', 'student-manager') . '</th>';
        $html .= '<th>' . __('Status', 'student-manager') . '</th>';
        $html .= '<th>' . __('Total Hours', 'student-manager') . '</th>';
        $html .= '<th>' . __('Last Updated', 'student-manager') . '</th>';
        $html .= '</tr></thead><tbody>';
        
        foreach ($students as $student) {
            $total_hours = $student->total_hours;
            $html .= '<tr>';
            $html .= '<td>' . esc_html($student->name) . '</td>';
            $html .= '<td>' . esc_html($student->email ?: '-') . '</td>';
            $html .= '<td>' . esc_html(ucfirst($student->status)) . '</td>';
            $html .= '<td>' . esc_html($total_hours) . '</td>';
            $html .= '<td>' . esc_html(mysql2date(get_option('date_format'), $student->updated_at)) . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</tbody></table>';
        
        return $html;
    }
    
    private function generate_hours_report($date_from, $date_to, $status) {
        global $wpdb;
        
        $where_conditions = array('h.deleted_at IS NULL', 's.deleted_at IS NULL');
        $params = array();
        
        if ($date_from) {
            $where_conditions[] = 'h.date >= %s';
            $params[] = $date_from;
        }
        
        if ($date_to) {
            $where_conditions[] = 'h.date <= %s';
            $params[] = $date_to;
        }
        
        if ($status) {
            $where_conditions[] = 's.status = %s';
            $params[] = $status;
        }
        
        $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
        
        $sql = "SELECT h.*, 
                       CASE 
                           WHEN u.display_name IS NOT NULL AND u.display_name != '' THEN u.display_name
                           WHEN u.ID IS NOT NULL THEN CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))
                           WHEN s.full_name IS NOT NULL AND s.full_name != '' THEN s.full_name
                           WHEN s.first_name IS NOT NULL OR s.last_name IS NOT NULL THEN CONCAT(COALESCE(s.first_name, ''), ' ', COALESCE(s.last_name, ''))
                           ELSE COALESCE(s.internal_code, 'Unknown')
                       END as student_name
                FROM {$wpdb->prefix}insp_student_hours h
                JOIN {$wpdb->prefix}insp_students s ON h.student_id = s.id
                LEFT JOIN {$wpdb->users} u ON s.user_id = u.ID
                $where_clause
                ORDER BY h.date DESC, student_name";
        
        if (!empty($params)) {
            $hours = $wpdb->get_results($wpdb->prepare($sql, $params));
        } else {
            $hours = $wpdb->get_results($sql);
        }
        
        $html = '<table class="wp-list-table widefat fixed striped">';
        $html .= '<thead><tr>';
        $html .= '<th>' . __('Student', 'student-manager') . '</th>';
        $html .= '<th>' . __('Date', 'student-manager') . '</th>';
        $html .= '<th>' . __('Type', 'student-manager') . '</th>';
        $html .= '<th>' . __('Minutes', 'student-manager') . '</th>';
        $html .= '<th>' . __('Note', 'student-manager') . '</th>';
        $html .= '</tr></thead><tbody>';
        
        foreach ($hours as $hour) {
            $html .= '<tr>';
            $html .= '<td>' . esc_html($hour->student_name) . '</td>';
            $html .= '<td>' . esc_html(mysql2date(get_option('date_format'), $hour->date)) . '</td>';
            $html .= '<td>' . esc_html($hour->type) . '</td>';
            $html .= '<td>' . esc_html($hour->practice_minutes) . '</td>';
            $html .= '<td>' . esc_html($hour->note ?: '-') . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</tbody></table>';
        
        return $html;
    }
    
    private function generate_exams_report($date_from, $date_to, $status) {
        global $wpdb;
        
        $where_conditions = array('e.deleted_at IS NULL', 's.deleted_at IS NULL');
        $params = array();
        
        if ($date_from) {
            $where_conditions[] = 'e.date >= %s';
            $params[] = $date_from;
        }
        
        if ($date_to) {
            $where_conditions[] = 'e.date <= %s';
            $params[] = $date_to;
        }
        
        if ($status) {
            $where_conditions[] = 's.status = %s';
            $params[] = $status;
        }
        
        $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
        
        $sql = "SELECT e.*, 
                       CASE 
                           WHEN u.display_name IS NOT NULL AND u.display_name != '' THEN u.display_name
                           WHEN u.ID IS NOT NULL THEN CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))
                           WHEN s.full_name IS NOT NULL AND s.full_name != '' THEN s.full_name
                           WHEN s.first_name IS NOT NULL OR s.last_name IS NOT NULL THEN CONCAT(COALESCE(s.first_name, ''), ' ', COALESCE(s.last_name, ''))
                           ELSE COALESCE(s.internal_code, 'Unknown')
                       END as student_name
                FROM {$wpdb->prefix}insp_student_exams e
                JOIN {$wpdb->prefix}insp_students s ON e.student_id = s.id
                LEFT JOIN {$wpdb->users} u ON s.user_id = u.ID
                $where_clause
                ORDER BY e.date DESC, student_name";
        
        if (!empty($params)) {
            $exams = $wpdb->get_results($wpdb->prepare($sql, $params));
        } else {
            $exams = $wpdb->get_results($sql);
        }
        
        $html = '<table class="wp-list-table widefat fixed striped">';
        $html .= '<thead><tr>';
        $html .= '<th>' . __('Student', 'student-manager') . '</th>';
        $html .= '<th>' . __('Date', 'student-manager') . '</th>';
        $html .= '<th>' . __('Exam Type', 'student-manager') . '</th>';
        $html .= '<th>' . __('Result', 'student-manager') . '</th>';
        $html .= '<th>' . __('Score', 'student-manager') . '</th>';
        $html .= '</tr></thead><tbody>';
        
        foreach ($exams as $exam) {
            $html .= '<tr>';
            $html .= '<td>' . esc_html($exam->student_name) . '</td>';
            $html .= '<td>' . esc_html(mysql2date(get_option('date_format'), $exam->date)) . '</td>';
            $html .= '<td>' . esc_html($exam->exam_type) . '</td>';
            $html .= '<td>' . esc_html($exam->result) . '</td>';
            $html .= '<td>' . esc_html($exam->score ?: '-') . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</tbody></table>';
        
        return $html;
    }
    
    private function generate_seminars_report($date_from, $date_to, $status) {
        global $wpdb;
        
        $where_conditions = array('sem.deleted_at IS NULL', 's.deleted_at IS NULL');
        $params = array();
        
        if ($date_from) {
            $where_conditions[] = 'sem.date >= %s';
            $params[] = $date_from;
        }
        
        if ($date_to) {
            $where_conditions[] = 'sem.date <= %s';
            $params[] = $date_to;
        }
        
        if ($status) {
            $where_conditions[] = 's.status = %s';
            $params[] = $status;
        }
        
        $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
        
        $sql = "SELECT sem.*, 
                       CASE 
                           WHEN u.display_name IS NOT NULL AND u.display_name != '' THEN u.display_name
                           WHEN u.ID IS NOT NULL THEN CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))
                           WHEN s.full_name IS NOT NULL AND s.full_name != '' THEN s.full_name
                           WHEN s.first_name IS NOT NULL OR s.last_name IS NOT NULL THEN CONCAT(COALESCE(s.first_name, ''), ' ', COALESCE(s.last_name, ''))
                           ELSE COALESCE(s.internal_code, 'Unknown')
                       END as student_name
                FROM {$wpdb->prefix}insp_student_seminars sem
                JOIN {$wpdb->prefix}insp_students s ON sem.student_id = s.id
                LEFT JOIN {$wpdb->users} u ON s.user_id = u.ID
                $where_clause
                ORDER BY sem.date DESC, student_name";
        
        if (!empty($params)) {
            $seminars = $wpdb->get_results($wpdb->prepare($sql, $params));
        } else {
            $seminars = $wpdb->get_results($sql);
        }
        
        $html = '<table class="wp-list-table widefat fixed striped">';
        $html .= '<thead><tr>';
        $html .= '<th>' . __('Student', 'student-manager') . '</th>';
        $html .= '<th>' . __('Date', 'student-manager') . '</th>';
        $html .= '<th>' . __('Seminar Name', 'student-manager') . '</th>';
        $html .= '<th>' . __('Hours', 'student-manager') . '</th>';
        $html .= '<th>' . __('Note', 'student-manager') . '</th>';
        $html .= '</tr></thead><tbody>';
        
        foreach ($seminars as $seminar) {
            $html .= '<tr>';
            $html .= '<td>' . esc_html($seminar->student_name) . '</td>';
            $html .= '<td>' . esc_html(mysql2date(get_option('date_format'), $seminar->date)) . '</td>';
            $html .= '<td>' . esc_html($seminar->seminar_name) . '</td>';
            $html .= '<td>' . esc_html($seminar->hours) . '</td>';
            $html .= '<td>' . esc_html($seminar->note ?: '-') . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</tbody></table>';
        
        return $html;
    }
    
    public function settings_page() {
        include STUDENT_MANAGER_PLUGIN_DIR . 'templates/admin/settings.php';
    }
    
    public function ajax_save_settings() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_manage_settings()) {
            wp_send_json_error(array('message' => __('You do not have permission to manage settings.', 'student-manager')));
        }
        
        $delete_data = isset($_POST['delete_data_on_uninstall']) ? intval($_POST['delete_data_on_uninstall']) : 0;
        $auto_create = isset($_POST['auto_create_students']) ? intval($_POST['auto_create_students']) : 0;
        $auto_roles = isset($_POST['auto_create_roles']) && is_array($_POST['auto_create_roles']) ? 
                     array_map('sanitize_text_field', $_POST['auto_create_roles']) : array();
        
        // Get existing settings to preserve other values
        $existing_settings = get_option('student_manager_settings', array());
        
        $settings = array_merge($existing_settings, array(
            'delete_data_on_uninstall' => $delete_data,
            'auto_create_students' => $auto_create,
            'auto_create_roles' => $auto_roles
        ));
        
        // Handle FluentCRM settings if they're being saved
        if (isset($_POST['fluentcrm_integration_enabled'])) {
            $settings['fluentcrm_integration_enabled'] = intval($_POST['fluentcrm_integration_enabled']);
            $settings['fluentcrm_profile_section_enabled'] = isset($_POST['fluentcrm_profile_section_enabled']) ? intval($_POST['fluentcrm_profile_section_enabled']) : 0;
            $settings['fluentcrm_notes_enabled'] = isset($_POST['fluentcrm_notes_enabled']) ? intval($_POST['fluentcrm_notes_enabled']) : 0;
            $settings['fluentcrm_activity_timeline_enabled'] = isset($_POST['fluentcrm_activity_timeline_enabled']) ? intval($_POST['fluentcrm_activity_timeline_enabled']) : 0;
            $settings['fluentcrm_automation_triggers_enabled'] = isset($_POST['fluentcrm_automation_triggers_enabled']) ? intval($_POST['fluentcrm_automation_triggers_enabled']) : 0;
        }
        
        update_option('student_manager_settings', $settings);
        
        wp_send_json_success(array('message' => __('Settings saved successfully.', 'student-manager')));
    }
    
    public function ajax_save_hours() {
        error_log('ajax_save_hours called');
        
        try {
            check_ajax_referer('student_manager_nonce', 'nonce');
            error_log('Nonce verified');
        } catch (Exception $e) {
            error_log('Nonce verification failed: ' . $e->getMessage());
            wp_send_json_error(__('Security check failed', 'student-manager'));
            return;
        }
        
        try {
            if (!Student_Manager_Capabilities::current_user_can_edit_students()) {
                error_log('Permission denied for user: ' . get_current_user_id());
                wp_send_json_error(__('Insufficient permissions', 'student-manager'));
                return;
            }
            error_log('Permissions OK');
        } catch (Exception $e) {
            error_log('Permission check failed: ' . $e->getMessage());
            wp_send_json_error(__('Permission check error', 'student-manager'));
            return;
        }
        
        try {
            $student_id = intval($_POST['student_id']);
            $semester = isset($_POST['semester']) && !empty($_POST['semester']) ? sanitize_text_field($_POST['semester']) : null;
            $course_id = isset($_POST['course_id']) && !empty($_POST['course_id']) ? intval($_POST['course_id']) : null;
            $absence_days = isset($_POST['absence_days']) && $_POST['absence_days'] !== '' ? floatval($_POST['absence_days']) : null;
            $practice_minutes = isset($_POST['practice_minutes']) && $_POST['practice_minutes'] !== '' ? intval($_POST['practice_minutes']) : null;
            $year_level_id = isset($_POST['year_level_id']) && !empty($_POST['year_level_id']) ? intval($_POST['year_level_id']) : null;
            $date = isset($_POST['date']) && !empty($_POST['date']) ? sanitize_text_field($_POST['date']) : null;
            $type = isset($_POST['type']) && !empty($_POST['type']) ? sanitize_text_field($_POST['type']) : null;
            $note = isset($_POST['note']) && !empty($_POST['note']) ? sanitize_textarea_field($_POST['note']) : null;
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        } catch (Exception $e) {
            error_log('Data parsing error: ' . $e->getMessage());
            wp_send_json_error(__('Data parsing error', 'student-manager'));
            return;
        }
        
        error_log('Data parsed: student_id=' . $student_id . ', semester=' . $semester . ', id=' . $id);
        
        // Validate required fields
        if (empty($student_id)) {
            error_log('Missing required field: student_id=' . $student_id);
            wp_send_json_error(__('Missing required fields.', 'student-manager'));
            return;
        }
        
        // At least one payload field must be present
        if ($semester === null && $course_id === null && $absence_days === null
            && $practice_minutes === null && $year_level_id === null
            && $date === null && $type === null && $note === null) {
            wp_send_json_error(__('Please provide at least one field to save.', 'student-manager'));
            return;
        }
        
        // Validate date if provided (YYYY-MM-DD)
        if ($date !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            wp_send_json_error(__('Invalid date format. Use YYYY-MM-DD.', 'student-manager'));
            return;
        }
        
        global $wpdb;
        
        $data = array(
            'student_id' => $student_id,
            'semester' => $semester,
            'course_id' => $course_id,
            'absence_days' => $absence_days,
            'practice_minutes' => $practice_minutes,
            'year_level_id' => $year_level_id,
            'date' => $date,
            'type' => $type,
            'note' => $note,
            'updated_at' => current_time('mysql')
        );
        
        $old_data = null;
        if ($id > 0) {
            // Get old data before update
            $old_data = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}insp_student_hours WHERE id = %d",
                $id
            ), ARRAY_A);
            
            // Update existing record
            $result = $wpdb->update(
                $wpdb->prefix . 'insp_student_hours',
                $data,
                array('id' => $id),
                array('%d', '%s', '%d', '%f', '%d', '%d', '%s', '%s', '%s', '%s'), // 10 fields
                array('%d')
            );
            $action = 'updated';
        } else {
            // Create new record
            $data['created_at'] = current_time('mysql');
            $result = $wpdb->insert(
                $wpdb->prefix . 'insp_student_hours',
                $data,
                array('%d', '%s', '%d', '%f', '%d', '%d', '%s', '%s', '%s', '%s', '%s') // 11 fields (including created_at)
            );
            $id = $wpdb->insert_id;
            $action = 'created';
        }
        
        if ($result === false) {
            error_log('Hours Save Error: ' . $wpdb->last_error);
            error_log('Hours Data: ' . print_r($data, true));
            wp_send_json_error(array('message' => __('Error saving hours data: ', 'student-manager') . $wpdb->last_error));
        }
        
        // Log the action (with error handling to prevent save failures)
        try {
            $log_data = array(
                'hours_id' => $id,
                'semester' => $semester,
                'absence_days' => $absence_days,
                'practice_minutes' => $practice_minutes
            );
            if ($date) $log_data['date'] = $date;
            if ($type) $log_data['type'] = $type;
            
            Student_Manager_Audit_Logger::log('student', $student_id, $action . '_hours', $log_data);
        } catch (Exception $e) {
            error_log('Audit log error in hours save: ' . $e->getMessage());
        }
        
        // Trigger FluentCRM note creation (with error handling)
        try {
            if (defined('FLUENTCRM') && class_exists('FluentCrm\App\Models\Subscriber')) {
                if ($action === 'created') {
                    do_action('student_manager_hours_added', $student_id, $data);
                } elseif ($action === 'updated') {
                    do_action('student_manager_hours_updated', $student_id, $old_data, $data);
                }
            }
        } catch (Exception $e) {
            error_log('FluentCRM hook error in hours save: ' . $e->getMessage());
        }
        
        wp_send_json_success(array(
            'message' => __('Hours data saved successfully.', 'student-manager'),
            'id' => $id
        ));
    }
    
    public function ajax_delete_hours() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_delete_students()) {
            wp_die(__('Insufficient permissions', 'student-manager'));
        }
        
        $id = intval($_POST['id']);
        
        global $wpdb;
        
        // Get the record before deletion for logging
        $hours = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}insp_student_hours WHERE id = %d",
            $id
        ));
        
        if (!$hours) {
            wp_send_json_error(array('message' => __('Hours record not found.', 'student-manager')));
        }
        
        // Soft delete
        $result = $wpdb->update(
            $wpdb->prefix . 'insp_student_hours',
            array('deleted_at' => current_time('mysql')),
            array('id' => $id),
            array('%s'),
            array('%d')
        );
        
        if ($result === false) {
            wp_send_json_error(array('message' => __('Error deleting hours data.', 'student-manager')));
        }
        
        // Log the action
        Student_Manager_Audit_Logger::log('student', $hours->student_id, 'deleted_hours', array(
            'hours_id' => $id,
            'semester' => $hours->semester
        ));
        
        // Trigger FluentCRM note creation for deletion
        if (defined('FLUENTCRM') && class_exists('FluentCrm\App\Models\Subscriber')) {
            do_action('student_manager_hours_deleted', $hours->student_id, (array)$hours);
        }
        
        wp_send_json_success(array('message' => __('Hours data deleted successfully.', 'student-manager')));
    }
    
    public function ajax_save_exam() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_edit_students()) {
            wp_send_json_error(__('Insufficient permissions', 'student-manager'));
            return;
        }
        
        $student_id = intval($_POST['student_id']);
        $course_id = isset($_POST['course_id']) && $_POST['course_id'] !== '' ? intval($_POST['course_id']) : null;
        $exam_type = sanitize_text_field($_POST['exam_type']);
        $percentage = floatval($_POST['percentage']);
        $date = sanitize_text_field($_POST['date']);
        $result = sanitize_text_field($_POST['result']);
        $score = isset($_POST['score']) && $_POST['score'] !== '' ? floatval($_POST['score']) : null;
        $certificate = isset($_POST['certificate']) ? sanitize_text_field($_POST['certificate']) : null;
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        global $wpdb;
        
        // Validate that course_id is provided (required now)
        if (!$course_id) {
            wp_send_json_error(array('message' => __('Course is required.', 'student-manager')));
        }
        
        $data = array(
            'student_id' => $student_id,
            'course_id' => $course_id,
            'exam_type' => $exam_type,
            'percentage' => $percentage,
            'date' => $date,
            'result' => $result,
            'score' => $score,
            'certificate' => $certificate,
            'source' => 'manual',
            'updated_at' => current_time('mysql')
        );
        
        $old_data = null;
        if ($id > 0) {
            // Get old data before update
            $old_data = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}insp_student_exams WHERE id = %d",
                $id
            ), ARRAY_A);
            
            // Update existing record
            $result = $wpdb->update(
                $wpdb->prefix . 'insp_student_exams',
                $data,
                array('id' => $id),
                array('%d', '%d', '%s', '%f', '%s', '%s', '%f', '%s', '%s', '%s'),
                array('%d')
            );
            $action = 'updated';
        } else {
            // Create new record
            $data['created_at'] = current_time('mysql');
            $result = $wpdb->insert(
                $wpdb->prefix . 'insp_student_exams',
                $data,
                array('%d', '%d', '%s', '%f', '%s', '%s', '%f', '%s', '%s', '%s')
            );
            $id = $wpdb->insert_id;
            $action = 'created';
        }
        
        if ($result === false) {
            error_log('Exam Save Error: ' . $wpdb->last_error);
            error_log('Exam Data: ' . print_r($data, true));
            wp_send_json_error(array('message' => __('Error saving exam data: ', 'student-manager') . $wpdb->last_error));
        }
        
        // Log the action (with error handling to prevent save failures)
        try {
            Student_Manager_Audit_Logger::log('student', $student_id, $action . '_exam', array(
                'exam_id' => $id,
                'course_id' => $course_id,
                'exam_type' => $exam_type,
                'percentage' => $percentage
            ));
        } catch (Exception $e) {
            error_log('Audit log error in exam save: ' . $e->getMessage());
        }
        
        // Trigger FluentCRM note creation (with error handling)
        try {
            if (defined('FLUENTCRM') && class_exists('FluentCrm\App\Models\Subscriber')) {
                if ($action === 'created') {
                    do_action('student_manager_exam_added', $student_id, $data);
                } elseif ($action === 'updated') {
                    do_action('student_manager_exam_updated', $student_id, $old_data, $data);
                }
            }
        } catch (Exception $e) {
            error_log('FluentCRM hook error in exam save: ' . $e->getMessage());
        }
        
        wp_send_json_success(array(
            'message' => __('Exam data saved successfully.', 'student-manager'),
            'id' => $id
        ));
    }
    
    public function ajax_delete_exam() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_delete_students()) {
            wp_die(__('Insufficient permissions', 'student-manager'));
        }
        
        $id = intval($_POST['id']);
        
        global $wpdb;
        
        // Get the record before deletion for logging
        $exam = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}insp_student_exams WHERE id = %d",
            $id
        ));
        
        if (!$exam) {
            wp_send_json_error(array('message' => __('Exam record not found.', 'student-manager')));
        }
        
        // Soft delete
        $result = $wpdb->update(
            $wpdb->prefix . 'insp_student_exams',
            array('deleted_at' => current_time('mysql')),
            array('id' => $id),
            array('%s'),
            array('%d')
        );
        
        if ($result === false) {
            wp_send_json_error(array('message' => __('Error deleting exam data.', 'student-manager')));
        }
        
        // Log the action
        Student_Manager_Audit_Logger::log('student', $exam->student_id, 'deleted_exam', array(
            'exam_id' => $id,
            'subject' => $exam->subject
        ));
        
        // Trigger FluentCRM note creation for deletion
        if (defined('FLUENTCRM') && class_exists('FluentCrm\App\Models\Subscriber')) {
            do_action('student_manager_exam_deleted', $exam->student_id, (array)$exam);
        }
        
        wp_send_json_success(array('message' => __('Exam data deleted successfully.', 'student-manager')));
    }
    
    public function ajax_save_seminar() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_edit_students()) {
            wp_send_json_error(__('Insufficient permissions', 'student-manager'));
            return;
        }
        
        $student_id = intval($_POST['student_id']);
        $date = sanitize_text_field($_POST['date']);
        $end_date = !empty($_POST['end_date']) ? sanitize_text_field($_POST['end_date']) : null;
        $seminar_name = sanitize_text_field($_POST['seminar_name']);
        $hours = floatval($_POST['hours']);
        $certificate = sanitize_textarea_field($_POST['certificate']);
        $participated = isset($_POST['participated']) ? 1 : 0;
        $note = sanitize_textarea_field($_POST['note']);
        $year_level_id = isset($_POST['year_level_id']) && !empty($_POST['year_level_id']) ? intval($_POST['year_level_id']) : null;
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        global $wpdb;
        
        $data = array(
            'student_id' => $student_id,
            'date' => $date,
            'end_date' => $end_date,
            'seminar_name' => $seminar_name,
            'hours' => $hours,
            'certificate' => $certificate,
            'participated' => $participated,
            'note' => $note,
            'year_level_id' => $year_level_id,
            'source' => 'manual',
            'updated_at' => current_time('mysql')
        );
        
        $old_data = null;
        if ($id > 0) {
            // Get old data before update
            $old_data = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}insp_student_seminars WHERE id = %d",
                $id
            ), ARRAY_A);
            
            // Update existing record
            $result = $wpdb->update(
                $wpdb->prefix . 'insp_student_seminars',
                $data,
                array('id' => $id),
                array('%d', '%s', '%s', '%s', '%f', '%s', '%d', '%s', '%d', '%s', '%s'),
                array('%d')
            );
            $action = 'updated';
        } else {
            // Create new record
            $data['created_at'] = current_time('mysql');
            $result = $wpdb->insert(
                $wpdb->prefix . 'insp_student_seminars',
                $data,
                array('%d', '%s', '%s', '%s', '%f', '%s', '%d', '%s', '%d', '%s', '%s')
            );
            $id = $wpdb->insert_id;
            $action = 'created';
        }
        
        if ($result === false) {
            wp_send_json_error(array('message' => __('Error saving seminar data.', 'student-manager')));
        }
        
        // Log the action (with error handling to prevent save failures)
        try {
            Student_Manager_Audit_Logger::log('student', $student_id, $action . '_seminar', array(
                'seminar_id' => $id,
                'seminar_name' => $seminar_name,
                'hours' => $hours
            ));
        } catch (Exception $e) {
            error_log('Audit log error in seminar save: ' . $e->getMessage());
        }
        
        // Trigger FluentCRM note creation (with error handling)
        try {
            if (defined('FLUENTCRM') && class_exists('FluentCrm\App\Models\Subscriber')) {
                if ($action === 'created') {
                    do_action('student_manager_seminar_added', $student_id, $data);
                } elseif ($action === 'updated') {
                    do_action('student_manager_seminar_updated', $student_id, $old_data, $data);
                }
            }
        } catch (Exception $e) {
            error_log('FluentCRM hook error in seminar save: ' . $e->getMessage());
        }
        
        wp_send_json_success(array(
            'message' => __('Seminar data saved successfully.', 'student-manager'),
            'id' => $id
        ));
    }
    
    public function ajax_delete_seminar() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_delete_students()) {
            wp_die(__('Insufficient permissions', 'student-manager'));
        }
        
        $id = intval($_POST['id']);
        
        global $wpdb;
        
        // Get the record before deletion for logging
        $seminar = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}insp_student_seminars WHERE id = %d",
            $id
        ));
        
        if (!$seminar) {
            wp_send_json_error(array('message' => __('Seminar record not found.', 'student-manager')));
        }
        
        // Soft delete
        $result = $wpdb->update(
            $wpdb->prefix . 'insp_student_seminars',
            array('deleted_at' => current_time('mysql')),
            array('id' => $id),
            array('%s'),
            array('%d')
        );
        
        if ($result === false) {
            wp_send_json_error(array('message' => __('Error deleting seminar data.', 'student-manager')));
        }
        
        // Log the action
        Student_Manager_Audit_Logger::log('student', $seminar->student_id, 'deleted_seminar', array(
            'seminar_id' => $id,
            'seminar_name' => $seminar->seminar_name
        ));
        
        // Trigger FluentCRM note creation for deletion
        if (defined('FLUENTCRM') && class_exists('FluentCrm\App\Models\Subscriber')) {
            do_action('student_manager_seminar_deleted', $seminar->student_id, (array)$seminar);
        }
        
        wp_send_json_success(array('message' => __('Seminar data deleted successfully.', 'student-manager')));
    }
    
    public function ajax_save_tuition_fee() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_edit_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_tuition_fees';
        
        $payment_type = sanitize_text_field($_POST['payment_type'] ?? 'full');
        if (!in_array($payment_type, array('full', 'installment'), true)) {
            $payment_type = 'full';
        }
        $parent_fee_id = isset($_POST['parent_fee_id']) && !empty($_POST['parent_fee_id']) ? intval($_POST['parent_fee_id']) : null;
        
        $data = array(
            'student_id' => intval($_POST['student_id']),
            'course_id' => isset($_POST['course_id']) && !empty($_POST['course_id']) ? intval($_POST['course_id']) : null,
            'year_level_id' => isset($_POST['year_level_id']) && !empty($_POST['year_level_id']) ? intval($_POST['year_level_id']) : null,
            'seminar_id' => isset($_POST['seminar_id']) && !empty($_POST['seminar_id']) ? intval($_POST['seminar_id']) : null,
            'parent_fee_id' => $parent_fee_id,
            'payment_type' => $payment_type,
            'paid_amount' => floatval($_POST['paid_amount']),
            'date' => sanitize_text_field($_POST['date']),
            'note' => sanitize_textarea_field($_POST['note'] ?? '')
        );
        
        // Handle payment type
        if ($payment_type === 'installment' && $parent_fee_id) {
            // This is an installment payment for an existing fee
            $parent_fee = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table WHERE id = %d AND student_id = %d AND deleted_at IS NULL",
                $parent_fee_id,
                $data['student_id']
            ));
            
            if (!$parent_fee) {
                wp_send_json_error(__('Parent fee not found.', 'student-manager'));
            }
            
            if ($data['paid_amount'] > $parent_fee->due_amount) {
                wp_send_json_error(__('Payment amount cannot exceed remaining amount.', 'student-manager'));
            }
            
            // For installment, total_amount = paid_amount, due_amount = 0
            $data['total_amount'] = $data['paid_amount'];
            $data['due_amount'] = 0;
        } else {
            // New fee record
            $data['total_amount'] = floatval($_POST['total_amount']);
            $data['due_amount'] = max(0, $data['total_amount'] - $data['paid_amount']);
            $data['parent_fee_id'] = null;
        }
        
        // Validate required fields
        if (empty($data['student_id']) || empty($data['date'])) {
            wp_send_json_error(__('Please fill in all required fields.', 'student-manager'));
        }
        
        // Validate amounts
        if ($data['total_amount'] < 0 || $data['paid_amount'] < 0) {
            wp_send_json_error(__('Amounts cannot be negative.', 'student-manager'));
        }
        
        if ($data['paid_amount'] > $data['total_amount']) {
            wp_send_json_error(__('Paid amount cannot exceed total amount.', 'student-manager'));
        }
        
        // Validate date
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['date'])) {
            wp_send_json_error(__('Invalid date format.', 'student-manager'));
        }
        
        $current_user_id = get_current_user_id();
        
        if (isset($_POST['id']) && $_POST['id']) {
            // Update existing tuition fee
            $id = intval($_POST['id']);
            
            // Check if record exists and belongs to the student
            $existing = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table WHERE id = %d AND student_id = %d AND deleted_at IS NULL",
                $id,
                $data['student_id']
            ));
            
            if (!$existing) {
                wp_send_json_error(__('Tuition fee record not found.', 'student-manager'));
            }
            
            $data['updated_by'] = $current_user_id;
            
            $result = $wpdb->update($table, $data, array('id' => $id));
            
            if ($result === false) {
                error_log('Tuition Fee Update Error: ' . $wpdb->last_error);
                error_log('Tuition Fee Update Data: ' . print_r($data, true));
                wp_send_json_error(array('message' => __('Error updating tuition fee: ', 'student-manager') . $wpdb->last_error));
            }
            
            // Log the action
            try {
                Student_Manager_Audit_Logger::log('tuition_fee', $id, 'update', array(
                    'student_id' => $data['student_id'],
                    'course_name' => $data['course_name'],
                    'total_amount' => $data['total_amount'],
                    'paid_amount' => $data['paid_amount'],
                    'due_amount' => $data['due_amount']
                ));
            } catch (Exception $e) {
                error_log('Audit logger error in tuition fee update: ' . $e->getMessage());
            }
            
            // Trigger FluentCRM integration (with error handling)
            try {
                if (defined('FLUENTCRM') && class_exists('FluentCrm\App\Models\Subscriber')) {
                    do_action('student_manager_tuition_fee_updated', $data['student_id'], (array)$existing, $data);
                }
            } catch (Exception $e) {
                error_log('FluentCRM hook error in tuition fee update: ' . $e->getMessage());
            }
            
            wp_send_json_success(array(
                'message' => __('Tuition fee updated successfully.', 'student-manager'),
                'id' => $id
            ));
        } else {
            // Insert new tuition fee
            $data['created_by'] = $current_user_id;
            $data['updated_by'] = $current_user_id;
            
            $result = $wpdb->insert($table, $data);
            
            if ($result === false) {
                error_log('Tuition Fee Save Error: ' . $wpdb->last_error);
                error_log('Tuition Fee Save Data: ' . print_r($data, true));
                wp_send_json_error(array('message' => __('Error saving tuition fee: ', 'student-manager') . $wpdb->last_error));
            }
            
            $id = $wpdb->insert_id;
            
            // If this is an installment payment, update the parent fee
            if ($payment_type === 'installment' && $parent_fee_id) {
                $new_paid_amount = $parent_fee->paid_amount + $data['paid_amount'];
                $new_due_amount = $parent_fee->total_amount - $new_paid_amount;
                
                $wpdb->update(
                    $table,
                    array(
                        'paid_amount' => $new_paid_amount,
                        'due_amount' => max(0, $new_due_amount),
                        'updated_by' => $current_user_id
                    ),
                    array('id' => $parent_fee_id),
                    array('%f', '%f', '%d'),
                    array('%d')
                );
            }
            
            // Log the action
            try {
                Student_Manager_Audit_Logger::log('tuition_fee', $id, 'create', array(
                    'student_id' => $data['student_id'],
                    'course_name' => $data['course_name'] ?? '',
                    'total_amount' => $data['total_amount'],
                    'paid_amount' => $data['paid_amount'],
                    'due_amount' => $data['due_amount'],
                    'parent_fee_id' => $parent_fee_id
                ));
            } catch (Exception $e) {
                error_log('Audit logger error in tuition fee create: ' . $e->getMessage());
            }
            
            // Trigger FluentCRM integration (with error handling)
            try {
                if (defined('FLUENTCRM') && class_exists('FluentCrm\App\Models\Subscriber')) {
                    do_action('student_manager_tuition_fee_added', $data['student_id'], $data);
                }
            } catch (Exception $e) {
                error_log('FluentCRM hook error in tuition fee create: ' . $e->getMessage());
            }
            
            wp_send_json_success(array(
                'message' => __('Tuition fee saved successfully.', 'student-manager'),
                'id' => $id
            ));
        }
    }
    
    /**
     * Delete tuition fee via AJAX
     */
    public function ajax_delete_tuition_fee() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_delete_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        $id = intval($_POST['id']);
        
        if (!$id) {
            wp_send_json_error(__('Invalid tuition fee ID.', 'student-manager'));
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_tuition_fees';
        
        // Start transaction for atomic operations
        $wpdb->query('START TRANSACTION');
        
        try {
            // Get the tuition fee record before deletion for logging
            $tuition_fee = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table WHERE id = %d AND deleted_at IS NULL",
                $id
            ));
            
            if (!$tuition_fee) {
                $wpdb->query('ROLLBACK');
                wp_send_json_error(__('Tuition fee record not found.', 'student-manager'));
            }
            
            // If this is a child payment, update parent fee before deletion
            if (!empty($tuition_fee->parent_fee_id)) {
                $parent_fee = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $table WHERE id = %d AND deleted_at IS NULL",
                    $tuition_fee->parent_fee_id
                ));
                
                if ($parent_fee) {
                    // Subtract the deleted payment from parent's paid_amount and add back to due_amount
                    $new_paid_amount = $parent_fee->paid_amount - $tuition_fee->paid_amount;
                    $new_due_amount = $parent_fee->total_amount - $new_paid_amount;
                    
                    $update_result = $wpdb->update(
                        $table,
                        array(
                            'paid_amount' => max(0, $new_paid_amount),
                            'due_amount' => max(0, $new_due_amount),
                            'updated_by' => get_current_user_id()
                        ),
                        array('id' => $tuition_fee->parent_fee_id),
                        array('%f', '%f', '%d'),
                        array('%d')
                    );
                    
                    if ($update_result === false) {
                        $wpdb->query('ROLLBACK');
                        wp_send_json_error(__('Error updating parent fee.', 'student-manager'));
                    }
                } else {
                    // Parent fee not found - this indicates a data integrity issue
                    error_log(sprintf(
                        'Student Manager: Parent fee (ID: %d) not found for child payment (ID: %d). Student: %d, Amount: %s',
                        $tuition_fee->parent_fee_id,
                        $id,
                        $tuition_fee->student_id,
                        $tuition_fee->paid_amount
                    ));
                    
                    // Allow deletion to proceed but log the issue
                    // The child payment will be orphaned but can still be deleted
                    // Alternative: Uncomment below to enforce strict parent-child integrity
                    // $wpdb->query('ROLLBACK');
                    // wp_send_json_error(__('Parent fee not found. Cannot delete child payment.', 'student-manager'));
                }
            } else {
                // If this is a parent fee, delete all child payments first
                $delete_children_result = $wpdb->query($wpdb->prepare(
                    "UPDATE $table SET deleted_at = %s, updated_by = %d 
                     WHERE parent_fee_id = %d AND deleted_at IS NULL",
                    current_time('mysql'),
                    get_current_user_id(),
                    $id
                ));
                
                if ($delete_children_result === false) {
                    $wpdb->query('ROLLBACK');
                    wp_send_json_error(__('Error deleting child payments.', 'student-manager'));
                }
            }
            
            // Soft delete the main record
            $result = $wpdb->update(
                $table,
                array(
                    'deleted_at' => current_time('mysql'),
                    'updated_by' => get_current_user_id()
                ),
                array('id' => $id),
                array('%s', '%d'),
                array('%d')
            );
            
            if ($result === false) {
                $wpdb->query('ROLLBACK');
                wp_send_json_error(__('Error deleting tuition fee.', 'student-manager'));
            }
            
            // Commit transaction if all operations succeeded
            $wpdb->query('COMMIT');
            
        } catch (Exception $e) {
            $wpdb->query('ROLLBACK');
            wp_send_json_error(__('Database error: ', 'student-manager') . $e->getMessage());
        }
        
        // Log the action
        try {
            Student_Manager_Audit_Logger::log('tuition_fee', $id, 'delete', array(
                'student_id' => $tuition_fee->student_id,
                'course_name' => $tuition_fee->course_name,
                'total_amount' => $tuition_fee->total_amount,
                'paid_amount' => $tuition_fee->paid_amount,
                'due_amount' => $tuition_fee->due_amount
            ));
        } catch (Exception $e) {
            error_log('Audit logger error in tuition fee delete: ' . $e->getMessage());
        }
        
        // Trigger FluentCRM integration (with error handling)
        try {
            if (defined('FLUENTCRM') && class_exists('FluentCrm\App\Models\Subscriber')) {
                do_action('student_manager_tuition_fee_deleted', $tuition_fee->student_id, (array)$tuition_fee);
            }
        } catch (Exception $e) {
            error_log('FluentCRM hook error in tuition fee delete: ' . $e->getMessage());
        }
        
        wp_send_json_success(array('message' => __('Tuition fee deleted successfully.', 'student-manager')));
    }
    
    /**
     * Get parent fees (fees with remaining balance) for installment payments
     */
    public function ajax_get_parent_fees() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_edit_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        $student_id = intval($_POST['student_id']);
        
        if (!$student_id) {
            wp_send_json_error(__('Invalid student ID.', 'student-manager'));
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_tuition_fees';
        $courses_table = $wpdb->prefix . 'insp_student_courses';
        $year_levels_table = $wpdb->prefix . 'insp_student_year_levels';
        
        // Get parent fees (fees with remaining balance, excluding child payments)
        $fees = $wpdb->get_results($wpdb->prepare(
            "SELECT 
                f.id,
                f.total_amount,
                f.paid_amount,
                f.due_amount,
                f.date,
                f.year_level_id,
                f.seminar_id,
                c.name as course_name,
                yl.name as year_level_name,
                sem.seminar_name
            FROM $table f
            LEFT JOIN $courses_table c ON f.course_id = c.id
            LEFT JOIN $year_levels_table yl ON f.year_level_id = yl.id
            LEFT JOIN {$wpdb->prefix}insp_student_seminars sem ON f.seminar_id = sem.id
            WHERE f.student_id = %d 
            AND f.deleted_at IS NULL
            AND f.parent_fee_id IS NULL
            AND f.due_amount > 0
            ORDER BY f.date DESC",
            $student_id
        ));
        
        $formatted_fees = array();
        foreach ($fees as $fee) {
            $description = '';
            
            // Prioritize seminar name over year level
            if (!empty($fee->seminar_name)) {
                $description = $fee->seminar_name;
            } elseif ($fee->year_level_name) {
                $description = $fee->year_level_name;
            } elseif ($fee->course_name) {
                $description = $fee->course_name;
            } else {
                $description = __('Tuition Fee', 'student-manager');
            }
            
            $description .= ' (' . date_i18n(get_option('date_format'), strtotime($fee->date)) . ')';
            
            $formatted_fees[] = array(
                'id' => $fee->id,
                'description' => $description,
                'total' => number_format($fee->total_amount, 0, ',', ' '),
                'paid' => number_format($fee->paid_amount, 0, ',', ' '),
                'remaining' => number_format($fee->due_amount, 0, ',', ' ')
            );
        }
        
        wp_send_json_success(array('fees' => $formatted_fees));
    }
    
    /**
     * Get student hours table HTML via AJAX
     */
    public function ajax_get_student_hours() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_view_reports()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        $student_id = intval($_POST['student_id']);
        if (!$student_id) {
            wp_send_json_error(__('Invalid student ID.', 'student-manager'));
        }
        
        global $wpdb;
        $hours_table = $wpdb->prefix . 'insp_student_hours';
        
        $hours = $wpdb->get_results($wpdb->prepare(
            "SELECT h.*, yl.name as year_level_name, yl.code as year_level_code, c.name as course_display_name
             FROM {$wpdb->prefix}insp_student_hours h
             LEFT JOIN {$wpdb->prefix}insp_student_year_levels yl ON h.year_level_id = yl.id
             LEFT JOIN {$wpdb->prefix}insp_student_courses c ON h.course_id = c.id
             WHERE h.student_id = %d AND h.deleted_at IS NULL 
             ORDER BY h.created_at DESC",
            $student_id
        ));
        
        ob_start();
        include plugin_dir_path(__FILE__) . '../templates/admin/partials/hours-table.php';
        $html = ob_get_clean();
        
        wp_send_json_success(array('html' => $html));
    }
    
    /**
     * Get student exams table HTML via AJAX
     */
    public function ajax_get_student_exams() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_view_reports()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        $student_id = intval($_POST['student_id']);
        if (!$student_id) {
            wp_send_json_error(__('Invalid student ID.', 'student-manager'));
        }
        
        global $wpdb;
        $exams_table = $wpdb->prefix . 'insp_student_exams';
        $exam_types_table = $wpdb->prefix . 'insp_exam_types';
        
        $exams = $wpdb->get_results($wpdb->prepare(
            "SELECT e.*, c.name as course_name, c.code as course_code
             FROM $exams_table e
             LEFT JOIN {$wpdb->prefix}insp_student_courses c ON e.course_id = c.id
             WHERE e.student_id = %d AND e.deleted_at IS NULL 
             ORDER BY e.date DESC",
            $student_id
        ));
        
        ob_start();
        include plugin_dir_path(__FILE__) . '../templates/admin/partials/exams-table.php';
        $html = ob_get_clean();
        
        wp_send_json_success(array('html' => $html));
    }
    
    /**
     * Get student seminars table HTML via AJAX
     */
    public function ajax_get_student_seminars() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_view_reports()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        $student_id = intval($_POST['student_id']);
        if (!$student_id) {
            wp_send_json_error(__('Invalid student ID.', 'student-manager'));
        }
        
        global $wpdb;
        
        $seminars = $wpdb->get_results($wpdb->prepare(
            "SELECT s.*, yl.name as year_level_name, yl.code as year_level_code 
             FROM {$wpdb->prefix}insp_student_seminars s
             LEFT JOIN {$wpdb->prefix}insp_student_year_levels yl ON s.year_level_id = yl.id
             WHERE s.student_id = %d AND s.deleted_at IS NULL 
             ORDER BY s.date DESC",
            $student_id
        ));
        
        ob_start();
        include plugin_dir_path(__FILE__) . '../templates/admin/partials/seminars-table.php';
        $html = ob_get_clean();
        
        wp_send_json_success(array('html' => $html));
    }
    
    /**
     * Get student tuition fees table HTML via AJAX
     */
    public function ajax_get_student_tuition_fees() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_view_reports()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        $student_id = intval($_POST['student_id']);
        if (!$student_id) {
            wp_send_json_error(__('Invalid student ID.', 'student-manager'));
        }
        
        global $wpdb;
        
        $tuition_fees = $wpdb->get_results($wpdb->prepare(
            "SELECT tf.*, c.name as course_display_name, yl.name as year_level_name, yl.code as year_level_code, sem.seminar_name
             FROM {$wpdb->prefix}insp_student_tuition_fees tf
             LEFT JOIN {$wpdb->prefix}insp_student_courses c ON tf.course_id = c.id
             LEFT JOIN {$wpdb->prefix}insp_student_year_levels yl ON tf.year_level_id = yl.id
             LEFT JOIN {$wpdb->prefix}insp_student_seminars sem ON tf.seminar_id = sem.id
             WHERE tf.student_id = %d AND tf.deleted_at IS NULL 
             ORDER BY tf.date DESC",
            $student_id
        ));
        
        ob_start();
        include plugin_dir_path(__FILE__) . '../templates/admin/partials/tuition-fees-table.php';
        $html = ob_get_clean();
        
        wp_send_json_success(array('html' => $html));
    }
    
    public function show_update_notice() {
        $notice_version = get_option('student_manager_show_update_notice');
        
        if (!$notice_version) {
            return;
        }
        
        $screen = get_current_screen();
        if (!$screen || strpos($screen->id, 'student-manager') === false) {
            return;
        }
        
        ?>
        <div class="notice notice-success is-dismissible" id="student-manager-update-notice">
            <h3><?php _e('Student Manager Updated!', 'student-manager'); ?></h3>
            <p>
                <?php printf(
                    __('Student Manager has been updated to version %s with exciting new features:', 'student-manager'),
                    $notice_version
                ); ?>
            </p>
            <ul style="list-style: disc; margin-left: 20px;">
                <li><?php _e('Manual CRUD interface for hours, exams, and seminars', 'student-manager'); ?></li>
                <li><?php _e('Enhanced student view with tabbed interface', 'student-manager'); ?></li>
                <li><?php _e('Modal forms for easy data entry', 'student-manager'); ?></li>
                <li><?php _e('Improved UI with modern styling', 'student-manager'); ?></li>
                <li><?php _e('Better user experience with confirmations and error handling', 'student-manager'); ?></li>
            </ul>
            <p>
                <strong><?php _e('What\'s New:', 'student-manager'); ?></strong>
                <?php _e('You can now add, edit, and delete student hours, exam results, and seminar data directly from the student detail pages without needing CSV imports!', 'student-manager'); ?>
            </p>
            <button type="button" class="notice-dismiss" onclick="dismissUpdateNotice()">
                <span class="screen-reader-text"><?php _e('Dismiss this notice.', 'student-manager'); ?></span>
            </button>
        </div>
        <script>
        function dismissUpdateNotice() {
            jQuery.post(ajaxurl, {
                action: 'dismiss_update_notice',
                nonce: studentManager.nonce
            }, function() {
                jQuery('#student-manager-update-notice').fadeOut();
            });
        }
        </script>
        <?php
    }
    
    public function ajax_dismiss_update_notice() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'student-manager'));
        }
        
        delete_option('student_manager_show_update_notice');
        wp_send_json_success();
    }
    
    /**
     * Save exam type via AJAX
     */
    public function ajax_save_exam_type() {
        // Check if user is logged in
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('You must be logged in to perform this action.', 'student-manager')));
            return;
        }
        
        // Check nonce
        if (!check_ajax_referer('student_manager_nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed. Please refresh the page and try again.', 'student-manager')));
            return;
        }
        
        // Check permissions
        if (!Student_Manager_Capabilities::current_user_can_manage_settings()) {
            $current_user = wp_get_current_user();
            $user_caps = $current_user->allcaps;
            $has_manage_options = current_user_can('manage_options');
            $has_manage_students = current_user_can('manage_students');
            
            wp_send_json_error(array(
                'message' => sprintf(
                    __('Insufficient permissions. You need either "manage_options" or "manage_students" capability. Current user: %s, manage_options: %s, manage_students: %s', 'student-manager'),
                    $current_user->user_login,
                    $has_manage_options ? 'yes' : 'no',
                    $has_manage_students ? 'yes' : 'no'
                )
            ));
            return;
        }
        
        $name = sanitize_text_field($_POST['name']);
        if (empty($name)) {
            wp_send_json_error(array('message' => __('Exam type name is required.', 'student-manager')));
            return;
        }
        
        $data = array(
            'name' => $name
        );
        
        if (!empty($_POST['id'])) {
            $data['id'] = intval($_POST['id']);
        }
        
        $result = Student_Manager_Database::save_exam_type($data);
        
        if ($result) {
            $message = !empty($_POST['id']) 
                ? __('Exam type updated successfully.', 'student-manager')
                : __('Exam type created successfully.', 'student-manager');
            wp_send_json_success(array('message' => $message));
        } else {
            error_log('Failed to save exam type. Data: ' . print_r($data, true));
            wp_send_json_error(array('message' => __('Error saving exam type.', 'student-manager')));
        }
    }
    
    /**
     * Delete exam type via AJAX
     */
    public function ajax_delete_exam_type() {
        // Check if user is logged in
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('You must be logged in to perform this action.', 'student-manager')));
            return;
        }
        
        // Check nonce
        if (!check_ajax_referer('student_manager_nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed. Please refresh the page and try again.', 'student-manager')));
            return;
        }
        
        // Check permissions
        if (!Student_Manager_Capabilities::current_user_can_manage_settings()) {
            $current_user = wp_get_current_user();
            $has_manage_options = current_user_can('manage_options');
            $has_manage_students = current_user_can('manage_students');
            
            wp_send_json_error(array(
                'message' => sprintf(
                    __('Insufficient permissions for delete. You need either "manage_options" or "manage_students" capability. Current user: %s, manage_options: %s, manage_students: %s', 'student-manager'),
                    $current_user->user_login,
                    $has_manage_options ? 'yes' : 'no',
                    $has_manage_students ? 'yes' : 'no'
                )
            ));
            return;
        }
        
        $id = intval($_POST['id']);
        if (empty($id)) {
            wp_send_json_error(array('message' => __('Invalid exam type ID.', 'student-manager')));
            return;
        }
        
        $result = Student_Manager_Database::delete_exam_type($id);
        
        if ($result) {
            wp_send_json_success(array('message' => __('Exam type deleted successfully.', 'student-manager')));
        } else {
            wp_send_json_error(array('message' => __('Error deleting exam type.', 'student-manager')));
        }
    }
    
    /**
     * Save display options via AJAX
     */
    public function ajax_save_display_options() {
        // Check if user is logged in
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('You must be logged in to perform this action.', 'student-manager')));
            return;
        }
        
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'student_manager_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'student-manager')));
            return;
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('You do not have permission to modify settings.', 'student-manager')));
            return;
        }
        
        // Get hours columns data
        $hours_columns = isset($_POST['hours_columns']) ? $_POST['hours_columns'] : array();
        
        // Convert to boolean array
        $columns = array();
        foreach ($hours_columns as $column => $value) {
            $columns[sanitize_key($column)] = (bool)$value;
        }
        
        // Save settings
        $result = Student_Manager_Display_Options::save_hours_columns($columns);
        
        if ($result) {
            wp_send_json_success(array(
                'message' => __('Display settings saved successfully.', 'student-manager')
            ));
        } else {
            wp_send_json_error(array(
                'message' => __('Error saving display settings.', 'student-manager')
            ));
        }
    }
    
    /**
     * Reset display options to defaults via AJAX
     */
    public function ajax_reset_display_options() {
        // Check if user is logged in
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('You must be logged in to perform this action.', 'student-manager')));
            return;
        }
        
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'student_manager_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'student-manager')));
            return;
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('You do not have permission to modify settings.', 'student-manager')));
            return;
        }
        
        // Reset to defaults
        $result = Student_Manager_Display_Options::reset_hours_columns();
        
        if ($result) {
            wp_send_json_success(array(
                'message' => __('Display settings reset to defaults successfully.', 'student-manager')
            ));
        } else {
            wp_send_json_error(array(
                'message' => __('Error resetting display settings.', 'student-manager')
            ));
        }
    }
    
    /**
     * Global Seminars page
     */
    public function global_seminars_page() {
        if (!Student_Manager_Capabilities::current_user_can_edit_students()) {
            wp_die(__('You do not have permission to access this page.', 'student-manager'));
        }
        
        // Check if viewing seminar details
        $seminar_id = isset($_GET['seminar_id']) ? intval($_GET['seminar_id']) : 0;
        
        if ($seminar_id > 0) {
            include STUDENT_MANAGER_PLUGIN_DIR . 'templates/admin/global-seminar-details.php';
        } else {
            include STUDENT_MANAGER_PLUGIN_DIR . 'templates/admin/global-seminars.php';
        }
    }
    
    /**
     * Get global seminars via AJAX
     */
    public function ajax_get_global_seminars() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_view_reports()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        $filters = array();
        if (!empty($_POST['is_active'])) {
            $filters['is_active'] = intval($_POST['is_active']);
        }
        
        $global_seminars = Student_Manager_Global_Seminars::get_instance();
        $seminars = $global_seminars->get_global_seminars($filters);
        
        wp_send_json_success(array('seminars' => $seminars));
    }
    
    /**
     * Save global seminar via AJAX
     */
    public function ajax_save_global_seminar() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_edit_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
            return;
        }
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        $data = array(
            'seminar_name' => sanitize_text_field($_POST['seminar_name']),
            'start_date' => sanitize_text_field($_POST['start_date']),
            'end_date' => !empty($_POST['end_date']) ? sanitize_text_field($_POST['end_date']) : null,
            'hours' => floatval($_POST['hours']),
            'description' => sanitize_textarea_field($_POST['description']),
            'assignment_type' => sanitize_text_field($_POST['assignment_type']),
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        );
        
        // Parse year_level_ids and student_ids
        if (!empty($_POST['year_level_ids'])) {
            $data['year_level_ids'] = array_map('intval', (array)$_POST['year_level_ids']);
        }
        
        if (!empty($_POST['student_ids'])) {
            $data['student_ids'] = array_map('intval', (array)$_POST['student_ids']);
        }
        
        $global_seminars = Student_Manager_Global_Seminars::get_instance();
        
        if ($id > 0) {
            // Update
            $result = $global_seminars->update_global_seminar($id, $data);
            $message = __('Global seminar updated successfully.', 'student-manager');
        } else {
            // Create
            $result = $global_seminars->create_global_seminar($data);
            $id = $result;
            $message = __('Global seminar created successfully.', 'student-manager');
        }
        
        if ($result === false) {
            wp_send_json_error(array('message' => __('Error saving global seminar.', 'student-manager')));
        }
        
        wp_send_json_success(array(
            'message' => $message,
            'id' => $id
        ));
    }
    
    /**
     * Delete global seminar via AJAX
     */
    public function ajax_delete_global_seminar() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_delete_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
            return;
        }
        
        $id = intval($_POST['id']);
        
        $global_seminars = Student_Manager_Global_Seminars::get_instance();
        $result = $global_seminars->delete_global_seminar($id);
        
        if ($result === false) {
            wp_send_json_error(array('message' => __('Error deleting global seminar.', 'student-manager')));
        }
        
        wp_send_json_success(array('message' => __('Global seminar deleted successfully.', 'student-manager')));
    }
    
    /**
     * Get seminar participants via AJAX
     */
    public function ajax_get_seminar_participants() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_view_reports()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        $global_id = intval($_POST['global_id']);
        
        $global_seminars = Student_Manager_Global_Seminars::get_instance();
        $participants = $global_seminars->get_seminar_participants($global_id);
        
        wp_send_json_success(array('participants' => $participants));
    }
    
    /**
     * Get available students for selection
     */
    public function ajax_get_available_students() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_view_reports()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        global $wpdb;
        
        $year_level_id = isset($_POST['year_level_id']) ? intval($_POST['year_level_id']) : 0;
        $global_seminar_id = isset($_POST['global_seminar_id']) ? intval($_POST['global_seminar_id']) : 0;
        
        $where = "deleted_at IS NULL AND status = 'active'";
        if ($year_level_id > 0) {
            $where .= $wpdb->prepare(" AND year_level_id = %d", $year_level_id);
        }
        
        $students = $wpdb->get_results(
            "SELECT id, internal_code, first_name, last_name, full_name, email, year_level_id 
             FROM {$wpdb->prefix}insp_students 
             WHERE $where 
             ORDER BY last_name, first_name"
        );
        
        // Get existing participants for this global seminar
        $participant_ids = array();
        if ($global_seminar_id > 0) {
            $participant_ids = $wpdb->get_col($wpdb->prepare(
                "SELECT DISTINCT student_id 
                 FROM {$wpdb->prefix}insp_student_seminars 
                 WHERE global_seminar_id = %d 
                 AND deleted_at IS NULL",
                $global_seminar_id
            ));
            $participant_ids = array_map('intval', $participant_ids);
        }
        
        wp_send_json_success(array(
            'students' => $students,
            'participant_ids' => $participant_ids
        ));
    }
    
    /**
     * Search students via AJAX
     */
    public function ajax_search_students() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_view_reports()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        global $wpdb;
        
        $search = sanitize_text_field($_POST['search']);
        $year_level_id = isset($_POST['year_level_id']) ? intval($_POST['year_level_id']) : 0;
        $global_seminar_id = isset($_POST['global_seminar_id']) ? intval($_POST['global_seminar_id']) : 0;
        
        $where = "deleted_at IS NULL AND status = 'active'";
        
        if (!empty($search)) {
            $like = '%' . $wpdb->esc_like($search) . '%';
            $where .= $wpdb->prepare(
                " AND (first_name LIKE %s OR last_name LIKE %s OR full_name LIKE %s OR internal_code LIKE %s OR email LIKE %s)",
                $like, $like, $like, $like, $like
            );
        }
        
        if ($year_level_id > 0) {
            $where .= $wpdb->prepare(" AND year_level_id = %d", $year_level_id);
        }
        
        $students = $wpdb->get_results(
            "SELECT id, internal_code, first_name, last_name, full_name, email, year_level_id 
             FROM {$wpdb->prefix}insp_students 
             WHERE $where 
             ORDER BY last_name, first_name 
             LIMIT 50"
        );
        
        // Get existing participants for this global seminar
        $participant_ids = array();
        if ($global_seminar_id > 0) {
            $participant_ids = $wpdb->get_col($wpdb->prepare(
                "SELECT DISTINCT student_id 
                 FROM {$wpdb->prefix}insp_student_seminars 
                 WHERE global_seminar_id = %d 
                 AND deleted_at IS NULL",
                $global_seminar_id
            ));
            $participant_ids = array_map('intval', $participant_ids);
        }
        
        wp_send_json_success(array(
            'students' => $students,
            'participant_ids' => $participant_ids
        ));
    }
    
    /**
     * Bulk update participated status
     */
    public function ajax_bulk_update_participated() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_edit_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
            return;
        }
        
        $global_id = intval($_POST['global_id']);
        $student_ids = array_map('intval', (array)$_POST['student_ids']);
        $participated = intval($_POST['participated']);
        
        $global_seminars = Student_Manager_Global_Seminars::get_instance();
        $count = $global_seminars->bulk_update_participated($global_id, $student_ids, $participated);
        
        wp_send_json_success(array(
            'message' => sprintf(__('%d student(s) updated successfully.', 'student-manager'), $count),
            'count' => $count
        ));
    }
    
    /**
     * Update single seminar field (inline editing)
     */
    public function ajax_update_seminar_field() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_edit_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
            return;
        }
        
        $student_seminar_id = intval($_POST['student_seminar_id']);
        $field = sanitize_key($_POST['field']);
        $value = $_POST['value']; // Sanitization happens in the method
        
        $global_seminars = Student_Manager_Global_Seminars::get_instance();
        $result = $global_seminars->update_student_seminar_field($student_seminar_id, $field, $value);
        
        if ($result === false) {
            wp_send_json_error(array('message' => __('Error updating field.', 'student-manager')));
        }
        
        wp_send_json_success(array('message' => __('Field updated successfully.', 'student-manager')));
    }
    
    /**
     * Assign seminar to students
     */
    public function ajax_assign_seminar_to_students() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_edit_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
            return;
        }
        
        $global_id = intval($_POST['global_id']);
        $assignment_type = sanitize_text_field($_POST['assignment_type']);
        
        $data = array();
        if (!empty($_POST['year_level_ids'])) {
            $data['year_level_ids'] = array_map('intval', (array)$_POST['year_level_ids']);
        }
        if (!empty($_POST['student_ids'])) {
            $data['student_ids'] = array_map('intval', (array)$_POST['student_ids']);
        }
        
        $global_seminars = Student_Manager_Global_Seminars::get_instance();
        $count = $global_seminars->assign_seminar_to_students($global_id, $assignment_type, $data);
        
        wp_send_json_success(array(
            'message' => sprintf(__('%d student(s) assigned successfully.', 'student-manager'), $count),
            'count' => $count
        ));
    }
    
    /**
     * Remove participant from seminar
     */
    public function ajax_remove_seminar_participant() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_delete_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
            return;
        }
        
        $student_seminar_id = intval($_POST['student_seminar_id']);
        
        if (empty($student_seminar_id)) {
            wp_send_json_error(array('message' => __('Invalid participant ID.', 'student-manager')));
            return;
        }
        
        $global_seminars = Student_Manager_Global_Seminars::get_instance();
        $result = $global_seminars->remove_participant($student_seminar_id);
        
        if ($result === false) {
            wp_send_json_error(array('message' => __('Error removing participant.', 'student-manager')));
        }
        
        wp_send_json_success(array('message' => __('Participant removed successfully.', 'student-manager')));
    }
}