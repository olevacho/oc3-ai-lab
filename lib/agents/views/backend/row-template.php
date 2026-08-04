<?php
defined('ABSPATH') || exit;
$step_plan = json_decode((string) ($task->step_plan ?? ''), true);
$step_label = (is_array($step_plan) && isset($step_plan[(int) $task->step_index]))
    ? (string) $step_plan[(int) $task->step_index]
    : '—';

$class = '';
if (isset($_GET['highlight_id']) && (string) $_GET['highlight_id'] === (string) $task->id) {
    $class = 'oc3ailab-new-task';
}

$post_id = (int) ($task->post_id ?? 0);
$post_edit_link = $post_id ? get_edit_post_link($post_id) : '';
?>

<tr id="task-row-<?php echo esc_attr($task->id); ?>"
    class="<?php echo esc_attr($class); ?>"
    data-task-id="<?php echo esc_attr($task->id); ?>">

    <td><?php echo (int) $task->id; ?></td>

    <td>
        <?php if ($post_id && $post_edit_link): ?>
            <a href="<?php echo esc_url($post_edit_link); ?>" target="_blank">#<?php echo (int) $post_id; ?></a>
        <?php else: ?>
            —
        <?php endif; ?>
    </td>

    <td>
        <code>
            <?php echo esc_html((string) ($task->agent_label ?? '')); ?>
            <br />
            <button class="btn btn-success btn-sm oc3ailab-show-form-btn"
                    data-task-id="<?php echo esc_attr($task->id); ?>"
                    data-nonce="<?php echo esc_attr(wp_create_nonce('oc3ailab_show_details_nonce_' . (int) $task->id)); ?>"
                    data-toggle="tooltip"
                    data-slug="<?php echo esc_attr((string) ($task->agent_class ?? '')); ?>"
                    title="<?php echo esc_attr__('Edit Details', 'oc3-ai-lab'); ?>">
                <span class="dashicons dashicons-edit"></span>
            </button>
        </code>
    </td>

    <td><?php echo esc_html($step_label); ?></td>
    <td><strong><?php echo esc_html((string) ($task->status ?? '')); ?></strong></td>
    <td><?php echo esc_html((string) ($task->progress ?? '')); ?></td>

    <td>
        <?php if (!empty($task->in_queue)): ?>
            <span class="badge badge-success"><?php echo esc_html__('Yes', 'oc3-ai-lab'); ?></span>
        <?php else: ?>
            <span class="badge badge-secondary"><?php echo esc_html__('No', 'oc3-ai-lab'); ?></span>
        <?php endif; ?>
    </td>

    <td>
        <?php
        $id_user = (int) ($task->id_user ?? 0);
        $user = $id_user ? get_user_by('id', $id_user) : null;
        if (is_object($user) && isset($user->ID) && (int) $user->ID === $id_user) {
            echo esc_html($user->user_login);
        } else {
            echo esc_html__('N/A', 'oc3-ai-lab');
        }
        ?>
    </td>

    <td><?php echo esc_html((string) ($task->updated_at ?? '')); ?></td>

    <td>
        <?php 

        $extra_html = apply_filters( 'oc3ailab_task_extra_button_html', '', (int) $task->id );

        echo wp_kses(
            $extra_html,
            [
                'button' => [
                    'class'       => true,
                    'data-task-id'=> true,
                    'data-toggle' => true,
                    'title'       => true,
                    'type'        => true,
                ],
                'span' => [
                    'class' => true,
                ],
            ]
        );

        
        if ((string) $task->status !== 'queued'): ?>
            <button class="btn btn-sm btn-outline-secondary oc3ailab-requeue-task"
                    data-task-id="<?php echo esc_attr($task->id); ?>"
                    data-toggle="tooltip"
                    title="<?php echo esc_attr__('Restart Task', 'oc3-ai-lab'); ?>">
                <span class="dashicons dashicons-backup"></span>
            </button>
        <?php endif; ?>

        <?php
        $toggle_class = !empty($task->in_queue) ? 'btn-warning' : 'btn-success';
        $toggle_label = !empty($task->in_queue) ? __('Remove from Cron', 'oc3-ai-lab') : __('Add to Cron', 'oc3-ai-lab');
        $toggle_icon  = !empty($task->in_queue) ? 'dashicons-no-alt' : 'dashicons-clock';
        ?>
        <button class="btn btn-sm <?php echo esc_attr($toggle_class); ?> oc3ailab-toggle-inqueue"
                data-task-id="<?php echo esc_attr($task->id); ?>"
                data-in-queue="<?php echo esc_attr((string) ($task->in_queue ?? 0)); ?>"
                data-toggle="tooltip"
                title="<?php echo esc_attr($toggle_label); ?>">
            <span class="dashicons <?php echo esc_attr($toggle_icon); ?>"></span>
        </button>

        <?php if ((int) $task->in_queue === 0): ?>
            <button class="btn btn-sm btn-info oc3ailab-run-task"
                    data-task-id="<?php echo esc_attr($task->id); ?>"
                    data-nonce="<?php echo esc_attr(wp_create_nonce('oc3ailab_run_task_now')); ?>"
                    data-toggle="tooltip"
                    title="<?php echo esc_attr__('Run Task', 'oc3-ai-lab'); ?>">
                <span class="dashicons dashicons-controls-play"></span>
            </button>
        <?php endif; ?>

        <?php if (in_array((string) $task->status, ['completed', 'failed'], true)): ?>
            <button class="btn btn-info btn-sm oc3ailab-show-result-btn"
                    data-task-id="<?php echo esc_attr($task->id); ?>"
                    data-nonce="<?php echo esc_attr(wp_create_nonce('oc3ailab_show_result_nonce_' . (int) $task->id)); ?>"
                    data-toggle="tooltip"
                    title="<?php echo esc_attr__('Show Result', 'oc3-ai-lab'); ?>">
                <span class="dashicons dashicons-visibility"></span>
            </button>
        <?php endif; ?>
    </td>
</tr>
