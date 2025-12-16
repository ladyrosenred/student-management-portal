<?php
/**
 * Global Seminars Management Class
 * 
 * Handles centralized seminar management with automatic assignment
 * based on year levels, all students, or manual selection.
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_Global_Seminars {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Hooks will be added here
        add_action('student_manager_student_created', array($this, 'auto_assign_to_new_student'), 10, 2);
        add_action('student_year_level_changed', array($this, 'auto_assign_new_year_seminars'), 10, 3);
    }
    
    /**
     * Get all global seminars with filters
     * 
     * @param array $filters Optional filters
     * @return array List of global seminars
     */
    public function get_global_seminars($filters = array()) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_global_seminars';
        
        $where = array('deleted_at IS NULL');
        
        if (!empty($filters['is_active'])) {
            $where[] = $wpdb->prepare('is_active = %d', $filters['is_active']);
        }
        
        if (!empty($filters['assignment_type'])) {
            $where[] = $wpdb->prepare('assignment_type = %s', $filters['assignment_type']);
        }
        
        $where_sql = implode(' AND ', $where);
        $order = !empty($filters['order']) ? $filters['order'] : 'start_date DESC';
        
        $sql = "SELECT * FROM $table WHERE $where_sql ORDER BY $order";
        
        $results = $wpdb->get_results($sql);
        
        // Enrich with participant counts
        foreach ($results as &$seminar) {
            $seminar->participant_count = $this->get_participant_count($seminar->id);
            $seminar->year_levels = $this->get_seminar_year_levels($seminar->id);
            $seminar->students = $this->get_seminar_students($seminar->id);
        }
        
        return $results;
    }
    
    /**
     * Get single global seminar by ID
     * 
     * @param int $id Global seminar ID
     * @return object|null Seminar data or null
     */
    public function get_global_seminar($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_global_seminars';
        
        $seminar = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d AND deleted_at IS NULL",
            $id
        ));
        
        if ($seminar) {
            $seminar->participant_count = $this->get_participant_count($id);
            $seminar->year_levels = $this->get_seminar_year_levels($id);
            $seminar->selected_students = $this->get_seminar_students($id);
        }
        
        return $seminar;
    }
    
    /**
     * Create new global seminar and assign to students
     * 
     * @param array $data Seminar data
     * @return int|false Global seminar ID or false on failure
     */
    public function create_global_seminar($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_global_seminars';
        
        // Validate required fields
        if (empty($data['seminar_name']) || empty($data['start_date'])) {
            return false;
        }
        
        // Prepare data
        $insert_data = array(
            'seminar_name' => sanitize_text_field($data['seminar_name']),
            'start_date' => sanitize_text_field($data['start_date']),
            'end_date' => !empty($data['end_date']) ? sanitize_text_field($data['end_date']) : null,
            'hours' => !empty($data['hours']) ? floatval($data['hours']) : 0,
            'description' => !empty($data['description']) ? sanitize_textarea_field($data['description']) : null,
            'assignment_type' => !empty($data['assignment_type']) ? sanitize_text_field($data['assignment_type']) : 'manual',
            'is_active' => isset($data['is_active']) ? intval($data['is_active']) : 1,
            'created_at' => current_time('mysql'),
            'created_by' => get_current_user_id()
        );
        
        $result = $wpdb->insert($table, $insert_data);
        
        if ($result === false) {
            return false;
        }
        
        $global_seminar_id = $wpdb->insert_id;
        
        // Assign to students based on assignment type
        $this->assign_seminar_to_students($global_seminar_id, $data['assignment_type'], $data);
        
        // Log audit trail
        try {
            Student_Manager_Audit_Logger::log('global_seminar', $global_seminar_id, 'create', array(
                'seminar_name' => $data['seminar_name'],
                'assignment_type' => $data['assignment_type']
            ));
        } catch (Exception $e) {
            error_log('Audit log error in global seminar create: ' . $e->getMessage());
        }
        
        return $global_seminar_id;
    }
    
    /**
     * Update global seminar and sync student records
     * 
     * @param int $id Global seminar ID
     * @param array $data Updated data
     * @return bool Success status
     */
    public function update_global_seminar($id, $data) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_global_seminars';
        
        $update_data = array(
            'updated_at' => current_time('mysql'),
            'updated_by' => get_current_user_id()
        );
        
        if (isset($data['seminar_name'])) {
            $update_data['seminar_name'] = sanitize_text_field($data['seminar_name']);
        }
        if (isset($data['start_date'])) {
            $update_data['start_date'] = sanitize_text_field($data['start_date']);
        }
        if (isset($data['end_date'])) {
            $update_data['end_date'] = !empty($data['end_date']) ? sanitize_text_field($data['end_date']) : null;
        }
        if (isset($data['hours'])) {
            $update_data['hours'] = floatval($data['hours']);
        }
        if (isset($data['description'])) {
            $update_data['description'] = sanitize_textarea_field($data['description']);
        }
        if (isset($data['is_active'])) {
            $update_data['is_active'] = intval($data['is_active']);
        }
        if (isset($data['assignment_type'])) {
            $update_data['assignment_type'] = sanitize_text_field($data['assignment_type']);
        }
        
        $result = $wpdb->update($table, $update_data, array('id' => $id));
        
        if ($result === false) {
            return false;
        }
        
        // Update student assignments if assignment_type or student selection changed
        if (isset($data['assignment_type'])) {
            // For manual assignment: sync the student list
            if ($data['assignment_type'] === 'manual' && isset($data['student_ids'])) {
                $this->sync_manual_student_selection($id, $data['student_ids']);
            }
            // For year_levels or all: clear old and reassign
            elseif (in_array($data['assignment_type'], array('year_levels', 'all'))) {
                // Clear old year level associations
                $wpdb->delete(
                    $wpdb->prefix . 'insp_global_seminar_year_levels',
                    array('global_seminar_id' => $id)
                );
                
                // Clear old student associations
                $wpdb->delete(
                    $wpdb->prefix . 'insp_global_seminar_students',
                    array('global_seminar_id' => $id)
                );
                
                // Reassign based on new assignment type
                $this->assign_seminar_to_students($id, $data['assignment_type'], $data);
            }
        }
        
        // Sync with student_seminars - only sync shared fields
        $this->sync_seminar_data($id);
        
        // Log audit trail
        try {
            Student_Manager_Audit_Logger::log('global_seminar', $id, 'update', $update_data);
        } catch (Exception $e) {
            error_log('Audit log error in global seminar update: ' . $e->getMessage());
        }
        
        return true;
    }
    
    /**
     * Delete global seminar (soft delete) and disconnect from students
     * 
     * @param int $id Global seminar ID
     * @return bool Success status
     */
    public function delete_global_seminar($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_global_seminars';
        $student_seminars_table = $wpdb->prefix . 'insp_student_seminars';
        
        // Soft delete global seminar
        $result = $wpdb->update(
            $table,
            array('deleted_at' => current_time('mysql')),
            array('id' => $id)
        );
        
        if ($result === false) {
            return false;
        }
        
        // Disconnect student records (set global_seminar_id to NULL)
        // Student records are preserved!
        $wpdb->update(
            $student_seminars_table,
            array('global_seminar_id' => null),
            array('global_seminar_id' => $id)
        );
        
        // Log audit trail
        try {
            Student_Manager_Audit_Logger::log('global_seminar', $id, 'delete', array());
        } catch (Exception $e) {
            error_log('Audit log error in global seminar delete: ' . $e->getMessage());
        }
        
        return true;
    }
    
    /**
     * Assign seminar to students based on assignment type
     * 
     * @param int $global_id Global seminar ID
     * @param string $assignment_type Type: 'all', 'year_levels', 'manual'
     * @param array $data Additional data (year_level_ids or student_ids)
     * @return int Number of students assigned
     */
    public function assign_seminar_to_students($global_id, $assignment_type, $data) {
        switch ($assignment_type) {
            case 'all':
                return $this->assign_to_all_students($global_id);
                
            case 'year_levels':
                $year_level_ids = !empty($data['year_level_ids']) ? $data['year_level_ids'] : array();
                return $this->assign_to_year_levels($global_id, $year_level_ids);
                
            case 'manual':
                $student_ids = !empty($data['student_ids']) ? $data['student_ids'] : array();
                return $this->assign_to_selected_students($global_id, $student_ids);
                
            default:
                return 0;
        }
    }
    
    /**
     * Assign seminar to ALL active students
     * 
     * @param int $global_id Global seminar ID
     * @return int Number of students assigned
     */
    public function assign_to_all_students($global_id) {
        global $wpdb;
        $students_table = $wpdb->prefix . 'insp_students';
        
        $students = $wpdb->get_results(
            "SELECT id FROM $students_table WHERE deleted_at IS NULL AND status = 'active'"
        );
        
        $count = 0;
        foreach ($students as $student) {
            if ($this->create_student_seminar_record($global_id, $student->id)) {
                $count++;
            }
        }
        
        return $count;
    }
    
    /**
     * Assign seminar to specific year levels
     * 
     * @param int $global_id Global seminar ID
     * @param array $year_level_ids Year level IDs
     * @return int Number of students assigned
     */
    public function assign_to_year_levels($global_id, $year_level_ids) {
        global $wpdb;
        
        if (empty($year_level_ids)) {
            return 0;
        }
        
        // Save year level associations
        $year_levels_table = $wpdb->prefix . 'insp_global_seminar_year_levels';
        foreach ($year_level_ids as $year_level_id) {
            $wpdb->insert(
                $year_levels_table,
                array(
                    'global_seminar_id' => $global_id,
                    'year_level_id' => intval($year_level_id),
                    'created_at' => current_time('mysql')
                ),
                array('%d', '%d', '%s')
            );
        }
        
        // Get students from these year levels
        $students_table = $wpdb->prefix . 'insp_students';
        $placeholders = implode(',', array_fill(0, count($year_level_ids), '%d'));
        
        $students = $wpdb->get_results($wpdb->prepare(
            "SELECT id FROM $students_table 
             WHERE deleted_at IS NULL 
             AND status = 'active' 
             AND year_level_id IN ($placeholders)",
            $year_level_ids
        ));
        
        $count = 0;
        foreach ($students as $student) {
            if ($this->create_student_seminar_record($global_id, $student->id)) {
                $count++;
            }
        }
        
        return $count;
    }
    
    /**
     * Assign seminar to manually selected students
     * 
     * @param int $global_id Global seminar ID
     * @param array $student_ids Student IDs
     * @return int Number of students assigned
     */
    public function assign_to_selected_students($global_id, $student_ids) {
        global $wpdb;
        
        if (empty($student_ids)) {
            return 0;
        }
        
        // Save student associations
        $students_table = $wpdb->prefix . 'insp_global_seminar_students';
        foreach ($student_ids as $student_id) {
            $wpdb->insert(
                $students_table,
                array(
                    'global_seminar_id' => $global_id,
                    'student_id' => intval($student_id),
                    'created_at' => current_time('mysql'),
                    'created_by' => get_current_user_id()
                ),
                array('%d', '%d', '%s', '%d')
            );
        }
        
        // Create student seminar records
        $count = 0;
        foreach ($student_ids as $student_id) {
            if ($this->create_student_seminar_record($global_id, $student_id)) {
                $count++;
            }
        }
        
        return $count;
    }
    
    /**
     * Create student seminar record from global seminar
     * 
     * @param int $global_id Global seminar ID
     * @param int $student_id Student ID
     * @return bool Success status
     */
    private function create_student_seminar_record($global_id, $student_id) {
        global $wpdb;
        
        // Get global seminar data
        $global_seminar = $this->get_global_seminar($global_id);
        if (!$global_seminar) {
            return false;
        }
        
        $seminars_table = $wpdb->prefix . 'insp_student_seminars';
        
        // Check if an active record already exists
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $seminars_table 
             WHERE student_id = %d 
             AND global_seminar_id = %d 
             AND deleted_at IS NULL",
            $student_id, $global_id
        ));
        
        if ($existing) {
            return false; // Already exists
        }
        
        // Check if a soft-deleted record exists
        $deleted_record = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $seminars_table 
             WHERE student_id = %d 
             AND global_seminar_id = %d 
             AND deleted_at IS NOT NULL",
            $student_id, $global_id
        ));
        
        if ($deleted_record) {
            // Restore the deleted record
            $result = $wpdb->update(
                $seminars_table,
                array(
                    'deleted_at' => null,
                    'deleted_by' => null,
                    'seminar_name' => $global_seminar->seminar_name,
                    'date' => $global_seminar->start_date,
                    'end_date' => $global_seminar->end_date,
                    'hours' => $global_seminar->hours,
                    'updated_at' => current_time('mysql'),
                    'updated_by' => get_current_user_id()
                ),
                array('id' => $deleted_record)
            );
            return $result !== false;
        }
        
        // Create new student seminar record
        $data = array(
            'student_id' => $student_id,
            'seminar_name' => $global_seminar->seminar_name,
            'date' => $global_seminar->start_date,
            'end_date' => $global_seminar->end_date,
            'hours' => $global_seminar->hours,
            'global_seminar_id' => $global_id,
            'participated' => 0,
            'certificate' => null,
            'note' => null,
            'source' => 'global_seminar',
            'created_at' => current_time('mysql'),
            'created_by' => get_current_user_id()
        );
        
        $result = $wpdb->insert($seminars_table, $data);
        
        return $result !== false;
    }
    
    /**
     * Sync global seminar data to student records
     * Only syncs: seminar_name, date, end_date, hours
     * Does NOT sync: certificate, participated, note (student-specific!)
     * 
     * @param int $global_id Global seminar ID
     * @return int Number of records updated
     */
    public function sync_seminar_data($global_id) {
        global $wpdb;
        
        $global_seminar = $this->get_global_seminar($global_id);
        if (!$global_seminar) {
            return 0;
        }
        
        $seminars_table = $wpdb->prefix . 'insp_student_seminars';
        
        $result = $wpdb->update(
            $seminars_table,
            array(
                'seminar_name' => $global_seminar->seminar_name,
                'date' => $global_seminar->start_date,
                'end_date' => $global_seminar->end_date,
                'hours' => $global_seminar->hours,
                'updated_at' => current_time('mysql'),
                'updated_by' => get_current_user_id()
            ),
            array('global_seminar_id' => $global_id),
            array('%s', '%s', '%s', '%f', '%s', '%d'),
            array('%d')
        );
        
        return $result !== false ? $result : 0;
    }
    
    /**
     * Get participants for a global seminar
     * 
     * @param int $global_id Global seminar ID
     * @return array List of participants with their data
     */
    public function get_seminar_participants($global_id) {
        global $wpdb;
        
        $sql = "SELECT 
                    ss.*,
                    s.internal_code,
                    s.first_name,
                    s.last_name,
                    s.full_name,
                    s.email,
                    yl.name as year_level_name,
                    yl.code as year_level_code
                FROM {$wpdb->prefix}insp_student_seminars ss
                LEFT JOIN {$wpdb->prefix}insp_students s ON ss.student_id = s.id
                LEFT JOIN {$wpdb->prefix}insp_student_year_levels yl ON s.year_level_id = yl.id
                WHERE ss.global_seminar_id = %d 
                AND ss.deleted_at IS NULL
                ORDER BY s.last_name, s.first_name";
        
        return $wpdb->get_results($wpdb->prepare($sql, $global_id));
    }
    
    /**
     * Get participant count
     * 
     * @param int $global_id Global seminar ID
     * @return int Participant count
     */
    private function get_participant_count($global_id) {
        global $wpdb;
        
        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}insp_student_seminars 
             WHERE global_seminar_id = %d AND deleted_at IS NULL",
            $global_id
        ));
    }
    
    /**
     * Get year levels assigned to a seminar
     * 
     * @param int $global_id Global seminar ID
     * @return array Year level data
     */
    private function get_seminar_year_levels($global_id) {
        global $wpdb;
        
        $sql = "SELECT yl.* 
                FROM {$wpdb->prefix}insp_global_seminar_year_levels gsyl
                JOIN {$wpdb->prefix}insp_student_year_levels yl ON gsyl.year_level_id = yl.id
                WHERE gsyl.global_seminar_id = %d 
                AND yl.deleted_at IS NULL";
        
        return $wpdb->get_results($wpdb->prepare($sql, $global_id));
    }
    
    /**
     * Get manually selected students for a seminar
     * 
     * @param int $global_id Global seminar ID
     * @return array Student IDs
     */
    private function get_seminar_students($global_id) {
        global $wpdb;
        
        // Get actual participants from student_seminars table (not the design-time selection)
        $results = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT student_id 
             FROM {$wpdb->prefix}insp_student_seminars 
             WHERE global_seminar_id = %d 
             AND deleted_at IS NULL",
            $global_id
        ));
        
        return array_map('intval', $results);
    }
    
    /**
     * Bulk update participated status for multiple students
     * 
     * @param int $global_id Global seminar ID
     * @param array $student_ids Student IDs
     * @param int $participated 1 or 0
     * @return int Number of records updated
     */
    public function bulk_update_participated($global_id, $student_ids, $participated) {
        global $wpdb;
        
        if (empty($student_ids)) {
            return 0;
        }
        
        $table = $wpdb->prefix . 'insp_student_seminars';
        $participated = intval($participated);
        $count = 0;
        
        foreach ($student_ids as $student_id) {
            $result = $wpdb->update(
                $table,
                array(
                    'participated' => $participated,
                    'updated_at' => current_time('mysql'),
                    'updated_by' => get_current_user_id()
                ),
                array(
                    'student_id' => intval($student_id),
                    'global_seminar_id' => $global_id
                ),
                array('%d', '%s', '%d'),
                array('%d', '%d')
            );
            
            if ($result !== false) {
                $count++;
                
                // Log audit trail
                try {
                    Student_Manager_Audit_Logger::log('student', $student_id, 'updated_seminar_participated', array(
                        'global_seminar_id' => $global_id,
                        'participated' => $participated
                    ));
                } catch (Exception $e) {
                    error_log('Audit log error: ' . $e->getMessage());
                }
            }
        }
        
        return $count;
    }
    
    /**
     * Update single student seminar field (inline editing)
     * 
     * @param int $student_seminar_id Student seminar record ID
     * @param string $field Field name (certificate, note, participated)
     * @param mixed $value Field value
     * @return bool Success status
     */
    public function update_student_seminar_field($student_seminar_id, $field, $value) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_seminars';
        
        // Whitelist allowed fields
        $allowed_fields = array('certificate', 'note', 'participated');
        if (!in_array($field, $allowed_fields)) {
            return false;
        }
        
        // Sanitize value based on field
        if ($field === 'participated') {
            $value = intval($value);
        } elseif ($field === 'certificate' || $field === 'note') {
            $value = sanitize_textarea_field($value);
        }
        
        $result = $wpdb->update(
            $table,
            array(
                $field => $value,
                'updated_at' => current_time('mysql'),
                'updated_by' => get_current_user_id()
            ),
            array('id' => $student_seminar_id),
            array('%s', '%s', '%d'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Auto-assign global seminars to new student
     * 
     * @param int $student_id Student ID
     * @param int $year_level_id Year level ID
     */
    public function auto_assign_to_new_student($student_id, $year_level_id) {
        global $wpdb;
        
        // Get all active global seminars
        $global_seminars = $this->get_global_seminars(array('is_active' => 1));
        
        foreach ($global_seminars as $seminar) {
            $should_assign = false;
            
            // Check assignment type
            if ($seminar->assignment_type === 'all') {
                $should_assign = true;
            } elseif ($seminar->assignment_type === 'year_levels' && $year_level_id) {
                // Check if student's year level is assigned to this seminar
                $year_level_ids = array_map(function($yl) { return $yl->id; }, $seminar->year_levels);
                if (in_array($year_level_id, $year_level_ids)) {
                    $should_assign = true;
                }
            }
            // 'manual' assignment is not automatic
            
            if ($should_assign) {
                $this->create_student_seminar_record($seminar->id, $student_id);
            }
        }
    }
    
    /**
     * Auto-assign global seminars when student changes year level
     * 
     * @param int $student_id Student ID
     * @param int $old_year_level_id Old year level ID
     * @param int $new_year_level_id New year level ID
     */
    public function auto_assign_new_year_seminars($student_id, $old_year_level_id, $new_year_level_id) {
        if (!$new_year_level_id) {
            return;
        }
        
        // Get global seminars for new year level
        $global_seminars = $this->get_global_seminars(array(
            'is_active' => 1,
            'assignment_type' => 'year_levels'
        ));
        
        foreach ($global_seminars as $seminar) {
            $year_level_ids = array_map(function($yl) { return $yl->id; }, $seminar->year_levels);
            
            if (in_array($new_year_level_id, $year_level_ids)) {
                $this->create_student_seminar_record($seminar->id, $student_id);
            }
        }
    }
    
    /**
     * Remove participant from seminar
     *
     * @param int $student_seminar_id Student seminar record ID
     * @return bool Success
     */
    public function remove_participant($student_seminar_id) {
        global $wpdb;
        
        $seminars_table = $wpdb->prefix . 'insp_student_seminars';
        
        // Get student info before deleting for audit log
        $record = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$seminars_table} WHERE id = %d",
            $student_seminar_id
        ));
        
        if (!$record) {
            return false;
        }
        
        // Delete the record
        $result = $wpdb->delete(
            $seminars_table,
            array('id' => $student_seminar_id),
            array('%d')
        );
        
        if ($result === false) {
            return false;
        }
        
        // Log the removal
        if (class_exists('Student_Manager_Audit')) {
            Student_Manager_Audit::log(
                'global_seminar_participant_removed',
                $record->student_id,
                array(
                    'student_seminar_id' => $student_seminar_id,
                    'global_seminar_id' => $record->global_seminar_id,
                    'seminar_name' => $record->seminar_name,
                    'date' => $record->date
                )
            );
        }
        
        // Trigger action hook
        do_action('student_manager_participant_removed', $record->student_id, $record->global_seminar_id);
        
        return true;
    }
    
    /**
     * Sync manual student selection (for edit mode)
     * Adds new students, removes unselected students
     * 
     * @param int $global_id Global seminar ID
     * @param array $new_student_ids New selected student IDs
     * @return int Number of changes made
     */
    private function sync_manual_student_selection($global_id, $new_student_ids) {
        global $wpdb;
        
        // Get current participants (active only)
        $current_student_ids = $this->get_seminar_students($global_id);
        
        $new_student_ids = array_map('intval', $new_student_ids);
        $current_student_ids = array_map('intval', $current_student_ids);
        
        // Students to add (in new list but not in current)
        $to_add = array_diff($new_student_ids, $current_student_ids);
        
        // Students to remove (in current but not in new list)
        $to_remove = array_diff($current_student_ids, $new_student_ids);
        
        $changes = 0;
        
        // Add new students
        foreach ($to_add as $student_id) {
            if ($this->create_student_seminar_record($global_id, $student_id)) {
                $changes++;
            }
        }
        
        // Remove unselected students (soft delete)
        foreach ($to_remove as $student_id) {
            $wpdb->update(
                $wpdb->prefix . 'insp_student_seminars',
                array(
                    'deleted_at' => current_time('mysql'),
                    'deleted_by' => get_current_user_id()
                ),
                array(
                    'global_seminar_id' => $global_id,
                    'student_id' => $student_id,
                    'deleted_at' => null
                )
            );
            $changes++;
        }
        
        // Update the design-time selection table
        $wpdb->delete(
            $wpdb->prefix . 'insp_global_seminar_students',
            array('global_seminar_id' => $global_id)
        );
        
        foreach ($new_student_ids as $student_id) {
            $wpdb->insert(
                $wpdb->prefix . 'insp_global_seminar_students',
                array(
                    'global_seminar_id' => $global_id,
                    'student_id' => $student_id,
                    'created_at' => current_time('mysql'),
                    'created_by' => get_current_user_id()
                )
            );
        }
        
        return $changes;
    }
}

// Initialize
Student_Manager_Global_Seminars::get_instance();
