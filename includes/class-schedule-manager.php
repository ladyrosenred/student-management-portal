<?php
/**
 * Student Manager Schedule Editor
 * 
 * Handles schedule management with dynamic columns and year level filtering
 * 
 * @package StudentManager
 * @version 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_Schedule_Editor {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'), 17);
        add_action('wp_ajax_sm_save_schedule', array($this, 'ajax_save_schedule'));
        add_action('wp_ajax_sm_get_schedule', array($this, 'ajax_get_schedule_data'));
        add_action('wp_ajax_sm_delete_schedule', array($this, 'ajax_delete_schedule'));
    }
    
    /**
     * Add admin menu for schedule management
     */
    public function add_admin_menu() {
        if (!Student_Manager_Capabilities::current_user_can_view_reports()) {
            return;
        }
        
        add_submenu_page(
            'student-manager',
            __('Schedule Editor', 'student-manager'),
            __('Schedule Editor', 'student-manager'),
            'manage_students',
            'student-schedule-editor',
            array($this, 'schedule_editor_page')
        );
    }
    
    /**
     * Schedule editor management page
     */
    public function schedule_editor_page() {
        global $wpdb;
        
        $year_levels = Student_Manager_Year_Levels::get_all_year_levels();
        $schedules_table = $wpdb->prefix . 'insp_student_schedules';
        
        // Get schedules with year level info
        $schedules = $wpdb->get_results("
            SELECT s.*, yl.name as year_level_name, yl.code as year_level_code
            FROM $schedules_table s
            LEFT JOIN {$wpdb->prefix}insp_student_year_levels yl ON s.year_level_id = yl.id
            WHERE s.deleted_at IS NULL
            ORDER BY s.created_at DESC
        ");
        
        include STUDENT_MANAGER_PLUGIN_DIR . 'templates/admin/schedule-editor.php';
    }
    
    /**
     * Save schedule via AJAX
     */
    public function ajax_save_schedule() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_edit_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        global $wpdb;
        $schedules_table = $wpdb->prefix . 'insp_student_schedules';
        $rows_table = $wpdb->prefix . 'insp_student_schedule_rows';
        
        $columns = isset($_POST['columns']) ? $_POST['columns'] : array();
        if (!is_array($columns)) {
            $columns = array();
        }
        
        $schedule_data = array(
            'title' => sanitize_text_field($_POST['title']),
            'description' => sanitize_textarea_field(isset($_POST['description']) ? $_POST['description'] : ''),
            'year_level_id' => !empty($_POST['year_level_id']) ? intval($_POST['year_level_id']) : null,
            'columns_config' => json_encode(array_map('sanitize_text_field', $columns)),
            'header_color' => isset($_POST['header_color']) ? sanitize_hex_color($_POST['header_color']) : '#3B82F6',
            'is_active' => intval(isset($_POST['is_active']) ? $_POST['is_active'] : 0)
        );
        
        // Debug logging
        error_log('Schedule save data: ' . print_r($_POST, true));
        error_log('Columns: ' . print_r($columns, true));
        error_log('Schedule data: ' . print_r($schedule_data, true));
        
        // Additional validation for header_color
        if (!empty($_POST['header_color']) && !preg_match('/^#[a-fA-F0-9]{6}$/', $_POST['header_color'])) {
            wp_send_json_error(__('Invalid header color format.', 'student-manager'));
        }
        
        // Validate required fields
        if (empty($schedule_data['title'])) {
            wp_send_json_error(__('Title is required.', 'student-manager'));
        }
        
        if (empty($columns)) {
            wp_send_json_error(__('Columns are required.', 'student-manager'));
        }
        
        $current_user_id = get_current_user_id();
        $schedule_id = !empty($_POST['schedule_id']) ? intval($_POST['schedule_id']) : null;
        
        if ($schedule_id) {
            // Update existing schedule
            $schedule_data['updated_by'] = $current_user_id;
            $result = $wpdb->update($schedules_table, $schedule_data, array('id' => $schedule_id));
            
            if ($result === false) {
                error_log('Schedule update failed: ' . $wpdb->last_error);
                wp_send_json_error(__('Error updating schedule: ', 'student-manager') . $wpdb->last_error);
            }
            
            // Delete existing rows
            $wpdb->update(
                $rows_table,
                array('deleted_at' => current_time('mysql')),
                array('schedule_id' => $schedule_id),
                array('%s'),
                array('%d')
            );
        } else {
            // Insert new schedule
            $schedule_data['created_by'] = $current_user_id;
            $schedule_data['updated_by'] = $current_user_id;
            
            $result = $wpdb->insert($schedules_table, $schedule_data);
            
            if ($result === false) {
                error_log('Schedule insert failed: ' . $wpdb->last_error);
                wp_send_json_error(__('Error saving schedule: ', 'student-manager') . $wpdb->last_error);
            }
            
            $schedule_id = $wpdb->insert_id;
        }
        
        // Save rows
        if (!empty($_POST['rows']) && is_array($_POST['rows'])) {
            foreach ($_POST['rows'] as $index => $row_data) {
                if (is_array($row_data) && !empty(array_filter($row_data))) {
                    $row_insert_data = array(
                        'schedule_id' => $schedule_id,
                        'row_data' => json_encode(array_map('sanitize_text_field', $row_data)),
                        'sort_order' => $index,
                        'created_by' => $current_user_id,
                        'updated_by' => $current_user_id
                    );
                    
                    $wpdb->insert($rows_table, $row_insert_data);
                }
            }
        }
        
        wp_send_json_success(array('message' => __('Schedule saved successfully.', 'student-manager')));
    }
    
    /**
     * Get schedule data via AJAX
     */
    public function ajax_get_schedule_data() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_view_reports()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        $schedule_id = intval($_POST['schedule_id']);
        
        if (!$schedule_id) {
            wp_send_json_error(__('Invalid schedule ID.', 'student-manager'));
        }
        
        global $wpdb;
        $schedules_table = $wpdb->prefix . 'insp_student_schedules';
        $rows_table = $wpdb->prefix . 'insp_student_schedule_rows';
        
        $schedule = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $schedules_table WHERE id = %d AND deleted_at IS NULL",
            $schedule_id
        ));
        
        if (!$schedule) {
            wp_send_json_error(__('Schedule not found.', 'student-manager'));
        }
        
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $rows_table WHERE schedule_id = %d AND deleted_at IS NULL ORDER BY sort_order ASC",
            $schedule_id
        ));
        
        wp_send_json_success(array(
            'schedule' => $schedule,
            'rows' => $rows
        ));
    }
    
    /**
     * Delete schedule via AJAX
     */
    public function ajax_delete_schedule() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_delete_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        $schedule_id = intval($_POST['schedule_id']);
        
        if (!$schedule_id) {
            wp_send_json_error(__('Invalid schedule ID.', 'student-manager'));
        }
        
        global $wpdb;
        $schedules_table = $wpdb->prefix . 'insp_student_schedules';
        $rows_table = $wpdb->prefix . 'insp_student_schedule_rows';
        
        $current_time = current_time('mysql');
        $current_user_id = get_current_user_id();
        
        // Soft delete schedule and rows
        $wpdb->update(
            $schedules_table,
            array('deleted_at' => $current_time, 'updated_by' => $current_user_id),
            array('id' => $schedule_id)
        );
        
        $wpdb->update(
            $rows_table,
            array('deleted_at' => $current_time),
            array('schedule_id' => $schedule_id)
        );
        
        wp_send_json_success(array('message' => __('Schedule deleted successfully.', 'student-manager')));
    }
    
    /**
     * Get schedules for display
     */
    public static function get_schedules($filters = array()) {
        global $wpdb;
        $schedules_table = $wpdb->prefix . 'insp_student_schedules';
        $rows_table = $wpdb->prefix . 'insp_student_schedule_rows';
        
        $where_conditions = array('s.deleted_at IS NULL', 's.is_active = 1');
        $where_params = array();
        
        if (isset($filters['year_level_id']) && $filters['year_level_id']) {
            $where_conditions[] = "(s.year_level_id = %d OR s.year_level_id IS NULL)";
            $where_params[] = $filters['year_level_id'];
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $sql = "
            SELECT s.*, yl.name as year_level_name, yl.code as year_level_code
            FROM $schedules_table s
            LEFT JOIN {$wpdb->prefix}insp_student_year_levels yl ON s.year_level_id = yl.id
            WHERE $where_clause
            ORDER BY s.created_at DESC
        ";
        
        if (!empty($where_params)) {
            return $wpdb->get_results($wpdb->prepare($sql, $where_params));
        } else {
            return $wpdb->get_results($sql);
        }
    }
    
    /**
     * Get schedule with rows
     */
    public static function get_schedule_with_rows($schedule_id) {
        global $wpdb;
        $schedules_table = $wpdb->prefix . 'insp_student_schedules';
        $rows_table = $wpdb->prefix . 'insp_student_schedule_rows';
        
        $schedule = $wpdb->get_row($wpdb->prepare(
            "SELECT s.*, yl.name as year_level_name, yl.code as year_level_code
             FROM $schedules_table s
             LEFT JOIN {$wpdb->prefix}insp_student_year_levels yl ON s.year_level_id = yl.id
             WHERE s.id = %d AND s.deleted_at IS NULL AND s.is_active = 1",
            $schedule_id
        ));
        
        if (!$schedule) {
            return null;
        }
        
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $rows_table WHERE schedule_id = %d AND deleted_at IS NULL ORDER BY sort_order ASC",
            $schedule_id
        ));
        
        return array(
            'schedule' => $schedule,
            'rows' => $rows
        );
    }
}
