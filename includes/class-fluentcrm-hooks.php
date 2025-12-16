<?php
/**
 * FluentCRM Hooks Integration Class
 * 
 * Manages WordPress action hooks and FluentCRM automation triggers
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_FluentCRM_Hooks {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public static function init() {
        error_log('FluentCRM Hooks: init() called');
        
        if (!self::is_fluentcrm_active()) {
            error_log('FluentCRM Hooks: FluentCRM not active, skipping initialization');
            return;
        }
        
        error_log('FluentCRM Hooks: FluentCRM is active, initializing hooks');
        
        $instance = new self();
        
        // Student lifecycle hooks
        add_action('student_manager_student_created', array($instance, 'handle_student_created'), 10, 2);
        add_action('student_manager_student_updated', array($instance, 'handle_student_updated'), 10, 3);
        add_action('student_manager_student_status_changed', array($instance, 'handle_status_changed'), 10, 3);
        
        // Activity hooks
        add_action('student_manager_hours_added', array($instance, 'handle_hours_added'), 10, 2);
        add_action('student_manager_hours_updated', array($instance, 'handle_hours_updated'), 10, 3);
        add_action('student_manager_hours_deleted', array($instance, 'handle_hours_deleted'), 10, 2);
        
        add_action('student_manager_exam_added', array($instance, 'handle_exam_added'), 10, 2);
        add_action('student_manager_exam_updated', array($instance, 'handle_exam_updated'), 10, 3);
        add_action('student_manager_exam_deleted', array($instance, 'handle_exam_deleted'), 10, 2);
        
        add_action('student_manager_seminar_added', array($instance, 'handle_seminar_added'), 10, 2);
        add_action('student_manager_seminar_updated', array($instance, 'handle_seminar_updated'), 10, 3);
        add_action('student_manager_seminar_deleted', array($instance, 'handle_seminar_deleted'), 10, 2);
        
        add_action('student_manager_tuition_fee_added', array($instance, 'handle_tuition_fee_added'), 10, 2);
        add_action('student_manager_tuition_fee_updated', array($instance, 'handle_tuition_fee_updated'), 10, 3);
        add_action('student_manager_tuition_fee_deleted', array($instance, 'handle_tuition_fee_deleted'), 10, 2);
        
        // FluentCRM automation triggers
        add_action('init', array($instance, 'register_automation_triggers'));
        
        error_log('FluentCRM Hooks: All hooks registered successfully');
    }
    
    private static function is_fluentcrm_active() {
        return class_exists('FluentCrm\App\Models\SubscriberNote');
    }
    
    public function handle_student_created($student_id, $student_data) {
        error_log('FluentCRM Hooks: handle_student_created called for student ID: ' . $student_id);
        
        $student = Student_Manager_Database::get_student($student_id);
        if (!$student) {
            error_log('FluentCRM Hooks: Student not found for ID: ' . $student_id);
            return;
        }
        
        error_log('FluentCRM Hooks: Student data - email: ' . $student->email . ', subscriber_id: ' . $student->subscriber_id);
        
        // If no FluentCRM contact exists, try to create one
        if (!$student->subscriber_id && !empty($student->email)) {
            error_log('FluentCRM Hooks: Attempting to create/find contact for email: ' . $student->email);
            $subscriber_id = $this->create_or_find_contact($student);
            if ($subscriber_id) {
                error_log('FluentCRM Hooks: Contact created/found with ID: ' . $subscriber_id);
                // Update student record with subscriber_id
                global $wpdb;
                $result = $wpdb->update(
                    $wpdb->prefix . 'insp_students',
                    array('subscriber_id' => $subscriber_id),
                    array('id' => $student_id),
                    array('%d'),
                    array('%d')
                );
                error_log('FluentCRM Hooks: Student update result: ' . ($result !== false ? 'success' : 'failed'));
                $student->subscriber_id = $subscriber_id;
            } else {
                error_log('FluentCRM Hooks: Failed to create/find contact');
            }
        }
        
        if (!$student->subscriber_id) {
            error_log('FluentCRM Hooks: No subscriber_id available, skipping activity creation');
            return;
        }
        
        // Create activity timeline entry
        $this->create_activity(
            $student->subscriber_id,
            __('Student Profile Created', 'student-manager'),
            sprintf(
                __('Student profile created with internal code: %s', 'student-manager'),
                esc_html($student->internal_code ?? '')
            ),
            'student_created'
        );
        
        // Add student tag and status-specific tag
        $this->add_contact_tag($student->subscriber_id, 'student');
        
        // Add status-specific tag if status is available
        if (!empty($student->status)) {
            $this->add_contact_tag($student->subscriber_id, 'student-' . $student->status);
        }
        
        // Trigger FluentCRM automation
        do_action('fluentcrm_contact_added_to_tags', array('student'), $student->subscriber_id);
    }
    
    /**
     * Create or find FluentCRM contact for student
     */
    private function create_or_find_contact($student) {
        error_log('FluentCRM Hooks: create_or_find_contact called for email: ' . $student->email);
        
        if (!class_exists('FluentCrm\App\Models\Subscriber')) {
            error_log('FluentCRM Hooks: FluentCrm\App\Models\Subscriber class not found');
            return false;
        }
        
        // First try to find existing contact by email
        try {
            $subscriber = \FluentCrm\App\Models\Subscriber::where('email', $student->email)->first();
            
            if ($subscriber) {
                error_log('FluentCRM Hooks: Found existing contact with ID: ' . $subscriber->id);
                return $subscriber->id;
            }
        } catch (Exception $e) {
            error_log('FluentCRM Hooks: Error finding contact: ' . $e->getMessage());
        }
        
        // Create new contact if not found
        $first_name = '';
        $last_name = '';
        
        // Handle name fields - prioritize first_name/last_name, fallback to splitting full_name
        if (!empty($student->first_name) || !empty($student->last_name)) {
            $first_name = $student->first_name ?: '';
            $last_name = $student->last_name ?: '';
        } elseif (!empty($student->full_name)) {
            // Split full_name by space - first word as first_name, rest as last_name
            $name_parts = explode(' ', trim($student->full_name), 2);
            $first_name = $name_parts[0] ?: '';
            $last_name = isset($name_parts[1]) ? $name_parts[1] : '';
        }
        
        $contact_data = array(
            'email' => $student->email,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'status' => 'subscribed',
            'contact_type' => 'lead',
            'source' => 'Student Manager'
        );
        
        // Add additional data if available
        if (!empty($student->phone)) {
            $contact_data['phone'] = $student->phone;
        }
        
        if (!empty($student->address)) {
            $contact_data['address_line_1'] = $student->address;
        }
        
        if (!empty($student->city)) {
            $contact_data['city'] = $student->city;
        }
        
        if (!empty($student->postal_code)) {
            $contact_data['postal_code'] = $student->postal_code;
        }
        
        if (!empty($student->country)) {
            $contact_data['country'] = $student->country;
        }
        
        error_log('FluentCRM Hooks: Creating contact with data: ' . print_r($contact_data, true));
        
        try {
            // Use FluentCRM API to create contact
            if (function_exists('FluentCrmApi')) {
                $api = FluentCrmApi('contacts');
                $subscriber = $api->createOrUpdate($contact_data);
                
                if ($subscriber && $subscriber->id) {
                    error_log('FluentCRM Hooks: Contact created via API with ID: ' . $subscriber->id);
                    
                    // Add student tag
                    $this->add_contact_tag($subscriber->id, 'student');
                    return $subscriber->id;
                } else {
                    error_log('FluentCRM Hooks: API contact creation returned no ID');
                }
            } else {
                // Fallback to direct model creation
                $subscriber = \FluentCrm\App\Models\Subscriber::create($contact_data);
                
                if ($subscriber && $subscriber->id) {
                    error_log('FluentCRM Hooks: Contact created via Model with ID: ' . $subscriber->id);
                    $this->add_contact_tag($subscriber->id, 'student');
                    return $subscriber->id;
                } else {
                    error_log('FluentCRM Hooks: Model contact creation returned no ID');
                }
            }
        } catch (Exception $e) {
            error_log('FluentCRM Hooks: Failed to create FluentCRM contact: ' . $e->getMessage());
            error_log('FluentCRM Hooks: Exception trace: ' . $e->getTraceAsString());
        }
        
        return false;
    }
    
    public function handle_student_updated($student_id, $old_data, $new_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if (!$student) {
            return;
        }
        
        // If no FluentCRM contact exists, try to create one
        if (!$student->subscriber_id && !empty($student->email)) {
            $subscriber_id = $this->create_or_find_contact($student);
            if ($subscriber_id) {
                // Update student record with subscriber_id
                global $wpdb;
                $wpdb->update(
                    $wpdb->prefix . 'insp_students',
                    array('subscriber_id' => $subscriber_id),
                    array('id' => $student_id),
                    array('%d'),
                    array('%d')
                );
                $student->subscriber_id = $subscriber_id;
            }
        }
        
        if (!$student->subscriber_id) {
            return;
        }
        
        $changes = array();
        
        // Track status changes
        if (isset($old_data['status']) && isset($new_data['status']) && 
            $old_data['status'] !== $new_data['status']) {
            $changes[] = sprintf(
                __('Status changed from %s to %s', 'student-manager'),
                esc_html($old_data['status']),
                esc_html($new_data['status'])
            );
        }
        
        // Track internal code changes
        if (isset($old_data['internal_code']) && isset($new_data['internal_code']) && 
            $old_data['internal_code'] !== $new_data['internal_code']) {
            $changes[] = sprintf(
                __('Internal code changed from %s to %s', 'student-manager'),
                esc_html($old_data['internal_code']),
                esc_html($new_data['internal_code'])
            );
        }
        
        if (!empty($changes)) {
            $this->create_activity(
                $student->subscriber_id,
                __('Student Profile Updated', 'student-manager'),
                implode('. ', $changes),
                'student_updated'
            );
        }
        
        // Ensure base 'student' tag is always present
        $this->add_contact_tag($student->subscriber_id, 'student');
        
        // Update status-specific tag if status changed
        if (isset($new_data['status'])) {
            $this->update_status_tags($student->subscriber_id, $old_data['status'] ?? null, $new_data['status']);
        }
    }
    
    public function handle_status_changed($student_id, $old_status, $new_status) {
        $student = Student_Manager_Database::get_student($student_id);
        if (!$student || !$student->subscriber_id) {
            return;
        }
        
        // Update tags based on status
        $this->update_status_tags($student->subscriber_id, $old_status, $new_status);
        
        // Create activity
        $this->create_activity(
            $student->subscriber_id,
            __('Student Status Changed', 'student-manager'),
            sprintf(
                __('Status changed from %s to %s', 'student-manager'),
                esc_html($old_status),
                esc_html($new_status)
            ),
            'status_changed'
        );
        
        // Trigger automation based on status
        $this->trigger_status_automation($student->subscriber_id, $new_status);
    }
    
    public function handle_hours_added($student_id, $hours_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if (!$student || !$student->subscriber_id) {
            return;
        }
        
        $this->create_activity(
            $student->subscriber_id,
            __('Learning Hours Added', 'student-manager'),
            sprintf(
                __('Added %s minutes for semester %s', 'student-manager'),
                esc_html($hours_data['practice_minutes'] ?? '0'),
                esc_html($hours_data['semester'] ?? '')
            ),
            'hours_added'
        );
    }
    
    public function handle_exam_added($student_id, $exam_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if (!$student || !$student->subscriber_id) {
            return;
        }
        
        $this->create_activity(
            $student->subscriber_id,
            __('Exam Result Added', 'student-manager'),
            sprintf(
                __('Exam: %s - Result: %s%% (%s)', 'student-manager'),
                esc_html($exam_data['subject'] ?? ''),
                esc_html($exam_data['percentage'] ?? '0'),
                esc_html($exam_data['result'] ?? '')
            ),
            'exam_added'
        );
        
        // Trigger automation for excellent results
        if (isset($exam_data['percentage']) && $exam_data['percentage'] >= 90) {
            $this->trigger_excellent_result_automation($student->subscriber_id, $exam_data);
        }
    }
    
    public function handle_seminar_added($student_id, $seminar_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if (!$student || !$student->subscriber_id) {
            return;
        }
        
        $participated = isset($seminar_data['participated']) && $seminar_data['participated'] ? 
            __('Yes', 'student-manager') : __('No', 'student-manager');
        
        $this->create_activity(
            $student->subscriber_id,
            __('Seminar Participation', 'student-manager'),
            sprintf(
                __('Seminar: %s - Participated: %s', 'student-manager'),
                esc_html($seminar_data['seminar_name'] ?? ''),
                $participated
            ),
            'seminar_added'
        );
    }
    
    public function register_automation_triggers() {
        // Register custom triggers for FluentCRM automations
        add_filter('fluentcrm_funnel_triggers', array($this, 'add_custom_triggers'));
        add_filter('fluentcrm_funnel_conditions', array($this, 'add_custom_conditions'));
    }
    
    public function add_custom_triggers($triggers) {
        $triggers['student_status_changed'] = array(
            'category' => __('Student Management', 'student-manager'),
            'label' => __('Student Status Changed', 'student-manager'),
            'description' => __('Triggered when a student status changes', 'student-manager'),
            'callback' => array($this, 'process_status_trigger')
        );
        
        $triggers['excellent_exam_result'] = array(
            'category' => __('Student Management', 'student-manager'),
            'label' => __('Excellent Exam Result', 'student-manager'),
            'description' => __('Triggered when student achieves 90%+ exam result', 'student-manager'),
            'callback' => array($this, 'process_excellent_result_trigger')
        );
        
        return $triggers;
    }
    
    public function add_custom_conditions($conditions) {
        $conditions['student_status'] = array(
            'category' => __('Student Management', 'student-manager'),
            'label' => __('Student Status', 'student-manager'),
            'description' => __('Check student current status', 'student-manager'),
            'callback' => array($this, 'check_student_status_condition')
        );
        
        return $conditions;
    }
    
    private function create_activity($subscriber_id, $title, $description, $type = 'note') {
        if (!self::is_fluentcrm_active()) {
            return false;
        }
        
        try {
            // Check if FluentCRM classes are available
            if (!class_exists('\FluentCrm\App\Models\SubscriberNote')) {
                error_log('FluentCRM SubscriberNote class not found');
                return false;
            }
            
            // Use SubscriberNote instead of SubscriberActivity for better compatibility
            $noteData = array(
                'subscriber_id' => $subscriber_id,
                'type' => 'system_log',
                'title' => $title,
                'description' => $description,
                'status' => 'published',
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            );
            
            return \FluentCrm\App\Models\SubscriberNote::create($noteData);
            
        } catch (Exception $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Student Manager FluentCRM Activity Error: ' . $e->getMessage());
            }
            return false;
        }
    }
    
    private function add_contact_tag($subscriber_id, $tag_name) {
        try {
            // Use FluentCRM API for tag operations if available
            if (function_exists('FluentCrmApi')) {
                $tagApi = FluentCrmApi('tags');
                $contactApi = FluentCrmApi('contacts');
                
                // Find or create tag
                $tag = $tagApi->getTag($tag_name);
                if (!$tag) {
                    $tag = $tagApi->create(['title' => $tag_name]);
                }
                
                if ($tag && isset($tag->id)) {
                    // Attach tag to contact
                    $contactApi->attachTags([$tag->id], [$subscriber_id]);
                    error_log('FluentCRM Hooks: Tag "' . $tag_name . '" added via API to subscriber ID: ' . $subscriber_id);
                    return;
                }
            }
            
            // Fallback to direct model operations
            $contact = \FluentCrm\App\Models\Subscriber::find($subscriber_id);
            if ($contact) {
                $contact->attachTags(array($tag_name));
                error_log('FluentCRM Hooks: Tag "' . $tag_name . '" added via Model to subscriber ID: ' . $subscriber_id);
            }
        } catch (Exception $e) {
            error_log('FluentCRM Hooks: Failed to add tag: ' . $e->getMessage());
        }
    }
    
    private function update_status_tags($subscriber_id, $old_status, $new_status) {
        try {
            $contact = \FluentCrm\App\Models\Subscriber::find($subscriber_id);
            if (!$contact) {
                return;
            }
            
            // Remove old status tag
            if ($old_status) {
                $contact->detachTags(array('student-' . $old_status));
            }
            
            // Add new status tag
            $contact->attachTags(array('student-' . $new_status));
            
            // Always ensure base 'student' tag is present
            $contact->attachTags(array('student'));
            
        } catch (Exception $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Student Manager Status Tag Error: ' . $e->getMessage());
            }
        }
    }
    
    private function trigger_status_automation($subscriber_id, $status) {
        // Trigger FluentCRM automation based on status
        do_action('fluentcrm_contact_added_to_tags', array('student-' . $status), $subscriber_id);
        do_action('student_manager_status_automation', $subscriber_id, $status);
    }
    
    private function trigger_excellent_result_automation($subscriber_id, $exam_data) {
        // Add excellent student tag
        $this->add_contact_tag($subscriber_id, 'excellent-student');
        
        // Trigger automation
        do_action('fluentcrm_contact_added_to_tags', array('excellent-student'), $subscriber_id);
        do_action('student_manager_excellent_result', $subscriber_id, $exam_data);
    }
    
    public function process_status_trigger($funnel, $subscriber, $args) {
        // Process status change trigger for automations
        return true;
    }
    
    public function process_excellent_result_trigger($funnel, $subscriber, $args) {
        // Process excellent result trigger for automations
        return true;
    }
    
    public function check_student_status_condition($subscriber, $condition_settings) {
        // Check if subscriber meets student status condition
        try {
            $student = $this->get_student_by_subscriber_id($subscriber->id);
            if (!$student) {
                return false;
            }
            
            $required_status = $condition_settings['status'] ?? '';
            return $student->status === $required_status;
            
        } catch (Exception $e) {
            return false;
        }
    }
    
    private function get_student_by_subscriber_id($subscriber_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_students';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE subscriber_id = %d AND deleted_at IS NULL",
            $subscriber_id
        ));
    }
    
    /**
     * Clean up activities when student is deleted
     */
    public function cleanup_activities($subscriber_id, $type = null) {
        try {
            $query = \FluentCrm\App\Models\SubscriberActivity::where('subscriber_id', $subscriber_id);
            
            if ($type) {
                $query->where('type', $type);
            } else {
                $query->whereIn('type', array(
                    'student_created', 'student_updated', 'status_changed',
                    'hours_added', 'exam_added', 'seminar_added'
                ));
            }
            
            return $query->delete();
            
        } catch (Exception $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Student Manager Activity Cleanup Error: ' . $e->getMessage());
            }
            return false;
        }
    }
    
    public function handle_hours_updated($student_id, $old_data, $new_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if (!$student || !$student->subscriber_id) {
            return;
        }
        
        $this->create_activity(
            $student->subscriber_id,
            __('Learning Hours Updated', 'student-manager'),
            sprintf(
                __('Updated hours for semester %s - Practice minutes: %s', 'student-manager'),
                esc_html($new_data['semester'] ?? ''),
                esc_html($new_data['practice_minutes'] ?? '0')
            ),
            'hours_updated'
        );
    }
    
    public function handle_hours_deleted($student_id, $hours_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if (!$student || !$student->subscriber_id) {
            return;
        }
        
        $this->create_activity(
            $student->subscriber_id,
            __('Learning Hours Deleted', 'student-manager'),
            sprintf(
                __('Deleted hours for semester %s - Practice minutes: %s', 'student-manager'),
                esc_html($hours_data['semester'] ?? ''),
                esc_html($hours_data['practice_minutes'] ?? '0')
            ),
            'hours_deleted'
        );
    }
    
    public function handle_exam_updated($student_id, $old_data, $new_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if (!$student || !$student->subscriber_id) {
            return;
        }
        
        $this->create_activity(
            $student->subscriber_id,
            __('Exam Result Updated', 'student-manager'),
            sprintf(
                __('Updated exam: %s - New result: %s%% (%s)', 'student-manager'),
                esc_html($new_data['exam_name'] ?? ''),
                esc_html($new_data['percentage'] ?? '0'),
                esc_html($new_data['grade'] ?? '')
            ),
            'exam_updated'
        );
    }
    
    public function handle_exam_deleted($student_id, $exam_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if (!$student || !$student->subscriber_id) {
            return;
        }
        
        $this->create_activity(
            $student->subscriber_id,
            __('Exam Result Deleted', 'student-manager'),
            sprintf(
                __('Deleted exam: %s - Result: %s%% (%s)', 'student-manager'),
                esc_html($exam_data['exam_name'] ?? ''),
                esc_html($exam_data['percentage'] ?? '0'),
                esc_html($exam_data['grade'] ?? '')
            ),
            'exam_deleted'
        );
    }
    
    public function handle_seminar_updated($student_id, $old_data, $new_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if (!$student || !$student->subscriber_id) {
            return;
        }
        
        $participated = isset($new_data['participated']) && $new_data['participated'] ? 
            __('Yes', 'student-manager') : __('No', 'student-manager');
        
        $this->create_activity(
            $student->subscriber_id,
            __('Seminar Participation Updated', 'student-manager'),
            sprintf(
                __('Updated seminar: %s - Participated: %s', 'student-manager'),
                esc_html($new_data['seminar_name'] ?? ''),
                $participated
            ),
            'seminar_updated'
        );
    }
    
    public function handle_seminar_deleted($student_id, $seminar_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if (!$student || !$student->subscriber_id) {
            return;
        }
        
        $participated = isset($seminar_data['participated']) && $seminar_data['participated'] ? 
            __('Yes', 'student-manager') : __('No', 'student-manager');
        
        $this->create_activity(
            $student->subscriber_id,
            __('Seminar Participation Deleted', 'student-manager'),
            sprintf(
                __('Deleted seminar: %s - Participated: %s', 'student-manager'),
                esc_html($seminar_data['seminar_name'] ?? ''),
                $participated
            ),
            'seminar_deleted'
        );
    }
    
    public function handle_tuition_fee_added($student_id, $tuition_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if (!$student || !$student->subscriber_id) {
            return;
        }
        
        $this->create_activity(
            $student->subscriber_id,
            __('Tuition Fee Added', 'student-manager'),
            sprintf(
                __('Total: %s, Paid: %s, Due: %s - Date: %s', 'student-manager'),
                esc_html($tuition_data['total_amount'] ?? '0'),
                esc_html($tuition_data['paid_amount'] ?? '0'),
                esc_html($tuition_data['due_amount'] ?? '0'),
                esc_html($tuition_data['date'] ?? '')
            ),
            'tuition_fee_added'
        );
    }
    
    public function handle_tuition_fee_updated($student_id, $old_data, $new_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if (!$student || !$student->subscriber_id) {
            return;
        }
        
        $this->create_activity(
            $student->subscriber_id,
            __('Tuition Fee Updated', 'student-manager'),
            sprintf(
                __('Updated payment - Total: %s, Paid: %s, Due: %s - Date: %s', 'student-manager'),
                esc_html($new_data['total_amount'] ?? '0'),
                esc_html($new_data['paid_amount'] ?? '0'),
                esc_html($new_data['due_amount'] ?? '0'),
                esc_html($new_data['date'] ?? '')
            ),
            'tuition_fee_updated'
        );
    }
    
    public function handle_tuition_fee_deleted($student_id, $tuition_data) {
        $student = Student_Manager_Database::get_student($student_id);
        if (!$student || !$student->subscriber_id) {
            return;
        }
        
        $this->create_activity(
            $student->subscriber_id,
            __('Tuition Fee Deleted', 'student-manager'),
            sprintf(
                __('Deleted payment record - Total: %s, Paid: %s, Due: %s - Date: %s', 'student-manager'),
                esc_html($tuition_data['total_amount'] ?? '0'),
                esc_html($tuition_data['paid_amount'] ?? '0'),
                esc_html($tuition_data['due_amount'] ?? '0'),
                esc_html($tuition_data['date'] ?? '')
            ),
            'tuition_fee_deleted'
        );
    }
    
    /**
     * Get all notes for a subscriber
     */
    public function get_subscriber_notes($subscriber_id, $limit = 10) {
        try {
            return \FluentCrm\App\Models\SubscriberNote::where('subscriber_id', $subscriber_id)
                ->whereIn('type', ['student_hours', 'student_exam', 'student_seminar', 'tuition_fee_added', 'tuition_fee_updated', 'tuition_fee_deleted'])
                ->orderBy('created_at', 'DESC')
                ->limit($limit)
                ->get();
        } catch (Exception $e) {
            return array();
        }
    }
    
    /**
     * Delete notes when student data is deleted (GDPR compliance)
     */
    public function cleanup_notes($subscriber_id, $type = null) {
        try {
            $query = \FluentCrm\App\Models\SubscriberNote::where('subscriber_id', $subscriber_id);
            
            if ($type) {
                $query->where('type', $type);
            } else {
                $query->whereIn('type', [
                    'student_hours', 'student_exam', 'student_seminar',
                    'tuition_fee_added', 'tuition_fee_updated', 'tuition_fee_deleted',
                    'hours_added', 'hours_updated', 'hours_deleted',
                    'exam_added', 'exam_updated', 'exam_deleted',
                    'seminar_added', 'seminar_updated', 'seminar_deleted'
                ]);
            }
            
            return $query->delete();
            
        } catch (Exception $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Student Manager FluentCRM Note Cleanup Error: ' . $e->getMessage());
            }
            return false;
        }
    }
}
