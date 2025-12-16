<?php
/**
 * Student Manager Courses
 * 
 * Handles course management for students and activities
 * 
 * @package StudentManager
 * @version 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_Courses {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'), 16);
        add_action('wp_ajax_save_course', array($this, 'ajax_save_course'));
        add_action('wp_ajax_delete_course', array($this, 'ajax_delete_course'));
    }
    
    /**
     * Add admin menu for courses
     */
    public function add_admin_menu() {
        if (!Student_Manager_Capabilities::current_user_can_view_reports()) {
            return;
        }
        
        add_submenu_page(
            'student-manager',
            __('Courses', 'student-manager'),
            __('Courses', 'student-manager'),
            'manage_students',
            'student-courses',
            array($this, 'courses_page')
        );
    }
    
    /**
     * Courses management page
     */
    public function courses_page() {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_courses';
        
        $courses = $wpdb->get_results("SELECT * FROM $table WHERE deleted_at IS NULL ORDER BY sort_order ASC, name ASC");
        ?>
        <div class="wrap" style="max-width: none;">
            <h1><?php _e('Courses Management', 'student-manager'); ?></h1>
            
            <div class="card" style="max-width: 1200px;">
                <h2><?php _e('Add New Course', 'student-manager'); ?></h2>
                <form id="course-form">
                    <?php wp_nonce_field('student_manager_nonce', 'nonce'); ?>
                    <input type="hidden" id="course-id" name="id" value="">
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; padding: 20px;">
                        <!-- Left Column -->
                        <div>
                            <div style="margin-bottom: 20px;">
                                <label for="course-name" style="display: block; font-weight: 600; margin-bottom: 8px;">
                                    <?php _e('Course Name', 'student-manager'); ?> <span style="color: red;">*</span>
                                </label>
                                <input type="text" id="course-name" name="name" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
                                <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php _e('e.g., "Mathematics", "English Literature", "Computer Science"', 'student-manager'); ?></p>
                            </div>
                            
                            <div style="margin-bottom: 20px;">
                                <label for="course-code" style="display: block; font-weight: 600; margin-bottom: 8px;">
                                    <?php _e('Course Code', 'student-manager'); ?> <span style="color: red;">*</span>
                                </label>
                                <input type="text" id="course-code" name="code" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
                                <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php _e('Short code, e.g., "MATH101", "ENG201", "CS301"', 'student-manager'); ?></p>
                            </div>
                        </div>
                        
                        <!-- Right Column -->
                        <div>
                            <div style="margin-bottom: 20px;">
                                <label for="course-description" style="display: block; font-weight: 600; margin-bottom: 8px;">
                                    <?php _e('Description', 'student-manager'); ?>
                                </label>
                                <textarea id="course-description" name="description" rows="4" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; resize: vertical;"></textarea>
                                <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php _e('Optional description for this course', 'student-manager'); ?></p>
                            </div>
                            
                            <div style="margin-bottom: 20px;">
                                <label for="course-sort-order" style="display: block; font-weight: 600; margin-bottom: 8px;">
                                    <?php _e('Sort Order', 'student-manager'); ?>
                                </label>
                                <input type="number" id="course-sort-order" name="sort_order" value="0" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                                <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php _e('Lower numbers appear first in lists', 'student-manager'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div style="padding: 20px; border-top: 1px solid #eee; background: #f9f9f9;">
                        <button type="submit" class="button button-primary" style="padding: 10px 20px; font-size: 14px;">
                            <?php _e('Save Course', 'student-manager'); ?>
                        </button>
                        <button type="button" id="cancel-edit" class="button" style="display:none; margin-left: 10px; padding: 10px 20px; font-size: 14px;">
                            <?php _e('Cancel', 'student-manager'); ?>
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="card" style="max-width: 1200px; margin-top: 20px;">
                <h2><?php _e('Existing Courses', 'student-manager'); ?></h2>
                <?php if (empty($courses)): ?>
                    <p><?php _e('No courses created yet.', 'student-manager'); ?></p>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="wp-list-table widefat fixed striped" style="min-width: 800px;">
                        <thead>
                            <tr>
                                <th><?php _e('Course Name', 'student-manager'); ?></th>
                                <th><?php _e('Code', 'student-manager'); ?></th>
                                <th><?php _e('Description', 'student-manager'); ?></th>
                                <th><?php _e('Sort Order', 'student-manager'); ?></th>
                                <th><?php _e('Usage', 'student-manager'); ?></th>
                                <th><?php _e('Actions', 'student-manager'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($courses as $course): ?>
                                <?php
                                $usage_count = $wpdb->get_var($wpdb->prepare(
                                    "SELECT COUNT(*) FROM {$wpdb->prefix}insp_student_hours WHERE course_name = %s AND deleted_at IS NULL",
                                    $course->name
                                ));
                                ?>
                                <tr>
                                    <td><strong><?php echo esc_html($course->name); ?></strong></td>
                                    <td><code><?php echo esc_html($course->code); ?></code></td>
                                    <td><?php echo esc_html($course->description ?: '-'); ?></td>
                                    <td><?php echo esc_html($course->sort_order); ?></td>
                                    <td><?php echo intval($usage_count); ?> <?php _e('records', 'student-manager'); ?></td>
                                    <td>
                                        <button type="button" class="button button-small edit-course" 
                                                data-id="<?php echo esc_attr($course->id); ?>"
                                                data-name="<?php echo esc_attr($course->name); ?>"
                                                data-code="<?php echo esc_attr($course->code); ?>"
                                                data-description="<?php echo esc_attr($course->description); ?>"
                                                data-sort-order="<?php echo esc_attr($course->sort_order); ?>">
                                            <?php _e('Edit', 'student-manager'); ?>
                                        </button>
                                        <?php if ($usage_count == 0): ?>
                                            <button type="button" class="button button-small button-link-delete delete-course" 
                                                    data-id="<?php echo esc_attr($course->id); ?>">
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
        /* Improve table column widths for courses */
        .wp-list-table th:nth-child(1) { width: 25%; } /* Name */
        .wp-list-table th:nth-child(2) { width: 15%; } /* Code */
        .wp-list-table th:nth-child(3) { width: 30%; } /* Description */
        .wp-list-table th:nth-child(4) { width: 10%; } /* Sort Order */
        .wp-list-table th:nth-child(5) { width: 10%; } /* Usage */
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
            // Edit course
            $('.edit-course').on('click', function() {
                var id = $(this).data('id');
                var name = $(this).data('name');
                var code = $(this).data('code');
                var description = $(this).data('description');
                var sortOrder = $(this).data('sort-order');
                
                $('#course-id').val(id);
                $('#course-name').val(name);
                $('#course-code').val(code);
                $('#course-description').val(description);
                $('#course-sort-order').val(sortOrder);
                $('#cancel-edit').show();
                
                $('html, body').animate({
                    scrollTop: $('#course-form').offset().top - 50
                }, 500);
            });
            
            // Cancel edit
            $('#cancel-edit').on('click', function() {
                $('#course-form')[0].reset();
                $('#course-id').val('');
                $(this).hide();
            });
            
            // Save course
            $('#course-form').on('submit', function(e) {
                e.preventDefault();
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: $(this).serialize() + '&action=save_course',
                    beforeSend: function() {
                        $('#course-form button[type="submit"]').prop('disabled', true);
                    },
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert(response.data.message || '<?php _e('Error saving course.', 'student-manager'); ?>');
                        }
                    },
                    complete: function() {
                        $('#course-form button[type="submit"]').prop('disabled', false);
                    }
                });
            });
            
            // Delete course
            $('.delete-course').on('click', function() {
                if (confirm('<?php _e('Are you sure you want to delete this course?', 'student-manager'); ?>')) {
                    var id = $(this).data('id');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'delete_course',
                            nonce: $('[name="nonce"]').val(),
                            id: id
                        },
                        success: function(response) {
                            if (response.success) {
                                location.reload();
                            } else {
                                alert(response.data.message || '<?php _e('Error deleting course.', 'student-manager'); ?>');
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
     * Save course via AJAX
     */
    public function ajax_save_course() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_edit_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_courses';
        
        $data = array(
            'name' => sanitize_text_field($_POST['name']),
            'code' => sanitize_text_field($_POST['code']),
            'description' => sanitize_textarea_field($_POST['description'] ?? ''),
            'sort_order' => intval($_POST['sort_order'] ?? 0)
        );
        
        // Validate required fields
        if (empty($data['name']) || empty($data['code'])) {
            wp_send_json_error(__('Course name and code are required.', 'student-manager'));
        }
        
        $current_user_id = get_current_user_id();
        
        if (isset($_POST['id']) && $_POST['id']) {
            // Update existing course
            $id = intval($_POST['id']);
            $data['updated_by'] = $current_user_id;
            
            $result = $wpdb->update($table, $data, array('id' => $id));
            
            if ($result === false) {
                wp_send_json_error(__('Error updating course.', 'student-manager'));
            }
            
            wp_send_json_success(array('message' => __('Course updated successfully.', 'student-manager')));
        } else {
            // Insert new course
            $data['created_by'] = $current_user_id;
            $data['updated_by'] = $current_user_id;
            
            $result = $wpdb->insert($table, $data);
            
            if ($result === false) {
                wp_send_json_error(__('Error saving course.', 'student-manager'));
            }
            
            wp_send_json_success(array('message' => __('Course saved successfully.', 'student-manager')));
        }
    }
    
    /**
     * Delete course via AJAX
     */
    public function ajax_delete_course() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_delete_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        $id = intval($_POST['id']);
        
        if (!$id) {
            wp_send_json_error(__('Invalid course ID.', 'student-manager'));
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_courses';
        
        // Check if any records are using this course
        $usage_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}insp_student_hours WHERE course_name = (SELECT name FROM $table WHERE id = %d) AND deleted_at IS NULL",
            $id
        ));
        
        if ($usage_count > 0) {
            wp_send_json_error(__('Cannot delete course that is used in hour records.', 'student-manager'));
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
            wp_send_json_error(__('Error deleting course.', 'student-manager'));
        }
        
        wp_send_json_success(array('message' => __('Course deleted successfully.', 'student-manager')));
    }
    
    /**
     * Get all active courses
     */
    public static function get_all_courses() {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_courses';
        
        return $wpdb->get_results("SELECT * FROM $table WHERE deleted_at IS NULL ORDER BY sort_order ASC, name ASC");
    }
    
    /**
     * Get course by ID
     */
    public static function get_course($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_courses';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d AND deleted_at IS NULL",
            $id
        ));
    }
    
    /**
     * Get course by name
     */
    public static function get_course_by_name($name) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_courses';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE name = %s AND deleted_at IS NULL",
            $name
        ));
    }
}

// Initialize the courses management
new Student_Manager_Courses();
