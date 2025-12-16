<?php
if (!defined('ABSPATH')) {
    exit;
}

// Helper function to generate sortable column header
if (!function_exists('student_sortable_column_header')) {
    function student_sortable_column_header($column_key, $label, $current_orderby, $current_order, $base_url_params = array()) {
        $is_current = ($column_key === $current_orderby);
        $new_order = ($is_current && $current_order === 'ASC') ? 'DESC' : 'ASC';
        
        // Build URL with all current parameters
        $url_params = array_merge($base_url_params, array(
            'orderby' => $column_key,
            'order' => $new_order
        ));
        
        $url = add_query_arg($url_params, admin_url('admin.php'));
        
        $arrow = '';
        if ($is_current) {
            $arrow = $current_order === 'ASC' 
                ? '<svg class="w-4 h-4 inline-block ml-1" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M14.707 10.293a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 111.414-1.414L9 12.586V5a1 1 0 012 0v7.586l2.293-2.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>'
                : '<svg class="w-4 h-4 inline-block ml-1" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 9.707a1 1 0 010-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 01-1.414 1.414L11 7.414V15a1 1 0 11-2 0V7.414L6.707 9.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>';
        }
        
        return sprintf(
            '<a href="%s" class="group inline-flex items-center hover:text-gray-900 transition-colors">%s%s</a>',
            esc_url($url),
            esc_html($label),
            $arrow
        );
    }
}

// Get current sorting parameters
$current_orderby = isset($_GET['orderby']) ? sanitize_text_field($_GET['orderby']) : 'created_at';
$current_order = isset($_GET['order']) ? sanitize_text_field($_GET['order']) : 'DESC';

// Base URL parameters to maintain filters
$base_params = array('page' => 'student-manager');
if (!empty($status)) {
    $base_params['status'] = $status;
}
if (!empty($search)) {
    $base_params['s'] = $search;
}
if ($current_page > 1) {
    $base_params['paged'] = $current_page;
}
?>

<div class="wrap bg-gray-50 min-h-screen">
    <div class="bg-white shadow-sm border-b border-gray-200 px-6 py-4">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold text-gray-900"><?php _e('Students', 'student-manager'); ?></h1>
            
            <?php if (Student_Manager_Capabilities::current_user_can_edit_students()): ?>
            <a href="<?php echo admin_url('admin.php?page=student-manager-add'); ?>" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors duration-200">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                </svg>
                <?php _e('Add New', 'student-manager'); ?>
            </a>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Search and Filters -->
    <div class="bg-white mx-6 mt-6 p-6 rounded-lg shadow-sm border border-gray-200">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex flex-col sm:flex-row gap-4">
                <form method="get" class="flex items-center gap-3">
                    <input type="hidden" name="page" value="student-manager">
                    
                    <select name="status" class="block w-48 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        <option value=""><?php _e('All Statuses', 'student-manager'); ?></option>
                        <option value="active" <?php selected($status, 'active'); ?>><?php _e('Active', 'student-manager'); ?></option>
                        <option value="archived" <?php selected($status, 'archived'); ?>><?php _e('Archived', 'student-manager'); ?></option>
                        <option value="suspended" <?php selected($status, 'suspended'); ?>><?php _e('Suspended', 'student-manager'); ?></option>
                    </select>
                    
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                        </svg>
                        <?php _e('Filter', 'student-manager'); ?>
                    </button>
                </form>
            </div>
            
            <div class="flex items-center gap-4">
                <div class="text-sm text-gray-500">
                    <?php echo esc_html(sprintf(__('Showing %d of %d students', 'student-manager'), count($students), $total_students)); ?>
                </div>
                
                <form method="get" class="flex items-center gap-2">
                    <input type="hidden" name="page" value="student-manager">
                    <?php if ($status): ?>
                    <input type="hidden" name="status" value="<?php echo esc_attr($status); ?>">
                    <?php endif; ?>
                    
                    <div class="relative">
                        <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="<?php _e('Search students...', 'student-manager'); ?>" class="block w-64 pl-10 pr-3 py-2 border border-gray-300 rounded-md leading-5 bg-white placeholder-gray-500 focus:outline-none focus:placeholder-gray-400 focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                    </div>
                    
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        <?php _e('Search', 'student-manager'); ?>
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="flex items-center justify-between mt-6 pt-4 border-t border-gray-200">
            <div class="text-sm text-gray-700">
                <?php echo esc_html(sprintf(__('Page %d of %d', 'student-manager'), $current_page, $total_pages)); ?>
            </div>
            <div class="flex items-center space-x-1">
                <?php
                // Build pagination URL with all current parameters
                $pagination_args = array();
                if (!empty($status)) {
                    $pagination_args['status'] = $status;
                }
                if (!empty($search)) {
                    $pagination_args['s'] = $search;
                }
                if (!empty($current_orderby)) {
                    $pagination_args['orderby'] = $current_orderby;
                }
                if (!empty($current_order)) {
                    $pagination_args['order'] = $current_order;
                }
                
                $pagination = paginate_links(array(
                    'base' => add_query_arg(array_merge($pagination_args, array('paged' => '%#%'))),
                    'format' => '',
                    'prev_text' => '← ' . __('Previous', 'student-manager'),
                    'next_text' => __('Next', 'student-manager') . ' →',
                    'total' => $total_pages,
                    'current' => $current_page,
                    'type' => 'array'
                ));
                
                if ($pagination) {
                    foreach ($pagination as $link) {
                        // Apply styling
                        $link = str_replace('page-numbers', 'inline-flex items-center justify-center px-3 py-2 text-sm leading-tight text-gray-500 bg-white border border-gray-300 hover:bg-gray-100 hover:text-gray-700 transition-colors duration-200', $link);
                        $link = str_replace('current', 'inline-flex items-center justify-center px-3 py-2 text-sm leading-tight text-blue-600 bg-blue-50 border border-blue-300', $link);
                        
                        echo wp_kses_post($link);
                    }
                }
                ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Students Table -->
    <div class="bg-white mx-6 mt-6 rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100 transition-colors">
                            <?php echo student_sortable_column_header('full_name', __('Name', 'student-manager'), $current_orderby, $current_order, $base_params); ?>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100 transition-colors">
                            <?php echo student_sortable_column_header('email', __('Email', 'student-manager'), $current_orderby, $current_order, $base_params); ?>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100 transition-colors">
                            <?php echo student_sortable_column_header('status', __('Status', 'student-manager'), $current_orderby, $current_order, $base_params); ?>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <?php _e('Total Hours', 'student-manager'); ?>
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100 transition-colors">
                            <?php echo student_sortable_column_header('updated_at', __('Last Updated', 'student-manager'), $current_orderby, $current_order, $base_params); ?>
                        </th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Actions', 'student-manager'); ?></th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($students)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900"><?php _e('No students found', 'student-manager'); ?></h3>
                            <p class="mt-1 text-sm text-gray-500"><?php _e('Get started by adding a new student.', 'student-manager'); ?></p>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($students as $student): ?>
                    <?php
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
                    // Calculate total practice hours dynamically
                    $total_hours = Student_Manager_Database::calculate_total_practice_hours($student->id);
                    ?>
                    <tr class="hover:bg-gray-50 transition-colors duration-200">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 h-10 w-10">
                                    <div class="h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center">
                                        <span class="text-sm font-medium text-blue-800"><?php echo esc_html(strtoupper(substr($name, 0, 2))); ?></span>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-medium text-gray-900">
                                        <a href="<?php echo esc_url(admin_url('admin.php?page=student-manager&action=view&student_id=' . $student->id)); ?>" class="hover:text-blue-600 transition-colors duration-200">
                                            <?php echo esc_html($name); ?>
                                        </a>
                                    </div>
                                    <?php if ($student->internal_code): ?>
                                    <div class="text-sm text-gray-500"><?php echo esc_html($student->internal_code); ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900"><?php echo esc_html($email ?: '-'); ?></div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php
                            $status_classes = array(
                                'active' => 'bg-green-100 text-green-800',
                                'archived' => 'bg-gray-100 text-gray-800',
                                'suspended' => 'bg-red-100 text-red-800'
                            );
                            $status_class = $status_classes[$student->status] ?? 'bg-gray-100 text-gray-800';
                            ?>
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full <?php echo esc_attr($status_class); ?>">
                                <?php echo esc_html(ucfirst($student->status)); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900 font-medium"><?php echo esc_html(number_format($total_hours, 2)); ?></div>
                            <div class="text-sm text-gray-500"><?php _e('hours', 'student-manager'); ?></div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <?php echo esc_html(mysql2date(get_option('date_format'), $student->updated_at)); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <div class="flex items-center justify-end space-x-2">
                                <a href="<?php echo esc_url(admin_url('admin.php?page=student-manager&action=view&student_id=' . $student->id)); ?>" class="inline-flex items-center px-3 py-1 border border-gray-300 shadow-sm text-xs font-medium rounded text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <?php _e('View', 'student-manager'); ?>
                                </a>
                                
                                <?php if (Student_Manager_Capabilities::current_user_can_edit_students()): ?>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=student-manager&action=edit&student_id=' . $student->id)); ?>" class="inline-flex items-center px-3 py-1 border border-gray-300 shadow-sm text-xs font-medium rounded text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    <?php _e('Edit', 'student-manager'); ?>
                                </a>
                                <?php endif; ?>
                                
                                <?php if (Student_Manager_Capabilities::current_user_can_delete_students()): ?>
                                <button type="button" class="inline-flex items-center px-3 py-1 border border-red-300 shadow-sm text-xs font-medium rounded text-red-700 bg-white hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 delete-student" data-student-id="<?php echo esc_attr($student->id); ?>">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                    <?php _e('Delete', 'student-manager'); ?>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
/* Sortable column styling */
th.cursor-pointer:hover {
    background-color: #f3f4f6 !important;
}

th.cursor-pointer a {
    display: flex;
    align-items: center;
    width: 100%;
    user-select: none;
    text-decoration: none;
}

th.cursor-pointer a:hover {
    color: #1f2937;
}

th.cursor-pointer svg {
    flex-shrink: 0;
    transition: transform 0.2s ease;
    opacity: 0.8;
}

th.cursor-pointer a:hover svg {
    opacity: 1;
}
</style>
