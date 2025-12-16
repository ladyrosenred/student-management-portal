<?php
/**
 * FluentForm Integration for Student Manager
 * Automatically creates seminar records when FluentForm submissions are received
 * 
 * @package StudentManager
 * @since 1.7.0
 */

if (!defined('ABSPATH')) {
    exit;
}

use FluentForm\App\Services\Integrations\IntegrationManager;
use FluentForm\Framework\Foundation\Application;
use FluentForm\Framework\Helpers\ArrayHelper;

class Student_Manager_FluentForm_Integration extends IntegrationManager {
    
    /**
     * Constructor
     * 
     * @param Application $app FluentForm application instance
     */
    public function __construct(Application $app = null) {
        try {
            parent::__construct(
                $app,
                'Student Manager',                          // Title
                'student_manager_seminar',                  // Integration Key
                '_fluentform_student_manager_settings',     // Option Key (global settings)
                'student_manager_seminar_feed',             // Feed meta key
                30                                          // Priority
            );
            
            // Set logo and description
            $this->logo = STUDENT_MANAGER_PLUGIN_URL . 'assets/img/student-manager-icon.png';
            $this->description = __('Automatically create seminar records in Student Manager when forms are submitted.', 'student-manager');
            
            // Register admin hooks for UI
            $this->registerAdminHooks();
            
            // Register the main submission handler
            add_action('fluentform/integration_notify_' . $this->integrationKey, array($this, 'notify'), 10, 4);
            
            // Disable async notification (run immediately)
            add_filter('fluentform/notifying_async_' . $this->integrationKey, '__return_false');
            
        } catch (Exception $e) {
            error_log('FluentForm Integration Constructor ERROR: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
        }
    }
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        static $instance = null;
        
        if (null === $instance) {
            // FluentForm Application instance needed for parent constructor
            if (function_exists('wpFluentForm')) {
                $app = wpFluentForm();
                $instance = new self($app);
            }
        }
        
        return $instance;
    }
    
    /**
     * Get global settings fields (no global API settings needed for this integration)
     */
    public function getGlobalFields($fields) {
        return [
            'logo' => $this->logo,
            'menu_title' => __('Student Manager Settings', 'student-manager'),
            'menu_description' => __('Student Manager integration allows you to automatically create seminar records when forms are submitted. No API configuration is required as this is a local WordPress integration.', 'student-manager'),
            'valid_message' => __('Student Manager integration is active', 'student-manager'),
            'invalid_message' => __('Student Manager integration is not properly configured', 'student-manager'),
            'save_button_text' => __('Save Settings', 'student-manager'),
            'fields' => [
                'enabled' => [
                    'type' => 'checkbox',
                    'label' => __('Enable Integration', 'student-manager'),
                    'checkbox_label' => __('Enable Student Manager integration', 'student-manager'),
                ]
            ],
            'hide_on_valid' => false,
            'discard_settings' => [
                'section_description' => __('Student Manager integration is active', 'student-manager'),
                'button_text' => __('Disable Integration', 'student-manager'),
                'data' => [
                    'enabled' => ''
                ]
            ]
        ];
    }
    
    /**
     * Get global settings
     */
    public function getGlobalSettings($settings) {
        $globalSettings = get_option($this->optionKey);
        if (!$globalSettings) {
            $globalSettings = [];
        }
        
        $defaults = [
            'enabled' => 'yes',
            'status' => true
        ];
        
        return wp_parse_args($globalSettings, $defaults);
    }
    
    /**
     * Save global settings
     */
    public function saveGlobalSettings($settings) {
        $globalSettings = [
            'enabled' => ArrayHelper::get($settings, 'enabled', 'yes'),
            'status' => true
        ];
        
        update_option($this->optionKey, $globalSettings, 'no');
        
        wp_send_json_success([
            'message' => __('Settings saved successfully', 'student-manager'),
            'status' => true
        ], 200);
    }
    
    /**
     * Push integration to form integrations list
     */
    public function pushIntegration($integrations, $formId) {
        $integrations[$this->integrationKey] = [
            'title' => $this->title,
            'logo' => $this->logo,
            'is_active' => true,
            'configure_title' => __('Student Manager Integration', 'student-manager'),
            'global_configure_url' => admin_url('admin.php?page=fluent_forms_settings#general-student_manager_seminar-settings'),
            'configure_message' => __('Create seminar records automatically when forms are submitted', 'student-manager'),
            'configure_button_text' => __('Configure', 'student-manager'),
        ];
        
        return $integrations;
    }
    
    /**
     * Get integration defaults
     */
    public function getIntegrationDefaults($settings, $formId) {
        return [
            'name' => '',
            'student_email' => '',
            'student_internal_code' => '',
            'global_seminar_id' => '',
            'seminar_name' => '',
            'seminar_date' => '',
            'seminar_end_date' => '',
            'seminar_hours' => '',
            'certificate' => '',
            'participated' => false,
            'note' => '',
            'year_level_id' => '',
            'conditionals' => [
                'conditions' => [],
                'status' => false,
                'type' => 'all'
            ],
            'enabled' => true
        ];
    }
    
    /**
     * Get settings fields for feed configuration
     */
    public function getSettingsFields($settings, $formId) {
        return [
            'fields' => [
                [
                    'key' => 'name',
                    'label' => __('Feed Name', 'student-manager'),
                    'required' => true,
                    'placeholder' => __('e.g., Seminar Registration Feed', 'student-manager'),
                    'component' => 'text'
                ],
                [
                    'key' => 'student_email',
                    'label' => __('Student Email', 'student-manager'),
                    'required' => true,
                    'placeholder' => __('Select email field', 'student-manager'),
                    'tips' => __('Map the form field that contains the student\'s email address.', 'student-manager'),
                    'component' => 'value_text',
                    'field_label' => __('Email Field', 'student-manager'),
                ],
                [
                    'key' => 'student_internal_code',
                    'label' => __('Student Internal Code (Optional)', 'student-manager'),
                    'required' => false,
                    'placeholder' => __('Select internal code field', 'student-manager'),
                    'tips' => __('If available, map the student\'s internal code for more accurate matching.', 'student-manager'),
                    'component' => 'value_text',
                ],
                [
                    'key' => 'global_seminar_id',
                    'label' => __('Global Seminar', 'student-manager'),
                    'required' => false,
                    'placeholder' => __('-- Select Global Seminar (Optional) --', 'student-manager'),
                    'tips' => __('If you want to assign the student to an existing global seminar, select it here. Leave empty to create a custom seminar record instead.', 'student-manager'),
                    'component' => 'select',
                    'options' => $this->getGlobalSeminars(),
                ],
                [
                    'key' => 'seminar_name',
                    'label' => __('Seminar Name', 'student-manager'),
                    'required' => false,
                    'placeholder' => __('Select or enter seminar name', 'student-manager'),
                    'tips' => __('Required if no global seminar is selected. The name of the seminar. Can be a form field or static text.', 'student-manager'),
                    'component' => 'value_text',
                ],
                [
                    'key' => 'seminar_date',
                    'label' => __('Seminar Date', 'student-manager'),
                    'required' => false,
                    'placeholder' => __('Select date field', 'student-manager'),
                    'tips' => __('Required if no global seminar is selected. The start date of the seminar (format: YYYY-MM-DD).', 'student-manager'),
                    'component' => 'value_text',
                ],
                [
                    'key' => 'seminar_end_date',
                    'label' => __('Seminar End Date (Optional)', 'student-manager'),
                    'required' => false,
                    'placeholder' => __('Select end date field', 'student-manager'),
                    'tips' => __('The end date of the seminar if it spans multiple days.', 'student-manager'),
                    'component' => 'value_text',
                ],
                [
                    'key' => 'seminar_hours',
                    'label' => __('Seminar Hours', 'student-manager'),
                    'required' => false,
                    'placeholder' => __('Select hours field or enter value', 'student-manager'),
                    'tips' => __('Number of hours for this seminar.', 'student-manager'),
                    'component' => 'value_text',
                ],
                [
                    'key' => 'certificate',
                    'label' => __('Certificate', 'student-manager'),
                    'required' => false,
                    'placeholder' => __('Select certificate field', 'student-manager'),
                    'tips' => __('Certificate information or URL.', 'student-manager'),
                    'component' => 'value_text',
                ],
                [
                    'key' => 'participated',
                    'label' => __('Mark as Participated', 'student-manager'),
                    'tips' => __('Automatically mark the student as having participated in the seminar.', 'student-manager'),
                    'component' => 'checkbox-single',
                    'checkbox_label' => __('Mark student as participated', 'student-manager'),
                ],
                [
                    'key' => 'note',
                    'label' => __('Note', 'student-manager'),
                    'required' => false,
                    'placeholder' => __('Select note field or enter text', 'student-manager'),
                    'tips' => __('Additional notes about the seminar registration.', 'student-manager'),
                    'component' => 'value_textarea',
                ],
                [
                    'key' => 'year_level_id',
                    'label' => __('Year Level', 'student-manager'),
                    'required' => false,
                    'placeholder' => __('Select year level', 'student-manager'),
                    'tips' => __('Assign this seminar to a specific year level.', 'student-manager'),
                    'component' => 'select',
                    'options' => $this->getYearLevels(),
                ],
                [
                    'key' => 'conditionals',
                    'label' => __('Conditional Logic', 'student-manager'),
                    'tips' => __('Create seminar record conditionally based on form values.', 'student-manager'),
                    'component' => 'conditional_block'
                ],
                [
                    'key' => 'enabled',
                    'label' => __('Status', 'student-manager'),
                    'component' => 'checkbox-single',
                    'checkbox_label' => __('Enable this feed', 'student-manager')
                ]
            ],
            'button_require_list' => false,
            'integration_title' => $this->title
        ];
    }
    
    /**
     * Handle notification (form submission)
     * This is called by FluentForm when a form is submitted
     * 
     * @param array $feed Feed settings
     * @param array $formData Form data
     * @param object $entry Submission entry
     * @param object $form Form object
     */
    public function notify($feed, $formData, $entry, $form) {
        try {
            // Get processed values from feed
            $feedData = $feed['processedValues'];
            
            // Find student
            $student = $this->find_student($feedData, $formData);
            
            if (!$student) {
                $error_msg = __('Student not found. Email or Internal Code may be incorrect.', 'student-manager');
                do_action('fluentform/integration_action_result', $feed, 'failed', $error_msg);
                error_log('FluentForm Student Manager Integration: ' . $error_msg);
                return;
            }
            
            // Prepare seminar data
            $seminar_data = $this->prepare_seminar_data($student->id, $feedData, $formData, $entry);
            
            // Validate seminar data
            $validation_error = $this->validate_seminar_data($seminar_data);
            if ($validation_error) {
                do_action('fluentform/integration_action_result', $feed, 'failed', $validation_error);
                error_log('FluentForm Student Manager Integration: ' . $validation_error);
                return;
            }
            
            // Save seminar record
            $seminar_id = $this->save_seminar($seminar_data);
            
            if ($seminar_id) {
                $success_msg = sprintf(
                    __('Seminar "%s" created successfully for student %s (ID: %d)', 'student-manager'),
                    $seminar_data['seminar_name'],
                    $student->full_name,
                    $seminar_id
                );
                
                do_action('fluentform/integration_action_result', $feed, 'success', $success_msg);
                
                error_log('FluentForm Student Manager Integration: ' . $success_msg);
                
                // Trigger FluentCRM integration if available
                if (defined('FLUENTCRM') && class_exists('FluentCrm\App\Models\Subscriber')) {
                    do_action('student_manager_seminar_added', $student->id, $seminar_data);
                }
            } else {
                $error_msg = __('Failed to create seminar record.', 'student-manager');
                do_action('fluentform/integration_action_result', $feed, 'failed', $error_msg);
                error_log('FluentForm Student Manager Integration: ' . $error_msg);
            }
            
        } catch (Exception $e) {
            $error_msg = sprintf(__('Error: %s', 'student-manager'), $e->getMessage());
            do_action('fluentform/integration_action_result', $feed, 'failed', $error_msg);
            error_log('FluentForm Student Manager Integration Exception: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
        } catch (Error $e) {
            $error_msg = sprintf(__('Fatal Error: %s', 'student-manager'), $e->getMessage());
            do_action('fluentform/integration_action_result', $feed, 'failed', $error_msg);
            error_log('FluentForm Student Manager Integration Fatal Error: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
        }
    }
    
    /**
     * Find student by email or internal code
     * 
     * @param array $settings Feed settings
     * @param array $formData Form data
     * @return object|null Student object or null
     */
    private function find_student($settings, $formData) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_students';
        
        // Settings already contains processed values, no need for get_field_value()
        // Try to find by email
        if (!empty($settings['student_email'])) {
            $email = $settings['student_email'];
            
            if (!empty($email)) {
                $student = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $table WHERE email = %s AND deleted_at IS NULL LIMIT 1",
                    sanitize_email($email)
                ));
                
                if ($student) {
                    return $student;
                }
            }
        }
        
        // Try to find by internal code
        if (!empty($settings['student_internal_code'])) {
            $internal_code = $settings['student_internal_code'];
            
            if (!empty($internal_code)) {
                $student = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $table WHERE internal_code = %s AND deleted_at IS NULL LIMIT 1",
                    sanitize_text_field($internal_code)
                ));
                
                if ($student) {
                    return $student;
                }
            }
        }
        
        // Try to find by subscriber_id (FluentCRM)
        if (!empty($settings['student_subscriber_id'])) {
            $subscriber_id = $this->get_field_value($settings['student_subscriber_id'], $formData);
            
            if (!empty($subscriber_id)) {
                $student = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $table WHERE subscriber_id = %d AND deleted_at IS NULL LIMIT 1",
                    intval($subscriber_id)
                ));
                
                if ($student) {
                    return $student;
                }
            }
        }
        
        return null;
    }
    
    /**
     * Prepare seminar data from form submission
     * 
     * @param int $student_id Student ID
     * @param array $settings Feed settings
     * @param array $formData Form data
     * @param object $entry Submission entry
     * @return array Seminar data
     */
    private function prepare_seminar_data($student_id, $settings, $formData, $entry) {
        global $wpdb;
        
        // Check if global seminar is selected
        $global_seminar_id = !empty($settings['global_seminar_id']) ? intval($settings['global_seminar_id']) : 0;
        
        $data = array(
            'student_id' => $student_id,
            'source' => 'fluentform',
            'source_hash' => md5($entry->id . '_' . $student_id . '_' . time())
        );
        
        // If global seminar is selected, load data from it
        if ($global_seminar_id > 0) {
            $global_seminar = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}insp_global_seminars WHERE id = %d AND deleted_at IS NULL",
                $global_seminar_id
            ));
            
            if ($global_seminar) {
                $data['global_seminar_id'] = $global_seminar_id;
                $data['seminar_name'] = $global_seminar->seminar_name;
                $data['date'] = $global_seminar->start_date;
                $data['end_date'] = $global_seminar->end_date;
                $data['hours'] = $global_seminar->hours;
                $data['source'] = 'global_seminar';
            } else {
                error_log('FluentForm: Global seminar ID ' . $global_seminar_id . ' not found');
                // Fallback to manual data
                $global_seminar_id = 0;
            }
        }
        
        // If no global seminar or it wasn't found, use manual data (already processed)
        if ($global_seminar_id === 0) {
            $data['seminar_name'] = !empty($settings['seminar_name']) ? $settings['seminar_name'] : '';
            $data['date'] = !empty($settings['seminar_date']) ? $settings['seminar_date'] : '';
            $data['end_date'] = !empty($settings['seminar_end_date']) ? $settings['seminar_end_date'] : null;
            $data['hours'] = !empty($settings['seminar_hours']) ? floatval($settings['seminar_hours']) : 0;
        }
        
        // Always allow custom fields from form (already processed)
        $data['certificate'] = !empty($settings['certificate']) ? $settings['certificate'] : '';
        $data['participated'] = !empty($settings['participated']) ? 1 : 0;
        $data['note'] = !empty($settings['note']) ? $settings['note'] : '';
        $data['year_level_id'] = !empty($settings['year_level_id']) ? intval($settings['year_level_id']) : null;
        
        // Add note about source
        $source_note = sprintf(
            __('Automatically created from FluentForm submission #%d', 'student-manager'),
            $entry->id
        );
        
        if ($global_seminar_id > 0) {
            $source_note .= "\n" . sprintf(
                __('Assigned to global seminar: %s', 'student-manager'),
                $data['seminar_name']
            );
        }
        
        if (empty($data['note'])) {
            $data['note'] = $source_note;
        } else {
            $data['note'] .= "\n\n" . $source_note;
        }
        
        return $data;
    }
    
    /**
     * Get field value from form data
     * 
     * @param string $field_key Field key (can be shortcode like {input_1})
     * @param array $formData Form data
     * @return string Field value
     */
    private function get_field_value($field_key, $formData) {
        if (empty($field_key)) {
            return '';
        }
        
        // Handle shortcode format {input_name} or {inputs.name}
        if (preg_match('/\{(.*?)\}/', $field_key, $matches)) {
            $field_name = $matches[1];
            
            // Try with the full name first (e.g., "inputs.email")
            if (isset($formData[$field_name])) {
                return $formData[$field_name];
            }
            
            // Try without "inputs." prefix (e.g., "email")
            $field_name_without_prefix = str_replace('inputs.', '', $field_name);
            if (isset($formData[$field_name_without_prefix])) {
                return $formData[$field_name_without_prefix];
            }
            
            // Try with ArrayHelper for nested values
            if (class_exists('FluentForm\Framework\Helpers\ArrayHelper')) {
                $value = ArrayHelper::get($formData, $field_name);
                if ($value !== null) {
                    return $value;
                }
            }
            
            return '';
        }
        
        // Direct field name
        return isset($formData[$field_key]) ? $formData[$field_key] : '';
    }
    
    /**
     * Validate seminar data
     * 
     * @param array $data Seminar data
     * @return string|null Error message or null if valid
     */
    private function validate_seminar_data($data) {
        if (empty($data['student_id'])) {
            return __('Student ID is required.', 'student-manager');
        }
        
        // If using global seminar, some fields are loaded from global seminar
        $using_global_seminar = !empty($data['global_seminar_id']);
        
        if (empty($data['seminar_name'])) {
            return __('Seminar name is required. Either select a global seminar or provide a seminar name.', 'student-manager');
        }
        
        if (empty($data['date'])) {
            return __('Seminar date is required. Either select a global seminar or provide a seminar date.', 'student-manager');
        }
        
        // Validate date format
        if (!empty($data['date']) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['date'])) {
            return __('Invalid date format. Expected: YYYY-MM-DD', 'student-manager');
        }
        
        // Validate end_date if provided
        if (!empty($data['end_date']) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['end_date'])) {
            return __('Invalid end date format. Expected: YYYY-MM-DD', 'student-manager');
        }
        
        return null;
    }
    
    /**
     * Save seminar record to database
     * 
     * @param array $data Seminar data
     * @return int|false Seminar ID or false on failure
     */
    private function save_seminar($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_seminars';
        
        // Check for duplicate (same student, date, seminar name)
        if (!empty($data['source_hash'])) {
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $table WHERE student_id = %d AND date = %s AND seminar_name = %s AND deleted_at IS NULL",
                $data['student_id'],
                $data['date'],
                $data['seminar_name']
            ));
            
            if ($existing) {
                error_log('FluentForm Student Manager Integration: Duplicate seminar detected, skipping creation.');
                return $existing;
            }
        }
        
        // Add timestamps
        $data['created_at'] = current_time('mysql');
        $data['updated_at'] = current_time('mysql');
        $data['created_by'] = get_current_user_id() ?: null;
        $data['updated_by'] = get_current_user_id() ?: null;
        
        // Insert record
        $result = $wpdb->insert($table, $data);
        
        if ($result === false) {
            error_log('FluentForm Student Manager Integration: Database error: ' . $wpdb->last_error);
            return false;
        }
        
        $seminar_id = $wpdb->insert_id;
        
        // Log audit trail
        try {
            Student_Manager_Audit_Logger::log('seminar', $seminar_id, 'create', array(
                'student_id' => $data['student_id'],
                'seminar_name' => $data['seminar_name'],
                'source' => 'fluentform',
                'date' => $data['date']
            ));
        } catch (Exception $e) {
            error_log('Audit logger error: ' . $e->getMessage());
        }
        
        return $seminar_id;
    }
    
    /**
     * Get year levels for dropdown
     * 
     * @return array Year levels
     */
    private function getYearLevels() {
        global $wpdb;
        
        $year_levels = $wpdb->get_results(
            "SELECT id, name FROM {$wpdb->prefix}insp_student_year_levels 
            WHERE deleted_at IS NULL 
            ORDER BY sort_order ASC, name ASC"
        );
        
        $options = array('' => __('-- Select Year Level --', 'student-manager'));
        
        foreach ($year_levels as $level) {
            $options[$level->id] = $level->name;
        }
        
        return $options;
    }
    
    /**
     * Get global seminars for dropdown
     * 
     * @return array Global seminars
     */
    private function getGlobalSeminars() {
        global $wpdb;
        
        $seminars = $wpdb->get_results(
            "SELECT id, seminar_name, start_date, end_date FROM {$wpdb->prefix}insp_global_seminars 
            WHERE is_active = 1 AND deleted_at IS NULL 
            ORDER BY start_date DESC, seminar_name ASC"
        );
        
        $options = array('' => __('-- Select Global Seminar (Optional) --', 'student-manager'));
        
        foreach ($seminars as $seminar) {
            $label = $seminar->seminar_name;
            if ($seminar->start_date) {
                $label .= ' (' . date_i18n(get_option('date_format'), strtotime($seminar->start_date)) . ')';
            }
            $options[$seminar->id] = $label;
        }
        
        return $options;
    }
    
    /**
     * Get merge fields for smart codes
     * Required by IntegrationManagerController
     * 
     * @param array $list List data
     * @param int $listId List ID
     * @param int $formId Form ID
     * @return array Merge fields
     */
    public function getMergeFields($list = [], $listId = 0, $formId = 0) {
        // Return empty array as we don't use merge fields for this integration
        // All field mapping is done through the standard FluentForm field mapper
        return [];
    }
}
