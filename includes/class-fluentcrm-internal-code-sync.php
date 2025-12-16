<?php
/**
 * FluentCRM Internal Code Synchronization
 * 
 * This class handles synchronizing internal_code changes from Student Manager
 * to FluentCRM custom fields when the internal_code slug exists.
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_FluentCRM_Internal_Code_Sync {
    
    private static $instance = null;
    private $custom_fields_cache = null;
    private $cache_expiry = 300; // 5 minutes
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Hook into student updates
        add_action('student_manager_student_updated', array($this, 'handle_student_update'), 10, 3);
        
        // Hook into student creation (in case internal_code is set during creation)
        add_action('student_manager_student_created', array($this, 'handle_student_creation'), 10, 2);
        
        // Hook into plugin activation to create custom field
        add_action('student_manager_activated', array($this, 'ensure_custom_field_exists'));
    }
    
    /**
     * Handle student update - check if internal_code changed
     */
    public function handle_student_update($student_id, $old_data, $new_data) {
        // Check if internal_code was updated
        $old_internal_code = isset($old_data['internal_code']) ? $old_data['internal_code'] : '';
        $new_internal_code = isset($new_data['internal_code']) ? $new_data['internal_code'] : '';
        
        // Only proceed if internal_code actually changed
        if ($old_internal_code !== $new_internal_code) {
            $this->sync_internal_code_to_fluentcrm($student_id, $new_internal_code);
        }
    }
    
    /**
     * Handle student creation - sync internal_code if provided
     */
    public function handle_student_creation($student_id, $data) {
        if (!empty($data['internal_code'])) {
            $this->sync_internal_code_to_fluentcrm($student_id, $data['internal_code']);
        }
    }
    
    /**
     * Sync internal code to FluentCRM
     */
    private function sync_internal_code_to_fluentcrm($student_id, $internal_code) {
        // Check if FluentCRM is active
        if (!$this->is_fluentcrm_active()) {
            error_log('Student Manager: FluentCRM is not active, skipping internal_code sync');
            return false;
        }
        
        // Get student data
        $student = Student_Manager_Database::get_student($student_id);
        if (!$student || !$student->subscriber_id) {
            error_log("Student Manager: No FluentCRM subscriber_id found for student {$student_id}");
            return false;
        }
        
        // Check if internal_code custom field exists
        if (!$this->has_internal_code_field()) {
            error_log('Student Manager: internal_code custom field not found in FluentCRM');
            return false;
        }
        
        // Update FluentCRM contact
        return $this->update_fluentcrm_contact($student->subscriber_id, $internal_code);
    }
    
    /**
     * Check if FluentCRM is active
     */
    private function is_fluentcrm_active() {
        return class_exists('FluentCrm\App\Application') || function_exists('FluentCrmApi');
    }
    
    /**
     * Check if internal_code custom field exists in FluentCRM
     */
    private function has_internal_code_field() {
        $custom_fields = $this->get_fluentcrm_custom_fields();
        
        if (!$custom_fields) {
            return false;
        }
        
        // Look for field with slug 'internal_code'
        foreach ($custom_fields as $field) {
            if (isset($field['slug']) && $field['slug'] === 'internal_code') {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Get FluentCRM custom fields (with caching)
     */
    private function get_fluentcrm_custom_fields() {
        // Check cache first
        $cache_key = 'student_manager_fluentcrm_custom_fields';
        $cached_data = get_transient($cache_key);
        
        if ($cached_data !== false) {
            return $cached_data;
        }
        
        // Try to get custom fields via REST API
        $custom_fields = $this->fetch_custom_fields_via_api();
        
        // If API fails, try direct FluentCRM functions
        if (!$custom_fields && $this->is_fluentcrm_active()) {
            $custom_fields = $this->fetch_custom_fields_direct();
        }
        
        // Cache the result
        if ($custom_fields) {
            set_transient($cache_key, $custom_fields, $this->cache_expiry);
        }
        
        return $custom_fields;
    }
    
    /**
     * Fetch custom fields via REST API
     */
    private function fetch_custom_fields_via_api() {
        $api_url = rest_url('fluent-crm/v2/custom-fields/contacts');
        
        // Get API credentials from settings or use current user
        $response = wp_remote_get($api_url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->get_api_token(),
            ),
            'timeout' => 15,
        ));
        
        if (is_wp_error($response)) {
            error_log('Student Manager: Failed to fetch FluentCRM custom fields via API: ' . $response->get_error_message());
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['fields']) && is_array($data['fields'])) {
            return $data['fields'];
        }
        
        return false;
    }
    
    /**
     * Fetch custom fields directly via FluentCRM functions
     */
    private function fetch_custom_fields_direct() {
        try {
            if (function_exists('fluentcrm_get_option')) {
                $custom_fields = fluentcrm_get_option('contact_custom_fields', []);
                return $custom_fields;
            }
            
            // Alternative method using FluentCRM API
            if (class_exists('\FluentCrm\App\Models\CustomContactField')) {
                $fields = \FluentCrm\App\Models\CustomContactField::get();
                return $fields->toArray();
            }
        } catch (Exception $e) {
            error_log('Student Manager: Error fetching FluentCRM custom fields directly: ' . $e->getMessage());
        }
        
        return false;
    }
    
    /**
     * Update FluentCRM contact with internal_code
     */
    private function update_fluentcrm_contact($subscriber_id, $internal_code) {
        // Try REST API first
        if ($this->update_contact_via_api($subscriber_id, $internal_code)) {
            return true;
        }
        
        // Fallback to direct FluentCRM functions
        return $this->update_contact_direct($subscriber_id, $internal_code);
    }
    
    /**
     * Update contact via REST API
     */
    private function update_contact_via_api($subscriber_id, $internal_code) {
        $api_url = rest_url("fluent-crm/v2/subscribers/{$subscriber_id}");
        
        $data = array(
            'custom_values' => array(
                'internal_code' => $internal_code
            )
        );
        
        $response = wp_remote_request($api_url, array(
            'method' => 'PUT',
            'headers' => array(
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $this->get_api_token(),
            ),
            'body' => json_encode($data),
            'timeout' => 15,
        ));
        
        if (is_wp_error($response)) {
            error_log('Student Manager: Failed to update FluentCRM contact via API: ' . $response->get_error_message());
            return false;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code === 200) {
            error_log("Student Manager: Successfully updated FluentCRM contact {$subscriber_id} with internal_code: {$internal_code}");
            return true;
        }
        
        $body = wp_remote_retrieve_body($response);
        error_log("Student Manager: Failed to update FluentCRM contact. Response code: {$response_code}, Body: {$body}");
        return false;
    }
    
    /**
     * Update contact directly via FluentCRM functions
     */
    private function update_contact_direct($subscriber_id, $internal_code) {
        try {
            if (function_exists('FluentCrmApi')) {
                $contactApi = FluentCrmApi('contacts');
                $contact = $contactApi->getContact($subscriber_id);
                
                if ($contact) {
                    $contact->updateCustomField('internal_code', $internal_code);
                    error_log("Student Manager: Successfully updated FluentCRM contact {$subscriber_id} with internal_code: {$internal_code} (direct method)");
                    return true;
                }
            }
            
            // Alternative method using FluentCRM models
            if (class_exists('\FluentCrm\App\Models\Subscriber')) {
                $subscriber = \FluentCrm\App\Models\Subscriber::find($subscriber_id);
                if ($subscriber) {
                    $subscriber->updateCustomField('internal_code', $internal_code);
                    error_log("Student Manager: Successfully updated FluentCRM contact {$subscriber_id} with internal_code: {$internal_code} (model method)");
                    return true;
                }
            }
        } catch (Exception $e) {
            error_log('Student Manager: Error updating FluentCRM contact directly: ' . $e->getMessage());
        }
        
        return false;
    }
    
    /**
     * Get API token for FluentCRM REST API
     * This is a simplified version - you might want to implement proper API key management
     */
    private function get_api_token() {
        // For now, we'll use WordPress authentication
        // In a production environment, you should use proper FluentCRM API keys
        return wp_create_nonce('wp_rest');
    }
    
    /**
     * Clear custom fields cache
     */
    public function clear_cache() {
        delete_transient('student_manager_fluentcrm_custom_fields');
    }
    
    /**
     * Ensure internal_code custom field exists in FluentCRM
     * Called during plugin activation
     */
    public function ensure_custom_field_exists() {
        // Check if FluentCRM is active
        if (!$this->is_fluentcrm_active()) {
            error_log('Student Manager: FluentCRM is not active, skipping custom field creation');
            return false;
        }
        
        // Check if field already exists
        if ($this->has_internal_code_field()) {
            error_log('Student Manager: internal_code custom field already exists in FluentCRM');
            return true;
        }
        
        // Create the custom field
        return $this->create_internal_code_field();
    }
    
    /**
     * Create internal_code custom field in FluentCRM
     */
    private function create_internal_code_field() {
        try {
            // Try using FluentCRM's CustomContactField model
            if (class_exists('\FluentCrm\App\Models\CustomContactField')) {
                $customFieldModel = new \FluentCrm\App\Models\CustomContactField();
                
                // Get existing fields
                $existingFields = $customFieldModel->getGlobalFields();
                
                // Create new field definition
                $newField = array(
                    'slug' => 'internal_code',
                    'label' => 'Internal Code',
                    'type' => 'text',
                    'required' => false,
                    'is_public' => true,
                    'options' => array(),
                    'placeholder' => __('Enter internal code...', 'student-manager'),
                    'help' => __('Student internal identification code', 'student-manager')
                );
                
                // Add to existing fields
                $existingFields[] = $newField;
                
                // Save all fields
                $result = $customFieldModel->saveGlobalFields($existingFields);
                
                if ($result) {
                    error_log('Student Manager: Successfully created internal_code custom field in FluentCRM');
                    // Clear cache
                    $this->clear_cache();
                    return true;
                } else {
                    error_log('Student Manager: Failed to create internal_code custom field in FluentCRM');
                    return false;
                }
            }
            
            // Fallback method using WordPress options (if the above doesn't work)
            return $this->create_field_via_options();
            
        } catch (Exception $e) {
            error_log('Student Manager: Error creating internal_code custom field: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Fallback method to create custom field via WordPress options
     */
    private function create_field_via_options() {
        try {
            // Get current custom fields from options
            $custom_fields = get_option('_fluentcrm_global_contact_custom_fields', array());
            
            // Check if field already exists
            foreach ($custom_fields as $field) {
                if (isset($field['slug']) && $field['slug'] === 'internal_code') {
                    return true; // Already exists
                }
            }
            
            // Create new field
            $new_field = array(
                'slug' => 'internal_code',
                'label' => 'Internal Code',
                'type' => 'text',
                'required' => false,
                'is_public' => true,
                'options' => array(),
                'placeholder' => __('Enter internal code...', 'student-manager'),
                'help' => __('Student internal identification code', 'student-manager')
            );
            
            // Add to existing fields
            $custom_fields[] = $new_field;
            
            // Save back to options
            $result = update_option('_fluentcrm_global_contact_custom_fields', $custom_fields);
            
            if ($result) {
                error_log('Student Manager: Successfully created internal_code custom field via options');
                // Clear cache
                $this->clear_cache();
                return true;
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log('Student Manager: Error creating custom field via options: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Manual sync function for testing or bulk operations
     */
    public function manual_sync_student($student_id) {
        $student = Student_Manager_Database::get_student($student_id);
        if ($student && !empty($student->internal_code)) {
            return $this->sync_internal_code_to_fluentcrm($student_id, $student->internal_code);
        }
        return false;
    }
}

// Initialize the sync class
Student_Manager_FluentCRM_Internal_Code_Sync::get_instance();
