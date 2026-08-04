<?php

if (!defined('ABSPATH')) exit;


$has_access = Oc3ailab_AgentUtils::check_tasks_access();
if(!$has_access){
    echo esc_html__('Access denied', 'oc3-ai-lab');
    exit;
}
if (!class_exists('Oc3ailab_ModalTaskEditor')) {
    include_once OC3AILAB_PATH.'/lib/agents/core/ModalTaskEditor.php';
}

global $wpdb;
$oc3ailab_core_agents = Oc3ailab_AgentSubsystem::$core_agents;

if(current_user_can('manage_options')){
    $current_user_id = -1;
}else{
    $current_user_id = get_current_user_id();
}
$search = '';
$options  = [];
$per_page = 20;
$page = 1;

if(!isset($oc3ailab_agents)){
    $oc3ailab_agents = Oc3ailab_TaskAgent::get_all_agents();
}

$fetched_tasks = Oc3ailab_ProviderRegistry::fetch_tasks($current_user_id, $per_page, $page, $search, $options  );
$total = $fetched_tasks['total'];
$tasks = $fetched_tasks['tasks'];


if(array_key_exists('raw_tasks', $fetched_tasks)){
    $raw_tasks = $fetched_tasks['raw_tasks'];
}else{
    $raw_tasks = [];
}

$total_pages = ceil($total / $per_page);

$progress_values = Oc3ailab_AgentUtils::get_statuses();

$selected_agent = '';
$selected_progress_status = '';
$selected_inqueue = '';
if(is_array($options) && array_key_exists('filters', $options) && is_array($options['filters'])){
    
    if(array_key_exists('agent', $options['filters']) && strlen($options['filters']['agent']) > 0){
        $selected_agent = sanitize_text_field($options['filters']['agent']);
    }


    if( array_key_exists('progress', $options['filters']) && strlen($options['filters']['progress']) > 0){
        $selected_progress_status = sanitize_text_field($options['filters']['progress']);
    }

    if( array_key_exists('in_queue', $options['filters']) && strlen($options['filters']['in_queue']) > 0){
        $selected_inqueue = sanitize_text_field($options['filters']['in_queue']);
    }
}
?>







                
<div class="oc3ailab-controls mb-3">

    <!-- search -->
    <div class="input-group mb-2" id="oc3ailab-search-wrapper">
        <div class="input-group-append">
            
        </div>
    </div>

    <!-- filters (adapt the option arrays to  data source) -->
    <div class="form-row" id="oc3ailab-filters">

        <div class="col-sm-6 col-md-3 mb-2">

        </div>

        

        <div class="col-sm-6 col-md-3 mb-2">

        </div>

        <div class="col-sm-6 col-md-3 mb-2">

        </div>
        <div class="col-sm-6 col-md-3 mb-2">

        </div>

    </div><!-- /filters -->
</div><!-- /controls -->

<?php

echo '<div class="s2aiag_info"><h5>' .
     esc_html__( 'Total:', 'oc3-ai-lab' ) . ' ' . (int)$total . ' ' .
     esc_html__( 'tasks', 'oc3-ai-lab' ) .
     '</h5></div>';
if (!$tasks) {
    echo '<p>No tasks found.</p>';
    return;
}

echo '<table class="table table-striped widefat fixed">';
echo '<thead><tr>';

echo '<th>' . esc_html__( 'ID', 'oc3-ai-lab' ) . '</th>';
echo '<th>' . esc_html__( 'Post', 'oc3-ai-lab' ) . '</th>';
echo '<th>' . esc_html__( 'Agent', 'oc3-ai-lab' ) . '</th>';
echo '<th>' . esc_html__( 'Next Step', 'oc3-ai-lab' ) . '</th>';
echo '<th>' . esc_html__( 'Status', 'oc3-ai-lab' ) . '</th>';
echo '<th>' . esc_html__( 'Progress', 'oc3-ai-lab' ) . '</th>';
echo '<th>' . esc_html__( 'In Queue', 'oc3-ai-lab' ) . '</th>';
echo '<th>' . esc_html__( 'User', 'oc3-ai-lab' ) . '</th>';
echo '<th>' . esc_html__( 'Updated', 'oc3-ai-lab' ) . '</th>';

echo '<th>' . esc_html__( 'Actions', 'oc3-ai-lab' ) . '</th>';

echo '</tr></thead><tbody>';


foreach ($tasks as $task) {
    $step_plan = json_decode($task->step_plan, true);
    $step_label = is_array($step_plan) && isset($step_plan[$task->step_index])
        ? $step_plan[$task->step_index]
        : '—';


    $class = '';
    if (isset($_GET['highlight_id']) && $_GET['highlight_id'] == $task->id) {
        $class = 'oc3ailab-new-task';
    }
    $class = '';
if ( isset( $_GET['highlight_id'] ) && (int) $_GET['highlight_id'] === (int) $task->id ) {
    $class = 'oc3ailab-new-task';
}

echo '<tr id="task-row-' . esc_attr( $task->id ) . '" class="' . esc_attr( $class ) . '" data-task-id="' . esc_attr( $task->id ) . '">';

    echo '<td>' . (int) $task->id . '</td>';
    echo '<td>';
	if ( ! empty( $task->post_id ) ) {
	    echo '<a href="' . esc_url( get_edit_post_link( (int) $task->post_id ) ) . '" target="_blank" rel="noopener noreferrer">#' . (int) $task->post_id . '</a>';
	} else {
	    echo esc_html( '—' );
	}
	echo '</td>';



    echo '<td><code>';
	echo esc_html( $task->agent_label );
	?>
	<br>
	<button
	    class="btn btn-success btn-sm oc3ailab-show-form-btn"
	    data-task-id="<?php echo esc_attr( $task->id ); ?>"
	    data-nonce="<?php echo esc_attr( wp_create_nonce( 'oc3ailab_show_details_nonce_' . (int) $task->id ) ); ?>"
	    data-toggle="tooltip"
	    data-slug="<?php echo esc_attr( $task->agent_class ); ?>"
	    title="<?php echo esc_attr__( 'Edit Details', 'oc3-ai-lab' ); ?>"
	>
	    <span class="dashicons dashicons-edit"></span>
	</button>
	<?php
	echo '</code></td>';

    echo '<td>' . esc_html($step_label) . '</td>';
    echo '<td><strong>' . esc_html($task->status) . '</strong></td>';
    echo '<td>' . esc_html($task->progress) . '</td>';
    echo '<td>' .
        ( (int) $task->in_queue
            ? '<span class="badge badge-success">' . esc_html__( 'Yes', 'oc3-ai-lab' ) . '</span>'
            : '<span class="badge badge-secondary">' . esc_html__( 'No', 'oc3-ai-lab' ) . '</span>'
        ) .
    '</td>';

    $id_user = (int)$task->id_user;
    $user = get_user_by( 'id', $id_user );
    if(is_object($user) && isset($user->ID) && $user->ID == $id_user){
        echo '<td>' . esc_html($user->user_login) . '</td>';
    }else{
        echo '<td>' . esc_html__('N/A', 'oc3-ai-lab') . '</td>';
    }
    echo '<td>' . esc_html($task->updated_at) . '</td>';
    if($task->accepted_agreement == 1 ||array_key_exists($task->agent_class,$oc3ailab_core_agents) ){
            echo '<td>
            ';
            if ($task->status !== 'queued'){
                echo '<button class="btn btn-sm btn-outline-secondary oc3ailab-requeue-task" data-task-id="'.esc_attr($task->id).'"
                     data-toggle="tooltip" title="Restart Task"> <span class="dashicons dashicons-backup"></span>
                        </button>';
            }

            $toggle_class = $task->in_queue ? 'btn-warning' : 'btn-success';
            $toggle_label = $task->in_queue ? 'Remove from Cron and make Manual' : 'Add to Cron';
            $toggle_icon  = $task->in_queue ? 'dashicons-no-alt' : 'dashicons-clock';

            echo '<button class="btn btn-sm ' . esc_attr($toggle_class) . ' oc3ailab-toggle-inqueue" 
                    data-task-id="' . esc_attr($task->id) . '" 
                    data-in-queue="' . esc_attr($task->in_queue) . '" 
                    data-toggle="tooltip" title="' . esc_attr($toggle_label) . '">
                    <span class="dashicons ' . esc_attr($toggle_icon) . '"></span>
                 </button>';


            if ((int)$task->in_queue === 0) {
                echo '<button class="btn btn-sm btn-info oc3ailab-run-task" 
                        data-task-id="' . esc_attr($task->id) . '" 
                        data-nonce="' . esc_attr(wp_create_nonce('oc3ailab_run_task_now')) . '"
                        data-toggle="tooltip" title="Run Task Manually"> <span class="dashicons dashicons-controls-play"></span>
                      </button>';
            }
 ?>
<?php if (in_array($task->status, ['completed', 'failed'])): ?>
  <button class="btn btn-info btn-sm oc3ailab-show-result-btn"
          data-task-id="<?php echo  esc_attr($task->id); ?>"
          data-nonce="<?php echo esc_attr( wp_create_nonce( 'oc3ailab_show_result_nonce_' . (int) $task->id ) ); ?>"
     data-toggle="tooltip" title="Show Result"> <span class="dashicons dashicons-visibility"></span>
  </button>
<?php endif; ?>
<?php   
       echo '</td>';     
            
            }else{
        echo '<td>';
        $agent = Oc3ailab_AgentUtils::get_agent_by_class($task->agent_class);
        if(is_object($agent) && isset($agent->id) && $agent->id > 0){
        
        echo sprintf(
                    '<a href="%s">%s</a>',
                    esc_url( admin_url( 'index.php?page=oc3ailab_tos&id=' . (int) $agent->id ) ),
                    esc_html__( 'This agent requires you to review and agree to its Terms of Service before using it.', 'oc3-ai-lab' )
                );
        }else{
            echo '';
        }
        echo '</td>';
    }

?>

<?php
    

    echo '</tr>';
}

echo '</tbody></table>';

?>

<div class="d-flex justify-content-between align-items-center mt-3">



   

</div>

<style>
    
    tr.oc3ailab-new-task {
        background-color: #d1f7d6 !important;
        transition: background-color 0.6s ease-in-out;
    }

    .seo-result-modal-content pre {
        font-size: 0.9em;
        line-height: 1.4;
    }

</style>    
