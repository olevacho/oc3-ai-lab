<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$default_chat_bot = $this->view_vars['default_bot'];
$chat_bot_options = isset($default_chat_bot->bot_options) && is_array($default_chat_bot->bot_options) && count($default_chat_bot->bot_options) > 0 ? $default_chat_bot->bot_options : [];
$chatbot_hash = 'generatenew';

$extra_tabs = apply_filters('oc3ailab_extra_chatbot_tabs', []);
/*
 * [
    'id' => 'oc3ailab-tabs-plugin-a',
    'title' => __('Plugin A Tab', 'your-textdomain'),
    'callback' => function () {
        echo '<div class="oc3ailab_tab_panel">This is Plugin A tab content.</div>';
    }
]

 */
?>



<div class="oc3ailab_container">
    <div id="oc3ailab_configtabs">


        <ul>
            <?php  
            if(false){
            ?>
            <li><a href="#oc3ailab-tabs-1"><?php echo esc_html__('Default', 'oc3-ai-lab') ?></a></li>
            <li><a href="#oc3ailab-tabs-2"><?php echo esc_html__('Styles', 'oc3-ai-lab') ?></a></li>
            <?php  
            }
            ?>
            <li><a href="#oc3ailab-tabs-3"><?php echo esc_html__('Chatbots', 'oc3-ai-lab') ?></a></li>
            <li><a href="#oc3ailab-tabs-6"><?php echo esc_html__('Logs', 'oc3-ai-lab') ?></a></li>
            <li><a href="#oc3ailab-tabs-7"><?php echo esc_html__('Support', 'oc3-ai-lab') ?></a></li>
            <?php foreach ( $extra_tabs as $tab ) : ?>
                <li><a href="#<?php echo esc_attr($tab['id']); ?>"><?php echo esc_html($tab['title']); ?></a></li>
            <?php endforeach; ?>

        </ul>
        <?php
        //include OC3AILAB_PATH . '/views/backend/chatbot/chatbot_general.php';
        //include OC3AILAB_PATH . '/views/backend/chatbot/chatbot_styles.php';
        include OC3AILAB_PATH . '/views/backend/chatbot/chatbot_chatbots.php';

        include OC3AILAB_PATH . '/views/backend/chatbot/chatbot_log.php';
        include OC3AILAB_PATH . '/views/backend/chatbot/chatbot_support.php';
        ?>
        <?php foreach ( $extra_tabs as $tab ) : ?>
    <div id="<?php echo esc_attr($tab['id']); ?>" class="oc3ailab_tab_panel">
        <?php
        if (is_callable($tab['callback'])) {
            call_user_func($tab['callback']);
        }
        ?>
    </div>
<?php endforeach; ?>

        <div class="oc3ailab_bloader" style="display: none;">
            <div style="padding: 1em 1.4em;"></div>


        </div>

    </div>
</div>



<script>
    const oc3alaajaxAction = '<?php echo esc_url(admin_url('admin-ajax.php')); ?>';
    let oc3al_utils = null;
    let oc3al_gpt_confnonce = "<?php echo esc_html(wp_create_nonce('oc3al_gpt_confnonce')); ?>";
    let oc3ailab_instruction_table_height = 0;
    let oc3ailab_default_chatbot_options = <?php echo wp_json_encode($chat_bot_options,JSON_HEX_TAG); ?>;
    let oc3ailab_copy_clipboard_sucess = '<?php echo esc_html__('Shortcode successfully copied','oc3-ai-lab'); ?>';
    let oc3ailab_copy_clipboard_fail = '<?php echo esc_html__('Can not copy shortcode','oc3-ai-lab'); ?>';
    jQuery(function () {
        jQuery("#oc3ailab_configtabs").tabs({activate: function (event, ui) {
                let oc3ailab_active_tab = jQuery("#oc3ailab_configtabs .oc3ailab_tab_panel:visible").attr("id");
                if (oc3ailab_active_tab === 'oc3ailab-tabs-3') {
                    oc3ailab_instruction_table_height = oc3ailabSetTableContainerHeight();
                    let  tbl_div = document.querySelector('#oc3ailab_container');
                    if (tbl_div) {
                        tbl_div.style.height = oc3ailab_instruction_table_height + 'px';
                    }


                }
            }});
    });
    
    
    jQuery(document).ready(function () {

        oc3al_utils = new Oc3ailabUtils();
    });





</script>
