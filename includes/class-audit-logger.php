<?php
/**
 * Audit Logger class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_Audit_Logger {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Add GDPR privacy hooks
        add_action('wp_privacy_personal_data_exporters', array($this, 'register_privacy_exporter'));
        add_action('wp_privacy_personal_data_erasers', array($this, 'register_privacy_eraser'));
    }
    
    public static function log($entity_type, $entity_id, $action, $payload = null, $student_id = null) {
        global $wpdb;
        
        try {
            $table = $wpdb->prefix . 'insp_student_audit';
            
            // Check if table exists
            $table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table));
            if (!$table_exists) {
                error_log('Audit Logger Error: Table ' . $table . ' does not exist');
                return false;
            }
            
            // Auto-determine student_id if not provided
            if ($student_id === null) {
                $student_id = self::get_student_id_for_entity($entity_type, $entity_id);
            }
            
            $data = array(
                'entity_type' => sanitize_text_field($entity_type),
                'entity_id' => intval($entity_id),
                'student_id' => $student_id ? intval($student_id) : null,
                'action' => sanitize_text_field($action),
                'changed_by' => get_current_user_id(),
                'changed_at' => current_time('mysql'),
                'payload' => $payload ? wp_json_encode($payload) : null
            );
            
            $result = $wpdb->insert($table, $data);
            
            if ($result === false) {
                error_log('Audit Logger Error: Failed to insert data. MySQL Error: ' . $wpdb->last_error);
                error_log('Audit Logger Data: ' . print_r($data, true));
                return false;
            }
            
            return $result;
            
        } catch (Exception $e) {
            error_log('Audit Logger Exception: ' . $e->getMessage());
            return false;
        }
    }
    
    private static function get_student_id_for_entity($entity_type, $entity_id) {
        global $wpdb;
        
        try {
            switch ($entity_type) {
                case 'student':
                case 'students': // Handle both singular and plural
                    return $entity_id;
                    
                case 'hours':
                    $student_id = $wpdb->get_var($wpdb->prepare(
                        "SELECT student_id FROM {$wpdb->prefix}insp_student_hours WHERE id = %d",
                        $entity_id
                    ));
                    if ($wpdb->last_error) {
                        error_log('Audit Logger: Error getting student_id for hours entity: ' . $wpdb->last_error);
                    }
                    return $student_id;
                    
                case 'exam':
                case 'exams': // Handle both singular and plural
                    $student_id = $wpdb->get_var($wpdb->prepare(
                        "SELECT student_id FROM {$wpdb->prefix}insp_student_exams WHERE id = %d",
                        $entity_id
                    ));
                    if ($wpdb->last_error) {
                        error_log('Audit Logger: Error getting student_id for exam entity: ' . $wpdb->last_error);
                    }
                    return $student_id;
                    
                case 'seminar':
                case 'seminars': // Handle both singular and plural
                    $student_id = $wpdb->get_var($wpdb->prepare(
                        "SELECT student_id FROM {$wpdb->prefix}insp_student_seminars WHERE id = %d",
                        $entity_id
                    ));
                    if ($wpdb->last_error) {
                        error_log('Audit Logger: Error getting student_id for seminar entity: ' . $wpdb->last_error);
                    }
                    return $student_id;
                    
                case 'tuition_fee':
                    $student_id = $wpdb->get_var($wpdb->prepare(
                        "SELECT student_id FROM {$wpdb->prefix}insp_student_tuition_fees WHERE id = %d",
                        $entity_id
                    ));
                    if ($wpdb->last_error) {
                        error_log('Audit Logger: Error getting student_id for tuition_fee entity: ' . $wpdb->last_error);
                    }
                    return $student_id;
                    
                case 'fluentcrm_note':
                case 'system':
                    // These don't have a direct student_id relationship
                    return null;
                    
                default:
                    error_log('Audit Logger: Unknown entity type: ' . $entity_type);
                    return null;
            }
        } catch (Exception $e) {
            error_log('Audit Logger Exception in get_student_id_for_entity: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Debug function to check audit logger status
     */
    public static function debug_status() {
        global $wpdb;
        
        $table = $wpdb->prefix . 'insp_student_audit';
        
        // Check if table exists
        $table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table));
        
        $status = array(
            'table_exists' => (bool) $table_exists,
            'table_name' => $table,
            'current_user_id' => get_current_user_id(),
            'current_time' => current_time('mysql'),
            'last_entries' => array()
        );
        
        if ($table_exists) {
            // Get last 5 entries
            $last_entries = $wpdb->get_results(
                "SELECT * FROM $table ORDER BY changed_at DESC LIMIT 5",
                ARRAY_A
            );
            $status['last_entries'] = $last_entries;
            $status['total_entries'] = $wpdb->get_var("SELECT COUNT(*) FROM $table");
        }
        
        error_log('Audit Logger Debug Status: ' . print_r($status, true));
        return $status;
    }
    
    /**
     * Test function to verify audit logger is working
     */
    public static function test_log($student_id = 1) {
        $result = self::log('student', $student_id, 'test_entry', array('test' => 'data', 'timestamp' => current_time('mysql')));
        error_log('Audit Logger Test Result: ' . ($result ? 'SUCCESS' : 'FAILED'));
        
        // Also test retrieval
        $logs = self::get_student_audit_logs_simple($student_id, 5);
        error_log('Audit Logger Test - Retrieved ' . count($logs) . ' logs for student ' . $student_id);
        
        return $result;
    }
    
    public static function get_audit_logs($args = array()) {
        global $wpdb;
        
        $defaults = array(
            'entity_type' => '',
            'entity_id' => '',
            'action' => '',
            'user_id' => '',
            'date_from' => '',
            'date_to' => '',
            'per_page' => 50,
            'page' => 1,
            'orderby' => 'changed_at',
            'order' => 'DESC'
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $where = array('1=1');
        $where_values = array();
        
        if (!empty($args['entity_type'])) {
            $where[] = 'entity_type = %s';
            $where_values[] = $args['entity_type'];
        }
        
        if (!empty($args['entity_id'])) {
            $where[] = 'entity_id = %d';
            $where_values[] = $args['entity_id'];
        }
        
        if (!empty($args['action'])) {
            $where[] = 'action = %s';
            $where_values[] = $args['action'];
        }
        
        if (!empty($args['user_id'])) {
            $where[] = 'changed_by = %d';
            $where_values[] = $args['user_id'];
        }
        
        if (!empty($args['date_from'])) {
            $where[] = 'changed_at >= %s';
            $where_values[] = $args['date_from'] . ' 00:00:00';
        }
        
        if (!empty($args['date_to'])) {
            $where[] = 'changed_at <= %s';
            $where_values[] = $args['date_to'] . ' 23:59:59';
        }
        
        $where_clause = 'WHERE ' . implode(' AND ', $where);
        $offset = ($args['page'] - 1) * $args['per_page'];
        
        $orderby = sanitize_sql_orderby($args['orderby'] . ' ' . $args['order']);
        
        $table = $wpdb->prefix . 'insp_student_audit';
        $sql = "SELECT * FROM $table $where_clause ORDER BY $orderby LIMIT %d OFFSET %d";
        $where_values[] = $args['per_page'];
        $where_values[] = $offset;
        
        if (!empty($where_values)) {
            return $wpdb->get_results($wpdb->prepare($sql, $where_values));
        }
        
        return $wpdb->get_results($sql);
    }
    
    public static function count_audit_logs($args = array()) {
        global $wpdb;
        
        $where = array('1=1');
        $where_values = array();
        
        if (!empty($args['entity_type'])) {
            $where[] = 'entity_type = %s';
            $where_values[] = $args['entity_type'];
        }
        
        if (!empty($args['entity_id'])) {
            $where[] = 'entity_id = %d';
            $where_values[] = $args['entity_id'];
        }
        
        if (!empty($args['action'])) {
            $where[] = 'action = %s';
            $where_values[] = $args['action'];
        }
        
        if (!empty($args['user_id'])) {
            $where[] = 'changed_by = %d';
            $where_values[] = $args['user_id'];
        }
        
        if (!empty($args['date_from'])) {
            $where[] = 'changed_at >= %s';
            $where_values[] = $args['date_from'] . ' 00:00:00';
        }
        
        if (!empty($args['date_to'])) {
            $where[] = 'changed_at <= %s';
            $where_values[] = $args['date_to'] . ' 23:59:59';
        }
        
        $where_clause = 'WHERE ' . implode(' AND ', $where);
        $table = $wpdb->prefix . 'insp_student_audit';
        $sql = "SELECT COUNT(*) FROM $table $where_clause";
        
        if (!empty($where_values)) {
            return $wpdb->get_var($wpdb->prepare($sql, $where_values));
        }
        
        return $wpdb->get_var($sql);
    }
    
    public static function get_student_audit_logs($student_id, $args = array()) {
        $args['entity_type'] = 'student';
        $args['entity_id'] = $student_id;
        
        return self::get_audit_logs($args);
    }
    
    public static function get_student_audit_logs_simple($student_id, $limit = 50) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'insp_student_audit';
        
        // Check if student_id column exists (for backwards compatibility)
        $columns = $wpdb->get_col("DESCRIBE $table");
        $has_student_id = in_array('student_id', $columns);
        
        if ($has_student_id) {
            // Use the new student_id field - include both direct student records and related records
            $sql = $wpdb->prepare(
                "SELECT * FROM $table 
                 WHERE student_id = %d OR (entity_type IN ('student', 'students') AND entity_id = %d)
                 ORDER BY changed_at DESC 
                 LIMIT %d",
                $student_id,
                $student_id,
                $limit
            );
            
            $results = $wpdb->get_results($sql);
            
            return $results;
        } else {
            // Fallback to the old complex query with all entity types
            return $wpdb->get_results($wpdb->prepare(
                "SELECT sa.* FROM $table sa
                 WHERE (sa.entity_type IN ('student', 'students') AND sa.entity_id = %d)
                    OR (sa.entity_type = 'hours' AND sa.entity_id IN (
                        SELECT id FROM {$wpdb->prefix}insp_student_hours WHERE student_id = %d
                    ))
                    OR (sa.entity_type IN ('exam', 'exams') AND sa.entity_id IN (
                        SELECT id FROM {$wpdb->prefix}insp_student_exams WHERE student_id = %d
                    ))
                    OR (sa.entity_type IN ('seminar', 'seminars') AND sa.entity_id IN (
                        SELECT id FROM {$wpdb->prefix}insp_student_seminars WHERE student_id = %d
                    ))
                    OR (sa.entity_type = 'tuition_fee' AND sa.entity_id IN (
                        SELECT id FROM {$wpdb->prefix}insp_student_tuition_fees WHERE student_id = %d
                    ))
                 ORDER BY sa.changed_at DESC 
                 LIMIT %d",
                $student_id, $student_id, $student_id, $student_id, $student_id, $limit
            ));
        }
    }
    
    public static function cleanup_old_logs($days = 365) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'insp_student_audit';
        $cutoff_date = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        return $wpdb->query($wpdb->prepare(
            "DELETE FROM $table WHERE changed_at < %s",
            $cutoff_date
        ));
    }
    
    public function register_privacy_exporter($exporters) {
        $exporters['student-manager'] = array(
            'exporter_friendly_name' => __('Student Manager', 'student-manager'),
            'callback' => array($this, 'privacy_exporter')
        );
        
        return $exporters;
    }
    
    public function privacy_exporter($email_address, $page = 1) {
        $per_page = 500;
        $page = (int) $page;
        
        $export_items = array();
        
        // Find user by email
        $user = get_user_by('email', $email_address);
        if (!$user) {
            return array(
                'data' => $export_items,
                'done' => true
            );
        }
        
        // Get student record
        global $wpdb;
        $student = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}insp_students WHERE user_id = %d AND deleted_at IS NULL",
            $user->ID
        ));
        
        if (!$student) {
            return array(
                'data' => $export_items,
                'done' => true
            );
        }
        
        // Export student data
        if ($page === 1) {
            $student_data = array(
                array(
                    'name' => __('Student ID', 'student-manager'),
                    'value' => $student->id
                ),
                array(
                    'name' => __('Internal Code', 'student-manager'),
                    'value' => $student->internal_code ?: __('None', 'student-manager')
                ),
                array(
                    'name' => __('Status', 'student-manager'),
                    'value' => $student->status
                ),
                array(
                    'name' => __('Total Hours', 'student-manager'),
                    'value' => $student->total_hours
                ),
                array(
                    'name' => __('Created', 'student-manager'),
                    'value' => $student->created_at
                ),
                array(
                    'name' => __('Last Updated', 'student-manager'),
                    'value' => $student->updated_at
                )
            );
            
            $export_items[] = array(
                'group_id' => 'student-manager',
                'group_label' => __('Student Manager - Student Data', 'student-manager'),
                'item_id' => 'student-' . $student->id,
                'data' => $student_data
            );
        }
        
        // Export hours data
        $offset = ($page - 1) * $per_page;
        $hours = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}insp_student_hours 
             WHERE student_id = %d AND deleted_at IS NULL 
             ORDER BY date DESC 
             LIMIT %d OFFSET %d",
            $student->id,
            $per_page,
            $offset
        ));
        
        foreach ($hours as $hour) {
            $hour_data = array(
                array(
                    'name' => __('Date', 'student-manager'),
                    'value' => $hour->date
                ),
                array(
                    'name' => __('Type', 'student-manager'),
                    'value' => $hour->type
                ),
                array(
                    'name' => __('Minutes', 'student-manager'),
                    'value' => $hour->practice_minutes
                ),
                array(
                    'name' => __('Note', 'student-manager'),
                    'value' => $hour->note ?: __('None', 'student-manager')
                ),
                array(
                    'name' => __('Source', 'student-manager'),
                    'value' => $hour->source ?: __('Manual', 'student-manager')
                ),
                array(
                    'name' => __('Created', 'student-manager'),
                    'value' => $hour->created_at
                )
            );
            
            $export_items[] = array(
                'group_id' => 'student-manager',
                'group_label' => __('Student Manager - Hours Data', 'student-manager'),
                'item_id' => 'hour-' . $hour->id,
                'data' => $hour_data
            );
        }
        
        $done = count($hours) < $per_page;
        
        return array(
            'data' => $export_items,
            'done' => $done
        );
    }
    
    public function register_privacy_eraser($erasers) {
        $erasers['student-manager'] = array(
            'eraser_friendly_name' => __('Student Manager', 'student-manager'),
            'callback' => array($this, 'privacy_eraser')
        );
        
        return $erasers;
    }
    
    public function privacy_eraser($email_address, $page = 1) {
        $per_page = 500;
        $page = (int) $page;
        
        $items_removed = false;
        $items_retained = false;
        $messages = array();
        
        // Find user by email
        $user = get_user_by('email', $email_address);
        if (!$user) {
            return array(
                'items_removed' => $items_removed,
                'items_retained' => $items_retained,
                'messages' => $messages,
                'done' => true
            );
        }
        
        // Get student record
        global $wpdb;
        $student = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}insp_students WHERE user_id = %d AND deleted_at IS NULL",
            $user->ID
        ));
        
        if (!$student) {
            return array(
                'items_removed' => $items_removed,
                'items_retained' => $items_retained,
                'messages' => $messages,
                'done' => true
            );
        }
        
        // Anonymize student data
        if ($page === 1) {
            $result = $wpdb->update(
                $wpdb->prefix . 'insp_students',
                array(
                    'user_id' => null,
                    'internal_code' => 'ANONYMIZED-' . $student->id,
                    'updated_at' => current_time('mysql'),
                    'updated_by' => get_current_user_id()
                ),
                array('id' => $student->id)
            );
            
            if ($result !== false) {
                $items_removed = true;
                $messages[] = __('Student data anonymized.', 'student-manager');
                
                // Log the anonymization
                self::log('student', $student->id, 'anonymize', array(
                    'reason' => 'GDPR data erasure request',
                    'email' => $email_address
                ));
            }
        }
        
        return array(
            'items_removed' => $items_removed,
            'items_retained' => $items_retained,
            'messages' => $messages,
            'done' => true
        );
    }
}

// Schedule weekly cleanup of old audit logs
if (!wp_next_scheduled('student_manager_cleanup_audit_logs')) {
    wp_schedule_event(time(), 'weekly', 'student_manager_cleanup_audit_logs');
}

add_action('student_manager_cleanup_audit_logs', function() {
    Student_Manager_Audit_Logger::cleanup_old_logs(365); // Keep logs for 1 year
});
