<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap bg-gray-50 min-h-screen">
    <div class="bg-white shadow-sm border-b border-gray-200 px-6 py-4">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold text-gray-900"><?php _e('Reports', 'student-manager'); ?></h1>
        </div>
    </div>
    
    <!-- Report Filters -->
    <div class="max-w-7xl mx-auto py-6 px-6">
        <div class="bg-white shadow-sm rounded-lg border border-gray-200 mb-6">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg leading-6 font-medium text-gray-900"><?php _e('Generate Report', 'student-manager'); ?></h3>
                <p class="mt-1 text-sm text-gray-500"><?php _e('Select report parameters to generate detailed analytics.', 'student-manager'); ?></p>
            </div>
            
            <form id="report-form" class="px-6 py-6">
                <?php wp_nonce_field('student_manager_nonce', 'nonce'); ?>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div>
                        <label for="report-type" class="block text-sm font-medium text-gray-700 mb-2">
                            <?php _e('Report Type', 'student-manager'); ?>
                        </label>
                        <select name="report_type" id="report-type" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                            <option value="summary"><?php _e('Student Summary', 'student-manager'); ?></option>
                            <option value="hours"><?php _e('Hours Report', 'student-manager'); ?></option>
                            <option value="exams"><?php _e('Exam Results', 'student-manager'); ?></option>
                            <option value="seminars"><?php _e('Seminar Attendance', 'student-manager'); ?></option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="date-from" class="block text-sm font-medium text-gray-700 mb-2">
                            <?php _e('Date From', 'student-manager'); ?>
                        </label>
                        <input type="date" name="date_from" id="date-from" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    </div>
                    
                    <div>
                        <label for="date-to" class="block text-sm font-medium text-gray-700 mb-2">
                            <?php _e('Date To', 'student-manager'); ?>
                        </label>
                        <input type="date" name="date_to" id="date-to" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    </div>
                    
                    <div>
                        <label for="student-status" class="block text-sm font-medium text-gray-700 mb-2">
                            <?php _e('Student Status', 'student-manager'); ?>
                        </label>
                        <select name="student_status" id="student-status" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                            <option value=""><?php _e('All Statuses', 'student-manager'); ?></option>
                            <option value="active"><?php _e('Active', 'student-manager'); ?></option>
                            <option value="archived"><?php _e('Archived', 'student-manager'); ?></option>
                            <option value="suspended"><?php _e('Suspended', 'student-manager'); ?></option>
                        </select>
                    </div>
                </div>
                
                <div class="flex justify-end mt-6">
                    <button type="button" id="generate-report" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <?php _e('Generate Report', 'student-manager'); ?>
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Quick Stats -->
        <div class="bg-white shadow-sm rounded-lg border border-gray-200 mb-6">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg leading-6 font-medium text-gray-900"><?php _e('Quick Statistics', 'student-manager'); ?></h3>
                <p class="mt-1 text-sm text-gray-500"><?php _e('Overview of key metrics across all students.', 'student-manager'); ?></p>
            </div>
            
            <?php
            // Get quick stats
            global $wpdb;
            
            $total_students = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}insp_students WHERE deleted_at IS NULL");
            $active_students = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}insp_students WHERE status = 'active' AND deleted_at IS NULL");
            $total_hours = $wpdb->get_var("SELECT SUM(practice_minutes) FROM {$wpdb->prefix}insp_student_hours WHERE deleted_at IS NULL");
            $total_exams = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}insp_student_exams WHERE deleted_at IS NULL");
            ?>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 p-6">
                <div class="bg-blue-50 rounded-lg p-4 border border-blue-200">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <svg class="h-8 w-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-blue-600"><?php _e('Total Students', 'student-manager'); ?></p>
                            <p class="text-2xl font-bold text-blue-900"><?php echo number_format($total_students); ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-green-50 rounded-lg p-4 border border-green-200">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <svg class="h-8 w-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-green-600"><?php _e('Active Students', 'student-manager'); ?></p>
                            <p class="text-2xl font-bold text-green-900"><?php echo number_format($active_students); ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-yellow-50 rounded-lg p-4 border border-yellow-200">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <svg class="h-8 w-8 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-yellow-600"><?php _e('Total Hours', 'student-manager'); ?></p>
                            <p class="text-2xl font-bold text-yellow-900"><?php echo number_format($total_hours / 60, 1); ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-purple-50 rounded-lg p-4 border border-purple-200">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <svg class="h-8 w-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-purple-600"><?php _e('Total Exams', 'student-manager'); ?></p>
                            <p class="text-2xl font-bold text-purple-900"><?php echo number_format($total_exams); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Report Results -->
        <div id="report-results" class="bg-white shadow-sm rounded-lg border border-gray-200" style="display: none;">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg leading-6 font-medium text-gray-900"><?php _e('Report Results', 'student-manager'); ?></h3>
            </div>
            <div id="report-content" class="p-6"></div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Set default dates (last 30 days)
    var today = new Date();
    var thirtyDaysAgo = new Date(today.getTime() - (30 * 24 * 60 * 60 * 1000));
    
    $('#date-to').val(today.toISOString().split('T')[0]);
    $('#date-from').val(thirtyDaysAgo.toISOString().split('T')[0]);
});
</script>
