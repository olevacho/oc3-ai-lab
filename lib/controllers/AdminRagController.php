<?php
if ( ! defined( 'ABSPATH' ) ) exit;



if (!class_exists('OC3AiLab_AdminRagController')) {

    class OC3AiLab_AdminRagController extends OC3AiLab_BaseController {



        
        public function __construct() {
            
            if (!class_exists('OC3AiLab_RagUtils')) {
                require_once OC3AILAB_PATH . '/lib/helpers/RagUtils.php';
            }
            add_action('wp_ajax_oc3al_store_general_rag_tab', [$this, 'processSettingsSubmit']);
            add_action('wp_ajax_oc3ailab_pinecone_indexes', [$this, 'processIndexesSubmit']);
            add_action('wp_ajax_oc3al_load_source', [$this, 'searchSourceRows']);
            add_action('wp_ajax_oc3ailab_embed', [$this, 'indexContent']);
            add_action('wp_ajax_oc3al_delete_indexed', [$this, 'deleteEmbeddings']);
            add_action('wp_ajax_oc3al_load_indexed', [$this, 'searchIndexedRows']);
            add_action('wp_ajax_oc3al_show_indexed_content', [$this, 'showIndexedContent']);
            
            
        }
        
        function searchIndexedRows(){
            $r = ['result' => 0, 'msg' => __('Unknow problem', 'oc3-ai-lab')];
            $nonce = 'oc3al_gpt_loadnonce';
            $r = $this->verifyPostRequest($r, $nonce, 'oc3al_datasource_loadnonce');
            if ($r['result'] > 0) {
                wp_send_json($r);
                exit;
            }

            
            $rows_per_page = isset($_POST['rows_per_page']) ? ((int)sanitize_text_field(wp_unslash($_POST['rows_per_page']))) : 20;
            $search = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';
            $page = isset($_POST['page']) && ((int) $_POST['page']) > 0 ? (int)sanitize_text_field(wp_unslash($_POST['page'])) : 1;

            $this->load_model('ChunksModel');
            $model = $this->model;
            //var_dump($model);
            $rows = $model->searchChunks( $search, $page, $rows_per_page);
            
            //'cnt' => $cnt, 'rows' => $rows
            if(is_array($rows) && isset($rows['rows']) && isset($rows['cnt'])){
                $r['index_rows'] = $rows['rows'];
                $r['index_cnt'] = (int)$rows['cnt'];
                $r['result'] = 200;
                $r['msg'] = __('OK','oc3-ai-lab');
                $r['total'] = $r['index_cnt'];
                $r['page'] = $page;
                $r['rows_per_page'] = $rows_per_page;
                
            }else{
                $r['result'] = 500;
                $r['msg'] = __('Error','oc3-ai-lab');
            }
            
            wp_send_json($r);
            exit;
        }
        
        
        
        function searchSourceRows(){
            
            $r = ['result' => 0, 'msg' => __('Unknow problem', 'oc3-ai-lab')];
            $nonce = 'oc3al_gpt_loadnonce';
            $r = $this->verifyPostRequest($r, $nonce, 'oc3al_datasource_loadnonce');
            if ($r['result'] > 0) {
                wp_send_json($r);
                exit;
            }

            $rows_per_page = isset($_POST['rows_per_page']) ? (int) sanitize_text_field(wp_unslash($_POST['rows_per_page'])) : 20;
            $search = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';
            $page = isset($_POST['page']) && ((int) $_POST['page']) > 0 ? (int) sanitize_text_field(wp_unslash($_POST['page'])) : 1;
            
            
            $this->load_model('DataSourceModel');
            $model = $this->model;
            //var_dump($model);
            $posts = $model->searchPosts('', $search, $page, $rows_per_page);
            
            //'cnt' => $cnt, 'rows' => $rows
            if(is_array($posts) && isset($posts['rows']) && isset($posts['cnt'])){
                $r['source_rows'] = $posts['rows'];
                $r['source_cnt'] = (int)$posts['cnt'];
                $r['result'] = 200;
                $r['msg'] = __('OK','oc3-ai-lab');
                $r['total'] = $r['source_cnt'];
                $r['page'] = $page;
                $r['rows_per_page'] = $rows_per_page;
                
            }else{
                $r['result'] = 500;
                $r['msg'] = __('Error','oc3-ai-lab');
            }
            
            wp_send_json($r);
            exit;
        }
        
        function processIndexesSubmit(){
            
            if (!isset($_SERVER['REQUEST_METHOD']) || ('POST' !== $_SERVER['REQUEST_METHOD'])) {
                return;
            }
            $r = ['result' => 0, 'msg' => __('Unknow problem','oc3-ai-lab')];
            $nonce =  'oc3al_gpt_confnonce';
            $r = $this->verifyPostRequest($r, $nonce, $nonce);
            if ($r['result'] > 0) {
                wp_send_json($r);
                exit;
            }

            if (!OC3AiLab_Utils::checkEditInstructionAccess()) {
                $r['result'] = 10;
                $r['msg'] = __('Access denied','oc3-ai-lab');
                wp_send_json($r);
                exit;
            }
            
            if (isset($_POST[ 'indexes'])) {
  
                $indexes = sanitize_text_field(wp_unslash($_POST['indexes']));
                update_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_indexes', $indexes);

            }
            
            
            if (isset($_POST['api_key'])) {
                $api_key = sanitize_text_field(wp_unslash($_POST['api_key']));
                update_option(OC3AILAB_PREFIX_LOW . 'pinecone_key', $api_key);
            }
            
            $r['result'] = 200;
            $r['msg'] = __('OK','oc3-ai-lab');
            wp_send_json($r);
            exit;
        }
        

        public function registerAdminMenu() {

            
            
        }
        
        function showMainView(){
            $this->showSettings();
        }
        
        
        public function processSettingsSubmit() {

            if (!isset($_SERVER['REQUEST_METHOD']) || ('POST' !== $_SERVER['REQUEST_METHOD'])) {
                return;
            }

            $r = ['result' => 0, 'msg' => __('Unknow problem','oc3-ai-lab')];
            $nonce =  'oc3al_gpt_confnonce';
            $r = $this->verifyPostRequest($r, $nonce, $nonce);
            if ($r['result'] > 0) {
                wp_send_json($r);
                exit;
            }

            if (!OC3AiLab_Utils::checkEditInstructionAccess()) {
                $r['result'] = 10;
                $r['msg'] = __('Access denied','oc3-ai-lab');
                wp_send_json($r);
                exit;
            }

            if (isset($_POST['oc3ailab_open_ai_gpt_key'])) {
                $api_key = sanitize_text_field(wp_unslash($_POST['oc3ailab_open_ai_gpt_key']));
                update_option(OC3AILAB_PREFIX_LOW . 'open_ai_gpt_key', $api_key);
            }

            if (isset($_POST[OC3AILAB_PREFIX_LOW . 'response_timeout'])) {
                $response_timeout = (int)sanitize_text_field(wp_unslash($_POST[OC3AILAB_PREFIX_LOW . 'response_timeout']));
                if($response_timeout <= 0){
                    $response_timeout = 50;
                }
                if($response_timeout >300){
                    $response_timeout = 200;
                }
                update_option(OC3AILAB_PREFIX_LOW . 'response_timeout', $response_timeout);
            }

            if (isset($_POST[OC3AILAB_PREFIX_LOW . 'max_tokens'])) {
                $max_tokens = (int)sanitize_text_field(wp_unslash($_POST[OC3AILAB_PREFIX_LOW . 'max_tokens']));
                if($max_tokens <= 0){
                    $max_tokens = 1024;
                }
                update_option(OC3AILAB_PREFIX_LOW . 'max_tokens', $max_tokens);
            }

            if (isset($_POST[OC3AILAB_PREFIX_LOW . 'prompt_model'])) {
                $model = sanitize_text_field(wp_unslash($_POST[OC3AILAB_PREFIX_LOW . 'prompt_model']));

                update_option(OC3AILAB_PREFIX_LOW . 'prompt_model', $model);
            }
            
            if (isset($_POST['oc3ailab_config_temperature'])) {
                $temperature = sanitize_text_field(wp_unslash($_POST[ 'oc3ailab_config_temperature']));
                update_option(OC3AILAB_PREFIX_LOW . 'temperature', $temperature);
            }
            //
            //oc3ailab_config_frequency_penalty
            if (isset($_POST['oc3ailab_config_frequency_penalty'])) {
                $frequency_penalty = sanitize_text_field(wp_unslash($_POST[ 'oc3ailab_config_frequency_penalty']));
                update_option(OC3AILAB_PREFIX_LOW . 'frequency_penalty', $frequency_penalty);
            }
            

            if (isset($_POST['oc3ailab_config_presence_penalty'])) {
                $presence_penalty = sanitize_text_field(wp_unslash($_POST[ 'oc3ailab_config_presence_penalty']));
                update_option(OC3AILAB_PREFIX_LOW . 'presence_penalty', $presence_penalty);
            }
            
            if (isset($_POST[OC3AILAB_PREFIX_LOW . 'pinecone_key'])) {
                $oc3ailab_pinecone_key = sanitize_text_field(wp_unslash($_POST[OC3AILAB_PREFIX_LOW . 'pinecone_key']));
                update_option(OC3AILAB_PREFIX_LOW . 'pinecone_key', $oc3ailab_pinecone_key);
            }
            
            if (isset($_POST[OC3AILAB_PREFIX_LOW . 'config_emb_model'])) {
                $config_emb_model = sanitize_text_field(wp_unslash($_POST[OC3AILAB_PREFIX_LOW . 'config_emb_model']));
                update_option(OC3AILAB_PREFIX_LOW . 'config_emb_model', $config_emb_model);
            }
            
            if (isset($_POST[OC3AILAB_PREFIX_LOW . 'config_pinecone_index'])) {
                $oc3ailab_config_pinecone_index = sanitize_text_field(wp_unslash($_POST[OC3AILAB_PREFIX_LOW . 'config_pinecone_index']));
                update_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_index', $oc3ailab_config_pinecone_index);
            }
            
            if (isset($_POST[OC3AILAB_PREFIX_LOW . 'config_pinecone_index_title'])) {
                $config_pinecone_index_title = sanitize_text_field(wp_unslash($_POST[OC3AILAB_PREFIX_LOW . 'config_pinecone_index_title']));
                update_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_index_title', $config_pinecone_index_title);
            }
            
            if (isset($_POST[OC3AILAB_PREFIX_LOW . 'config_pinecone_confidence'])) {
                $config_pinecone_confidence = (int) sanitize_text_field(wp_unslash($_POST[OC3AILAB_PREFIX_LOW . 'config_pinecone_confidence']));
                update_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_confidence', $config_pinecone_confidence);
            }
            
            if (isset($_POST[OC3AILAB_PREFIX_LOW . 'config_pinecone_topk'])) {
                $config_pinecone_topk = sanitize_text_field(wp_unslash($_POST[OC3AILAB_PREFIX_LOW . 'config_pinecone_topk']));
                update_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_topk', $config_pinecone_topk);
            }
            
            if (isset($_POST[OC3AILAB_PREFIX_LOW . 'config_pinecone_system_message'])) {
                $config_pinecone_system_message = sanitize_text_field(wp_unslash($_POST[OC3AILAB_PREFIX_LOW . 'config_pinecone_system_message']));
                update_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_system_message', $config_pinecone_system_message);
            }
            
            if (isset($_POST[OC3AILAB_PREFIX_LOW . 'config_embedding_break_not_found'])) {
                $config_embedding_break_not_found = (int) sanitize_text_field(wp_unslash($_POST[OC3AILAB_PREFIX_LOW . 'config_embedding_break_not_found']));
                update_option(OC3AILAB_PREFIX_LOW . 'config_embedding_break_not_found', $config_embedding_break_not_found);
            }else{
                update_option(OC3AILAB_PREFIX_LOW . 'config_embedding_break_not_found', 0);
            }
            
            if (isset($_POST[OC3AILAB_PREFIX_LOW . 'config_embedding_context_not_found_msg'])) {
                $config_embedding_context_not_found_msg = sanitize_text_field(wp_unslash($_POST[OC3AILAB_PREFIX_LOW . 'config_embedding_context_not_found_msg']));
                update_option(OC3AILAB_PREFIX_LOW . 'config_embedding_context_not_found_msg', $config_embedding_context_not_found_msg);
            }
            
            update_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_namespace', '');
            
            $r['result'] = 200;
            $r['msg'] = __('OK','oc3-ai-lab');
            wp_send_json($r);
            exit;
        }



        public function showSettings() {

            if (!OC3AiLab_Utils::checkEditInstructionAccess()) {
                return;
            }
            
            $oc3ailab_open_ai_gpt_key = get_option(OC3AILAB_PREFIX_LOW . 'open_ai_gpt_key', '');
            $oc3ailab_pinecone_key = get_option(OC3AILAB_PREFIX_LOW . 'opinecone_key', '');

            $this->load_model('DataSourceModel');
            $model = $this->model;
            //var_dump($model);
            $posts = $model->searchPosts('', '', 1, 20);
            
            $this->load_model('ChunksModel');
            $model = $this->model;
            $chunks = $model->searchChunks( '', 1, 20);
            //var_dump($chunks);
            $conf_contr = $this;
            $conf_contr->load_view('backend/rag/rag', ['oc3ailab_open_ai_gpt_key' => $oc3ailab_open_ai_gpt_key,
            'oc3ailab_pinecone_key' => $oc3ailab_pinecone_key,
                'source_rows' => $posts['rows'],'source_cnt'=>$posts['cnt'],
                'chunk_rows' => $chunks['rows'],'chunk_cnt'=>$chunks['cnt']]);
            $conf_contr->render();
        }



        function parseModelResponseObject($model) {
            
            $model_id = isset($model->id)?sanitize_text_field($model->id):'';
            
            return ['id' => $model_id, 'textmodel' => strlen($model->id) > 0];
            
        }
        

        function filterDbProvider($provider){
            return sanitize_text_field($provider);
        }
        
        function indexContent(){
            
            $result = array('result' => 0,'msg' => esc_html__('Unknown issue','oc3-ai-lab'));
            if(!current_user_can('manage_options')){
                $result['result'] = 403;
                $result['msg'] = esc_html__('Access denied.','oc3-ai-lab');
                wp_send_json($result);
            }
            if (!isset($_POST['oc3al_embednonce']) ||  ! wp_verify_nonce( sanitize_text_field(wp_unslash($_POST['oc3al_embednonce'])), 'oc3al_datasource_embednonce' ) ) {
                $result['result'] = 401;
                $result['msg'] = esc_html__('Security issue','oc3-ai-lab');
                wp_send_json($result);
            }
            if(isset($_REQUEST['id']) && !empty($_REQUEST['id'])){
                $id = (int)$_REQUEST['id'];
                $vector_db_provider = isset($_POST['vector_provider'])?$this->filterDbProvider(sanitize_text_field(wp_unslash($_POST['vector_provider']))):'pinecone';
                $post_data = get_post($id);
                if($post_data){
                    $rescode = $this->indexData($post_data,$vector_db_provider);
                    if($rescode == 'success'){
                        $result['result'] = 200;
                        $result['msg'] = esc_html__('Content indexed successfully','oc3-ai-lab');
                    }
                    else{
                        $result['result'] = 500;
                        $result['msg'] = $rescode;
                    }
                }
                else{
                    $result['msg'] = esc_html__('Data not found','oc3-ai-lab');
                }
            }
            wp_send_json($result);
        }
        
        public function indexData($post_data,$vector_db_provider)
        {
            global $wpdb;
            $oc3ailab_provider = get_option('oc3ailab_provider', 'OpenAI');
            $oc3ailab_content = $post_data->post_content;
            preg_match_all('@\[([^<>&/\[\]\x00-\x20=]++)@', $oc3ailab_content, $matches);
            if ($matches && is_array($matches) && count($matches)) {
                $pattern = get_shortcode_regex($matches[1]);
                $oc3ailab_content = preg_replace_callback("/$pattern/", 'strip_shortcode_tag', $oc3ailab_content);
            }
            $oc3ailab_content = trim($oc3ailab_content);
            $oc3ailab_content = preg_replace("/<((?:style)).*>.*<\/style>/si", ' ',$oc3ailab_content);
            $oc3ailab_content = preg_replace("/<((?:script)).*>.*<\/script>/si", ' ',$oc3ailab_content);
            $oc3ailab_content = preg_replace('/<a(.*)href="([^"]*)"(.*)>(.*?)<\/a>/i', '$2', $oc3ailab_content);
            $oc3ailab_content = wp_strip_all_tags($oc3ailab_content);
            $oc3ailab_content = preg_replace("/(^[\r\n]*|[\r\n]+)[\s\t]*[\r\n]+/", "\n", $oc3ailab_content);
            $oc3ailab_content = trim($oc3ailab_content);
            if (strlen($oc3ailab_content) <= 0) {
                update_post_meta($post_data->ID, 'oc3ailab_indexed', 0);
                return esc_html__('Empty content or shortcode','oc3-ai-lab');
            } else {
                $oc3ailab_old_builder = false;
                $this->load_model('ChunksModel');
                $model = $this->model;
                
                $indexed = $model->getChunksByPost($post_data->ID);
                
                if (isset($indexed['rows']) && is_array($indexed['rows']) && count($indexed['rows']) > 0 ) {
                    foreach($indexed['rows'] as $roww){
                        if($roww->embedded_result == 200){
                            return printf(/* translators: %s: ID of Post */
                                    esc_html__('Post ID: %d already indexed. Please delete old post first.','oc3-ai-lab'),(int)$post_data->ID);
                        }
                    }
                    
                }
                $oc3ailab_new_content = '';
                /*For Post*/
                if($post_data->post_type == 'post'){
                    $oc3ailab_new_content = esc_html__('Title','oc3-ai-lab').': '.$post_data->post_title."\n";
                    $oc3ailab_new_content .= esc_html__('Content','oc3-ai-lab').': '.$oc3ailab_content."\n";
                    $oc3ailab_new_content .= esc_html__('URL','oc3-ai-lab').': '.get_permalink($post_data->ID);
                    /*Categories*/
                    $categories_name = wp_get_post_categories($post_data->ID, array('fields' => 'names'));
                    if($categories_name && is_array($categories_name) && count($categories_name)){
                        $oc3ailab_new_content .= "\n".esc_html__('Categories','oc3-ai-lab').": ".implode(',',$categories_name);
                    }
                    $oc3ailab_content = $oc3ailab_new_content;
                }
                /*For Page*/
                if($post_data->post_type == 'page'){
                    $oc3ailab_new_content = esc_html__('Page Title','oc3-ai-lab').': '.$post_data->post_title."\n";
                    $oc3ailab_new_content .= esc_html__('Page Content','oc3-ai-lab').': '.$oc3ailab_content."\n";
                    $oc3ailab_new_content .= esc_html__('Page URL','oc3-ai-lab').': '.get_permalink($post_data->ID);
                    $oc3ailab_content = $oc3ailab_new_content;
                }
                
                
                $oc3ailab_result = $this->saveEmbedding($oc3ailab_content,  $post_data, $oc3ailab_old_builder, $vector_db_provider);
                if ($oc3ailab_result && is_array($oc3ailab_result) && isset($oc3ailab_result['status'])) {
                    if ($oc3ailab_result['status'] == 'error') {

                        
                        return $oc3ailab_result['msg'];
                    } else {

                        return 'success';
                    }
                } else {

                    return esc_html__('Something went wrong','oc3-ai-lab');
                }
            }
        }
        
        public function saveEmbedding($content,  $post = '', $embeddings_id = false, $vector_db_provider = 'pinecone')
        {
            global $wpdb;
            $this->load_model('ChunksModel');
            $model = $this->model;
            $oc3ailab_config_pinecone_index_title = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_index_title', ''));
            $oc3ailab_config_pinecone_index = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_index', ''));
            $result = array('status' => 'error', 'msg' => esc_html__('Something went wrong','oc3-ai-lab'));
            $oc3al_provider = get_option('oc3ailab_provider', 'openai');
            $ai_name = 'openai';
            $openai = OC3AiLab_RagUtils::getAIProvider($ai_name);
            

            $oc3al_main_embedding_model = get_option(OC3AILAB_PREFIX_LOW . 'config_emb_model', '');//OpenAI:text-embedding-3-small
            

            $content = preg_replace("/(^[\r\n]*|[\r\n]+)[\s\t]*[\r\n]+/", "\n", $content);
            
            if($openai){

                // Prepare the API call parameters
                $apiParams = [
                    'input' => $content,
                    'model' => $oc3al_main_embedding_model
                ];

                // Make the API call
                $response = $openai->doEmbeddings($apiParams);
                $response = json_decode($response,true);
                if(isset($response['error']) && !empty($response['error'])) {
                    $result['msg'] = $response['error']['message'];
                    if(empty($result['msg']) && isset($response['error']['code']) && $response['error']['code'] == 'invalid_api_key'){
                        $result['msg'] = 'Incorrect API key provided. You can find your API key at https://platform.openai.com/account/api-keys.';
                    }
                }
                else{
                    $embedding = $response['data'][0]['embedding'];
                    if(empty($embedding)){
                        $result['msg'] = esc_html__('No data returned','oc3-ai-lab');
                    }
                    else{
                        
                        if(!$embeddings_id) {//insert chunk
                            $data_to_insert = [];
                            $data_to_insert['typeof_chunk'] = 1;//post or page
                            $embedding_title = empty($post->post_title) ? mb_substr($content,0,100,'utf-8') : mb_substr($post->post_title,0,100,'utf-8');
                            $data_to_insert['title'] = $embedding_title;//
                            $data_to_insert['chunk_content'] = sanitize_text_field($content);//
                            $data_to_insert['id_sourcepost'] = (int)$post->ID;//
                            $data_to_insert['typeof_chunk'] = 1;
                            $data_to_insert['embedded_result'] = 0;
                            $data_to_insert['database'] = sanitize_text_field($oc3al_provider);
                            $data_to_insert['project'] = $oc3ailab_config_pinecone_index_title;
                            $data_to_insert['dbindex'] = $oc3ailab_config_pinecone_index;
                            $data_to_insert['embedding_ai'] = $ai_name;
                            $data_to_insert['embedding_model'] = $oc3al_main_embedding_model;
                            $data_to_insert['embedding_tokens'] =  $response['usage']['total_tokens'];
                            $data_to_insert['embedding_cost'] =  OC3AiLab_RagUtils::calculateEstimatedEmbeddingCost($data_to_insert['embedding_tokens'],$oc3al_main_embedding_model);
                            $embeddings_id = $model->addChunk($data_to_insert);
                            
                            $oc3al_emb_index = get_option('oc3al_pinecone_environment', '');
                            if ($vector_db_provider === 'qdrant') {
                                $oc3al_emb_index = get_option('oc3al_qdrant_default_collection', '');
                            }


                            if(!$embeddings_id > 0) {
                                $result['msg'] = 'Error inserting embedding info';
                                $result['status'] = 'error';
                                return $result;
                            }

                        }
                        
                        //update existing chunk
                           
                            $vectors = array(
                                array(
                                    'id' => (string)$embeddings_id,
                                    'values' => $embedding,
                                    'metadata' => [
                                        'title' => (string)$embedding_title,
                                        'id_post' => (string)$post->ID
                                    ]
                                )
                            );

                                $oc3al_pinecone_api = get_option('oc3ailab_pinecone_key','');
                                $oc3al_pinecone_environment = $oc3ailab_config_pinecone_index;
                                $headers = array(
                                    'Content-Type' => 'application/json',
                                    'Api-Key' => $oc3al_pinecone_api
                                );
                                //Test Pinecone 
                                $response = wp_remote_get('https://api.pinecone.io/indexes',array(
                                    'headers' => $headers
                                ));
                                if(is_wp_error($response)){
                                    $result['msg'] = $response->get_error_message();
                                    return $result;
                                }
                
                                $response_code = $response['response']['code'];
                                if($response_code !== 200){
                                    $result['msg'] = $response['response']['message'];
                                    return $result;
                                }
                                $pinecone_url = 'https://' . $oc3al_pinecone_environment . '/vectors/upsert';
                                $response = wp_remote_post($pinecone_url, array(
                                    'headers' => $headers,
                                    'body' => wp_json_encode(array('vectors' => $vectors))
                                ));
                                if(is_wp_error($response)){
                                    $result['msg'] = $response->get_error_message();
                                    
                                }
                                else{
                                    $body = json_decode($response['body'],true); 
                                    if($body){
                                        if(isset($body['code']) && isset($body['message'])){
                                            $result['msg'] = wp_strip_all_tags($body['message']);
                                            $model->updateEmbeddingResult($embeddings_id,500);
                                        }
                                        else{
                                            $result['status'] = 'success';
                                            $result['id'] = $embeddings_id;
                                            $model->updateEmbeddingResult($embeddings_id,200);
                                            $result['msg'] = esc_html__('Content indexed','oc3-ai-lab');
                                        }
                                    }
                                    else{
                                        $result['msg'] = esc_html__('No data returned','oc3-ai-lab');
                                        $model->updateEmbeddingResult($embeddings_id,404);
                                    }
                                }

                        
                    }
                }
            }
            else{
                $result['msg'] = esc_html__('Missing API details.','oc3-ai-lab');
            }
            return $result;
        }
        
        
        public function showIndexedContent(){
            $result = array('result' => 0,'content' => '', 'msg'=>esc_html__('Unknown reason','oc3-ai-lab'),'result'=>0,'del_row' => 0);
            if(!current_user_can('manage_options')){

                $result['msg'] = esc_html__('Access denied.','oc3-ai-lab');
                $result['result'] = 403;
                wp_send_json($result);
            }
            if (!isset($_POST['oc3al_gpt_loadnonce']) || ! wp_verify_nonce( sanitize_text_field(wp_unslash($_POST['oc3al_gpt_loadnonce'])), 'oc3al_datasource_loadnonce' ) ) {
                $result['status'] = 'error';
                $result['msg'] = esc_html__('Access denied. Code 2.','oc3-ai-lab');
                $result['result'] = 401;
                wp_send_json($result);
            }
            $id = isset($_REQUEST['chunk_id']) ? sanitize_text_field(wp_unslash($_REQUEST['chunk_id'])):0;
            $this->load_model('ChunksModel');
            $model = $this->model;
            $chunk = $model->getChunkById($id);
            if (is_object($chunk) && isset($chunk->chunk_content)) {
                $result['content'] = $chunk->chunk_content;
                $result['result'] = 200;
            }
            wp_send_json($result);                        
        }
        
        public function deleteEmbeddings()
        {
            $result = array('status' => 'none','msg'=>esc_html__('Unknown reason','oc3-ai-lab'),'result'=>0,'del_row' => 0);
            if(!current_user_can('manage_options')){
                $result['status'] = 'error';
                $result['msg'] = esc_html__('Access denied.','oc3-ai-lab');
                $result['result'] = 403;
                wp_send_json($result);
            }
            if (!isset($_POST['oc3al_row_dellognonce']) || ! wp_verify_nonce( sanitize_text_field(wp_unslash($_POST['oc3al_row_dellognonce'])), 'oc3al_row_dellognonce' ) ) {
                $result['status'] = 'error';
                $result['msg'] = esc_html__('Access denied. Code 2.','oc3-ai-lab');
                $result['result'] = 401;
                wp_send_json($result);
            }

            $id = isset($_REQUEST['id'])? sanitize_text_field(wp_unslash($_REQUEST['id'])):0;
            $del_res = $this->deleteEmbeddingItems([$id]);
            if($del_res == 1){
                $this->load_model('ChunksModel');
                $model = $this->model;
                $result['result'] = 200;
                $result['cnt'] = $model->getChunksCount();
                $result['msg'] = esc_html__('Success','oc3-ai-lab');
                $result['del_row'] = $id;
            }
            wp_send_json($result);
        }

        
        
        public function deleteEmbeddingItems($ids)
        {

            $oc3al_pinecone_api = get_option('oc3ailab_pinecone_key', '');
            $this->load_model('ChunksModel');
            $model = $this->model;
            $oc3al_index = get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_index', '');
            foreach ($ids as $id) {
                

                if (!empty($oc3al_index) || strpos($oc3al_index, 'pinecone.io') !== false) {
                    // Determine index host
                    
                    $index_host = $oc3al_index;
                    $index_host_url = 'https://' . $index_host . '/vectors/delete';

                    // Pinecone deletion logic
                    try {
                        $headers = array(
                            'Content-Type' => 'application/json',
                            'Api-Key' => $oc3al_pinecone_api
                        );
                        $body = wp_json_encode([
                            'deleteAll' => 'false',
                            'ids' => [$id]
                        ]);
                        $response = wp_remote_post($index_host_url, array(
                            'headers' => $headers,
                            'body' => $body
                        ));

                        if (is_wp_error($response)) {

                            //error_log(print_r($response, true));
                        }else{
                            return $model->deleteChunk($id);
                        }
                    } catch (\Exception $exception) {
                        //error_log(print_r($exception->getMessage(), true));
                    }
                }

                
                
            }
        }
        

        
    }

}