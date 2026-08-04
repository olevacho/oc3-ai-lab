<?php
if ( ! defined( 'ABSPATH' ) ) exit;


?>
<div id="oc3ailab-tabs-3" class="oc3ailab_tab_panel" data-oc3ailab="3">
    <div class="inside">
        <div class="oc3ailab_config_items_wrapper">
            <?php

     
 $has_access = Oc3ailab_AgentUtils::check_tasks_access();
if (!$has_access) {
    wp_die('Access denied');
}
            

if (!class_exists('Oc3ailab_ModalTaskEditor')) {
    include_once OC3AILAB_PATH.'/lib/agents/core/ModalTaskEditor.php';
}

echo '<div class="wrap">';
echo '<h1 class="mb-4">AI Agent Task Queue</h1>';
?>

<?php
$oc3ailab_agents = Oc3ailab_TaskAgent::get_all_agents(); //

$oc3ailab_manifest = [];
    foreach ($oc3ailab_agents as $slug => $file_path) {
        if (!class_exists($slug) && file_exists($file_path)) {
            require_once $file_path;
        }
        $oc3ailab_manifest[$slug] = method_exists($slug, 'get_display_name')
            ? call_user_func([$slug, 'get_display_name'])
            : $slug;
    }

    ?>
<?php
$cron_enabled  = (int) get_option('oc3ailab_agent_cron_enabled', 1);
$debug_enabled = (int) get_option('oc3ailab_agent_cron_debug', 0);
$interval      = (int) get_option('oc3ailab_agent_cron_interval', 60);
$allowed       = [30, 60, 120, 300, 600, 900, 1800, 3600];
?>
<div class="oc3ailab-page-container">
  <div class="row oc3ailab-top-row">
    <div class="col-lg-4 mb-3 d-flex">
        <div class="oc3ailab-cron-card card shadow-sm flex-fill">
  <div class="card-body py-3">
<?php
$agent_enabled = (int) get_option('oc3ailab_agent_cron_enabled', 1);
$cron_disabled = (defined('DISABLE_WP_CRON') && DISABLE_WP_CRON);
$next_run = wp_next_scheduled('oc3ailab_cron_run_batch');

?>

<?php if ($cron_disabled || !$next_run): ?>
  <div class="alert alert-warning mb-3">
    <strong><?php echo esc_html__('Heads up:', 'oc3-ai-lab'); ?></strong>
    <?php echo esc_html__('Agent cron is enabled, but WP-Cron may not be running.', 'oc3-ai-lab'); ?>
    <div class="small text-muted mt-1">
      <?php if ($cron_disabled): ?>
        <?php echo esc_html__('DISABLE_WP_CRON is enabled in wp-config.php.', 'oc3-ai-lab'); ?>
      <?php endif; ?>
      <?php if (!$next_run): ?>
        <?php echo esc_html__('No next scheduled run was found.', 'oc3-ai-lab'); ?>
      <?php else: ?>
        <?php echo esc_html__('Next scheduled run:', 'oc3-ai-lab'); ?>
        <code><?php echo esc_html(date_i18n('Y-m-d H:i:s', $next_run)); ?></code>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

    <div class="d-flex flex-wrap align-items-start justify-content-between">

      <div class="mr-4 mb-3 mb-md-0">
        <!-- Agent cron enabled -->
        <div class="custom-control custom-switch oc3ailab-switch">
          <input
            type="checkbox"
            class="custom-control-input"
            id="oc3ailab_agent_cron_enabled"
            <?php checked($cron_enabled, 1); ?>
          >
          <label class="custom-control-label" for="oc3ailab_agent_cron_enabled">
            <strong><?php echo esc_html__('Enable agent cron processing', 'oc3-ai-lab'); ?></strong>
          </label>
        </div>
        <div class="oc3ailab-help text-muted small mt-1">
          <?php echo esc_html__('When disabled, tasks stay queued but WP-Cron continues running.', 'oc3-ai-lab'); ?>
        </div>

        <hr class="my-3">
        <?php if(false){ ?>
        <!-- Debug logging -->
        <div class="custom-control custom-switch oc3ailab-switch">
          <input
            type="checkbox"
            class="custom-control-input"
            id="oc3ailab_cron_debug_enabled"
            <?php checked($debug_enabled, 1); ?>
          >
          <label class="custom-control-label" for="oc3ailab_cron_debug_enabled">
            <strong><?php echo esc_html__('Enable WP-Cron debug logging', 'oc3-ai-lab'); ?></strong>
          </label>
        </div>
        <?php } ?>
        <div class="oc3ailab-help text-muted small mt-1">
          
        </div>
      </div>

      <div class="d-flex flex-column">
        <div class="d-flex align-items-center flex-wrap">
          <label for="oc3ailab_cron_debug_interval" class="mb-0 mr-2 text-muted small">
            <?php echo esc_html__('Agent batch interval (minimum)', 'oc3-ai-lab'); ?>
          </label>

          <select id="oc3ailab_cron_debug_interval" class="custom-select custom-select-sm oc3ailab-interval">
            <?php foreach ($allowed as $sec): ?>
              <option value="<?php echo esc_attr($sec); ?>" <?php selected($interval, $sec); ?>>
                <?php echo esc_html($sec . ' ' . __('seconds', 'oc3-ai-lab')); ?>
              </option>
            <?php endforeach; ?>
          </select>

          <span id="oc3ailab-cron-debug-status" class="oc3ailab-status is-hidden ml-3 small"></span>
        </div>

        <small class="text-muted mt-2">
          <?php echo esc_html__('WP-Cron is traffic-driven; short intervals are best-effort unless server cron triggers wp-cron.php.', 'oc3-ai-lab'); ?>
        </small>
      </div>

    </div>

    <input type="hidden" id="oc3ailab_cron_debug_nonce" value="<?php echo esc_attr(wp_create_nonce('oc3ailab_cron_debug_settings')); ?>">
  </div>
</div>
    </div>

    <div class="col-lg-4 mb-3 d-flex">
       <div class="card shadow-sm oc3ailab-actions-card flex-fill">
      <div class="card-body d-flex flex-column justify-content-between">
        <div>
          <strong class="mb-2"><?php echo esc_html__('Actions', 'oc3-ai-lab'); ?></strong>
          <div class="d-flex align-items-center justify-content-between">
<?php Oc3ailab_ModalTaskEditor::paste_html($oc3ailab_manifest); ?>
</div>
          
        </div>
        <div class="d-flex align-items-center justify-content-between">
             <p class="text-muted small mb-3">
            <?php echo esc_html__('Free version is fully functional but you can not add many similar tasks. One agent only for one task.', 'oc3-ai-lab'); ?>
          </p> 
        </div>    
          <hr class="my-3">
        <div  class="d-flex align-items-center justify-content-between">
          <button
            type="button"
            id="oc3ailab_reset_tasks_btn"
            data-nonce="<?php echo esc_attr( wp_create_nonce( Oc3ailab_AgentUtils::$nonce_action_admin ) ); ?>"
            class="btn btn-danger btn-sm"
          >
            <?php echo esc_html__('Reset Tasks', 'oc3-ai-lab'); ?>
          </button>

          <span id="oc3ailab-reset-status" class="oc3ailab-status is-hidden small"></span>
        </div>
        <div class="d-flex align-items-center justify-content-between">
             <p class="text-muted small mb-3">
            <?php echo esc_html__('Reset stuck tasks (e.g. running too long) back to queued or clear queue flags.', 'oc3-ai-lab'); ?>
          </p> 
        </div>  
      </div>
    </div>
    </div>
      
<div class="col-lg-4 mb-3 d-flex">
  <div class="card shadow-sm oc3ailab-actions-card is-info-highlight flex-fill">
    <div class="card-body d-flex flex-column justify-content-between">

      <div>
        <strong class="mb-2 d-block">
          <?php echo esc_html__('Info', 'oc3-ai-lab'); ?>
        </strong>

        <p class="text-muted small mb-3">
          <strong><?php echo esc_html__('Need something more custom?', 'oc3-ai-lab'); ?></strong><br>
          <?php echo esc_html__(
            'If you have an idea for a custom AI agent or need tailored functionality, you can reach out to us here:',
            'oc3-ai-lab'
          ); ?>
          <br>
          <a href="<?php echo esc_url('#'); ?>" target="_blank" rel="noopener noreferrer">
            <?php echo esc_html__('Contact us', 'oc3-ai-lab'); ?>
          </a>
        </p>
        <br>
        <p class="text-muted small mb-3">
          <a href="<?php echo esc_url('#'); ?>" target="_blank" rel="noopener noreferrer">
            <?php echo esc_html__('Also read documentation on how automation works', 'oc3-ai-lab'); ?>
          </a>
        </p>
      </div>

      <hr class="my-3">

      <span id="oc3ailab-reset-status" class="oc3ailab-status is-hidden small"></span>

    </div>
  </div>
</div>

      
  </div>
</div>
<div id="oc3ailab-task-status-msg" style="min-height:80px;"></div>
<div id="oc3ailab-task-loader"  class="oc3ailab-task-loader" style="display:none;">
    <div class="spinner-border text-primary" role="status">
        <span class="sr-only">Loading...</span>
    </div> Loading...
</div>
<?php
echo '<div id="oc3ailab-task-table">';
//  Display current tasks
////<<<CARDS>>> !!!!!!!!!!!!!!!
require_once OC3AILAB_PATH . "/lib/agents/views/backend/task-table.php";

echo '</div>';



Oc3ailab_ModalTaskEditor::paste_js();
Oc3ailab_ModalTaskEditor::paste_css();
    

           
            
            
            
            
            
            
            
            
            
            
            
            
            
            
            
            
            
            
            
            
            
            
            
            
            
            
 echo '</div>';           
            

            ?>

        </div>

    </div>
</div>

<script>
    let oc3ailab_message_config_general_error = '<?php esc_html_e('There were errors during store configuration.', 'oc3-ai-lab'); ?>';
    let oc3ailab_message_config_general_succes1 = '<?php esc_html_e('Configuration stored successfully.', 'oc3-ai-lab'); ?>';

</script>
<?php


?>
