<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$oc3ailab_default_chat_bot = $this->view_vars['default_bot'];
$oc3ailab_chat_bot_options = isset($oc3ailab_default_chat_bot->bot_options) && is_array($oc3ailab_default_chat_bot->bot_options) && count($oc3ailab_default_chat_bot->bot_options) > 0 ? $oc3ailab_default_chat_bot->bot_options : [];
$oc3ailab_chatbot_hash = 'generatenew';

$oc3ailab_extra_tabs = apply_filters('oc3ailab_extra_agent_tabs', []);
$oc3ailab_chatkit_tabs = apply_filters('oc3ailab_chatkit_default_tab', []);
//$oc3ailab_miniautomation_tabs = apply_filters('oc3ailab_internal_miniautomation_tab', []);
?>



<div class="oc3ailab_container">
    <div id="oc3ailab_configtabs">


        <ul>
            <?php if(false){ ?>
            <li><a href="#oc3ailab-tabs-1"><?php echo esc_html__('Default', 'oc3-ai-lab') ?></a></li>
            <?php } ?>
            <?php if(count($oc3ailab_chatkit_tabs) > 0 && isset($oc3ailab_chatkit_tabs[0]['title'])){ ?>
                <li><a href="#oc3ailab-tabs-2"><?php echo esc_html($oc3ailab_chatkit_tabs[0]['title']); ?></a></li>
            <?php }else{ ?>
                <li><a href="#oc3ailab-tabs-2"><?php echo esc_html__('ChatKit', 'oc3-ai-lab') ?></a></li>
            <?php } ?>  
            <?php foreach ( $oc3ailab_extra_tabs as $oc3ailab_tab ) : ?>
                <li><a href="#<?php echo esc_attr($oc3ailab_tab['id']); ?>"><?php echo esc_html($oc3ailab_tab['title']); ?></a></li>
            <?php endforeach; ?>

        </ul>
        <?php
        //include OC3AILAB_PATH . '/views/backend/agent/agent_general.php';
        if(count($oc3ailab_chatkit_tabs) > 0  && isset($oc3ailab_chatkit_tabs[0]['id']) && isset($oc3ailab_chatkit_tabs[0]['callback'])){
            ?>
        <div id="<?php echo esc_attr($oc3ailab_chatkit_tabs[0]['id']); ?>" class="oc3ailab_tab_panel">
        <?php
        if (is_callable($oc3ailab_chatkit_tabs[0]['callback'])) {
            call_user_func($oc3ailab_chatkit_tabs[0]['callback']);
        }
        ?>
    </div>
        
        <?php
        }else{
            include OC3AILAB_PATH . '/views/backend/agent/agent_chatkit.php';
        }
        ?>
        <?php foreach ( $oc3ailab_extra_tabs as $oc3ailab_tab ) : ?>
    <div id="<?php echo esc_attr($oc3ailab_tab['id']); ?>" class="oc3ailab_tab_panel">
        <?php
        if (is_callable($oc3ailab_tab['callback'])) {
            call_user_func($oc3ailab_tab['callback']);
        }else{
            include_once $oc3ailab_tab['callback'];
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
    let oc3ailab_default_agent_options = <?php echo wp_json_encode($oc3ailab_chat_bot_options,JSON_HEX_TAG); ?>;
    let oc3ailab_copy_clipboard_sucess = '<?php echo esc_html__('Shortcode successfully copied','oc3-ai-lab'); ?>';
    let oc3ailab_copy_clipboard_fail = '<?php echo esc_html__('Can not copy shortcode','oc3-ai-lab'); ?>';
    jQuery(function () {
        jQuery("#oc3ailab_configtabs").tabs({activate: function (event, ui) {

            }});
    });
    
    
    jQuery(document).ready(function () {

    });





</script>
