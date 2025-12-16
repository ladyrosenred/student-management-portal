<?php
/**
 * Auto Student Creator class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_Auto_Student_Creator {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('user_register', array($this, 'on_user_register'));
        add_action('set_user_role', array($this, 'on_user_role_change'), 10, 3);
    }
    
    /**
     * Handle new user registration
     */
    public function on_user_register($user_id) {
        $user = get_user_by('ID', $user_id);
        if (!$user) {
            return;
        }
        
        $this->maybe_create_student_record($user_id, $user->roles);
    }
    
    /**
     * Handle user role changes
     */
    public function on_user_role_change($user_id, $role, $old_roles) {
        $user = get_user_by('ID', $user_id);
        if (!$user) {
            return;
        }
        
        $this->maybe_create_student_record($user_id, $user->roles);
    }
    
    /**
     * Check if student record should be created and create it
     */
    private function maybe_create_student_record($user_id, $user_roles) {
        // Get plugin settings
        $settings = get_option('student_manager_settings', array());
        
        // Check if auto creation is enabled
        if (empty($settings['auto_create_students'])) {
            return;
        }
        
        // Check if user has any of the configured roles
        $auto_roles = isset($settings['auto_create_roles']) ? $settings['auto_create_roles'] : array();
        if (empty($auto_roles)) {
            return;
        }
        
        $should_create = false;
        foreach ($user_roles as $role) {
            if (in_array($role, $auto_roles)) {
                $should_create = true;
                break;
            }
        }
        
        if (!$should_create) {
            return;
        }
        
        // Check if student record already exists for this user ID
        global $wpdb;
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}insp_students WHERE user_id = %d AND deleted_at IS NULL",
            $user_id
        ));
        
        if ($existing) {
            return; // Student record already exists for this user
        }
        
        // Check if there's an existing student record with the same email but no user_id
        $user = get_user_by('ID', $user_id);
        if ($user && $user->user_email) {
            $existing_student = $wpdb->get_row($wpdb->prepare(
                "SELECT id, email FROM {$wpdb->prefix}insp_students WHERE email = %s AND (user_id IS NULL OR user_id = 0) AND deleted_at IS NULL",
                $user->user_email
            ));
            
            if ($existing_student) {
                // Link existing student record to this WordPress user
                $this->link_existing_student_record($user_id, $existing_student->id);
                return;
            }
        }
        
        // Create new student record
        $this->create_student_record($user_id);
    }
    
    /**
     * Create student record for user
     */
    private function create_student_record($user_id) {
        global $wpdb;
        
        $user = get_user_by('ID', $user_id);
        if (!$user) {
            return false;
        }
        
        // Get user data for auto-population
        $first_name = get_user_meta($user_id, 'first_name', true);
        $last_name = get_user_meta($user_id, 'last_name', true);
        
        // If no first/last name in meta, try to parse display_name
        if (empty($first_name) && empty($last_name) && !empty($user->display_name)) {
            $name_parts = explode(' ', trim($user->display_name), 2);
            $first_name = $name_parts[0];
            $last_name = isset($name_parts[1]) ? $name_parts[1] : '';
        }
        
        $data = array(
            'user_id' => $user_id,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $user->user_email,
            'internal_code' => '', // Empty, can be filled later
            'status' => 'active',
            'total_hours' => 0,
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql'),
            'created_by' => 0, // System created
            'updated_by' => 0
        );
        
        $result = $wpdb->insert(
            $wpdb->prefix . 'insp_students',
            $data,
            array('%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%d', '%d')
        );
        
        if ($result === false) {
            return false;
        }
        
        $student_id = $wpdb->insert_id;
        
        // Log the action
        if (class_exists('Student_Manager_Audit_Logger')) {
            Student_Manager_Audit_Logger::log('student', $student_id, 'auto_created', array(
                'user_id' => $user_id,
                'user_email' => $user->user_email,
                'user_roles' => $user->roles,
                'trigger' => 'user_registration'
            ));
        }
        
        return $student_id;
    }
    
    /**
     * Link existing student record to WordPress user
     */
    private function link_existing_student_record($user_id, $student_id) {
        global $wpdb;
        
        $user = get_user_by('ID', $user_id);
        if (!$user) {
            return false;
        }
        
        // Update the student record with the WordPress user ID
        $result = $wpdb->update(
            $wpdb->prefix . 'insp_students',
            array(
                'user_id' => $user_id,
                'updated_at' => current_time('mysql'),
                'updated_by' => 0 // System updated
            ),
            array('id' => $student_id),
            array('%d', '%s', '%d'),
            array('%d')
        );
        
        if ($result === false) {
            return false;
        }
        
        // Get user data for potential updates
        $first_name = get_user_meta($user_id, 'first_name', true);
        $last_name = get_user_meta($user_id, 'last_name', true);
        
        // If no first/last name in meta, try to parse display_name
        if (empty($first_name) && empty($last_name) && !empty($user->display_name)) {
            $name_parts = explode(' ', trim($user->display_name), 2);
            $first_name = $name_parts[0];
            $last_name = isset($name_parts[1]) ? $name_parts[1] : '';
        }
        
        // Update student record with WordPress user data if available
        $update_data = array();
        if (!empty($first_name)) {
            $update_data['first_name'] = $first_name;
        }
        if (!empty($last_name)) {
            $update_data['last_name'] = $last_name;
        }
        
        if (!empty($update_data)) {
            $update_data['updated_at'] = current_time('mysql');
            $update_data['updated_by'] = 0;
            
            $format = array_fill(0, count($update_data), '%s');
            $format[array_search('updated_by', array_keys($update_data))] = '%d';
            
            $wpdb->update(
                $wpdb->prefix . 'insp_students',
                $update_data,
                array('id' => $student_id),
                $format,
                array('%d')
            );
        }
        
        // Log the linking action
        if (class_exists('Student_Manager_Audit_Logger')) {
            Student_Manager_Audit_Logger::log('student', $student_id, 'linked_to_user', array(
                'user_id' => $user_id,
                'user_email' => $user->user_email,
                'user_roles' => $user->roles,
                'trigger' => 'user_registration_email_match'
            ));
        }
        
        return true;
    }
}

// Initialize the auto student creator
Student_Manager_Auto_Student_Creator::get_instance();
