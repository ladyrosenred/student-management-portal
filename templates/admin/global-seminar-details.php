<?php
/**
 * Global Seminar Details & Participant Management
 */

if (!defined('ABSPATH')) {
    exit;
}

$seminar_id = isset($_GET['seminar_id']) ? intval($_GET['seminar_id']) : 0;

if (!$seminar_id) {
    wp_die(__('Invalid seminar ID.', 'student-manager'));
}

$global_seminars = Student_Manager_Global_Seminars::get_instance();
$seminar = $global_seminars->get_global_seminar($seminar_id);

if (!$seminar) {
    wp_die(__('Seminar not found.', 'student-manager'));
}

$participants = $global_seminars->get_seminar_participants($seminar_id);
?>

<div class="wrap">
    <div class="flex items-center mb-4">
        <a href="?page=student-manager-global-seminars" class="text-blue-600 hover:text-blue-800 mr-4">
            ← <?php _e('Back to Seminars', 'student-manager'); ?>
        </a>
        <h1 class="text-2xl font-bold"><?php echo esc_html($seminar->seminar_name); ?></h1>
    </div>
    
    <!-- Seminar Info Card -->
    <div class="bg-white shadow-sm rounded-lg border border-gray-200 mb-6 p-6">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div>
                <div class="text-sm text-gray-500"><?php _e('Period', 'student-manager'); ?></div>
                <div class="font-medium">
                    <?php echo esc_html(mysql2date(get_option('date_format'), $seminar->start_date)); ?>
                    <?php if (!empty($seminar->end_date) && $seminar->end_date !== $seminar->start_date): ?>
                        → <?php echo esc_html(mysql2date(get_option('date_format'), $seminar->end_date)); ?>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <div class="text-sm text-gray-500"><?php _e('Hours', 'student-manager'); ?></div>
                <div class="font-medium"><?php echo esc_html($seminar->hours); ?>h</div>
            </div>
            <div>
                <div class="text-sm text-gray-500"><?php _e('Students', 'student-manager'); ?></div>
                <div class="font-medium"><span id="total-participant-count"><?php echo esc_html($seminar->participant_count); ?></span> <?php _e('students', 'student-manager'); ?></div>
            </div>
            <div>
                <div class="text-sm text-gray-500"><?php _e('Assignment Type', 'student-manager'); ?></div>
                <div class="font-medium">
                    <?php
                    switch ($seminar->assignment_type) {
                        case 'all':
                            echo '🌍 ' . __('All Students', 'student-manager');
                            break;
                        case 'year_levels':
                            echo '🎓 ';
                            if (!empty($seminar->year_levels)) {
                                $names = array_map(function($yl) { return $yl->name; }, $seminar->year_levels);
                                echo esc_html(implode(', ', $names));
                            }
                            break;
                        case 'manual':
                            echo '👥 ' . __('Manual Selection', 'student-manager');
                            break;
                    }
                    ?>
                </div>
            </div>
        </div>
        
        <?php if (!empty($seminar->description)): ?>
            <div class="mt-4 pt-4 border-t">
                <div class="text-sm text-gray-500"><?php _e('Description', 'student-manager'); ?></div>
                <div class="mt-1"><?php echo esc_html($seminar->description); ?></div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Participants Table -->
    <div class="bg-white shadow-sm rounded-lg border border-gray-200">
        <div class="px-6 py-4 border-b border-gray-200">
            <div class="flex justify-between items-center mb-2">
                <h3 class="text-lg font-medium text-gray-900"><?php _e('Participants', 'student-manager'); ?></h3>
                <div class="flex gap-2">
                    <button type="button" id="bulk-participated-yes" class="px-4 py-2 bg-green-600 text-white text-sm rounded-md hover:bg-green-700 disabled:opacity-50 flex items-center gap-1" disabled title="<?php _e('Mark selected students as participated', 'student-manager'); ?>">
                        ✓ <?php _e('Selected: Mark as Participated', 'student-manager'); ?>
                    </button>
                    <button type="button" id="bulk-participated-no" class="px-4 py-2 bg-red-600 text-white text-sm rounded-md hover:bg-red-700 disabled:opacity-50 flex items-center gap-1" disabled title="<?php _e('Mark selected students as NOT participated', 'student-manager'); ?>">
                        ✗ <?php _e('Selected: Mark as Not Participated', 'student-manager'); ?>
                    </button>
                </div>
            </div>
            <p class="text-xs text-gray-500 text-right">
                <?php _e('Tip: Select students below using checkboxes, then use these buttons for bulk actions', 'student-manager'); ?>
            </p>
        </div>
        
        <div class="p-6">
            <!-- Filters -->
            <div class="mb-4 flex gap-4">
                <label class="flex items-center">
                    <input type="checkbox" id="select-all-students" class="mr-2">
                    <span class="text-sm font-medium"><?php _e('Select All', 'student-manager'); ?></span>
                </label>
                <input type="text" id="participant-search" placeholder="<?php _e('Search participants...', 'student-manager'); ?>" 
                       class="flex-1 px-3 py-2 border border-gray-300 rounded-md text-sm">
                <select id="filter-participated" class="px-3 py-2 border border-gray-300 rounded-md text-sm">
                    <option value=""><?php _e('All', 'student-manager'); ?></option>
                    <option value="1"><?php _e('Participated', 'student-manager'); ?></option>
                    <option value="0"><?php _e('Not Participated', 'student-manager'); ?></option>
                </select>
            </div>
            
            <!-- Participants Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200" id="participants-table">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-3 text-left">
                                <input type="checkbox" id="table-select-all">
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <?php _e('Name', 'student-manager'); ?>
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <?php _e('Code', 'student-manager'); ?>
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <?php _e('Year Level', 'student-manager'); ?>
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <?php _e('Participated', 'student-manager'); ?>
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <?php _e('Certificate', 'student-manager'); ?>
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <?php _e('Note', 'student-manager'); ?>
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                <?php _e('Actions', 'student-manager'); ?>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($participants)): ?>
                            <tr>
                                <td colspan="8" class="px-6 py-8 text-center text-gray-500">
                                    <?php _e('No participants found.', 'student-manager'); ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($participants as $participant): ?>
                                <tr class="participant-row hover:bg-gray-50" 
                                    data-student-id="<?php echo esc_attr($participant->student_id); ?>"
                                    data-seminar-id="<?php echo esc_attr($participant->id); ?>"
                                    data-participated="<?php echo esc_attr($participant->participated); ?>">
                                    <td class="px-3 py-4">
                                        <input type="checkbox" class="participant-checkbox" 
                                               value="<?php echo esc_attr($participant->student_id); ?>">
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php 
                                        // Priority: full_name > last_name + first_name > email > internal_code > N/A
                                        $display_name = '';
                                        
                                        if (!empty($participant->full_name)) {
                                            $display_name = $participant->full_name;
                                        } else {
                                            $combined_name = trim(($participant->last_name ?? '') . ' ' . ($participant->first_name ?? ''));
                                            if (!empty($combined_name)) {
                                                $display_name = $combined_name;
                                            } elseif (!empty($participant->email)) {
                                                $display_name = $participant->email;
                                            } elseif (!empty($participant->internal_code)) {
                                                $display_name = $participant->internal_code;
                                            } else {
                                                $display_name = 'N/A';
                                            }
                                        }
                                        
                                        if (!empty($participant->email)) {
                                            echo '<div class="text-sm font-medium text-gray-900">' . esc_html($display_name) . ' <span class="text-gray-500">- ' . esc_html($participant->email) . '</span></div>';
                                        } else {
                                            echo '<div class="text-sm font-medium text-gray-900">' . esc_html($display_name) . '</div>';
                                        }
                                        ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo esc_html($participant->internal_code); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <?php if (!empty($participant->year_level_name)): ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                <?php echo esc_html($participant->year_level_name); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <label class="inline-flex items-center cursor-pointer participated-toggle">
                                            <input type="checkbox" class="participated-checkbox mr-2" 
                                                   data-id="<?php echo esc_attr($participant->id); ?>"
                                                   <?php checked($participant->participated, 1); ?>>
                                            <span class="participated-status">
                                                <?php if ($participant->participated): ?>
                                                    <span class="text-green-600 font-medium">✓ <?php _e('Yes', 'student-manager'); ?></span>
                                                <?php else: ?>
                                                    <span class="text-red-600 font-medium">✗ <?php _e('No', 'student-manager'); ?></span>
                                                <?php endif; ?>
                                            </span>
                                        </label>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2">
                                            <input type="text" class="certificate-field px-2 py-1 border border-gray-300 rounded text-sm w-full" 
                                                   data-id="<?php echo esc_attr($participant->id); ?>"
                                                   value="<?php echo esc_attr($participant->certificate); ?>"
                                                   placeholder="<?php _e('Certificate ID...', 'student-manager'); ?>">
                                            <button type="button" class="save-certificate-btn text-blue-600 hover:text-blue-800 hidden" 
                                                    data-id="<?php echo esc_attr($participant->id); ?>">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2">
                                            <input type="text" class="note-field px-2 py-1 border border-gray-300 rounded text-sm w-full" 
                                                   data-id="<?php echo esc_attr($participant->id); ?>"
                                                   value="<?php echo esc_attr($participant->note); ?>"
                                                   placeholder="<?php _e('Note...', 'student-manager'); ?>">
                                            <button type="button" class="save-note-btn text-blue-600 hover:text-blue-800 hidden" 
                                                    data-id="<?php echo esc_attr($participant->id); ?>">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <?php
                                        // Get display name for confirmation dialog (same logic as above)
                                        $remove_display_name = '';
                                        if (!empty($participant->full_name)) {
                                            $remove_display_name = $participant->full_name;
                                        } else {
                                            $combined_name = trim(($participant->last_name ?? '') . ' ' . ($participant->first_name ?? ''));
                                            $remove_display_name = !empty($combined_name) ? $combined_name : ($participant->email ?: $participant->internal_code ?: 'N/A');
                                        }
                                        ?>
                                        <button type="button" class="remove-participant-btn text-red-600 hover:text-red-900" 
                                                data-id="<?php echo esc_attr($participant->id); ?>"
                                                data-student-name="<?php echo esc_attr($remove_display_name); ?>"
                                                title="<?php _e('Remove from seminar', 'student-manager'); ?>">
                                            <svg class="w-5 h-5 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                            </svg>
                                            <?php _e('Remove', 'student-manager'); ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="mt-4 text-sm text-gray-600">
                <span id="selected-participants-count">0</span> <?php _e('participants selected', 'student-manager'); ?>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    const seminarId = <?php echo intval($seminar_id); ?>;
    let selectedParticipants = [];
    
    // Select all checkbox
    $('#select-all-students, #table-select-all').on('change', function() {
        const isChecked = $(this).is(':checked');
        $('.participant-checkbox:visible').prop('checked', isChecked);
        updateSelectedParticipants();
    });
    
    // Individual checkbox
    $(document).on('change', '.participant-checkbox', function() {
        updateSelectedParticipants();
    });
    
    // Update selected participants
    function updateSelectedParticipants() {
        selectedParticipants = [];
        $('.participant-checkbox:checked').each(function() {
            selectedParticipants.push(parseInt($(this).val()));
        });
        
        $('#selected-participants-count').text(selectedParticipants.length);
        $('#bulk-participated-yes, #bulk-participated-no').prop('disabled', selectedParticipants.length === 0);
    }
    
    // Bulk participated - Yes
    $('#bulk-participated-yes').on('click', function() {
        if (selectedParticipants.length === 0) return;
        
        if (!confirm('<?php _e('Mark selected students as participated?', 'student-manager'); ?>')) {
            return;
        }
        
        updateBulkParticipated(1);
    });
    
    // Bulk participated - No
    $('#bulk-participated-no').on('click', function() {
        if (selectedParticipants.length === 0) return;
        
        if (!confirm('<?php _e('Mark selected students as NOT participated?', 'student-manager'); ?>')) {
            return;
        }
        
        updateBulkParticipated(0);
    });
    
    // Update bulk participated
    function updateBulkParticipated(participated) {
        $.post(ajaxurl, {
            action: 'bulk_update_participated',
            nonce: '<?php echo wp_create_nonce('student_manager_nonce'); ?>',
            global_id: seminarId,
            student_ids: selectedParticipants,
            participated: participated
        }, function(response) {
            if (response.success) {
                showNotification(response.data.message, 'success');
                location.reload();
            } else {
                showNotification(response.data.message, 'error');
            }
        });
    }
    
    // Individual participated checkbox toggle
    $(document).on('change', '.participated-checkbox', function() {
        const id = $(this).data('id');
        const participated = $(this).is(':checked') ? 1 : 0;
        
        updateField(id, 'participated', participated, $(this));
    });
    
    // Certificate field blur
    $(document).on('blur', '.certificate-field', function() {
        const id = $(this).data('id');
        const value = $(this).val();
        const originalValue = $(this).attr('data-original') || '';
        
        if (value !== originalValue) {
            $(this).siblings('.save-certificate-btn').removeClass('hidden');
        }
    });
    
    // Save certificate button
    $(document).on('click', '.save-certificate-btn', function() {
        const id = $(this).data('id');
        const field = $(this).siblings('.certificate-field');
        const value = field.val();
        
        updateField(id, 'certificate', value, $(this));
    });
    
    // Note field blur
    $(document).on('blur', '.note-field', function() {
        const id = $(this).data('id');
        const value = $(this).val();
        const originalValue = $(this).attr('data-original') || '';
        
        if (value !== originalValue) {
            $(this).siblings('.save-note-btn').removeClass('hidden');
        }
    });
    
    // Save note button
    $(document).on('click', '.save-note-btn', function() {
        const id = $(this).data('id');
        const field = $(this).siblings('.note-field');
        const value = field.val();
        
        updateField(id, 'note', value, $(this));
    });
    
    // Remove participant button
    $(document).on('click', '.remove-participant-btn', function() {
        const id = $(this).data('id');
        const studentName = $(this).data('student-name');
        const $row = $(this).closest('tr');
        
        if (!confirm('<?php _e('Remove', 'student-manager'); ?> ' + studentName + ' <?php _e('from this seminar?', 'student-manager'); ?>\n\n<?php _e('This will delete their seminar record. This action cannot be undone.', 'student-manager'); ?>')) {
            return;
        }
        
        $.post(ajaxurl, {
            action: 'remove_seminar_participant',
            nonce: '<?php echo wp_create_nonce('student_manager_nonce'); ?>',
            student_seminar_id: id
        }, function(response) {
            if (response.success) {
                // Fade out and remove the row
                $row.fadeOut(400, function() {
                    $(this).remove();
                    
                    // Update total participant count
                    const totalCount = parseInt($('#total-participant-count').text()) || 0;
                    if (totalCount > 0) {
                        $('#total-participant-count').text(totalCount - 1);
                    }
                    
                    // Recalculate selected participants count (checkboxes)
                    updateSelectedParticipants();                    
                    // Show empty message if no participants left
                    if ($('.participant-row').length === 0) {
                        $('tbody').html('<tr><td colspan="8" class="px-6 py-8 text-center text-gray-500"><?php _e('No participants found.', 'student-manager'); ?></td></tr>');
                    }
                });
                
                showNotification(response.data.message, 'success');
            } else {
                showNotification(response.data.message, 'error');
            }
        }).fail(function() {
            showNotification('<?php _e('Error removing participant. Please try again.', 'student-manager'); ?>', 'error');
        });
    });
    
    // Update field via AJAX
    function updateField(studentSeminarId, field, value, $element) {
        $.post(ajaxurl, {
            action: 'update_seminar_field',
            nonce: '<?php echo wp_create_nonce('student_manager_nonce'); ?>',
            student_seminar_id: studentSeminarId,
            field: field,
            value: value
        }, function(response) {
            if (response.success) {
                // Visual feedback
                const $row = $element.closest('tr');
                $row.addClass('bg-green-50');
                setTimeout(() => $row.removeClass('bg-green-50'), 1000);
                
                // Hide save button
                $element.siblings('.save-certificate-btn, .save-note-btn').addClass('hidden');
                
                // Update participated status display
                if (field === 'participated') {
                    const $status = $element.closest('td').find('.participated-status');
                    if (value == 1) {
                        $status.html('<span class="text-green-600 font-medium">✓ <?php _e('Yes', 'student-manager'); ?></span>');
                    } else {
                        $status.html('<span class="text-red-600 font-medium">✗ <?php _e('No', 'student-manager'); ?></span>');
                    }
                }
                
                showNotification('<?php _e('Updated successfully', 'student-manager'); ?>', 'success');
            } else {
                showNotification(response.data.message, 'error');
            }
        });
    }
    
    // Show notification
    function showNotification(message, type) {
        const bgColor = type === 'success' ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700';
        const $notification = $(`
            <div class="fixed top-4 right-4 ${bgColor} border px-4 py-3 rounded shadow-lg z-50" role="alert">
                <span>${message}</span>
            </div>
        `);
        
        $('body').append($notification);
        setTimeout(() => $notification.fadeOut(() => $notification.remove()), 3000);
    }
    
    // Combined filter function
    function applyFilters() {
        const search = $('#participant-search').val().toLowerCase();
        const participated = $('#filter-participated').val();
        
        $('.participant-row').each(function() {
            const rowParticipated = $(this).data('participated');
            const text = $(this).text().toLowerCase();
            
            let showRow = true;
            
            // Check participated filter
            if (participated !== '' && participated != rowParticipated) {
                showRow = false;
            }
            
            // Check search filter
            if (search !== '' && text.indexOf(search) === -1) {
                showRow = false;
            }
            
            $(this).toggle(showRow);
        });
    }
    
    // Apply filters on search input (with debounce)
    $('#participant-search').on('keyup', debounce(applyFilters, 300));
    
    // Apply filters on participated dropdown change
    $('#filter-participated').on('change', applyFilters);
    
    // Debounce helper
    function debounce(func, wait) {
        let timeout;
        return function() {
            const context = this, args = arguments;
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(context, args), wait);
        };
    }
    
    // Store original values for comparison
    $('.certificate-field, .note-field').each(function() {
        $(this).attr('data-original', $(this).val());
    });
});
</script>

<style>
.participant-row.bg-green-50 {
    transition: background-color 1s ease;
}
</style>
