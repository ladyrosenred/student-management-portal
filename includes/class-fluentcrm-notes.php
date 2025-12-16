<?php
/**
 * FluentCRM Notes Integration Class
 * 
 * Creates automatic notes in FluentCRM when student activities are added
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_FluentCRM_Notes {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public static function init() {
        $instance = self::get_instance();
        $instance->hooks();
    }
    
    private function hooks() {
        // Debug log initialization
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Student Manager: FluentCRM Notes hooks() called');
        }
        
        // Only initialize if FluentCRM is active
        if (!$this->is_fluentcrm_active()) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Student Manager: FluentCRM Notes - FluentCRM not active');
            }
            return;
        }
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Student Manager: FluentCRM Notes - Registering action hooks');
        }
        
        add_action('student_manager_hours_added', array($this, 'handle_hours_added'), 10, 2);
        add_action('student_manager_exam_added', array($this, 'handle_exam_added'), 10, 2);
        add_action('student_manager_seminar_added', array($this, 'handle_seminar_added'), 10, 2);
        
        // Update and delete hooks
        add_action('student_manager_hours_updated', array($this, 'handle_hours_updated'), 10, 3);
        add_action('student_manager_exam_updated', array($this, 'handle_exam_updated'), 10, 3);
        add_action('student_manager_seminar_updated', array($this, 'handle_seminar_updated'), 10, 3);
        
        add_action('student_manager_hours_deleted', array($this, 'handle_hours_deleted'), 10, 2);
        add_action('student_manager_exam_deleted', array($this, 'handle_exam_deleted'), 10, 2);
        add_action('student_manager_seminar_deleted', array($this, 'handle_seminar_deleted'), 10, 2);
    }
    
    private function is_fluentcrm_active() {
        return class_exists('FluentCrm\App\Models\SubscriberNote');
    }
    
    public function handle_hours_added($student_id, $hours_data) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Student Manager: FluentCRM Notes - handle_hours_added called for student_id: ' . $student_id);
        }
        
        $student = Student_Manager_Database::get_student($student_id);
        if ($student && $student->subscriber_id) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Student Manager: FluentCRM Notes - Creating hours note for subscriber_id: ' . $student->subscriber_id);
            }
            $this->add_hours_note($student->subscriber_id, $hours_data);
        } else {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Student Manager: FluentCRM Notes - No student or subscriber_id found for student_id: ' . $student_id);
            }
        }
    }
    
    public function handle_exam_added($student_id, $exam_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if ($student && $student->subscriber_id) {
            $this->add_exam_note($student->subscriber_id, $exam_data);
        }
    }
    
    public function handle_seminar_added($student_id, $seminar_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if ($student && $student->subscriber_id) {
            $this->add_seminar_note($student->subscriber_id, $seminar_data);
        }
    }
    
    // Update handlers
    public function handle_hours_updated($student_id, $old_data, $new_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if ($student && $student->subscriber_id) {
            $this->add_hours_update_note($student->subscriber_id, $old_data, $new_data);
        }
    }
    
    public function handle_exam_updated($student_id, $old_data, $new_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if ($student && $student->subscriber_id) {
            $this->add_exam_update_note($student->subscriber_id, $old_data, $new_data);
        }
    }
    
    public function handle_seminar_updated($student_id, $old_data, $new_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if ($student && $student->subscriber_id) {
            $this->add_seminar_update_note($student->subscriber_id, $old_data, $new_data);
        }
    }
    
    // Delete handlers
    public function handle_hours_deleted($student_id, $deleted_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if ($student && $student->subscriber_id) {
            $this->add_hours_delete_note($student->subscriber_id, $deleted_data);
        }
    }
    
    public function handle_exam_deleted($student_id, $deleted_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if ($student && $student->subscriber_id) {
            $this->add_exam_delete_note($student->subscriber_id, $deleted_data);
        }
    }
    
    public function handle_seminar_deleted($student_id, $deleted_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if ($student && $student->subscriber_id) {
            $this->add_seminar_delete_note($student->subscriber_id, $deleted_data);
        }
    }
    
    public function add_hours_note($subscriber_id, $hours_data) {
        $title = __('Learning Hours Added', 'student-manager');
        
        $absence_days = isset($hours_data['absence_days']) ? 
            number_format($hours_data['absence_days'], 1) : '0';
        
        $description = sprintf(
            "📚 %s\n%s: %s\n%s: %s %s\n%s: %s %s\n%s: %s",
            __('Learning Hours Added', 'student-manager'),
            __('Semester', 'student-manager'),
            esc_html($hours_data['semester'] ?? ''),
            __('Absence', 'student-manager'),
            $absence_days,
            __('days', 'student-manager'),
            __('Practice', 'student-manager'),
            esc_html($hours_data['practice_minutes'] ?? '0'),
            __('minutes', 'student-manager'),
            __('Date', 'student-manager'),
            esc_html($hours_data['date'] ?? date('Y-m-d'))
        );
        
        $this->create_note($subscriber_id, $title, $description, 'student_hours');
    }
    
    public function add_exam_note($subscriber_id, $exam_data) {
        $title = __('Exam Result', 'student-manager');
        
        $description = sprintf(
            "📝 %s\n%s: %s\n%s: %s\n%s: %s%% (%s)\n%s: %s\n%s: %s",
            __('Exam Result', 'student-manager'),
            __('Subject', 'student-manager'),
            esc_html($exam_data['subject'] ?? ''),
            __('Type', 'student-manager'),
            esc_html($exam_data['exam_type'] ?? ''),
            __('Result', 'student-manager'),
            esc_html($exam_data['percentage'] ?? '0'),
            esc_html($exam_data['result'] ?? ''),
            __('Score', 'student-manager'),
            esc_html($exam_data['score'] ?? '-'),
            __('Date', 'student-manager'),
            esc_html($exam_data['date'] ?? date('Y-m-d'))
        );
        
        $this->create_note($subscriber_id, $title, $description, 'student_exam');
    }
    
    public function add_seminar_note($subscriber_id, $seminar_data) {
        $title = __('Seminar Participation', 'student-manager');
        
        $participated = isset($seminar_data['participated']) && $seminar_data['participated'] ? 
            __('Yes', 'student-manager') : __('No', 'student-manager');
        
        $description = sprintf(
            "🎓 %s\n%s: %s\n%s: %s\n%s: %s\n%s: %s\n%s: %s",
            __('Seminar Participation', 'student-manager'),
            __('Name', 'student-manager'),
            esc_html($seminar_data['seminar_name'] ?? ''),
            __('Hours', 'student-manager'),
            esc_html($seminar_data['hours'] ?? '0'),
            __('Participated', 'student-manager'),
            $participated,
            __('Certificate', 'student-manager'),
            esc_html($seminar_data['certificate'] ?? '-'),
            __('Date', 'student-manager'),
            esc_html($seminar_data['date'] ?? date('Y-m-d'))
        );
        
        $this->create_note($subscriber_id, $title, $description, 'student_seminar');
    }
    
    private function create_note($subscriber_id, $title, $description, $type = 'note') {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Student Manager: FluentCRM Notes - create_note called for subscriber_id: ' . $subscriber_id . ', type: ' . $type);
        }
        
        try {
            // Check if SubscriberNote model exists
            if (!class_exists('FluentCrm\App\Models\SubscriberNote')) {
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('Student Manager: FluentCRM Notes - SubscriberNote model not found');
                }
                return false;
            }
            
            $noteData = array(
                'subscriber_id' => $subscriber_id,
                'type' => $type,
                'title' => $title,
                'description' => $description,
                'created_by' => get_current_user_id(),
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            );
            
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Student Manager: FluentCRM Notes - Creating note with data: ' . json_encode($noteData));
            }
            
            // Create note using FluentCRM API
            $note = \FluentCrm\App\Models\SubscriberNote::create($noteData);
            
            if ($note) {
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('Student Manager: FluentCRM Notes - Note created successfully with ID: ' . $note->id);
                }
                
                // Log the action for audit trail
                if (class_exists('Student_Manager_Audit_Logger')) {
                    Student_Manager_Audit_Logger::log('fluentcrm_note', $note->id, 'create', array(
                        'subscriber_id' => $subscriber_id,
                        'type' => $type,
                        'title' => $title
                    ));
                }
            } else {
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('Student Manager: FluentCRM Notes - Note creation returned null/false');
                }
            }
            
            return $note;
            
        } catch (Exception $e) {
            // Log error but don't break the main functionality
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Student Manager FluentCRM Note Error: ' . $e->getMessage());
                error_log('Student Manager FluentCRM Note Error Stack: ' . $e->getTraceAsString());
            }
            return false;
        }
    }
    
    /**
     * Create activity timeline entry
     */
    public function create_activity($subscriber_id, $title, $description, $type = 'student_activity') {
        try {
            // Check if SubscriberActivity model exists
            if (!class_exists('FluentCrm\App\Models\SubscriberActivity')) {
                return false;
            }
            
            $activityData = array(
                'subscriber_id' => $subscriber_id,
                'type' => $type,
                'title' => $title,
                'description' => $description,
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            );
            
            return \FluentCrm\App\Models\SubscriberActivity::create($activityData);
            
        } catch (Exception $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Student Manager FluentCRM Activity Error: ' . $e->getMessage());
            }
            return false;
        }
    }
    
    /**
     * Get all notes for a subscriber
     */
    public function get_subscriber_notes($subscriber_id, $limit = 10) {
        try {
            return \FluentCrm\App\Models\SubscriberNote::where('subscriber_id', $subscriber_id)
                ->whereIn('type', ['student_hours', 'student_exam', 'student_seminar'])
                ->orderBy('created_at', 'DESC')
                ->limit($limit)
                ->get();
        } catch (Exception $e) {
            return array();
        }
    }
    
    /**
     * Delete notes when student data is deleted
     */
    public function cleanup_notes($subscriber_id, $type = null) {
        try {
            $query = \FluentCrm\App\Models\SubscriberNote::where('subscriber_id', $subscriber_id);
            
            if ($type) {
                $query->where('type', $type);
            } else {
                $query->whereIn('type', ['student_hours', 'student_exam', 'student_seminar']);
            }
            
            return $query->delete();
            
        } catch (Exception $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Student Manager FluentCRM Note Cleanup Error: ' . $e->getMessage());
            }
            return false;
        }
    }
    
    // Update note methods
    public function add_hours_update_note($subscriber_id, $old_data, $new_data) {
        $title = __('Learning Hours Updated', 'student-manager');
        
        $changes = array();
        if (isset($old_data['semester']) && isset($new_data['semester']) && $old_data['semester'] != $new_data['semester']) {
            $changes[] = sprintf(__('Semester: %s → %s', 'student-manager'), $old_data['semester'], $new_data['semester']);
        }
        if (isset($old_data['total_hours']) && isset($new_data['total_hours']) && $old_data['total_hours'] != $new_data['total_hours']) {
            $changes[] = sprintf(__('Total Hours: %s → %s', 'student-manager'), $old_data['total_hours'], $new_data['total_hours']);
        }
        
        $description = sprintf(
            "✏️ %s\n%s",
            __('Learning Hours Updated', 'student-manager'),
            !empty($changes) ? implode("\n", $changes) : __('Minor updates made', 'student-manager')
        );
        
        $this->create_note($subscriber_id, $title, $description, 'student_hours_update');
    }
    
    public function add_exam_update_note($subscriber_id, $old_data, $new_data) {
        $title = __('Exam Result Updated', 'student-manager');
        
        $changes = array();
        if (isset($old_data['subject']) && isset($new_data['subject']) && $old_data['subject'] != $new_data['subject']) {
            $changes[] = sprintf(__('Subject: %s → %s', 'student-manager'), $old_data['subject'], $new_data['subject']);
        }
        if (isset($old_data['percentage']) && isset($new_data['percentage']) && $old_data['percentage'] != $new_data['percentage']) {
            $changes[] = sprintf(__('Result: %s%% → %s%%', 'student-manager'), $old_data['percentage'], $new_data['percentage']);
        }
        
        $description = sprintf(
            "✏️ %s\n%s",
            __('Exam Result Updated', 'student-manager'),
            !empty($changes) ? implode("\n", $changes) : __('Minor updates made', 'student-manager')
        );
        
        $this->create_note($subscriber_id, $title, $description, 'student_exam_update');
    }
    
    public function add_seminar_update_note($subscriber_id, $old_data, $new_data) {
        $title = __('Seminar Updated', 'student-manager');
        
        $changes = array();
        if (isset($old_data['seminar_name']) && isset($new_data['seminar_name']) && $old_data['seminar_name'] != $new_data['seminar_name']) {
            $changes[] = sprintf(__('Name: %s → %s', 'student-manager'), $old_data['seminar_name'], $new_data['seminar_name']);
        }
        if (isset($old_data['participated']) && isset($new_data['participated']) && $old_data['participated'] != $new_data['participated']) {
            $old_status = $old_data['participated'] ? __('Participated', 'student-manager') : __('Not participated', 'student-manager');
            $new_status = $new_data['participated'] ? __('Participated', 'student-manager') : __('Not participated', 'student-manager');
            $changes[] = sprintf(__('Status: %s → %s', 'student-manager'), $old_status, $new_status);
        }
        
        $description = sprintf(
            "✏️ %s\n%s",
            __('Seminar Updated', 'student-manager'),
            !empty($changes) ? implode("\n", $changes) : __('Minor updates made', 'student-manager')
        );
        
        $this->create_note($subscriber_id, $title, $description, 'student_seminar_update');
    }
    
    // Delete note methods
    public function add_hours_delete_note($subscriber_id, $deleted_data) {
        $title = __('Learning Hours Deleted', 'student-manager');
        
        $minutes = isset($deleted_data['practice_minutes']) ? 
            $deleted_data['practice_minutes'] : '0';
        
        $description = sprintf(
            "🗑️ %s\n%s: %s\n%s: %s %s\n%s: %s %s",
            __('Learning Hours Record Deleted', 'student-manager'),
            __('Semester', 'student-manager'),
            isset($deleted_data['semester']) ? $deleted_data['semester'] : __('Unknown', 'student-manager'),
            __('Practice Time', 'student-manager'),
            $minutes,
            __('minutes', 'student-manager'),
            __('Absence', 'student-manager'),
            isset($deleted_data['absence_days']) ? $deleted_data['absence_days'] : '0',
            __('days', 'student-manager')
        );
        
        $this->create_note($subscriber_id, $title, $description, 'student_hours_delete');
    }
    
    public function add_exam_delete_note($subscriber_id, $deleted_data) {
        $title = __('Exam Result Deleted', 'student-manager');
        
        $description = sprintf(
            "🗑️ %s\n%s: %s\n%s: %s%%",
            __('Exam Result Deleted', 'student-manager'),
            __('Subject', 'student-manager'),
            isset($deleted_data['subject']) ? $deleted_data['subject'] : __('Unknown', 'student-manager'),
            __('Result', 'student-manager'),
            isset($deleted_data['percentage']) ? $deleted_data['percentage'] : '0'
        );
        
        $this->create_note($subscriber_id, $title, $description, 'student_exam_delete');
    }
    
    public function add_seminar_delete_note($subscriber_id, $deleted_data) {
        $title = __('Seminar Deleted', 'student-manager');
        
        $description = sprintf(
            "🗑️ %s\n%s: %s",
            __('Seminar Deleted', 'student-manager'),
            __('Name', 'student-manager'),
            isset($deleted_data['seminar_name']) ? $deleted_data['seminar_name'] : __('Unknown', 'student-manager')
        );
        
        $this->create_note($subscriber_id, $title, $description, 'student_seminar_delete');
    }
}
