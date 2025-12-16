<?php
if (!defined('ABSPATH')) {
    exit;
}

// Get current settings
$settings = array_merge(array(
    'delete_data_on_uninstall' => 0,
    'auto_create_students' => 0,
    'auto_create_roles' => array(),
    'fluentcrm_integration_enabled' => 0,
    'fluentcrm_profile_section_enabled' => 0,
    'fluentcrm_notes_enabled' => 0,
    'fluentcrm_activity_timeline_enabled' => 0,
    'fluentcrm_automation_triggers_enabled' => 0
), get_option('student_manager_settings', array()));

// Get current tab
$current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'general';
?>

<div class="wrap bg-gray-50 min-h-screen">
    <div class="bg-white shadow-sm border-b border-gray-200 px-6 py-4">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold text-gray-900"><?php _e('Student Manager Settings', 'student-manager'); ?></h1>
        </div>
    </div>
    
    <div class="max-w-4xl mx-auto py-6 px-6">
        <!-- Tab Navigation -->
        <div class="bg-white shadow-sm rounded-lg border border-gray-200 mb-6">
            <div class="border-b border-gray-200">
                <nav class="-mb-px flex space-x-8 px-6" aria-label="Tabs">
                    <a href="?page=student-manager-settings&tab=general" 
                       class="<?php echo $current_tab === 'general' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                        <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <?php _e('General', 'student-manager'); ?>
                    </a>
                    <a href="?page=student-manager-settings&tab=fluentcrm" 
                       class="<?php echo $current_tab === 'fluentcrm' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                        <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                        </svg>
                        <?php _e('FluentCRM Integration', 'student-manager'); ?>
                        <?php if (!defined('FLUENTCRM')): ?>
                            <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-800">
                                <?php _e('Plugin Required', 'student-manager'); ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    <a href="?page=student-manager-settings&tab=shortcodes" 
                       class="<?php echo $current_tab === 'shortcodes' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                        <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>
                        </svg>
                        <?php _e('Shortcodes', 'student-manager'); ?>
                    </a>
                    <a href="?page=student-manager-settings&tab=display" 
                       class="<?php echo $current_tab === 'display' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                        <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <?php _e('Display Options', 'student-manager'); ?>
                    </a>
                    <a href="?page=student-manager-settings&tab=advanced" 
                       class="<?php echo $current_tab === 'advanced' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                        <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 100 4m0-4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 100 4m0-4v2m0-6V4"/>
                        </svg>
                        <?php _e('Advanced', 'student-manager'); ?>
                    </a>
                </nav>
            </div>
        </div>

        <?php if ($current_tab === 'general'): ?>
        <!-- General Settings Tab -->
        <div class="bg-white shadow-sm rounded-lg border border-gray-200">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg leading-6 font-medium text-gray-900"><?php _e('General Settings', 'student-manager'); ?></h3>
                <p class="mt-1 text-sm text-gray-500"><?php _e('Configure plugin behavior and data management options.', 'student-manager'); ?></p>
            </div>
            
            <form id="settings-form" class="px-6 py-6">
                <?php wp_nonce_field('student_manager_nonce', 'nonce'); ?>
                
                <div class="space-y-6">
                    <!-- Data Management Section -->
                    <div>
                        <h4 class="text-base font-medium text-gray-900 mb-4"><?php _e('Data Management', 'student-manager'); ?></h4>
                        
                        <div class="bg-yellow-50 border border-yellow-200 rounded-md p-4 mb-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-yellow-800"><?php _e('Important', 'student-manager'); ?></h3>
                                    <div class="mt-2 text-sm text-yellow-700">
                                        <p><?php _e('These settings control what happens to your data when the plugin is uninstalled. Please review carefully.', 'student-manager'); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="relative flex items-start">
                            <div class="flex items-center h-5">
                                <input 
                                    id="delete_data_on_uninstall" 
                                    name="delete_data_on_uninstall" 
                                    type="checkbox" 
                                    value="1"
                                    <?php checked($settings['delete_data_on_uninstall'], 1); ?>
                                    class="focus:ring-red-500 h-4 w-4 text-red-600 border-gray-300 rounded"
                                >
                            </div>
                            <div class="ml-3 text-sm">
                                <label for="delete_data_on_uninstall" class="font-medium text-gray-700">
                                    <?php _e('Delete all data when plugin is uninstalled', 'student-manager'); ?>
                                </label>
                                <p class="text-gray-500">
                                    <?php _e('When checked, all student data, database tables, and settings will be permanently deleted when the plugin is uninstalled. When unchecked, your data will be preserved for future use.', 'student-manager'); ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="mt-4 bg-red-50 border border-red-200 rounded-md p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-red-800"><?php _e('Warning', 'student-manager'); ?></h3>
                                    <div class="mt-2 text-sm text-red-700">
                                        <p><?php _e('If you check this option and uninstall the plugin, ALL student data will be permanently deleted and cannot be recovered. This includes:', 'student-manager'); ?></p>
                                        <ul class="mt-2 list-disc list-inside">
                                            <li><?php _e('All student records', 'student-manager'); ?></li>
                                            <li><?php _e('Hours, exams, and seminar data', 'student-manager'); ?></li>
                                            <li><?php _e('Audit logs and history', 'student-manager'); ?></li>
                                            <li><?php _e('Plugin settings and configurations', 'student-manager'); ?></li>
                                            <li><?php _e('FluentCRM integration data', 'student-manager'); ?></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Auto Student Creation Section -->
                    <div>
                        <h4 class="text-base font-medium text-gray-900 mb-4"><?php _e('Automatic Student Creation', 'student-manager'); ?></h4>
                        <p class="text-sm text-gray-500 mb-4"><?php _e('Automatically create student records when new WordPress users are registered with specific roles.', 'student-manager'); ?></p>
                        
                        <div class="space-y-4">
                            <div class="relative flex items-start">
                                <div class="flex items-center h-5">
                                    <input 
                                        id="auto_create_students" 
                                        name="auto_create_students" 
                                        type="checkbox" 
                                        value="1"
                                        <?php checked($settings['auto_create_students'], 1); ?>
                                        class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300 rounded"
                                    >
                                </div>
                                <div class="ml-3 text-sm">
                                    <label for="auto_create_students" class="font-medium text-gray-700">
                                        <?php _e('Enable automatic student creation', 'student-manager'); ?>
                                    </label>
                                    <p class="text-gray-500">
                                        <?php _e('When enabled, student records will be automatically created for new WordPress users with the selected roles.', 'student-manager'); ?>
                                    </p>
                                </div>
                            </div>
                            
                            <div id="role-selection" class="ml-7 <?php echo $settings['auto_create_students'] ? '' : 'hidden'; ?>">
                                <label class="block text-sm font-medium text-gray-700 mb-2"><?php _e('Select roles for automatic student creation:', 'student-manager'); ?></label>
                                <div class="space-y-2 max-h-40 overflow-y-auto border border-gray-200 rounded-md p-3 bg-gray-50">
                                    <?php
                                    global $wp_roles;
                                    $selected_roles = is_array($settings['auto_create_roles']) ? $settings['auto_create_roles'] : array();
                                    foreach ($wp_roles->roles as $role_key => $role_info): ?>
                                    <div class="flex items-center">
                                        <input 
                                            type="checkbox" 
                                            id="role_<?php echo esc_attr($role_key); ?>" 
                                            name="auto_create_roles[]" 
                                            value="<?php echo esc_attr($role_key); ?>"
                                            <?php checked(in_array($role_key, $selected_roles)); ?>
                                            class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                        >
                                        <label for="role_<?php echo esc_attr($role_key); ?>" class="ml-2 text-sm text-gray-700">
                                            <?php echo esc_html($role_info['name']); ?>
                                            <span class="text-gray-500">(<?php echo esc_html($role_key); ?>)</span>
                                        </label>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <p class="mt-2 text-xs text-gray-500">
                                    <?php _e('Select which user roles should automatically get student records created. Common choices are "Student" or "Subscriber".', 'student-manager'); ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="mt-4 bg-blue-50 border border-blue-200 rounded-md p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-blue-800"><?php _e('How it works', 'student-manager'); ?></h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <p><?php _e('When a new WordPress user is registered with one of the selected roles, a student record will be automatically created with:', 'student-manager'); ?></p>
                                        <ul class="mt-2 list-disc list-inside">
                                            <li><?php _e('User ID linked to the WordPress user', 'student-manager'); ?></li>
                                            <li><?php _e('Status set to "Active"', 'student-manager'); ?></li>
                                            <li><?php _e('Empty internal code (can be filled later)', 'student-manager'); ?></li>
                                            <li><?php _e('Audit log entry for tracking', 'student-manager'); ?></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Form Actions -->
                <div class="flex items-center justify-end space-x-3 pt-6 mt-6 border-t border-gray-200">
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <?php _e('Save Settings', 'student-manager'); ?>
                    </button>
                </div>
            </form>
        </div>
        
        <?php elseif ($current_tab === 'fluentcrm'): ?>
        <!-- FluentCRM Integration Tab -->
        <div class="bg-white shadow-sm rounded-lg border border-gray-200">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg leading-6 font-medium text-gray-900"><?php _e('FluentCRM Integration', 'student-manager'); ?></h3>
                <p class="mt-1 text-sm text-gray-500"><?php _e('Configure FluentCRM integration features and automation settings.', 'student-manager'); ?></p>
            </div>
            
            <?php if (!defined('FLUENTCRM')): ?>
            <!-- FluentCRM Not Installed Warning -->
            <div class="px-6 py-6">
                <div class="bg-yellow-50 border border-yellow-200 rounded-md p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-yellow-800"><?php _e('FluentCRM Plugin Required', 'student-manager'); ?></h3>
                            <div class="mt-2 text-sm text-yellow-700">
                                <p><?php _e('FluentCRM plugin is not installed or activated. Please install and activate FluentCRM to use these integration features.', 'student-manager'); ?></p>
                                <div class="mt-4">
                                    <a href="<?php echo admin_url('plugin-install.php?s=fluentcrm&tab=search&type=term'); ?>" class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-yellow-800 bg-yellow-100 hover:bg-yellow-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-500">
                                        <?php _e('Install FluentCRM', 'student-manager'); ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <!-- FluentCRM Integration Settings -->
            <form id="fluentcrm-settings-form" class="px-6 py-6">
                <?php wp_nonce_field('student_manager_nonce', 'nonce'); ?>
                
                <div class="space-y-6">
                    <!-- Master Toggle -->
                    <div>
                        <div class="relative flex items-start">
                            <div class="flex items-center h-5">
                                <input 
                                    id="fluentcrm_integration_enabled" 
                                    name="fluentcrm_integration_enabled" 
                                    type="checkbox" 
                                    value="1"
                                    <?php checked($settings['fluentcrm_integration_enabled'], 1); ?>
                                    class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300 rounded"
                                >
                            </div>
                            <div class="ml-3 text-sm">
                                <label for="fluentcrm_integration_enabled" class="font-medium text-gray-700">
                                    <?php _e('Enable FluentCRM Integration', 'student-manager'); ?>
                                </label>
                                <p class="text-gray-500">
                                    <?php _e('Master switch to enable or disable all FluentCRM integration features.', 'student-manager'); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div id="fluentcrm-features" class="<?php echo $settings['fluentcrm_integration_enabled'] ? '' : 'hidden'; ?>">
                        <!-- Profile Section -->
                        <div class="bg-gray-50 rounded-lg p-4">
                            <h4 class="text-base font-medium text-gray-900 mb-4"><?php _e('Profile Section', 'student-manager'); ?></h4>
                            
                            <div class="relative flex items-start">
                                <div class="flex items-center h-5">
                                    <input 
                                        id="fluentcrm_profile_section_enabled" 
                                        name="fluentcrm_profile_section_enabled" 
                                        type="checkbox" 
                                        value="1"
                                        <?php checked($settings['fluentcrm_profile_section_enabled'], 1); ?>
                                        class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300 rounded"
                                    >
                                </div>
                                <div class="ml-3 text-sm">
                                    <label for="fluentcrm_profile_section_enabled" class="font-medium text-gray-700">
                                        <?php _e('Show Student Activities in Contact Profile', 'student-manager'); ?>
                                    </label>
                                    <p class="text-gray-500">
                                        <?php _e('Displays student statistics and recent activities in FluentCRM contact profiles.', 'student-manager'); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Notes Integration -->
                        <div class="bg-gray-50 rounded-lg p-4">
                            <h4 class="text-base font-medium text-gray-900 mb-4"><?php _e('Automatic Notes', 'student-manager'); ?></h4>
                            
                            <div class="relative flex items-start">
                                <div class="flex items-center h-5">
                                    <input 
                                        id="fluentcrm_notes_enabled" 
                                        name="fluentcrm_notes_enabled" 
                                        type="checkbox" 
                                        value="1"
                                        <?php checked($settings['fluentcrm_notes_enabled'], 1); ?>
                                        class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300 rounded"
                                    >
                                </div>
                                <div class="ml-3 text-sm">
                                    <label for="fluentcrm_notes_enabled" class="font-medium text-gray-700">
                                        <?php _e('Create Notes for Student Activities', 'student-manager'); ?>
                                    </label>
                                    <p class="text-gray-500">
                                        <?php _e('Automatically creates notes in FluentCRM when hours, exams, or seminars are added.', 'student-manager'); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Activity Timeline -->
                        <div class="bg-gray-50 rounded-lg p-4">
                            <h4 class="text-base font-medium text-gray-900 mb-4"><?php _e('Activity Timeline', 'student-manager'); ?></h4>
                            
                            <div class="relative flex items-start">
                                <div class="flex items-center h-5">
                                    <input 
                                        id="fluentcrm_activity_timeline_enabled" 
                                        name="fluentcrm_activity_timeline_enabled" 
                                        type="checkbox" 
                                        value="1"
                                        <?php checked($settings['fluentcrm_activity_timeline_enabled'], 1); ?>
                                        class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300 rounded"
                                    >
                                </div>
                                <div class="ml-3 text-sm">
                                    <label for="fluentcrm_activity_timeline_enabled" class="font-medium text-gray-700">
                                        <?php _e('Track Student Lifecycle in Timeline', 'student-manager'); ?>
                                    </label>
                                    <p class="text-gray-500">
                                        <?php _e('Creates timeline entries for student creation, updates, and status changes.', 'student-manager'); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Automation Triggers -->
                        <div class="bg-gray-50 rounded-lg p-4">
                            <h4 class="text-base font-medium text-gray-900 mb-4"><?php _e('Automation Triggers', 'student-manager'); ?></h4>
                            
                            <div class="relative flex items-start">
                                <div class="flex items-center h-5">
                                    <input 
                                        id="fluentcrm_automation_triggers_enabled" 
                                        name="fluentcrm_automation_triggers_enabled" 
                                        type="checkbox" 
                                        value="1"
                                        <?php checked($settings['fluentcrm_automation_triggers_enabled'], 1); ?>
                                        class="focus:ring-blue-500 h-4 w-4 text-blue-600 border-gray-300 rounded"
                                    >
                                </div>
                                <div class="ml-3 text-sm">
                                    <label for="fluentcrm_automation_triggers_enabled" class="font-medium text-gray-700">
                                        <?php _e('Enable Custom Automation Triggers', 'student-manager'); ?>
                                    </label>
                                    <p class="text-gray-500">
                                        <?php _e('Provides custom triggers for FluentCRM automations (status changes, excellent results, etc.).', 'student-manager'); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Integration Status -->
                        <div class="bg-blue-50 border border-blue-200 rounded-md p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-blue-800"><?php _e('Integration Features', 'student-manager'); ?></h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><?php _e('📊 Student statistics and activity overview in contact profiles', 'student-manager'); ?></li>
                                            <li><?php _e('📝 Automatic notes for hours, exams, and seminars with emoji formatting', 'student-manager'); ?></li>
                                            <li><?php _e('📈 Activity timeline tracking for student lifecycle events', 'student-manager'); ?></li>
                                            <li><?php _e('🏷️ Automatic tag management based on student status', 'student-manager'); ?></li>
                                            <li><?php _e('⚡ Custom automation triggers for excellent results and status changes', 'student-manager'); ?></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Form Actions -->
                <div class="flex items-center justify-end space-x-3 pt-6 mt-6 border-t border-gray-200">
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <?php _e('Save FluentCRM Settings', 'student-manager'); ?>
                    </button>
                </div>
            </form>
            <?php endif; ?>
        </div>
        
        <?php elseif ($current_tab === 'shortcodes'): ?>
        <!-- Shortcodes Tab -->
        <div class="bg-white shadow-sm rounded-lg border border-gray-200">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg leading-6 font-medium text-gray-900"><?php _e('Available Shortcodes', 'student-manager'); ?></h3>
                <p class="mt-1 text-sm text-gray-500"><?php _e('Copy and paste these shortcodes into your pages or posts to display student data.', 'student-manager'); ?></p>
            </div>
            
            <div class="px-6 py-6">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    
                    <!-- Student Data Shortcode -->
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <div class="flex items-center mb-3">
                            <div class="bg-blue-100 p-2 rounded-lg mr-3">
                                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                            </div>
                            <h4 class="text-lg font-semibold text-blue-800"><?php _e('Student Data', 'student-manager'); ?></h4>
                        </div>
                        <p class="text-blue-700 mb-3 text-sm"><?php _e('Displays comprehensive student information including personal details and academic status.', 'student-manager'); ?></p>
                        
                        <div class="space-y-2">
                            <div class="bg-white p-2 rounded border">
                                <code class="text-xs text-blue-800 font-mono select-all">[student_data]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php _e('Shows current logged-in user\'s data', 'student-manager'); ?></p>
                            </div>
                            <div class="bg-white p-2 rounded border">
                                <code class="text-xs text-blue-800 font-mono select-all">[student_data internal_code="ABC123"]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php _e('Shows specific student by internal code', 'student-manager'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Student Hours Shortcode -->
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                        <div class="flex items-center mb-3">
                            <div class="bg-green-100 p-2 rounded-lg mr-3">
                                <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <h4 class="text-lg font-semibold text-green-800"><?php _e('Practice Hours', 'student-manager'); ?></h4>
                        </div>
                        <p class="text-green-700 mb-3 text-sm"><?php _e('Displays student practice hours with statistics and absence tracking.', 'student-manager'); ?></p>
                        
                        <div class="space-y-2">
                            <div class="bg-white p-2 rounded border">
                                <code class="text-xs text-green-800 font-mono select-all">[student_hours]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php _e('Shows current user\'s practice hours', 'student-manager'); ?></p>
                            </div>
                            <div class="bg-white p-2 rounded border">
                                <code class="text-xs text-green-800 font-mono select-all">[student_hours internal_code="ABC123"]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php _e('Shows specific student\'s hours', 'student-manager'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Student Exams Shortcode -->
                    <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
                        <div class="flex items-center mb-3">
                            <div class="bg-purple-100 p-2 rounded-lg mr-3">
                                <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                            <h4 class="text-lg font-semibold text-purple-800"><?php _e('Exam Results', 'student-manager'); ?></h4>
                        </div>
                        <p class="text-purple-700 mb-3 text-sm"><?php _e('Shows exam results with scores, percentages, and pass/fail status.', 'student-manager'); ?></p>
                        
                        <div class="space-y-2">
                            <div class="bg-white p-2 rounded border">
                                <code class="text-xs text-purple-800 font-mono select-all">[student_exams]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php _e('Shows current user\'s exam results', 'student-manager'); ?></p>
                            </div>
                            <div class="bg-white p-2 rounded border">
                                <code class="text-xs text-purple-800 font-mono select-all">[student_exams internal_code="ABC123"]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php _e('Shows specific student\'s exams', 'student-manager'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Student Seminars Shortcode -->
                    <div class="bg-indigo-50 border border-indigo-200 rounded-lg p-4">
                        <div class="flex items-center mb-3">
                            <div class="bg-indigo-100 p-2 rounded-lg mr-3">
                                <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                                </svg>
                            </div>
                            <h4 class="text-lg font-semibold text-indigo-800"><?php _e('Seminars', 'student-manager'); ?></h4>
                        </div>
                        <p class="text-indigo-700 mb-3 text-sm"><?php _e('Displays seminar attendance, certificates, and participation status.', 'student-manager'); ?></p>
                        
                        <div class="space-y-2">
                            <div class="bg-white p-2 rounded border">
                                <code class="text-xs text-indigo-800 font-mono select-all">[student_seminars]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php _e('Shows current user\'s seminars', 'student-manager'); ?></p>
                            </div>
                            <div class="bg-white p-2 rounded border">
                                <code class="text-xs text-indigo-800 font-mono select-all">[student_seminars internal_code="ABC123"]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php _e('Shows specific student\'s seminars', 'student-manager'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Student Tuition Fees Shortcode -->
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <div class="flex items-center mb-3">
                            <div class="bg-yellow-100 p-2 rounded-lg mr-3">
                                <svg class="w-5 h-5 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                </svg>
                            </div>
                            <h4 class="text-lg font-semibold text-yellow-800"><?php _e('Tuition Fees', 'student-manager'); ?></h4>
                        </div>
                        <p class="text-yellow-700 mb-3 text-sm"><?php _e('Shows tuition fee records, payment status, and financial summaries.', 'student-manager'); ?></p>
                        
                        <div class="space-y-2">
                            <div class="bg-white p-2 rounded border">
                                <code class="text-xs text-yellow-800 font-mono select-all">[student_tuition_fees]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php _e('Shows current user\'s tuition fees', 'student-manager'); ?></p>
                            </div>
                            <div class="bg-white p-2 rounded border">
                                <code class="text-xs text-yellow-800 font-mono select-all">[student_tuition_fees internal_code="ABC123"]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php _e('Shows specific student\'s fees', 'student-manager'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Student Documents Shortcode -->
                    <div class="bg-teal-50 border border-teal-200 rounded-lg p-4">
                        <div class="flex items-center mb-3">
                            <div class="bg-teal-100 p-2 rounded-lg mr-3">
                                <svg class="w-5 h-5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                            <h4 class="text-lg font-semibold text-teal-800"><?php _e('Documents', 'student-manager'); ?></h4>
                        </div>
                        <p class="text-teal-700 mb-3 text-sm"><?php _e('Displays documents available for the student\'s year level with download functionality.', 'student-manager'); ?></p>
                        
                        <div class="space-y-2">
                            <div class="bg-white p-2 rounded border">
                                <code class="text-xs text-teal-800 font-mono select-all">[student_documents]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php _e('Shows documents for current user\'s year level', 'student-manager'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Student Registration Shortcode -->
                    <div class="bg-orange-50 border border-orange-200 rounded-lg p-4">
                        <div class="flex items-center mb-3">
                            <div class="bg-orange-100 p-2 rounded-lg mr-3">
                                <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                                </svg>
                            </div>
                            <h4 class="text-lg font-semibold text-orange-800"><?php _e('Student Registration', 'student-manager'); ?></h4>
                        </div>
                        <p class="text-orange-700 mb-3 text-sm"><?php _e('Provides a registration form for new students to create their accounts and profiles.', 'student-manager'); ?></p>
                        
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3 mb-3">
                            <div class="flex items-start">
                                <div class="flex-shrink-0">
                                    <svg class="w-4 h-4 text-yellow-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                                    </svg>
                                </div>
                                <div class="ml-2">
                                    <p class="text-xs text-yellow-800 font-medium"><?php _e('Important:', 'student-manager'); ?></p>
                                    <p class="text-xs text-yellow-700"><?php _e('This shortcode only works when "Enable automatic student creation" is enabled in the settings above.', 'student-manager'); ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="space-y-2">
                            <div class="bg-white p-2 rounded border">
                                <code class="text-xs text-orange-800 font-mono select-all">[student_register]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php _e('Shows student registration form', 'student-manager'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                </div>
                
                <!-- Usage Guidelines -->
                <div class="mt-8 bg-gray-50 border border-gray-200 rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">📋 <?php _e('Usage Guidelines', 'student-manager'); ?></h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h4 class="font-medium text-gray-700 mb-2">🔐 <?php _e('Authentication', 'student-manager'); ?></h4>
                            <ul class="text-sm text-gray-600 space-y-1">
                                <li>• <?php _e('Shortcodes without parameters require user login', 'student-manager'); ?></li>
                                <li>• <?php _e('Shows personalized data for logged-in users', 'student-manager'); ?></li>
                                <li>• <?php _e('Displays appropriate messages for non-logged users', 'student-manager'); ?></li>
                            </ul>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-700 mb-2">🎯 <?php _e('Parameters', 'student-manager'); ?></h4>
                            <ul class="text-sm text-gray-600 space-y-1">
                                <li>• <code>internal_code</code>: <?php _e('Student\'s unique code', 'student-manager'); ?></li>
                                <li>• <code>id</code>: <?php _e('Student\'s database ID', 'student-manager'); ?></li>
                                <li>• <?php _e('Parameters override automatic user detection', 'student-manager'); ?></li>
                            </ul>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-700 mb-2">🎨 <?php _e('Styling', 'student-manager'); ?></h4>
                            <ul class="text-sm text-gray-600 space-y-1">
                                <li>• <?php _e('Uses Tailwind CSS for responsive design', 'student-manager'); ?></li>
                                <li>• <?php _e('Automatically loads CSS when shortcodes are used', 'student-manager'); ?></li>
                                <li>• <?php _e('Modern, mobile-friendly interface', 'student-manager'); ?></li>
                            </ul>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-700 mb-2">📊 <?php _e('Features', 'student-manager'); ?></h4>
                            <ul class="text-sm text-gray-600 space-y-1">
                                <li>• <?php _e('Real-time data from database', 'student-manager'); ?></li>
                                <li>• <?php _e('Statistics and summaries included', 'student-manager'); ?></li>
                                <li>• <?php _e('Year level integration for context', 'student-manager'); ?></li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Copy Section -->
                <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <h4 class="font-medium text-blue-800 mb-3">⚡ <?php _e('Quick Copy - Most Common Usage', 'student-manager'); ?></h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="bg-white p-3 rounded border flex items-center justify-between">
                            <code class="text-sm text-blue-700 font-mono select-all">[student_data]</code>
                            <button type="button" class="copy-shortcode-btn ml-2 p-1 text-blue-600 hover:text-blue-800 hover:bg-blue-100 rounded transition-colors" data-shortcode="[student_data]" title="<?php _e('Copy to clipboard', 'student-manager'); ?>">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                                </svg>
                            </button>
                        </div>
                        <div class="bg-white p-3 rounded border flex items-center justify-between">
                            <code class="text-sm text-blue-700 font-mono select-all">[student_hours]</code>
                            <button type="button" class="copy-shortcode-btn ml-2 p-1 text-blue-600 hover:text-blue-800 hover:bg-blue-100 rounded transition-colors" data-shortcode="[student_hours]" title="<?php _e('Copy to clipboard', 'student-manager'); ?>">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                                </svg>
                            </button>
                        </div>
                        <div class="bg-white p-3 rounded border flex items-center justify-between">
                            <code class="text-sm text-blue-700 font-mono select-all">[student_documents]</code>
                            <button type="button" class="copy-shortcode-btn ml-2 p-1 text-blue-600 hover:text-blue-800 hover:bg-blue-100 rounded transition-colors" data-shortcode="[student_documents]" title="<?php _e('Copy to clipboard', 'student-manager'); ?>">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php elseif ($current_tab === 'advanced'): ?>
        <!-- Advanced Settings Tab -->
        <div class="bg-white shadow-sm rounded-lg border border-gray-200">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg leading-6 font-medium text-gray-900"><?php _e('Advanced Settings', 'student-manager'); ?></h3>
                <p class="mt-1 text-sm text-gray-500"><?php _e('Advanced configuration options and exam type management.', 'student-manager'); ?></p>
            </div>
            
            <div class="px-6 py-6">
                <!-- Exam Types Management Section -->
                <div>
                    <h4 class="text-base font-medium text-gray-900 mb-4"><?php _e('Exam Types Management', 'student-manager'); ?></h4>
                    <p class="text-sm text-gray-500 mb-4"><?php _e('Manage the available exam types that can be selected when adding or editing exams.', 'student-manager'); ?></p>
                    
                    <div class="bg-white border border-gray-200 rounded-md">
                        <div class="px-4 py-3 border-b border-gray-200 flex justify-between items-center">
                            <h5 class="text-sm font-medium text-gray-900"><?php _e('Current Exam Types', 'student-manager'); ?></h5>
                            <button type="button" id="add-exam-type-btn" class="inline-flex items-center px-3 py-1 border border-transparent text-xs font-medium rounded text-white bg-green-600 hover:bg-green-700">
                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                </svg>
                                <?php _e('Add Type', 'student-manager'); ?>
                            </button>
                        </div>
                        
                        <div id="exam-types-list" class="divide-y divide-gray-200">
                            <?php
                            $exam_types = Student_Manager_Database::get_exam_types();
                            foreach ($exam_types as $type): ?>
                            <div class="px-4 py-3 flex justify-between items-center exam-type-row" data-id="<?php echo esc_attr($type->id); ?>">
                                <div class="flex-1">
                                    <span class="exam-type-name text-sm font-medium text-gray-900"><?php echo esc_html($type->name); ?></span>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <button type="button" class="edit-exam-type-btn text-xs text-blue-600 hover:text-blue-900" data-id="<?php echo esc_attr($type->id); ?>" data-name="<?php echo esc_attr($type->name); ?>">
                                        <?php _e('Edit', 'student-manager'); ?>
                                    </button>
                                    <button type="button" class="delete-exam-type-btn text-xs text-red-600 hover:text-red-900" data-id="<?php echo esc_attr($type->id); ?>">
                                        <?php _e('Delete', 'student-manager'); ?>
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php elseif ($current_tab === 'display'): ?>
        <!-- Display Options Tab -->
        <div class="bg-white shadow-sm rounded-lg border border-gray-200">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg leading-6 font-medium text-gray-900"><?php _e('Display Options', 'student-manager'); ?></h3>
                <p class="mt-1 text-sm text-gray-500"><?php _e('Configure which columns are visible in tables and shortcodes.', 'student-manager'); ?></p>
            </div>
            
            <form id="display-options-form" class="px-6 py-6">
                <?php wp_nonce_field('student_manager_nonce', 'nonce'); ?>
                
                <!-- Hours Table Columns Section -->
                <div class="mb-8">
                    <h4 class="text-base font-medium text-gray-900 mb-4"><?php _e('Hours Table Columns', 'student-manager'); ?></h4>
                    <p class="text-sm text-gray-500 mb-4"><?php _e('Select which columns should be visible in the hours table (admin view and shortcode).', 'student-manager'); ?></p>
                    
                    <div class="space-y-3">
                        <?php 
                        $visible_columns = Student_Manager_Display_Options::get_visible_hours_columns();
                        $all_columns = Student_Manager_Display_Options::get_default_hours_columns();
                        
                        foreach ($all_columns as $column => $default_visible):
                            $is_required = Student_Manager_Display_Options::is_hours_column_required($column);
                            $is_checked = isset($visible_columns[$column]) && $visible_columns[$column];
                            $label = Student_Manager_Display_Options::get_hours_column_label($column);
                        ?>
                        <div class="flex items-center">
                            <input 
                                type="checkbox" 
                                id="hours_column_<?php echo esc_attr($column); ?>" 
                                name="hours_columns[<?php echo esc_attr($column); ?>]" 
                                value="1" 
                                <?php checked($is_checked); ?>
                                <?php echo $is_required ? 'disabled' : ''; ?>
                                class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                            >
                            <label for="hours_column_<?php echo esc_attr($column); ?>" class="ml-2 block text-sm text-gray-700">
                                <?php echo esc_html($label); ?>
                                <?php if ($is_required): ?>
                                    <span class="text-xs text-gray-500 italic"><?php _e('(required)', 'student-manager'); ?></span>
                                <?php endif; ?>
                            </label>
                            <?php if ($is_required): ?>
                                <input type="hidden" name="hours_columns[<?php echo esc_attr($column); ?>]" value="1">
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Save Button -->
                <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                    <button 
                        type="button" 
                        id="reset-display-options-btn"
                        class="text-sm text-gray-600 hover:text-gray-900"
                    >
                        <?php _e('Reset to Defaults', 'student-manager'); ?>
                    </button>
                    <button 
                        type="submit" 
                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                    >
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <?php _e('Save Display Settings', 'student-manager'); ?>
                    </button>
                </div>
            </form>
        </div>
        
        <?php endif; ?>
        
        <!-- Additional Information -->
        <div class="mt-6 bg-blue-50 border border-blue-200 rounded-md p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                    </svg>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-blue-800"><?php _e('Data Backup Recommendation', 'student-manager'); ?></h3>
                    <div class="mt-2 text-sm text-blue-700">
                        <p><?php _e('Before uninstalling the plugin, we recommend creating a backup of your student data. You can export reports or use your hosting provider\'s database backup tools to preserve your information.', 'student-manager'); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Exam Type Modal -->
<div id="exam-type-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium text-gray-900 text-center" id="exam-type-modal-title"><?php _e('Add Exam Type', 'student-manager'); ?></h3>
            <form id="exam-type-form" class="mt-4">
                <?php wp_nonce_field('student_manager_nonce', 'nonce'); ?>
                <input type="hidden" id="exam-type-id" name="id" value="">
                
                <div class="mb-4">
                    <label for="exam-type-name" class="block text-sm font-medium text-gray-700 mb-2"><?php _e('Type Name', 'student-manager'); ?></label>
                    <input type="text" id="exam-type-name" name="name" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div class="flex items-center justify-end space-x-3 pt-4">
                    <button type="button" id="exam-type-cancel" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 border border-gray-300 rounded-md hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
                        <?php _e('Cancel', 'student-manager'); ?>
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        <?php _e('Save', 'student-manager'); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    $('#settings-form').on('submit', function(e) {
        e.preventDefault();
        
        var selectedRoles = [];
        $('input[name="auto_create_roles[]"]:checked').each(function() {
            selectedRoles.push($(this).val());
        });
        
        var formData = {
            action: 'save_settings',
            nonce: $('#nonce').val(),
            delete_data_on_uninstall: $('#delete_data_on_uninstall').is(':checked') ? 1 : 0,
            auto_create_students: $('#auto_create_students').is(':checked') ? 1 : 0,
            auto_create_roles: selectedRoles
        };
        
        $.ajax({
            url: studentManager.ajaxUrl,
            type: 'POST',
            data: formData,
            beforeSend: function() {
                $('button[type="submit"]').prop('disabled', true).html('<svg class="animate-spin -ml-1 mr-3 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg><?php _e('Saving...', 'student-manager'); ?>');
            },
            success: function(response) {
                if (response.success) {
                    // Show success message
                    $('<div class="notice notice-success is-dismissible"><p>' + response.data.message + '</p></div>')
                        .insertAfter('.wrap .bg-white:first')
                        .delay(3000)
                        .fadeOut();
                } else {
                    alert('<?php _e('Error saving settings. Please try again.', 'student-manager'); ?>');
                }
            },
            error: function() {
                alert('<?php _e('Error saving settings. Please try again.', 'student-manager'); ?>');
            },
            complete: function() {
                $('button[type="submit"]').prop('disabled', false).html('<svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><?php _e('Save Settings', 'student-manager'); ?>');
            }
        });
    });
    
    // FluentCRM Settings Form
    $('#fluentcrm-settings-form').on('submit', function(e) {
        e.preventDefault();
        
        var formData = {
            action: 'save_settings',
            nonce: $('#nonce').val(),
            fluentcrm_integration_enabled: $('#fluentcrm_integration_enabled').is(':checked') ? 1 : 0,
            fluentcrm_profile_section_enabled: $('#fluentcrm_profile_section_enabled').is(':checked') ? 1 : 0,
            fluentcrm_notes_enabled: $('#fluentcrm_notes_enabled').is(':checked') ? 1 : 0,
            fluentcrm_activity_timeline_enabled: $('#fluentcrm_activity_timeline_enabled').is(':checked') ? 1 : 0,
            fluentcrm_automation_triggers_enabled: $('#fluentcrm_automation_triggers_enabled').is(':checked') ? 1 : 0
        };
        
        $.ajax({
            url: studentManager.ajaxUrl,
            type: 'POST',
            data: formData,
            beforeSend: function() {
                $('#fluentcrm-settings-form button[type="submit"]').prop('disabled', true).html('<svg class="animate-spin -ml-1 mr-3 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg><?php _e('Saving...', 'student-manager'); ?>');
            },
            success: function(response) {
                if (response.success) {
                    // Show success message
                    $('<div class="notice notice-success is-dismissible"><p>' + response.data.message + '</p></div>')
                        .insertAfter('.wrap .bg-white:first')
                        .delay(3000)
                        .fadeOut();
                } else {
                    alert('<?php _e('Error saving FluentCRM settings. Please try again.', 'student-manager'); ?>');
                }
            },
            error: function() {
                alert('<?php _e('Error saving FluentCRM settings. Please try again.', 'student-manager'); ?>');
            },
            complete: function() {
                $('#fluentcrm-settings-form button[type="submit"]').prop('disabled', false).html('<svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><?php _e('Save FluentCRM Settings', 'student-manager'); ?>');
            }
        });
    });
    
    // Exam Types Management
    $('#add-exam-type-btn').on('click', function() {
        $('#exam-type-modal-title').text('<?php _e('Add Exam Type', 'student-manager'); ?>');
        $('#exam-type-form')[0].reset();
        $('#exam-type-id').val('');
        $('#exam-type-modal').removeClass('hidden');
    });
    
    $(document).on('click', '.edit-exam-type-btn', function() {
        var id = $(this).data('id');
        var name = $(this).data('name');
        
        $('#exam-type-modal-title').text('<?php _e('Edit Exam Type', 'student-manager'); ?>');
        $('#exam-type-id').val(id);
        $('#exam-type-name').val(name);
        $('#exam-type-modal').removeClass('hidden');
    });
    
    $('#exam-type-cancel').on('click', function() {
        $('#exam-type-modal').addClass('hidden');
    });
    
    $('#exam-type-form').on('submit', function(e) {
        e.preventDefault();
        
        // Try to get nonce from exam-type form first, then from settings form
        var nonce = $('#exam-type-form input[name="nonce"]').val() || $('#settings-form input[name="nonce"]').val();
        
        if (!nonce) {
            alert('<?php _e('Security token not found. Please refresh the page and try again.', 'student-manager'); ?>');
            return;
        }
        
        var formData = {
            action: 'save_exam_type',
            nonce: nonce,
            id: $('#exam-type-id').val(),
            name: $('#exam-type-name').val()
        };
        
        $.ajax({
            url: studentManager.ajaxUrl,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    $('#exam-type-modal').addClass('hidden');
                    location.reload();
                } else {
                    console.log('Save exam type error:', response);
                    alert(response.data.message || '<?php _e('Error saving exam type.', 'student-manager'); ?>');
                }
            },
            error: function(xhr, status, error) {
                console.log('AJAX error:', xhr.responseText);
                alert('<?php _e('Network error occurred. Please try again.', 'student-manager'); ?>');
            }
        });
    });
    
    $(document).on('click', '.delete-exam-type-btn', function() {
        var id = $(this).data('id');
        
        if (confirm('<?php _e('Are you sure you want to delete this exam type? This action cannot be undone.', 'student-manager'); ?>')) {
            // Try to get nonce from settings form first, then from exam-type form
            var nonce = $('#settings-form input[name="nonce"]').val() || $('#exam-type-form input[name="nonce"]').val();
            
            if (!nonce) {
                alert('<?php _e('Security token not found. Please refresh the page and try again.', 'student-manager'); ?>');
                return;
            }
            
            $.ajax({
                url: studentManager.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'delete_exam_type',
                    nonce: nonce,
                    id: id
                },
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert(response.data.message || '<?php _e('Error deleting exam type.', 'student-manager'); ?>');
                    }
                },
                error: function(xhr, status, error) {
                    alert('<?php _e('Network error occurred. Please try again.', 'student-manager'); ?>');
                }
            });
        }
    });
    
    // Toggle role selection visibility
    $('#auto_create_students').on('change', function() {
        if ($(this).is(':checked')) {
            $('#role-selection').removeClass('hidden');
        } else {
            $('#role-selection').addClass('hidden');
        }
    });
    
    // Toggle FluentCRM features visibility
    $('#fluentcrm_integration_enabled').on('change', function() {
        if ($(this).is(':checked')) {
            $('#fluentcrm-features').removeClass('hidden');
        } else {
            $('#fluentcrm-features').addClass('hidden');
        }
    });
    
    // Copy shortcode to clipboard functionality
    $('.copy-shortcode-btn').on('click', function() {
        const shortcode = $(this).data('shortcode');
        const button = $(this);
        
        // Use modern clipboard API if available
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(shortcode).then(function() {
                showCopySuccess(button);
            }).catch(function() {
                fallbackCopyTextToClipboard(shortcode, button);
            });
        } else {
            // Fallback for older browsers
            fallbackCopyTextToClipboard(shortcode, button);
        }
    });
    
    // Fallback copy function for older browsers
    function fallbackCopyTextToClipboard(text, button) {
        const textArea = document.createElement("textarea");
        textArea.value = text;
        textArea.style.top = "0";
        textArea.style.left = "0";
        textArea.style.position = "fixed";
        
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        
        try {
            const successful = document.execCommand('copy');
            if (successful) {
                showCopySuccess(button);
            }
        } catch (err) {
            console.error('Fallback: Oops, unable to copy', err);
        }
        
        document.body.removeChild(textArea);
    }
    
    // Show copy success feedback
    function showCopySuccess(button) {
        const originalHtml = button.html();
        button.html('<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>');
        button.addClass('text-green-600');
        
        setTimeout(function() {
            button.html(originalHtml);
            button.removeClass('text-green-600');
        }, 1500);
    }
    
    // Display Options form submit
    $('#display-options-form').on('submit', function(e) {
        e.preventDefault();
        
        var nonce = $(this).find('input[name="nonce"]').val();
        var formData = {
            action: 'save_display_options',
            nonce: nonce,
            hours_columns: {}
        };
        
        // Collect all checkboxes (including disabled ones via hidden inputs)
        $('input[name^="hours_columns"]').each(function() {
            var name = $(this).attr('name');
            var match = name.match(/hours_columns\[([^\]]+)\]/);
            if (match) {
                var columnName = match[1];
                if ($(this).is(':checkbox')) {
                    formData.hours_columns[columnName] = $(this).is(':checked') ? 1 : 0;
                } else if ($(this).is('[type="hidden"]')) {
                    // Hidden inputs for required fields
                    if (!formData.hours_columns[columnName]) {
                        formData.hours_columns[columnName] = 1;
                    }
                }
            }
        });
        
        $.ajax({
            url: studentManager.ajaxUrl,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    // Show success message
                    var successMsg = $('<div class="notice notice-success is-dismissible"><p>' + response.data.message + '</p></div>');
                    $('.wrap').prepend(successMsg);
                    $('html, body').animate({ scrollTop: 0 }, 'fast');
                    
                    setTimeout(function() {
                        successMsg.fadeOut(function() {
                            $(this).remove();
                        });
                    }, 3000);
                } else {
                    alert(response.data.message || '<?php _e('Error saving display settings.', 'student-manager'); ?>');
                }
            },
            error: function(xhr, status, error) {
                console.log('AJAX error:', xhr.responseText);
                alert('<?php _e('Network error occurred. Please try again.', 'student-manager'); ?>');
            }
        });
    });
    
    // Reset display options to defaults
    $('#reset-display-options-btn').on('click', function() {
        if (confirm('<?php _e('Are you sure you want to reset all display options to their default values?', 'student-manager'); ?>')) {
            var nonce = $('#display-options-form input[name="nonce"]').val();
            
            $.ajax({
                url: studentManager.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'reset_display_options',
                    nonce: nonce
                },
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert(response.data.message || '<?php _e('Error resetting display settings.', 'student-manager'); ?>');
                    }
                },
                error: function(xhr, status, error) {
                    alert('<?php _e('Network error occurred. Please try again.', 'student-manager'); ?>');
                }
            });
        }
    });
});
</script>
