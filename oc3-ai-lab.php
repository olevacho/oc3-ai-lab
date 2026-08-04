<?php
/*
  Plugin Name: OC3 AI Lab
  Plugin URI:
  Description: AI power for Wordpress. You can edit, generate texts, write programming codes using GPT. Plugin allows to create a database of instructions, which you can easily refer back to whenever needed. 
  Author: Oleg C.
  Author URI: https://github.com/olevacho
  Text Domain: oc3-ai-lab
  Domain Path: /lang
  Version: 1.0.2
  License:  GPL-2.0+
  License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
  This program is free software; you can redistribute it and/or modify
  it under the terms of the GNU General Public License as published by
  the Free Software Foundation; either version 2 of the License, or
  (at your option) any later version.

  This program is distributed in the hope that it will be useful,
  but WITHOUT ANY WARRANTY; without even the implied warranty of
  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
  GNU General Public License for more details.

  You should have received a copy of the GNU General Public License
  along with this program; if not, write to the Free Software
  Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA  02110-1301  USA
 */
if ( ! defined( 'ABSPATH' ) ) exit;
if (version_compare('5.3', phpversion(), '>')) {
    /* translators: placeholder mean current version of PHP */
    die(sprintf(esc_html__('We are sorry, but you need to have at least PHP 5.3 to run this plugin (currently installed version: %s) - please upgrade or contact your system administrator.','oc3-ai-lab'), esc_html(phpversion())));
}

//Define constants

define('OC3AILAB_PREFIX', 'OC3AILAB_');
define('OC3AILAB_PREFIX_LOW', 'oc3ailab_');
define('OC3AILAB_PREFIX_SHORT', 'oc3al_');
define('OC3AILAB_CLASS_PREFIX', 'OC3AiLab_');
define('OC3AILAB_PATH', WP_PLUGIN_DIR . '/' . basename(dirname(__FILE__)));
define('OC3AILAB_URL', plugins_url('', __FILE__));
define('OC3AILAB_PLUGIN_FILE', __FILE__);
define('OC3AILAB_TEXT_DOMAIN', 'oc3-ai-lab');
define( 'OC3AILAB_CHATGPT_BOT_PREFIX', 'oc3ailab_chatbot_' );
define( 'OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX', 'oc3ailab_chatbot_opt_' );
define('OC3AILAB_VERSION', '1.0.2');
//Init the plugin
require_once OC3AILAB_PATH . '/lib/helpers/Utils.php';
require_once OC3AILAB_PATH . '/lib/OC3AiLab.php';
require_once OC3AILAB_PATH . '/lib/helpers/AccessRegistry.php';
require_once OC3AILAB_PATH . '/lib/controllers/BaseController.php';
require_once OC3AILAB_PATH . '/lib/controllers/AdminController.php';
require_once OC3AILAB_PATH . '/lib/dispatchers/FrontendDispatcher.php';
require_once OC3AILAB_PATH . '/lib/agents/AgentSubsystem.php';

register_activation_hook(__FILE__, array('OC3AiLab', 'install'));
register_deactivation_hook(__FILE__, array('OC3AiLab', 'deactivate'));
register_uninstall_hook(__FILE__, array('OC3AiLab', 'uninstall'));

add_action( 'plugins_loaded', 'oc3ailab_free_after_plugins_loaded', 20 );

function oc3ailab_free_after_plugins_loaded() {
    // At this point  free plugin is fully loaded & all plugins are registered.
    $context = [
        'free_version' => OC3AILAB_VERSION,
    ];

    do_action( 'oc3ailab_assistant_loaded', $context );
}


new OC3AiLab();
