<?php
/**
 * FluentCRM Profile Integration Class
 * 
 * Adds Student Management activities to FluentCRM contact profiles
 */

if (!defined('ABSPATH')) {
    exit;
}

class Student_Manager_FluentCRM_Profile_Integration {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public static function init() {
        $instance = self::get_instance();
        $instance->hooks();
    }
    
    private function hooks() {
        // Debug log hooks registration
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Student Manager: Registering fluent_crm/after_init hook');
        }
        add_action('fluent_crm/after_init', array($this, 'register_profile_section'));
    }
    
    public function register_profile_section() {
        // Debug log method call
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Student Manager: register_profile_section() called');
        }
        
        // Check if settings allow profile section
        $settings = get_option('student_manager_settings', array());
        if (!isset($settings['fluentcrm_profile_section_enabled']) || !$settings['fluentcrm_profile_section_enabled']) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Student Manager: Profile section disabled in settings');
            }
            return;
        }
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Student Manager: Profile section enabled, proceeding with registration');
        }
        
        $key = 'student_management_activities';
        $sectionTitle = __('Student Activities', 'student-manager');
        
        $self = $this;
        $callback = function($contentArr, $subscriber) use ($self) {
            $student = $self->get_student_by_subscriber_id($subscriber->id);
            
            if (!$student) {
                $contentArr['heading'] = __('Student Learning Activities', 'student-manager');
                $contentArr['content_html'] = '<p>' . __('No student record found for this contact.', 'student-manager') . '</p>';
                return $contentArr;
            }
            
            $contentArr['heading'] = __('Student Learning Activities', 'student-manager');
            $contentArr['content_html'] = $self->render_activities($student);
            
            return $contentArr;
        };
        
        FluentCrmApi('extender')->addProfileSection($key, $sectionTitle, $callback);
        
        // Debug log
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Student Manager: FluentCRM Profile Section registered successfully with key: ' . $key);
        }
    }
    
    private function get_student_by_subscriber_id($subscriber_id) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}insp_students WHERE subscriber_id = %d AND deleted_at IS NULL",
            $subscriber_id
        ));
    }
    
    private function render_activities($student) {
        $stats = $this->get_student_statistics($student->id);
        $recent_activities = $this->get_recent_activities($student->id, 5);
        
        $html = '<div class="student-activities-section">';
        
        // Statistics boxes
        $html .= '<div class="activity-summary" style="display: flex; gap: 15px; margin-bottom: 20px;">';
        
        $html .= '<div class="stat-box" style="background: #f8f9fa; padding: 15px; border-radius: 6px; text-align: center; flex: 1;">';
        $html .= '<h4 style="margin: 0 0 5px 0; color: #495057; font-size: 14px;">' . __('Practice Minutes', 'student-manager') . '</h4>';
        $html .= '<span class="stat-number" style="font-size: 24px; font-weight: bold; color: #007cba;">' . number_format($stats['total_practice_minutes'], 0) . '</span>';
        $html .= '</div>';
        
        $html .= '<div class="stat-box" style="background: #f8f9fa; padding: 15px; border-radius: 6px; text-align: center; flex: 1;">';
        $html .= '<h4 style="margin: 0 0 5px 0; color: #495057; font-size: 14px;">' . __('Exams', 'student-manager') . '</h4>';
        $html .= '<span class="stat-number" style="font-size: 24px; font-weight: bold; color: #28a745;">' . $stats['total_exams'] . '</span>';
        $html .= '</div>';
        
        $html .= '<div class="stat-box" style="background: #f8f9fa; padding: 15px; border-radius: 6px; text-align: center; flex: 1;">';
        $html .= '<h4 style="margin: 0 0 5px 0; color: #495057; font-size: 14px;">' . __('Seminars', 'student-manager') . '</h4>';
        $html .= '<span class="stat-number" style="font-size: 24px; font-weight: bold; color: #6f42c1;">' . $stats['total_seminars'] . '</span>';
        $html .= '</div>';
        
        $html .= '</div>';
        
        // Recent activities
        if (!empty($recent_activities)) {
            $html .= '<div class="recent-activities">';
            $html .= '<h4 style="margin: 0 0 15px 0; color: #495057;">' . __('Recent Activities', 'student-manager') . '</h4>';
            $html .= '<ul class="activity-list" style="list-style: none; padding: 0; margin: 0;">';
            
            foreach ($recent_activities as $activity) {
                $html .= '<li class="activity-item" style="display: flex; align-items: flex-start; padding: 10px; border-bottom: 1px solid #e9ecef; margin-bottom: 10px;">';
                $html .= '<span class="activity-icon" style="margin-right: 10px; font-size: 18px;">' . $activity['icon'] . '</span>';
                $html .= '<div class="activity-content" style="flex: 1;">';
                $html .= '<strong style="color: #495057;">' . esc_html($activity['title']) . '</strong>';
                $html .= '<p style="margin: 5px 0; color: #6c757d; font-size: 14px;">' . esc_html($activity['description']) . '</p>';
                $html .= '<small style="color: #adb5bd;">' . esc_html($activity['date']) . '</small>';
                $html .= '</div>';
                $html .= '</li>';
            }
            
            $html .= '</ul>';
            $html .= '</div>';
        }
        
        // View all link
        $student_url = admin_url('admin.php?page=student-manager&action=view&student_id=' . $student->id);
        $html .= '<div class="view-all" style="margin-top: 20px; text-align: center;">';
        $html .= '<a href="' . esc_url($student_url) . '" class="button" style="background: #007cba; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px;">';
        $html .= __('View All Activities', 'student-manager');
        $html .= '</a>';
        $html .= '</div>';
        
        $html .= '</div>';
        
        return $html;
    }
    
    private function get_student_statistics($student_id) {
        global $wpdb;
        
        // Total practice minutes only
        $total_practice_minutes = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(practice_minutes) 
             FROM {$wpdb->prefix}insp_student_hours 
             WHERE student_id = %d AND deleted_at IS NULL",
            $student_id
        ));
        
        // Total exams
        $total_exams = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) 
             FROM {$wpdb->prefix}insp_student_exams 
             WHERE student_id = %d AND deleted_at IS NULL",
            $student_id
        ));
        
        // Total seminars
        $total_seminars = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) 
             FROM {$wpdb->prefix}insp_student_seminars 
             WHERE student_id = %d AND deleted_at IS NULL",
            $student_id
        ));
        
        return array(
            'total_practice_minutes' => $total_practice_minutes ?: 0,
            'total_exams' => $total_exams ?: 0,
            'total_seminars' => $total_seminars ?: 0
        );
    }
    
    private function get_recent_activities($student_id, $limit = 5) {
        global $wpdb;
        
        $activities = array();
        
        // Get recent hours
        $hours = $wpdb->get_results($wpdb->prepare(
            "SELECT 'hours' as type, semester, practice_minutes, absence_days, created_at 
             FROM {$wpdb->prefix}insp_student_hours 
             WHERE student_id = %d AND deleted_at IS NULL 
             ORDER BY created_at DESC 
             LIMIT %d",
            $student_id, $limit
        ));
        
        foreach ($hours as $hour) {
            $activities[] = array(
                'type' => 'hours',
                'icon' => '📚',
                'title' => __('Learning Hours', 'student-manager'),
                'description' => sprintf(
                    __('Semester: %s, Practice: %s min, Absence: %s days', 'student-manager'),
                    $hour->semester,
                    $hour->practice_minutes,
                    $hour->absence_days
                ),
                'date' => mysql2date(get_option('date_format'), $hour->created_at),
                'timestamp' => strtotime($hour->created_at)
            );
        }
        
        // Get recent exams
        $exams = $wpdb->get_results($wpdb->prepare(
            "SELECT 'exams' as type, subject, exam_type, percentage, result, created_at 
             FROM {$wpdb->prefix}insp_student_exams 
             WHERE student_id = %d AND deleted_at IS NULL 
             ORDER BY created_at DESC 
             LIMIT %d",
            $student_id, $limit
        ));
        
        foreach ($exams as $exam) {
            $activities[] = array(
                'type' => 'exams',
                'icon' => '📝',
                'title' => __('Exam Result', 'student-manager'),
                'description' => sprintf(
                    __('Subject: %s, Result: %s%% (%s)', 'student-manager'),
                    $exam->subject,
                    $exam->percentage,
                    $exam->result
                ),
                'date' => mysql2date(get_option('date_format'), $exam->created_at),
                'timestamp' => strtotime($exam->created_at)
            );
        }
        
        // Get recent seminars
        $seminars = $wpdb->get_results($wpdb->prepare(
            "SELECT 'seminars' as type, seminar_name, hours, participated, created_at 
             FROM {$wpdb->prefix}insp_student_seminars 
             WHERE student_id = %d AND deleted_at IS NULL 
             ORDER BY created_at DESC 
             LIMIT %d",
            $student_id, $limit
        ));
        
        foreach ($seminars as $seminar) {
            $activities[] = array(
                'type' => 'seminars',
                'icon' => '🎓',
                'title' => __('Seminar Participation', 'student-manager'),
                'description' => sprintf(
                    __('Name: %s, Hours: %s, Participated: %s', 'student-manager'),
                    $seminar->seminar_name,
                    $seminar->hours,
                    $seminar->participated ? __('Yes', 'student-manager') : __('No', 'student-manager')
                ),
                'date' => mysql2date(get_option('date_format'), $seminar->created_at),
                'timestamp' => strtotime($seminar->created_at)
            );
        }
        
        // Sort by timestamp (most recent first)
        usort($activities, function($a, $b) {
            return $b['timestamp'] - $a['timestamp'];
        });
        
        return array_slice($activities, 0, $limit);
    }
}
