<?php
if (!defined('ABSPATH')) {
    exit;
}

$user = $student->user_id ? get_user_by('id', $student->user_id) : null;
if ($user) {
    $name = $user->display_name ?: ($user->first_name . ' ' . $user->last_name);
    $email = $user->user_email;
} else {
    // Use full_name if available, otherwise combine first_name and last_name
    $name = $student->full_name ?: trim($student->first_name . ' ' . $student->last_name);
    $name = $name ?: ($student->internal_code ?: __('Unknown', 'student-manager'));
    $email = $student->email ?: '';
}
$total_hours = Student_Manager_Database::calculate_total_practice_hours($student->id);

// Get year level information
$year_level = null;
if ($student->year_level_id) {
    $year_level = Student_Manager_Year_Levels::get_year_level($student->year_level_id);
}
?>

<div class="wrap">
    <h1><?php echo esc_html($name); ?></h1>
    
    <div class="student-actions">
        <?php if (Student_Manager_Capabilities::current_user_can_edit_students()): ?>
        <a href="<?php echo esc_url(admin_url('admin.php?page=student-manager&action=edit&student_id=' . $student->id)); ?>" class="button button-primary">
            <?php _e('Edit Student', 'student-manager'); ?>
        </a>
        <?php endif; ?>
        
        <a href="<?php echo esc_url(admin_url('admin.php?page=student-manager')); ?>" class="button">
            <?php _e('Back to List', 'student-manager'); ?>
        </a>
    </div>
    
    <!-- Student Summary -->
    <div class="postbox">
        <div class="postbox-header">
            <h2><?php _e('Student Summary', 'student-manager'); ?></h2>
        </div>
        <div class="inside">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; padding: 10px 0;">
                <div>
                    <table class="form-table" style="margin: 0;">
                        <tbody>
                            <tr>
                                <th style="width: 120px; padding: 8px 0;"><?php _e('Name', 'student-manager'); ?></th>
                                <td style="padding: 8px 0;"><?php echo esc_html($name); ?></td>
                            </tr>
                            <tr>
                                <th style="padding: 8px 0;"><?php _e('Email', 'student-manager'); ?></th>
                                <td style="padding: 8px 0;"><?php echo esc_html($email); ?></td>
                            </tr>
                            <tr>
                                <th style="padding: 8px 0;"><?php _e('Internal Code', 'student-manager'); ?></th>
                                <td style="padding: 8px 0;"><?php echo esc_html($student->internal_code ?: '-'); ?></td>
                            </tr>
                            <tr>
                                <th style="padding: 8px 0;"><?php _e('Status', 'student-manager'); ?></th>
                                <td style="padding: 8px 0;">
                                    <span class="status-<?php echo esc_attr($student->status); ?>">
                                        <?php echo esc_html(ucfirst($student->status)); ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th style="padding: 8px 0;"><?php _e('Total Hours', 'student-manager'); ?></th>
                                <td style="padding: 8px 0;"><?php echo esc_html($total_hours); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div>
                    <table class="form-table" style="margin: 0;">
                        <tbody>
                            <tr>
                                <th style="width: 120px; padding: 8px 0;"><?php _e('Year Level', 'student-manager'); ?></th>
                                <td style="padding: 8px 0;">
                                    <?php if ($year_level): ?>
                                        <span class="badge" style="background: #0073aa; color: white; padding: 2px 6px; border-radius: 3px; font-size: 11px; font-weight: bold;">
                                            <?php echo esc_html($year_level->name . ' (' . $year_level->code . ')'); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: #666;">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php if ($student->birth_place): ?>
                            <tr>
                                <th style="padding: 8px 0;"><?php _e('Birth Place', 'student-manager'); ?></th>
                                <td style="padding: 8px 0;"><?php echo esc_html($student->birth_place); ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($student->user_id): ?>
                            <tr>
                                <th style="padding: 8px 0;"><?php _e('WP User ID', 'student-manager'); ?></th>
                                <td style="padding: 8px 0;"><?php echo esc_html($student->user_id); ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($student->subscriber_id): ?>
                            <tr>
                                <th style="padding: 8px 0;"><?php _e('FluentCRM ID', 'student-manager'); ?></th>
                                <td style="padding: 8px 0;"><?php echo esc_html($student->subscriber_id); ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <th style="padding: 8px 0;"><?php _e('Created', 'student-manager'); ?></th>
                                <td style="padding: 8px 0;"><?php echo esc_html(mysql2date(get_option('date_format'), $student->created_at)); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Tabs -->
    <div class="nav-tab-wrapper">
        <a href="#hours" class="nav-tab nav-tab-active"><?php _e('Hours', 'student-manager'); ?></a>
        <a href="#exams" class="nav-tab"><?php _e('Exams', 'student-manager'); ?></a>
        <a href="#seminars" class="nav-tab"><?php _e('Seminars', 'student-manager'); ?></a>
        <a href="#tuition-fees" class="nav-tab"><?php _e('Tuition Fees', 'student-manager'); ?></a>
        <a href="#audit" class="nav-tab"><?php _e('Activity Log', 'student-manager'); ?></a>
    </div>
    
    <!-- Hours Tab -->
    <div id="hours" class="tab-content active">
        <div class="bg-white shadow-sm rounded-lg border border-gray-200 mb-6">
            <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                <h3 class="text-lg leading-6 font-medium text-gray-900"><?php _e('Hours Log', 'student-manager'); ?></h3>
                <?php if (Student_Manager_Capabilities::current_user_can_edit_students()): ?>
                <button type="button" id="add-hours-btn" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    <?php _e('Add Hours', 'student-manager'); ?>
                </button>
                <?php endif; ?>
            </div>
            <div class="p-6" id="hours-table-container">
                <?php
                global $wpdb;
                $hours = $wpdb->get_results($wpdb->prepare(
                    "SELECT h.*, yl.name as year_level_name, yl.code as year_level_code, c.name as course_display_name
                     FROM {$wpdb->prefix}insp_student_hours h
                     LEFT JOIN {$wpdb->prefix}insp_student_year_levels yl ON h.year_level_id = yl.id
                     LEFT JOIN {$wpdb->prefix}insp_student_courses c ON h.course_id = c.id
                     WHERE h.student_id = %d AND h.deleted_at IS NULL 
                     ORDER BY h.created_at DESC",
                    $student->id
                ));
                ?>
                
                <?php include plugin_dir_path(__FILE__) . 'partials/hours-table.php'; ?>
            </div>
        </div>
    </div>
    
    <!-- Exams Tab -->
    <div id="exams" class="tab-content">
        <div class="bg-white shadow-sm rounded-lg border border-gray-200 mb-6">
            <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                <h3 class="text-lg leading-6 font-medium text-gray-900"><?php _e('Exams', 'student-manager'); ?></h3>
                <?php if (Student_Manager_Capabilities::current_user_can_edit_students()): ?>
                <button type="button" id="add-exam-btn" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    <?php _e('Add Exam', 'student-manager'); ?>
                </button>
                <?php endif; ?>
            </div>
            <div class="p-6" id="exams-table-container">
                <?php
                // Get exams with course information via JOIN
                $exams = $wpdb->get_results($wpdb->prepare(
                    "SELECT e.*, c.name as course_name, c.code as course_code
                     FROM {$wpdb->prefix}insp_student_exams e
                     LEFT JOIN {$wpdb->prefix}insp_student_courses c ON e.course_id = c.id
                     WHERE e.student_id = %d AND e.deleted_at IS NULL 
                     ORDER BY e.date DESC",
                    $student->id
                ));
                
                include plugin_dir_path(__FILE__) . 'partials/exams-table.php';
                ?>
            </div>
        </div>
    </div>
    
    <!-- Seminars Tab -->
    <div id="seminars" class="tab-content">
        <div class="bg-white shadow-sm rounded-lg border border-gray-200 mb-6">
            <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                <h3 class="text-lg leading-6 font-medium text-gray-900"><?php _e('Seminars', 'student-manager'); ?></h3>
                <?php if (Student_Manager_Capabilities::current_user_can_edit_students()): ?>
                <button type="button" id="add-seminar-btn" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    <?php _e('Add Seminar', 'student-manager'); ?>
                </button>
                <?php endif; ?>
            </div>
            <div class="p-6">
                <?php
                $seminars = $wpdb->get_results($wpdb->prepare(
                    "SELECT s.*, yl.name as year_level_name, yl.code as year_level_code 
                     FROM {$wpdb->prefix}insp_student_seminars s
                     LEFT JOIN {$wpdb->prefix}insp_student_year_levels yl ON s.year_level_id = yl.id
                     WHERE s.student_id = %d AND s.deleted_at IS NULL 
                     ORDER BY s.date DESC",
                    $student->id
                ));
                ?>
                
                <div id="seminars-table-container">
                    <?php include plugin_dir_path(__FILE__) . 'partials/seminars-table.php'; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Tuition Fees Tab -->
    <div id="tuition-fees" class="tab-content">
        <div class="bg-white shadow-sm rounded-lg border border-gray-200 mb-6">
            <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                <h3 class="text-lg leading-6 font-medium text-gray-900"><?php _e('Tuition Fees', 'student-manager'); ?></h3>
                <?php if (Student_Manager_Capabilities::current_user_can_edit_students()): ?>
                <button type="button" id="add-tuition-fee-btn" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    <?php _e('Add Tuition Fee', 'student-manager'); ?>
                </button>
                <?php endif; ?>
            </div>
            <div class="p-6">
                <?php
                global $wpdb;
                $tuition_fees = $wpdb->get_results($wpdb->prepare(
                    "SELECT tf.*, c.name as course_display_name, yl.name as year_level_name, yl.code as year_level_code, sem.seminar_name
                     FROM {$wpdb->prefix}insp_student_tuition_fees tf
                     LEFT JOIN {$wpdb->prefix}insp_student_courses c ON tf.course_id = c.id
                     LEFT JOIN {$wpdb->prefix}insp_student_year_levels yl ON tf.year_level_id = yl.id
                     LEFT JOIN {$wpdb->prefix}insp_student_seminars sem ON tf.seminar_id = sem.id
                     WHERE tf.student_id = %d AND tf.deleted_at IS NULL 
                     ORDER BY tf.date DESC",
                    $student->id
                ));
                ?>
                
                <div id="tuition-fees-table-container">
                    <?php include plugin_dir_path(__FILE__) . 'partials/tuition-fees-table.php'; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Forms -->
    <!-- Hours Modal -->
    <?php 
    // Get visible columns for dynamic form fields
    $visible_hours_columns = Student_Manager_Display_Options::get_visible_hours_columns();
    ?>
    <div id="hours-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4" id="hours-modal-title"><?php _e('Add Hours', 'student-manager'); ?></h3>
                <form id="hours-form">
                    <?php wp_nonce_field('student_manager_nonce', 'nonce'); ?>
                    <input type="hidden" id="hours-id" name="id" value="">
                    <input type="hidden" name="student_id" value="<?php echo esc_attr($student->id); ?>">
                    
                    <?php if ($visible_hours_columns['semester']): ?>
                    <div class="mb-4">
                        <label for="hours-semester" class="block text-sm font-medium text-gray-700"><?php _e('Semester', 'student-manager'); ?></label>
                        <input type="text" id="hours-semester" name="semester" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($visible_hours_columns['course']): ?>
                    <div class="mb-4">
                        <label for="hours-course" class="block text-sm font-medium text-gray-700"><?php _e('Course', 'student-manager'); ?></label>
                        <select id="hours-course" name="course_id" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <option value=""><?php _e('Select Course', 'student-manager'); ?></option>
                            <?php
                            $courses = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}insp_student_courses WHERE deleted_at IS NULL ORDER BY sort_order ASC, name ASC");
                            foreach ($courses as $course):
                            ?>
                                <option value="<?php echo esc_attr($course->id); ?>"><?php echo esc_html($course->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($visible_hours_columns['year_level']): ?>
                    <div class="mb-4">
                        <label for="hours-year-level" class="block text-sm font-medium text-gray-700"><?php _e('Year Level', 'student-manager'); ?></label>
                        <select id="hours-year-level" name="year_level_id" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <option value=""><?php _e('Select Year Level', 'student-manager'); ?></option>
                            <?php
                            $year_levels = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}insp_student_year_levels WHERE deleted_at IS NULL ORDER BY sort_order, name");
                            foreach ($year_levels as $year_level):
                            ?>
                                <option value="<?php echo esc_attr($year_level->id); ?>"><?php echo esc_html($year_level->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($visible_hours_columns['absence_days']): ?>
                    <div class="mb-4">
                        <label for="hours-absence" class="block text-sm font-medium text-gray-700"><?php _e('Absence Days', 'student-manager'); ?></label>
                        <input type="number" id="hours-absence" name="absence_days" min="0" step="0.5" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($visible_hours_columns['practice_minutes']): ?>
                    <div class="mb-4">
                        <label for="hours-practice" class="block text-sm font-medium text-gray-700"><?php _e('Practice Minutes', 'student-manager'); ?></label>
                        <input type="number" id="hours-practice" name="practice_minutes" min="0" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($visible_hours_columns['date']): ?>
                    <div class="mb-4">
                        <label for="hours-date" class="block text-sm font-medium text-gray-700"><?php _e('Date', 'student-manager'); ?></label>
                        <input type="date" id="hours-date" name="date" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($visible_hours_columns['type']): ?>
                    <div class="mb-4">
                        <label for="hours-type" class="block text-sm font-medium text-gray-700"><?php _e('Type', 'student-manager'); ?></label>
                        <input type="text" id="hours-type" name="type" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($visible_hours_columns['note']): ?>
                    <div class="mb-4">
                        <label for="hours-note" class="block text-sm font-medium text-gray-700"><?php _e('Note', 'student-manager'); ?></label>
                        <textarea id="hours-note" name="note" rows="3" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>
                    <?php endif; ?>
                    
                    <div class="flex justify-end space-x-3">
                        <button type="button" id="hours-cancel" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 border border-gray-300 rounded-md hover:bg-gray-200"><?php _e('Cancel', 'student-manager'); ?></button>
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md hover:bg-blue-700"><?php _e('Save', 'student-manager'); ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Exam Modal -->
    <div id="exam-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4" id="exam-modal-title"><?php _e('Add Exam', 'student-manager'); ?></h3>
                <form id="exam-form">
                    <?php wp_nonce_field('student_manager_nonce', 'nonce'); ?>
                    <input type="hidden" id="exam-id" name="id" value="">
                    <input type="hidden" name="student_id" value="<?php echo esc_attr($student->id); ?>">
                    
                    <div class="mb-4">
                        <label for="exam-course" class="block text-sm font-medium text-gray-700"><?php _e('Course', 'student-manager'); ?> <span class="text-red-500">*</span></label>
                        <select id="exam-course" name="course_id" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <option value=""><?php _e('Select course...', 'student-manager'); ?></option>
                            <?php 
                            $courses = Student_Manager_Courses::get_all_courses();
                            foreach ($courses as $course): ?>
                                <option value="<?php echo esc_attr($course->id); ?>"><?php echo esc_html($course->name . ' (' . $course->code . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label for="exam-type" class="block text-sm font-medium text-gray-700"><?php _e('Exam Type', 'student-manager'); ?></label>
                        <select id="exam-type" name="exam_type" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <option value=""><?php _e('Select exam type...', 'student-manager'); ?></option>
                            <?php 
                            $exam_types = Student_Manager_Database::get_exam_types();
                            foreach ($exam_types as $type): ?>
                                <option value="<?php echo esc_attr($type->name); ?>"><?php echo esc_html($type->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label for="exam-percentage" class="block text-sm font-medium text-gray-700"><?php _e('Percentage', 'student-manager'); ?></label>
                        <input type="number" id="exam-percentage" name="percentage" min="0" max="100" step="0.1" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label for="exam-date" class="block text-sm font-medium text-gray-700"><?php _e('Date', 'student-manager'); ?></label>
                        <input type="date" id="exam-date" name="date" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label for="exam-result" class="block text-sm font-medium text-gray-700"><?php _e('Result', 'student-manager'); ?></label>
                        <select id="exam-result" name="result" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <option value=""><?php _e('Select result...', 'student-manager'); ?></option>
                            <option value="pass"><?php _e('Pass', 'student-manager'); ?></option>
                            <option value="fail"><?php _e('Fail', 'student-manager'); ?></option>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label for="exam-score" class="block text-sm font-medium text-gray-700"><?php _e('Score', 'student-manager'); ?></label>
                        <input type="number" id="exam-score" name="score" min="0" max="100" step="0.01" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label for="exam-certificate" class="block text-sm font-medium text-gray-700"><?php _e('Certificate', 'student-manager'); ?></label>
                        <input type="text" id="exam-certificate" name="certificate" placeholder="<?php _e('Certificate ID or reference', 'student-manager'); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div class="flex justify-end space-x-3">
                        <button type="button" id="exam-cancel" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 border border-gray-300 rounded-md hover:bg-gray-200"><?php _e('Cancel', 'student-manager'); ?></button>
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md hover:bg-blue-700"><?php _e('Save', 'student-manager'); ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Seminar Modal -->
    <div id="seminar-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4" id="seminar-modal-title"><?php _e('Add Seminar', 'student-manager'); ?></h3>
                <form id="seminar-form">
                    <?php wp_nonce_field('student_manager_nonce', 'nonce'); ?>
                    <input type="hidden" id="seminar-id" name="id" value="">
                    <input type="hidden" name="student_id" value="<?php echo esc_attr($student->id); ?>">
                    
                    <div class="mb-4">
                        <label for="seminar-date" class="block text-sm font-medium text-gray-700"><?php _e('Start Date', 'student-manager'); ?></label>
                        <input type="date" id="seminar-date" name="date" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label for="seminar-end-date" class="block text-sm font-medium text-gray-700"><?php _e('End Date', 'student-manager'); ?> <span class="text-gray-500 text-xs"><?php _e('(optional - for multi-day seminars)', 'student-manager'); ?></span></label>
                        <input type="date" id="seminar-end-date" name="end_date" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label for="seminar-name" class="block text-sm font-medium text-gray-700"><?php _e('Seminar Name', 'student-manager'); ?></label>
                        <input type="text" id="seminar-name" name="seminar_name" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label for="seminar-year-level" class="block text-sm font-medium text-gray-700"><?php _e('Year Level', 'student-manager'); ?></label>
                        <select id="seminar-year-level" name="year_level_id" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <option value=""><?php _e('Select Year Level', 'student-manager'); ?></option>
                            <?php
                            $year_levels = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}insp_student_year_levels WHERE deleted_at IS NULL ORDER BY sort_order, name");
                            foreach ($year_levels as $year_level):
                            ?>
                                <option value="<?php echo esc_attr($year_level->id); ?>"><?php echo esc_html($year_level->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label for="seminar-hours" class="block text-sm font-medium text-gray-700"><?php _e('Hours', 'student-manager'); ?></label>
                        <input type="number" id="seminar-hours" name="hours" min="0" step="0.5" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label for="seminar-certificate" class="block text-sm font-medium text-gray-700"><?php _e('Certificate', 'student-manager'); ?></label>
                        <textarea id="seminar-certificate" name="certificate" rows="2" placeholder="<?php _e('Certificate details or number...', 'student-manager'); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>
                    
                    <div class="mb-4">
                        <div class="flex items-center">
                            <input type="checkbox" id="seminar-participated" name="participated" value="1" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label for="seminar-participated" class="ml-2 block text-sm font-medium text-gray-700"><?php _e('Participated', 'student-manager'); ?></label>
                        </div>
                        <p class="mt-1 text-sm text-gray-500"><?php _e('Check if the student participated in this seminar', 'student-manager'); ?></p>
                    </div>
                    
                    <div class="mb-4">
                        <label for="seminar-note" class="block text-sm font-medium text-gray-700"><?php _e('Note', 'student-manager'); ?></label>
                        <textarea id="seminar-note" name="note" rows="3" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>
                    
                    <div class="flex justify-end space-x-3">
                        <button type="button" id="seminar-cancel" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 border border-gray-300 rounded-md hover:bg-gray-200"><?php _e('Cancel', 'student-manager'); ?></button>
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md hover:bg-blue-700"><?php _e('Save', 'student-manager'); ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Tuition Fee Modal -->
    <div id="tuition-fee-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4" id="tuition-fee-modal-title"><?php _e('Add Tuition Fee', 'student-manager'); ?></h3>
                <form id="tuition-fee-form">
                    <?php wp_nonce_field('student_manager_nonce', 'nonce'); ?>
                    <input type="hidden" id="tuition-fee-id" name="id" value="">
                    <input type="hidden" name="student_id" value="<?php echo esc_attr($student->id); ?>">
                    
                    <div class="mb-4">
                        <label for="tuition-fee-course" class="block text-sm font-medium text-gray-700"><?php _e('Course', 'student-manager'); ?></label>
                        <select id="tuition-fee-course" name="course_id" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <option value=""><?php _e('Select Course', 'student-manager'); ?></option>
                            <?php
                            $courses = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}insp_student_courses WHERE deleted_at IS NULL ORDER BY sort_order ASC, name ASC");
                            foreach ($courses as $course):
                            ?>
                                <option value="<?php echo esc_attr($course->id); ?>"><?php echo esc_html($course->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label for="tuition-fee-year-level" class="block text-sm font-medium text-gray-700"><?php _e('Year Level', 'student-manager'); ?></label>
                        <select id="tuition-fee-year-level" name="year_level_id" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <option value=""><?php _e('Select Year Level', 'student-manager'); ?></option>
                            <?php
                            $year_levels = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}insp_student_year_levels WHERE deleted_at IS NULL ORDER BY sort_order ASC");
                            foreach ($year_levels as $level):
                            ?>
                                <option value="<?php echo esc_attr($level->id); ?>"><?php echo esc_html($level->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label for="tuition-fee-seminar" class="block text-sm font-medium text-gray-700"><?php _e('Seminar', 'student-manager'); ?> <span class="text-gray-500 text-xs"><?php _e('(optional)', 'student-manager'); ?></span></label>
                        <select id="tuition-fee-seminar" name="seminar_id" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <option value=""><?php _e('Select Seminar', 'student-manager'); ?></option>
                            <?php
                            $seminars = $wpdb->get_results($wpdb->prepare(
                                "SELECT id, seminar_name, date FROM {$wpdb->prefix}insp_student_seminars WHERE student_id = %d AND deleted_at IS NULL ORDER BY date DESC, seminar_name ASC",
                                $student->id
                            ));
                            foreach ($seminars as $seminar):
                            ?>
                                <option value="<?php echo esc_attr($seminar->id); ?>"><?php echo esc_html($seminar->seminar_name . ' (' . mysql2date(get_option('date_format'), $seminar->date) . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2"><?php _e('Payment Type', 'student-manager'); ?></label>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input type="radio" name="payment_type" value="full" id="payment-type-full" checked class="mr-2">
                                <span><?php _e('New Fee (Full amount)', 'student-manager'); ?></span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="payment_type" value="installment" id="payment-type-installment" class="mr-2">
                                <span><?php _e('Payment for existing fee', 'student-manager'); ?></span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="mb-4 hidden" id="parent-fee-selector">
                        <label for="tuition-fee-parent" class="block text-sm font-medium text-gray-700"><?php _e('Select Existing Fee', 'student-manager'); ?></label>
                        <select id="tuition-fee-parent" name="parent_fee_id" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <option value=""><?php _e('Select Fee', 'student-manager'); ?></option>
                        </select>
                        <p class="mt-1 text-sm text-gray-500" id="remaining-amount-display"></p>
                    </div>
                    
                    <div class="mb-4" id="total-amount-field">
                        <label for="tuition-fee-total-amount" class="block text-sm font-medium text-gray-700"><?php _e('Total Amount Payable (Ft)', 'student-manager'); ?></label>
                        <input type="number" id="tuition-fee-total-amount" name="total_amount" min="0" step="0.01" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label for="tuition-fee-paid-amount" class="block text-sm font-medium text-gray-700" id="paid-amount-label"><?php _e('Paid Amount (Ft)', 'student-manager'); ?></label>
                        <input type="number" id="tuition-fee-paid-amount" name="paid_amount" min="0" step="0.01" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label for="tuition-fee-date" class="block text-sm font-medium text-gray-700"><?php _e('Date', 'student-manager'); ?></label>
                        <input type="date" id="tuition-fee-date" name="date" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label for="tuition-fee-note" class="block text-sm font-medium text-gray-700"><?php _e('Note', 'student-manager'); ?></label>
                        <textarea id="tuition-fee-note" name="note" rows="3" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>
                    
                    <div class="flex justify-end space-x-3">
                        <button type="button" id="tuition-fee-cancel" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 border border-gray-300 rounded-md hover:bg-gray-200"><?php _e('Cancel', 'student-manager'); ?></button>
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md hover:bg-blue-700"><?php _e('Save', 'student-manager'); ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        // Hours functionality
        $('#add-hours-btn').on('click', function() {
            $('#hours-modal-title').text('<?php _e('Add Hours', 'student-manager'); ?>');
            $('#hours-form')[0].reset();
            $('#hours-id').val('');
            $('#hours-modal').removeClass('hidden');
        });
        
        $(document).on('click', '.edit-hours-btn', function() {
            var id = $(this).data('id');
            var semester = $(this).data('semester');
            var course = $(this).data('course');
            var absence = $(this).data('absence');
            var practice = $(this).data('practice');
            var yearLevel = $(this).data('year-level');
            var date = $(this).data('date');
            var type = $(this).data('type');
            var note = $(this).data('note');
            
            $('#hours-modal-title').text('<?php _e('Edit Hours', 'student-manager'); ?>');
            $('#hours-id').val(id);
            
            // Set values only for visible fields
            if ($('#hours-semester').length) $('#hours-semester').val(semester);
            if ($('#hours-course').length) $('#hours-course').val(course);
            if ($('#hours-year-level').length) $('#hours-year-level').val(yearLevel);
            if ($('#hours-absence').length) $('#hours-absence').val(absence);
            if ($('#hours-practice').length) $('#hours-practice').val(practice);
            if ($('#hours-date').length) $('#hours-date').val(date);
            if ($('#hours-type').length) $('#hours-type').val(type);
            if ($('#hours-note').length) $('#hours-note').val(note);
            
            $('#hours-modal').removeClass('hidden');
        });
        
        $('#hours-cancel').on('click', function() {
            $('#hours-modal').addClass('hidden');
        });
        
        $('#hours-form').on('submit', function(e) {
            e.preventDefault();
            console.log('Hours form submitted');
            
            var formData = $(this).serialize() + '&action=save_hours';
            console.log('Form data:', formData);
            
            $.ajax({
                url: studentManager.ajaxUrl,
                type: 'POST',
                data: formData,
                beforeSend: function() {
                    console.log('AJAX request starting...');
                    $('#hours-form button[type="submit"]').prop('disabled', true).text('<?php _e('Saving...', 'student-manager'); ?>');
                },
                success: function(response) {
                    console.log('AJAX success response:', response);
                    if (response.success) {
                        console.log('Response success is true, showing message and closing modal');
                        // Show success message
                        var successMessage = $('<div class="fixed top-4 right-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded shadow-lg z-50">' + 
                            '<div class="flex items-center">' +
                            '<svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">' +
                            '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>' +
                            '</svg>' +
                            (response.data.message || '<?php _e('Hours saved successfully.', 'student-manager'); ?>') +
                            '</div></div>');
                        
                        $('body').append(successMessage);
                        setTimeout(function() {
                            successMessage.fadeOut(function() {
                                $(this).remove();
                            });
                        }, 3000);
                        
                        // Close modal and update table dynamically
                        console.log('Closing modal...');
                        $('#hours-modal').addClass('hidden');
                        
                        // Update the hours table without page reload
                        console.log('Updating hours table...');
                        updateHoursTable();
                    } else {
                        console.log('Response success is false:', response.data);
                        alert(response.data.message || '<?php _e('Error saving hours data.', 'student-manager'); ?>');
                    }
                },
                error: function(xhr, status, error) {
                    console.log('AJAX error:', xhr, status, error);
                    console.log('Response text:', xhr.responseText);
                    alert('<?php _e('Error saving hours data.', 'student-manager'); ?>');
                },
                complete: function() {
                    console.log('AJAX request completed');
                    $('#hours-form button[type="submit"]').prop('disabled', false).text('<?php _e('Save', 'student-manager'); ?>');
                }
            });
        });
        
        $(document).on('click', '.delete-hours-btn', function() {
            if (confirm('<?php _e('Are you sure you want to delete this hours record?', 'student-manager'); ?>')) {
                var id = $(this).data('id');
                
                $.ajax({
                    url: studentManager.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'delete_hours',
                        nonce: $('[name="nonce"]').val(),
                        id: id
                    },
                    success: function(response) {
                        if (response.success) {
                            updateHoursTable();
                        } else {
                            alert(response.data.message || '<?php _e('Error deleting hours data.', 'student-manager'); ?>');
                        }
                    }
                });
            }
        });
        
        // Exam functionality
        $('#add-exam-btn').on('click', function() {
            $('#exam-modal-title').text('<?php _e('Add Exam', 'student-manager'); ?>');
            $('#exam-form')[0].reset();
            $('#exam-id').val('');
            $('#exam-modal').removeClass('hidden');
        });
        
        $(document).on('click', '.edit-exam-btn', function() {
            var id = $(this).data('id');
            var courseId = $(this).data('course-id');
            var examType = $(this).data('exam-type');
            var percentage = $(this).data('percentage');
            var date = $(this).data('date');
            var result = $(this).data('result');
            var score = $(this).data('score');
            var certificate = $(this).data('certificate');
            
            $('#exam-modal-title').text('<?php _e('Edit Exam', 'student-manager'); ?>');
            $('#exam-id').val(id);
            $('#exam-course').val(courseId);
            $('#exam-type').val(examType);
            $('#exam-percentage').val(percentage);
            $('#exam-date').val(date);
            $('#exam-result').val(result);
            $('#exam-score').val(score);
            $('#exam-certificate').val(certificate);
            $('#exam-modal').removeClass('hidden');
        });
        
        $('#exam-cancel').on('click', function() {
            $('#exam-modal').addClass('hidden');
        });
        
        $('#exam-form').on('submit', function(e) {
            e.preventDefault();
            
            $.ajax({
                url: studentManager.ajaxUrl,
                type: 'POST',
                data: $(this).serialize() + '&action=save_exam',
                beforeSend: function() {
                    $('#exam-form button[type="submit"]').prop('disabled', true).text('<?php _e('Saving...', 'student-manager'); ?>');
                },
                success: function(response) {
                    if (response.success) {
                        // Show success message
                        var successMessage = $('<div class="fixed top-4 right-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded shadow-lg z-50">' + 
                            '<div class="flex items-center">' +
                            '<svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">' +
                            '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>' +
                            '</svg>' +
                            (response.data.message || '<?php _e('Exam saved successfully.', 'student-manager'); ?>') +
                            '</div></div>');
                        
                        $('body').append(successMessage);
                        setTimeout(function() {
                            successMessage.fadeOut(function() {
                                $(this).remove();
                            });
                        }, 3000);
                        
                        // Close modal and update table dynamically
                        $('#exam-modal').addClass('hidden');
                        
                        // Update the exams table without page reload
                        updateExamsTable();
                    } else {
                        alert(response.data.message || '<?php _e('Error saving exam data.', 'student-manager'); ?>');
                    }
                },
                complete: function() {
                    $('#exam-form button[type="submit"]').prop('disabled', false).text('<?php _e('Save', 'student-manager'); ?>');
                }
            });
        });
        
        $(document).on('click', '.delete-exam-btn', function() {
            if (confirm('<?php _e('Are you sure you want to delete this exam record?', 'student-manager'); ?>')) {
                var id = $(this).data('id');
                
                $.ajax({
                    url: studentManager.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'delete_exam',
                        nonce: $('[name="nonce"]').val(),
                        id: id
                    },
                    success: function(response) {
                        if (response.success) {
                            updateExamsTable();
                        } else {
                            alert(response.data.message || '<?php _e('Error deleting exam data.', 'student-manager'); ?>');
                        }
                    }
                });
            }
        });
        
        // Seminar functionality
        $('#add-seminar-btn').on('click', function() {
            $('#seminar-modal-title').text('<?php _e('Add Seminar', 'student-manager'); ?>');
            $('#seminar-form')[0].reset();
            $('#seminar-id').val('');
            $('#seminar-modal').removeClass('hidden');
        });
        
        $(document).on('click', '.edit-seminar-btn', function() {
            var id = $(this).data('id');
            var date = $(this).data('date');
            var endDate = $(this).data('end-date');
            var name = $(this).data('name');
            var hours = $(this).data('hours');
            var certificate = $(this).data('certificate');
            var participated = $(this).data('participated');
            var note = $(this).data('note');
            var yearLevel = $(this).data('year-level');
            
            $('#seminar-modal-title').text('<?php _e('Edit Seminar', 'student-manager'); ?>');
            $('#seminar-id').val(id);
            $('#seminar-date').val(date);
            $('#seminar-end-date').val(endDate || '');
            $('#seminar-name').val(name);
            $('#seminar-year-level').val(yearLevel);
            $('#seminar-hours').val(hours);
            $('#seminar-certificate').val(certificate);
            $('#seminar-participated').prop('checked', participated == '1');
            $('#seminar-note').val(note);
            $('#seminar-modal').removeClass('hidden');
        });
        
        $('#seminar-cancel').on('click', function() {
            $('#seminar-modal').addClass('hidden');
        });
        
        $('#seminar-form').on('submit', function(e) {
            e.preventDefault();
            
            $.ajax({
                url: studentManager.ajaxUrl,
                type: 'POST',
                data: $(this).serialize() + '&action=save_seminar',
                beforeSend: function() {
                    $('#seminar-form button[type="submit"]').prop('disabled', true).text('<?php _e('Saving...', 'student-manager'); ?>');
                },
                success: function(response) {
                    if (response.success) {
                        // Show success message
                        var successMessage = $('<div class="fixed top-4 right-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded shadow-lg z-50">' + 
                            '<div class="flex items-center">' +
                            '<svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">' +
                            '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>' +
                            '</svg>' +
                            (response.data.message || '<?php _e('Seminar saved successfully.', 'student-manager'); ?>') +
                            '</div></div>');
                        
                        $('body').append(successMessage);
                        setTimeout(function() {
                            successMessage.fadeOut(function() {
                                $(this).remove();
                            });
                        }, 3000);
                        
                        // Close modal and update table dynamically
                        $('#seminar-modal').addClass('hidden');
                        
                        // Update the seminars table without page reload
                        updateSeminarsTable();
                    } else {
                        alert(response.data.message || '<?php _e('Error saving seminar data.', 'student-manager'); ?>');
                    }
                },
                complete: function() {
                    $('#seminar-form button[type="submit"]').prop('disabled', false).text('<?php _e('Save', 'student-manager'); ?>');
                }
            });
        });
        
        $(document).on('click', '.delete-seminar-btn', function() {
            if (confirm('<?php _e('Are you sure you want to delete this seminar record?', 'student-manager'); ?>')) {
                var id = $(this).data('id');
                
                $.ajax({
                    url: studentManager.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'delete_seminar',
                        nonce: $('[name="nonce"]').val(),
                        id: id
                    },
                    success: function(response) {
                        if (response.success) {
                            updateSeminarsTable();
                        } else {
                            alert(response.data.message || '<?php _e('Error deleting seminar data.', 'student-manager'); ?>');
                        }
                    }
                });
            }
        });
        
        // Tuition Fee functionality
        $('#add-tuition-fee-btn').on('click', function() {
            $('#tuition-fee-modal-title').text('<?php _e('Add Tuition Fee', 'student-manager'); ?>');
            $('#tuition-fee-form')[0].reset();
            $('#tuition-fee-id').val('');
            $('#payment-type-full').prop('checked', true);
            $('#parent-fee-selector').addClass('hidden');
            $('#total-amount-field').removeClass('hidden');
            $('#tuition-fee-total-amount').prop('required', true);
            $('#paid-amount-label').text('<?php _e('Paid Amount (Ft)', 'student-manager'); ?>');
            $('#tuition-fee-modal').removeClass('hidden');
            loadParentFees();
        });
        
        // Payment type change handler
        $('input[name="payment_type"]').on('change', function() {
            if ($(this).val() === 'installment') {
                $('#parent-fee-selector').removeClass('hidden');
                $('#total-amount-field').addClass('hidden');
                $('#tuition-fee-total-amount').prop('required', false).val('');
                $('#paid-amount-label').text('<?php _e('Payment Amount (Ft)', 'student-manager'); ?>');
            } else {
                $('#parent-fee-selector').addClass('hidden');
                $('#total-amount-field').removeClass('hidden');
                $('#tuition-fee-total-amount').prop('required', true);
                $('#paid-amount-label').text('<?php _e('Paid Amount (Ft)', 'student-manager'); ?>');
            }
        });
        
        // Load parent fees into dropdown
        function loadParentFees(callback) {
            $.ajax({
                url: studentManager.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'get_parent_fees',
                    nonce: $('[name="nonce"]').val(),
                    student_id: <?php echo intval($student->id); ?>
                },
                success: function(response) {
                    if (response.success) {
                        var options = '<option value=""><?php _e('Select Fee', 'student-manager'); ?></option>';
                        $.each(response.data.fees, function(index, fee) {
                            var label = fee.description + ' - <?php _e('Remaining', 'student-manager'); ?>: ' + fee.remaining + ' Ft';
                            options += '<option value="' + fee.id + '" data-remaining="' + fee.remaining + '">' + label + '</option>';
                        });
                        $('#tuition-fee-parent').html(options);
                        
                        // Call callback after options are loaded
                        if (callback && typeof callback === 'function') {
                            callback();
                        }
                    }
                }
            });
        }
        
        // Show remaining amount when parent fee selected
        $('#tuition-fee-parent').on('change', function() {
            var remaining = $(this).find('option:selected').data('remaining');
            if (remaining) {
                $('#remaining-amount-display').text('<?php _e('Remaining to pay', 'student-manager'); ?>: ' + remaining + ' Ft');
            } else {
                $('#remaining-amount-display').text('');
            }
        });
        
        // Add Payment button - quick access to installment payment
        $(document).on('click', '.add-payment-btn', function() {
            var parentId = $(this).data('parent-id');
            var description = $(this).data('description');
            var remaining = $(this).data('remaining');
            var courseId = $(this).data('course-id');
            var yearLevelId = $(this).data('year-level-id');
            var seminarId = $(this).data('seminar-id');
            
            $('#tuition-fee-modal-title').text('<?php _e('Add Payment', 'student-manager'); ?> - ' + description);
            $('#tuition-fee-form')[0].reset();
            $('#tuition-fee-id').val('');
            
            // Pre-fill parent record data
            if (courseId) $('#tuition-fee-course').val(courseId);
            if (yearLevelId) $('#tuition-fee-year-level').val(yearLevelId);
            if (seminarId) $('#tuition-fee-seminar').val(seminarId);
            
            $('#payment-type-installment').prop('checked', true);
            $('#parent-fee-selector').removeClass('hidden');
            $('#total-amount-field').addClass('hidden');
            $('#tuition-fee-total-amount').prop('required', false);
            $('#paid-amount-label').text('<?php _e('Payment Amount (Ft)', 'student-manager'); ?>');
            
            // Load parent fees and select the correct one after loading
            loadParentFees(function() {
                $('#tuition-fee-parent').val(parentId).trigger('change');
            });
            
            $('#tuition-fee-modal').removeClass('hidden');
        });
        
        $(document).on('click', '.edit-tuition-fee-btn', function() {
            var id = $(this).data('id');
            var courseId = $(this).data('course-id');
            var yearLevelId = $(this).data('year-level-id');
            var seminarId = $(this).data('seminar-id');
            var totalAmount = $(this).data('total-amount');
            var paidAmount = $(this).data('paid-amount');
            var date = $(this).data('date');
            var note = $(this).data('note');
            
            $('#tuition-fee-modal-title').text('<?php _e('Edit Tuition Fee', 'student-manager'); ?>');
            $('#tuition-fee-id').val(id);
            $('#tuition-fee-course').val(courseId || '');
            $('#tuition-fee-year-level').val(yearLevelId || '');
            $('#tuition-fee-seminar').val(seminarId || '');
            $('#tuition-fee-total-amount').val(totalAmount);
            $('#tuition-fee-paid-amount').val(paidAmount);
            $('#tuition-fee-date').val(date);
            $('#tuition-fee-note').val(note);
            $('#payment-type-full').prop('checked', true);
            $('#parent-fee-selector').addClass('hidden');
            $('#total-amount-field').removeClass('hidden');
            $('#tuition-fee-modal').removeClass('hidden');
        });
        
        $('#tuition-fee-cancel').on('click', function() {
            $('#tuition-fee-modal').addClass('hidden');
        });
        
        $('#tuition-fee-form').on('submit', function(e) {
            e.preventDefault();
            
            $.ajax({
                url: studentManager.ajaxUrl,
                type: 'POST',
                data: $(this).serialize() + '&action=save_tuition_fee',
                beforeSend: function() {
                    $('#tuition-fee-form button[type="submit"]').prop('disabled', true).text('<?php _e('Saving...', 'student-manager'); ?>');
                },
                success: function(response) {
                    if (response.success) {
                        // Show success message
                        var successMessage = $('<div class="fixed top-4 right-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded shadow-lg z-50">' + 
                            '<div class="flex items-center">' +
                            '<svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">' +
                            '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>' +
                            '</svg>' +
                            (response.data.message || '<?php _e('Tuition fee saved successfully.', 'student-manager'); ?>') +
                            '</div></div>');
                        
                        $('body').append(successMessage);
                        setTimeout(function() {
                            successMessage.fadeOut(function() {
                                $(this).remove();
                            });
                        }, 3000);
                        
                        // Close modal and update table dynamically
                        $('#tuition-fee-modal').addClass('hidden');
                        
                        // Update the tuition fees table without page reload
                        updateTuitionFeesTable();
                    } else {
                        alert(response.data.message || '<?php _e('Error saving tuition fee data.', 'student-manager'); ?>');
                    }
                },
                complete: function() {
                    $('#tuition-fee-form button[type="submit"]').prop('disabled', false).text('<?php _e('Save', 'student-manager'); ?>');
                }
            });
        });
        
        $(document).on('click', '.delete-tuition-fee-btn', function() {
            if (confirm('<?php _e('Are you sure you want to delete this tuition fee record?', 'student-manager'); ?>')) {
                var id = $(this).data('id');
                
                $.ajax({
                    url: studentManager.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'delete_tuition_fee',
                        nonce: $('[name="nonce"]').val(),
                        id: id
                    },
                    success: function(response) {
                        if (response.success) {
                            updateTuitionFeesTable();
                        } else {
                            alert(response.data.message || '<?php _e('Error deleting tuition fee data.', 'student-manager'); ?>');
                        }
                    }
                });
            }
        });
        
        // Dynamic table update functions
        function updateHoursTable() {
            $.ajax({
                url: studentManager.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'get_student_hours',
                    nonce: $('[name="nonce"]').val(),
                    student_id: <?php echo $student->id; ?>
                },
                success: function(response) {
                    if (response.success && response.data.html) {
                        $('#hours-table-container').html(response.data.html);
                    }
                }
            });
        }
        
        function updateExamsTable() {
            $.ajax({
                url: studentManager.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'get_student_exams',
                    nonce: $('[name="nonce"]').val(),
                    student_id: <?php echo $student->id; ?>
                },
                success: function(response) {
                    if (response.success && response.data.html) {
                        $('#exams-table-container').html(response.data.html);
                    }
                }
            });
        }
        
        function updateSeminarsTable() {
            $.ajax({
                url: studentManager.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'get_student_seminars',
                    nonce: $('[name="nonce"]').val(),
                    student_id: <?php echo $student->id; ?>
                },
                success: function(response) {
                    if (response.success && response.data.html) {
                        $('#seminars-table-container').html(response.data.html);
                    }
                }
            });
        }
        
        function updateTuitionFeesTable() {
            $.ajax({
                url: studentManager.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'get_student_tuition_fees',
                    nonce: $('[name="nonce"]').val(),
                    student_id: <?php echo $student->id; ?>
                },
                success: function(response) {
                    if (response.success && response.data.html) {
                        $('#tuition-fees-table-container').html(response.data.html);
                    }
                }
            });
        }

        // Table sorting functionality
        $('.sortable').on('click', function() {
            var table = $(this).closest('table');
            var tbody = table.find('tbody');
            var rows = tbody.find('tr').toArray();
            var column = $(this).data('column');
            var currentSort = $(this).data('sort') || 'none';
            var newSort = currentSort === 'asc' ? 'desc' : 'asc';
            
            function getCellValue(row, column) {
                var cell = $(row).find('td').eq($(row).closest('table').find('th[data-column="' + column + '"]').index());
                return cell.text().trim();
            }
            
            // Reset all sort icons in this table
            table.find('.sortable .sort-icon').text('↕');
            table.find('.sortable').removeData('sort');
            
            // Set new sort direction
            $(this).data('sort', newSort);
            $(this).find('.sort-icon').text(newSort === 'asc' ? '↑' : '↓');
            
            // Sort rows
            rows.sort(function(a, b) {
                var aVal = getCellValue(a, column);
                var bVal = getCellValue(b, column);
                
                // Handle different data types
                if (column === 'date') {
                    aVal = new Date(aVal);
                    bVal = new Date(bVal);
                } else if (column === 'percentage' || column === 'absence' || column === 'practice' || column === 'hours' || column === 'total_amount' || column === 'paid_amount' || column === 'due_amount') {
                    aVal = parseFloat(aVal) || 0;
                    bVal = parseFloat(bVal) || 0;
                } else if (column === 'participated') {
                    aVal = aVal.toLowerCase().includes('yes') || aVal.toLowerCase().includes('igen') ? 1 : 0;
                    bVal = bVal.toLowerCase().includes('yes') || bVal.toLowerCase().includes('igen') ? 1 : 0;
                } else {
                    aVal = aVal.toLowerCase();
                    bVal = bVal.toLowerCase();
                }
                
                if (newSort === 'asc') {
                    return aVal > bVal ? 1 : aVal < bVal ? -1 : 0;
                } else {
                    return aVal < bVal ? 1 : aVal > bVal ? -1 : 0;
                }
            });
            
            // Reorder rows in DOM
            $.each(rows, function(index, row) {
                tbody.append(row);
            });
        });
        
        function getCellValue(row, column) {
            var columnIndex = $(row).closest('table').find('thead th[data-column="' + column + '"]').index();
            var cell = $(row).find('td').eq(columnIndex);
            
            // Handle special cases
            if (column === 'percentage') {
                // Extract percentage from badge
                var text = cell.text().trim();
                return text.replace('%', '');
            } else if (column === 'absence') {
                // Get numeric value
                return cell.text().trim();
            } else if (column === 'practice' || column === 'hours') {
                // Get numeric value
                return cell.text().trim();
            } else if (column === 'participated') {
                // Check for participation status
                return cell.text().trim();
            } else if (column === 'date') {
                // Get date value - try to parse from display format
                var dateText = cell.text().trim();
                return dateText;
            }
            
            return cell.text().trim();
        }
    });
    </script>
    
    
    <!-- Audit Tab -->
    <div id="audit" class="tab-content">
        <div class="postbox">
            <div class="postbox-header">
                <h3><?php _e('Activity Log', 'student-manager'); ?></h3>
            </div>
            <div class="inside">
                <?php
                // Get audit logs for this student using the new student_id field
                $audit_logs = array();
                if (class_exists('Student_Manager_Audit_Logger')) {
                    try {
                        $audit_logs = Student_Manager_Audit_Logger::get_student_audit_logs_simple($student->id, 50);
                    } catch (Exception $e) {
                        // Silently handle missing audit table
                        $audit_logs = array();
                    }
                }
                
                if (!empty($audit_logs)) {
                    echo '<div class="audit-log-container">';
                    echo '<style>
                        .audit-log-container { max-height: 500px; overflow-y: auto; }
                        .audit-entry { padding: 12px; border-bottom: 1px solid #e1e1e1; display: flex; align-items: flex-start; gap: 12px; }
                        .audit-entry:last-child { border-bottom: none; }
                        .audit-icon { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }
                        .audit-icon.create { background: #d1ecf1; color: #0c5460; }
                        .audit-icon.update { background: #fff3cd; color: #856404; }
                        .audit-icon.delete { background: #f8d7da; color: #721c24; }
                        .audit-content { flex: 1; }
                        .audit-action { font-weight: 600; color: #23282d; margin-bottom: 4px; }
                        .audit-details { color: #666; font-size: 13px; margin-bottom: 4px; }
                        .audit-meta { color: #999; font-size: 12px; }
                        .audit-changes { background: #f8f9fa; padding: 8px; border-radius: 4px; margin-top: 8px; font-size: 12px; }
                        .audit-changes strong { color: #495057; }
                    </style>';
                    
                    foreach ($audit_logs as $log) {
                        $icon_class = 'create';
                        $icon = '➕';
                        
                        if (strpos($log->action, 'update') !== false) {
                            $icon_class = 'update';
                            $icon = '✏️';
                        } elseif (strpos($log->action, 'delete') !== false) {
                            $icon_class = 'delete';
                            $icon = '🗑️';
                        }
                        
                        echo '<div class="audit-entry">';
                        echo '<div class="audit-icon ' . $icon_class . '">' . $icon . '</div>';
                        echo '<div class="audit-content">';
                        echo '<div class="audit-action">' . esc_html(ucfirst(str_replace('_', ' ', $log->action))) . '</div>';
                        echo '<div class="audit-details">' . esc_html($log->entity_type) . '</div>';
                        
                        if (!empty($log->payload)) {
                            $payload = json_decode($log->payload, true);
                            if ($payload) {
                                echo '<div class="audit-changes">';
                                echo '<strong>' . __('Details:', 'student-manager') . '</strong><br>';
                                foreach ($payload as $field => $value) {
                                    if (is_array($value) && isset($value['old'], $value['new'])) {
                                        echo sprintf(
                                            '<strong>%s:</strong> %s → %s<br>',
                                            esc_html($field),
                                            esc_html($value['old'] ?: '(empty)'),
                                            esc_html($value['new'] ?: '(empty)')
                                        );
                                    } else {
                                        echo sprintf(
                                            '<strong>%s:</strong> %s<br>',
                                            esc_html($field),
                                            esc_html($value)
                                        );
                                    }
                                }
                                echo '</div>';
                            }
                        }
                        
                        echo '<div class="audit-meta">';
                        echo sprintf(
                            __('By %s on %s', 'student-manager'),
                            esc_html($log->changed_by ? get_userdata($log->changed_by)->user_login : 'System'),
                            mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $log->changed_at)
                        );
                        echo '</div>';
                        echo '</div>';
                        echo '</div>';
                    }
                    
                    echo '</div>';
                } else {
                    echo '<div style="text-align: center; padding: 40px; color: #666;">';
                    echo '<p>' . __('No activity recorded for this student yet.', 'student-manager') . '</p>';
                    echo '<p style="font-size: 14px;">' . __('Activity will appear here when student data is created, updated, or deleted.', 'student-manager') . '</p>';
                    echo '</div>';
                }
                ?>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Tab switching
    $('.nav-tab').on('click', function(e) {
        e.preventDefault();
        
        var target = $(this).attr('href');
        
        // Update tab states
        $('.nav-tab').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');
        
        // Update content visibility
        $('.tab-content').removeClass('active');
        $(target).addClass('active');
    });
});
</script>
