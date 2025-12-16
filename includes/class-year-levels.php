<?php
/**
 * Student Manager Year Levels
 * 
 * Handles year/grade level management for students and documents
 * 
 * @package StudentManager
 * @version 1.3.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_Year_Levels {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'), 15);
        add_action('wp_ajax_save_year_level', array($this, 'ajax_save_year_level'));
        add_action('wp_ajax_delete_year_level', array($this, 'ajax_delete_year_level'));
    }
    
    /**
     * Add admin menu for year levels
     */
    public function add_admin_menu() {
        if (!Student_Manager_Capabilities::current_user_can_view_reports()) {
            return;
        }
        
        add_submenu_page(
            'student-manager',
            __('Year Levels', 'student-manager'),
            __('Year Levels', 'student-manager'),
            'manage_students',
            'student-year-levels',
            array($this, 'year_levels_page')
        );
    }
    
    /**
     * Year levels management page
     */
    public function year_levels_page() {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_year_levels';
        
        $year_levels = $wpdb->get_results("SELECT * FROM $table WHERE deleted_at IS NULL ORDER BY sort_order ASC, name ASC");
        ?>
        <div class="wrap" style="max-width: none;">
            <h1><?php _e('Year Levels Management', 'student-manager'); ?></h1>
            
            <div class="card" style="max-width: 1200px;">
                <h2><?php _e('Add New Year Level', 'student-manager'); ?></h2>
                <form id="year-level-form">
                    <?php wp_nonce_field('student_manager_nonce', 'nonce'); ?>
                    <input type="hidden" id="year-level-id" name="id" value="">
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; padding: 20px;">
                        <!-- Left Column -->
                        <div>
                            <div style="margin-bottom: 20px;">
                                <label for="year-level-name" style="display: block; font-weight: 600; margin-bottom: 8px;">
                                    <?php _e('Name', 'student-manager'); ?> <span style="color: red;">*</span>
                                </label>
                                <input type="text" id="year-level-name" name="name" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
                                <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php _e('e.g., "1st Year", "2nd Year", "Final Year"', 'student-manager'); ?></p>
                            </div>
                            
                            <div style="margin-bottom: 20px;">
                                <label for="year-level-code" style="display: block; font-weight: 600; margin-bottom: 8px;">
                                    <?php _e('Code', 'student-manager'); ?> <span style="color: red;">*</span>
                                </label>
                                <input type="text" id="year-level-code" name="code" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
                                <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php _e('Short code, e.g., "Y1", "Y2", "FINAL"', 'student-manager'); ?></p>
                            </div>
                        </div>
                        
                        <!-- Right Column -->
                        <div>
                            <div style="margin-bottom: 20px;">
                                <label for="year-level-description" style="display: block; font-weight: 600; margin-bottom: 8px;">
                                    <?php _e('Description', 'student-manager'); ?>
                                </label>
                                <textarea id="year-level-description" name="description" rows="4" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; resize: vertical;"></textarea>
                                <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php _e('Optional description for this year level', 'student-manager'); ?></p>
                            </div>
                            
                            <div style="margin-bottom: 20px;">
                                <label for="year-level-sort-order" style="display: block; font-weight: 600; margin-bottom: 8px;">
                                    <?php _e('Sort Order', 'student-manager'); ?>
                                </label>
                                <input type="number" id="year-level-sort-order" name="sort_order" value="0" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                                <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php _e('Lower numbers appear first in lists', 'student-manager'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div style="padding: 20px; border-top: 1px solid #eee; background: #f9f9f9;">
                        <button type="submit" class="button button-primary" style="padding: 10px 20px; font-size: 14px;">
                            <?php _e('Save Year Level', 'student-manager'); ?>
                        </button>
                        <button type="button" id="cancel-edit" class="button" style="display:none; margin-left: 10px; padding: 10px 20px; font-size: 14px;">
                            <?php _e('Cancel', 'student-manager'); ?>
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="card" style="max-width: 1200px; margin-top: 20px;">
                <h2><?php _e('Existing Year Levels', 'student-manager'); ?></h2>
                <?php if (empty($year_levels)): ?>
                    <p><?php _e('No year levels created yet.', 'student-manager'); ?></p>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="wp-list-table widefat fixed striped" style="min-width: 800px;">
                        <thead>
                            <tr>
                                <th><?php _e('Name', 'student-manager'); ?></th>
                                <th><?php _e('Code', 'student-manager'); ?></th>
                                <th><?php _e('Description', 'student-manager'); ?></th>
                                <th><?php _e('Sort Order', 'student-manager'); ?></th>
                                <th><?php _e('Students', 'student-manager'); ?></th>
                                <th><?php _e('Actions', 'student-manager'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($year_levels as $year_level): ?>
                                <?php
                                $student_count = $wpdb->get_var($wpdb->prepare(
                                    "SELECT COUNT(*) FROM {$wpdb->prefix}insp_students WHERE year_level_id = %d AND deleted_at IS NULL",
                                    $year_level->id
                                ));
                                ?>
                                <tr>
                                    <td><strong><?php echo esc_html($year_level->name); ?></strong></td>
                                    <td><code><?php echo esc_html($year_level->code); ?></code></td>
                                    <td><?php echo esc_html($year_level->description ?: '-'); ?></td>
                                    <td><?php echo esc_html($year_level->sort_order); ?></td>
                                    <td><?php echo intval($student_count); ?></td>
                                    <td>
                                        <button type="button" class="button button-small edit-year-level" 
                                                data-id="<?php echo esc_attr($year_level->id); ?>"
                                                data-name="<?php echo esc_attr($year_level->name); ?>"
                                                data-code="<?php echo esc_attr($year_level->code); ?>"
                                                data-description="<?php echo esc_attr($year_level->description); ?>"
                                                data-sort-order="<?php echo esc_attr($year_level->sort_order); ?>">
                                            <?php _e('Edit', 'student-manager'); ?>
                                        </button>
                                        <?php if ($student_count == 0): ?>
                                            <button type="button" class="button button-small button-link-delete delete-year-level" 
                                                    data-id="<?php echo esc_attr($year_level->id); ?>">
                                                <?php _e('Delete', 'student-manager'); ?>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <style>
        /* Improve table column widths for year levels */
        .wp-list-table th:nth-child(1) { width: 25%; } /* Name */
        .wp-list-table th:nth-child(2) { width: 15%; } /* Code */
        .wp-list-table th:nth-child(3) { width: 30%; } /* Description */
        .wp-list-table th:nth-child(4) { width: 10%; } /* Sort Order */
        .wp-list-table th:nth-child(5) { width: 10%; } /* Students */
        .wp-list-table th:nth-child(6) { width: 20%; } /* Actions */
        
        /* Better spacing for table cells */
        .wp-list-table td {
            padding: 12px 8px !important;
            vertical-align: top;
        }
        
        /* Better button spacing */
        .wp-list-table .button {
            margin-right: 5px;
            margin-bottom: 3px;
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            // Edit year level
            $('.edit-year-level').on('click', function() {
                var id = $(this).data('id');
                var name = $(this).data('name');
                var code = $(this).data('code');
                var description = $(this).data('description');
                var sortOrder = $(this).data('sort-order');
                
                $('#year-level-id').val(id);
                $('#year-level-name').val(name);
                $('#year-level-code').val(code);
                $('#year-level-description').val(description);
                $('#year-level-sort-order').val(sortOrder);
                $('#cancel-edit').show();
                
                $('html, body').animate({
                    scrollTop: $('#year-level-form').offset().top - 50
                }, 500);
            });
            
            // Cancel edit
            $('#cancel-edit').on('click', function() {
                $('#year-level-form')[0].reset();
                $('#year-level-id').val('');
                $(this).hide();
            });
            
            // Save year level
            $('#year-level-form').on('submit', function(e) {
                e.preventDefault();
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: $(this).serialize() + '&action=save_year_level',
                    beforeSend: function() {
                        $('#year-level-form button[type="submit"]').prop('disabled', true);
                    },
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert(response.data.message || '<?php _e('Error saving year level.', 'student-manager'); ?>');
                        }
                    },
                    complete: function() {
                        $('#year-level-form button[type="submit"]').prop('disabled', false);
                    }
                });
            });
            
            // Delete year level
            $('.delete-year-level').on('click', function() {
                if (confirm('<?php _e('Are you sure you want to delete this year level?', 'student-manager'); ?>')) {
                    var id = $(this).data('id');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'delete_year_level',
                            nonce: $('[name="nonce"]').val(),
                            id: id
                        },
                        success: function(response) {
                            if (response.success) {
                                location.reload();
                            } else {
                                alert(response.data.message || '<?php _e('Error deleting year level.', 'student-manager'); ?>');
                            }
                        }
                    });
                }
            });
        });
        </script>
        <?php
    }
    
    /**
     * Save year level via AJAX
     */
    public function ajax_save_year_level() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_edit_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_year_levels';
        
        $data = array(
            'name' => sanitize_text_field($_POST['name']),
            'code' => sanitize_text_field($_POST['code']),
            'description' => sanitize_textarea_field($_POST['description'] ?? ''),
            'sort_order' => intval($_POST['sort_order'] ?? 0)
        );
        
        // Validate required fields
        if (empty($data['name']) || empty($data['code'])) {
            wp_send_json_error(__('Name and code are required.', 'student-manager'));
        }
        
        $current_user_id = get_current_user_id();
        
        if (isset($_POST['id']) && $_POST['id']) {
            // Update existing year level
            $id = intval($_POST['id']);
            $data['updated_by'] = $current_user_id;
            
            $result = $wpdb->update($table, $data, array('id' => $id));
            
            if ($result === false) {
                wp_send_json_error(__('Error updating year level.', 'student-manager'));
            }
            
            wp_send_json_success(array('message' => __('Year level updated successfully.', 'student-manager')));
        } else {
            // Insert new year level
            $data['created_by'] = $current_user_id;
            $data['updated_by'] = $current_user_id;
            
            $result = $wpdb->insert($table, $data);
            
            if ($result === false) {
                wp_send_json_error(__('Error saving year level.', 'student-manager'));
            }
            
            wp_send_json_success(array('message' => __('Year level saved successfully.', 'student-manager')));
        }
    }
    
    /**
     * Delete year level via AJAX
     */
    public function ajax_delete_year_level() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_delete_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        $id = intval($_POST['id']);
        
        if (!$id) {
            wp_send_json_error(__('Invalid year level ID.', 'student-manager'));
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_year_levels';
        
        // Check if any students are using this year level
        $student_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}insp_students WHERE year_level_id = %d AND deleted_at IS NULL",
            $id
        ));
        
        if ($student_count > 0) {
            wp_send_json_error(__('Cannot delete year level that is assigned to students.', 'student-manager'));
        }
        
        // Soft delete
        $result = $wpdb->update(
            $table,
            array(
                'deleted_at' => current_time('mysql'),
                'updated_by' => get_current_user_id()
            ),
            array('id' => $id),
            array('%s', '%d'),
            array('%d')
        );
        
        if ($result === false) {
            wp_send_json_error(__('Error deleting year level.', 'student-manager'));
        }
        
        wp_send_json_success(array('message' => __('Year level deleted successfully.', 'student-manager')));
    }
    
    /**
     * Get all active year levels
     */
    public static function get_all_year_levels() {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_year_levels';
        
        return $wpdb->get_results("SELECT * FROM $table WHERE deleted_at IS NULL ORDER BY sort_order ASC, name ASC");
    }
    
    /**
     * Get year level by ID
     */
    public static function get_year_level($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_year_levels';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d AND deleted_at IS NULL",
            $id
        ));
    }
}

// Initialize the year levels management
new Student_Manager_Year_Levels();
