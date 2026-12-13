<?php

if ( ! defined( 'ABSPATH' ) ) exit;

if (!class_exists('OC3AiLab_ChatBotController')) {

    class OC3AiLab_ChatBotController extends OC3AiLab_BaseController {

        public $global_bot_enabled = false;

        public $namespace = 'oc3ailab/v1';
        public $bot_url = '/chat/submit';
        public $default_bot_id = 'default';
        public $chat_session_expired = 7200;
        public $log_conversation = false;
        public $log_model = false;
        public $id_bot = 0;
        public $bot = false;
        public $bot_model = 'n/a';
        private $nonce = null;
        

        public function __construct() {
            if (!class_exists('OC3AiLab_ChatBotUtils')) {
                require_once OC3AILAB_PATH . '/lib/helpers/ChatBotUtils.php';
            }
            $this->load_model('ChatBotModel');
            $this->log_conversation = get_option( 'oc3ailab_log_conversation', 0 ) > 0;
            
                if (!class_exists('OC3AiLab_ChatBotLogModel')) {
                    require_once OC3AILAB_PATH . '/lib/models/ChatBotLogModel.php';
                }
                $this->log_model = new OC3AiLab_ChatBotLogModel();
            
            $this->global_bot_enabled = get_option( 'oc3ailab_global_bot_enabled' );
            add_shortcode( 'oc3ailab_chatbot', array( $this, 'chatShortcode' ) );
            add_action( 'rest_api_init', array( $this, 'restApiInit' ) );
            add_action( 'wp_enqueue_scripts', array( $this, 'registerScripts' ), 20 );
            add_action( 'wp_enqueue_scripts', array( $this, 'registerStyles' ) );
            
            if (  $this->global_bot_enabled ) {
			$this->enqueueScripts();
			add_action( 'wp_footer', array( $this, 'injectChatBot' ) );
		}
		

        }
        


        public function registerScripts(){
            wp_enqueue_script('jquery');
            wp_enqueue_script(
		    'oc3ailab',
		    OC3AILAB_URL . '/views/frontend/resources/js/chatbot.js',
		    array('jquery'),
		    '1.7.3.19',
		    false
		);

		$chat_persistent = (int) get_option( 'oc3ailab_chat_persistent', 0 );

		wp_localize_script(
		    'oc3ailab',
		    'oc3ailab_settings',
		    array(
			'chat_persistent' => $chat_persistent,  // 0 or 1
		    )
		);

            wp_enqueue_script( 'oc3ailab2', OC3AILAB_URL . '/views/frontend/resources/js/markdown-it.min.js',  array( 'jquery' ), '1.7.3.11', false ); 
            wp_enqueue_script( 'oc3ailab3', OC3AILAB_URL . '/views/frontend/resources/js/purify.min.js',  array( 'jquery' ), '1.7.3.11', false ); 
            $new_script = apply_filters( 'oc3ailab_chatbot_enqueue_script',['include' => false,'handle'=>'','src'=>'','deps'=>[],'ver'=>false,'args'=>[]] );
            if(is_array($new_script) && isset($new_script['include']) && $new_script['include']){
              wp_enqueue_script( $new_script['handle'], $new_script['src'],  $new_script['deps'], $new_script['ver'], $new_script['args'] );
            }
        }
        
        
        public function registerStyles(){
            wp_enqueue_style(
                    'oc3ailab',
                    OC3AILAB_URL . '/views/frontend/resources/css/chatbot.css',
                    array(),
                    '1.7.1'
            );
            wp_register_style(
                    'oc3ailab-custom-css',
                    OC3AILAB_URL . '/views/frontend/resources/css/custom.css',
                    array(),
                    '1.0.2'
            );
            $new_style = apply_filters( 'oc3ailab_chatbot_enqueue_style',['include' => false,'handle'=>'','src'=>'','deps'=>[],'ver'=>false,'media'=>'all'] );
            if(is_array($new_style) && isset($new_style['include']) && $new_style['include']){
                wp_enqueue_style(
                    $new_style['handle'],
                    $new_style['src'],
                    $new_style['deps'],
                    $new_style['ver'],
                    $new_style['media']    
                );
            }
        }

        public function injectChatBot(){
            
        }
        public function enqueueScripts(){
            
        }
        
        function helperGetUserData() {
		$user = wp_get_current_user();
		if ( empty( $user ) || empty( $user->ID ) ) {
			return null;
		}
		$placeholders = array(
			'FIRST_NAME' => get_user_meta( $user->ID, 'first_name', true ),
			'LAST_NAME' => get_user_meta( $user->ID, 'last_name', true ),
			'USER_LOGIN' => isset( $user ) && isset($user->data) && isset( $user->data->user_login ) ? 
				$user->data->user_login : null,
			'DISPLAY_NAME' => isset( $user ) && isset( $user->data ) && isset( $user->data->display_name ) ?
				$user->data->display_name : null,
			'AVATAR_URL' => get_avatar_url( get_current_user_id() ),
		);
		return $placeholders;
	}
        
        function helperGetSessionId() {
		if ( isset( $_COOKIE['oc3ailab_session_id'] ) ) {
			return sanitize_text_field(wp_unslash($_COOKIE['oc3ailab_session_id']));
		}
		return "N/A";
	}
        
        public function getFrontParams( $bot_attributes ) {
		$front_params = [
			'bot_id' => $bot_attributes['id'],
			'custom_id' => $bot_attributes['custom'],
			'user_data' => $this->helperGetUserData(),
			'session_id' => $this->helperGetSessionId(),
			'rest_nonce' => $this->getNonce(),
			'context_id' => get_the_ID(),
			'plugin_url' => OC3AILAB_URL,
			'rest_url' => untrailingslashit( get_rest_url().$this->namespace.$this->bot_url ),
                        'rest_base_url' => untrailingslashit( get_rest_url() ),
		];
                if(is_object($this->bot) && isset($this->bot->id) && $this->bot->id > 0){
                    $chat_bot_options = $this->bot;
                    $chat_bot_options->bot_options = $this->prefixizeOptions($chat_bot_options->bot_options);
                }else{
                    $chat_bot_options = $this->model->getChatBotSettings($bot_attributes['id']);
                }
                $chat_bot_styles = $this->model->getChatBotSettings('default');//because we have only one page for styles [oc3alprogress]
                if(is_object($chat_bot_styles) && isset($chat_bot_styles->bot_options) && is_array($chat_bot_styles->bot_options) && count($chat_bot_styles->bot_options) > 0){
                    //some default parameters is not propagated if they are absent in options of current bot
                    if(isset($chat_bot_styles->bot_options['use_rag'])){
                        unset($chat_bot_styles->bot_options['use_rag']);
                    }
                    if(isset($chat_bot_styles->bot_options['rag_index'])){
                        unset($chat_bot_styles->bot_options['rag_index']);
                    }
                    if(isset($chat_bot_styles->bot_options['rag_keywords'])){
                        unset($chat_bot_styles->bot_options['rag_keywords']);
                    }
                }
                $default_bot_styles = OC3AiLab_ChatBotUtils::getChatBotDefaultStyles();
                if(!is_object($chat_bot_styles) || !isset($chat_bot_styles->id) || $chat_bot_styles->id <= 0 ){
                    $chat_bot_styles = $default_bot_styles;
                }else{
                    $chat_bot_styles = $this->mergeOptions($this->prefixizeOptions($chat_bot_styles->bot_options), $default_bot_styles);
                }
                $res = $this->mergeOptions($chat_bot_options->bot_options,$chat_bot_styles); //array_merge($front_params,$chat_bot_options->bot_options,$chat_bot_styles);
		$res = array_merge($res,$front_params);
                return $res;
	}
        
        public function prefixizeOptions($chat_bot_options=[]){
            $new = [];
            foreach($chat_bot_options as $idx=>$val){
                $new[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.$idx] = $val;
            }
            return $new;
        }
        
        public function mergeOptions($opts1,$opts2){
            $donottouched = [];
            foreach($opts2 as $key=>$value){
                if(!array_key_exists($key, $opts1)){
                    $donottouched[$key] = $value;
                }
            }
            $new = array_merge($donottouched, $opts1);
            return $new;
        }
        
        public function getBotInfo( $bot_id ){// id of bot which starts from default is for default modes 
            //++++++++++ need to get info from database
            //$default_provider = get_option(OC3AILAB_PREFIX_LOW . 'chat_bot_provider','default');
            $bot = $this->getBotByHash($bot_id);
            $provider = $this->getBotProvider($bot);
            if($provider !== 'default'){//deprecated
                $bot_mode = sanitize_text_field($provider);
            }else{
                $bot_mode = 'classic';
            }
            //TO-DO 'view' => 'default',  'custom' => 0 custom related with view
            //TO-DO 'botmode' => $bot_mode, related with provider
            return apply_filters('oc3ailab_get_bot_info',['botmode' => $bot_mode, 
                    'provider' => $provider,
                    'view' => 'default', 
                    'id' => $bot_id, 
                    'custom' => 0,'text_input_max_length'=>1350,'stream' => false],$bot);
        }
        
        public function chatShortcode($atts){
            $atts = empty( $atts ) ? [] : $atts;
            $atts = apply_filters( 'oc3ailab_chatbot_params', $atts );
            $attr_bot_id = isset($atts['bot_id'])?$atts['bot_id']:'';
            $configured_bot_id = get_option(OC3AILAB_PREFIX_LOW . 'chat_bot_provider', 'default');//[oc3alprogress]
            if($attr_bot_id == ''){
                $bot_id = $configured_bot_id;
                
            }else{
                $bot_id = $attr_bot_id;
            }
            $resolved_bot = $this->getBotInfo( $bot_id );
            
            if ( isset( $resolved_bot['error'] ) ) {
              return $resolved_bot['error'];
            }
            $data_parameters = $this->getFrontParams($resolved_bot);
            $user_id = get_current_user_id();
            $content = '';
            $check_res = OC3AiLab_AccessRegistry::checkChatbotAccess($user_id, $data_parameters);
            if(!$check_res){
                return $content;
            }
            
            $data_par = htmlspecialchars( wp_json_encode( $data_parameters ), ENT_QUOTES, 'UTF-8' );
            $chat_id = $this->getChatId($bot_id);
            $data_parameters['chat_id'] = sanitize_text_field($chat_id);    
            $data_parameters['bot_id'] = !isset($data_parameters['bot_id'])?$bot_id:$data_parameters['bot_id'];
            $data_parameters['view_mode'] = $this->getViewMode($atts);
            $data_parameters['hide_close'] = isset($atts['hideclose']) && $atts['hideclose'] == 1?1:0;
            $view = $this->getView($resolved_bot, $atts);
            switch($resolved_bot['provider']){
                case 'chatgpt':
                        $data_parameters['bot_view'] = 1;

                    break;
                case 'assistant':
                            $data_parameters['bot_view'] = 2;
                            if (!class_exists('OC3AiLab_ChatBotConversationModel')) {
                                $classmodel_path = OC3AILAB_PATH . "/lib/models/ChatBotConversationModel.php";
                                include_once $classmodel_path;
                            }

                            break;  
                case 'xai' :
                            $data_parameters['bot_view'] = 3;
                            
                            break;
                default://When custom provider
                    
                            $data_parameters['bot_view'] = 10000;
                            $content =  apply_filters( 'oc3ailab_chatbot_render_view','', $data_par,$data_parameters, $resolved_bot['provider'] );
                            return $content;

                            
            }
                if($view !== 'default'){
                    $content = $this->showView($view, $data_par, $data_parameters);
                }else{
                    $content = $this->showClassicChatGPTDefaultHistory($data_par,$data_parameters);
                }
		return $content;

        }
        
        public function getViewMode($atts){

           if(is_array($atts) && isset($atts['view_mode'])){
               if($atts['view_mode'] == 'fullscreen1'){
                   return 1;
               }
           }
           return 0;
        }
        
        public function getView($resolved_bot,$atts){//returns name of view class

           if(is_array($atts) && isset($atts['view'])){//this allows only to use other views when passing attributes via shortcode
               
               $file_suffix = sanitize_text_field($atts['view']);
               $view_file =  OC3AILAB_PATH . "/views/frontend/chatbot/ChatBot".ucfirst($file_suffix)."View.php";
               if(file_exists($view_file)){//own views have priority  inside /views/frontend/chatbot
                   return ucfirst($file_suffix);
               }else{//allow plugins to add own views
                   return $file_suffix;
               }
               
           }
           
           if(is_array($resolved_bot) && isset($resolved_bot['view'])){
            //this allows other code to render own view
               $file_suffix = sanitize_text_field($resolved_bot['view']);
                   return $file_suffix;
           }
           //finnaly we try to return default view
           return 'default'; 
        }
        
        public function getChatId($chatbot_hash = '') {
            $exclude_chatid_onshortcode = (int)get_option('oc3ailab_exclude_chatid_onshortcode',0);
            if($exclude_chatid_onshortcode == 1){
                $chat_id_key = 'oc3ailab_chatid_'.$chatbot_hash;
                if (isset($_COOKIE) && is_array($_COOKIE) && isset($_COOKIE[$chat_id_key]) && strlen(sanitize_text_field(wp_unslash($_COOKIE[$chat_id_key]))) == 20 ) {
                    return sanitize_text_field(wp_unslash($_COOKIE[$chat_id_key]));
                }
                return '';
            }
            
            if (!class_exists('OC3AiLab_ChatBotConversationModel')) {
                $classmodel_path = OC3AILAB_PATH . "/lib/models/ChatBotConversationModel.php";
                include_once $classmodel_path;
            }
            $chb_model = new OC3AiLab_ChatBotConversationModel();
            $create_new_chat = false;
            $exptime = 0;//time() + $this->chat_session_expired;
            $cdom = COOKIE_DOMAIN?COOKIE_DOMAIN:'';
            $cpath = COOKIEPATH?COOKIEPATH:'/'; 
            if (isset($_COOKIE) && is_array($_COOKIE) && isset($_COOKIE['oc3ailab_bothash']) && strlen(sanitize_text_field(wp_unslash($_COOKIE['oc3ailab_bothash']))) > 0) {
                $cookie_b_h = sanitize_text_field(wp_unslash($_COOKIE['oc3ailab_bothash']));
                if($chatbot_hash != $cookie_b_h){
                    $create_new_chat = true;
                    if(!headers_sent())
                    {
                        setcookie('oc3ailab_bothash', $chatbot_hash, $exptime, $cpath, $cdom);
                    }
                }
            }else{
                $create_new_chat = true;
                if(!headers_sent())
                {
                    setcookie('oc3ailab_bothash', $chatbot_hash, $exptime, $cpath, $cdom);
                }
            }
            $chat_id = '';
            if (isset($_COOKIE) && is_array($_COOKIE) && isset($_COOKIE['oc3ailab_chatid']) && strlen(sanitize_text_field(wp_unslash($_COOKIE['oc3ailab_chatid']))) == 20 && !$create_new_chat) {
                $chat_id = sanitize_text_field(wp_unslash($_COOKIE['oc3ailab_chatid']));
            } else {
                    $chat_id = $chb_model->createChat('', ['chat_status' => 'none'], 'user', $this->chat_session_expired);
                    $this->createLog('',['chat_status' => 'none'], 'user' ,$chatbot_hash ,$chat_id);
                    if(!headers_sent())
                    {       
                        setcookie('oc3ailab_chatid', $chat_id, $exptime, $cpath,$cdom);
                    }
            }
            return $chat_id;
        }
                
        public function showClassicChatGPTDefaultHistory($data_par,$data_parameters){
            if (!class_exists('OC3AiLab_ChatBotClassicView')) {
                                $classview_path = OC3AILAB_PATH . "/views/frontend/chatbot/ChatBotClassicHistoryView.php";
                                include_once $classview_path;
                            }
                            $this->view = new OC3AiLab_ChatBotClassicHistoryView();
                return    $this->view->render($data_par,$data_parameters);
        }
        
        public function showView($view,$data_par,$data_parameters){
            
            $internal_class_found = false;
            $view_class = 'OC3AiLab_ChatBot'.$view.'View';
            if (!class_exists($view_class)) {
                    $classview_path = OC3AILAB_PATH . "/views/frontend/chatbot/ChatBot".$view."View.php";
                    if(file_exists($classview_path)){
                        include_once $classview_path;
                        $internal_class_found = true;
                    }
                }
                
            if($internal_class_found){    
                $this->view = new $view_class();
                return    $this->view->render($data_par,$data_parameters);
            }
            //we allow external code to add and render custom view for standard providers
            //To avoid conflicts must  follow conventions in format of $view which must start with custom_pluginName_viewName
            return  apply_filters( 'oc3ailab_chat_render_view','', $view, $data_par, $data_parameters );
            
        }
        
        function getNonce() {

		if ( isset( $this->nonce ) ) {
			return $this->nonce;
		}
		$this->nonce = wp_create_nonce( 'wp_rest' );
		return $this->nonce;
	}
       
        


        
        public function restApiInit() {
            // 
            register_rest_route( 
                $this->namespace, 
                $this->bot_url, 
                array(
                    'methods'             => 'POST',
                    'callback'            => [ $this, 'restChat' ],
                    'permission_callback' => array( $this, 'checkRestNonce' ),
                ) 
            );

            if ( (int) get_option('oc3ailab_exclude_chatid_onshortcode', 0) === 1 ) {
                
                register_rest_route($this->namespace, '/chat/start', [
                    'methods'  => 'POST',
                    'permission_callback' => function( WP_REST_Request $req ) {
                      // Same-origin guard
                      $site_host = wp_parse_url(site_url(), PHP_URL_HOST);
                      $origin = $req->get_header('origin') ?: $req->get_header('referer');
                      if ($origin) {
                        $origin_host = wp_parse_url($origin, PHP_URL_HOST);
                        if (!$origin_host || !hash_equals($site_host, $origin_host)) {
                          return new WP_Error('forbidden', 'Cross-site not allowed', ['status' => 403]);
                        }
                      }

                      // Path A: logged-in with REST nonce → skip HMAC
                      $wp_nonce = $req->get_header('x-wp-nonce');
                      if ( is_user_logged_in() && $wp_nonce && wp_verify_nonce($wp_nonce, 'wp_rest') ) {
                        return true;
                      }

                      // Path B: anonymous → require HMAC (ts/sig)
                      $p        = $req->get_json_params();
                      $bot_hash = sanitize_text_field( wp_unslash( $p['bot_hash'] ?? '' ) );
                      $ts       = (int) ($p['ts'] ?? 0);
                      $sig      = sanitize_text_field( wp_unslash( $p['sig'] ?? '' ) );

                      if (!$bot_hash || !$ts || !$sig) {
                        return new WP_Error('forbidden', 'Missing HMAC parameters', ['status' => 403]);
                      }

                      $max_skew = 300;
                      if (abs(time() - $ts) > $max_skew) {
                        return new WP_Error('forbidden', 'Token expired', ['status' => 403]);
                      }
                      $expected = hash_hmac('sha256', $ts . '|' . $bot_hash, wp_salt('auth'));
                      if (!hash_equals($expected, $sig)) {
                        return new WP_Error('forbidden', 'Bad signature', ['status' => 403]);
                      }
                      return true;
                    },
                    'callback' => function( WP_REST_Request $request ) {
                      nocache_headers();
                      header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
                      header('Pragma: no-cache');
                      header('Vary: Cookie, Authorization');

                      $params   = $request->get_json_params();
                      $bot_hash = sanitize_text_field( wp_unslash( $params['bot_hash'] ?? '' ) );

                      if ( ! class_exists('OC3AiLab_ChatBotConversationModel') ) {
                        include_once OC3AILAB_PATH . '/lib/models/ChatBotConversationModel.php';
                      }
                      $chb_model = new OC3AiLab_ChatBotConversationModel();

                      $chat_id = $chb_model->createChat(
                        '',
                        ['chat_status' => 'none'],
                        'user',
                        $this->chat_session_expired
                      );

                      $this->createLog('', ['chat_status' => 'none'], 'user', $bot_hash, $chat_id);

                      return new WP_REST_Response(['chat_id' => $chat_id], 200);
                    },
                  ]);


                    
                // In restApiInit(), alongside /chat/start:
                register_rest_route($this->namespace, '/chat/token', [
                  'methods'  => 'GET',
                  'permission_callback' => function( WP_REST_Request $req ) {
                    // Same-origin check
                    $site_host = wp_parse_url(site_url(), PHP_URL_HOST);
                    $origin = $req->get_header('origin') ?: $req->get_header('referer');
                    if ($origin) {
                      $origin_host = wp_parse_url($origin, PHP_URL_HOST);
                      if (!$origin_host || !hash_equals($site_host, $origin_host)) {
                        return new WP_Error('forbidden', 'Cross-site not allowed', ['status' => 403]);
                      }
                    }
                    return true;
                  },
                  'callback' => function( WP_REST_Request $req ) {
                    nocache_headers();
                    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
                    header('Pragma: no-cache');
                    header('Vary: Cookie, Authorization');

                    $bot_hash = sanitize_text_field( $req->get_param('bot_hash') ?? '' );
                    if (!$bot_hash) {
                      return new WP_Error('bad_request', 'Missing bot_hash', ['status' => 400]);
                    }
                    $ts  = time();
                    $sig = hash_hmac('sha256', $ts . '|' . $bot_hash, wp_salt('auth'));
                    return new WP_REST_Response(['ts' => $ts, 'sig' => $sig], 200);
                  },
                ]);

            }

        }

        
        public function restChat($request){
            
            $params = $request->get_json_params();
            if(empty($params)){
            	$params = $request->get_body_params();
            }
            $filtered_params = $this->filterParameters($params);    
            $new_message = $filtered_params['message'];
            if ( !$this->basicsSecurityCheck( $filtered_params['bot_id'],  $new_message )) {
			return new WP_REST_Response( [ 
				'success' => false, 
				'message' => apply_filters( 'oc3ailab_exception', 'Sorry, your query has been rejected.' )
			], 403 );
            }

        $custom_pars = apply_filters( 'oc3ailab_chatbot_filter_request',[$new_message,  $filtered_params], $params);  
        $new_message2 = is_array($custom_pars) && count($custom_pars)>0? $custom_pars[0]:$new_message;
        $filtered_params2 = is_array($custom_pars) && count($custom_pars)>1 ? $custom_pars[1]:$filtered_params;
        
	try {
			
                $data = $this->chatSubmitRequest( $new_message2,  $filtered_params2);

                if (!empty($data['response_api_error'])) {
                    $status = isset($data['code']) ? (int) $data['code'] : 500;
                    $status = ($status >= 400 && $status <= 599) ? $status : 500;

                    return new WP_REST_Response([
                        'success' => false,
                        'message' => apply_filters('oc3ailab_exception', $data['reply']),
                    ], $status);
                }
                
		return new WP_REST_Response( [
				'success' => true,
				'reply' => $data['reply'],
				'images' => $data['images'],
				'usage' => $data['usage']
			], 200 );
		}
	catch ( Exception $e ) {
			$message = apply_filters( 'oc3ailab_exception', $e->getMessage() );
			return new WP_REST_Response( [ 
				'success' => false, 
				'message' => $message
			], 500 );
		}
        }
        
        public function filterParameters($params) {
            $filtered_pars = [];
            
            if (isset($params['messages']) && is_array($params['messages'])) {
                    $filtered_pars['messages'] = $this->filterMessages($params['messages']);

            }
            $filtered_pars['message'] = isset($params['message'])?sanitize_text_field(trim($params['message'])):'';
            $filtered_pars['bot_id'] = isset($params['bot_id'])?sanitize_text_field($params['bot_id']):$this->default_bot_id;
            
            return $filtered_pars;
        }

        public function filterMessages($messages) {

            foreach ($messages as $row) {
                if ($row['role'] == 'user') {
                    $filtered_messages[] = ['role' => 'user', 'content' => sanitize_text_field($row['content'])];
                } elseif ($row['role'] == 'assistant') {
                    $filtered_messages[] = ['role' => 'assistant', 'content' => sanitize_text_field($row['content'])];
                }
            }

            return $filtered_messages;
        }

        public function basicsSecurityCheck( $botId,  $new_message ) {
                $cur_time = time();
		if ( empty( $new_message ) ) {
                        
			//error_log("OC3 AI Lab: Message was empty. at timestamp:".$cur_time);
                        //error_log($botId);
			return false;
		}
		
		$length = strlen( $new_message );
		if ( $length < 1 || $length > ( 4096 * 16 ) ) {
			//error_log("OC3 AI Lab: Message was too short or too longat timestamp:".$cur_time);
			//error_log($botId);
		}
		return true;
	}
    
        

        
        
    public function chatSubmitRequest( $new_message,  $params = [] ) {
		try {

                        $bot_id = $params['bot_id'];
                        $resolved_bot = $this->getBotInfo( $bot_id );
                        $provider = $resolved_bot['provider'];
                        if ( isset( $resolved_bot['error'] ) ) {
                          //error_log( $resolved_bot['error']);
                          throw new Exception(  $resolved_bot['error'] );
                        }
                        $chatbotinfo = $this->getFrontParams($resolved_bot);
                        $user_id = get_current_user_id();
                        $check_res = OC3AiLab_AccessRegistry::checkChatbotAccess($user_id, $chatbotinfo);
                        if(!$check_res){
                            //error_log("Oc3ailab: Access denied.");
                            return [
				'reply' => 'Access denied.',
				'images' =>  null,
				'usage' => '',
                                'code' => 403
                            ];

                        }
                        
			if ( !$chatbotinfo ) {
				//error_log("Oc3ailab: No chatbot was found for this query.");
				return [
                                    'reply' => 'Oc3ailab: No chatbot was found for this query.',
                                    'images' =>  null,
                                    'usage' => '',
                                    'code' => 404
                                ];
			}

			
			$newParams = [];
                        $messages = [];
			foreach ( $chatbotinfo as $key => $value ) {
					$newParams[$key] = $value;
			}
			foreach ( $params as $key => $value ) {
                                if(isset($params['messages']) && is_array($params['messages'])){
                                    $messages = $params['messages'];
                                    continue;
                                }
					$newParams[$key] = $value;
			}

                        switch($provider){
                            case 'chatgpt':
                                $reply =  $this->classicChatGpt2Request($messages, $newParams,$bot_id,$new_message);
                                break;
                            case 'assistant':
                                $reply =  apply_filters( 'oc3ailab_chat_submit_standard_request',['msg'=>'','code'=>200,'result'=>200,'unprocessed' => true],  $messages, $newParams, $bot_id, $provider, $new_message );
                                
                                //
                                
                                break;
                            case 'xai':
                                $reply =  $this->xaiRequest($messages, $newParams, $bot_id, $new_message);
                                break;
                            default:
                                //$reply =  $this->classicChatGpt2Request($messages, $newParams,$bot_id);
                                $reply = apply_filters( 'oc3ailab_chat_submit_request',['msg'=>'','code'=>200,'result'=>200],  $messages, $newParams, $bot_id, $provider,$new_message );
                        }
			$rawText = $reply['msg'];

			$restRes = [
				'reply' => $rawText,
				'images' =>  null,
				'usage' => '',
                                'code' => $reply['code']
			];

			
                        if (!empty($reply['response_api_error'])) {
                            $restRes['response_api_error'] = true;
                        }

			return $restRes;

		}
		catch ( Exception $e ) {
			$message = $e->getMessage() ;
			throw $e;
			
		}
	}
        
        
        

        public function classicChatGpt2Request($inputmessages, $params, $bot_id, $new_message) {

            if (!class_exists('OC3AiLab_AiRequest')) {
                require_once OC3AILAB_PATH . '/lib/helpers/AiRequest.php';
            }
            $data = [];
            $model = '';
            if (isset($params['model']) && strlen($params['model']) > 0) {
                $model = sanitize_text_field($params['model']);
            } elseif (isset($params['oc3ailab_chatbot_opt_model']) && strlen($params['oc3ailab_chatbot_opt_model']) > 0) {
                $model = sanitize_text_field($params['oc3ailab_chatbot_opt_model']);
            } elseif (isset($params['oc3ailab_chatbot_opt_chat_model']) && strlen($params['oc3ailab_chatbot_opt_chat_model']) > 0) {
                $model = sanitize_text_field($params['oc3ailab_chatbot_opt_chat_model']);
            } else {
                $model = 'gpt-4o';
            }
            $data['model'] = $model;
            if (!class_exists('OC3AiLab_OpenAi')) {
                            require_once OC3AILAB_PATH . '/lib/classes/OpenAi.php';
                        }
            $open_ai = new OC3AiLab_OpenAi();
            $if_new_model = $open_ai->checkNewModel($data['model']);
            
            $system = '';
            if (isset($params['context']) && strlen($params['context']) > 0) {
                $system = sanitize_text_field($params['context']);
            } elseif (isset($params['oc3ailab_chatbot_opt_context']) && strlen($params['oc3ailab_chatbot_opt_context']) > 0) {
                $system = sanitize_text_field($params['oc3ailab_chatbot_opt_context']);
            } else {
                $system = '';
            }
            $data['system'] = $system;
            $max_tokens = 1024;
            if (isset($params['max_tokens']) && is_numeric($params['max_tokens'])) {
                $max_tokens = (int) $params['max_tokens'];
            } elseif (isset($params['oc3ailab_chatbot_opt_max_tokens']) && is_numeric($params['oc3ailab_chatbot_opt_max_tokens'])) {
                $max_tokens = (int) $params['oc3ailab_chatbot_opt_max_tokens'];
            }
            $data['max_tokens'] = $max_tokens;

            $temperature = 0.7;
            if (isset($params['chat_temperature']) && is_numeric($params['chat_temperature'])) {
                $temperature = floatval($params['chat_temperature']);
            } elseif (isset($params['oc3ailab_chatbot_opt_chat_temperature']) && is_numeric($params['oc3ailab_chatbot_opt_chat_temperature'])) {
                $temperature = floatval($params['oc3ailab_chatbot_opt_chat_temperature']);
            }
            $data['temperature'] = $temperature;

            $top_p = 1;
            if (isset($params['chat_top_p']) && is_numeric($params['chat_top_p'])) {
                $top_p = floatval($params['chat_top_p']);
            } elseif (isset($params['oc3ailab_chatbot_opt_chat_top_p']) && is_numeric($params['oc3ailab_chatbot_opt_chat_top_p'])) {
                $top_p = floatval($params['oc3ailab_chatbot_opt_chat_top_p']);
            }
            $data['top_p'] = $top_p;

            $presence_penalty = 0;
            if (isset($params['presence_penalty']) && is_numeric($params['presence_penalty'])) {
                $presence_penalty = floatval($params['presence_penalty']);
            } elseif (isset($params['oc3ailab_chatbot_opt_presence_penalty']) && is_numeric($params['oc3ailab_chatbot_opt_presence_penalty'])) {
                $presence_penalty = floatval($params['oc3ailab_chatbot_opt_presence_penalty']);
            }
            $data['presence_penalty'] = $presence_penalty;

            $frequency_penalty = 0;
            if (isset($params['frequency_penalty']) && is_numeric($params['frequency_penalty'])) {
                $frequency_penalty = floatval($params['frequency_penalty']);
            } elseif (isset($params['oc3ailab_chatbot_opt_frequency_penalty']) && is_numeric($params['oc3ailab_chatbot_opt_frequency_penalty'])) {
                $frequency_penalty = floatval($params['oc3ailab_chatbot_opt_frequency_penalty']);
            }
            $data['frequency_penalty'] = $frequency_penalty;

            $messages = [];
            
            if($if_new_model){
                foreach ($inputmessages as $row) {
                    if ($row['role'] == 'user') {
                        if(strlen($data['system']) > 0){
                                $messages[] = ['role' => 'user', 'content' => $data['system'].'. '. sanitize_text_field($row['content'])];
                            }else{
                                $messages[] = ['role' => 'user', 'content' => sanitize_text_field($row['content'])];
                            }
                    } elseif ($row['role'] == 'assistant') {
                        $messages[] = ['role' => 'assistant', 'content' => sanitize_text_field($row['content'])];
                    }
                }
                unset($data['system']);
                
            }else{
                foreach ($inputmessages as $row) {
                    if ($row['role'] == 'user') {

                        $messages[] = ['role' => 'user', 'content' => sanitize_text_field($row['content'])];

                    } elseif ($row['role'] == 'assistant') {
                        $messages[] = ['role' => 'assistant', 'content' => sanitize_text_field($row['content'])];
                    }
                }
            }
            
            if (!class_exists('OC3AiLab_RagUtils')) {
                require_once OC3AILAB_PATH . '/lib/helpers/RagUtils.php';
            }
            $r = ['result' => 0, 'msg' => '', 'code' => 0];
            
            if (OC3AiLab_RagUtils::checkRagCanBeUsed($params)) {
                $use_rag = false;
                if (isset($params['oc3ailab_chatbot_opt_use_rag']) && $params['oc3ailab_chatbot_opt_use_rag'] == 1 && isset($params['oc3ailab_chatbot_opt_rag_index'])) {
                    $rag_provider = sanitize_text_field($params['oc3ailab_chatbot_opt_rag_index']);
                    $use_rag = true;
                    
                    $search_content_success = false;
                    $oc3ailab_config_embedding_break_not_found = (int) get_option(OC3AILAB_PREFIX_LOW . 'config_embedding_break_not_found', 0);
                    $oc3ailab_config_embedding_context_not_found_msg = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_embedding_context_not_found_msg', ''));

                    $pinecone_api_key = get_option('oc3ailab_pinecone_key', '');
                    $oc3ailab_config_pinecone_index = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_index', ''));
                    $namespace = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_namespace', ''));
                    $config_pinecone_topk = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_topk', 2));
                    $config_pinecone_confidence = (int) (get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_confidence', 50));
                    $config_pinecone_namespace = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_namespace', ''));
                    $emb_new_msg = $new_message;
                    $rag_keywords = sanitize_text_field($params['oc3ailab_chatbot_opt_rag_keywords']);
                    if(strlen($rag_keywords) > 0){
                        $emb_new_msg =  $new_message.' '.$rag_keywords;
                    }
                    $embedded_res = OC3AiLab_RagUtils::makeEmbedingCall($emb_new_msg);
                    if (isset($embedded_res['status']) && $embedded_res['status'] == 200) {
                        $embedded_question = $embedded_res['embedding'];
                        if (!empty($embedded_question)) {

                            $headers = array(
                                'Content-Type' => 'application/json',
                                'Api-Key' => $pinecone_api_key
                            );
                            $pinecone_body = array(
                                'vector' => $embedded_question,
                                'topK' => $config_pinecone_topk
                            );
                            if (isset($config_pinecone_namespace) && strlen($config_pinecone_namespace) > 0) {
                                $pinecone_body['namespace'] = $namespace;
                            }
                            $response = wp_remote_post('https://' . $oc3ailab_config_pinecone_index . '/query', array(
                                'headers' => $headers,
                                'body' => wp_json_encode($pinecone_body)
                            ));

                            $context = '';
                            $log_result = [];
                            if (is_wp_error($response)) {
                                $log_result['data'] = esc_html($response->get_error_message());
                            } else {
                                $body_content = wp_remote_retrieve_body($response);
                                $body = json_decode($response['body'], true);
                                if (is_array($body)) {
                                    if (isset($body['matches']) && is_array($body['matches']) && count($body['matches'])) {
                                        $this->load_model('ChunksModel');
                                        $model = $this->model;

                                        foreach ($body['matches'] as $match) {
                                            if ($match['score'] >= $config_pinecone_confidence / 100) {


                                                $chunk = $model->getChunkById($match['id']);
                                                if (is_object($chunk) && isset($chunk->chunk_content)) {
                                                    $context .= empty($context) ? $chunk->chunk_content : "\n" . $chunk->chunk_content;
                                                    $search_content_success = true;
                                                }
                                            }
                                        }
                                        $log_result['data'] = $context;
                                        $log_result['status'] = 'success';
                                    } else {
                                        $log_result['status'] = 'empty';
                                    }
                                } else {
                                    $log_result['status'] = 'empty';
                                }
                            }
                        }
                    }
                    
                    if ($search_content_success) {
                        
                        if($if_new_model){
                            $system = get_option('oc3ailab_config_pinecone_system_message', esc_html__('Answer the question based on the context below', 'oc3-ai-lab'));
                            $data['messages'] = [['role' => 'user', 'content' => sanitize_text_field($system." Context:" . $context . "\n\n---\n\n Question:" . $new_message)]];
                        }else{
                            $data['system'] = get_option('oc3ailab_config_pinecone_system_message', esc_html__('Answer the question based on the context below', 'oc3-ai-lab'));
                            $data['messages'] = [['role' => 'user', 'content' => sanitize_text_field("Context:" . $context . "\n\n---\n\n Question:" . $new_message)]];
                        }
                        
                    } elseif ($oc3ailab_config_embedding_break_not_found != 1) {

                        $data['messages'] = $messages;
                    }
                } else {

                    $data['messages'] = $messages;
                }

                if ($use_rag && !$search_content_success && $oc3ailab_config_embedding_break_not_found == 1) {
                    $r['result'] = 200;
                    $r['code'] = 200;
                    if (strlen($oc3ailab_config_embedding_context_not_found_msg) > 0) {
                        $r['msg'] = esc_html($oc3ailab_config_embedding_context_not_found_msg);
                    } else {
                        $r['msg'] = esc_html__('Content not found', 'oc3-ai-lab');
                    }
                    return $r;
                }
            }else{
                $data['messages'] = $messages;
            }
            $res = OC3AiLab_AiRequest::sendChatGptCompletion($data);
            if ($res[0] == 1) {
                $response = json_decode($res[1]);
                if (OC3AiLab_AiRequest::testChatGptResponse($response)) {
                    $msg = OC3AiLab_AiRequest::getChatGptResponseEditMessage($response);
                    $oc3ailab_use_usage = get_option('oc3ailab_use_usage', 0);
                    if($oc3ailab_use_usage){
                        $usage = OC3AiLab_AiRequest::getUsage($response);
                        if (!class_exists('OC3AiLab_UsageUtils')) {
                            $pp = OC3AILAB_PATH . '/lib/helpers/UsageUtils.php';
                            include_once $pp;

                        }
                        $user_id = get_current_user_id();
                        $this->load_model('ChatBotModel');
                        $model = $this->model;
                        $bot = $model->getChatBotSettings($bot_id);
                        if(is_object($bot) && isset($bot->id) && $bot->id > 0){
                            OC3AiLab_UsageUtils::recordUsage($data['model'], $user_id, 1, $bot->id, $usage[0] , $usage[1]);
                        }
                    }
                    $r['result'] = 200;
                    $r['msg'] = wp_kses($msg, OC3AiLab_Utils::getInstructionAllowedTags());
                    //$data['messages'][] = ['role'=>'assistant','content'=>$r['msg']];
                    $chat_id = $this->getChatId($bot_id);
                    $options = ['typeof_message' => 2];
                    $dt = $this->prepareLogData($r['msg'], $options, 'assistant', $bot_id, $chat_id);
                    $dt['messages'] = $data['messages'];
                    $dt['messages'][] = ['role' => 'assistant', 'content' => $r['msg']];
                    $this->log_model->updateLogRecordByChatId($chat_id, $dt, 1);
                    $r['code'] = 200;
                    return $r;
                }
            } else {
                if (is_array($res) && count($res) > 0 && is_string($res[1])) {
                    $response = $res[1];
                } else {
                    $response = is_array($res) && count($res) > 0 && is_array($res[1]) && count($res[1]) > 0 ? esc_html__('Error', 'oc3-ai-lab') . ' ' . $res[1][0] . ' ' . $res[1][1] : esc_html__('Unknown error', 'oc3-ai-lab');
                }
                $r['result'] = 404;
                $r['msg'] = wp_kses($response, OC3AiLab_Utils::getInstructionAllowedTags());
            }
            if (isset($response->error) && isset($response->error->message)) {
                $r['result'] = 404;
                $r['msg'] = wp_kses($response->error->message, OC3AiLab_Utils::getInstructionAllowedTags());
            }

            return $r;
        }

        public function xaiRequest($inputmessages, $params, $bot_id, $new_message) {

            
            $data = [];
            $model = '';
            if (isset($params['model_xai']) && strlen($params['model_xai']) > 0) {
                $model = sanitize_text_field($params['model_xai']);
            } elseif (isset($params['oc3ailab_chatbot_opt_model_xai']) && strlen($params['oc3ailab_chatbot_opt_model_xai']) > 0) {
                $model = sanitize_text_field($params['oc3ailab_chatbot_opt_model_xai']);
            } elseif (isset($params['oc3ailab_chatbot_opt_chat_model_xai']) && strlen($params['oc3ailab_chatbot_opt_chat_model_xai']) > 0) {
                $model = sanitize_text_field($params['oc3ailab_chatbot_opt_chat_model_xai']);
            } else {
                $model = OC3AiLab_Utils::getDefaultXaiModel();
            }
            $data['model'] = $model;
            
            $system = '';
            if (isset($params['context']) && strlen($params['context']) > 0) {
                $system = sanitize_text_field($params['context']);
            } elseif (isset($params['oc3ailab_chatbot_opt_context']) && strlen($params['oc3ailab_chatbot_opt_context']) > 0) {
                $system = sanitize_text_field($params['oc3ailab_chatbot_opt_context']);
            } else {
                $system = '';
            }
            $data['system'] = $system;
            $max_tokens = 1024;
            if (isset($params['max_tokens_xai']) && is_numeric($params['max_tokens_xai'])) {
                $max_tokens = (int) $params['max_tokens_xai'];
            } elseif (isset($params['oc3ailab_chatbot_opt_max_tokens_xai']) && is_numeric($params['oc3ailab_chatbot_opt_max_tokens_xai'])) {
                $max_tokens = (int) $params['oc3ailab_chatbot_opt_max_tokens_xai'];
            }
            $data['max_tokens'] = $max_tokens;

            $temperature = 0.7;
            if (isset($params['chat_temperature_xai']) && is_numeric($params['chat_temperature_xai'])) {
                $temperature = floatval($params['chat_temperature_xai']);
            } elseif (isset($params['oc3ailab_chatbot_opt_chat_temperature_xai']) && is_numeric($params['oc3ailab_chatbot_opt_chat_temperature_xai'])) {
                $temperature = floatval($params['oc3ailab_chatbot_opt_chat_temperature_xai']);
            }
            $data['temperature'] = $temperature;

            

            
            
            $messages = [];
            

            foreach ($inputmessages as $row) {
                    if ($row['role'] == 'user') {

                        $messages[] = ['role' => 'user', 'content' => sanitize_text_field($row['content'])];

                    } elseif ($row['role'] == 'assistant') {
                        $messages[] = ['role' => 'assistant', 'content' => sanitize_text_field($row['content'])];
                    }
            }

            
            if (!class_exists('OC3AiLab_RagUtils')) {
                require_once OC3AILAB_PATH . '/lib/helpers/RagUtils.php';
            }
            $r = ['result' => 0, 'msg' => '', 'code' => 0];
            
            if (OC3AiLab_RagUtils::checkRagCanBeUsed($params)) {
                $use_rag = false;
                if (isset($params['oc3ailab_chatbot_opt_use_rag']) && $params['oc3ailab_chatbot_opt_use_rag'] == 1 && isset($params['oc3ailab_chatbot_opt_rag_index'])) {
                    $rag_provider = sanitize_text_field($params['oc3ailab_chatbot_opt_rag_index']);
                    $use_rag = true;
                    $search_content_success = false;
                    $oc3ailab_config_embedding_break_not_found = (int) get_option(OC3AILAB_PREFIX_LOW . 'config_embedding_break_not_found', 0);
                    $oc3ailab_config_embedding_context_not_found_msg = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_embedding_context_not_found_msg', ''));

                    $pinecone_api_key = get_option('oc3ailab_pinecone_key', '');
                    $oc3ailab_config_pinecone_index = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_index', ''));
                    $namespace = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_namespace', ''));
                    $config_pinecone_topk = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_topk', 2));
                    $config_pinecone_confidence = (int) (get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_confidence', 50));
                    $config_pinecone_namespace = sanitize_text_field(get_option(OC3AILAB_PREFIX_LOW . 'config_pinecone_namespace', ''));
                    $emb_new_msg = $new_message;
                    $rag_keywords = sanitize_text_field($params['oc3ailab_chatbot_opt_rag_keywords']);
                    if(strlen($rag_keywords) > 0){
                        $emb_new_msg =  $new_message.' '.$rag_keywords;
                    }
                    $embedded_res = OC3AiLab_RagUtils::makeEmbedingCall($emb_new_msg);
                    if (isset($embedded_res['status']) && $embedded_res['status'] == 200) {
                        $embedded_question = $embedded_res['embedding'];
                        if (!empty($embedded_question)) {

                            $headers = array(
                                'Content-Type' => 'application/json',
                                'Api-Key' => $pinecone_api_key
                            );
                            $pinecone_body = array(
                                'vector' => $embedded_question,
                                'topK' => $config_pinecone_topk
                            );
                            if (isset($config_pinecone_namespace) && strlen($config_pinecone_namespace) > 0) {
                                $pinecone_body['namespace'] = $namespace;
                            }
                            $response = wp_remote_post('https://' . $oc3ailab_config_pinecone_index . '/query', array(
                                'headers' => $headers,
                                'body' => wp_json_encode($pinecone_body)
                            ));

                            $context = '';
                            $log_result = [];
                            if (is_wp_error($response)) {
                                $log_result['data'] = esc_html($response->get_error_message());
                            } else {
                                $body_content = wp_remote_retrieve_body($response);
                                $body = json_decode($response['body'], true);
                                if (is_array($body)) {
                                    if (isset($body['matches']) && is_array($body['matches']) && count($body['matches'])) {
                                        $this->load_model('ChunksModel');
                                        $model = $this->model;

                                        foreach ($body['matches'] as $match) {
                                            if ($match['score'] >= $config_pinecone_confidence / 100) {


                                                $chunk = $model->getChunkById($match['id']);
                                                if (is_object($chunk) && isset($chunk->chunk_content)) {
                                                    $context .= empty($context) ? $chunk->chunk_content : "\n" . $chunk->chunk_content;
                                                    $search_content_success = true;
                                                }
                                            }
                                        }
                                        $log_result['data'] = $context;
                                        $log_result['status'] = 'success';
                                    } else {
                                        $log_result['status'] = 'empty';
                                    }
                                } else {
                                    $log_result['status'] = 'empty';
                                }
                            }
                        }
                    }
                    
                    if ($search_content_success) {
                        
                            $data['system'] = get_option('oc3ailab_config_pinecone_system_message', esc_html__('Answer the question based on the context below', 'oc3-ai-lab'));
                            $data['messages'] = [['role' => 'user', 'content' => sanitize_text_field("Context:" . $context . "\n\n---\n\n Question:" . $new_message)]];
                        
                    } elseif ($oc3ailab_config_embedding_break_not_found != 1) {

                        $data['messages'] = $messages;
                    }
                } else {

                    $data['messages'] = $messages;
                }

                if ($use_rag && !$search_content_success && $oc3ailab_config_embedding_break_not_found == 1) {
                    $r['result'] = 200;
                    $r['code'] = 200;
                    if (strlen($oc3ailab_config_embedding_context_not_found_msg) > 0) {
                        $r['msg'] = esc_html($oc3ailab_config_embedding_context_not_found_msg);
                    } else {
                        $r['msg'] = esc_html__('Content not found', 'oc3-ai-lab');
                    }
                    return $r;
                }
            }else{
                $data['messages'] = $messages;
            }
            if (!class_exists('OC3AiLab_XAi')) {
                require_once OC3AILAB_PATH . '/lib/classes/xAi.php';
            }
            $xaiclass = new OC3AiLab_XAi();
            $res = $xaiclass->sendCompletion($data);
            if ($res[0] == 1) {
                $response = json_decode($res[1]);
                if ($xaiclass->testResponse($response)) {
                    $msg = $xaiclass->getResponseMessage($response);
                    $r['result'] = 200;
                    $r['msg'] = wp_kses($msg, OC3AiLab_Utils::getInstructionAllowedTags());
                    $oc3ailab_use_usage = get_option('oc3ailab_use_usage', 0);
                    if ($oc3ailab_use_usage && is_object($response) && isset($response->usage) && is_object($response->usage) && isset($response->usage->prompt_tokens)  && isset($response->usage->completion_tokens) ) {
                        
                        if (!class_exists('OC3AiLab_UsageUtils')) {
                                    $pp = OC3AILAB_PATH . '/lib/helpers/UsageUtils.php';
                                      include_once $pp;

                        }
                        $inputtok = $response->usage->prompt_tokens;
                        $outputtok = $response->usage->completion_tokens;
                        $user_id = get_current_user_id();
                            $model = false;
                            $path = OC3AILAB_PATH . "/lib/models/ChatBotModel.php";
                            if (file_exists($path)) {
                                $model_name = OC3AILAB_CLASS_PREFIX . ucfirst('ChatBotModel');

                                $model = new $model_name();
                                //ucfirst()
                            }

                            $bot = $model->getChatBotSettings($bot_id);
                            if(is_object($bot) && isset($bot->id) && $bot->id > 0){
                                OC3AiLab_UsageUtils::recordUsage(substr($data['model'],0,249), $user_id, 1, $bot->id, $inputtok , $outputtok);
                            }
                    }
                    //$data['messages'][] = ['role'=>'assistant','content'=>$r['msg']];
                    $chat_id = $this->getChatId($bot_id);
                    $options = ['typeof_message' => 2];
                    $dt = $this->prepareLogData($r['msg'], $options, 'assistant', $bot_id, $chat_id);
                    $dt['messages'] = $data['messages'];
                    $dt['messages'][] = ['role' => 'assistant', 'content' => $r['msg']];
                    $this->log_model->updateLogRecordByChatId($chat_id, $dt, 1);
                    $r['code'] = 200;
                    return $r;
                }
            } else {
                if (is_array($res) && count($res) > 0 && is_string($res[1])) {
                    $response = $res[1];
                } else {
                    $response = is_array($res) && count($res) > 0 && is_array($res[1]) && count($res[1]) > 0 ? esc_html__('Error', 'oc3-ai-lab') . ' ' . $res[1][0] . ' ' . $res[1][1] : esc_html__('Unknown error', 'oc3-ai-lab');
                }
                $r['result'] = 404;
                $r['msg'] = wp_kses($response, OC3AiLab_Utils::getInstructionAllowedTags());
            }
            if (isset($response->error) && isset($response->error->message)) {
                $r['result'] = 404;
                $r['msg'] = wp_kses($response->error->message, OC3AiLab_Utils::getInstructionAllowedTags());
            }

            return $r;
        }
        
        public function checkRestNonce( $request ) {
            $nonce = $request->get_header( 'X-WP-Nonce' );
            $rest_nonce = wp_verify_nonce( $nonce, 'wp_rest' );
            return apply_filters( 'oc3ailab_rest_authorized', $rest_nonce, $request );
          }
        
	public function assistantChatGpt2RequestAsync($messages, $newParams,$bot_id) {
            

        }
        
        public function assistantChatGpt2RequestStream($messages, $newParams,$bot_id) {
            
            
        }

        
        public  function parseListResponse($response = []) {
            $res = ['text' => '', 'annotations' => ''];
            if (is_array($response) && isset($response['data']) && is_array($response['data']) && count($response['data']) > 0) {
                $first = $response['data'][0];
                if (is_array($first) && count($first) > 0 && isset($first['content']) && is_array($first['content']) && count($first['content']) > 0 && isset($first['role']) && $first['role'] == 'assistant') {
                    $arr = $first['content'][0];
                    if (is_array($arr) && isset($arr['text']) && is_array($arr['text']) && isset($arr['text']['value']) && isset($arr['text']['annotations'])) {
                        $annotations = $arr['text']['annotations'];
                        $value = $arr['text']['value'];
                        $use_extender_plugin = (int)get_option('oc3alextender_use_file_filter', 0);
                        if(is_plugin_active( 'oc3al-extender/oc3al-extender.php' ) && $use_extender_plugin == 1 ){
                            $fvalue = apply_filters( 'oc3ailab_assistantapi_filter_response', $value, $annotations, $response );
                        }else{
                            if (!class_exists('OC3AiLab_FileExtender')) {
                                require_once OC3AILAB_PATH . '/lib/classes/FileExtender.php';
                            }
                            $fext = new OC3AiLab_FileExtender();
                            $fvalue = apply_filters( 'oc3ailab_assistantapi_filter_response_v2', $value, $annotations, $response );
                        }
                        //error_log(print_r($annotations, true));
                        //error_log(print_r($value, true));
                        $res['text'] = $this->cleanAnswer($fvalue, $annotations);//$this->cleanAnswer($value, $annotations);
                        $res['annotations'] = $annotations;
                    }else{
                        $res['text'] = '**empty';
                        $res['annotations'] = '';
                    }
                }elseif(is_array($first) && count($first) > 0 && isset($first['content']) && is_array($first['content']) && count($first['content']) > 0 && isset($first['role']) && $first['role'] == 'user'){
                    $res['text'] = '**echoed';
                    $res['annotations'] = '';
                }
                else{
                    $res['text'] = '**empty';
                    $res['annotations'] = '';
                }
            }
            return $res;
        }
        
        
        public function cleanAnswer($answer = '',$annotations = []){
            $cleaned_answer = $answer;
            foreach($annotations as $annot){
                if(is_array($annot) && isset($annot['type']) && isset($annot['text'])){
                    $cleaned_answer = str_replace($annot['text'], '', $cleaned_answer);
                }
            }
            return $cleaned_answer;
        }
        
        public function createLog($message = '',$options = [], $author = '',$chatbot_hash = '',$chat_id = ''){
            if(!$this->log_conversation){
                return;
            }
            $data = $this->prepareLogData($message, $options, $author, $chatbot_hash, $chat_id);
            $data['messages'] = [];
            return $this->log_model->insertLogRecord($data);
        }
        
        public function updateLog($message = '',$options = [], $author = '',$chatbot_hash = '',$chat_id = '',$append_messages = 0){
            if(!$this->log_conversation){
                return 0;
            }
            $data = $this->prepareLogData($message, $options, $author, $chatbot_hash, $chat_id);
            $ur = $this->log_model->updateLogRecordByChatId($chat_id,$data,$append_messages);
            $log_rec = $this->log_model->getLogRecordByChatId($chat_id);
            if(is_object($log_rec) && isset($log_rec->id)){
                return (int)$log_rec->id;
            }
            return 0;
        }
        
        public function debugLog($message = '',$type_of_message = 0, $comment = '',$chatbot_hash = '',$chat_id = ''){
            if(!$this->log_conversation){
                return 0;
            }
            $debug_log = (get_option( 'oc3ailab_debug', 0 ) > 0);
            if(!$debug_log){
                return;
            }
            $data = [];
            $data['id_user'] = get_current_user_id();
            $data['typeof_message'] = (int)$type_of_message;
            $data['id_actor'] = $this->getBotIdByHash($chatbot_hash);
            $data['messages'] = $message;
            $data['sourcetable'] = 'oc3ailab_messages_log';
            $data['ipaddress'] = sanitize_text_field(OC3AiLab_Utils::getIpAddress());
            $data['event_id'] = sanitize_text_field($chat_id);
            $data['comments'] = sanitize_text_field($comment);
            if (!class_exists('OC3AiLab_DebugModel')) {
                    require_once OC3AILAB_PATH . '/lib/models/DebugModel.php';
            }
            $debug_model = new OC3AiLab_DebugModel();
            $log_rec = $debug_model->insertDebugRecord($data);
            //$log_rec = OC3AiLab_Utils::insertDebugRecord($data);
            return $log_rec;
        }
        
        public function prepareLogData($message = '',$options = [], $author = '',$chatbot_hash = '',$chat_id = ''){
            $data = [];
            $data['id_user'] = get_current_user_id();
            $data['typeof_message'] = is_array($options) && isset($options['typeof_message'])?(int)$options['typeof_message']:1;
            $data['id_assistant'] = $this->getBotIdByHash($chatbot_hash);
            $data['messages'] = ['role'=>sanitize_text_field($author),'content'=>sanitize_text_field($message)];
            $data['parameters'] = $options;
            $data['parameters']['model'] = $this->bot_model;
            $data['ipaddress'] = sanitize_text_field(OC3AiLab_Utils::getIpAddress());
            $data['chat_id'] = sanitize_text_field($chat_id);
            $data['comments'] = '';
            return $data;
        }
        
        public function getBotIdByHash($chatbot_hash = ''){
            if($this->id_bot == 0){
                if (!class_exists('OC3AiLab_ChatBotModel')) {
                    require_once OC3AILAB_PATH . '/lib/models/ChatBotModel.php';
                }
                $ch_model = new OC3AiLab_ChatBotModel();
                $chb = $ch_model->getChatBotSettings($chatbot_hash);
                if(is_object($chb) && isset($chb->id) && $chb->id > 0){
                    $this->id_bot = $chb->id;
                    $bot_options = $chb->bot_options;
                    $this->bot_model = isset($bot_options['model']) && strlen($bot_options['model']) > 0?$bot_options['model']:'';
                }
            }
            return $this->id_bot;
        }
        
        public function getBotByHash($chatbot_hash = ''){
            if($this->bot == false){
                if (!class_exists('OC3AiLab_ChatBotModel')) {
                    require_once OC3AILAB_PATH . '/lib/models/ChatBotModel.php';
                }
                $ch_model = new OC3AiLab_ChatBotModel();
                $chb = $ch_model->getChatBotSettings($chatbot_hash);
                if(is_object($chb) && isset($chb->id) && $chb->id > 0){
                    $this->id_bot = (int)$chb->id;
                    $bot_options = $chb->bot_options;
                    if($chb->type_of_chatbot != 10000){
                        $this->bot_model = isset($bot_options['model']) && strlen($bot_options['model']) > 0?$bot_options['model']:'';
                    }else{
                        $this->bot_model = isset($bot_options['model_custom']) && strlen($bot_options['model_custom']) > 0?$bot_options['model_custom']:'';
                    }
                    $this->bot = $chb;
                    return $this->bot;
                }
                
            }
            return $this->bot;
        }
        
        public function getBotProvider($bot){
            if(is_object($bot) && isset($bot->type_of_chatbot) && $bot->type_of_chatbot > 0){
                $type_of_chatbot = $bot->type_of_chatbot;
                switch($type_of_chatbot){
                    case 2:
                        return 'assistant';
                    case 1:
                        return 'chatgpt';
                    case 3:
                        return 'xai';    
                        
                }
            }elseif(is_object($bot)){//if type_of_chatbot ocassionaly not set then set it to default
                $bot->type_of_chatbot = $bot->type_of_chatbot = 1;
                $type_of_chatbot = 1;
            }else{
               $type_of_chatbot = 1; 
            }
            return apply_filters( 'oc3ailab_get_bot_provider', 'custom', $bot, $type_of_chatbot );
        }
          
    }

}
