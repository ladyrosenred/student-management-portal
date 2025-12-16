<?php
// Exams table partial for AJAX refresh
if (empty($exams)): ?>
    <p class="text-gray-500"><?php _e('No exams recorded yet.', 'student-manager'); ?></p>
<?php else: ?>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="date">
                        <?php _e('Date', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="course">
                        <?php _e('Course', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="type">
                        <?php _e('Exam Type', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="score">
                        <?php _e('Score', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="percentage">
                        <?php _e('Percentage', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="status">
                        <?php _e('Status', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <?php if (Student_Manager_Capabilities::current_user_can_edit_students()): ?>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Actions', 'student-manager'); ?></th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($exams as $exam): ?>
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo esc_html(mysql2date(get_option('date_format'), $exam->date)); ?></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <?php if (!empty($exam->course_name)): ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">
                                <?php echo esc_html($exam->course_name . ' (' . $exam->course_code . ')'); ?>
                            </span>
                        <?php else: ?>
                            <span class="text-gray-400">
                                <?php _e('No Course', 'student-manager'); ?>
                                <?php if ($exam->course_id): ?>
                                    (ID: <?php echo esc_html($exam->course_id); ?>)
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <?php if ($exam->exam_type): ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                <?php echo esc_html($exam->exam_type); ?>
                            </span>
                        <?php else: ?>
                            <span class="text-gray-400"><?php _e('No Type', 'student-manager'); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo esc_html($exam->score ?: '-'); ?></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo esc_html(round($exam->percentage)); ?>%</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <?php
                        $status_class = '';
                        switch ($exam->result) {
                            case 'pass':
                                $status_class = 'bg-green-100 text-green-800';
                                $status_text = __('Pass', 'student-manager');
                                break;
                            case 'fail':
                                $status_class = 'bg-red-100 text-red-800';
                                $status_text = __('Fail', 'student-manager');
                                break;
                            default:
                                $status_class = 'bg-gray-100 text-gray-800';
                                $status_text = $exam->result ? esc_html(ucfirst($exam->result)) : '-';
                        }
                        ?>
                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full <?php echo $status_class; ?>">
                            <?php echo $status_text; ?>
                        </span>
                    </td>
                    <?php if (Student_Manager_Capabilities::current_user_can_edit_students()): ?>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                        <button type="button" class="edit-exam-btn text-blue-600 hover:text-blue-900" data-id="<?php echo esc_attr($exam->id); ?>" data-course-id="<?php echo esc_attr($exam->course_id); ?>" data-exam-type="<?php echo esc_attr($exam->exam_type); ?>" data-percentage="<?php echo esc_attr($exam->percentage); ?>" data-date="<?php echo esc_attr($exam->date); ?>" data-result="<?php echo esc_attr($exam->result); ?>" data-score="<?php echo esc_attr($exam->score); ?>" data-certificate="<?php echo esc_attr($exam->certificate); ?>">
                            <?php _e('Edit', 'student-manager'); ?>
                        </button>
                        <?php if (Student_Manager_Capabilities::current_user_can_delete_students()): ?>
                        <button type="button" class="delete-exam-btn text-red-600 hover:text-red-900" data-id="<?php echo esc_attr($exam->id); ?>">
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
