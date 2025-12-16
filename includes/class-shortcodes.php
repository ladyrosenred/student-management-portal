<?php
/**
 * Student Manager Shortcodes
 * 
 * Handles all shortcodes for displaying student data on frontend
 * 
 * @package StudentManager
 * @version 1.3.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_Shortcodes {
    
    public function __construct() {
        add_action('init', array($this, 'register_shortcodes'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_styles'));
        add_action('wp_head', array($this, 'enqueue_styles_in_head'));
    }
    
    /**
     * Register all shortcodes
     */
    public function register_shortcodes() {
        add_shortcode('student_data', array($this, 'student_data_shortcode'));
        add_shortcode('student_hours', array($this, 'student_hours_shortcode'));
        add_shortcode('student_exams', array($this, 'student_exams_shortcode'));
        add_shortcode('student_seminars', array($this, 'student_seminars_shortcode'));
        add_shortcode('student_tuition_fees', array($this, 'student_tuition_fees_shortcode'));
        add_shortcode('student_documents', array($this, 'student_documents_shortcode'));
        add_shortcode('student_schedule', array($this, 'student_schedule_shortcode'));
        add_shortcode('student_shortcodes_menu', array($this, 'student_shortcodes_menu_shortcode'));
        
        // Only register student_register shortcode if auto-creation is enabled
        $settings = get_option('student_manager_settings', array());
        if (!empty($settings['auto_create_students'])) {
            add_shortcode('student_register', array($this, 'student_register_shortcode'));
        }
    }
    
    /**
     * Enqueue Tailwind CSS for frontend
     */
    public function enqueue_frontend_styles() {
        global $post;
        
        // Get content from multiple sources to ensure we catch all shortcodes
        $content = '';
        if ($post && isset($post->post_content)) {
            $content = $post->post_content;
        }
        
        // Also check the current page content if available
        if (empty($content) && is_singular()) {
            $current_post = get_post();
            if ($current_post) {
                $content = $current_post->post_content;
            }
        }
        
        // If we still don't have content, check if we're on a page that might use shortcodes
        if (empty($content)) {
            $content = get_the_content();
        }
        
        $settings = get_option('student_manager_settings', array());
        
        $has_student_shortcodes = has_shortcode($content, 'student_data') ||
            has_shortcode($content, 'student_hours') ||
            has_shortcode($content, 'student_exams') ||
            has_shortcode($content, 'student_seminars') ||
            has_shortcode($content, 'student_tuition_fees') ||
            has_shortcode($content, 'student_documents') ||
            has_shortcode($content, 'student_schedule') ||
            has_shortcode($content, 'student_shortcodes_menu');
            
        // Only check for student_register if auto-creation is enabled
        if (!empty($settings['auto_create_students'])) {
            $has_student_shortcodes = $has_student_shortcodes || has_shortcode($content, 'student_register');
        }
        
        // Always load CSS if we're on admin pages or if shortcodes are detected
        if ($has_student_shortcodes || is_admin()) {
            wp_enqueue_script(
                'tailwindcss',
                'https://cdn.tailwindcss.com',
                [],
                null,
                true
            );
            
            // Add custom CSS to prevent conflicts with theme styles
            wp_add_inline_style('tailwindcss', '
                .student-manager-container h3:not(.text-lg),
                .student-manager-container h4,
                .student-manager-container h5,
                .student-manager-container h6 {
                    font-size: inherit !important;
                    line-height: inherit !important;
                    margin: inherit !important;
                    font-weight: inherit !important;
                }
                
                /* Allow header styling for shortcode headers */
                .student-manager-container h2.text-2xl {
                    font-size: 1.5rem !important;
                    font-weight: 700 !important;
                    color: white !important;
                    line-height: 2rem !important;
                }
                
                .student-manager-container h3.text-lg {
                    font-size: 1.125rem !important;
                    font-weight: 600 !important;
                    color: white !important;
                    line-height: 1.75rem !important;
                }
                
                .student-manager-container * {
                    box-sizing: border-box;
                }
                
                /* Tooltip for truncated text */
                .student-manager-container .truncate-tooltip {
                    position: relative;
                    cursor: help;
                }
                
                .student-manager-container .truncate-tooltip .tooltip-text {
                    visibility: hidden;
                    width: 300px;
                    background-color: #333;
                    color: #fff;
                    text-align: left;
                    border-radius: 6px;
                    padding: 8px 12px;
                    position: absolute;
                    z-index: 1000;
                    bottom: 125%;
                    left: 50%;
                    margin-left: -150px;
                    opacity: 0;
                    transition: opacity 0.3s;
                    font-size: 13px;
                    line-height: 1.4;
                    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
                    white-space: normal;
                    word-wrap: break-word;
                }
                
                .student-manager-container .truncate-tooltip .tooltip-text::after {
                    content: "";
                    position: absolute;
                    top: 100%;
                    left: 50%;
                    margin-left: -5px;
                    border-width: 5px;
                    border-style: solid;
                    border-color: #333 transparent transparent transparent;
                }
                
                .student-manager-container .truncate-tooltip:hover .tooltip-text {
                    visibility: visible;
                    opacity: 1;
                }
            ');
        }
    }
    
    /**
     * Enqueue styles in head as fallback
     */
    public function enqueue_styles_in_head() {
        global $post;
        
        // Check if current page content contains any student shortcodes
        $has_shortcodes = false;
        if ($post) {
            $has_shortcodes = has_shortcode($post->post_content, 'student_data') ||
                has_shortcode($post->post_content, 'student_hours') ||
                has_shortcode($post->post_content, 'student_exams') ||
                has_shortcode($post->post_content, 'student_seminars') ||
                has_shortcode($post->post_content, 'student_tuition_fees') ||
                has_shortcode($post->post_content, 'student_documents') ||
                has_shortcode($post->post_content, 'student_schedule') ||
                has_shortcode($post->post_content, 'student_shortcodes_menu');
        }
        
        if ($has_shortcodes) {
            echo '<script src="https://cdn.tailwindcss.com"></script>';
            echo '<style>
                .student-manager-container h3:not(.text-lg),
                .student-manager-container h4,
                .student-manager-container h5,
                .student-manager-container h6 {
                    font-size: inherit !important;
                    line-height: inherit !important;
                    margin: inherit !important;
                    font-weight: inherit !important;
                }
                
                /* Allow header styling for shortcode headers */
                .student-manager-container h2.text-2xl {
                    font-size: 1.5rem !important;
                    font-weight: 700 !important;
                    color: white !important;
                    line-height: 2rem !important;
                }
                
                .student-manager-container h3.text-lg {
                    font-size: 1.125rem !important;
                    font-weight: 600 !important;
                    color: white !important;
                    line-height: 1.75rem !important;
                }
                
                .student-manager-container * {
                    box-sizing: border-box;
                }
                
                /* Tooltip for truncated text */
                .student-manager-container .truncate-tooltip {
                    position: relative;
                    cursor: help;
                }
                
                .student-manager-container .truncate-tooltip .tooltip-text {
                    visibility: hidden;
                    width: 300px;
                    background-color: #333;
                    color: #fff;
                    text-align: left;
                    border-radius: 6px;
                    padding: 8px 12px;
                    position: absolute;
                    z-index: 1000;
                    bottom: 125%;
                    left: 50%;
                    margin-left: -150px;
                    opacity: 0;
                    transition: opacity 0.3s;
                    font-size: 13px;
                    line-height: 1.4;
                    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
                    white-space: normal;
                    word-wrap: break-word;
                }
                
                .student-manager-container .truncate-tooltip .tooltip-text::after {
                    content: "";
                    position: absolute;
                    top: 100%;
                    left: 50%;
                    margin-left: -5px;
                    border-width: 5px;
                    border-style: solid;
                    border-color: #333 transparent transparent transparent;
                }
                
                .student-manager-container .truncate-tooltip:hover .tooltip-text {
                    visibility: visible;
                    opacity: 1;
                }
            </style>';
        }
    }
    
    /**
     * Ensure Tailwind CSS is loaded when shortcodes are used
     */
    private function ensure_tailwind_loaded() {
        static $loaded = false;
        if (!$loaded) {
            if (!wp_script_is('tailwindcss', 'enqueued')) {
                wp_enqueue_script(
                    'tailwindcss',
                    'https://cdn.tailwindcss.com',
                    [],
                    null,
                    true
                );
            }
            $loaded = true;
        }
    }
    
    /**
     * Student Data Shortcode
     * Usage: [student_data] (shows current user's data) or [student_data internal_code="ABC123"]
     */
    public function student_data_shortcode($atts) {
        $this->ensure_tailwind_loaded();
        error_log('Student Manager: student_data_shortcode called with attributes: ' . print_r($atts, true));
        
        $atts = shortcode_atts(array(
            'internal_code' => '',
            'id' => '',
            'header_color' => '#3B82F6'
        ), $atts);
        
        error_log('Student Manager: student_data_shortcode processed attributes: ' . print_r($atts, true));
        
        global $wpdb;
        $table = $wpdb->prefix . 'insp_students';
        
        error_log('Student Manager: Using table name: ' . $table);
        
        // If no parameters provided, try to get current user's student record
        if (empty($atts['internal_code']) && empty($atts['id'])) {
            if (!is_user_logged_in()) {
                error_log('Student Manager: User not logged in for student_data_shortcode');
                return '<div class="student-manager-container bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">' . __('Please log in to view your student data.', 'student-manager') . '</div>';
            }
            
            $current_user_id = get_current_user_id();
            error_log('Student Manager: Current user ID: ' . $current_user_id);
            
            $student = $this->get_student_by_user_id($current_user_id);
            error_log('Student Manager: get_student_by_user_id result: ' . print_r($student, true));
            
            if (!$student) {
                error_log('Student Manager: No student record found for user ID: ' . $current_user_id);
                return '<div class="student-manager-container bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">' . __('No student record found for your account.', 'student-manager') . '</div>';
            }
        } else {
            // Use provided parameters
            if (!empty($atts['internal_code'])) {
                error_log('Student Manager: Searching by internal_code: ' . $atts['internal_code']);
                $student = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $table WHERE internal_code = %s AND deleted_at IS NULL",
                    $atts['internal_code']
                ));
                error_log('Student Manager: Query result for internal_code: ' . print_r($student, true));
            } else {
                error_log('Student Manager: Searching by ID: ' . $atts['id']);
                $student = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $table WHERE id = %d AND deleted_at IS NULL",
                    intval($atts['id'])
                ));
                error_log('Student Manager: Query result for ID: ' . print_r($student, true));
            }
        }
        
        if (!$student) {
            error_log('Student Manager: Student not found in database');
            return '<div class="student-manager-container bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">Student not found.</div>';
        }
        
        error_log('Student Manager: Found student: ' . print_r($student, true));
        
        // Get WordPress user data if user_id is available
        $wp_user = null;
        if ($student->user_id) {
            $wp_user = get_userdata($student->user_id);
            error_log('Student Manager: WordPress user data: ' . print_r($wp_user, true));
        }
        
        ob_start();
        ?>
        <div class="student-manager-container max-w-4xl mx-auto bg-white shadow-lg rounded-lg overflow-hidden">
            <div class="px-6 py-4" style="background: <?php echo esc_attr($atts['header_color']); ?>;">
                <h2 class="text-2xl font-bold text-white"><?php echo __('Student Information', 'student-manager'); ?></h2>
            </div>
            
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Personal Information -->
                    <div class="space-y-4">
                        <h3 class="text-lg font-semibold text-gray-800 border-b border-gray-200 pb-2"><?php echo __('Personal Details', 'student-manager'); ?></h3>
                        
                        <div class="space-y-3">
                            <div class="flex items-center">
                                <span class="w-32 text-sm font-medium text-gray-600"><?php echo __('Name:', 'student-manager'); ?></span>
                                <span class="text-gray-900">
                                    <?php 
                                    if ($wp_user) {
                                        echo esc_html($wp_user->display_name ?: ($wp_user->first_name . ' ' . $wp_user->last_name));
                                    } else {
                                        // Use full_name if available, otherwise combine first_name and last_name
                                        $display_name = $student->full_name ?: trim($student->first_name . ' ' . $student->last_name);
                                        echo esc_html($display_name ?: 'N/A'); 
                                    }
                                    ?>
                                </span>
                            </div>
                            
                            <div class="flex items-center">
                                <span class="w-32 text-sm font-medium text-gray-600"><?php echo __('Internal Code:', 'student-manager'); ?></span>
                                <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-sm font-mono"><?php echo esc_html($student->internal_code); ?></span>
                            </div>
                            
                            <div class="flex items-center">
                                <span class="w-32 text-sm font-medium text-gray-600"><?php echo __('Email:', 'student-manager'); ?></span>
                                <span class="text-gray-900">
                                    <?php 
                                    if ($wp_user) {
                                        echo esc_html($wp_user->user_email);
                                    } else {
                                        echo esc_html($student->email ?: 'N/A'); 
                                    }
                                    ?>
                                </span>
                            </div>
                            
                            <div class="flex items-center">
                                <span class="w-32 text-sm font-medium text-gray-600"><?php echo __('Birth Name:', 'student-manager'); ?></span>
                                <span class="text-gray-900"><?php echo esc_html($student->birth_name ?: 'N/A'); ?></span>
                            </div>
                            
                            <div class="flex items-center">
                                <span class="w-32 text-sm font-medium text-gray-600"><?php echo __('Mother Name:', 'student-manager'); ?></span>
                                <span class="text-gray-900"><?php echo esc_html($student->mother_name ?: 'N/A'); ?></span>
                            </div>
                            
                            <div class="flex items-center">
                                <span class="w-32 text-sm font-medium text-gray-600"><?php echo __('Phone:', 'student-manager'); ?></span>
                                <span class="text-gray-900"><?php echo esc_html($student->phone ?: 'N/A'); ?></span>
                            </div>
                            
                            <div class="flex items-center">
                                <span class="w-32 text-sm font-medium text-gray-600"><?php echo __('Birth Date:', 'student-manager'); ?></span>
                                <span class="text-gray-900"><?php echo esc_html($student->birth_date ? date('Y-m-d', strtotime($student->birth_date)) : 'N/A'); ?></span>
                            </div>
                            
                            <div class="flex items-center">
                                <span class="w-32 text-sm font-medium text-gray-600"><?php echo __('Birth Place:', 'student-manager'); ?></span>
                                <span class="text-gray-900"><?php echo esc_html($student->birth_place ?: 'N/A'); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Academic Information -->
                    <div class="space-y-4">
                        <h3 class="text-lg font-semibold text-gray-800 border-b border-gray-200 pb-2 mb-4"><?php echo __('Academic Status', 'student-manager'); ?></h3>
                        
                        <div class="space-y-3">
                            <div class="flex items-center">
                                <span class="w-32 text-sm font-medium text-gray-600"><?php echo __('Status:', 'student-manager'); ?></span>
                                <?php
                                $status_colors = array(
                                    'active' => 'bg-green-100 text-green-800',
                                    'archived' => 'bg-gray-100 text-gray-800',
                                    'suspended' => 'bg-red-100 text-red-800'
                                );
                                $color_class = $status_colors[$student->status] ?? 'bg-gray-100 text-gray-800';
                                ?>
                                <span class="<?php echo $color_class; ?> px-2 py-1 rounded text-sm font-medium capitalize"><?php echo esc_html($student->status); ?></span>
                            </div>
                            
                            <div class="flex items-center">
                                <span class="w-32 text-sm font-medium text-gray-600"><?php echo __('Address:', 'student-manager'); ?></span>
                                <span class="text-gray-900"><?php echo esc_html($student->address ?: 'N/A'); ?></span>
                            </div>
                            
                            <div class="flex items-center">
                                <span class="w-32 text-sm font-medium text-gray-600"><?php echo __('City:', 'student-manager'); ?></span>
                                <span class="text-gray-900"><?php echo esc_html($student->city ?: 'N/A'); ?></span>
                            </div>
                            
                            <div class="flex items-center">
                                <span class="w-32 text-sm font-medium text-gray-600"><?php echo __('Postal Code:', 'student-manager'); ?></span>
                                <span class="text-gray-900"><?php echo esc_html($student->postal_code ?: 'N/A'); ?></span>
                            </div>
                            
                            <div class="flex items-center">
                                <span class="w-32 text-sm font-medium text-gray-600"><?php echo __('Country:', 'student-manager'); ?></span>
                                <span class="text-gray-900"><?php echo esc_html($student->country ?: 'N/A'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if (!empty($student->notes)): ?>
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3"><?php echo __('Notes', 'student-manager'); ?></h3>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-gray-700"><?php echo nl2br(esc_html($student->notes)); ?></p>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <div class="flex justify-between text-sm text-gray-500">
                        <span><?php echo __('Created:', 'student-manager'); ?> <?php echo date('Y-m-d H:i', strtotime($student->created_at)); ?></span>
                        <span><?php echo __('Last Updated:', 'student-manager'); ?> <?php echo date('Y-m-d H:i', strtotime($student->updated_at)); ?></span>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Student Hours Shortcode
     * Usage: [student_hours] (shows current user's hours) or [student_hours internal_code="ABC123"]
     */
    public function student_hours_shortcode($atts) {
        $this->ensure_tailwind_loaded();
        error_log('Student Manager: student_hours_shortcode called with attributes: ' . print_r($atts, true));
        
        $atts = shortcode_atts(array(
            'internal_code' => '',
            'id' => '',
            'header_color' => '#10B981'
        ), $atts);
        
        error_log('Student Manager: student_hours_shortcode processed attributes: ' . print_r($atts, true));
        
        global $wpdb;
        $students_table = $wpdb->prefix . 'insp_students';
        $hours_table = $wpdb->prefix . 'insp_student_hours';
        
        // If no parameters provided, try to get current user's student record
        if (empty($atts['internal_code']) && empty($atts['id'])) {
            if (!is_user_logged_in()) {
                error_log('Student Manager: User not logged in for student_hours_shortcode');
                return '<div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">' . __('Please log in to view your practice hours.', 'student-manager') . '</div>';
            }
            
            $current_user_id = get_current_user_id();
            error_log('Student Manager: Current user ID for hours: ' . $current_user_id);
            
            $student = $this->get_student_by_user_id($current_user_id);
            error_log('Student Manager: get_student_by_user_id result for hours: ' . print_r($student, true));
            
            if (!$student) {
                error_log('Student Manager: No student record found for user ID in hours: ' . $current_user_id);
                return '<div class="student-manager-container bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">' . __('No student record found for your account.', 'student-manager') . '</div>';
            }
        } else {
            // Use provided parameters
            if (!empty($atts['internal_code'])) {
                $student = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $students_table WHERE internal_code = %s AND deleted_at IS NULL",
                    $atts['internal_code']
                ));
            } else {
                $student = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $students_table WHERE id = %d AND deleted_at IS NULL",
                    intval($atts['id'])
                ));
            }
        }
        
        if (!$student) {
            error_log('Student Manager: Student not found in hours shortcode');
            return '<div class="student-manager-container bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">Student not found.</div>';
        }
        
        error_log('Student Manager: Found student for hours: ' . print_r($student, true));
        
        // Get hours data with course and year level information
        error_log('Student Manager: Querying hours for student ID: ' . $student->id);
        $courses_table = $wpdb->prefix . 'insp_student_courses';
        $year_levels_table = $wpdb->prefix . 'insp_student_year_levels';
        $hours = $wpdb->get_results($wpdb->prepare(
            "SELECT h.*, c.name as course_name, yl.name as year_level_name 
             FROM $hours_table h 
             LEFT JOIN $courses_table c ON h.course_id = c.id 
             LEFT JOIN $year_levels_table yl ON h.year_level_id = yl.id
             WHERE h.student_id = %d AND h.deleted_at IS NULL 
             ORDER BY COALESCE(c.name, 'No Course') ASC, h.semester DESC",
            $student->id
        ));
        error_log('Student Manager: Hours query result: ' . print_r($hours, true));
        
        // Group hours by course
        $hours_by_course = array();
        foreach ($hours as $hour) {
            $course = $hour->course_name ?: __('No Course Specified', 'student-manager');
            if (!isset($hours_by_course[$course])) {
                $hours_by_course[$course] = array();
            }
            $hours_by_course[$course][] = $hour;
        }
        
        // Get visible columns from display options
        $visible_columns = Student_Manager_Display_Options::get_visible_hours_columns();
        
        ob_start();
        ?>
        <div class="student-manager-container max-w-6xl mx-auto bg-white shadow-lg rounded-lg overflow-hidden">
            <div class="px-6 py-4" style="background: <?php echo esc_attr($atts['header_color']); ?>;">
                <h2 class="text-2xl font-bold text-white"><?php echo __('Practice Hours', 'student-manager'); ?> - <?php echo esc_html($student->first_name . ' ' . $student->last_name); ?></h2>
                <p class="text-white text-opacity-80"><?php _e('Internal Code', 'student-manager'); ?>: <?php echo esc_html($student->internal_code); ?></p>
            </div>
            
            <div class="p-6">
                <?php if (empty($hours)): ?>
                    <div class="text-center py-8">
                        <div class="text-gray-400 text-6xl mb-4">📚</div>
                        <p class="text-gray-500 text-lg"><?php echo __('No practice hours recorded yet.', 'student-manager'); ?></p>
                    </div>
                <?php else: ?>
                    <?php foreach ($hours_by_course as $course_name => $course_hours): ?>
                        <div class="mb-8">
                            <!-- Course Header -->
                            <div class="px-4 py-3 rounded-t-lg" style="background: <?php echo esc_attr($atts['header_color']); ?>;">
                                <h3 class="text-lg font-semibold text-white"><?php echo esc_html($course_name); ?></h3>
                                <?php 
                                $course_total_minutes = array_sum(array_column($course_hours, 'practice_minutes'));
                                $course_total_hours = round($course_total_minutes / 60, 2);
                                $course_total_absence = array_sum(array_column($course_hours, 'absence_days'));
                                
                                // Build summary text based on visible columns
                                $summary_parts = array();
                                if ($visible_columns['practice_minutes']) {
                                    $summary_parts[] = sprintf(__('Total: %s hours', 'student-manager'), $course_total_hours);
                                }
                                if ($visible_columns['absence_days']) {
                                    $summary_parts[] = sprintf(__('Absences: %s days', 'student-manager'), $course_total_absence);
                                }
                                ?>
                                <?php if (!empty($summary_parts)): ?>
                                <p class="text-white text-opacity-80 text-sm">
                                    <?php echo implode(' | ', $summary_parts); ?>
                                </p>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Course Hours Table -->
                            <div class="overflow-x-auto border border-gray-200 rounded-b-lg">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <?php if ($visible_columns['semester']): ?>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Semester', 'student-manager'); ?></th>
                                            <?php endif; ?>
                                            <?php if ($visible_columns['practice_minutes']): ?>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Practice Minutes', 'student-manager'); ?></th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Practice Hours', 'student-manager'); ?></th>
                                            <?php endif; ?>
                                            <?php if ($visible_columns['absence_days']): ?>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Absence Days', 'student-manager'); ?></th>
                                            <?php endif; ?>
                                            <?php if ($visible_columns['date']): ?>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Date', 'student-manager'); ?></th>
                                            <?php endif; ?>
                                            <?php if ($visible_columns['year_level']): ?>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo __('Year Level', 'student-manager'); ?></th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        <?php foreach ($course_hours as $hour): ?>
                                        <tr class="hover:bg-gray-50">
                                            <?php if ($visible_columns['semester']): ?>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-sm font-medium"><?php echo esc_html($hour->semester); ?></span>
                                            </td>
                                            <?php endif; ?>
                                            <?php if ($visible_columns['practice_minutes']): ?>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo esc_html($hour->practice_minutes ?: '0'); ?> <?php echo __('min', 'student-manager'); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <span class="font-semibold text-green-600"><?php echo esc_html(round(($hour->practice_minutes ?: 0) / 60, 2)); ?> h</span>
                                            </td>
                                            <?php endif; ?>
                                            <?php if ($visible_columns['absence_days']): ?>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php if ($hour->absence_days > 0): ?>
                                                    <span class="bg-red-100 text-red-800 px-2 py-1 rounded text-sm"><?php echo esc_html($hour->absence_days); ?> <?php echo __('days', 'student-manager'); ?></span>
                                                <?php else: ?>
                                                    <span class="text-gray-400">0 <?php echo __('days', 'student-manager'); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <?php endif; ?>
                                            <?php if ($visible_columns['date']): ?>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php
                                                  $d = !empty($hour->date) ? $hour->date : $hour->created_at;
                                                  echo esc_html(date('Y-m-d', strtotime($d)));
                                                ?>
                                            </td>
                                            <?php endif; ?>
                                            <?php if ($visible_columns['year_level']): ?>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo esc_html($hour->year_level_name ?: '-'); ?>
                                            </td>
                                            <?php endif; ?>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Student Exams Shortcode
     * Usage: [student_exams] (shows current user's data) or [student_exams internal_code="ABC123"]
     */
    public function student_exams_shortcode($atts) {
        $this->ensure_tailwind_loaded();
        error_log('Student Manager: student_exams_shortcode called with attributes: ' . print_r($atts, true));
        
        $atts = shortcode_atts(array(
            'internal_code' => '',
            'id' => '',
            'header_color' => '#EF4444'
        ), $atts);
        
        error_log('Student Manager: student_exams_shortcode processed attributes: ' . print_r($atts, true));
        
        global $wpdb;
        $students_table = $wpdb->prefix . 'insp_students';
        $exams_table = $wpdb->prefix . 'insp_student_exams';
        $exam_types_table = $wpdb->prefix . 'insp_student_exam_types';
        
        // If no parameters provided, try to get current user's student record
        if (empty($atts['internal_code']) && empty($atts['id'])) {
            if (!is_user_logged_in()) {
                error_log('Student Manager: User not logged in for student_exams_shortcode');
                return '<div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">' . __('Please log in to view your exam results.', 'student-manager') . '</div>';
            }
            
            $current_user_id = get_current_user_id();
            error_log('Student Manager: Current user ID for exams: ' . $current_user_id);
            
            $student = $this->get_student_by_user_id($current_user_id);
            error_log('Student Manager: get_student_by_user_id result for exams: ' . print_r($student, true));
            
            if (!$student) {
                error_log('Student Manager: No student record found for user ID in exams: ' . $current_user_id);
                return '<div class="student-manager-container bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">' . __('No student record found for your account.', 'student-manager') . '</div>';
            }
        } else {
            // Use provided parameters
            if (!empty($atts['internal_code'])) {
                $student = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $students_table WHERE internal_code = %s AND deleted_at IS NULL",
                    $atts['internal_code']
                ));
            } else {
                $student = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $students_table WHERE id = %d AND deleted_at IS NULL",
                    intval($atts['id'])
                ));
            }
        }
        
        if (!$student) {
            return '<div class="student-manager-container bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">Student not found.</div>';
        }
        
        // Get exams data
        $exams = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $exams_table 
             WHERE student_id = %d AND deleted_at IS NULL 
             ORDER BY date DESC",
            $student->id
        ));
        
        error_log('Student Manager: Exams query result for student ID ' . $student->id . ': ' . print_r($exams, true));
        
        ob_start();
        ?>
        <div class="student-manager-container max-w-6xl mx-auto bg-white shadow-lg rounded-lg overflow-hidden">
            <div class="px-6 py-4" style="background: <?php echo esc_attr($atts['header_color']); ?>;">
                <h2 class="text-2xl font-bold text-white"><?php echo __('Exam Results', 'student-manager'); ?> - <?php echo esc_html($student->first_name . ' ' . $student->last_name); ?></h2>
                <p class="text-white text-opacity-80"><?php _e('Internal Code', 'student-manager'); ?>: <?php echo esc_html($student->internal_code); ?></p>
            </div>
            
            <div class="p-6">
                <?php if (empty($exams)): ?>
                    <div class="text-center py-8">
                        <div class="text-gray-400 text-6xl mb-4">📝</div>
                        <p class="text-gray-500 text-lg"><?php echo __('No exam results recorded yet.', 'student-manager'); ?></p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Date', 'student-manager'); ?></th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Exam Type', 'student-manager'); ?></th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Score', 'student-manager'); ?></th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Percentage', 'student-manager'); ?></th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Status', 'student-manager'); ?></th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($exams as $exam): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo date('Y-m-d', strtotime($exam->date)); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-sm font-medium"><?php echo esc_html($exam->exam_type ?: 'Unknown'); ?></span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <span class="font-semibold"><?php echo esc_html($exam->score ?: '-'); ?></span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php 
                                        $percentage = floatval($exam->percentage);
                                        $color_class = $percentage >= 80 ? 'bg-green-100 text-green-800' : 
                                                      ($percentage >= 60 ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800');
                                        ?>
                                        <span class="<?php echo $color_class; ?> px-2 py-1 rounded text-sm font-medium"><?php echo round($percentage); ?>%</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if (!empty($exam->result)): ?>
                                            <?php if (strtolower($exam->result) === 'pass'): ?>
                                                <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-sm font-medium"><?php _e('Passed', 'student-manager'); ?></span>
                                            <?php else: ?>
                                                <span class="bg-red-100 text-red-800 px-2 py-1 rounded text-sm font-medium"><?php _e('Failed', 'student-manager'); ?></span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <?php if ($percentage >= 60): ?>
                                                <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-sm font-medium"><?php _e('Passed', 'student-manager'); ?></span>
                                            <?php else: ?>
                                                <span class="bg-red-100 text-red-800 px-2 py-1 rounded text-sm font-medium"><?php _e('Failed', 'student-manager'); ?></span>
                                            <?php endif; ?>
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
        <?php
        return ob_get_clean();
    }
    
    /**
     * Student Seminars Shortcode
     * Usage: [student_seminars] (shows current user's data) or [student_seminars internal_code="ABC123"]
     */
    public function student_seminars_shortcode($atts) {
        $this->ensure_tailwind_loaded();
        $atts = shortcode_atts(array(
            'internal_code' => '',
            'id' => '',
            'header_color' => '#8B5CF6'
        ), $atts);
        
        global $wpdb;
        $students_table = $wpdb->prefix . 'insp_students';
        $seminars_table = $wpdb->prefix . 'insp_student_seminars';
        
        // If no parameters provided, try to get current user's student record
        if (empty($atts['internal_code']) && empty($atts['id'])) {
            if (!is_user_logged_in()) {
                return '<div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">' . __('Please log in to view your seminars.', 'student-manager') . '</div>';
            }
            
            $current_user_id = get_current_user_id();
            $student = $this->get_student_by_user_id($current_user_id);
            
            if (!$student) {
                return '<div class="student-manager-container bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">' . __('No student record found for your account.', 'student-manager') . '</div>';
            }
        } else {
            // Use provided parameters
            if (!empty($atts['internal_code'])) {
                $student = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $students_table WHERE internal_code = %s AND deleted_at IS NULL",
                    $atts['internal_code']
                ));
            } else {
                $student = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $students_table WHERE id = %d AND deleted_at IS NULL",
                    intval($atts['id'])
                ));
            }
        }
        
        if (!$student) {
            return '<div class="student-manager-container bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">Student not found.</div>';
        }
        
        // Get seminars data
        $seminars = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $seminars_table WHERE student_id = %d AND deleted_at IS NULL ORDER BY date DESC",
            $student->id
        ));
        
        ob_start();
        ?>
        <div class="student-manager-container max-w-6xl mx-auto bg-white shadow-lg rounded-lg overflow-hidden">
            <div class="px-6 py-4" style="background: <?php echo esc_attr($atts['header_color']); ?>;">
                <h2 class="text-2xl font-bold text-white"><?php echo __('Seminars', 'student-manager'); ?> - <?php echo esc_html($student->first_name . ' ' . $student->last_name); ?></h2>
                <p class="text-white text-opacity-80"><?php _e('Internal Code', 'student-manager'); ?>: <?php echo esc_html($student->internal_code); ?></p>
            </div>
            
            <div class="p-6">
                <?php if (empty($seminars)): ?>
                    <div class="text-center py-8">
                        <div class="text-gray-400 text-6xl mb-4">🎓</div>
                        <p class="text-gray-500 text-lg"><?php _e('No seminars recorded yet.', 'student-manager'); ?></p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Start Date', 'student-manager'); ?></th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('End Date', 'student-manager'); ?></th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Name', 'student-manager'); ?></th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Hours', 'student-manager'); ?></th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Certificate', 'student-manager'); ?></th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Participated', 'student-manager'); ?></th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($seminars as $seminar): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo date('Y-m-d', strtotime($seminar->date)); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php 
                                        if (!empty($seminar->end_date) && $seminar->end_date !== $seminar->date) {
                                            echo date('Y-m-d', strtotime($seminar->end_date));
                                        } else {
                                            echo '<span class="text-gray-400">-</span>';
                                        }
                                        ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900"><?php echo esc_html($seminar->seminar_name); ?></div>
                                        <?php if (!empty($seminar->note)): ?>
                                            <?php 
                                            $note = $seminar->note;
                                            $max_length = 50;
                                            $is_truncated = mb_strlen($note) > $max_length;
                                            $display_note = $is_truncated ? mb_substr($note, 0, $max_length) . '...' : $note;
                                            ?>
                                            <?php if ($is_truncated): ?>
                                                <div class="text-sm text-gray-500 truncate-tooltip">
                                                    <?php echo esc_html($display_note); ?>
                                                    <span class="tooltip-text"><?php echo esc_html($note); ?></span>
                                                </div>
                                            <?php else: ?>
                                                <div class="text-sm text-gray-500"><?php echo esc_html($note); ?></div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <span class="font-semibold text-indigo-600"><?php echo esc_html($seminar->hours); ?>h</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if (!empty($seminar->certificate)): ?>
                                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-sm font-medium"><?php echo esc_html($seminar->certificate); ?></span>
                                        <?php else: ?>
                                            <span class="bg-gray-100 text-gray-800 px-2 py-1 rounded text-sm"><?php _e(' ', 'student-manager'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if ($seminar->participated): ?>
                                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-sm font-medium"><?php _e('Yes', 'student-manager'); ?></span>
                                        <?php else: ?>
                                            <span class="bg-red-100 text-red-800 px-2 py-1 rounded text-sm font-medium"><?php _e('No', 'student-manager'); ?></span>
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
        <?php
        return ob_get_clean();
    }
    
    /**
     * Student Tuition Fees Shortcode
     * Usage: [student_tuition_fees] (shows current user's data) or [student_tuition_fees internal_code="ABC123"]
     */
    public function student_tuition_fees_shortcode($atts) {
        $this->ensure_tailwind_loaded();
        $atts = shortcode_atts(array(
            'internal_code' => '',
            'id' => '',
            'header_color' => '#F59E0B'
        ), $atts);
        
        global $wpdb;
        $students_table = $wpdb->prefix . 'insp_students';
        $tuition_fees_table = $wpdb->prefix . 'insp_student_tuition_fees';
        
        // If no parameters provided, try to get current user's student record
        if (empty($atts['internal_code']) && empty($atts['id'])) {
            if (!is_user_logged_in()) {
                return '<div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">' . __('Please log in to view your tuition fees.', 'student-manager') . '</div>';
            }
            
            $current_user_id = get_current_user_id();
            $student = $this->get_student_by_user_id($current_user_id);
            
            if (!$student) {
                return '<div class="student-manager-container bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">' . __('No student record found for your account.', 'student-manager') . '</div>';
            }
        } else {
            // Use provided parameters
            if (!empty($atts['internal_code'])) {
                $student = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $students_table WHERE internal_code = %s AND deleted_at IS NULL",
                    $atts['internal_code']
                ));
            } else {
                $student = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $students_table WHERE id = %d AND deleted_at IS NULL",
                    intval($atts['id'])
                ));
            }
        }
        
        if (!$student) {
            return '<div class="student-manager-container bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">Student not found.</div>';
        }
        
        // Get tuition fees data with course and year level information
        $tuition_fees = $wpdb->get_results($wpdb->prepare(
            "SELECT tf.*, c.name as course_name, yl.name as year_level_name, yl.code as year_level_code, sem.seminar_name
             FROM $tuition_fees_table tf
             LEFT JOIN {$wpdb->prefix}insp_student_courses c ON tf.course_id = c.id
             LEFT JOIN {$wpdb->prefix}insp_student_year_levels yl ON tf.year_level_id = yl.id
             LEFT JOIN {$wpdb->prefix}insp_student_seminars sem ON tf.seminar_id = sem.id
             WHERE tf.student_id = %d AND tf.deleted_at IS NULL 
             ORDER BY tf.date DESC",
            $student->id
        ));
        
        ob_start();
        ?>
        <div class="student-manager-container max-w-6xl mx-auto bg-white shadow-lg rounded-lg overflow-hidden">
            <div class="px-6 py-4" style="background: <?php echo esc_attr($atts['header_color']); ?>;">
                <h2 class="text-2xl font-bold text-white"><?php echo __('Tuition Fees', 'student-manager'); ?> - <?php echo esc_html($student->first_name . ' ' . $student->last_name); ?></h2>
                <p class="text-white text-opacity-80"><?php _e('Internal Code', 'student-manager'); ?>: <?php echo esc_html($student->internal_code); ?></p>
            </div>
            
            <div class="p-6">
                <?php if (empty($tuition_fees)): ?>
                    <div class="text-center py-8">
                        <div class="text-gray-400 text-6xl mb-4">💰</div>
                        <p class="text-gray-500 text-lg"><?php _e('No tuition fees recorded yet.', 'student-manager'); ?></p>
                    </div>
                <?php else:
                    // Group fees by parent for hierarchical display
                    $parent_fees = array();
                    $child_payments = array();
                    
                    foreach ($tuition_fees as $fee) {
                        if (empty($fee->parent_fee_id)) {
                            $parent_fees[$fee->id] = $fee;
                            $parent_fees[$fee->id]->children = array();
                        } else {
                            $child_payments[$fee->parent_fee_id][] = $fee;
                        }
                    }
                    
                    // Attach children to parents
                    foreach ($child_payments as $parent_id => $children) {
                        if (isset($parent_fees[$parent_id])) {
                            $parent_fees[$parent_id]->children = $children;
                        }
                    }
                ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Description', 'student-manager'); ?></th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Date', 'student-manager'); ?></th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Total Amount', 'student-manager'); ?></th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Paid Amount', 'student-manager'); ?></th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Due Amount', 'student-manager'); ?></th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Status', 'student-manager'); ?></th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($parent_fees as $fee):
                                    // Build description - prioritize seminar name over year level
                                    $description = '';
                                    if (!empty($fee->seminar_name)) {
                                        $description = $fee->seminar_name;
                                    } elseif ($fee->year_level_name) {
                                        $description = $fee->year_level_name;
                                    } elseif ($fee->course_name) {
                                        $description = $fee->course_name;
                                    } else {
                                        $description = __('Tuition Fee', 'student-manager');
                                    }
                                    
                                    $has_children = !empty($fee->children);
                                ?>
                                <!-- Parent Fee Row -->
                                <tr class="<?php echo $has_children ? 'bg-blue-50 font-semibold' : 'hover:bg-gray-50'; ?>">
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        <?php if ($has_children): ?>
                                            <span class="inline-block mr-2">▼</span>
                                        <?php endif; ?>
                                        <span class="font-semibold"><?php echo esc_html($description); ?></span>
                                        <?php if ($fee->note): ?>
                                            <div class="text-xs text-gray-500 mt-1"><?php echo esc_html($fee->note); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo date('Y-m-d', strtotime($fee->date)); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <span class="font-semibold"><?php echo number_format($fee->total_amount, 0, ',', ' '); ?> Ft</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <span class="font-semibold text-green-600"><?php echo number_format($fee->paid_amount, 0, ',', ' '); ?> Ft</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php if ($fee->due_amount > 0): ?>
                                            <span class="font-semibold text-red-600"><?php echo number_format($fee->due_amount, 0, ',', ' '); ?> Ft</span>
                                        <?php else: ?>
                                            <span class="text-gray-400">0 Ft</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if ($fee->due_amount <= 0): ?>
                                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-sm font-medium"><?php _e('Paid', 'student-manager'); ?></span>
                                        <?php elseif ($fee->paid_amount > 0): ?>
                                            <span class="bg-yellow-100 text-yellow-800 px-2 py-1 rounded text-sm font-medium"><?php _e('Partial', 'student-manager'); ?></span>
                                        <?php else: ?>
                                            <span class="bg-red-100 text-red-800 px-2 py-1 rounded text-sm font-medium"><?php _e('Unpaid', 'student-manager'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                
                                <!-- Child Payments -->
                                <?php if ($has_children): 
                                    foreach ($fee->children as $child): ?>
                                <tr class="bg-gray-50">
                                    <td class="px-6 py-4 pl-12 text-sm text-gray-700">
                                        <span class="text-gray-500">└─</span> <?php echo esc_html($child->note ?: __('Payment', 'student-manager')); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                        <?php echo date('Y-m-d', strtotime($child->date)); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">-</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                        <?php echo number_format($child->paid_amount, 0, ',', ' '); ?> Ft
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">-</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">-</td>
                                </tr>
                                    <?php endforeach; 
                                endif; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Student Registration Shortcode
     * Usage: [student_register]
     */
    public function student_register_shortcode($atts) {
        $this->ensure_tailwind_loaded();
        
        $atts = shortcode_atts(array(
            'header_color' => '#10B981'
        ), $atts);
        
        // Check if auto-creation is enabled
        $settings = get_option('student_manager_settings', array());
        if (empty($settings['auto_create_students'])) {
            return '<div class="student-manager-container bg-yellow-50 border border-yellow-200 rounded-lg p-4 text-yellow-800">
                        <p class="font-medium">' . __('Registration Not Available', 'student-manager') . '</p>
                        <p class="text-sm">' . __('Student registration is currently disabled. Please contact the administrator.', 'student-manager') . '</p>
                    </div>';
        }
        
        // Only show form to logged out users
        if (is_user_logged_in()) {
            return '<div class="student-manager-container bg-blue-50 border border-blue-200 rounded-lg p-4 text-blue-800">
                        <p class="font-medium">' . __('Already Registered', 'student-manager') . '</p>
                        <p class="text-sm">' . __('You are already registered and logged in.', 'student-manager') . '</p>
                    </div>';
        }
        
        // Handle form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['student_register_submit'])) {
            return $this->process_student_registration();
        }
        
        // Display registration form
        return $this->render_student_registration_form($atts);
    }
    
    /**
     * Render the student registration form
     */
    private function render_student_registration_form($atts = array()) {
        ob_start();
        ?>
        <div class="student-manager-container max-w-4xl mx-auto bg-white shadow-lg rounded-lg overflow-hidden">
            <div class="px-6 py-4" style="background: <?php echo esc_attr($atts['header_color'] ?? '#10B981'); ?>;">
                <h2 class="text-2xl font-bold text-white"><?php echo __('Student Registration', 'student-manager'); ?></h2>
                <p class="text-white text-opacity-80"><?php echo __('Create your student account to access learning materials and track your progress.', 'student-manager'); ?></p>
            </div>
            
            <form method="post" class="p-6 space-y-6" id="student-registration-form">
                <?php wp_nonce_field('student_register_nonce', 'student_register_nonce'); ?>
                
                <!-- Personal Information -->
                <div class="bg-gray-50 p-4 rounded-lg">
                    <h3 class="text-lg font-medium text-gray-900 mb-4 mt-5"><?php echo __('Personal Information', 'student-manager'); ?></h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- First Name -->
                        <div>
                            <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo __('First Name', 'student-manager'); ?> <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="first_name" id="first_name" required 
                                   class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 sm:text-sm" 
                                   placeholder="<?php echo __('Enter your first name', 'student-manager'); ?>">
                        </div>
                        
                        <!-- Last Name -->
                        <div>
                            <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo __('Last Name', 'student-manager'); ?> <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="last_name" id="last_name" required 
                                   class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 sm:text-sm" 
                                   placeholder="<?php echo __('Enter your last name', 'student-manager'); ?>">
                        </div>
                        
                        <!-- Birth Name -->
                        <div>
                            <label for="birth_name" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo __('Birth Name', 'student-manager'); ?>
                            </label>
                            <input type="text" name="birth_name" id="birth_name" 
                                   class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 sm:text-sm" 
                                   placeholder="<?php echo __('Enter birth name if different', 'student-manager'); ?>">
                        </div>
                        
                        <!-- Mother Name -->
                        <div>
                            <label for="mother_name" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo __('Mother Name', 'student-manager'); ?> <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="mother_name" id="mother_name" required 
                                   class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 sm:text-sm" 
                                   placeholder="<?php echo __('Enter your mother\'s name', 'student-manager'); ?>">
                        </div>
                        
                        <!-- Birth Date -->
                        <div>
                            <label for="birth_date" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo __('Birth Date', 'student-manager'); ?> <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="birth_date" id="birth_date" required 
                                   class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 sm:text-sm">
                        </div>
                        
                        <!-- Phone -->
                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo __('Phone Number', 'student-manager'); ?> <span class="text-red-500">*</span>
                            </label>
                            <input type="tel" name="phone" id="phone" required 
                                   class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 sm:text-sm" 
                                   placeholder="<?php echo __('Enter your phone number', 'student-manager'); ?>">
                        </div>
                    </div>
                </div>
                
                <!-- Address Information -->
                <div class="bg-gray-50 p-4 rounded-lg">
                    <h3 class="text-lg font-medium text-gray-900 mb-4 mt-5"><?php echo __('Address Information', 'student-manager'); ?></h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Address -->
                        <div class="md:col-span-2">
                            <label for="address" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo __('Address', 'student-manager'); ?> <span class="text-red-500">*</span>
                            </label>
                            <textarea name="address" id="address" rows="3" required 
                                      class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 sm:text-sm" 
                                      placeholder="<?php echo __('Enter your full address', 'student-manager'); ?>"></textarea>
                        </div>
                        
                        <!-- City -->
                        <div>
                            <label for="city" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo __('City', 'student-manager'); ?> <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="city" id="city" required 
                                   class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 sm:text-sm" 
                                   placeholder="<?php echo __('Enter your city', 'student-manager'); ?>">
                        </div>
                        
                        <!-- Postal Code -->
                        <div>
                            <label for="postal_code" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo __('Postal Code', 'student-manager'); ?> <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="postal_code" id="postal_code" required 
                                   class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 sm:text-sm" 
                                   placeholder="<?php echo __('Enter postal code', 'student-manager'); ?>">
                        </div>
                        
                        <!-- Country -->
                        <div>
                            <label for="country" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo __('Country', 'student-manager'); ?> <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="country" id="country" required value="Hungary" 
                                   class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 sm:text-sm" 
                                   placeholder="<?php echo __('Enter your country', 'student-manager'); ?>">
                        </div>
                    </div>
                </div>
                
                <!-- Account Information -->
                <div class="bg-gray-50 p-4 rounded-lg">
                    <h3 class="text-lg font-medium text-gray-900 mb-4 mt-5"><?php echo __('Account Information', 'student-manager'); ?></h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Email -->
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo __('Email Address', 'student-manager'); ?> <span class="text-red-500">*</span>
                            </label>
                            <input type="email" name="email" id="email" required 
                                   class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 sm:text-sm" 
                                   placeholder="<?php echo __('Enter your email address', 'student-manager'); ?>">
                        </div>
                        
                        <!-- Username -->
                        <div>
                            <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo __('Username', 'student-manager'); ?> <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="username" id="username" required 
                                   class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 sm:text-sm" 
                                   placeholder="<?php echo __('Choose a username', 'student-manager'); ?>">
                        </div>
                        
                        <!-- Password -->
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo __('Password', 'student-manager'); ?> <span class="text-red-500">*</span>
                            </label>
                            <input type="password" name="password" id="password" required minlength="8" 
                                   class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 sm:text-sm" 
                                   placeholder="<?php echo __('Enter password (min. 8 characters)', 'student-manager'); ?>">
                            <p class="mt-1 text-xs text-gray-500"><?php echo __('Must contain at least 8 characters with uppercase, lowercase and numbers', 'student-manager'); ?></p>
                        </div>
                        
                        <!-- Confirm Password -->
                        <div>
                            <label for="password_confirm" class="block text-sm font-medium text-gray-700 mb-2">
                                <?php echo __('Confirm Password', 'student-manager'); ?> <span class="text-red-500">*</span>
                            </label>
                            <input type="password" name="password_confirm" id="password_confirm" required 
                                   class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500 sm:text-sm" 
                                   placeholder="<?php echo __('Confirm your password', 'student-manager'); ?>">
                        </div>
                    </div>
                </div>
                
                <!-- Terms and Privacy -->
                <div class="bg-gray-50 p-4 rounded-lg">
                    <h3 class="text-lg font-medium text-gray-900 mb-4 mt-5"><?php echo __('Terms and Privacy', 'student-manager'); ?></h3>
                    
                    <div class="space-y-4">
                        <!-- Terms Checkbox -->
                        <div class="flex items-start">
                            <input type="checkbox" name="accept_terms" id="accept_terms" required 
                                   class="mt-1 h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300 rounded">
                            <label for="accept_terms" class="ml-2 text-sm text-gray-700">
                                <?php echo __('I accept the', 'student-manager'); ?> 
                                <a href="#" class="text-green-600 hover:text-green-500"><?php echo __('Terms and Conditions', 'student-manager'); ?></a> 
                                <span class="text-red-500">*</span>
                            </label>
                        </div>
                        
                        <!-- Privacy Checkbox -->
                        <div class="flex items-start">
                            <input type="checkbox" name="accept_privacy" id="accept_privacy" required 
                                   class="mt-1 h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300 rounded">
                            <label for="accept_privacy" class="ml-2 text-sm text-gray-700">
                                <?php echo __('I accept the', 'student-manager'); ?> 
                                <a href="#" class="text-green-600 hover:text-green-500"><?php echo __('Privacy Policy', 'student-manager'); ?></a> 
                                <span class="text-red-500">*</span>
                            </label>
                        </div>
                    </div>
                </div>
                
                <!-- Submit Button -->
                <div class="flex justify-center">
                    <button type="submit" 
                            class="group relative inline-flex items-center justify-center px-8 py-4 text-lg font-semibold text-white rounded-xl shadow-lg hover:shadow-xl transform hover:scale-105 focus:outline-none focus:ring-4 focus:ring-opacity-50 transition-all duration-300 ease-in-out overflow-hidden"
                            style="background: <?php echo esc_attr($atts['header_color']); ?>; --tw-ring-color: <?php echo esc_attr($atts['header_color']); ?>;">
                        <!-- Background animation -->
                        <div class="absolute inset-0 opacity-0 group-hover:opacity-100 transition-opacity duration-300" style="background: <?php echo esc_attr($atts['header_color']); ?>; filter: brightness(1.1);"></div>
                        
                        <!-- Icon with animation -->
                        <svg class="w-6 h-6 mr-3 relative z-10 transform group-hover:rotate-12 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                        </svg>
                        
                        <!-- Text -->
                        <span class="relative z-10"><?php echo __('Register as Student', 'student-manager'); ?></span>
                        
                        <!-- Shine effect -->
                        <div class="absolute inset-0 -top-1 -left-1 bg-gradient-to-r from-transparent via-white to-transparent opacity-20 transform -skew-x-12 group-hover:animate-pulse"></div>
                    </button>
                </div>
            </form>
        </div>
        
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('student-registration-form');
            const password = document.getElementById('password');
            const passwordConfirm = document.getElementById('password_confirm');
            
            // Password strength validation
            password.addEventListener('input', function() {
                const value = this.value;
                const hasUpper = /[A-Z]/.test(value);
                const hasLower = /[a-z]/.test(value);
                const hasNumber = /\d/.test(value);
                const isLongEnough = value.length >= 8;
                
                if (value && (!hasUpper || !hasLower || !hasNumber || !isLongEnough)) {
                    this.setCustomValidity('<?php echo __('Password must contain at least 8 characters with uppercase, lowercase and numbers', 'student-manager'); ?>');
                } else {
                    this.setCustomValidity('');
                }
            });
            
            // Password confirmation validation
            passwordConfirm.addEventListener('input', function() {
                if (this.value !== password.value) {
                    this.setCustomValidity('<?php echo __('Passwords do not match', 'student-manager'); ?>');
                } else {
                    this.setCustomValidity('');
                }
            });
            
            // Form submission validation
            form.addEventListener('submit', function(e) {
                if (password.value !== passwordConfirm.value) {
                    e.preventDefault();
                    alert('<?php echo __('Passwords do not match', 'student-manager'); ?>');
                    return false;
                }
            });
        });
        </script>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Process student registration form submission
     */
    private function process_student_registration() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['student_register_nonce'], 'student_register_nonce')) {
            return '<div class="bg-red-50 border border-red-200 rounded-lg p-4 text-red-800">
                        <p class="font-medium">' . __('Security Error', 'student-manager') . '</p>
                        <p class="text-sm">' . __('Invalid security token. Please try again.', 'student-manager') . '</p>
                    </div>';
        }
        
        // Validate required fields
        $required_fields = ['first_name', 'last_name', 'mother_name', 'birth_date', 'phone', 'address', 'city', 'postal_code', 'country', 'email', 'username', 'password', 'password_confirm'];
        $errors = array();
        
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $errors[] = sprintf(__('Field %s is required.', 'student-manager'), $field);
            }
        }
        
        // Validate checkboxes
        if (empty($_POST['accept_terms'])) {
            $errors[] = __('You must accept the Terms and Conditions.', 'student-manager');
        }
        
        if (empty($_POST['accept_privacy'])) {
            $errors[] = __('You must accept the Privacy Policy.', 'student-manager');
        }
        
        // Validate email
        $email = sanitize_email($_POST['email']);
        if (!is_email($email)) {
            $errors[] = __('Please enter a valid email address.', 'student-manager');
        }
        
        // Check if email already exists
        if (email_exists($email)) {
            $errors[] = __('This email address is already registered.', 'student-manager');
        }
        
        // Check if username already exists
        $username = sanitize_user($_POST['username']);
        if (username_exists($username)) {
            $errors[] = __('This username is already taken.', 'student-manager');
        }
        
        // Validate password
        $password = $_POST['password'];
        $password_confirm = $_POST['password_confirm'];
        
        if (strlen($password) < 8) {
            $errors[] = __('Password must be at least 8 characters long.', 'student-manager');
        }
        
        if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $password)) {
            $errors[] = __('Password must contain at least one uppercase letter, one lowercase letter, and one number.', 'student-manager');
        }
        
        if ($password !== $password_confirm) {
            $errors[] = __('Passwords do not match.', 'student-manager');
        }
        
        // If there are errors, display them
        if (!empty($errors)) {
            $error_html = '<div class="bg-red-50 border border-red-200 rounded-lg p-4 text-red-800 mb-6">
                            <p class="font-medium">' . __('Registration Failed', 'student-manager') . '</p>
                            <ul class="mt-2 text-sm list-disc list-inside">';
            foreach ($errors as $error) {
                $error_html .= '<li>' . esc_html($error) . '</li>';
            }
            $error_html .= '</ul></div>';
            
            return $error_html . $this->render_student_registration_form();
        }
        
        // Create WordPress user
        $user_data = array(
            'user_login' => $username,
            'user_email' => $email,
            'user_pass' => $password,
            'first_name' => sanitize_text_field($_POST['first_name']),
            'last_name' => sanitize_text_field($_POST['last_name']),
            'role' => 'student'
        );
        
        $user_id = wp_insert_user($user_data);
        
        if (is_wp_error($user_id)) {
            return '<div class="bg-red-50 border border-red-200 rounded-lg p-4 text-red-800">
                        <p class="font-medium">' . __('Registration Failed', 'student-manager') . '</p>
                        <p class="text-sm">' . esc_html($user_id->get_error_message()) . '</p>
                    </div>';
        }
        
        // Create student record
        $student_data = array(
            'user_id' => $user_id,
            'first_name' => sanitize_text_field($_POST['first_name']),
            'last_name' => sanitize_text_field($_POST['last_name']),
            'birth_name' => sanitize_text_field($_POST['birth_name']),
            'mother_name' => sanitize_text_field($_POST['mother_name']),
            'email' => $email,
            'phone' => sanitize_text_field($_POST['phone']),
            'birth_date' => sanitize_text_field($_POST['birth_date']),
            'address' => sanitize_textarea_field($_POST['address']),
            'city' => sanitize_text_field($_POST['city']),
            'postal_code' => sanitize_text_field($_POST['postal_code']),
            'country' => sanitize_text_field($_POST['country']),
            'status' => 'active',
            'total_hours' => 0
        );
        
        global $wpdb;
        $result = $wpdb->insert(
            $wpdb->prefix . 'insp_students',
            $student_data,
            array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d')
        );
        
        if ($result === false) {
            // Rollback: delete the WordPress user
            wp_delete_user($user_id);
            
            return '<div class="bg-red-50 border border-red-200 rounded-lg p-4 text-red-800">
                        <p class="font-medium">' . __('Registration Failed', 'student-manager') . '</p>
                        <p class="text-sm">' . __('Failed to create student record. Please try again.', 'student-manager') . '</p>
                    </div>';
        }
        
        // Save additional user meta
        update_user_meta($user_id, 'phone', sanitize_text_field($_POST['phone']));
        update_user_meta($user_id, 'birth_date', sanitize_text_field($_POST['birth_date']));
        update_user_meta($user_id, 'accept_terms_date', current_time('mysql'));
        update_user_meta($user_id, 'accept_privacy_date', current_time('mysql'));
        
        // Log the registration
        if (class_exists('Student_Manager_Audit_Logger')) {
            Student_Manager_Audit_Logger::log('student', $wpdb->insert_id, 'registered', array(
                'user_id' => $user_id,
                'email' => $email,
                'registration_ip' => $_SERVER['REMOTE_ADDR'] ?? '',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ));
        }
        
        // Auto-login the user
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id);
        
        // Success message
        return '<div class="bg-green-50 border border-green-200 rounded-lg p-6 text-green-800">
                    <div class="flex items-center">
                        <svg class="w-8 h-8 mr-3 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <div>
                            <p class="font-medium text-lg">' . __('Registration Successful!', 'student-manager') . '</p>
                            <p class="text-sm mt-1">' . __('Welcome! Your student account has been created and you are now logged in.', 'student-manager') . '</p>
                        </div>
                    </div>
                </div>';
    }
    
    /**
     * Get student record by WordPress user ID
     * Links user to student via email or user meta
     */
    private function get_student_by_user_id($user_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'insp_students';
        
        error_log('Student Manager: get_student_by_user_id called for user ID: ' . $user_id);
        
        // First try to find by WordPress user ID stored in student record
        $student = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE user_id = %d AND deleted_at IS NULL",
            $user_id
        ));
        
        error_log('Student Manager: WordPress user ID search result: ' . print_r($student, true));
        
        if ($student) {
            error_log('Student Manager: Found student by user_id');
            return $student;
        }
        
        // Get user data for email search
        $user = get_userdata($user_id);
        if (!$user) {
            error_log('Student Manager: User not found for ID: ' . $user_id);
            return null;
        }
        
        // Try to find by email
        $student = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE email = %s AND deleted_at IS NULL",
            $user->user_email
        ));
        
        error_log('Student Manager: Email search result: ' . print_r($student, true));
        
        if ($student) {
            error_log('Student Manager: Found student by email');
            return $student;
        }
        
        // Try to find by user meta (student_internal_code)
        $internal_code = get_user_meta($user_id, 'student_internal_code', true);
        error_log('Student Manager: User meta student_internal_code: ' . $internal_code);
        
        if (!empty($internal_code)) {
            $student = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table WHERE internal_code = %s AND deleted_at IS NULL",
                $internal_code
            ));
            
            error_log('Student Manager: Internal code search result: ' . print_r($student, true));
            
            if ($student) {
                error_log('Student Manager: Found student by internal_code');
                return $student;
            }
        }
        
        // Try to find by user meta (student_id)
        $student_id = get_user_meta($user_id, 'student_id', true);
        error_log('Student Manager: User meta student_id: ' . $student_id);
        
        if (!empty($student_id)) {
            $student = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table WHERE id = %d AND deleted_at IS NULL",
                intval($student_id)
            ));
            
            error_log('Student Manager: Student ID search result: ' . print_r($student, true));
            
            if ($student) {
                error_log('Student Manager: Found student by student_id meta');
                return $student;
            }
        }
        
        error_log('Student Manager: No student found for user ID: ' . $user_id);
        return null;
    }
    
    /**
     * Student Documents Shortcode
     * Usage: [student_documents] (shows current user's documents) or [student_documents internal_code="ABC123"]
     * Additional parameters: course_id, course_name, year_level_id
     */
    public function student_documents_shortcode($atts) {
        $this->ensure_tailwind_loaded();
        error_log('Student Manager: student_documents_shortcode called with attributes: ' . print_r($atts, true));
        
        $atts = shortcode_atts(array(
            'internal_code' => '',
            'id' => '',
            'course_id' => '',
            'course_name' => '',
            'year_level_id' => '',
            'header_color' => '#06B6D4'
        ), $atts);
        
        error_log('Student Manager: student_documents_shortcode processed attributes: ' . print_r($atts, true));
        
        // Get student data
        global $wpdb;
        $students_table = $wpdb->prefix . 'insp_students';
        
        // If no parameters provided, try to get current user's student record
        if (empty($atts['internal_code']) && empty($atts['id'])) {
            if (!is_user_logged_in()) {
                return '<div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">' . __('Please log in to view your documents.', 'student-manager') . '</div>';
            }
            
            $current_user_id = get_current_user_id();
            $student = $this->get_student_by_user_id($current_user_id);
            
            if (!$student) {
                return '<div class="student-manager-container bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">' . __('No student record found for your account.', 'student-manager') . '</div>';
            }
        } else {
            // Use provided parameters
            if (!empty($atts['internal_code'])) {
                $student = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $students_table WHERE internal_code = %s AND deleted_at IS NULL",
                    $atts['internal_code']
                ));
            } else {
                $student = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $students_table WHERE id = %d AND deleted_at IS NULL",
                    intval($atts['id'])
                ));
            }
        }
        
        if (!$student) {
            return '<div class="student-manager-container bg-yellow-50 border border-yellow-200 rounded-lg p-4 text-yellow-800">
                        <p class="font-medium">' . __('No student record found', 'student-manager') . '</p>
                        <p class="text-sm">' . __('Please log in to view your student data or contact support if you believe this is an error.', 'student-manager') . '</p>
                    </div>';
        }
        
        // Determine filtering criteria
        $year_level_id = !empty($atts['year_level_id']) ? intval($atts['year_level_id']) : $student->year_level_id;
        $course_id = null;
        
        // Handle course filtering
        if (!empty($atts['course_id'])) {
            $course_id = intval($atts['course_id']);
        } elseif (!empty($atts['course_name'])) {
            // Look up course by name
            if (class_exists('Student_Manager_Courses')) {
                $course = Student_Manager_Courses::get_course_by_name($atts['course_name']);
                if ($course) {
                    $course_id = $course->id;
                }
            }
        }
        
        error_log('Student Manager: Getting documents for year level ID: ' . $year_level_id . ', course ID: ' . $course_id);
        
        // Check if Document Library class exists
        if (!class_exists('Student_Manager_Document_Library')) {
            error_log('Student Manager: Document Library class not found');
            return '<div class="bg-red-50 border border-red-200 rounded-lg p-4 text-red-800">
                        <p class="font-medium">' . __('Document Library not available', 'student-manager') . '</p>
                        <p class="text-sm">' . __('The document library feature is not installed or activated.', 'student-manager') . '</p>
                    </div>';
        }
        
        // Use new flexible filtering method
        $filters = array();
        if ($year_level_id) {
            $filters['year_level_id'] = $year_level_id;
        }
        if ($course_id) {
            $filters['course_id'] = $course_id;
        }
        
        $documents = Student_Manager_Document_Library::get_documents($filters);
        error_log('Student Manager: Documents found: ' . print_r($documents, true));
        
        if (empty($documents)) {
            return '<div class="bg-blue-50 border border-blue-200 rounded-lg p-4 text-blue-800">
                        <p class="font-medium">' . __('No documents available', 'student-manager') . '</p>
                        <p class="text-sm">' . __('There are currently no documents available for your year level.', 'student-manager') . '</p>
                    </div>';
        }
        
        $output = '<style>
            .student-documents svg { width: 1.5rem !important; height: 1.5rem !important; max-width: 1.5rem !important; max-height: 1.5rem !important; }
            .student-documents .w-6 { width: 1.5rem !important; max-width: 1.5rem !important; }
            .student-documents .h-6 { height: 1.5rem !important; max-height: 1.5rem !important; }
            .student-documents .w-3 { width: 0.75rem !important; max-width: 0.75rem !important; }
            .student-documents .h-3 { height: 0.75rem !important; max-height: 0.75rem !important; }
            .student-documents .w-8 { width: 2rem !important; max-width: 2rem !important; }
            .student-documents .h-8 { height: 2rem !important; max-height: 2rem !important; }
        </style>';
        $output .= '<div class="student-documents bg-white shadow-lg rounded-lg overflow-hidden border border-gray-200">';
        $output .= '<div class="px-6 py-4" style="background: ' . esc_attr($atts['header_color']) . ';">';
        $output .= '<h2 class="text-2xl font-bold text-white flex items-center">';
        $output .= '<svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 1.5rem; height: 1.5rem;">';
        $output .= '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>';
        $output .= '</svg>';
        $output .= __('Available Documents', 'student-manager');
        $output .= '</h2>';
        $output .= '</div>';
        
        $output .= '<div class="p-6">';
        
        // Group documents by year level and course
        $grouped_docs = array();
        foreach ($documents as $doc) {
            $year_key = $doc->year_level_name ?: 'All Year Levels';
            $course_key = $doc->course_name ?: 'All Courses';
            $key = $year_key;
            
            // If we have course information and it's not "All Courses", include it in the grouping
            if ($doc->course_name) {
                $key = $year_key . ' - ' . $course_key;
            }
            
            if (!isset($grouped_docs[$key])) {
                $grouped_docs[$key] = array(
                    'year_level' => $year_key,
                    'course' => $course_key,
                    'documents' => array()
                );
            }
            $grouped_docs[$key]['documents'][] = $doc;
        }
        
        foreach ($grouped_docs as $group_key => $group_data) {
            $output .= '<div class="mb-8">';
            $output .= '<h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">';
            $output .= '<span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm font-medium mr-2">' . esc_html($group_data['year_level']) . '</span>';
            if ($group_data['course'] !== 'All Courses') {
                $output .= '<span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm font-medium">' . esc_html($group_data['course']) . '</span>';
            }
            $output .= '</h3>';
            
            $docs = $group_data['documents'];
            
            // Table format
            $output .= '<div class="overflow-x-auto">';
            $output .= '<table class="min-w-full divide-y divide-gray-200 border border-gray-200 rounded-lg">';
            $output .= '<thead class="bg-gray-50">';
            $output .= '<tr>';
            $output .= '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . __('Document', 'student-manager') . '</th>';
            $output .= '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . __('Course', 'student-manager') . '</th>';
            $output .= '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . __('Type', 'student-manager') . '</th>';
            $output .= '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . __('Size', 'student-manager') . '</th>';
            $output .= '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . __('Downloads', 'student-manager') . '</th>';
            $output .= '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . __('Upload Date', 'student-manager') . '</th>';
            $output .= '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">' . __('Action', 'student-manager') . '</th>';
            $output .= '</tr>';
            $output .= '</thead>';
            $output .= '<tbody class="bg-white divide-y divide-gray-200">';
            
            foreach ($docs as $doc) {
                $file_extension = strtoupper(pathinfo($doc->file_name, PATHINFO_EXTENSION));
                $file_size = $doc->file_size ? size_format($doc->file_size) : 'Unknown size';
                
                // Icon based on file type
                $icon_class = 'text-gray-500';
                $bg_class = 'bg-gray-100';
                
                if (in_array($file_extension, ['PDF'])) {
                    $icon_class = 'text-red-500';
                    $bg_class = 'bg-red-100';
                } elseif (in_array($file_extension, ['DOC', 'DOCX'])) {
                    $icon_class = 'text-blue-500';
                    $bg_class = 'bg-blue-100';
                } elseif (in_array($file_extension, ['XLS', 'XLSX'])) {
                    $icon_class = 'text-green-500';
                    $bg_class = 'bg-green-100';
                } elseif (in_array($file_extension, ['PPT', 'PPTX'])) {
                    $icon_class = 'text-orange-500';
                    $bg_class = 'bg-orange-100';
                } elseif (in_array($file_extension, ['JPG', 'JPEG', 'PNG', 'GIF'])) {
                    $icon_class = 'text-purple-500';
                    $bg_class = 'bg-purple-100';
                }
                
                $output .= '<tr class="hover:bg-gray-50">';
                
                // Document name with icon
                $output .= '<td class="px-6 py-4 whitespace-nowrap">';
                $output .= '<div class="flex items-center">';
                $output .= '<div class="flex-shrink-0 ' . $bg_class . ' p-2 rounded-lg mr-3">';
                $output .= '<svg class="w-6 h-6 ' . $icon_class . '" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 1.5rem; height: 1.5rem;">';
                $output .= '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>';
                $output .= '</svg>';
                $output .= '</div>';
                $output .= '<div>';
                $output .= '<div class="text-sm font-medium text-gray-900">' . esc_html($doc->title) . '</div>';
                if ($doc->description) {
                    $output .= '<div class="text-sm text-gray-500">' . esc_html($doc->description) . '</div>';
                }
                $output .= '</div>';
                $output .= '</div>';
                $output .= '</td>';
                
                // Course name
                $output .= '<td class="px-6 py-4 whitespace-nowrap">';
                if ($doc->course_name) {
                    $output .= '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">' . esc_html($doc->course_name) . '</span>';
                } else {
                    $output .= '<span class="text-gray-400 text-sm">' . __('All Courses', 'student-manager') . '</span>';
                }
                $output .= '</td>';
                
                // File type
                $output .= '<td class="px-6 py-4 whitespace-nowrap">';
                $output .= '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ' . $bg_class . ' ' . $icon_class . '">' . $file_extension . '</span>';
                $output .= '</td>';
                
                // File size
                $output .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">' . $file_size . '</td>';
                
                // Download count
                $output .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">' . intval($doc->download_count) . '</td>';
                
                // Upload date
                $output .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">' . date_i18n(get_option('date_format'), strtotime($doc->created_at)) . '</td>';
                
                // Download button
                $download_url = admin_url('admin-ajax.php?action=download_document&id=' . $doc->id);
                $output .= '<td class="px-6 py-4 whitespace-nowrap text-sm font-medium">';
                $output .= '<a href="' . esc_url($download_url) . '" class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors duration-200" target="_blank">';
                $output .= '<svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 1rem; height: 1rem;">';
                $output .= '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>';
                $output .= '</svg>';
                $output .= __('Download', 'student-manager');
                $output .= '</a>';
                $output .= '</td>';
                
                $output .= '</tr>';
            }
            
            $output .= '</tbody>';
            $output .= '</table>';
            $output .= '</div>';
            $output .= '</div>';
        }
        
        $output .= '</div>';
        $output .= '</div>';
        
        return $output;
    }
    
    /**
     * Student Schedule Shortcode
     * Usage: [student_schedule] or [student_schedule schedule_id="1"] or [student_schedule year_level_id="2"]
     */
    public function student_schedule_shortcode($atts) {
        $this->ensure_tailwind_loaded();
        
        $atts = shortcode_atts(array(
            'schedule_id' => '',
            'year_level_id' => '',
            'internal_code' => '',
            'id' => ''
        ), $atts);
        
        // Get student data if needed for year level filtering
        $student = null;
        if (empty($atts['schedule_id']) && empty($atts['year_level_id'])) {
            if (!empty($atts['internal_code']) || !empty($atts['id'])) {
                global $wpdb;
                $students_table = $wpdb->prefix . 'insp_students';
                
                if (!empty($atts['internal_code'])) {
                    $student = $wpdb->get_row($wpdb->prepare(
                        "SELECT * FROM $students_table WHERE internal_code = %s AND deleted_at IS NULL",
                        $atts['internal_code']
                    ));
                } else {
                    $student = $wpdb->get_row($wpdb->prepare(
                        "SELECT * FROM $students_table WHERE id = %d AND deleted_at IS NULL",
                        intval($atts['id'])
                    ));
                }
            } else {
                // Try to get current user's student record
                if (is_user_logged_in()) {
                    $current_user_id = get_current_user_id();
                    $student = $this->get_student_by_user_id($current_user_id);
                }
            }
        }
        
        // Check if Schedule Editor class exists
        if (!class_exists('Student_Manager_Schedule_Editor')) {
            return '<div class="bg-red-50 border border-red-200 rounded-lg p-4 text-red-800">
                        <p class="font-medium">' . __('Schedule system not available', 'student-manager') . '</p>
                        <p class="text-sm">' . __('The schedule editor feature is not installed or activated.', 'student-manager') . '</p>
                    </div>';
        }
        
        // Get schedule data
        if (!empty($atts['schedule_id'])) {
            // Display specific schedule
            $schedule_data = Student_Manager_Schedule_Editor::get_schedule_with_rows(intval($atts['schedule_id']));
            if (!$schedule_data) {
                return '<div class="student-manager-container bg-yellow-50 border border-yellow-200 rounded-lg p-4 text-yellow-800">
                            <p class="font-medium">' . __('Schedule not found', 'student-manager') . '</p>
                            <p class="text-sm">' . __('The requested schedule could not be found or is not active.', 'student-manager') . '</p>
                        </div>';
            }
            $schedules = array($schedule_data);
        } else {
            // Get schedules based on year level
            $year_level_id = null;
            if (!empty($atts['year_level_id'])) {
                $year_level_id = intval($atts['year_level_id']);
            } elseif ($student && $student->year_level_id) {
                $year_level_id = $student->year_level_id;
            }
            
            $filters = array();
            if ($year_level_id) {
                $filters['year_level_id'] = $year_level_id;
            }
            
            $schedule_list = Student_Manager_Schedule_Editor::get_schedules($filters);
            $schedules = array();
            
            foreach ($schedule_list as $schedule) {
                $schedule_data = Student_Manager_Schedule_Editor::get_schedule_with_rows($schedule->id);
                if ($schedule_data) {
                    $schedules[] = $schedule_data;
                }
            }
        }
        
        if (empty($schedules)) {
            return '<div class="bg-blue-50 border border-blue-200 rounded-lg p-4 text-blue-800">
                        <p class="font-medium">' . __('No schedules available', 'student-manager') . '</p>
                        <p class="text-sm">' . __('There are currently no schedules available for your year level.', 'student-manager') . '</p>
                    </div>';
        }
        
        $output = '<div class="student-schedules">';
        
        foreach ($schedules as $schedule_data) {
            $schedule = $schedule_data['schedule'];
            $rows = $schedule_data['rows'];
            $columns = json_decode($schedule->columns_config, true);
            
            $output .= '<div class="bg-white shadow-lg rounded-lg overflow-hidden border border-gray-200 mb-6">';
            
            // Header with custom color
            $header_color = !empty($schedule->header_color) ? esc_attr($schedule->header_color) : '#3B82F6';
            $output .= '<div class="px-6 py-4" style="background: linear-gradient(135deg, ' . $header_color . ' 0%, ' . $header_color . 'dd 100%);">';
            $output .= '<h2 class="text-2xl font-bold text-white flex items-center">';
            $output .= '<svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">';
            $output .= '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>';
            $output .= '</svg>';
            $output .= esc_html($schedule->title);
            $output .= '</h2>';
            
            if ($schedule->description) {
                $output .= '<p class="text-blue-100 mt-2">' . esc_html($schedule->description) . '</p>';
            }
            
            if ($schedule->year_level_name) {
                $output .= '<div class="mt-2">';
                $output .= '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">';
                $output .= esc_html($schedule->year_level_name);
                $output .= '</span>';
                $output .= '</div>';
            }
            
            $output .= '</div>';
            
            // Schedule Table
            $output .= '<div class="p-6">';
            
            if (!empty($rows)) {
                $output .= '<div class="overflow-x-auto">';
                $output .= '<table class="min-w-full divide-y divide-gray-200 border border-gray-200 rounded-lg">';
                
                // Table Header
                $output .= '<thead class="bg-gray-50">';
                $output .= '<tr>';
                foreach ($columns as $column) {
                    $output .= '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">';
                    $output .= esc_html($column);
                    $output .= '</th>';
                }
                $output .= '</tr>';
                $output .= '</thead>';
                
                // Table Body
                $output .= '<tbody class="bg-white divide-y divide-gray-200">';
                foreach ($rows as $row) {
                    $row_data = json_decode($row->row_data, true);
                    $output .= '<tr class="hover:bg-gray-50">';
                    
                    foreach ($columns as $index => $column) {
                        $cell_value = isset($row_data[$index]) ? $row_data[$index] : '';
                        $output .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">';
                        
                        // Special formatting for first column (usually time)
                        if ($index === 0 && !empty($cell_value)) {
                            $output .= '<span class="font-medium text-blue-600">' . esc_html($cell_value) . '</span>';
                        } else {
                            $output .= esc_html($cell_value);
                        }
                        
                        $output .= '</td>';
                    }
                    
                    $output .= '</tr>';
                }
                $output .= '</tbody>';
                $output .= '</table>';
                $output .= '</div>';
            } else {
                $output .= '<div class="text-center py-8 text-gray-500">';
                $output .= '<svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">';
                $output .= '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>';
                $output .= '</svg>';
                $output .= '<p class="mt-2">' . __('No schedule data available', 'student-manager') . '</p>';
                $output .= '</div>';
            }
            
            $output .= '</div>';
            $output .= '</div>';
        }
        
        $output .= '</div>';
        
        return $output;
    }
    
    /**
     * Student Shortcodes Menu
     * Usage: [student_shortcodes_menu]
     * Displays a comprehensive menu of all available shortcodes and their usage
     */
    public function student_shortcodes_menu_shortcode($atts) {
        $this->ensure_tailwind_loaded();
        
        $atts = shortcode_atts(array(
            'header_color' => '#6366F1'
        ), $atts);
        
        ob_start();
        ?>
        <div class="student-manager-container max-w-6xl mx-auto bg-white shadow-lg rounded-lg overflow-hidden">
            <div class="px-6 py-4" style="background: <?php echo esc_attr($atts['header_color']); ?>;">
                <h2 class="text-2xl font-bold text-white"><?php echo __('Student Shortcodes', 'student-manager'); ?></h2>
                <p class="text-white text-opacity-80"><?php echo __('Available shortcodes for displaying student information', 'student-manager'); ?></p>
            </div>
            
            <div class="p-6">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    
                    <!-- Student Data Shortcode -->
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
                        <div class="flex items-center mb-4">
                            <div class="bg-blue-100 p-2 rounded-lg mr-3">
                                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-blue-800"><?php echo __('Student Data', 'student-manager'); ?></h3>
                        </div>
                        <p class="text-blue-700 mb-4"><?php echo __('Displays comprehensive student information including personal details and academic status.', 'student-manager'); ?></p>
                        
                        <div class="space-y-2">
                            <div class="bg-white p-3 rounded border">
                                <code class="text-sm text-blue-800 font-mono">[student_data]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php echo __('Shows current logged-in user\'s data', 'student-manager'); ?></p>
                            </div>
                            <div class="bg-white p-3 rounded border">
                                <code class="text-sm text-blue-800 font-mono">[student_data internal_code="ABC123"]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php echo __('Shows specific student by internal code', 'student-manager'); ?></p>
                            </div>
                            <div class="bg-white p-3 rounded border">
                                <code class="text-sm text-blue-800 font-mono">[student_data id="1"]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php echo __('Shows specific student by ID', 'student-manager'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Student Hours Shortcode -->
                    <div class="bg-green-50 border border-green-200 rounded-lg p-6">
                        <div class="flex items-center mb-4">
                            <div class="bg-green-100 p-2 rounded-lg mr-3">
                                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-green-800"><?php echo __('Practice Hours', 'student-manager'); ?></h3>
                        </div>
                        <p class="text-green-700 mb-4"><?php echo __('Displays student practice hours with statistics and absence tracking.', 'student-manager'); ?></p>
                        
                        <div class="space-y-2">
                            <div class="bg-white p-3 rounded border">
                                <code class="text-sm text-green-800 font-mono">[student_hours]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php echo __('Shows current user\'s practice hours', 'student-manager'); ?></p>
                            </div>
                            <div class="bg-white p-3 rounded border">
                                <code class="text-sm text-green-800 font-mono">[student_hours internal_code="ABC123"]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php echo __('Shows specific student\'s hours', 'student-manager'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Student Exams Shortcode -->
                    <div class="bg-purple-50 border border-purple-200 rounded-lg p-6">
                        <div class="flex items-center mb-4">
                            <div class="bg-purple-100 p-2 rounded-lg mr-3">
                                <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-purple-800"><?php echo __('Exam Results', 'student-manager'); ?></h3>
                        </div>
                        <p class="text-purple-700 mb-4"><?php echo __('Shows exam results with scores, percentages, and pass/fail status.', 'student-manager'); ?></p>
                        
                        <div class="space-y-2">
                            <div class="bg-white p-3 rounded border">
                                <code class="text-sm text-purple-800 font-mono">[student_exams]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php echo __('Shows current user\'s exam results', 'student-manager'); ?></p>
                            </div>
                            <div class="bg-white p-3 rounded border">
                                <code class="text-sm text-purple-800 font-mono">[student_exams internal_code="ABC123"]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php echo __('Shows specific student\'s exams', 'student-manager'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Student Seminars Shortcode -->
                    <div class="bg-indigo-50 border border-indigo-200 rounded-lg p-6">
                        <div class="flex items-center mb-4">
                            <div class="bg-indigo-100 p-2 rounded-lg mr-3">
                                <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-indigo-800"><?php echo __('Seminars', 'student-manager'); ?></h3>
                        </div>
                        <p class="text-indigo-700 mb-4"><?php echo __('Displays seminar attendance, certificates, and participation status.', 'student-manager'); ?></p>
                        
                        <div class="space-y-2">
                            <div class="bg-white p-3 rounded border">
                                <code class="text-sm text-indigo-800 font-mono">[student_seminars]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php echo __('Shows current user\'s seminars', 'student-manager'); ?></p>
                            </div>
                            <div class="bg-white p-3 rounded border">
                                <code class="text-sm text-indigo-800 font-mono">[student_seminars internal_code="ABC123"]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php echo __('Shows specific student\'s seminars', 'student-manager'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Student Tuition Fees Shortcode -->
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-6">
                        <div class="flex items-center mb-4">
                            <div class="bg-yellow-100 p-2 rounded-lg mr-3">
                                <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-yellow-800"><?php echo __('Tuition Fees', 'student-manager'); ?></h3>
                        </div>
                        <p class="text-yellow-700 mb-4"><?php echo __('Shows tuition fee records, payment status, and financial summaries.', 'student-manager'); ?></p>
                        
                        <div class="space-y-2">
                            <div class="bg-white p-3 rounded border">
                                <code class="text-sm text-yellow-800 font-mono">[student_tuition_fees]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php echo __('Shows current user\'s tuition fees', 'student-manager'); ?></p>
                            </div>
                            <div class="bg-white p-3 rounded border">
                                <code class="text-sm text-yellow-800 font-mono">[student_tuition_fees internal_code="ABC123"]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php echo __('Shows specific student\'s fees', 'student-manager'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Student Documents Shortcode -->
                    <div class="bg-teal-50 border border-teal-200 rounded-lg p-6">
                        <div class="flex items-center mb-4">
                            <div class="bg-teal-100 p-2 rounded-lg mr-3">
                                <svg class="w-6 h-6 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-teal-800"><?php echo __('Documents', 'student-manager'); ?></h3>
                        </div>
                        <p class="text-teal-700 mb-4"><?php echo __('Displays documents available for the student\'s year level with download functionality.', 'student-manager'); ?></p>
                        
                        <div class="space-y-2">
                            <div class="bg-white p-3 rounded border">
                                <code class="text-sm text-teal-800 font-mono">[student_documents]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php echo __('Shows documents for current user\'s year level and courses', 'student-manager'); ?></p>
                            </div>
                            <div class="bg-white p-3 rounded border">
                                <code class="text-sm text-teal-800 font-mono">[student_documents course_name="Mathematics"]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php echo __('Shows documents for specific course', 'student-manager'); ?></p>
                            </div>
                            <div class="bg-white p-3 rounded border">
                                <code class="text-sm text-teal-800 font-mono">[student_documents year_level_id="1" course_id="2"]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php echo __('Shows documents for specific year level and course', 'student-manager'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Student Schedule Shortcode -->
                    <div class="bg-purple-50 border border-purple-200 rounded-lg p-6">
                        <div class="flex items-center mb-4">
                            <div class="bg-purple-100 p-2 rounded-lg mr-3">
                                <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-purple-800"><?php echo __('Student Schedule', 'student-manager'); ?></h3>
                        </div>
                        <p class="text-purple-700 mb-4"><?php echo __('Displays student schedules with customizable columns and year level filtering.', 'student-manager'); ?></p>
                        
                        <div class="space-y-2">
                            <div class="bg-white p-3 rounded border">
                                <code class="text-sm text-purple-800 font-mono">[student_schedule]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php echo __('Shows schedules for current user\'s year level', 'student-manager'); ?></p>
                            </div>
                            <div class="bg-white p-3 rounded border">
                                <code class="text-sm text-purple-800 font-mono">[student_schedule schedule_id="1"]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php echo __('Shows specific schedule by ID', 'student-manager'); ?></p>
                            </div>
                            <div class="bg-white p-3 rounded border">
                                <code class="text-sm text-purple-800 font-mono">[student_schedule year_level_id="2"]</code>
                                <p class="text-xs text-gray-600 mt-1"><?php echo __('Shows schedules for specific year level', 'student-manager'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                </div>
                
                <!-- Usage Guidelines -->
                <div class="mt-8 bg-gray-50 border border-gray-200 rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">📋 <?php echo __('Usage Guidelines', 'student-manager'); ?></h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <h4 class="font-medium text-gray-700 mb-2">🔐 <?php echo __('Authentication', 'student-manager'); ?></h4>
                            <ul class="text-sm text-gray-600 space-y-1">
                                <li>• <?php echo __('Shortcodes without parameters require user login', 'student-manager'); ?></li>
                                <li>• <?php echo __('Shows personalized data for logged-in users', 'student-manager'); ?></li>
                                <li>• <?php echo __('Displays appropriate messages for non-logged users', 'student-manager'); ?></li>
                            </ul>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-700 mb-2">🎯 <?php echo __('Parameters', 'student-manager'); ?></h4>
                            <ul class="text-sm text-gray-600 space-y-1">
                                <li>• <code>internal_code</code>: <?php echo __('Student\'s unique code', 'student-manager'); ?></li>
                                <li>• <code>id</code>: <?php echo __('Student\'s database ID', 'student-manager'); ?></li>
                                <li>• <?php echo __('Parameters override automatic user detection', 'student-manager'); ?></li>
                            </ul>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-700 mb-2">🎨 <?php echo __('Styling', 'student-manager'); ?></h4>
                            <ul class="text-sm text-gray-600 space-y-1">
                                <li>• <?php echo __('Uses Tailwind CSS for responsive design', 'student-manager'); ?></li>
                                <li>• <?php echo __('Automatically loads CSS when shortcodes are used', 'student-manager'); ?></li>
                                <li>• <?php echo __('Modern, mobile-friendly interface', 'student-manager'); ?></li>
                            </ul>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-700 mb-2">📊 <?php echo __('Features', 'student-manager'); ?></h4>
                            <ul class="text-sm text-gray-600 space-y-1">
                                <li>• <?php echo __('Real-time data from database', 'student-manager'); ?></li>
                                <li>• <?php echo __('Statistics and summaries included', 'student-manager'); ?></li>
                                <li>• <?php echo __('Year level integration for context', 'student-manager'); ?></li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Copy Section -->
                <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <h4 class="font-medium text-blue-800 mb-3">⚡ <?php echo __('Quick Copy - Most Common Usage', 'student-manager'); ?></h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="bg-white p-3 rounded border">
                            <code class="text-sm text-blue-700 font-mono">[student_data]</code>
                        </div>
                        <div class="bg-white p-3 rounded border">
                            <code class="text-sm text-blue-700 font-mono">[student_hours]</code>
                        </div>
                        <div class="bg-white p-3 rounded border">
                            <code class="text-sm text-blue-700 font-mono">[student_documents]</code>
                        </div>
                        <div class="bg-white p-3 rounded border">
                            <code class="text-sm text-blue-700 font-mono">[student_schedule]</code>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

// Initialize the shortcodes
new Student_Manager_Shortcodes();
