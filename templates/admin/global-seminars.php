<?php
/**
 * Global Seminars List Page
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get year levels for filters
global $wpdb;
$year_levels = $wpdb->get_results(
    "SELECT * FROM {$wpdb->prefix}insp_student_year_levels 
     WHERE deleted_at IS NULL 
     ORDER BY sort_order, name"
);

// Get global seminars
$global_seminars_manager = Student_Manager_Global_Seminars::get_instance();
$seminars = $global_seminars_manager->get_global_seminars(array('is_active' => 1));
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php _e('Global Seminars', 'student-manager'); ?></h1>
    <button type="button" id="add-global-seminar-btn" class="page-title-action">
        <?php _e('Add New Seminar', 'student-manager'); ?>
    </button>
    <hr class="wp-header-end">
    
    <div class="bg-white shadow-sm rounded-lg border border-gray-200 mt-6">
        <div class="p-6">
            <!-- Filters -->
            <div class="mb-4 flex gap-4">
                <input type="text" id="seminar-search" placeholder="<?php _e('Search seminars...', 'student-manager'); ?>" 
                       class="px-3 py-2 border border-gray-300 rounded-md w-64">
                <select id="seminar-filter-active" class="px-3 py-2 border border-gray-300 rounded-md">
                    <option value=""><?php _e('All Status', 'student-manager'); ?></option>
                    <option value="1" selected><?php _e('Active', 'student-manager'); ?></option>
                    <option value="0"><?php _e('Inactive', 'student-manager'); ?></option>
                </select>
            </div>
            
            <!-- Seminars Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200" id="seminars-table">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <?php _e('Name', 'student-manager'); ?>
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <?php _e('Period', 'student-manager'); ?>
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <?php _e('Hours', 'student-manager'); ?>
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <?php _e('Assignment', 'student-manager'); ?>
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <?php _e('Students', 'student-manager'); ?>
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <?php _e('Status', 'student-manager'); ?>
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <?php _e('Actions', 'student-manager'); ?>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($seminars)): ?>
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                    <?php _e('No global seminars found. Click "Add New Seminar" to create one.', 'student-manager'); ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($seminars as $seminar): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo esc_html($seminar->seminar_name); ?>
                                        </div>
                                        <?php if (!empty($seminar->description)): ?>
                                            <div class="text-sm text-gray-500">
                                                <?php echo esc_html(wp_trim_words($seminar->description, 10)); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php 
                                        echo esc_html(mysql2date(get_option('date_format'), $seminar->start_date));
                                        if (!empty($seminar->end_date) && $seminar->end_date !== $seminar->start_date) {
                                            echo ' → ' . esc_html(mysql2date(get_option('date_format'), $seminar->end_date));
                                        }
                                        ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo esc_html($seminar->hours); ?>h
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <?php
                                        switch ($seminar->assignment_type) {
                                            case 'all':
                                                echo '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">';
                                                echo '🌍 ' . __('All Students', 'student-manager');
                                                echo '</span>';
                                                break;
                                            case 'year_levels':
                                                echo '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">';
                                                echo '🎓 ';
                                                if (!empty($seminar->year_levels)) {
                                                    $names = array_map(function($yl) { return $yl->name; }, $seminar->year_levels);
                                                    echo esc_html(implode(', ', $names));
                                                }
                                                echo '</span>';
                                                break;
                                            case 'manual':
                                                echo '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">';
                                                echo '👥 ' . __('Selected', 'student-manager');
                                                echo '</span>';
                                                break;
                                        }
                                        ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <span class="font-semibold"><?php echo esc_html($seminar->participant_count); ?></span>
                                        <?php _e('students', 'student-manager'); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if ($seminar->is_active): ?>
                                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                                <?php _e('Active', 'student-manager'); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
                                                <?php _e('Inactive', 'student-manager'); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                        <a href="?page=student-manager-global-seminars&seminar_id=<?php echo esc_attr($seminar->id); ?>" 
                                           class="text-blue-600 hover:text-blue-900">
                                            <?php _e('Details', 'student-manager'); ?>
                                        </a>
                                        <button type="button" class="edit-seminar-btn text-indigo-600 hover:text-indigo-900" 
                                                data-id="<?php echo esc_attr($seminar->id); ?>">
                                            <?php _e('Edit', 'student-manager'); ?>
                                        </button>
                                        <button type="button" class="delete-seminar-btn text-red-600 hover:text-red-900" 
                                                data-id="<?php echo esc_attr($seminar->id); ?>">
                                            <?php _e('Delete', 'student-manager'); ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Global Seminar Modal -->
<div id="global-seminar-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-10 mx-auto p-5 border w-full max-w-2xl shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium text-gray-900 mb-4" id="seminar-modal-title">
                <?php _e('Add Global Seminar', 'student-manager'); ?>
            </h3>
            <form id="global-seminar-form">
                <?php wp_nonce_field('student_manager_nonce', 'nonce'); ?>
                <input type="hidden" id="seminar-id" name="id" value="">
                
                <div class="grid grid-cols-1 gap-4">
                    <!-- Name -->
                    <div>
                        <label for="seminar-name" class="block text-sm font-medium text-gray-700">
                            <?php _e('Seminar Name', 'student-manager'); ?> <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="seminar-name" name="seminar_name" required 
                               class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <!-- Dates -->
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="seminar-start-date" class="block text-sm font-medium text-gray-700">
                                <?php _e('Start Date', 'student-manager'); ?> <span class="text-red-500">*</span>
                            </label>
                            <input type="date" id="seminar-start-date" name="start_date" required 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label for="seminar-end-date" class="block text-sm font-medium text-gray-700">
                                <?php _e('End Date', 'student-manager'); ?> <span class="text-gray-500 text-xs">(<?php _e('optional', 'student-manager'); ?>)</span>
                            </label>
                            <input type="date" id="seminar-end-date" name="end_date" 
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>
                    
                    <!-- Hours -->
                    <div>
                        <label for="seminar-hours" class="block text-sm font-medium text-gray-700">
                            <?php _e('Hours', 'student-manager'); ?>
                        </label>
                        <input type="number" id="seminar-hours" name="hours" min="0" step="0.5" value="0" 
                               class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <!-- Description -->
                    <div>
                        <label for="seminar-description" class="block text-sm font-medium text-gray-700">
                            <?php _e('Description', 'student-manager'); ?>
                        </label>
                        <textarea id="seminar-description" name="description" rows="3" 
                                  class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>
                    
                    <!-- Assignment Type -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <?php _e('Assignment Type', 'student-manager'); ?>
                        </label>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input type="radio" name="assignment_type" value="all" class="mr-2">
                                <span><?php _e('All Students', 'student-manager'); ?></span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="assignment_type" value="year_levels" class="mr-2" checked>
                                <span><?php _e('Year Levels', 'student-manager'); ?></span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="assignment_type" value="manual" class="mr-2">
                                <span><?php _e('Manual Selection', 'student-manager'); ?></span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Year Levels Selection -->
                    <div id="year-levels-selection" class="year-level-dependent">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <?php _e('Select Year Levels', 'student-manager'); ?>
                        </label>
                        <div class="space-y-2">
                            <?php foreach ($year_levels as $yl): ?>
                                <label class="flex items-center">
                                    <input type="checkbox" name="year_level_ids[]" value="<?php echo esc_attr($yl->id); ?>" class="mr-2">
                                    <span><?php echo esc_html($yl->name); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Manual Selection Button -->
                    <div id="manual-selection" class="manual-dependent hidden">
                        <button type="button" id="select-students-btn" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                            <?php _e('Select Students...', 'student-manager'); ?>
                        </button>
                        <span id="selected-count" class="ml-2 text-sm text-gray-600"></span>
                    </div>
                    
                    <!-- Active Status -->
                    <div class="flex items-center">
                        <input type="checkbox" id="seminar-is-active" name="is_active" value="1" checked class="mr-2">
                        <label for="seminar-is-active" class="text-sm font-medium text-gray-700">
                            <?php _e('Active', 'student-manager'); ?>
                        </label>
                    </div>
                </div>
                
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" id="seminar-cancel" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 border border-gray-300 rounded-md hover:bg-gray-200">
                        <?php _e('Cancel', 'student-manager'); ?>
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md hover:bg-blue-700">
                        <?php _e('Save & Assign', 'student-manager'); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Student Selection Modal -->
<div id="student-selection-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-10 mx-auto p-5 border w-full max-w-3xl shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <?php wp_nonce_field('student_manager_nonce', 'student_selection_nonce'); ?>
            <h3 class="text-lg font-medium text-gray-900 mb-4">
                <?php _e('Select Students', 'student-manager'); ?>
            </h3>
            
            <!-- Tab Navigation -->
            <div class="border-b border-gray-200 mb-4">
                <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                    <button type="button" id="tab-all-students" class="student-tab-btn border-b-2 border-blue-500 text-blue-600 py-2 px-1 text-sm font-medium">
                        <?php _e('All Students', 'student-manager'); ?> <span id="all-count" class="ml-1 text-gray-500">(0)</span>
                    </button>
                    <button type="button" id="tab-selected-students" class="student-tab-btn border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 py-2 px-1 text-sm font-medium">
                        <?php _e('Selected', 'student-manager'); ?> <span id="selected-tab-count" class="ml-1 text-gray-500">(0)</span>
                    </button>
                </nav>
            </div>
            
            <!-- All Students Tab Content -->
            <div id="all-students-content" class="tab-content">
                <div class="mb-4 flex gap-4">
                    <input type="text" id="student-search-input" placeholder="<?php _e('Search students...', 'student-manager'); ?>" 
                           class="flex-1 px-3 py-2 border border-gray-300 rounded-md">
                    <select id="student-filter-year" class="px-3 py-2 border border-gray-300 rounded-md">
                        <option value="" selected><?php _e('All Year Levels', 'student-manager'); ?></option>
                        <?php foreach ($year_levels as $yl): ?>
                            <option value="<?php echo esc_attr($yl->id); ?>"><?php echo esc_html($yl->name); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="border rounded-md max-h-96 overflow-y-auto" id="students-list">
                    <p class="p-4 text-gray-500 text-center"><?php _e('Loading students...', 'student-manager'); ?></p>
                </div>
            </div>
            
            <!-- Selected Students Tab Content -->
            <div id="selected-students-content" class="tab-content hidden">
                <div class="mb-4 flex justify-between items-center">
                    <p class="text-sm text-gray-600">
                        <?php _e('Manage your selected students. Uncheck to remove from selection.', 'student-manager'); ?>
                    </p>
                    <button type="button" id="clear-selection-btn" class="px-3 py-1 text-sm text-red-600 hover:text-red-800 border border-red-300 rounded-md hover:bg-red-50">
                        <?php _e('Clear All', 'student-manager'); ?>
                    </button>
                </div>
                
                <div class="border rounded-md max-h-96 overflow-y-auto" id="selected-students-list">
                    <p class="p-4 text-gray-500 text-center"><?php _e('No students selected yet.', 'student-manager'); ?></p>
                </div>
            </div>
            
            <div class="mt-4 flex justify-between items-center">
                <span id="selection-count" class="text-sm text-gray-600"></span>
                <div class="space-x-3">
                    <button type="button" id="student-selection-cancel" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 border border-gray-300 rounded-md hover:bg-gray-200">
                        <?php _e('Cancel', 'student-manager'); ?>
                    </button>
                    <button type="button" id="student-selection-confirm" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md hover:bg-blue-700">
                        <?php _e('Confirm Selection', 'student-manager'); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Ensure ajaxurl is defined (WordPress admin should provide this)
    if (typeof ajaxurl === 'undefined') {
        var ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
        console.warn('ajaxurl was not defined, using fallback:', ajaxurl);
    }
    
    let selectedStudentIds = [];
    
    // Show/hide assignment type fields
    $('input[name="assignment_type"]').on('change', function() {
        const type = $(this).val();
        $('.year-level-dependent, .manual-dependent').addClass('hidden');
        
        if (type === 'year_levels') {
            $('#year-levels-selection').removeClass('hidden');
        } else if (type === 'manual') {
            $('#manual-selection').removeClass('hidden');
        }
    });
    
    // Add seminar button
    $('#add-global-seminar-btn').on('click', function() {
        $('#seminar-modal-title').text('<?php _e('Add Global Seminar', 'student-manager'); ?>');
        $('#global-seminar-form')[0].reset();
        $('#seminar-id').val('');
        selectedStudentIds = [];
        $('#selected-count').text('');
        $('input[name="assignment_type"][value="year_levels"]').prop('checked', true).trigger('change');
        $('#global-seminar-modal').removeClass('hidden');
    });
    
    // Edit seminar button
    $(document).on('click', '.edit-seminar-btn', function() {
        const id = $(this).data('id');
        // Load seminar data via AJAX and populate form
        $.post(ajaxurl, {
            action: 'get_global_seminars',
            nonce: $('[name="nonce"]').val()
        }, function(response) {
            if (response.success) {
                const seminar = response.data.seminars.find(s => s.id == id);
                if (seminar) {
                    $('#seminar-modal-title').text('<?php _e('Edit Global Seminar', 'student-manager'); ?>');
                    $('#seminar-id').val(seminar.id);
                    $('#seminar-name').val(seminar.seminar_name);
                    $('#seminar-start-date').val(seminar.start_date);
                    $('#seminar-end-date').val(seminar.end_date);
                    $('#seminar-hours').val(seminar.hours);
                    $('#seminar-description').val(seminar.description);
                    $('#seminar-is-active').prop('checked', seminar.is_active == 1);
                    
                    $('input[name="assignment_type"][value="' + seminar.assignment_type + '"]').prop('checked', true).trigger('change');
                    
                    // Check year levels if applicable
                    if (seminar.year_levels) {
                        seminar.year_levels.forEach(yl => {
                            $('input[name="year_level_ids[]"][value="' + yl.id + '"]').prop('checked', true);
                        });
                    }
                    
                    // Load selected students if manual assignment
                    if (seminar.assignment_type === 'manual' && seminar.students) {
                        selectedStudentIds = seminar.students.map(s => parseInt(s));
                        updateSelectionCount();
                    } else {
                        selectedStudentIds = [];
                    }
                    
                    $('#global-seminar-modal').removeClass('hidden');
                }
            }
        });
    });
    
    // Cancel modal
    $('#seminar-cancel').on('click', function() {
        $('#global-seminar-modal').addClass('hidden');
    });
    
    // Submit form
    $('#global-seminar-form').on('submit', function(e) {
        e.preventDefault();
        
        let formData = $(this).serializeArray();
        formData.push({name: 'action', value: 'save_global_seminar'});
        
        // Add selected student IDs for manual assignment
        if ($('input[name="assignment_type"]:checked').val() === 'manual') {
            selectedStudentIds.forEach(id => {
                formData.push({name: 'student_ids[]', value: id});
            });
        }
        
        $.post(ajaxurl, formData, function(response) {
            if (response.success) {
                alert(response.data.message);
                location.reload();
            } else {
                alert(response.data.message);
            }
        });
    });
    
    // Delete seminar
    $(document).on('click', '.delete-seminar-btn', function() {
        if (!confirm('<?php _e('Are you sure you want to delete this seminar? Student records will be preserved but disconnected.', 'student-manager'); ?>')) {
            return;
        }
        
        const id = $(this).data('id');
        
        $.post(ajaxurl, {
            action: 'delete_global_seminar',
            nonce: $('[name="nonce"]').val(),
            id: id
        }, function(response) {
            if (response.success) {
                alert(response.data.message);
                location.reload();
            } else {
                alert(response.data.message);
            }
        });
    });
    
    // Tab switching
    $('.student-tab-btn').on('click', function() {
        const tabId = $(this).attr('id');
        
        // Update tab styles
        $('.student-tab-btn').removeClass('border-blue-500 text-blue-600').addClass('border-transparent text-gray-500');
        $(this).removeClass('border-transparent text-gray-500').addClass('border-blue-500 text-blue-600');
        
        // Show/hide content using display instead of hidden class
        $('.tab-content').hide();
        
        if (tabId === 'tab-all-students') {
            $('#all-students-content').show();
        } else if (tabId === 'tab-selected-students') {
            $('#selected-students-content').show();
            renderSelectedStudentsList();
        }
    });
    
    // Student selection modal
    $('#select-students-btn').on('click', function() {
        // Show modal first
        $('#student-selection-modal').removeClass('hidden');
        
        // Reset to all students tab and ensure it's visible
        $('#tab-all-students').click();
        $('#all-students-content').show(); // Force show
        
        // Small delay to ensure modal is visible before loading
        setTimeout(function() {
            loadStudents();
        }, 100);
    });
    
    $('#student-selection-cancel').on('click', function() {
        $('#student-selection-modal').addClass('hidden');
    });
    
    $('#student-selection-confirm').on('click', function() {
        $('#selected-count').text(selectedStudentIds.length + ' <?php _e('students selected', 'student-manager'); ?>');
        $('#student-selection-modal').addClass('hidden');
    });
    
    // Clear all selection
    $('#clear-selection-btn').on('click', function() {
        if (!confirm('<?php _e('Clear all selected students?', 'student-manager'); ?>')) {
            return;
        }
        selectedStudentIds = [];
        updateSelectionCount();
        renderSelectedStudentsList();
        // Update checkboxes in all students tab
        $('.student-checkbox').prop('checked', false);
    });
    
    // Global variable for existing participants (for edit mode)
    let existingParticipantIds = [];
    
    // Load students
    function loadStudents(search = '', yearLevel = '') {
        if (typeof ajaxurl === 'undefined') {
            console.error('ajaxurl is not defined!');
            $('#students-list').html('<p class="p-4 text-red-500 text-center">Hiba: ajaxurl nincs definiálva!</p>');
            return;
        }
        
        // Get the current seminar ID (for edit mode)
        const globalSeminarId = parseInt($('#seminar-id').val()) || 0;
        
        $.post(ajaxurl, {
            action: 'get_available_students',
            nonce: $('#student_selection_nonce').val(),
            year_level_id: yearLevel,
            global_seminar_id: globalSeminarId
        }, function(response) {
            if (response.success) {
                existingParticipantIds = response.data.participant_ids || [];
                renderStudentsList(response.data.students, existingParticipantIds);
            } else {
                console.error('Failed to load students:', response);
                $('#students-list').html('<p class="p-4 text-red-500 text-center">Hiba: ' + (response.data || 'Ismeretlen hiba') + '</p>');
            }
        }).fail(function(xhr, status, error) {
            console.error('AJAX error loading students:', error);
            $('#students-list').html('<p class="p-4 text-red-500 text-center">AJAX hiba: ' + error + '</p>');
        });
    }
    
    // Render students list
    function renderStudentsList(students, participantIds = []) {
        const $list = $('#students-list');
        if ($list.length === 0) {
            console.error('ERROR: #students-list element not found!');
            return;
        }
        
        allStudentsData = students; // Store for later use
        
        let html = '';
        let errorCount = 0;
        
        students.forEach((student, index) => {
            try {
                const id = parseInt(student.id);
                const isParticipant = participantIds.includes(id);
                const checked = selectedStudentIds.includes(id) || isParticipant ? 'checked' : '';
                const disabled = isParticipant ? 'disabled' : '';
                
                // Get display name
                let displayName = student.full_name && student.full_name.trim() 
                    ? student.full_name.trim()
                    : ((student.last_name || '') + ' ' + (student.first_name || '')).trim()
                    || student.email 
                    || student.internal_code 
                    || 'N/A';
                
                // Escape for HTML
                const escapeHtml = (str) => {
                    const div = document.createElement('div');
                    div.textContent = str;
                    return div.innerHTML;
                };
                
                displayName = escapeHtml(displayName);
                const email = student.email ? escapeHtml(student.email) : '';
                const internalCode = student.internal_code ? escapeHtml(student.internal_code) : '';
                
                // Add email to name if exists
                if (email) {
                    displayName += ' <span class="text-gray-500">- ' + email + '</span>';
                }
                
                // Add participant badge if already participant
                if (isParticipant) {
                    displayName += ' <span class="text-xs px-2 py-0.5 rounded-full bg-green-100 text-green-800 ml-2"><?php _e('Already Participant', 'student-manager'); ?></span>';
                }
                
                const labelClass = isParticipant ? 'flex items-center p-3 bg-gray-50 border-b opacity-60' : 'flex items-center p-3 hover:bg-gray-50 border-b';
                
                html += '<label class="' + labelClass + '">';
                html += '<input type="checkbox" class="student-checkbox mr-3" value="' + id + '" ' + checked + ' ' + disabled + '>';
                html += '<div class="flex-1">';
                html += '<div class="font-medium">' + displayName + '</div>';
                if (internalCode) {
                    html += '<div class="text-sm text-gray-500">' + internalCode + '</div>';
                }
                html += '</div>';
                html += '</label>';
                
            } catch (e) {
                errorCount++;
                console.error('Error rendering student at index ' + index + ':', student, e);
            }
        });
        
        if (html.length === 0) {
            html = '<p class="p-4 text-gray-500 text-center"><?php _e('No students found.', 'student-manager'); ?></p>';
        }
        
        $list.html(html);
        $('#all-count').text('(' + students.length + ')');
        updateSelectionCount();
    }
    
    // Student checkbox change
    $(document).on('change', '.student-checkbox', function() {
        const id = parseInt($(this).val());
        const isChecked = $(this).is(':checked');
        
        if (isChecked) {
            if (!selectedStudentIds.includes(id)) {
                selectedStudentIds.push(id);
            }
        } else {
            selectedStudentIds = selectedStudentIds.filter(sid => sid !== id);
        }
        
        // Update all checkboxes with this student ID in both lists to keep them in sync
        $('.student-checkbox[value="' + id + '"]').prop('checked', isChecked);
        
        updateSelectionCount();
        
        // Refresh the selected students tab if it's visible
        if ($('#selected-students-content').is(':visible')) {
            renderSelectedStudentsList();
        }
    });
    
    // Update selection count
    function updateSelectionCount() {
        const count = selectedStudentIds.length;
        $('#selection-count').text(count + ' <?php _e('selected', 'student-manager'); ?>');
        $('#selected-tab-count').text('(' + count + ')');
    }
    
    // Render selected students list
    let allStudentsData = [];
    function renderSelectedStudentsList() {
        if (selectedStudentIds.length === 0) {
            $('#selected-students-list').html('<p class="p-4 text-gray-500 text-center"><?php _e('No students selected yet.', 'student-manager'); ?></p>');
            return;
        }
        
        // If we already have the data, use it immediately
        if (allStudentsData.length > 0) {
            renderSelectedStudentsHtml();
            return;
        }
        
        // Fetch selected students data
        $.post(ajaxurl, {
            action: 'get_available_students',
            nonce: $('#student_selection_nonce').val()
        }, function(response) {
            if (response.success) {
                allStudentsData = response.data.students;
                renderSelectedStudentsHtml();
            } else {
                console.error('Failed to fetch students:', response);
            }
        }).fail(function(xhr, status, error) {
            console.error('AJAX error in renderSelectedStudentsList:', error);
        });
    }
    
    // Helper function to render selected students HTML
    function renderSelectedStudentsHtml() {
        const selectedStudents = allStudentsData.filter(s => selectedStudentIds.includes(parseInt(s.id)));
        
        // Escape for HTML
        const escapeHtml = (str) => {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        };
        
        let html = '';
        selectedStudents.forEach((student, index) => {
            try {
                const id = parseInt(student.id);
                
                // Get display name
                let displayName = student.full_name && student.full_name.trim() 
                    ? student.full_name.trim()
                    : ((student.last_name || '') + ' ' + (student.first_name || '')).trim()
                    || student.email 
                    || student.internal_code 
                    || 'N/A';
                
                displayName = escapeHtml(displayName);
                const email = student.email ? escapeHtml(student.email) : '';
                const internalCode = student.internal_code ? escapeHtml(student.internal_code) : '';
                
                // Add email to name if exists
                if (email) {
                    displayName += ' <span class="text-gray-500">- ' + email + '</span>';
                }
                
                html += '<label class="flex items-center p-3 hover:bg-red-50 border-b group">';
                html += '<input type="checkbox" class="student-checkbox mr-3" value="' + id + '" checked>';
                html += '<div class="flex-1">';
                html += '<div class="font-medium">' + displayName + '</div>';
                if (internalCode) {
                    html += '<div class="text-sm text-gray-500">' + internalCode + '</div>';
                }
                html += '</div>';
                html += '<span class="text-xs text-gray-400 group-hover:text-red-600"><?php _e('Click to remove', 'student-manager'); ?></span>';
                html += '</label>';
                
            } catch (e) {
                console.error('Error rendering selected student at index ' + index + ':', student, e);
            }
        });
        
        $('#selected-students-list').html(html);
        $('#all-count').text('(' + allStudentsData.length + ')');
    }
    
    // Search students
    $('#student-search-input').on('keyup', debounce(function() {
        const search = $(this).val();
        const yearLevel = $('#student-filter-year').val();
        const globalSeminarId = parseInt($('#seminar-id').val()) || 0;
        
        $.post(ajaxurl, {
            action: 'search_students',
            nonce: $('#student_selection_nonce').val(),
            search: search,
            year_level_id: yearLevel,
            global_seminar_id: globalSeminarId
        }, function(response) {
            if (response.success) {
                const participantIds = response.data.participant_ids || [];
                renderStudentsList(response.data.students, participantIds);
            }
        });
    }, 300));
    
    $('#student-filter-year').on('change', function() {
        $('#student-search-input').trigger('keyup');
    });
    
    // Debounce helper
    function debounce(func, wait) {
        let timeout;
        return function() {
            const context = this, args = arguments;
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(context, args), wait);
        };
    }
});
</script>

<style>
.student-tab-btn {
    transition: all 0.2s ease;
    cursor: pointer;
}

.student-tab-btn:focus {
    outline: none;
}

.tab-content {
    animation: fadeIn 0.2s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
</style>
