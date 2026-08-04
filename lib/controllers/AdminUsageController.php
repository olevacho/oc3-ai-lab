<?php

if (!defined('ABSPATH'))
    exit;




if (!class_exists('OC3AiLab_AdminUsageController')) {

    class OC3AiLab_AdminUsageController extends OC3AiLab_BaseController {

        private $page_slug = 'oc3ailab-usage';

        private const CORE_PARENTS = [
            'index.php', 'upload.php', 'edit.php', 'link-manager.php', 'edit-comments.php',
            'themes.php', 'plugins.php', 'users.php', 'tools.php', 'options-general.php', 'profile.php'
        ];

        /**
         * Build a correct admin URL for a submenu, regardless of parent (core vs custom).
         * Always ensures ?page=<slug> is present. Optionally append $args (paged, per_page, filters).
         */
        private function pageUrl(string $slug, array $args = []): string {
            // Preferred: WordPress builds the right URL for this page slug
            $url = menu_page_url($slug, false);
            if (empty($url)) {
                // Fallback: route via parent if it's a core file, else use admin.php
                $parent = defined('OC3AiLab_AdminController::ADMIN_MENU') ? OC3AiLab_AdminController::ADMIN_MENU : '';
                $file = (is_string($parent) && in_array($parent, self::CORE_PARENTS, true)) ? $parent : 'admin.php';
                $url = add_query_arg('page', $slug, admin_url($file));
            }
            return !empty($args) ? add_query_arg($args, $url) : $url;
        }

        public function __construct() {
            
        }

        public function registerAdminMenu() {
            
        }

        function showMainView() {
            $this->showUsageLog();
        }

        public function showUsageLog() {
            if (!OC3AiLab_Utils::checkEditInstructionAccess()) {
                return;
            }

            // Persist "items per page" (top form)
            if (isset($_POST['oc3ailab_items_per_page'])) {
                check_admin_referer('oc3ailab_usage_per_page');
                $per = isset($_POST['per_page']) ? (int) $_POST['per_page'] : 20;
                $per = min(max($per, 5), 200);
                update_user_meta(get_current_user_id(), 'oc3ailab_usage_per_page', $per);

                $slug = isset($_GET['page']) ? sanitize_key($_GET['page']) : $this->page_slug;
                $redirect = $this->pageUrl($slug, ['per_page' => $per, 'paged' => 1]);
                wp_safe_redirect($redirect);
                exit;
            }

            // Read paging + per_page + optional search (GET)
            $per_page = $this->get_per_page_pref(20);
            $current_page = isset($_GET['paged']) ? max(1, (int) $_GET['paged']) : 1;
            $search = isset($_GET['s']) ? wp_unslash((string) $_GET['s']) : '';

            // Model call
            if (!class_exists('OC3AiLab_UsageModel')) {
                require_once OC3AILAB_PATH . '/lib/models/UsageModel.php';
            }
            $model = new OC3AiLab_UsageModel();
            $result = $model->searchUsageRecords($search, $current_page, $per_page);

            $rows = $result['rows'];
            $total_items = (int) $result['total_items'];
            $total_pages = max(1, (int) ceil($total_items / $per_page));

            // Build pagination URLs (keep page + per_page + search)
            $slug = isset($_GET['page']) ? sanitize_key($_GET['page']) : $this->page_slug;

            $base_args = ['per_page' => $per_page];
            if ($search !== '') {
                $base_args['s'] = $search;
            }

            $base_url = $this->pageUrl($slug, $base_args);
            $base_url = remove_query_arg(['paged'], $base_url);

            $first_url = add_query_arg(['paged' => 1], $base_url);
            $prev_url = add_query_arg(['paged' => max(1, $current_page - 1)], $base_url);
            $next_url = add_query_arg(['paged' => min($total_pages, $current_page + 1)], $base_url);
            $last_url = add_query_arg(['paged' => $total_pages], $base_url);
            $jump_url = $base_url;

            // Pass to the view
            $this->load_view('backend/usage/usage', [
                'rows' => $rows,
                'per_page' => $per_page,
                'current_page' => $current_page,
                'total_pages' => $total_pages,
                'first_url' => $first_url,
                'prev_url' => $prev_url,
                'next_url' => $next_url,
                'last_url' => $last_url,
                'jump_url' => $jump_url,
                'page_slug' => $slug,
                'search' => $search, // optional
                'total_items' => $total_items,
            ]);
            $this->render();
        }

        private function get_per_page_pref($default = 20) {
            // 1) explicit GET override
            if (isset($_GET['per_page'])) {
                $val = (int) $_GET['per_page'];
            } else {
                // 2) user preference
                $saved = (int) get_user_meta(get_current_user_id(), 'oc3ailab_usage_per_page', true);
                $val = $saved > 0 ? $saved : (int) $default;
            }
            return min(max($val, 5), 200);
        }
    }

}
