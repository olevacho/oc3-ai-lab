<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$wp_nonce = wp_create_nonce(OC3AILAB_PREFIX_SHORT.'imggen_nonce');
$menu_page = OC3AILAB_PREFIX_LOW . 'settings';
$p_types = get_post_types();
$stored_selected_p_types = get_option(OC3AILAB_PREFIX_LOW . 'selected_types');
$oc3ailab_image_save_media_text = get_option(OC3AILAB_PREFIX_LOW.'img_save_text',esc_html__('Save to Media','oc3-ai-lab'));
if(is_string($stored_selected_p_types)){
	$stored_selected_p_types_arr = unserialize($stored_selected_p_types);
	if(is_array($stored_selected_p_types_arr)){
		$selected_p_types = array_map('wp_kses', $stored_selected_p_types_arr, []);
	}
	else{
		$selected_p_types = [];
	}
}else{
	$selected_p_types = [];
}
if ($stored_selected_p_types == FALSE) {
    $selected_p_types = ['post', 'page'];
}





$models = [];
?>
<div id="oc3ailab-tabs-1" class="oc3ailab_tab_panel" data-oc3ailab="1">
    <div class="inside">
        <div class="oc3ailab_config_items_wrapper">
            <form action="" method="post" id="oc3ailab_img_gen_form">    
                <input type="hidden" name="<?php echo esc_html(OC3AILAB_PREFIX_SHORT); ?>imggen_nonce" value="<?php echo esc_html($wp_nonce); ?>"/>
                <input type="hidden" name="action" value="oc3ailab_image_generate"/>

                <div class="oc3ailab_data_column_container">
                    <div class="oc3ailab_data_column oc3ailab_left_column">
                        <div class="oc3ailab_block ">
                            <div style="position:relative;">
                                <div class="oc3ailab_block_header">
                                    <h3><?php esc_html_e('Image Generation', 'oc3-ai-lab'); ?></h3>
                                </div>

                                <div class="oc3ailab_block_content" >
                                    <?php
                                    $prompt_examples = OC3AiLab_ImageUtils::getPromptExamples();
                                    $r_prompt = esc_html($prompt_examples[array_rand($prompt_examples)]);
                                    
                                    ?>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <label for="oc3ailab_open_ai_gpt_key" class="oc3ailab_lbl"><?php esc_html_e('Prompt', 'oc3-ai-lab'); ?>:</label>
                                            <textarea id="oc3ailab_text_c" name="oc3ailab_text_c" rows="3" style="width: 100%;"><?php echo esc_textarea($r_prompt); ?></textarea>
                                        </div>

                                    </div>
                                </div>
                                <div class="oc3ailab_block_content" >
                                    <div  class="oc3ailab_row_content oc3ailab_pr oc3ailab_mt10">
                                        <div  style="position:relative;">
                                            <label for="oc3ailab_open_ai_gpt_key" class="oc3ailab_lbl"><?php esc_html_e('The number of images that are being generated', 'oc3-ai-lab'); ?>:</label>
                                            
                                            <select id="<?php echo esc_html(OC3AILAB_PREFIX_LOW); ?>images_count" name="<?php echo esc_html(OC3AILAB_PREFIX_LOW); ?>images_count">
                                            <?php
                                            $oc3ailab_images_count = get_option(OC3AILAB_PREFIX_LOW . 'image_generator_cnt', '1');
                                            $oc3ailab_images_variations = OC3AiLab_ImageUtils::getImageCountVars();
                                            
                                            foreach($oc3ailab_images_variations as $oc3ailab_images_variation){
                                                if($oc3ailab_images_variation == $oc3ailab_images_count){
                                                    $sel_opt = 'selected';
                                                }else{
                                                    $sel_opt = '';
                                                }
                                                ?>
                                                <option value="<?php echo esc_html($oc3ailab_images_variation); ?>" <?php echo esc_html($sel_opt);  ?>> <?php echo esc_html($oc3ailab_images_variation); ?> </option>
                                                <?php
                                            }
                                            ?>
                                            </select>

                                        </div>

                                    </div>
                        </div>
                <div class="oc3ailab_block_content">

                    <div class="oc3ailab_row_content oc3ailab_pr">

                        <div class="oc3ailab_bloader oc3ailab_gbutton_container">
                            <div style="padding: 1em 1.4em;">
                                <input type="submit" value="<?php echo esc_html__('Surprise Me', 'oc3-ai-lab') ?>" name="oc3ailab_surpriseme" id="oc3ailab_surpriseme" class="button button-primary button-large" onclick="oc3ailabGetRandPrompt(event);" >
                                <input type="submit" value="<?php echo esc_html__('Generate', 'oc3-ai-lab') ?>" name="oc3ailab_submit" id="oc3ailab_submit" class="button button-primary button-large"  >
                                <div class="oc3ailab-custom-loader  oc3ailab-img-loader"></div>
                            </div>

                            <div class="oc3ailab-custom-loader oc3ailab-general-loader" style="display: none;"></div>
                        </div>
                    </div>
                </div>
                                
                <div class="image-generated">
                            <div class="image-generate-loading" id="image-generate-loading"><div class="lds-dual-ring"></div></div>
                            <div class="image-grid oc3ailab-mb-5" id="image-grid">
                            </div>
                            <div style="<?php echo is_user_logged_in()? '' : 'display:none'?>">
                            <br><br>
                            <div id="oc3ailab_message" class="oc3ailab_message" style="text-align: center;margin-top: 10px;"></div>
                            <div class="oc3ailab-convert-progress oc3ailab-convert-bar" id="oc3ailab-convert-bar" style="display:none;">
                                <span></span>
                                <small>0%</small>
                            </div>
                            <div class="oc3ailab_bloader">
                            <button type="button" id="image-generator-save" class="button button-primary oc3ailab-button image-generator-save" style="width: 100%;display: none"><?php echo esc_html($oc3ailab_image_save_media_text)?></button>
                            <div class="oc3ailab-custom-loader  oc3ailab-img-loader2"></div>
                            </div>
                            </div>
                </div>                

                           


                            </div>
                        </div>    
                    </div>
                    <div class="oc3ailab_data_column oc3ailab_right_column ">
                        <div class="oc3ailab_block ">
                            <div style="position:relative;">
                                 <?php
                                    include OC3AILAB_PATH . '/views/backend/image/settings.php';
                                    ?>
                            </div>
                        </div> 
                    </div>

                </div>

            </form>
        </div>

    </div>
</div>

<script>
    let oc3ailabImageNonce = '<?php echo esc_html(wp_create_nonce( 'oc3ailab-imagelog' ))?>';
    let oc3ailabImageSaveNonce = '<?php echo esc_html(wp_create_nonce('oc3ailab-ajax-nonce'))?>';
    let oc3ailabSelectAllText = '<?php echo esc_html('Select All')?>';
    
    let oc3ailab_message_config_general_error = '<?php esc_html_e('There were errors during store configuration.', 'oc3-ai-lab'); ?>';
    let oc3ailab_message_config_general_succes1 = '<?php esc_html_e('Configuration stored successfully.', 'oc3-ai-lab'); ?>';
    
    jQuery(document).ready(function () {
        
        
            
    }
    
    );
    
    function oc3ailabImageLoadingEffect(btn, loader_selector){
        console.log('btn.id='+btn.id);
        let l_selector = '.oc3ailab-img-loader';
        if(loader_selector){
            l_selector = loader_selector;
        }
        let loader = document.querySelector(l_selector);
        loader.style.left = '200' +  'px';
        loader.style.top =  '-30px';
        oc3ailabShowLoader(l_selector);
        btn.setAttribute('disabled','disabled');
        btn.innerHTML += '<span class="oc3ailab-loader"></span>';
    }
    
    function oc3ailabImageRmLoading(btn, hide_loader_selector){
        if(hide_loader_selector){
            oc3ailabHideLoader(hide_loader_selector);
        }else{
            oc3ailabHideLoader('.oc3ailab-img-loader');
        }
        btn.removeAttribute('disabled');
        if(oc3ailabHasChildElement(btn)){
            btn.removeChild(btn.getElementsByTagName('span')[0]);
        }
        let mtop = window.getComputedStyle(document.querySelector('.oc3ailab_right_column')).marginTop;
        if(mtop === '300px'){
            let rcolumn = document.querySelector(".oc3ailab_right_column");
            rcolumn.classList.add("oc3ailab_right_column2");   
        }
        //console.log('margin-top:'+window.getComputedStyle(document.querySelector('.oc3ailab_right_column')).marginTop);
        
    }
  
    function oc3ailabHasChildElement(elm) {
        
        let child, rv;

        if (elm.children) {

            rv = elm.children.length !== 0;
        } else {
            // The hard way...
            rv = false;
            for (child = element.firstChild; !rv && child; child = child.nextSibling) {
                if (child.nodeType == 1) { // 1 == Element
                    rv = true;
                }
            }
        }
        return rv;
    }
    function oc3ailabGetRandPrompt(e){
        e.preventDefault();
        let randomIndex = Math.floor(Math.random() * <?php echo esc_html(count($prompt_examples)); ?>);
        document.getElementById("oc3ailab_text_c").value = <?php echo wp_json_encode($prompt_examples,JSON_HEX_TAG); ?> [randomIndex];
    }
    
    function oc3ailabImageCloseModal() {
        document.querySelectorAll('.oc3ailab_modal_close')[0].addEventListener('click', event => {
            document.querySelectorAll('.oc3ailab_modal_content')[0].innerHTML = '';
            document.querySelectorAll('.oc3ailab-overlay')[0].style.display = 'none';
            document.querySelectorAll('.oc3ailab_modal')[0].style.display = 'none';
        })
    }
    
    function oc3ailabSaveImageData(id){
        var item = document.getElementById('oc3ailab-image-item-'+id);
        item.querySelectorAll('.oc3ailab-image-item-alt')[0].value = document.querySelectorAll('.oc3ailab_edit_item_alt')[0].value;
        item.querySelectorAll('.oc3ailab-image-item-title')[0].value = document.querySelectorAll('.oc3ailab_edit_item_title')[0].value;
        item.querySelectorAll('.oc3ailab-image-item-caption')[0].value = document.querySelectorAll('.oc3ailab_edit_item_caption')[0].value;
        item.querySelectorAll('.oc3ailab-image-item-description')[0].value = document.querySelectorAll('.oc3ailab_edit_item_description')[0].value;
        let l_selector = '.oc3ailab-modal-loader';
        
        let loader = document.querySelector(l_selector);
        loader.style.left = '75%';
        loader.style.top =  '50%';
        
        oc3ailabShowLoader('.oc3ailab-modal-loader');
        if(oc3ailabImage){
            oc3ailabImage.save_image([id],0);
        }
    }
    
</script>
<style>
.image-grid {
        grid-template-columns: repeat(3,1fr);
        grid-column-gap: 20px;
        grid-row-gap: 20px;
        display: grid;
        grid-template-rows: auto auto;
    }
    
    .oc3ailab-image-item {
        background-size: cover;
        box-shadow: 0px 0px 10px #ccc;
        position: relative;
        cursor: pointer;
    }
    .oc3ailab-image-item img{
        width: 100%; /* instead of max-width */
        height: auto;
    }
    .oc3ailab-image-item label{
        position: absolute;
        top: 10px;
        right: 10px;
    }
    
    .oc3ailab_left_column{
        min-width:45%;
    }
    /*oc3ailab_right_column*/
    @media only screen and (max-width: 768px) {
        .oc3ailab_right_column {
            margin-top: 150px; /* make it one column on small screens */
        }
    }
    
    
    
    
    @media only screen and (max-width: 600px) {
        .image-grid {
            grid-template-columns: 1fr; /* make it one column on small screens */
        }
    }
    
    @media only screen and (min-width: 601px) and (max-width: 900px) {
        .image-grid {
            grid-template-columns: repeat(2,1fr); /* make it two columns on medium screens */
        }
    }
    
    @media only screen and (max-width: 480px) {
        .oc3ailab_right_column {
            margin-top: 300px; /* make it one column on small screens */
        }
        
        .oc3ailab_right_column2 {
            margin-top: 650px; /* make it one column on small screens */
        }
    }
</style>