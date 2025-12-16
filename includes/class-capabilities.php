<?php
/**
 * Capabilities management class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_Capabilities {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Constructor logic if needed
    }
    
    public static function add_capabilities() {
        $capabilities = array(
            'manage_students',
            'edit_students', 
            'delete_students',
            'import_students',
            'view_student_reports'
        );
        
        // Add capabilities to administrator
        $admin_role = get_role('administrator');
        if ($admin_role) {
            foreach ($capabilities as $cap) {
                $admin_role->add_cap($cap);
            }
        }
        
        // Add limited capabilities to editor
        $editor_role = get_role('editor');
        if ($editor_role) {
            $editor_role->add_cap('edit_students');
            $editor_role->add_cap('view_student_reports');
        }
        
        // Create custom coordinator role
        add_role('student_coordinator', __('Student Coordinator', 'student-manager'), array(
            'read' => true,
            'manage_students' => true,
            'import_students' => true,
            'view_student_reports' => true
        ));
    }
    
    public static function remove_capabilities() {
        $capabilities = array(
            'manage_students',
            'edit_students',
            'delete_students', 
            'import_students',
            'view_student_reports'
        );
        
        // Remove from all roles
        $roles = array('administrator', 'editor');
        foreach ($roles as $role_name) {
            $role = get_role($role_name);
            if ($role) {
                foreach ($capabilities as $cap) {
                    $role->remove_cap($cap);
                }
            }
        }
        
        // Remove custom role
        remove_role('student_coordinator');
    }
    
    public static function current_user_can_manage_students() {
        return current_user_can('manage_students');
    }
    
    public static function current_user_can_edit_students() {
        return current_user_can('edit_students') || current_user_can('manage_students');
    }
    
    public static function current_user_can_delete_students() {
        return current_user_can('delete_students') || current_user_can('manage_students');
    }
    
    public static function current_user_can_import_students() {
        return current_user_can('import_students') || current_user_can('manage_students');
    }
    
    public static function current_user_can_view_reports() {
        return current_user_can('view_student_reports') || current_user_can('manage_students');
    }
    
    public static function current_user_can_manage_settings() {
        return current_user_can('manage_options') || current_user_can('manage_students');
    }
}
