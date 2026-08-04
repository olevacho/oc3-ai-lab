<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$oc3ailab_wp_nonce = wp_create_nonce(OC3AILAB_PREFIX_SHORT . 'gpt_confnonce');
$oc3ailab_menu_page = OC3AILAB_PREFIX_LOW . 'settings';



$oc3ailab_emb_models = OC3AiLab_RagUtils::getEmbeddingModels();
$oc3ailab_pinecone_key = get_option(OC3AILAB_PREFIX_LOW . 'pinecone_key', '');

                                               
?>
<div id="oc3ailab-tabs-1" class="oc3ailab_tab_panel" data-oc3ailab="1">
    
    
    <div class="inside">
        <div class="oc3ailab_config_items_wrapper">
            
            <form action="" method="post" id="oc3ailab_gen_form">    
                <input type="hidden" name="oc3al_gpt_confnonce" value="<?php echo esc_html($oc3ailab_wp_nonce); ?>"/>
                <input type="hidden" name="action" value="oc3al_store_general_rag_tab"/>
                <div class="oc3ailab_block_content">

                    <div class="oc3ailab_row_content oc3ailab_pr">

                        <div class="oc3ailab_bloader oc3ailab_gbutton_container">
                            <div style="padding: 1em 1.4em;">
                                <input type="submit" value="<?php echo esc_html__('Save', 'oc3-ai-lab') ?>" name="oc3ailab_submit" id="oc3ailab_submit" class="button button-primary button-large" onclick="oc3ailabSaveRagGeneral(event);" >

                            </div>

                            <div class="oc3ailab-custom-loader oc3sengine-general-loader" style="display: none;"></div>
                        </div>
                    </div>
                </div>

                <div class="oc3ailab_data_column_container">
                    <div class="oc3ailab_data_column">
                        <div class="oc3ailab_block_header">
                                    <h3><?php esc_html_e('Instruction', 'oc3-ai-lab'); ?></h3>
                        </div>
                        <div class="oc3ailab_block_content" >
                                
                                    
                                    <div  class="oc3ailab_row_content oc3ailab_pr">

                                        <p class="oc3ailab_input_description">
                                        <ol  class="oc3ailab_instruction">
                                            <li>
                                                <?php esc_html_e('Create your  ', 'oc3-ai-lab'); ?> <a href="https://www.pinecone.io/" target="_blank"><?php esc_html_e('Pinecone Account', 'oc3-ai-lab'); ?></a>.
                                            </li>
                                            <li>
                                                <?php esc_html_e('Create index here ', 'oc3-ai-lab'); ?> <a href="https://www.pinecone.io/" target="_blank"><?php esc_html_e('Pinecone', 'oc3-ai-lab'); ?></a>.
                                            </li>
                                            <li>
                                                <?php esc_html_e('Get your API KEY from', 'oc3-ai-lab'); ?> <a href="https://www.pinecone.io/" target="_blank"><?php esc_html_e('Pinecone', 'oc3-ai-lab'); ?></a>.
                                            </li>
                                            <li>
                                                <?php esc_html_e('Fill Pinecone API Key: field bellow', 'oc3-ai-lab'); ?> .
                                            </li>
                                            <li>
                                                <?php esc_html_e('Click Sync Indexes button ', 'oc3-ai-lab'); ?> .
                                            </li>
                                            <li>
                                                <?php esc_html_e('Select Pinecode Index: ', 'oc3-ai-lab'); ?> .
                                            </li>
                                            <li>
                                                <?php esc_html_e('Select Embedding model ', 'oc3-ai-lab'); ?> .
                                            </li>
                                            <li>
                                                <?php esc_html_e('Click Save button ', 'oc3-ai-lab'); ?> .
                                            </li>
                                        </ol>
                                        </p>

                                    </div>
                            
                                </div>
                    </div>
                    
                    <div class="oc3ailab_data_column">
                        
                        <div class="oc3ailab_block ">
                            
                            <div style="position:relative;">
                               
                              <div class="oc3ailab_block_header">
                                    <h3><?php esc_html_e('Embedding', 'oc3-ai-lab'); ?></h3>
                              </div>
                                <div  class="oc3ailab_block_header">
                                    <h4><?php esc_html_e('Common', 'oc3-ai-lab'); ?></h4>
                                </div> 
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_access_for_guests">
                                            <?php esc_html_e('Break when not found context', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php 
                                            $oc3ailab_checked = '';
                                            $oc3ailab_config_embedding_break_not_found = (int)get_option(OC3AILAB_PREFIX_LOW . 'config_embedding_break_not_found', '');
                                            if ($oc3ailab_config_embedding_break_not_found == 1) {
                                                    $oc3ailab_checked = ' checked ';
                                                }
                                            ?>
                                            
                                            <input type="checkbox" id="oc3ailab_config_embedding_break_not_found" 
                                                   name="oc3ailab_config_embedding_break_not_found" value="1"
                                                       <?php echo esc_html($oc3ailab_checked); ?>  >

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('When checked then request will not be sent to AI Chatbot in case if there are not relevant context in search index. Instead it just sends not found message to visitor.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="oc3ailab_block_content" >
                                
                                    <div class="oc3ailab_block_header">
                                        <label for="oc3ailab_pinecone_key"><?php esc_html_e('Not found context message', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <?php
                                    $oc3ailab_config_embedding_context_not_found_msg = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_embedding_context_not_found_msg', ''));
                                    
                                    ?>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">

                                            <input type="text"  name="oc3ailab_config_embedding_context_not_found_msg"   id="oc3ailab_config_embedding_context_not_found_msg"  value="<?php echo esc_html($oc3ailab_config_embedding_context_not_found_msg); ?>">
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('This message will be sent to visitor when contex could not be found in search index. You need to select "Break when not found context" checkbox to make it working.', 'oc3-ai-lab'); ?> 
                                            </span>
                                        </p>

                                    </div>
                            
                            </div>
                                
                                <div  class="oc3ailab_block_header">
                                    <h4><?php esc_html_e('Pinecone', 'oc3-ai-lab'); ?></h4>
                                </div> 
                                 
                                <div class="oc3ailab_block_content" >
                                
                                    <div class="oc3ailab_block_header">
                                        <label for="oc3ailab_pinecone_key"><?php esc_html_e('Pinecone API Key', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">

                                            <input type="text"  name="oc3ailab_pinecone_key"   id="oc3ailab_pinecone_key"  value="<?php echo esc_html($oc3ailab_pinecone_key); ?>">
                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Get your API KEY from', 'oc3-ai-lab'); ?> <a href="https://www.pinecone.io/" target="_blank"><?php esc_html_e('Pinecone Account', 'oc3-ai-lab'); ?></a>.
                                            </span>
                                        </p>

                                    </div>
                            
                            </div>
                                
                                <div class="oc3ailab_block_content">
                                     <div class="oc3ailab_block_header">
                                        <label for="oc3ailab_config_emb_model"><?php esc_html_e('Embedding model', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                            <div  style="position:relative;">

                                                <select id="oc3ailab_config_emb_model" name="oc3ailab_config_emb_model">
                                                <option value="" > <?php esc_html_e('Select Embedding Model', 'oc3-ai-lab');  ?> </option>
                                                <?php
                                                $oc3ailab_config_emb_model = get_option(OC3AILAB_PREFIX_LOW . 'config_emb_model', '');
                                                //var_dump($oc3ailab_config_emb_model);
                                                foreach($oc3ailab_emb_models as $oc3ailab_e_key => $oc3ailab_e_model){
                                                    if($oc3ailab_config_emb_model == $oc3ailab_e_key){
                                                        $oc3ailab_sel_opt = 'selected';
                                                    }else{
                                                        $oc3ailab_sel_opt = '';
                                                    }
                                                    ?>
                                                    <option value="<?php echo esc_html($oc3ailab_e_key); ?>" <?php echo esc_html($oc3ailab_sel_opt);  ?>> <?php echo esc_html($oc3ailab_e_model); ?> </option>
                                                    <?php
                                                }
                                                ?>
                                                </select>

                                            </div>
                                            <p class="oc3ailab_input_description">
                                                <span style="display: inline;">
                                                    <?php esc_html_e('Select model which you use for create embeddings before storing them into pinecode database.  ', 'oc3-ai-lab'); ?>
                                                </span>
                                            </p>
                                    </div>
                                </div>  
                                <?php
            if(true){
            ?>
                                <div class="oc3ailab_block_content">
                                     <div class="oc3ailab_block_header">
                                        <label for="oc3ailab_config_pinecone_index"><?php esc_html_e('Pinecode Index', 'oc3-ai-lab'); ?>:</label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                            <div  style="position:relative;">
    <?php
        $oc3ailab_config_pinecone_index_title = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_index_title', ''));
        //var_dump($oc3ailab_config_pinecone_index_title);
        $oc3ailab_config_pinecone_index = get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_index', '');
        //var_dump($oc3ailab_config_pinecone_index);
        $oc3ailab_config_pinecone_indexes = json_decode(get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_indexes', ''));
        //var_dump($oc3ailab_config_pinecone_indexes);
    ?>
                                                <select id="oc3ailab_config_pinecone_index" name="oc3ailab_config_pinecone_index">
                                                <option value="" > <?php esc_html_e('Select Index', 'oc3-ai-lab');  ?> </option>
                                                <?php
                                                
                                                if(is_array($oc3ailab_config_pinecone_indexes) && count($oc3ailab_config_pinecone_indexes) > 0){
                                                    foreach($oc3ailab_config_pinecone_indexes as $oc3ailab_pindex){
                                                        if($oc3ailab_config_pinecone_index == $oc3ailab_pindex->url){
                                                            $oc3ailab_sel_opt = 'selected';
                                                        }else{
                                                            $oc3ailab_sel_opt = '';
                                                        }
                                                        ?>
                                                        <option value="<?php echo esc_html($oc3ailab_pindex->url); ?>" <?php echo esc_html($oc3ailab_sel_opt);  ?>> <?php echo esc_html($oc3ailab_pindex->title.' ('.$oc3ailab_pindex->dimension.')'); ?> </option>
                                                        <?php
                                                    }
                                                }elseif(strlen($oc3ailab_config_pinecone_index) > 0){
                                                    ?>
                                                    <option value="<?php echo esc_html($oc3ailab_config_pinecone_index); ?>" <?php echo 'selected';  ?>> <?php echo esc_html($oc3ailab_config_pinecone_index_title); ?> </option>    
                                                <?php
                                                }
                                                ?>
                                                </select>
                                                <?php
                                                
                                                
                                                ?>
                                                <input type="hidden" id="oc3ailab_config_pinecone_index_title" name="oc3ailab_config_pinecone_index_title" value="<?php echo esc_html($oc3ailab_config_pinecone_index_title); ?>"/>
                                                <p class="oc3ailab_input_description">
                                                    <button class="oc3ailab_sync_pinecone" value="Sync Indexes"/>Sync Indexes</button>
                                                </p>
                                            </div>
                                            <p class="oc3ailab_input_description">
                                                <span style="display: inline;">
                                                    <?php esc_html_e('Click Sync Indexes button to get list of your pinecode indexes. After select index and click Save button. You need to fill  Pinecone API Key before clicking "Sync Indexes".', 'oc3-ai-lab'); ?>
                                                </span>
                                            </p>
                                    </div>
                                </div>  
                                <?php 
}
?>
                                
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_config_pinecone_topk">
                                            <?php esc_html_e('Top K', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_config_pinecone_topk = get_option('oc3ailab_config_pinecone_topk', 1); ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_config_pinecone_topk"  
                                                   id="oc3ailab_config_pinecone_topk" type="number" 
                                                   step="1" min="0" max="100" maxlength="4" autocomplete="off"  
                                                   value="<?php echo esc_html($oc3ailab_config_pinecone_topk); ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e(' Number of results to return from pinecone index. More value makes better search results. Less value makes cheaper search request.  Make this greater when your chunks of context will be small enough. Normally value from 2 to 4 will be good in most cases.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_config_confidence">
                                            <?php esc_html_e('Confidence', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_config_pinecone_confidence = get_option('oc3ailab_config_pinecone_confidence', 40); ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_config_pinecone_confidence"  
                                                   id="oc3ailab_config_pinecone_confidence" type="number" 
                                                   step="1" min="10" max="100" maxlength="4" autocomplete="off"  
                                                   value="<?php echo (int)$oc3ailab_config_pinecone_confidence; ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('Select the minimum confidence value at which the plugin will start using the returned content from the pinecone as context for messages sent to the chatbot. Value can be from 0 to 100.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                <div class="oc3ailab_block_content" >
                                    <div class="oc3ailab_row_header">
                                        <label for="oc3ailab_config_pinecone_system">
                                            <?php esc_html_e('System message', 'oc3-ai-lab'); ?>:
                                        </label>
                                    </div>
                                    <div  class="oc3ailab_row_content oc3ailab_pr">
                                        <div  style="position:relative;">
                                            <?php $oc3ailab_config_pinecone_system_message = get_option('oc3ailab_config_pinecone_system_message', esc_html__('Answer the question based on the context below','oc3-ai-lab')); ?>
                                            <input class="oc3ailab_input oc3ailab_20pc"  name="oc3ailab_config_pinecone_system_message"  
                                                   id="oc3ailab_config_pinecone_system_message" type="text" 
                                                   value="<?php echo esc_html($oc3ailab_config_pinecone_system_message); ?>">

                                        </div>
                                        <p class="oc3ailab_input_description">
                                            <span style="display: inline;">
                                                <?php esc_html_e('This message will be sent to the Chatbot AI along with relevant context found in pinecone index. Be careful when you are changing this message. Wrong text can break RAG feature.', 'oc3-ai-lab'); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>

                            </div>  
                            
                            </div>
                        
                        </div> 
                    
                    </div>

            </form>
            
            </div>
        </div>

    </div>

<script>
    let oc3ailab_message_config_general_error = '<?php esc_html_e('There were errors during store configuration.', 'oc3-ai-lab'); ?>';
    let oc3ailab_message_config_general_succes1 = '<?php esc_html_e('Configuration stored successfully.', 'oc3-ai-lab'); ?>';
    let oc3ailab_jquery_is_not_installed = '<?php esc_html_e('jQuery is not installed.', 'oc3-ai-lab'); ?>';
    let oc3ailab_rag_tab_dynamic = null;
    
    jQuery('.oc3ailab_sync_pinecone').click(function (event){ 
        event.preventDefault();
            let btn = jQuery(this);
            let oc3ailab_pinecone_key = jQuery('#oc3ailab_pinecone_key').val();
            let old_value = jQuery('.oc3ailab_pinecone_en').attr('old-value');
            if(oc3ailab_pinecone_key !== ''){
                jQuery.ajax({
                    url: 'https://api.pinecone.io/indexes',
                    headers: {"Api-Key": oc3ailab_pinecone_key},
                    dataType: 'json',
                    beforeSend: function (){
                        
                        btn.html('Syncing...');
                    },
                    success: function (res){
                        if(res.indexes && res.indexes.length){
                            let selectList = '<option value="">Select Index</option>';
                            let pinecone_indexes = [];

                            res.indexes.forEach(function(index){
                                let displayText = index.name + ' (' + index.dimension + ')';
                                selectList += '<option value="' + index.host + '"' + (old_value === index.host ? ' selected' : '') + '>' + displayText + '</option>';
                                pinecone_indexes.push({ title: index.name, url: index.host, dimension: index.dimension });
                            });

                            jQuery('#oc3ailab_config_pinecone_index').html(selectList);

                            // Save formatted indexes to the database
                            
                            jQuery.post('<?php echo esc_url(admin_url('admin-ajax.php')); ?>', {
                                action: 'oc3ailab_pinecone_indexes',
                                oc3al_gpt_confnonce: '<?php echo esc_html($oc3ailab_wp_nonce); ?>',
                                indexes: JSON.stringify(pinecone_indexes),
                                api_key: oc3ailab_pinecone_key
                            });
                            
                        }
                        btn.html('Sync Indexes');
                        
                    },
                    error: function (e){
                        btn.html('Sync Indexes');
                        
                        alert(e.responseText);
                    }
                });
            }
            else{
                alert('<?php esc_html_e('Please add Pinecone API key before start sync', 'oc3-ai-lab') ?>');
            }
        });
        
        jQuery(document).ready(function () {
        
            oc3ailab_rag_tab_dynamic = {
        
                ajaxBefore: oc3ailabShowLoader,

                ajaxSuccess: function (res) {

                    oc3ailab_alertResultMessage(res, oc3ailab_message_config_general_error, oc3ailab_message_config_general_succes1);

                },

                ajaxComplete: oc3ailabHideLoader
            };

        });
    
        


        function oc3ailab_alertResultMessage(res, default_error, default_success){
            if (!'result' in res || res.result != 200) {
                    if( 'msg' in res){
                        alert(res.msg);
                    }else{
                        alert(default_error);
                    }
                    return false;
                }
                alert(default_success);
        }



        function oc3ailabSaveRagGeneral(e) {
            
            e.preventDefault();

            if(!jQuery){
                alert(oc3ailab_jquery_is_not_installed);
                return;
            }
            let indexsel = document.querySelector('#oc3ailab_config_pinecone_index');
            let indextitle = document.querySelector('#oc3ailab_config_pinecone_index_title');
            let idxx = indexsel.selectedIndex;
            console.log(idxx);
            let optt = indexsel.options[idxx];
            indextitle.value = optt.text;
            let genForm = jQuery('#oc3ailab_gen_form');
            let data = genForm.serialize();
            oc3ailabPutGeneralLoader();
            oc3al_performAjax.call(oc3ailab_rag_tab_dynamic, data);

        }

        
</script>
<div class="oc3ailab-overlay" style="display: none">
                <div class="oc3ailab_modal">
                    <div class="oc3ailab_modal_head">
                        <span class="oc3ailab_modal_title"><?php echo esc_html__('Chunk content','oc3-ai-lab')?></span>
                        <span class="oc3ailab_modal_close">&times;</span>
                    </div>
                    <div class="oc3ailab_modal_content"></div>
                </div>
            </div>
            <div class="oc3ailab-overlay-second" style="display: none">
                <div class="oc3ailab_modal_second">
                    <div class="oc3ailab_modal_head_second">
                        <span class="oc3ailab_modal_title_second"><?php echo esc_html__('Chunk content','oc3-ai-lab')?></span>
                        <span class="oc3ailab_modal_close_second">&times;</span>
                    </div>
                    <div class="oc3ailab_modal_content_second"></div>
                </div>
            </div>
            <div class="oc3ailab_lds-ellipsis" style="display: none">
                <div class="oc3ailab-generating-title"><?php echo esc_html__('Generating content..','oc3-ai-lab')?></div>
                <div class="oc3ailab-generating-process"></div>
                <div class="oc3ailab-timer"></div>
            </div>

<style>
    .oc3ailab_mt10{
        margin-top:10px;
    }
    #oc3ailab_surpriseme, #oc3ailab_submit, #oc3ailab_set_default_setting{
        margin-top: 10px;
    }
    
.oc3ailab-overlay {
  position: fixed;
  width: 100%;
  height: 100%;
  z-index: 9999;
  background: rgb(0 0 0 / 20%);
  top: 0;
  direction: ltr;
  left:0;
  }



.oc3ailab_modal {
  width: 900px;
  min-height: 100px;
  position: absolute;
  top: 30%;
  background: #fff;
  left: calc(50% - 450px);
  border-radius: 5px;
}

.oc3ailab_modal {
  top: 5%;
  width: 90%;
  max-width: 900px;
  left: 50%;
  transform: translateX(-50%);
  height: 90%;
  overflow-y: auto;
}


.oc3ailab_modal_head {
  min-height: 30px;
  border-bottom: 1px solid #ccc;
  display: flex;
  align-items: center;
    padding: 6px 12px;
}

.oc3ailab_modal_content {
  height: calc(100% - 50px);
  overflow-y: auto;
}

.oc3ailab_modal_content {
  padding: 10px;
}

.oc3ailab_grid_form {
  grid-template-columns: repeat(3,1fr);
  grid-column-gap: 20px;
  grid-row-gap: 20px;
  display: grid;
  grid-template-rows: auto auto;
  margin-top: 20px;
}

.oc3ailab_grid_form_2 {
  grid-column: span 2/span 1;
}

.oc3ailab_grid_form_1 {
  grid-column: span 1/span 1;
}


.oc3ailab_modal_close {
  position: absolute;
  top: 10px;
  right: 10px;
  font-size: 30px;
  font-weight: bold;
  cursor: pointer;
}



</style>
