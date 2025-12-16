<?php
/**
 * Uninstall script for Student Manager plugin
 * 
 * This file is executed when the plugin is deleted from WordPress admin.
 * It removes all plugin data including database tables, options, and capabilities.
 * 
 * @package StudentManager
 * @version 1.0.0
 */

// If uninstall not called from WordPress, then exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Security check - only proceed if this is a legitimate uninstall
if (!current_user_can('activate_plugins')) {
    return;
}

// Get WordPress database object
global $wpdb;

/**
 * Remove all database tables created by the plugin
 */
function student_manager_drop_tables() {
    global $wpdb;
    
    // Drop tables in reverse dependency order
    // (dependent tables first, then parent tables)
    
    // Global Seminars - Junction tables first
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}insp_global_seminar_year_levels");
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}insp_global_seminar_students");
    
    // Student-related tables
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}insp_student_tuition_fees");
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}insp_student_documents");
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}insp_student_audit");
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}insp_student_seminars");
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}insp_student_exams");
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}insp_student_hours");
    
    // Schedule tables
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}insp_student_schedule_rows");
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}insp_student_schedules");
    
    // Global Seminars - Main table
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}insp_global_seminars");
    
    // Base reference tables
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}insp_student_year_levels");
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}insp_student_exam_types");
    
    // Main students table last
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}insp_students");
}

/**
 * Remove all plugin options from wp_options table
 */
function student_manager_remove_options() {
    $options = [
        'student_manager_db_version',
        'student_manager_settings',
        'student_manager_capabilities_added',
        'student_manager_activation_time'
    ];
    
    foreach ($options as $option) {
        delete_option($option);
        delete_site_option($option); // For multisite
    }
}

/**
 * Remove custom capabilities from all roles
 */
function student_manager_remove_capabilities() {
    $capabilities = [
        'manage_students',
        'edit_students', 
        'delete_students',
        'import_students',
        'view_student_reports'
    ];
    
    // Get all roles
    $roles = wp_roles();
    
    foreach ($roles->roles as $role_name => $role_info) {
        $role = get_role($role_name);
        if ($role) {
            foreach ($capabilities as $cap) {
                $role->remove_cap($cap);
            }
        }
    }
    
    // Remove custom Student Coordinator role
    remove_role('student_coordinator');
}

/**
 * Clear scheduled cron jobs
 */
function student_manager_clear_scheduled_hooks() {
    // Clear FluentCRM sync cron
    wp_clear_scheduled_hook('student_manager_fluentcrm_sync');
    
    // Clear audit log cleanup cron  
    wp_clear_scheduled_hook('student_manager_cleanup_audit_logs');
}

/**
 * Remove user meta data related to the plugin
 */
function student_manager_remove_user_meta() {
    global $wpdb;
    
    // Remove any user meta keys that start with 'student_manager_'
    $wpdb->query($wpdb->prepare(
        "DELETE FROM {$wpdb->usermeta} 
         WHERE meta_key LIKE %s",
        'student_manager_%'
    ));
}

/**
 * Clean up transients and cache
 */
function student_manager_clear_cache() {
    global $wpdb;
    
    // Remove any transients that start with 'student_manager_'
    $wpdb->query($wpdb->prepare(
        "DELETE FROM {$wpdb->options} 
         WHERE option_name LIKE %s 
         OR option_name LIKE %s",
        '_transient_student_manager_%',
        '_transient_timeout_student_manager_%'
    ));
    
    // Clear any object cache
    wp_cache_flush();
}

/**
 * Remove FluentCRM integration data
 */
function student_manager_remove_fluentcrm_data() {
    global $wpdb;
    
    // Only proceed if FluentCRM is active
    if (!defined('FLUENTCRM')) {
        return;
    }
    
    // Remove student-related tags
    $tag_names = ['student-active', 'student-archived', 'student-suspended'];
    
    foreach ($tag_names as $tag_name) {
        $tag = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}fc_tags WHERE title = %s",
            $tag_name
        ));
        
        if ($tag) {
            // Remove tag relationships
            $wpdb->delete(
                $wpdb->prefix . 'fc_subscriber_pivot',
                ['object_id' => $tag->id, 'object_type' => 'FluentCrm\App\Models\Tag']
            );
            
            // Remove the tag
            $wpdb->delete($wpdb->prefix . 'fc_tags', ['id' => $tag->id]);
        }
    }
    
    // Remove student-related meta from FluentCRM contacts
    $wpdb->query($wpdb->prepare(
        "DELETE FROM {$wpdb->prefix}fc_subscriber_meta 
         WHERE meta_key LIKE %s",
        'student_%'
    ));
}

/**
 * Log uninstall action for debugging (optional)
 */
function student_manager_log_uninstall() {
    $log_entry = [
        'timestamp' => current_time('mysql'),
        'action' => 'plugin_uninstalled',
        'user_id' => get_current_user_id(),
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ];
    
    // Write to WordPress debug log if enabled
    if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
        error_log('Student Manager Plugin Uninstalled: ' . wp_json_encode($log_entry));
    }
}

// Execute uninstall procedures
try {
    // Log the uninstall action first
    student_manager_log_uninstall();
    
    // Get plugin settings to check data retention preference
    $settings = get_option('student_manager_settings', array('delete_data_on_uninstall' => 0));
    $should_delete_data = !empty($settings['delete_data_on_uninstall']);
    
    if ($should_delete_data) {
        // User chose to delete all data - perform complete cleanup
        
        // Remove database tables
        student_manager_drop_tables();
        
        // Remove user meta
        student_manager_remove_user_meta();
        
        // Remove FluentCRM integration data
        student_manager_remove_fluentcrm_data();
        
        // Remove plugin options (including the settings)
        student_manager_remove_options();
        
        // Log that data was deleted
        if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
            error_log('Student Manager: All data deleted during uninstall as per user preference');
        }
    } else {
        // User chose to keep data - only remove plugin functionality
        
        // Only remove non-data options, keep the main settings and data
        $minimal_options = [
            'student_manager_capabilities_added',
            'student_manager_activation_time'
        ];
        
        foreach ($minimal_options as $option) {
            delete_option($option);
            delete_site_option($option); // For multisite
        }
        
        // Log that data was preserved
        if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
            error_log('Student Manager: Data preserved during uninstall as per user preference');
        }
    }
    
    // Always remove capabilities and custom role (these can be re-added on reinstall)
    student_manager_remove_capabilities();
    
    // Always clear scheduled hooks (these will be recreated on reinstall)
    student_manager_clear_scheduled_hooks();
    
    // Always clear cache and transients
    student_manager_clear_cache();
    
} catch (Exception $e) {
    // Log any errors during uninstall
    if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
        error_log('Student Manager Uninstall Error: ' . $e->getMessage());
    }
}

// Final cleanup - ensure no traces remain
wp_cache_flush();
