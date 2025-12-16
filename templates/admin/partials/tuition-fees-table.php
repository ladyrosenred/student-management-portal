<?php
// Tuition fees table partial for AJAX refresh with hierarchical display
if (empty($tuition_fees)): ?>
    <p class="text-gray-500"><?php _e('No tuition fees recorded yet.', 'student-manager'); ?></p>
<?php else:
    // Group fees by parent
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
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="description">
                        <?php _e('Description', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="total_amount">
                        <?php _e('Total Amount', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="paid_amount">
                        <?php _e('Paid Amount', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="due_amount">
                        <?php _e('Due Amount', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <th class="sortable px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100" data-column="date">
                        <?php _e('Date', 'student-manager'); ?>
                        <span class="sort-icon ml-1">↕</span>
                    </th>
                    <?php if (Student_Manager_Capabilities::current_user_can_edit_students()): ?>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php _e('Actions', 'student-manager'); ?></th>
                    <?php endif; ?>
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
                    } elseif ($fee->course_display_name) {
                        $description = $fee->course_display_name;
                    } else {
                        $description = __('Tuition Fee', 'student-manager');
                    }
                    
                    $has_children = !empty($fee->children);
                ?>
                <!-- Parent Fee Row -->
                <tr class="<?php echo $has_children ? 'bg-blue-50 font-semibold' : ''; ?>">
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
                        <span class="font-medium"><?php echo esc_html(number_format($fee->total_amount, 0, ',', ' ')); ?> Ft</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <span class="text-green-600 font-medium"><?php echo esc_html(number_format($fee->paid_amount, 0, ',', ' ')); ?> Ft</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <?php if ($fee->due_amount > 0): ?>
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                <?php echo esc_html(number_format($fee->due_amount, 0, ',', ' ')); ?> Ft
                            </span>
                        <?php else: ?>
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                <?php _e('Paid', 'student-manager'); ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo esc_html(mysql2date(get_option('date_format'), $fee->date)); ?></td>
                    <?php if (Student_Manager_Capabilities::current_user_can_edit_students()): ?>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                        <?php if ($fee->due_amount > 0): ?>
                        <button type="button" class="add-payment-btn text-green-600 hover:text-green-900 font-medium" 
                            data-parent-id="<?php echo esc_attr($fee->id); ?>"
                            data-description="<?php echo esc_attr($description); ?>"
                            data-remaining="<?php echo esc_attr($fee->due_amount); ?>"
                            data-course-id="<?php echo esc_attr($fee->course_id); ?>"
                            data-year-level-id="<?php echo esc_attr($fee->year_level_id); ?>"
                            data-seminar-id="<?php echo esc_attr($fee->seminar_id); ?>">
                            <?php _e('+ Add Payment', 'student-manager'); ?>
                        </button>
                        <?php endif; ?>
                        <button type="button" class="edit-tuition-fee-btn text-blue-600 hover:text-blue-900" 
                            data-id="<?php echo esc_attr($fee->id); ?>"
                            data-course-id="<?php echo esc_attr($fee->course_id); ?>"
                            data-year-level-id="<?php echo esc_attr($fee->year_level_id); ?>"
                            data-seminar-id="<?php echo esc_attr($fee->seminar_id); ?>"
                            data-total-amount="<?php echo esc_attr($fee->total_amount); ?>"
                            data-paid-amount="<?php echo esc_attr($fee->paid_amount); ?>"
                            data-date="<?php echo esc_attr($fee->date); ?>"
                            data-note="<?php echo esc_attr($fee->note); ?>">
                            <?php _e('Edit', 'student-manager'); ?>
                        </button>
                        <?php if (Student_Manager_Capabilities::current_user_can_delete_students()): ?>
                        <button type="button" class="delete-tuition-fee-btn text-red-600 hover:text-red-900" data-id="<?php echo esc_attr($fee->id); ?>">
                            <?php _e('Delete', 'student-manager'); ?>
                        </button>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                </tr>
                
                <!-- Child Payments -->
                <?php if ($has_children): 
                    foreach ($fee->children as $child): ?>
                <tr class="bg-gray-50">
                    <td class="px-6 py-4 pl-12 text-sm text-gray-700">
                        <span class="text-gray-500">└─</span> <?php echo esc_html($child->note ?: __('Payment', 'student-manager')); ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">-</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                        <?php echo esc_html(number_format($child->paid_amount, 0, ',', ' ')); ?> Ft
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">-</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700"><?php echo esc_html(mysql2date(get_option('date_format'), $child->date)); ?></td>
                    <?php if (Student_Manager_Capabilities::current_user_can_edit_students()): ?>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                        <?php if (Student_Manager_Capabilities::current_user_can_delete_students()): ?>
                        <button type="button" class="delete-tuition-fee-btn text-red-600 hover:text-red-900" data-id="<?php echo esc_attr($child->id); ?>">
                            <?php _e('Delete', 'student-manager'); ?>
                        </button>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                </tr>
                    <?php endforeach; 
                endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
