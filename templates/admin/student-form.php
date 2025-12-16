<?php
if (!defined('ABSPATH')) {
    exit;
}

$is_edit = $student && $student->id;
$page_title = $is_edit ? __('Edit Student', 'student-manager') : __('Add New Student', 'student-manager');
?>

<div class="wrap bg-gray-50 min-h-screen">
    <!-- Notification Container -->
    <div id="notification-container" class="fixed top-4 right-4 z-50 space-y-2" style="display: none;"></div>
    
    <div class="bg-white shadow-sm border-b border-gray-200 px-6 py-4">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold text-gray-900"><?php echo esc_html($page_title); ?></h1>
            <a href="<?php echo admin_url('admin.php?page=student-manager'); ?>" class="inline-flex items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <?php _e('Back to List', 'student-manager'); ?>
            </a>
        </div>
    </div>
    
    <div class="max-w-4xl mx-auto py-6 px-6">
        <div class="bg-white shadow-sm rounded-lg border border-gray-200">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg leading-6 font-medium text-gray-900">
                    <?php echo $is_edit ? __('Edit Student Information', 'student-manager') : __('Add New Student', 'student-manager'); ?>
                </h3>
                <p class="mt-1 text-sm text-gray-500">
                    <?php _e('Fill in the student details below. You can connect to a WordPress user or FluentCRM contact, or provide personal information directly.', 'student-manager'); ?>
                </p>
            </div>
            
            <form id="student-form" method="post" class="px-6 py-6">
                <?php wp_nonce_field('student_manager_nonce', 'nonce'); ?>
                
                <?php if ($is_edit): ?>
                <input type="hidden" name="id" value="<?php echo esc_attr($student->id); ?>">
                <?php endif; ?>
                
                <div class="space-y-6">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- WordPress User -->
                        <div>
                            <label for="user_id" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php _e('WordPress User', 'student-manager'); ?>
                            </label>
                            <select name="user_id" id="user_id" class="user-search block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                <?php if ($is_edit && $student->user_id): ?>
                                <?php $user = get_user_by('id', $student->user_id); ?>
                                <?php if ($user): ?>
                                <option value="<?php echo esc_attr($user->ID); ?>" selected>
                                    <?php echo esc_html($user->display_name . ' (' . $user->user_email . ')'); ?>
                                </option>
                                <?php endif; ?>
                                <?php endif; ?>
                            </select>
                            <p class="mt-2 text-sm text-gray-500"><?php _e('Select a WordPress user to associate with this student.', 'student-manager'); ?></p>
                        </div>
                        
                        <!-- FluentCRM Contact -->
                        <div>
                            <label for="subscriber_id" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php _e('FluentCRM Contact', 'student-manager'); ?>
                            </label>
                            <select name="subscriber_id" id="subscriber_id" class="crm-search block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                <?php if ($is_edit && $student->subscriber_id): ?>
                                <option value="<?php echo esc_attr($student->subscriber_id); ?>" selected>
                                    <?php _e('Contact ID: ', 'student-manager'); ?><?php echo esc_html($student->subscriber_id); ?>
                                </option>
                                <?php endif; ?>
                            </select>
                            <p class="mt-2 text-sm text-gray-500"><?php _e('Select a FluentCRM contact to associate with this student.', 'student-manager'); ?></p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- Year Level -->
                        <div>
                            <label for="year_level_id" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php _e('Year Level', 'student-manager'); ?>
                            </label>
                            <select name="year_level_id" id="year_level_id" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                <option value=""><?php _e('Select Year Level', 'student-manager'); ?></option>
                                <?php 
                                $year_levels = Student_Manager_Year_Levels::get_all_year_levels();
                                foreach ($year_levels as $year_level): ?>
                                    <option value="<?php echo esc_attr($year_level->id); ?>" 
                                            <?php selected($is_edit ? $student->year_level_id : '', $year_level->id); ?>>
                                        <?php echo esc_html($year_level->name . ' (' . $year_level->code . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="mt-2 text-sm text-gray-500"><?php _e('Select the year level for this student.', 'student-manager'); ?></p>
                        </div>
                        
                        <!-- Internal Code -->
                        <div>
                            <label for="internal_code" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php _e('Internal Code', 'student-manager'); ?>
                            </label>
                            <input type="text" name="internal_code" id="internal_code" value="<?php echo $is_edit ? esc_attr($student->internal_code) : ''; ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm" placeholder="<?php _e('Enter internal code...', 'student-manager'); ?>">
                            <p class="mt-2 text-sm text-gray-500"><?php _e('Optional internal identifier for this student.', 'student-manager'); ?></p>
                        </div>
                        
                        <!-- Status -->
                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php _e('Status', 'student-manager'); ?>
                            </label>
                            <select name="status" id="status" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                <option value="active" <?php selected($is_edit ? $student->status : 'active', 'active'); ?>><?php _e('Active', 'student-manager'); ?></option>
                                <option value="archived" <?php selected($is_edit ? $student->status : '', 'archived'); ?>><?php _e('Archived', 'student-manager'); ?></option>
                                <option value="suspended" <?php selected($is_edit ? $student->status : '', 'suspended'); ?>><?php _e('Suspended', 'student-manager'); ?></option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Personal Information Section -->
                    <div class="bg-gray-50 p-4 rounded-lg mt-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4"><?php _e('Personal Information', 'student-manager'); ?></h3>
                        
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            <!-- First Name -->
                            <div>
                                <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">
                                    <?php _e('First Name', 'student-manager'); ?>
                                </label>
                                <input type="text" name="first_name" id="first_name" value="<?php echo $is_edit ? esc_attr($student->first_name) : ''; ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm" placeholder="<?php _e('Enter first name...', 'student-manager'); ?>">
                            </div>
                            
                            <!-- Last Name -->
                            <div>
                                <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">
                                    <?php _e('Last Name', 'student-manager'); ?>
                                </label>
                                <input type="text" name="last_name" id="last_name" value="<?php echo $is_edit ? esc_attr($student->last_name) : ''; ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm" placeholder="<?php _e('Enter last name...', 'student-manager'); ?>">
                            </div>
                            
                            <!-- Full Name -->
                            <div class="lg:col-span-2">
                                <label for="full_name" class="block text-sm font-medium text-gray-700 mb-2">
                                    <?php _e('Full Name', 'student-manager'); ?>
                                </label>
                                <input type="text" name="full_name" id="full_name" value="<?php echo $is_edit ? esc_attr($student->full_name) : ''; ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm" placeholder="<?php _e('Enter full name...', 'student-manager'); ?>">
                                <p class="mt-2 text-sm text-gray-500"><?php _e('Use this field when you have the complete name as a single value, instead of separate first and last names.', 'student-manager'); ?></p>
                            </div>
                            
                            <!-- Birth Name -->
                            <div>
                                <label for="birth_name" class="block text-sm font-medium text-gray-700 mb-2">
                                    <?php _e('Birth Name', 'student-manager'); ?>
                                </label>
                                <input type="text" name="birth_name" id="birth_name" value="<?php echo $is_edit ? esc_attr($student->birth_name) : ''; ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm" placeholder="<?php _e('Enter birth name...', 'student-manager'); ?>">
                                <p class="mt-2 text-sm text-gray-500"><?php _e('Original name at birth if different from current name.', 'student-manager'); ?></p>
                            </div>
                            
                            <!-- Mother Name -->
                            <div>
                                <label for="mother_name" class="block text-sm font-medium text-gray-700 mb-2">
                                    <?php _e('Mother Name', 'student-manager'); ?>
                                </label>
                                <input type="text" name="mother_name" id="mother_name" value="<?php echo $is_edit ? esc_attr($student->mother_name) : ''; ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm" placeholder="<?php _e('Enter mother name...', 'student-manager'); ?>">
                            </div>
                            
                            <!-- Email -->
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                    <?php _e('Email', 'student-manager'); ?>
                                </label>
                                <input type="email" name="email" id="email" value="<?php echo $is_edit ? esc_attr($student->email) : ''; ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm" placeholder="<?php _e('Enter email address...', 'student-manager'); ?>">
                            </div>
                            
                            <!-- Phone -->
                            <div>
                                <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">
                                    <?php _e('Phone', 'student-manager'); ?>
                                </label>
                                <input type="tel" name="phone" id="phone" value="<?php echo $is_edit ? esc_attr($student->phone) : ''; ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm" placeholder="<?php _e('Enter phone number...', 'student-manager'); ?>">
                            </div>
                            
                            <!-- Birth Date -->
                            <div>
                                <label for="birth_date" class="block text-sm font-medium text-gray-700 mb-2">
                                    <?php _e('Birth Date', 'student-manager'); ?>
                                </label>
                                <input type="date" name="birth_date" id="birth_date" value="<?php echo $is_edit && $student->birth_date ? esc_attr($student->birth_date) : ''; ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                            </div>
                            
                            <!-- Birth Place -->
                            <div>
                                <label for="birth_place" class="block text-sm font-medium text-gray-700 mb-2">
                                    <?php _e('Birth Place', 'student-manager'); ?>
                                </label>
                                <input type="text" name="birth_place" id="birth_place" value="<?php echo $is_edit ? esc_attr($student->birth_place) : ''; ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm" placeholder="<?php _e('Enter birth place...', 'student-manager'); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Address Information Section -->
                    <div class="bg-gray-50 p-4 rounded-lg mt-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4"><?php _e('Address Information', 'student-manager'); ?></h3>
                        
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            <!-- Address -->
                            <div class="lg:col-span-2">
                                <label for="address" class="block text-sm font-medium text-gray-700 mb-2">
                                    <?php _e('Address', 'student-manager'); ?>
                                </label>
                                <textarea name="address" id="address" rows="3" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm" placeholder="<?php _e('Enter full address...', 'student-manager'); ?>"><?php echo $is_edit ? esc_textarea($student->address) : ''; ?></textarea>
                            </div>
                            
                            <!-- City -->
                            <div>
                                <label for="city" class="block text-sm font-medium text-gray-700 mb-2">
                                    <?php _e('City', 'student-manager'); ?>
                                </label>
                                <input type="text" name="city" id="city" value="<?php echo $is_edit ? esc_attr($student->city) : ''; ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm" placeholder="<?php _e('Enter city...', 'student-manager'); ?>">
                            </div>
                            
                            <!-- Postal Code -->
                            <div>
                                <label for="postal_code" class="block text-sm font-medium text-gray-700 mb-2">
                                    <?php _e('Postal Code', 'student-manager'); ?>
                                </label>
                                <input type="text" name="postal_code" id="postal_code" value="<?php echo $is_edit ? esc_attr($student->postal_code) : ''; ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm" placeholder="<?php _e('Enter postal code...', 'student-manager'); ?>">
                            </div>
                            
                            <!-- Country -->
                            <div>
                                <label for="country" class="block text-sm font-medium text-gray-700 mb-2">
                                    <?php _e('Country', 'student-manager'); ?>
                                </label>
                                <input type="text" name="country" id="country" value="<?php echo $is_edit ? esc_attr($student->country) : ''; ?>" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm" placeholder="<?php _e('Enter country...', 'student-manager'); ?>">
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Form Actions -->
                <div class="flex items-center justify-end space-x-3 pt-6 mt-6 border-t border-gray-200">
                    <a href="<?php echo admin_url('admin.php?page=student-manager'); ?>" class="inline-flex items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        <?php _e('Cancel', 'student-manager'); ?>
                    </a>
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <?php echo $is_edit ? __('Update Student', 'student-manager') : __('Add Student', 'student-manager'); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    
    // Notification function
    function showNotification(message, type) {
        const container = $('#notification-container');
        const notificationId = 'notification-' + Date.now();
        
        const iconHtml = type === 'success' 
            ? '<svg class="w-5 h-5 text-green-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>'
            : '<svg class="w-5 h-5 text-red-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>';
        
        const bgColor = type === 'success' ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200';
        const textColor = type === 'success' ? 'text-green-800' : 'text-red-800';
        
        const notification = $(`
            <div id="${notificationId}" class="min-w-80 max-w-md w-full ${bgColor} border ${textColor} rounded-lg shadow-lg transform translate-x-full transition-transform duration-300 ease-in-out">
                <div class="p-4">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            ${iconHtml}
                        </div>
                        <div class="ml-3 flex-1 min-w-0">
                            <p class="text-sm font-medium break-words"></p>
                        </div>
                        <div class="ml-3 flex-shrink-0">
                            <button class="notification-dismiss inline-flex ${textColor} focus:outline-none">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `);

        // Safely set the message text to prevent XSS
        notification.find('.text-sm.font-medium').text(message);

        // Attach click handler using jQuery
        notification.find('.notification-dismiss').on('click', function() {
            $(this).closest('.min-w-80').addClass('translate-x-full');
            setTimeout(() => {
                $(this).closest('.min-w-80').remove();
                if (container.children().length === 0) {
                    container.hide();
                }
            }, 300);
        });
        
        container.show().append(notification);
        
        // Animate in
        setTimeout(() => {
            notification.removeClass('translate-x-full');
        }, 100);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            notification.addClass('translate-x-full');
            setTimeout(() => {
                notification.remove();
                if (container.children().length === 0) {
                    container.hide();
                }
            }, 300);
        }, 5000);
    }
    // Initialize Select2 for user search
    $('.user-search').select2({
        placeholder: studentManager.strings.searchUsers,
        allowClear: true,
        ajax: {
            url: studentManager.ajaxUrl,
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    action: 'student_search_users',
                    search: params.term,
                    nonce: studentManager.nonce
                };
            },
            processResults: function (data) {
                return {
                    results: data.success ? data.data : []
                };
            }
        }
    });
    
    // Initialize Select2 for CRM search
    $('.crm-search').select2({
        placeholder: studentManager.strings.searchCRM,
        allowClear: true,
        ajax: {
            url: studentManager.ajaxUrl,
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    action: 'student_search_crm',
                    search: params.term,
                    nonce: studentManager.nonce
                };
            },
            processResults: function (data) {
                return {
                    results: data.success ? data.data : []
                };
            }
        }
    });
    
    // Handle form submission
    $('#student-form').on('submit', function(e) {
        e.preventDefault();
        
        var formData = $(this).serialize();
        formData += '&action=save_student';
        
        $.post(studentManager.ajaxUrl, formData, function(response) {
            if (response.success) {
                showNotification(response.data.message, 'success');
                setTimeout(function() {
                    window.location.href = '<?php echo admin_url('admin.php?page=student-manager'); ?>';
                }, 1500);
            } else {
                showNotification(response.data || '<?php _e('An error occurred', 'student-manager'); ?>', 'error');
            }
        }).fail(function() {
            showNotification('<?php _e('Network error occurred. Please try again.', 'student-manager'); ?>', 'error');
        });
    });
});
</script>
