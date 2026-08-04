<?php
if ( ! defined( 'ABSPATH' ) ) exit;
?>



<div class="oc3ailab_container">
    <div id="oc3ailab_configtabs">


        <ul>
            <li><a href="#oc3ailab-tabs-1"><?php echo esc_html__('General', 'oc3-ai-lab') ?></a></li>
            <li><a href="#oc3ailab-tabs-2"><?php echo esc_html__('Pinecone', 'oc3-ai-lab') ?></a></li>
            
        </ul>
        <?php
        include OC3AILAB_PATH . '/views/backend/rag/rag_general.php';
        include OC3AILAB_PATH . '/views/backend/rag/rag_pinecone.php';

        ?>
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
                
            }});
    });
    
    
    jQuery(document).ready(function () {



    });





</script>