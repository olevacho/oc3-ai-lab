<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$extra_tabs = apply_filters('oc3ailab_extra_config_tabs', []);
/*
 * [
    'id' => 'oc3ailab-tabs-plugin-a',
    'title' => __('Plugin A Tab', 'oc3-ai-lab'),
    'callback' => function () {
        echo '<div class="oc3ailab_tab_panel">This is Plugin A tab content.</div>';
    }
]

 */

?>



<div class="oc3ailab_container">
    <div id="oc3ailab_configtabs">


        <ul>
            <li><a href="#oc3ailab-tabs-1"><?php echo esc_html__('General', 'oc3-ai-lab') ?></a></li>
            <li><a href="#oc3ailab-tabs-2"><?php echo esc_html__('Models OpenAI', 'oc3-ai-lab') ?></a></li>
            <li><a href="#oc3ailab-tabs-4"><?php echo esc_html__('xAI/Grok', 'oc3-ai-lab') ?></a></li>
            <?php 
            
            foreach ( $extra_tabs as $tab ) : 

                ?>
                <li><a href="#<?php echo esc_attr($tab['id']); ?>"><?php echo esc_html($tab['title']); ?></a></li>
            <?php endforeach; 
            
            ?>
        </ul>
        <?php
        include OC3AILAB_PATH . '/views/backend/config_gpt_general.php';
        include OC3AILAB_PATH . '/views/backend/config_gpt_models.php';
        include OC3AILAB_PATH . '/views/backend/config_xai.php';
        ?>
        <?php foreach ( $extra_tabs as $tab ) : ?>
    <div id="<?php echo esc_attr($tab['id']); ?>" class="oc3ailab_tab_panel">
        <?php
        if (is_callable($tab['callback'])) {
            call_user_func($tab['callback']);
    }else{
        include_once $tab['callback'];
    }
        ?>
    </div>
<?php endforeach; ?>
        <div class="oc3ailab_bloader">
            <div style="padding: 1em 1.4em;"></div>


        </div>

    </div>
</div>



<script>
    const oc3alaajaxAction = '<?php echo esc_url(admin_url('admin-ajax.php')); ?>';

    let oc3al_gpt_confnonce = "<?php echo esc_html(wp_create_nonce('oc3al_gpt_confnonce')); ?>";
    let oc3ailab_instruction_table_height = 0;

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
        let oc3ailab_instruction = document.querySelector("#oc3ailab_instruction");
        oc3ailab_instruction.addEventListener("paste", (event) => {
            //event.preventDefault();
            let paste = (event.clipboardData || window.clipboardData).getData("text");
            let len = event.target.value.length;
            if (len > 0 || paste.length > 0) {
                document.querySelector('#oc3ailab_submit_edit_instruction').disabled = false;//oc3ailab_submit_edit_instruction
            } else {
                document.querySelector('#oc3ailab_submit_edit_instruction').disabled = true;
            }
        });


    });





</script>