<?php
// Hours table partial for AJAX refresh
// Get visible columns from display options
$visible_columns = Student_Manager_Display_Options::get_visible_hours_columns();

if (empty($hours)): ?>
    <p class="text-gray-500"><?php _e('No hours recorded yet.', 'student-manager'); ?></p>
<?php else: ?>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <?php if ($visible_columns['semester']): ?>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="semester">
                        <?php _e('Semester', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <?php endif; ?>
                    <?php if ($visible_columns['course']): ?>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="course">
                        <?php _e('Course', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <?php endif; ?>
                    <?php if ($visible_columns['year_level']): ?>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        <?php _e('Year Level', 'student-manager'); ?>
                    </th>
                    <?php endif; ?>
                    <?php if ($visible_columns['absence_days']): ?>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="absence">
                        <?php _e('Absence Days', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <?php endif; ?>
                    <?php if ($visible_columns['practice_minutes']): ?>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="practice">
                        <?php _e('Practice Minutes', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <?php endif; ?>
                    <?php if ($visible_columns['date']): ?>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        <?php _e('Date', 'student-manager'); ?>
                    </th>
                    <?php endif; ?>
                    <?php if ($visible_columns['type']): ?>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        <?php _e('Type', 'student-manager'); ?>
                    </th>
                    <?php endif; ?>
                    <?php if ($visible_columns['note']): ?>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        <?php _e('Note', 'student-manager'); ?>
                    </th>
                    <?php endif; ?>
                    <?php if (Student_Manager_Capabilities::current_user_can_edit_students()): ?>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Actions', 'student-manager'); ?></th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($hours as $hour): ?>
                <tr>
                    <?php if ($visible_columns['semester']): ?>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo esc_html($hour->semester); ?></td>
                    <?php endif; ?>
                    <?php if ($visible_columns['course']): ?>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <?php if ($hour->course_display_name): ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                <?php echo esc_html($hour->course_display_name); ?>
                            </span>
                        <?php else: ?>
                            <span class="text-gray-400"><?php _e('No Course', 'student-manager'); ?></span>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                    <?php if ($visible_columns['year_level']): ?>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <?php if ($hour->year_level_name): ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                <?php echo esc_html($hour->year_level_name); ?>
                            </span>
                        <?php else: ?>
                            <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                    <?php if ($visible_columns['absence_days']): ?>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo esc_html($hour->absence_days); ?></td>
                    <?php endif; ?>
                    <?php if ($visible_columns['practice_minutes']): ?>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo esc_html($hour->practice_minutes); ?></td>
                    <?php endif; ?>
                    <?php if ($visible_columns['date']): ?>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo Student_Manager_Format_Helper::format_date($hour->date); ?></td>
                    <?php endif; ?>
                    <?php if ($visible_columns['type']): ?>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo $hour->type ? esc_html($hour->type) : '-'; ?></td>
                    <?php endif; ?>
                    <?php if ($visible_columns['note']): ?>
                    <td class="px-6 py-4 text-sm text-gray-900"><?php echo $hour->note ? esc_html($hour->note) : '-'; ?></td>
                    <?php endif; ?>
                    <?php if (Student_Manager_Capabilities::current_user_can_edit_students()): ?>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                        <button type="button" class="edit-hours-btn text-blue-600 hover:text-blue-900" 
                            data-id="<?php echo esc_attr($hour->id); ?>" 
                            data-semester="<?php echo esc_attr($hour->semester); ?>" 
                            data-course="<?php echo esc_attr($hour->course_id); ?>" 
                            data-absence="<?php echo esc_attr($hour->absence_days); ?>" 
                            data-practice="<?php echo esc_attr($hour->practice_minutes); ?>" 
                            data-year-level="<?php echo esc_attr($hour->year_level_id); ?>"
                            data-date="<?php echo esc_attr($hour->date); ?>"
                            data-type="<?php echo esc_attr($hour->type); ?>"
                            data-note="<?php echo esc_attr($hour->note); ?>">
                            <?php _e('Edit', 'student-manager'); ?>
                        </button>
                        <?php if (Student_Manager_Capabilities::current_user_can_delete_students()): ?>
                        <button type="button" class="delete-hours-btn text-red-600 hover:text-red-900" data-id="<?php echo esc_attr($hour->id); ?>">
                            <?php _e('Delete', 'student-manager'); ?>
                        </button>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
