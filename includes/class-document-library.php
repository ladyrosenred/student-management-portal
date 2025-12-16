<?php
/**
 * Student Manager Document Library
 * 
 * Handles document management for different year levels
 * 
 * @package StudentManager
 * @version 1.3.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_Document_Library {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'), 16);
        add_action('wp_ajax_save_document', array($this, 'ajax_save_document'));
        add_action('wp_ajax_delete_document', array($this, 'ajax_delete_document'));
        add_action('wp_ajax_download_document', array($this, 'ajax_download_document'));
        add_action('wp_ajax_nopriv_download_document', array($this, 'ajax_download_document'));
    }
    
    /**
     * Add admin menu for document library
     */
    public function add_admin_menu() {
        if (!Student_Manager_Capabilities::current_user_can_view_reports()) {
            return;
        }
        
        add_submenu_page(
            'student-manager',
            __('Document Library', 'student-manager'),
            __('Document Library', 'student-manager'),
            'manage_students',
            'student-document-library',
            array($this, 'document_library_page')
        );
    }
    
    /**
     * Document library management page
     */
    public function document_library_page() {
        global $wpdb;
        
        $year_levels = Student_Manager_Year_Levels::get_all_year_levels();
        $courses = Student_Manager_Courses::get_all_courses();
        $documents_table = $wpdb->prefix . 'insp_student_documents';
        
        // Get documents with year level and course info
        $documents = $wpdb->get_results("
            SELECT d.*, yl.name as year_level_name, yl.code as year_level_code,
                   c.name as course_name, c.code as course_code
            FROM $documents_table d
            LEFT JOIN {$wpdb->prefix}insp_student_year_levels yl ON d.year_level_id = yl.id
            LEFT JOIN {$wpdb->prefix}insp_student_courses c ON d.course_id = c.id
            WHERE d.deleted_at IS NULL
            ORDER BY d.created_at DESC
        ");
        ?>
        <div class="wrap" style="max-width: none;">
            <h1><?php _e('Document Library Management', 'student-manager'); ?></h1>
            
            <div class="card" style="max-width: 1200px;">
                <h2><?php _e('Upload New Document', 'student-manager'); ?></h2>
                <form id="document-form" enctype="multipart/form-data">
                    <?php wp_nonce_field('student_manager_nonce', 'nonce'); ?>
                    <input type="hidden" id="document-id" name="id" value="">
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; padding: 20px;">
                        <!-- Left Column -->
                        <div>
                            <div style="margin-bottom: 20px;">
                                <label for="document-title" style="display: block; font-weight: 600; margin-bottom: 8px;">
                                    <?php _e('Title', 'student-manager'); ?> <span style="color: red;">*</span>
                                </label>
                                <input type="text" id="document-title" name="title" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
                            </div>
                            
                            <div style="margin-bottom: 20px;">
                                <label for="document-description" style="display: block; font-weight: 600; margin-bottom: 8px;">
                                    <?php _e('Description', 'student-manager'); ?>
                                </label>
                                <textarea id="document-description" name="description" rows="4" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; resize: vertical;"></textarea>
                                <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php _e('Optional description for the document', 'student-manager'); ?></p>
                            </div>
                            
                            <div style="margin-bottom: 20px;">
                                <label for="document-year-level" style="display: block; font-weight: 600; margin-bottom: 8px;">
                                    <?php _e('Year Level', 'student-manager'); ?>
                                </label>
                                <select id="document-year-level" name="year_level_id" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                                    <option value=""><?php _e('All Year Levels', 'student-manager'); ?></option>
                                    <?php foreach ($year_levels as $year_level): ?>
                                        <option value="<?php echo esc_attr($year_level->id); ?>">
                                            <?php echo esc_html($year_level->name . ' (' . $year_level->code . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php _e('Leave empty to make document available to all year levels', 'student-manager'); ?></p>
                            </div>
                            
                            <div style="margin-bottom: 20px;">
                                <label for="document-course" style="display: block; font-weight: 600; margin-bottom: 8px;">
                                    <?php _e('Course', 'student-manager'); ?>
                                </label>
                                <select id="document-course" name="course_id" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                                    <option value=""><?php _e('All Courses', 'student-manager'); ?></option>
                                    <?php foreach ($courses as $course): ?>
                                        <option value="<?php echo esc_attr($course->id); ?>">
                                            <?php echo esc_html($course->name . ' (' . $course->code . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php _e('Leave empty to make document available to all courses', 'student-manager'); ?></p>
                            </div>
                        </div>
                        
                        <!-- Right Column -->
                        <div>
                            <div style="margin-bottom: 20px;">
                                <label for="document-file" style="display: block; font-weight: 600; margin-bottom: 8px;">
                                    <?php _e('File', 'student-manager'); ?> <span style="color: red;">*</span>
                                </label>
                                <div style="border: 2px dashed #ddd; border-radius: 8px; padding: 20px; text-align: center; background: #fafafa;">
                                    <input type="file" id="document-file" name="document_file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.jpg,.jpeg,.png,.gif" style="width: 100%; padding: 8px; margin-bottom: 10px;">
                                    <p style="margin: 0; font-size: 12px; color: #666;">
                                        <?php _e('Allowed formats: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, TXT, JPG, JPEG, PNG, GIF', 'student-manager'); ?>
                                    </p>
                                </div>
                                <div id="current-file-info" style="display:none; margin-top: 10px; padding: 10px; background: #e7f3ff; border-radius: 4px;">
                                    <strong><?php _e('Current file:', 'student-manager'); ?></strong> <span id="current-file-name"></span>
                                    <br><small style="color: #666;"><?php _e('Upload a new file to replace the current one', 'student-manager'); ?></small>
                                </div>
                            </div>
                            
                            <div style="margin-bottom: 20px;">
                                <label style="display: block; font-weight: 600; margin-bottom: 8px;">
                                    <?php _e('Visibility', 'student-manager'); ?>
                                </label>
                                <div style="padding: 15px; border: 1px solid #ddd; border-radius: 4px; background: #f9f9f9;">
                                    <label style="display: flex; align-items: center; cursor: pointer;">
                                        <input type="checkbox" id="document-is-public" name="is_public" value="1" style="margin-right: 10px;">
                                        <span><?php _e('Make this document publicly accessible (no login required)', 'student-manager'); ?></span>
                                    </label>
                                    <p style="margin: 8px 0 0 0; font-size: 12px; color: #666;">
                                        <?php _e('If unchecked, only logged-in students can access this document', 'student-manager'); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div style="padding: 20px; border-top: 1px solid #eee; background: #f9f9f9;">
                        <button type="submit" class="button button-primary" style="padding: 10px 20px; font-size: 14px;">
                            <?php _e('Upload Document', 'student-manager'); ?>
                        </button>
                        <button type="button" id="cancel-edit" class="button" style="display:none; margin-left: 10px; padding: 10px 20px; font-size: 14px;">
                            <?php _e('Cancel', 'student-manager'); ?>
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="card" style="max-width: 1200px; margin-top: 20px;">
                <h2><?php _e('Existing Documents', 'student-manager'); ?></h2>
                <?php if (empty($documents)): ?>
                    <p><?php _e('No documents uploaded yet.', 'student-manager'); ?></p>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="wp-list-table widefat fixed striped" style="min-width: 1000px;">
                        <thead>
                            <tr>
                                <th><?php _e('Title', 'student-manager'); ?></th>
                                <th><?php _e('Year Level', 'student-manager'); ?></th>
                                <th><?php _e('Course', 'student-manager'); ?></th>
                                <th><?php _e('File', 'student-manager'); ?></th>
                                <th><?php _e('Size', 'student-manager'); ?></th>
                                <th><?php _e('Downloads', 'student-manager'); ?></th>
                                <th><?php _e('Visibility', 'student-manager'); ?></th>
                                <th><?php _e('Uploaded', 'student-manager'); ?></th>
                                <th><?php _e('Actions', 'student-manager'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($documents as $document): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo esc_html($document->title); ?></strong>
                                        <?php if ($document->description): ?>
                                            <br><small class="description"><?php echo esc_html($document->description); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($document->year_level_name): ?>
                                            <span class="badge"><?php echo esc_html($document->year_level_name); ?></span>
                                        <?php else: ?>
                                            <em><?php _e('All Years', 'student-manager'); ?></em>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($document->course_name): ?>
                                            <span class="badge badge-course"><?php echo esc_html($document->course_name); ?></span>
                                        <?php else: ?>
                                            <em><?php _e('All Courses', 'student-manager'); ?></em>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <code><?php echo esc_html($document->file_name); ?></code>
                                        <br><small><?php echo esc_html($document->file_type ?: 'Unknown'); ?></small>
                                    </td>
                                    <td><?php echo $document->file_size ? size_format($document->file_size) : '-'; ?></td>
                                    <td><?php echo intval($document->download_count); ?></td>
                                    <td>
                                        <?php if ($document->is_public): ?>
                                            <span class="dashicons dashicons-visibility" title="<?php _e('Public', 'student-manager'); ?>"></span>
                                        <?php else: ?>
                                            <span class="dashicons dashicons-lock" title="<?php _e('Students Only', 'student-manager'); ?>"></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date_i18n(get_option('date_format'), strtotime($document->created_at)); ?></td>
                                    <td>
                                        <a href="<?php echo esc_url($document->file_url); ?>" class="button button-small" target="_blank">
                                            <?php _e('Download', 'student-manager'); ?>
                                        </a>
                                        <button type="button" class="button button-small edit-document" 
                                                data-id="<?php echo esc_attr($document->id); ?>"
                                                data-title="<?php echo esc_attr($document->title); ?>"
                                                data-description="<?php echo esc_attr($document->description); ?>"
                                                data-year-level-id="<?php echo esc_attr($document->year_level_id); ?>"
                                                data-course-id="<?php echo esc_attr($document->course_id); ?>"
                                                data-is-public="<?php echo esc_attr($document->is_public); ?>"
                                                data-file-name="<?php echo esc_attr($document->file_name); ?>">
                                            <?php _e('Edit', 'student-manager'); ?>
                                        </button>
                                        <button type="button" class="button button-small button-link-delete delete-document" 
                                                data-id="<?php echo esc_attr($document->id); ?>">
                                            <?php _e('Delete', 'student-manager'); ?>
                                        </button>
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
        .badge {
            background: #0073aa;
            color: white;
            padding: 2px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }
        
        .badge-course {
            background: #00a32a;
        }
        
        /* Improve table column widths */
        .wp-list-table th:nth-child(1) { width: 20%; } /* Title */
        .wp-list-table th:nth-child(2) { width: 10%; } /* Year Level */
        .wp-list-table th:nth-child(3) { width: 10%; } /* Course */
        .wp-list-table th:nth-child(4) { width: 15%; } /* File */
        .wp-list-table th:nth-child(5) { width: 8%; }  /* Size */
        .wp-list-table th:nth-child(6) { width: 8%; }  /* Downloads */
        .wp-list-table th:nth-child(7) { width: 8%; }  /* Visibility */
        .wp-list-table th:nth-child(8) { width: 10%; } /* Uploaded */
        .wp-list-table th:nth-child(9) { width: 15%; } /* Actions */
        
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
            // Edit document
            $('.edit-document').on('click', function() {
                var id = $(this).data('id');
                var title = $(this).data('title');
                var description = $(this).data('description');
                var yearLevelId = $(this).data('year-level-id');
                var courseId = $(this).data('course-id');
                var isPublic = $(this).data('is-public');
                var fileName = $(this).data('file-name');
                
                $('#document-id').val(id);
                $('#document-title').val(title);
                $('#document-description').val(description);
                $('#document-year-level').val(yearLevelId);
                $('#document-course').val(courseId);
                $('#document-is-public').prop('checked', isPublic == '1');
                
                $('#current-file-name').text(fileName);
                $('#current-file-info').show();
                $('#document-file').prop('required', false);
                $('#cancel-edit').show();
                
                $('html, body').animate({
                    scrollTop: $('#document-form').offset().top - 50
                }, 500);
            });
            
            // Cancel edit
            $('#cancel-edit').on('click', function() {
                $('#document-form')[0].reset();
                $('#document-id').val('');
                $('#current-file-info').hide();
                $('#document-file').prop('required', true);
                $(this).hide();
            });
            
            // Save document
            $('#document-form').on('submit', function(e) {
                e.preventDefault();
                
                var formData = new FormData(this);
                formData.append('action', 'save_document');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    beforeSend: function() {
                        $('#document-form button[type="submit"]').prop('disabled', true);
                    },
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert(response.data.message || '<?php _e('Error saving document.', 'student-manager'); ?>');
                        }
                    },
                    complete: function() {
                        $('#document-form button[type="submit"]').prop('disabled', false);
                    }
                });
            });
            
            // Delete document
            $('.delete-document').on('click', function() {
                if (confirm('<?php _e('Are you sure you want to delete this document?', 'student-manager'); ?>')) {
                    var id = $(this).data('id');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'delete_document',
                            nonce: $('[name="nonce"]').val(),
                            id: id
                        },
                        success: function(response) {
                            if (response.success) {
                                location.reload();
                            } else {
                                alert(response.data.message || '<?php _e('Error deleting document.', 'student-manager'); ?>');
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
     * Save document via AJAX
     */
    public function ajax_save_document() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_edit_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_documents';
        
        $data = array(
            'title' => sanitize_text_field($_POST['title']),
            'description' => sanitize_textarea_field($_POST['description'] ?? ''),
            'year_level_id' => !empty($_POST['year_level_id']) ? intval($_POST['year_level_id']) : null,
            'course_id' => !empty($_POST['course_id']) ? intval($_POST['course_id']) : null,
            'is_public' => isset($_POST['is_public']) ? 1 : 0
        );
        
        // Validate required fields
        if (empty($data['title'])) {
            wp_send_json_error(__('Title is required.', 'student-manager'));
        }
        
        $current_user_id = get_current_user_id();
        $is_update = isset($_POST['id']) && $_POST['id'];
        
        // Handle file upload
        if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
            $upload_result = $this->handle_file_upload($_FILES['document_file']);
            if (is_wp_error($upload_result)) {
                wp_send_json_error($upload_result->get_error_message());
            }
            
            $data['file_url'] = $upload_result['url'];
            $data['file_name'] = $upload_result['file'];
            $data['file_size'] = $upload_result['size'];
            $data['file_type'] = $upload_result['type'];
        } elseif (!$is_update) {
            wp_send_json_error(__('File is required for new documents.', 'student-manager'));
        }
        
        if ($is_update) {
            // Update existing document
            $id = intval($_POST['id']);
            $data['updated_by'] = $current_user_id;
            
            $result = $wpdb->update($table, $data, array('id' => $id));
            
            if ($result === false) {
                wp_send_json_error(__('Error updating document.', 'student-manager'));
            }
            
            wp_send_json_success(array('message' => __('Document updated successfully.', 'student-manager')));
        } else {
            // Insert new document
            $data['created_by'] = $current_user_id;
            $data['updated_by'] = $current_user_id;
            
            $result = $wpdb->insert($table, $data);
            
            if ($result === false) {
                wp_send_json_error(__('Error saving document.', 'student-manager'));
            }
            
            wp_send_json_success(array('message' => __('Document uploaded successfully.', 'student-manager')));
        }
    }
    
    /**
     * Handle file upload
     */
    private function handle_file_upload($file) {
        $allowed_types = array(
            'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt',
            'jpg', 'jpeg', 'png', 'gif'
        );
        
        $file_info = pathinfo($file['name']);
        $extension = strtolower($file_info['extension']);
        
        if (!in_array($extension, $allowed_types)) {
            return new WP_Error('invalid_file_type', __('File type not allowed.', 'student-manager'));
        }
        
        // Create uploads directory if it doesn't exist
        $upload_dir = wp_upload_dir();
        $student_docs_dir = $upload_dir['basedir'] . '/student-documents';
        
        if (!file_exists($student_docs_dir)) {
            wp_mkdir_p($student_docs_dir);
        }
        
        // Generate unique filename
        $filename = sanitize_file_name($file_info['filename']);
        $filename = $filename . '_' . time() . '.' . $extension;
        $filepath = $student_docs_dir . '/' . $filename;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            return new WP_Error('upload_failed', __('Failed to upload file.', 'student-manager'));
        }
        
        return array(
            'url' => $upload_dir['baseurl'] . '/student-documents/' . $filename,
            'file' => $filename,
            'size' => filesize($filepath),
            'type' => $file['type']
        );
    }
    
    /**
     * Delete document via AJAX
     */
    public function ajax_delete_document() {
        check_ajax_referer('student_manager_nonce', 'nonce');
        
        if (!Student_Manager_Capabilities::current_user_can_delete_students()) {
            wp_send_json_error(__('Insufficient permissions.', 'student-manager'));
        }
        
        $id = intval($_POST['id']);
        
        if (!$id) {
            wp_send_json_error(__('Invalid document ID.', 'student-manager'));
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_documents';
        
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
            wp_send_json_error(__('Error deleting document.', 'student-manager'));
        }
        
        wp_send_json_success(array('message' => __('Document deleted successfully.', 'student-manager')));
    }
    
    /**
     * Handle document download and track statistics
     */
    public function ajax_download_document() {
        $id = intval($_GET['id'] ?? 0);
        
        if (!$id) {
            wp_die(__('Invalid document ID.', 'student-manager'));
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_documents';
        
        $document = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d AND deleted_at IS NULL",
            $id
        ));
        
        if (!$document) {
            wp_die(__('Document not found.', 'student-manager'));
        }
        
        // Check permissions
        if (!$document->is_public && !is_user_logged_in()) {
            wp_die(__('You must be logged in to access this document.', 'student-manager'));
        }
        
        // Increment download count
        $wpdb->query($wpdb->prepare(
            "UPDATE $table SET download_count = download_count + 1 WHERE id = %d",
            $id
        ));
        
        // Redirect to file
        wp_redirect($document->file_url);
        exit;
    }
    
    /**
     * Get documents for a specific year level and/or course
     */
    public static function get_documents_for_year_level($year_level_id = null, $course_id = null) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_documents';
        
        $where_conditions = array();
        $where_params = array();
        
        // Year level filtering
        if ($year_level_id) {
            $where_conditions[] = "(year_level_id = %d OR year_level_id IS NULL)";
            $where_params[] = $year_level_id;
        } else {
            $where_conditions[] = "year_level_id IS NULL";
        }
        
        // Course filtering
        if ($course_id) {
            $where_conditions[] = "(course_id = %d OR course_id IS NULL)";
            $where_params[] = $course_id;
        } else {
            $where_conditions[] = "course_id IS NULL";
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $sql = "
            SELECT d.*, yl.name as year_level_name, yl.code as year_level_code,
                   c.name as course_name, c.code as course_code
            FROM $table d
            LEFT JOIN {$wpdb->prefix}insp_student_year_levels yl ON d.year_level_id = yl.id
            LEFT JOIN {$wpdb->prefix}insp_student_courses c ON d.course_id = c.id
            WHERE d.deleted_at IS NULL AND $where_clause
            ORDER BY d.created_at DESC
        ";
        
        if (!empty($where_params)) {
            return $wpdb->get_results($wpdb->prepare($sql, $where_params));
        } else {
            return $wpdb->get_results($sql);
        }
    }
    
    /**
     * Get documents for specific criteria with flexible filtering
     */
    public static function get_documents($filters = array()) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_student_documents';
        
        $where_conditions = array('d.deleted_at IS NULL');
        $where_params = array();
        
        // Year level filtering
        if (isset($filters['year_level_id'])) {
            if ($filters['year_level_id']) {
                $where_conditions[] = "(d.year_level_id = %d OR d.year_level_id IS NULL)";
                $where_params[] = $filters['year_level_id'];
            }
        }
        
        // Course filtering
        if (isset($filters['course_id'])) {
            if ($filters['course_id']) {
                $where_conditions[] = "(d.course_id = %d OR d.course_id IS NULL)";
                $where_params[] = $filters['course_id'];
            }
        }
        
        // Public/private filtering
        if (isset($filters['is_public'])) {
            $where_conditions[] = "d.is_public = %d";
            $where_params[] = $filters['is_public'] ? 1 : 0;
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $sql = "
            SELECT d.*, yl.name as year_level_name, yl.code as year_level_code,
                   c.name as course_name, c.code as course_code
            FROM $table d
            LEFT JOIN {$wpdb->prefix}insp_student_year_levels yl ON d.year_level_id = yl.id
            LEFT JOIN {$wpdb->prefix}insp_student_courses c ON d.course_id = c.id
            WHERE $where_clause
            ORDER BY d.created_at DESC
        ";
        
        if (!empty($where_params)) {
            return $wpdb->get_results($wpdb->prepare($sql, $where_params));
        } else {
            return $wpdb->get_results($sql);
        }
    }
}

// Initialize the document library
new Student_Manager_Document_Library();
