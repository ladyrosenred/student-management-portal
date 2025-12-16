<div class="wrap" style="max-width: none;">
    <h1><?php _e('Schedule Editor', 'student-manager'); ?></h1>
    
    <!-- Schedule List -->
    <div class="card" style="max-width: 1200px; margin-bottom: 20px;">
        <h2><?php _e('Existing Schedules', 'student-manager'); ?></h2>
        <?php if (empty($schedules)): ?>
            <p><?php _e('No schedules created yet.', 'student-manager'); ?></p>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Title', 'student-manager'); ?></th>
                        <th><?php _e('Year Level', 'student-manager'); ?></th>
                        <th><?php _e('Status', 'student-manager'); ?></th>
                        <th><?php _e('Shortcode', 'student-manager'); ?></th>
                        <th><?php _e('Created', 'student-manager'); ?></th>
                        <th><?php _e('Actions', 'student-manager'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($schedules as $schedule): ?>
                        <tr>
                            <td>
                                <strong><?php echo esc_html($schedule->title); ?></strong>
                                <?php if ($schedule->description): ?>
                                    <br><small class="description"><?php echo esc_html($schedule->description); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($schedule->year_level_name): ?>
                                    <span class="badge"><?php echo esc_html($schedule->year_level_name); ?></span>
                                <?php else: ?>
                                    <em><?php _e('All Year Levels', 'student-manager'); ?></em>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($schedule->is_active): ?>
                                    <span class="dashicons dashicons-yes-alt" style="color: #46b450;" title="<?php _e('Active', 'student-manager'); ?>"></span>
                                <?php else: ?>
                                    <span class="dashicons dashicons-dismiss" style="color: #dc3232;" title="<?php _e('Inactive', 'student-manager'); ?>"></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="shortcode-container">
                                    <code class="shortcode-text">[student_schedule schedule_id="<?php echo esc_attr($schedule->id); ?>"]</code>
                                    <button type="button" class="button button-small copy-shortcode" 
                                            data-shortcode='[student_schedule schedule_id="<?php echo esc_attr($schedule->id); ?>"]'
                                            title="<?php _e('Copy shortcode', 'student-manager'); ?>">
                                        <span class="dashicons dashicons-admin-page"></span>
                                    </button>
                                </div>
                            </td>
                            <td><?php echo date_i18n(get_option('date_format'), strtotime($schedule->created_at)); ?></td>
                            <td>
                                <button type="button" class="button button-small edit-schedule" 
                                        data-id="<?php echo esc_attr($schedule->id); ?>">
                                    <?php _e('Edit', 'student-manager'); ?>
                                </button>
                                <button type="button" class="button button-small button-link-delete delete-schedule" 
                                        data-id="<?php echo esc_attr($schedule->id); ?>">
                                    <?php _e('Delete', 'student-manager'); ?>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                </table>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 20px;">
            <button type="button" id="create-new-schedule" class="button button-primary">
                <?php _e('Create New Schedule', 'student-manager'); ?>
            </button>
        </div>
    </div>
    
    <!-- Schedule Editor Modal -->
    <div id="schedule-editor-modal" class="schedule-modal" style="display: none;">
        <div class="schedule-modal-content">
            <div class="schedule-modal-header">
                <h2 id="modal-title"><?php _e('Create New Schedule', 'student-manager'); ?></h2>
                <span class="schedule-modal-close">&times;</span>
            </div>
            
            <div class="schedule-modal-body">
                <!-- Schedule Settings -->
                <div class="schedule-settings">
                    <div class="schedule-form-row">
                        <div class="schedule-form-group">
                            <label for="schedule-title"><?php _e('Schedule Title', 'student-manager'); ?> <span style="color: red;">*</span></label>
                            <input type="text" id="schedule-title" placeholder="<?php _e('e.g., Weekly Schedule, Exam Schedule', 'student-manager'); ?>">
                        </div>
                        <div class="schedule-form-group">
                            <label for="schedule-header-color"><?php _e('Header Color', 'student-manager'); ?></label>
                            <div class="color-picker-container">
                                <input type="color" id="schedule-header-color" value="#3B82F6">
                                <span class="color-preview" id="color-preview">#3B82F6</span>
                            </div>
                            <small><?php _e('Choose the color for the schedule header', 'student-manager'); ?></small>
                        </div>
                    </div>
                    
                    <div class="schedule-form-row">
                        <div class="schedule-form-group">
                            <label for="schedule-year-level"><?php _e('Year Level', 'student-manager'); ?></label>
                            <select id="schedule-year-level">
                                <option value=""><?php _e('All Year Levels', 'student-manager'); ?></option>
                                <?php foreach ($year_levels as $year_level): ?>
                                    <option value="<?php echo esc_attr($year_level->id); ?>">
                                        <?php echo esc_html($year_level->name . ' (' . $year_level->code . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="schedule-form-group">
                            <label for="schedule-active"><?php _e('Active Schedule', 'student-manager'); ?></label>
                            <input type="checkbox" id="schedule-active" checked>
                            <small><?php _e('Uncheck to disable this schedule', 'student-manager'); ?></small>
                        </div>
                    </div>
                    
                    <div class="schedule-form-row">
                        <div class="schedule-form-group full-width">
                            <label for="schedule-description"><?php _e('Description', 'student-manager'); ?></label>
                            <textarea id="schedule-description" rows="2" placeholder="<?php _e('Optional description for this schedule', 'student-manager'); ?>"></textarea>
                        </div>
                    </div>
                    
                    <div class="schedule-form-row">
                        <div class="schedule-form-group full-width">
                            <label for="schedule-columns"><?php _e('Column Names', 'student-manager'); ?> <span style="color: red;">*</span></label>
                            <input type="text" id="schedule-columns" placeholder="<?php _e('Time, Monday, Tuesday, Wednesday, Thursday, Friday', 'student-manager'); ?>">
                            <small><?php _e('Enter column names separated by commas', 'student-manager'); ?></small>
                        </div>
                    </div>
                    
                </div>
                
                <!-- Schedule Preview/Editor -->
                <div id="schedule-preview" style="display: none;">
                    <h3><?php _e('Schedule Content', 'student-manager'); ?></h3>
                    <div id="schedule-table-container">
                        <!-- Dynamic table will be inserted here -->
                    </div>
                    <div class="schedule-actions">
                        <button type="button" id="add-schedule-row" class="button">
                            <?php _e('Add Row', 'student-manager'); ?>
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="schedule-modal-footer">
                <button type="button" id="save-schedule" class="button button-primary">
                    <?php _e('Save Schedule', 'student-manager'); ?>
                </button>
                <button type="button" class="button schedule-modal-close">
                    <?php _e('Cancel', 'student-manager'); ?>
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.badge {
    background: #0073aa;
    color: white;
    padding: 2px 8px;
    border-radius: 3px;
    font-size: 11px;
    font-weight: bold;
}

/* Modal Styles */
.schedule-modal {
    position: fixed;
    z-index: 100000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.schedule-modal-content {
    background-color: #fefefe;
    margin: 2% auto;
    border-radius: 8px;
    width: 95%;
    max-width: 1200px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
}

.schedule-modal-header {
    padding: 20px 30px;
    background: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
    border-radius: 8px 8px 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.schedule-modal-header h2 {
    margin: 0;
    color: #333;
}

.schedule-modal-close {
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    color: #aaa;
    line-height: 1;
}

.schedule-modal-close:hover {
    color: #000;
}

.schedule-modal-body {
    padding: 30px;
}

.schedule-modal-footer {
    padding: 20px 30px;
    background: #f8f9fa;
    border-top: 1px solid #dee2e6;
    border-radius: 0 0 8px 8px;
    text-align: right;
}

.schedule-modal-footer .button {
    margin-left: 10px;
}

/* Form Styles */
.schedule-settings {
    background: #f9f9f9;
    padding: 20px;
    border-radius: 6px;
    margin-bottom: 30px;
}

.schedule-form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
}

.schedule-form-group {
    flex: 1;
}

.schedule-form-group.full-width {
    flex: 100%;
}

.schedule-form-group label {
    display: block;
    font-weight: 600;
    margin-bottom: 8px;
    color: #333;
}

.schedule-form-group input,
.schedule-form-group select,
.schedule-form-group textarea {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.schedule-form-group small {
    display: block;
    margin-top: 5px;
    color: #666;
    font-size: 12px;
}

/* Shortcode Container Styles */
.shortcode-container {
    display: flex;
    align-items: center;
    gap: 8px;
}

.shortcode-text {
    background: #f1f1f1;
    padding: 4px 8px;
    border-radius: 3px;
    font-size: 12px;
    font-family: monospace;
    color: #333;
    border: 1px solid #ddd;
    max-width: 200px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.copy-shortcode {
    padding: 4px 6px !important;
    min-height: auto !important;
    line-height: 1 !important;
}

.copy-shortcode .dashicons {
    font-size: 14px;
    width: 14px;
    height: 14px;
}

/* Color Picker Styles */
.color-picker-container {
    display: flex;
    align-items: center;
    gap: 10px;
}

#schedule-header-color {
    width: 50px;
    height: 35px;
    border: 1px solid #ddd;
    border-radius: 4px;
    cursor: pointer;
}

.color-preview {
    background: #f1f1f1;
    padding: 6px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-family: monospace;
    font-size: 12px;
    color: #333;
    min-width: 70px;
    text-align: center;
}

/* Schedule Table Styles */
.schedule-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 20px;
    background: white;
    border-radius: 6px;
    overflow: hidden;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.schedule-table th {
    background: #0073aa;
    color: white;
    padding: 12px;
    text-align: left;
    font-weight: 600;
}

.schedule-table td {
    padding: 8px 12px;
    border-bottom: 1px solid #eee;
    position: relative;
}

.schedule-table tr:hover {
    background: #f8f9fa;
}

.schedule-table input {
    width: 100%;
    border: 1px solid transparent;
    padding: 4px 8px;
    background: transparent;
}

.schedule-table input:focus {
    border-color: #0073aa;
    background: white;
    outline: none;
}

.schedule-row-actions {
    position: absolute;
    right: 5px;
    top: 50%;
    transform: translateY(-50%);
    opacity: 0;
    transition: opacity 0.2s;
}

.schedule-table tr:hover .schedule-row-actions {
    opacity: 1;
}

.schedule-actions {
    text-align: center;
    margin-top: 20px;
}

.row-handle {
    cursor: move;
    color: #666;
    margin-right: 5px;
}

.delete-row {
    color: #dc3232;
    cursor: pointer;
    margin-left: 5px;
}

.delete-row:hover {
    color: #a00;
}
</style>

<?php wp_nonce_field('student_manager_nonce', 'schedule_nonce'); ?>

<script>
jQuery(document).ready(function($) {
    let currentScheduleId = null;
    let scheduleColumns = [];
    
    // Open modal for new schedule
    $('#create-new-schedule').on('click', function() {
        currentScheduleId = null;
        resetModal();
        $('#modal-title').text('<?php _e('Create New Schedule', 'student-manager'); ?>');
        $('#schedule-editor-modal').show();
    });
    
    // Open modal for editing schedule
    $('.edit-schedule').on('click', function() {
        currentScheduleId = $(this).data('id');
        loadScheduleData(currentScheduleId);
        $('#modal-title').text('<?php _e('Edit Schedule', 'student-manager'); ?>');
        $('#schedule-editor-modal').show();
    });
    
    // Close modal
    $('.schedule-modal-close').on('click', function() {
        $('#schedule-editor-modal').hide();
    });
    
    // Close modal when clicking outside
    $(window).on('click', function(e) {
        if (e.target.id === 'schedule-editor-modal') {
            $('#schedule-editor-modal').hide();
        }
    });
    
    // Generate table preview when columns change
    $('#schedule-columns').on('input', function() {
        generateTablePreview();
    });
    
    // Add new row
    $(document).on('click', '#add-schedule-row', function() {
        addScheduleRow();
    });
    
    // Delete row
    $(document).on('click', '.delete-row', function() {
        $(this).closest('tr').remove();
    });
    
    // Save schedule
    $('#save-schedule').on('click', function() {
        saveSchedule();
    });
    
    // Delete schedule
    $('.delete-schedule').on('click', function() {
        if (confirm('<?php _e('Are you sure you want to delete this schedule?', 'student-manager'); ?>')) {
            deleteSchedule($(this).data('id'));
        }
    });
    
    // Copy shortcode
    $('.copy-shortcode').on('click', function() {
        const shortcode = $(this).data('shortcode');
        const button = $(this);
        
        // Create temporary textarea to copy text
        const textarea = $('<textarea>');
        $('body').append(textarea);
        textarea.val(shortcode).select();
        document.execCommand('copy');
        textarea.remove();
        
        // Show feedback
        const originalIcon = button.find('.dashicons');
        originalIcon.removeClass('dashicons-admin-page').addClass('dashicons-yes');
        button.css('color', '#46b450');
        
        setTimeout(function() {
            originalIcon.removeClass('dashicons-yes').addClass('dashicons-admin-page');
            button.css('color', '');
        }, 2000);
    });
    
    // Color picker change handler
    $('#schedule-header-color').on('change', function() {
        $('#color-preview').text($(this).val().toUpperCase());
    });
    
    function resetModal() {
        $('#schedule-title').val('');
        $('#schedule-description').val('');
        $('#schedule-year-level').val('');
        $('#schedule-columns').val('');
        $('#schedule-header-color').val('#3B82F6');
        $('#color-preview').text('#3B82F6');
        $('#schedule-active').prop('checked', true);
        $('#schedule-preview').hide();
        $('#schedule-table-container').empty();
        scheduleColumns = [];
    }
    
    function generateTablePreview() {
        const columnsText = $('#schedule-columns').val().trim();
        if (!columnsText) {
            $('#schedule-preview').hide();
            return;
        }
        
        scheduleColumns = columnsText.split(',').map(col => col.trim()).filter(col => col);
        if (scheduleColumns.length === 0) {
            $('#schedule-preview').hide();
            return;
        }
        
        let tableHtml = '<table class="schedule-table" id="schedule-data-table">';
        tableHtml += '<thead><tr>';
        tableHtml += '<th style="width: 30px;"></th>'; // For drag handle
        scheduleColumns.forEach(col => {
            tableHtml += '<th>' + escapeHtml(col) + '</th>';
        });
        tableHtml += '<th style="width: 60px;"><?php _e('Actions', 'student-manager'); ?></th>';
        tableHtml += '</tr></thead>';
        tableHtml += '<tbody id="schedule-table-body">';
        tableHtml += '</tbody>';
        tableHtml += '</table>';
        
        $('#schedule-table-container').html(tableHtml);
        $('#schedule-preview').show();
        
        // Add initial row if creating new schedule
        if (!currentScheduleId) {
            addScheduleRow();
        }
    }
    
    function addScheduleRow(rowData = null) {
        let rowHtml = '<tr>';
        rowHtml += '<td><span class="row-handle dashicons dashicons-menu"></span></td>';
        
        scheduleColumns.forEach((col, index) => {
            const value = rowData && rowData[index] ? rowData[index] : '';
            rowHtml += '<td><input type="text" value="' + escapeHtml(value) + '" placeholder="' + escapeHtml(col) + '"></td>';
        });
        
        rowHtml += '<td class="schedule-row-actions">';
        rowHtml += '<span class="delete-row dashicons dashicons-trash" title="<?php _e('Delete Row', 'student-manager'); ?>"></span>';
        rowHtml += '</td>';
        rowHtml += '</tr>';
        
        $('#schedule-table-body').append(rowHtml);
    }
    
    function loadScheduleData(scheduleId) {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'sm_get_schedule',
                nonce: $('#schedule_nonce').val(),
                schedule_id: scheduleId
            },
            success: function(response) {
                if (response.success) {
                    const schedule = response.data.schedule;
                    const rows = response.data.rows;
                    
                    $('#schedule-title').val(schedule.title);
                    $('#schedule-description').val(schedule.description || '');
                    $('#schedule-year-level').val(schedule.year_level_id || '');
                    $('#schedule-header-color').val(schedule.header_color || '#3B82F6');
                    $('#color-preview').text((schedule.header_color || '#3B82F6').toUpperCase());
                    $('#schedule-active').prop('checked', schedule.is_active == '1');
                    
                    const columns = JSON.parse(schedule.columns_config);
                    $('#schedule-columns').val(columns.join(', '));
                    
                    generateTablePreview();
                    
                    // Load existing rows
                    rows.forEach(row => {
                        const rowData = JSON.parse(row.row_data);
                        addScheduleRow(rowData);
                    });
                } else {
                    alert(response.data.message || '<?php _e('Error loading schedule data.', 'student-manager'); ?>');
                }
            }
        });
    }
    
    function saveSchedule() {
        const title = $('#schedule-title').val().trim();
        const columns = $('#schedule-columns').val().trim();
        
        if (!title || !columns) {
            alert('<?php _e('Please fill in the required fields.', 'student-manager'); ?>');
            return;
        }
        
        // Collect row data
        const rows = [];
        $('#schedule-table-body tr').each(function() {
            const rowData = [];
            $(this).find('input').each(function() {
                rowData.push($(this).val());
            });
            if (rowData.some(cell => cell.trim())) {
                rows.push(rowData);
            }
        });
        
        // Parse columns from input
        const columnsArray = columns.split(',').map(col => col.trim()).filter(col => col);
        
        const scheduleData = {
            action: 'sm_save_schedule',
            nonce: $('#schedule_nonce').val(),
            schedule_id: currentScheduleId,
            title: title,
            description: $('#schedule-description').val(),
            year_level_id: $('#schedule-year-level').val() || null,
            columns: columnsArray,
            header_color: $('#schedule-header-color').val(),
            is_active: $('#schedule-active').is(':checked') ? 1 : 0,
            rows: rows
        };
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: scheduleData,
            beforeSend: function() {
                $('#save-schedule').prop('disabled', true);
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert(response.data.message || '<?php _e('Error saving schedule.', 'student-manager'); ?>');
                }
            },
            complete: function() {
                $('#save-schedule').prop('disabled', false);
            }
        });
    }
    
    function deleteSchedule(scheduleId) {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'sm_delete_schedule',
                nonce: $('#schedule_nonce').val(),
                schedule_id: scheduleId
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert(response.data.message || '<?php _e('Error deleting schedule.', 'student-manager'); ?>');
                }
            }
        });
    }
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});
</script>
