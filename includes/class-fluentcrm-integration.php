<?php
/**
 * FluentCRM Integration class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_FluentCRM_Integration {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function __construct() {
        add_action('init', array($this, 'init_integration'));
        
        // Debug log constructor
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Student Manager: FluentCRM Integration constructor called');
        }
        
        // Get settings
        $settings = get_option('student_manager_settings', array());
        $integration_enabled = isset($settings['fluentcrm_integration_enabled']) ? $settings['fluentcrm_integration_enabled'] : 1;
        
        // Debug settings
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Student Manager: FluentCRM settings - integration_enabled: ' . ($integration_enabled ? 'yes' : 'no'));
            error_log('Student Manager: FluentCRM settings - FLUENTCRM defined: ' . (defined('FLUENTCRM') ? 'yes' : 'no'));
            error_log('Student Manager: FluentCRM settings - profile_section_enabled: ' . (isset($settings['fluentcrm_profile_section_enabled']) && $settings['fluentcrm_profile_section_enabled'] ? 'yes' : 'no'));
        }
        
        // Only initialize if integration is enabled
        if ($integration_enabled && defined('FLUENTCRM')) {
            // Delay initialization until FluentCRM is fully loaded
            add_action('init', array($this, 'delayed_init'), 20);
        }
    }
    
    public function delayed_init() {
        $settings = get_option('student_manager_settings', array());
        
        // Debug delayed init
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Student Manager: delayed_init() called - FluentCrmApi exists: ' . (function_exists('FluentCrmApi') ? 'yes' : 'no'));
        }
        
        // Initialize profile integration if enabled
        if (isset($settings['fluentcrm_profile_section_enabled']) && $settings['fluentcrm_profile_section_enabled'] && function_exists('FluentCrmApi')) {
            if (!class_exists('Student_Manager_FluentCRM_Profile_Integration')) {
                require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-fluentcrm-profile-integration.php';
            }
            Student_Manager_FluentCRM_Profile_Integration::init();
            
            // Debug log
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Student Manager: Profile Integration initialized from delayed_init');
            }
        } else {
            // Debug why profile integration is not loading
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Student Manager: Profile Integration NOT loaded in delayed_init - FluentCrmApi exists: ' . (function_exists('FluentCrmApi') ? 'yes' : 'no'));
            }
        }
        
        // Initialize notes integration if enabled (DISABLED - using hooks instead)
        // if (isset($settings['fluentcrm_notes_enabled']) && $settings['fluentcrm_notes_enabled']) {
        //     require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-fluentcrm-notes.php';
        //     Student_Manager_FluentCRM_Notes::init();
        // }
        
        // Initialize hooks integration if enabled
        if (isset($settings['fluentcrm_activity_timeline_enabled']) && $settings['fluentcrm_activity_timeline_enabled']) {
            require_once STUDENT_MANAGER_PLUGIN_DIR . 'includes/class-fluentcrm-hooks.php';
            Student_Manager_FluentCRM_Hooks::init();
            
            // Debug log
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Student Manager: FluentCRM Hooks initialized from delayed_init');
            }
        } else {
            // Debug why hooks integration is not loading
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Student Manager: FluentCRM Hooks NOT loaded - activity_timeline_enabled: ' . (isset($settings['fluentcrm_activity_timeline_enabled']) && $settings['fluentcrm_activity_timeline_enabled'] ? 'yes' : 'no'));
            }
        }
    }
    
    public function init_integration() {
        if ($this->is_fluentcrm_active()) {
            add_action('add_meta_boxes', array($this, 'add_contact_metabox'));
            add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        }
    }
    
    public function is_fluentcrm_active() {
        return class_exists('FluentCrm\App\Models\Subscriber');
    }
    
    public static function search_contacts($search_term) {
        if (!class_exists('FluentCrm\App\Models\Subscriber')) {
            return array();
        }
        
        try {
            $subscribers = \FluentCrm\App\Models\Subscriber::where('status', 'subscribed')
                ->where(function($query) use ($search_term) {
                    $query->where('email', 'LIKE', '%' . $search_term . '%')
                          ->orWhere('first_name', 'LIKE', '%' . $search_term . '%')
                          ->orWhere('last_name', 'LIKE', '%' . $search_term . '%');
                })
                ->limit(20)
                ->get();
            
            $results = array();
            foreach ($subscribers as $subscriber) {
                $results[] = array(
                    'id' => $subscriber->id,
                    'text' => $subscriber->full_name . ' (' . $subscriber->email . ')'
                );
            }
            
            return $results;
        } catch (Exception $e) {
            error_log('FluentCRM search error: ' . $e->getMessage());
            return array();
        }
    }
    
    public static function get_contact($subscriber_id) {
        if (!class_exists('FluentCrm\App\Models\Subscriber')) {
            return null;
        }
        
        try {
            return \FluentCrm\App\Models\Subscriber::find($subscriber_id);
        } catch (Exception $e) {
            error_log('FluentCRM get contact error: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Create or find FluentCRM contact by email
     */
    public static function create_or_find_contact($email, $first_name = '', $last_name = '', $full_name = '') {
        if (!class_exists('FluentCrm\App\Models\Subscriber')) {
            return null;
        }
        
        if (empty($email)) {
            return null;
        }
        
        try {
            // First try to find existing contact
            $subscriber = \FluentCrm\App\Models\Subscriber::where('email', $email)->first();
            
            if ($subscriber) {
                return $subscriber;
            }
            
            // Create new contact if not found
            $contact_data = array(
                'email' => $email,
                'status' => 'subscribed',
                'contact_type' => 'lead'
            );
            
            // Use full_name if provided, otherwise combine first_name and last_name
            if (!empty($full_name)) {
                $name_parts = explode(' ', trim($full_name), 2);
                $contact_data['first_name'] = $name_parts[0];
                $contact_data['last_name'] = isset($name_parts[1]) ? $name_parts[1] : '';
            } else {
                if (!empty($first_name)) {
                    $contact_data['first_name'] = $first_name;
                }
                if (!empty($last_name)) {
                    $contact_data['last_name'] = $last_name;
                }
            }
            
            $subscriber = \FluentCrm\App\Models\Subscriber::create($contact_data);
            
            // Add student tag
            self::add_contact_tag($subscriber->id, 'student');
            
            return $subscriber;
            
        } catch (Exception $e) {
            error_log('FluentCRM create/find contact error: ' . $e->getMessage());
            return null;
        }
    }
    
    public static function update_contact_meta($subscriber_id, $meta_key, $meta_value) {
        if (!class_exists('FluentCrm\App\Models\SubscriberMeta')) {
            return false;
        }
        
        try {
            return \FluentCrm\App\Models\SubscriberMeta::updateOrCreate(
                array(
                    'subscriber_id' => $subscriber_id,
                    'key' => $meta_key
                ),
                array(
                    'value' => $meta_value
                )
            );
        } catch (Exception $e) {
            error_log('FluentCRM update meta error: ' . $e->getMessage());
            return false;
        }
    }
    
    public static function add_contact_tag($subscriber_id, $tag_name) {
        if (!class_exists('FluentCrm\App\Models\Subscriber') || !class_exists('FluentCrm\App\Models\Tag')) {
            return false;
        }
        
        try {
            $subscriber = \FluentCrm\App\Models\Subscriber::find($subscriber_id);
            if (!$subscriber) {
                return false;
            }
            
            $tag = \FluentCrm\App\Models\Tag::firstOrCreate(array('title' => $tag_name));
            $subscriber->attachTags(array($tag->id));
            
            return true;
        } catch (Exception $e) {
            error_log('FluentCRM add tag error: ' . $e->getMessage());
            return false;
        }
    }
    
    public static function remove_contact_tag($subscriber_id, $tag_name) {
        if (!class_exists('FluentCrm\App\Models\Subscriber') || !class_exists('FluentCrm\App\Models\Tag')) {
            return false;
        }
        
        try {
            $subscriber = \FluentCrm\App\Models\Subscriber::find($subscriber_id);
            if (!$subscriber) {
                return false;
            }
            
            $tag = \FluentCrm\App\Models\Tag::where('title', $tag_name)->first();
            if ($tag) {
                $subscriber->detachTags(array($tag->id));
            }
            
            return true;
        } catch (Exception $e) {
            error_log('FluentCRM remove tag error: ' . $e->getMessage());
            return false;
        }
    }
    
    public function add_contact_metabox() {
        if (!$this->is_fluentcrm_active()) {
            return;
        }
        
        $screen = get_current_screen();
        if ($screen && $screen->id === 'fluentcrm_page_fluentcrm-admin') {
            add_meta_box(
                'student-manager-info',
                __('Student Information', 'student-manager'),
                array($this, 'render_contact_metabox'),
                'fluentcrm_contact',
                'side',
                'default'
            );
        }
    }
    
    public function render_contact_metabox($contact) {
        if (!$contact || !isset($contact->id)) {
            return;
        }
        
        $student = $this->get_student_by_subscriber_id($contact->id);
        
        if (!$student) {
            echo '<p>' . __('No student record found for this contact.', 'student-manager') . '</p>';
            return;
        }
        
        $total_hours = $student->total_hours;
        
        echo '<div class="student-summary">';
        echo '<p><strong>' . __('Status:', 'student-manager') . '</strong> ' . esc_html(ucfirst($student->status)) . '</p>';
        echo '<p><strong>' . __('Total Hours:', 'student-manager') . '</strong> ' . esc_html($total_hours) . '</p>';
        echo '<p><strong>' . __('Internal Code:', 'student-manager') . '</strong> ' . esc_html($student->internal_code ?: '-') . '</p>';
        echo '<p><strong>' . __('Last Updated:', 'student-manager') . '</strong> ' . esc_html(mysql2date(get_option('date_format'), $student->updated_at)) . '</p>';
        
        if (Student_Manager_Capabilities::current_user_can_view_reports()) {
            $view_url = admin_url('admin.php?page=student-manager&action=view&student_id=' . $student->id);
            echo '<p><a href="' . esc_url($view_url) . '" class="button button-primary" target="_blank">' . __('View Student Details', 'student-manager') . '</a></p>';
        }
        echo '</div>';
    }
    
    private function get_student_by_subscriber_id($subscriber_id) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}insp_students WHERE subscriber_id = %d AND deleted_at IS NULL",
            $subscriber_id
        ));
    }
    
    public function sync_contact_meta($subscriber_id, $list_ids) {
        $student = $this->get_student_by_subscriber_id($subscriber_id);
        
        if (!$student) {
            return;
        }
        
        // Update total hours meta
        $total_hours = $student->total_hours;
        $this->update_contact_meta($subscriber_id, 'student_total_hours', $total_hours);
        
        // Update status meta
        $this->update_contact_meta($subscriber_id, 'student_status', $student->status);
        
        // Add/remove tags based on status
        $this->sync_status_tags($subscriber_id, $student->status);
        
        // Check for recent exam results and add tags
        $this->sync_exam_tags($subscriber_id, $student->id);
    }
    
    private function sync_status_tags($subscriber_id, $status) {
        $status_tags = array('student_active', 'student_archived', 'student_suspended');
        
        // Remove all status tags first
        foreach ($status_tags as $tag) {
            $this->remove_contact_tag($subscriber_id, $tag);
        }
        
        // Add current status tag
        $this->add_contact_tag($subscriber_id, 'student_' . $status);
    }
    
    private function sync_exam_tags($subscriber_id, $student_id) {
        global $wpdb;
        
        // Get recent exam results (last 30 days)
        $recent_exams = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}insp_student_exams 
             WHERE student_id = %d 
             AND date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             AND deleted_at IS NULL
             ORDER BY date DESC",
            $student_id
        ));
        
        $passed_exams = 0;
        $failed_exams = 0;
        
        foreach ($recent_exams as $exam) {
            if (strtolower($exam->result) === 'passed') {
                $passed_exams++;
            } elseif (strtolower($exam->result) === 'failed') {
                $failed_exams++;
            }
        }
        
        // Remove existing exam tags
        $this->remove_contact_tag($subscriber_id, 'recent_exam_passed');
        $this->remove_contact_tag($subscriber_id, 'recent_exam_failed');
        
        // Add appropriate tags
        if ($passed_exams > 0) {
            $this->add_contact_tag($subscriber_id, 'recent_exam_passed');
        }
        
        if ($failed_exams > 0) {
            $this->add_contact_tag($subscriber_id, 'recent_exam_failed');
        }
    }
    
    public function enqueue_scripts() {
        if (!$this->is_fluentcrm_active()) {
            return;
        }
        
        wp_enqueue_style(
            'student-manager-fluentcrm',
            STUDENT_MANAGER_PLUGIN_URL . 'assets/css/fluentcrm.css',
            array(),
            STUDENT_MANAGER_VERSION
        );
    }
    
    /**
     * Scheduled sync function to update FluentCRM meta data
     */
    public static function scheduled_sync() {
        if (!class_exists('FluentCrm\App\Models\Subscriber')) {
            return;
        }
        
        global $wpdb;
        
        // Get all students with FluentCRM subscriber IDs
        $students = $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}insp_students 
             WHERE subscriber_id IS NOT NULL 
             AND deleted_at IS NULL"
        );
        
        foreach ($students as $student) {
            $instance = self::get_instance();
            $instance->sync_contact_meta($student->subscriber_id, array());
        }
    }
}

// Schedule weekly sync
if (!wp_next_scheduled('student_manager_fluentcrm_sync')) {
    wp_schedule_event(time(), 'weekly', 'student_manager_fluentcrm_sync');
}

add_action('student_manager_fluentcrm_sync', array('Student_Manager_FluentCRM_Integration', 'scheduled_sync'));
