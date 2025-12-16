<?php
// Seminars table partial for AJAX refresh
if (empty($seminars)): ?>
    <p class="text-gray-500"><?php _e('No seminars recorded yet.', 'student-manager'); ?></p>
<?php else: ?>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="date">
                        <?php _e('Start Date', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="end_date">
                        <?php _e('End Date', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="name">
                        <?php _e('Seminar Name', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        <?php _e('Year Level', 'student-manager'); ?>
                    </th>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="hours">
                        <?php _e('Hours', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="certificate">
                        <?php _e('Certificate', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="participated">
                        <?php _e('Participated', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="note">
                        <?php _e('Note', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <?php if (Student_Manager_Capabilities::current_user_can_edit_students()): ?>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Actions', 'student-manager'); ?></th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($seminars as $seminar): ?>
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo esc_html(mysql2date(get_option('date_format'), $seminar->date)); ?></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <?php 
                        if (!empty($seminar->end_date) && $seminar->end_date !== $seminar->date) {
                            echo esc_html(mysql2date(get_option('date_format'), $seminar->end_date));
                        } else {
                            echo '<span class="text-gray-400">-</span>';
                        }
                        ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo esc_html($seminar->seminar_name); ?></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <?php if ($seminar->year_level_name): ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                <?php echo esc_html($seminar->year_level_name); ?>
                            </span>
                        <?php else: ?>
                            <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo esc_html($seminar->hours); ?></td>
                    <td class="px-6 py-4 text-sm text-gray-900"><?php echo esc_html($seminar->certificate ?: '-'); ?></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <?php if ($seminar->participated): ?>
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                <?php _e('Yes', 'student-manager'); ?>
                            </span>
                        <?php else: ?>
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                <?php _e('No', 'student-manager'); ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-900"><?php echo esc_html($seminar->note ?: '-'); ?></td>
                    <?php if (Student_Manager_Capabilities::current_user_can_edit_students()): ?>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                        <button type="button" class="edit-seminar-btn text-blue-600 hover:text-blue-900" data-id="<?php echo esc_attr($seminar->id); ?>" data-date="<?php echo esc_attr($seminar->date); ?>" data-end-date="<?php echo esc_attr($seminar->end_date); ?>" data-name="<?php echo esc_attr($seminar->seminar_name); ?>" data-hours="<?php echo esc_attr($seminar->hours); ?>" data-certificate="<?php echo esc_attr($seminar->certificate); ?>" data-participated="<?php echo esc_attr($seminar->participated); ?>" data-note="<?php echo esc_attr($seminar->note); ?>" data-year-level="<?php echo esc_attr($seminar->year_level_id); ?>">
                            <?php _e('Edit', 'student-manager'); ?>
                        </button>
                        <?php if (Student_Manager_Capabilities::current_user_can_delete_students()): ?>
                        <button type="button" class="delete-seminar-btn text-red-600 hover:text-red-900" data-id="<?php echo esc_attr($seminar->id); ?>">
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
