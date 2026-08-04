<?php
if (!defined('ABSPATH'))
    exit;

require_once OC3AILAB_PATH . '/lib/agents/core/TaskAgent.php';

if (!defined('OC3AILAB_AUTOLOADER_REGISTERED')) {
    define('OC3AILAB_AUTOLOADER_REGISTERED', true);

    spl_autoload_register(function ($class) {
        if (strpos($class, 'Oc3ailab_') !== 0) {
            return;
        }

        $path = __DIR__ . '/agents/' . str_replace('_', '/', $class) . '.php';
        if (file_exists($path)) {
            require_once $path;
        }
    });
}

class Oc3ailab_AgentSubsystem {

    /** @var array<class-string, string> */
    public static $registered_agents = [];

    /** @var array<class-string, string> */
    public static $core_agents = [];

    /** @var array<string, class-string> */
    public static $registered_agent_slugs = [];

    /** @var array<string, string> */
    public static $registered_tools = [];

    /** @var array<string, string> cached merged list */
    public static $glob_all_agents = [];

    /** @var string Absolute path to the host plugin main file */
    private $host_file;

    /** @var string Base URL for assets */
    private $base_url;

    /** @var string Base dir for includes/files */
    private $base_dir;

    /** @var bool */
    private $booted = false;

    public function __construct(string $host_plugin_file) {
        $this->host_file = $host_plugin_file;
        $this->base_url = OC3AILAB_URL;
        $this->base_dir = OC3AILAB_PATH;
        // Load the runner explicitly when needed
        require_once OC3AILAB_PATH . '/lib/agents/core/AgentDebugLog.php';
        require_once OC3AILAB_PATH . '/lib/agents/core/Utils.php';
        require_once OC3AILAB_PATH . '/lib/agents/core/TaskAgentRunner.php';
        require_once OC3AILAB_PATH . '/lib/agents/core/ToolRunner.php';
        require_once OC3AILAB_PATH . '/lib/agents/core/ToolRegistry.php';
        require_once OC3AILAB_PATH . '/lib/agents/core/ToolSelector.php';
        require_once OC3AILAB_PATH . '/lib/agents/core/ProviderRegistry.php';
        

        self::register_agent('Oc3ailab_SeoComparePostUrlAgent', OC3AILAB_PATH . '/lib/agents/addons/seo-compare-post-url-agent/SeoComparePostUrlAgent.php');
        self::register_core('Oc3ailab_SeoComparePostUrlAgent', OC3AILAB_PATH . '/lib/agents/addons/seo-compare-post-url-agent/SeoComparePostUrlAgent.php');
        self::register_agent('Oc3ailab_SeoReadabilityRewriteAgent', OC3AILAB_PATH . '/lib/agents/addons/seo-readability-rewrite-agent/SeoReadabilityRewriteAgent.php');
        self::register_core('Oc3ailab_SeoReadabilityRewriteAgent', OC3AILAB_PATH . '/lib/agents/addons/seo-readability-rewrite-agent/SeoReadabilityRewriteAgent.php');
        self::register_agent('Oc3ailab_SeoCompareUrlsAgent', OC3AILAB_PATH . '/lib/agents/addons/seo-compare-urls-agent/SeoCompareUrlsAgent.php');
        self::register_core('Oc3ailab_SeoCompareUrlsAgent', OC3AILAB_PATH . '/lib/agents/addons/seo-compare-urls-agent/SeoCompareUrlsAgent.php');

        Oc3ailab_TaskAgent::register_hooks();
        require_once OC3AILAB_PATH . '/lib/agents/tools/tools-loader.php';
    }

    /**
     * Call once from the host plugin.
     */
    public function init(): void {
        // Core hooks
        add_action('init', [$this, 'on_init']);
        add_action('admin_init', [$this, 'on_admin_init']);

        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);

        // AJAX examples (keep adding the ones  old bootstrap used)
        add_action('wp_ajax_oc3ailab_reload_task_table', [$this, 'ajax_reload_task_table']);
        add_action('wp_ajax_oc3ailab_get_agent_form', [$this, 'ajax_get_agent_form']);
        add_action('wp_ajax_oc3ailab_store_general_tab', [$this, 'ajax_store_general_tab']);
        add_action('wp_ajax_oc3ailab_agent_reset', [$this, 'ajax_agent_reset_tasks']);

        
        // Cron
        add_action('wp_ajax_oc3ailab_update_cron_debug_settings', [$this, 'ajax_update_cron_debug_settings']);

        add_filter('cron_schedules', [$this, 'custom_cron_intervals']);
        add_action('oc3ailab_cron_run_batch', [$this, 'run_next_batch_cron']);

        // ensure schedule matches option
        $this->ensure_cron_scheduled();

        add_filter('oc3ailab_extra_agent_tabs', [$this, 'tasksTab'], 10, 1);
    }

    public function tasksTab($tabs) {
        if(OC3AiLab_Utils::is_pro()){
            return $tabs;
        }
        $oc3ailab_agent_args = [];
        $tabs[] = [
            'id' => 'oc3ailab-miniautomation',
            'title' => __('WP automation', 'oc3-ai-lab'),
            'callback' => OC3AILAB_PATH . "/lib/agents/views/backend/agent_internal_miniautomation.php",
            'oc3ailab_agent_args' => $oc3ailab_agent_args
        ];
        return $tabs;
    }

    /* -------------------------------------------------------------------------
     * Public API (what host plugin or other modules can call)
     * ---------------------------------------------------------------------- */

    public static function register_agent(string $class, string $file_path): void {

        if (!file_exists($file_path)) {
            return;
        }
        include_once $file_path;
        
          if(!class_exists($class)){
          return;
          }

          if(!method_exists($class, 'get_agent_slug')){
          return;
          }

          self::$registered_agents[$class] = $file_path;
          $slug = $class::get_agent_slug();

          if (is_string($slug) && strlen($slug) > 0) {
          self::$registered_agent_slugs[$slug] = $class;
          }
         
    }

    public static function register_core(string $class, string $file_path): void {

        if (!file_exists($file_path)) {
            return;
        }
        include_once $file_path;

        if (!class_exists($class)) {
            return;
        }

        self::$core_agents[$class] = $file_path;
    }

    public static function register_tool(string $slug, string $file_path): void {
        self::$registered_tools[$slug] = $file_path;
    }

    public function boot_registered_agents(): void {
        if ($this->booted)
            return;
        $this->booted = true;
        $rag = self::$registered_agents;
        foreach ($rag as $class => $file_path) {
            
              if (!class_exists($class) && file_exists($file_path)) {
              require_once $file_path;
              }

              //  existing agents used static register_hooks(). Keep that.
              if (class_exists($class) && method_exists($class, 'register_hooks')) {
              call_user_func([$class, 'register_hooks']);
              }
            
            
        }
    }

    /* -------------------------------------------------------------------------
     * Hook callbacks (converted from old global functions)
     * ---------------------------------------------------------------------- */

    public function on_init(): void {
        $this->boot_registered_agents();
        //$this->schedule_cron();
    }

    public function on_admin_init(): void {
        
    }

    public function enqueue_admin_assets($hook): void {

        // Only on  queue page:
        if (!isset($_GET['page']) || strpos((string) $_GET['page'], 'oc3ailab_agent') !== 0) {
            return;
        }

        wp_enqueue_style(
                'oc3-ai-lab-bootstrap-css',
                $this->base_url . '/lib/agents/assets/css/bootstrap.min.css',
                [],
                '1.7.8'
        );

        wp_enqueue_script(
                'oc3-ai-lab-bootstrap-js',
                $this->base_url . '/lib/agents/assets/js/bootstrap.bundle.min.js',
                ['jquery'],
                '1.7.8',
                true
        );

        wp_enqueue_style(
                'oc3ailab-common-css',
                $this->base_url . '/lib/agents/assets/css/oc3ailab-common.css',
                array(),
                '1.8.8'
                
        );
    }

    public function enqueue_frontend_assets(): void {
        
    }

    public static function output_modals_and_js(): void {
        // This is  old oc3ailab_output_modals_and_js() but as a method.

        $agents = Oc3ailab_TaskAgent::get_all_agents();
        $manifest = [];

        foreach ($agents as $slug => $file_path) {
            if (!class_exists($slug) && file_exists($file_path)) {
                require_once $file_path;
            }
            $manifest[$slug] = method_exists($slug, 'get_display_name') ? call_user_func([$slug, 'get_display_name']) : $slug;
        }
        ?>
        <button id="oc3-ai-labAddTaskBtn" class="button button-primary">
        <?php esc_html_e('Add new task', 'oc3-ai-lab'); ?>
        </button>

        <div class="modal fade" id="oc3-ai-labAgentListModal" tabindex="-1" role="dialog"
             aria-labelledby="oc3-ai-labAgentListLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="oc3-ai-labAgentListLabel">
            <?php esc_html_e('Choose agent type', 'oc3-ai-lab'); ?>
                        </h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <ul id="oc3-ai-labAgentList" class="list-group"></ul>
                    </div>
                </div>
            </div>
        </div>

        <script>
            window.OC3AILAB_AgentManifest = <?php echo wp_json_encode($manifest); ?>;
        </script>
        <?php
    }

    /* -------------------------------------------------------------------------
     * Cron
     * ---------------------------------------------------------------------- */

    public function schedule_cron(): void {//?????
        if (!wp_next_scheduled('oc3ailab_cron_run_batch')) {
            wp_schedule_event(time() + 60, 'every_minute', 'oc3ailab_cron_run_batch');
        }
    }

    public function clear_cron(): void {//?????
        $ts = wp_next_scheduled('oc3ailab_cron_run_batch');
        if ($ts) {
            wp_unschedule_event($ts, 'oc3ailab_cron_run_batch');
        }
    }

    public function custom_cron_intervals($schedules): array {

        $sec = $this->get_cron_interval_seconds();
        $key = $this->get_cron_schedule_name();

        if (!isset($schedules[$key])) {

            $schedules[$key] = [
                'interval' => $sec,
                'display' => sprintf(
                        /* translators: %d: interval in seconds */
                        __('OC3AILAB: Every %d seconds', 'oc3-ai-lab'),
                        $sec
                ),
            ];
        }


        return $schedules;
    }

    public function run_next_batch_cron(): void {
        
         if (!get_option('oc3ailab_agent_cron_enabled', 1)) {
            // optional debug heartbeat
            if (class_exists('Oc3ailab_AgentDebugLog')) {
                Oc3ailab_AgentDebugLog::cron(
                    'cron_skipped_disabled',
                    0,
                    ['reason' => 'agent cron disabled by option'],
                    '',
                    'cron_skipped'
                );
            }
            return;
        }

        $run_id = wp_generate_uuid4();

        Oc3ailab_AgentDebugLog::cron('cron_start', 0, [
            'hook' => 'oc3ailab_cron_run_batch',
            'limit' => 5,
            'timestamp' => current_time('mysql'),
        ], $run_id, 'cron_start');

        Oc3ailab_TaskAgentRunner::run_next_batch(5, $run_id);

        Oc3ailab_AgentDebugLog::cron('cron_end', 0, [
            'hook' => 'oc3ailab_cron_run_batch',
            'timestamp' => current_time('mysql'),
        ], $run_id, 'cron_end');
    }


   

   public function ajax_reload_task_table(): void {
    // check_ajax_referer(...) etc.

        if (!is_admin()) {
            echo esc_html__('Access denied', 'oc3-ai-lab');
            wp_die();
        }

        $default_path = OC3AILAB_PATH . '/lib/agents/views/backend/task-table.php';

        // Allow Pro to replace the template file path.
        $template_path = apply_filters('oc3ailab_task_table_template_path', $default_path);

        // Safety: only include existing readable file
        if (!is_string($template_path) || $template_path === '' || !is_readable($template_path)) {
            $template_path = $default_path;
        }

        require_once $template_path;

        wp_die();
    }


    public function ajax_get_agent_form(): void {

        check_ajax_referer('oc3ailab_get_form', '_nonce');

        $slug = sanitize_text_field($_POST['_slug'] ?? '');
        if (!$slug || !class_exists($slug)) {
            wp_send_json_error(['msg' => 'Invalid agent.']);
        }
        $agent = (object) Oc3ailab_AgentUtils::get_agent_by_class($slug);

        $is_global = array_key_exists($slug, self::$core_agents);

        if (!$is_global && (!isset($agent->tosagreed) || $agent->tosagreed != 1)) {
            if (!isset($agent->tosagreed) || !isset($agent->base_dir) || !isset($agent->manifest_json)) {
                wp_send_json_error(['msg' => 'Agent is absent in registry. Try re install it. If reinstallation does not fix issue then contact  Agent\'s vendor.']);
            }
            if (!class_exists('Oc3ailab_JsonValidatorService')) {
                require_once __DIR__ . '/classes/class-oc3ailab-json-validator-service.php';
            }

            $validator = new Oc3ailab_JsonValidatorService();
            $data = $validator->parse_raw_json_string($agent->manifest_json);
            if (is_wp_error($data)) {
                wp_send_json_error(['msg' => 'Can not parse Agent\'s manifest. Try re install it. If reinstallation does not fix issue then contact  Agent\'s vendor.']);
            }
            $schema = Oc3ailab_Utils::get_manifest_schema();
            $valid = $validator->validate_against_schema($data, $schema, '$');
            if (is_wp_error($valid)) {
                wp_send_json_error(['msg' => 'Can not validate Agent\'s manifest. Try re install it. If reinstallation does not fix issue then contact  Agent\'s vendor.']);
            }

            global $wpdb;
            $tasks_table = $wpdb->prefix . 'oc3ailab_tasks';
            //$now = current_time('mysql');
            $wpdb->query(
                    $wpdb->prepare(
                            "UPDATE {$tasks_table} SET accepted_agreement=0, updated_at = updated_at WHERE agent_class=%s",
                            [$agent->agent_class]
                    )
            );
            //Disable agent and  ALL tasks
            $is_front = Oc3ailab_AgentUtils::is_ajax_from_frontend();
            if ($is_front) {
                wp_send_json_success([
                    'html' => sprintf(
                            '%s',
                            esc_html__('This agent requires admin to review and agree to its Terms of Service before using it.', 'oc3-ai-lab')
                    ),
                    'displayName' => method_exists($slug, 'get_display_name') ? call_user_func([$slug, 'get_display_name']) : $slug,
                    'agent_class' => $slug,
                ]);
            } else {
                wp_send_json_success([
                    'html' => sprintf(
                            '<a href="%s">%s</a>',
                            esc_url(admin_url('index.php?page=oc3ailab_tos&id=' . (int) $agent->id)),
                            esc_html__('This agent requires you to review and agree to its Terms of Service before using it.', 'oc3-ai-lab')
                    ),
                    'displayName' => method_exists($slug, 'get_display_name') ? call_user_func([$slug, 'get_display_name']) : $slug,
                    'agent_class' => $slug,
                ]);
            }
        }
        
        
        // Start output buffering – capture whatever the agent echoes
        ob_start();
        call_user_func([$slug, 'render_admin_form'], 'admin', $slug);
        $form_html = ob_get_clean();

        wp_send_json_success([
            'html' => $form_html,
            'displayName' => method_exists($slug, 'get_display_name') ? call_user_func([$slug, 'get_display_name']) : $slug,
            'agent_class' => $slug
        ]);
    }

    public function ajax_store_general_tab(): void {
        wp_send_json_success(['ok' => true]);
    }
    
    private function get_cron_interval_seconds(): int {
        $allowed = [30, 60, 120, 300, 600, 900, 1800, 3600];
        $sec = (int) get_option('oc3ailab_agent_cron_interval', 60);

        if (!in_array($sec, $allowed, true)) {
            $sec = 60;
        }
        return $sec;
    }


    private function get_cron_schedule_name(): string {
        return 'oc3ailab_every_' . $this->get_cron_interval_seconds() . '_seconds';
    }

    private function ensure_cron_scheduled(): void {

        $hook = 'oc3ailab_cron_run_batch';
        $wanted_schedule = $this->get_cron_schedule_name();

        $next = wp_next_scheduled($hook);
        $current_schedule = wp_get_schedule($hook); // false if none

        // If not scheduled -> schedule
        if (!$next) {
            wp_schedule_event(time() + 30, $wanted_schedule, $hook);
            return;
        }

        // If schedule exists but interval changed -> reschedule
        if ($current_schedule !== $wanted_schedule) {
            wp_clear_scheduled_hook($hook);
            wp_schedule_event(time() + 30, $wanted_schedule, $hook);
        }
    }

    public function ajax_update_cron_debug_settings(): void {

    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Forbidden'], 403);
    }

    check_ajax_referer('oc3ailab_cron_debug_settings', 'nonce');

    $debug_enabled = isset($_POST['debug_enabled']) ? (int) $_POST['debug_enabled'] : null;
    $interval      = isset($_POST['interval']) ? (int) $_POST['interval'] : null;

    // Save debug flag if provided
    if ($debug_enabled !== null) {
        update_option('oc3ailab_agent_cron_debug', $debug_enabled ? 0 : 0);
    }

    // Save interval if provided
    if ($interval !== null) {
        $allowed = [30, 60, 120, 300, 600, 900, 1800, 3600];
        if (!in_array($interval, $allowed, true)) {
            wp_send_json_error(['message' => 'Invalid interval'], 400);
        }
        update_option('oc3ailab_agent_cron_interval', $interval);
    }
    
    $cron_enabled  = isset($_POST['cron_enabled']) ? (int) $_POST['cron_enabled'] : null;

    if ($cron_enabled !== null) {
        update_option('oc3ailab_agent_cron_enabled', $cron_enabled ? 1 : 0);
    }


    // Apply immediately (reschedule hook to new interval)
    $this->ensure_cron_scheduled();

    wp_send_json_success([
        'cron_enabled'  => (int) get_option('oc3ailab_agent_cron_enabled', 1),
        'debug_enabled' => (int) get_option('oc3ailab_agent_cron_debug', 0),
        'interval'      => (int) get_option('oc3ailab_agent_cron_interval', 60),
    ]);
}

    


/**
 * AJAX: Reset tasks table and related debug logs, then seed defaults.
 */
public function ajax_agent_reset_tasks(): void {

    // Security: nonce
    $nonce_action = Oc3ailab_AgentUtils::$nonce_action_admin;

    if (
        ! isset($_POST['nonce']) ||
        ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), $nonce_action)
    ) {
        wp_send_json_error(
            array('error' => esc_html__('Security check failed.', 'oc3-ai-lab')),
            403
        );
    }

    // Capability check (admin-only destructive action)
    if (! current_user_can('manage_options')) {
        wp_send_json_error(
            array('error' => esc_html__('Access denied.', 'oc3-ai-lab')),
            403
        );
    }

    try {
        // Call the reset method you implemented earlier
        $result = Oc3ailab_AgentUtils::reset_tasks_table_and_seed();

        wp_send_json_success(
            array(
                'message'        => esc_html__('Tasks have been reset successfully.', 'oc3-ai-lab'),
                'deleted_tasks'  => (int) ($result['deleted_tasks'] ?? 0),
                'deleted_debug'  => (int) ($result['deleted_debug'] ?? 0),
                'inserted_tasks' => (int) ($result['inserted'] ?? 0),
            )
        );
    } catch (Throwable $e) {
        wp_send_json_error(
            array(
                'error' => esc_html__('Reset failed:', 'oc3-ai-lab') . ' ' . $e->getMessage(),
            ),
            500
        );
    }

    wp_die();
}


    
}

//require_once __DIR__ . '/agents/AgentSubsystem.php';

add_action('plugins_loaded', function () {
    $agents = new Oc3ailab_AgentSubsystem(__FILE__);
    $agents->init();


    //  keep a reference somewhere if other parts need it
    // $GLOBALS['oc3ailab_agents'] = $agents;
});

