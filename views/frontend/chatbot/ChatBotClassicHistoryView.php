<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if (!class_exists('OC3AiLab_ChatBotClassicHistoryView')) {

    class OC3AiLab_ChatBotClassicHistoryView {
        /*
         * $data_par - string that represents array encoded to json
         * $data_parameters - 
         */
        public $namespace = 'oc3ailab/v1';
        public function render($data_par,$data_parameters){
                $exclude_chatid_onshortcode = (int) get_option( 'oc3ailab_exclude_chatid_onshortcode', 0 );
                ob_start();
                //var_dump($data_parameters);
                $use_markdown =  get_option(OC3AILAB_PREFIX_LOW . 'use_markdown', 0);
                $use_entersend =  (int) get_option(OC3AILAB_PREFIX_LOW . 'use_entersend', 0);
                $imm = 'img';
                $id_closed_bot = '';
                $id_open_bot = '';
                $custom_css = '';
                $display_custom_css = false;
                $display_closed_bot_id = false;
                $display_open_bot_id = false;
                if(isset($data_parameters['oc3ailab_chatbot_opt_html_id_closed_bot']) && strlen($data_parameters['oc3ailab_chatbot_opt_html_id_closed_bot']) > 0){
                    $id_closed_bot =  $data_parameters['oc3ailab_chatbot_opt_html_id_closed_bot'];
                    $display_closed_bot_id = true;
                }
                if(isset($data_parameters['oc3ailab_chatbot_opt_html_id_open_bot']) && strlen($data_parameters['oc3ailab_chatbot_opt_html_id_open_bot']) > 0){
                    $id_open_bot = $data_parameters['oc3ailab_chatbot_opt_html_id_open_bot'];
                    $display_open_bot_id = true;
                }
                
                $data_version = 'na';
                if ( defined('OC3AILAB_VERSION') ) {
                    $data_version = OC3AILAB_VERSION;
                }      
           
                if(isset($data_parameters['oc3ailab_chatbot_opt_custom_css']) && strlen($data_parameters['oc3ailab_chatbot_opt_custom_css']) > 0){
                    $custom_css = $data_parameters['oc3ailab_chatbot_opt_custom_css'];
                    $display_custom_css = true;
                }
                $view_mode = $data_parameters['view_mode'];
                $chatbot_picture_url = isset($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'chatbot_picture_url']) && strlen($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'chatbot_picture_url']) > 0?esc_html($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'chatbot_picture_url']): OC3AILAB_URL."/views/resources/img/chatbot.svg";
		$oc3ailab_log_conversation = (int)get_option('oc3ailab_log_conversation',0);
                $oc3ailab_log_alert = sanitize_text_field(get_option('oc3ailab_chatbot_log_alert',''));
                $show_alert = false;
                if($oc3ailab_log_conversation == 1 && strlen($oc3ailab_log_alert) > 0){
                    $show_alert = true;
                }
                ?>
        <?php  
        $container_style = 'display: none;';
        $icon_style = '';
        $container_calss = '';
                if($view_mode == 1){
                    $container_style = '';
                    $container_calss = ' oc3ailab-bot-chatbot-main-container-maximized-view';
                    $icon_style = 'display: none;';
                }     
        ?>
	<div class="oc3ailab-bot-chatbot" style="" data-parameters='<?php echo esc_attr($data_par);?>' >
        <?php
        if($display_closed_bot_id){
        ?>
        <div class="oc3ailab-bot-chatbot-closed-view" style="<?php echo esc_attr($icon_style); ?>" id="<?php echo esc_html($id_closed_bot);  ?>"   > 
        <?php
        }else{
        ?>
        <div class="oc3ailab-bot-chatbot-closed-view" style="<?php echo esc_attr($icon_style); ?>"    >     
        <?php
        }
        ?>    
            <div class="oc3ailab-bot-closed-ic-container">
            <?php    
               echo '<'.esc_html($imm).' class="oc3ailab-bot-chatbot-logo-img" src="'. esc_url($chatbot_picture_url).'" alt="Chat Assistant Icon"/>';
            ?>
            </div>
        </div>
            
        <div class="oc3ailab-bot-chatbot-maximized-bg" style="<?php echo esc_attr($container_style); ?>"></div>
        <?php
        if($display_open_bot_id){
        ?>
        <div class="oc3ailab-bot-chatbot-main-container <?php  echo esc_html($container_calss); ?>"  id="<?php echo esc_html($id_open_bot);  ?>" style="<?php echo esc_attr($container_style); ?>">
        <?php
        }else{
        ?>
          <div class="oc3ailab-bot-chatbot-main-container <?php  echo esc_html($container_calss); ?>"   style="<?php echo esc_attr($container_style); ?>">  
        <?php
        }
        ?>
            <div class="oc3ailab-bot-chatbot-main-chat-modal" style="display: none;">
                
            </div>
            <div class="oc3ailab-bot-chatbot-main-chat-box">
                <div class="oc3ailab-bot-chatbot-header-row"> 

                    <div class="oc3ailab-bot-header-row-logo-row">
                        <div class="oc3ailab-bot-header-row-logo">
                            <?php 
                            
                            echo '<'.esc_html($imm).'  class="oc3ailab-bot-header-row-logo-image" src="'.esc_url($chatbot_picture_url).'" alt="Chat Assistant Icon">';
                                    ?>
                        </div>
                        <p class="oc3ailab-bot-chatbot-header-text"><?php echo isset($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'chatbot_name'])?esc_html($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'chatbot_name']):esc_html__('AI Assistant','oc3-ai-lab'); ?></p>
                    </div>
                    <div class="oc3ailab-bot-chatbot-logo">
                        <?php 
                         
                         echo '<'. esc_html($imm).' src="'. esc_url(OC3AILAB_URL).'/views/resources/img/maximize.svg" alt="Maximize" class="oc3ailab-bot-chatbot-resize-bttn" style="'.esc_attr($icon_style).'">';
                         if(isset($data_parameters['hide_close']) && $data_parameters['hide_close'] != 1){ 
                            echo '<'. esc_html($imm).' src="'.esc_url(OC3AILAB_URL).'/views/resources/img/end-button.svg" alt="End" class="oc3ailab-bot-chatbot-end-bttn">';
                            } 
                        ?>
                    </div>
                </div>
                <div class="oc3ailab-bot-chatbot-messages-box"> 
                    <div class="oc3ailab-bot-chatbot-loading-box" style=" display: none;"> 
                        <div class="oc3ailab-bot-chatbot-loader-ball-2">
                            <div></div>
                            <div></div>
                            <div></div>
                        </div>
                    </div>
                    <?php
                    if($show_alert){
                    ?>
                    <div class="oc3ailab-bot-chatbot-ai-message-box"><span class="oc3ailab-bot-chatbot-ai-response-message"><?php
                            echo esc_html($oc3ailab_log_alert);
                            ?>
                        </span><div class="oc3ailab-bot-chatbot-ai-message-buttons"></div></div>
                    <?php
                    }
                    ?>
                </div>
                <?php
                $send_btn_key = OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'send_button_text';
                $clear_btn_key = OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'clear_button_text';
                if(isset($data_parameters[$send_btn_key])){
                    $send_button_text = $data_parameters[$send_btn_key];
                }else{
                    $send_button_text = __('Send','oc3-ai-lab');
                }
                if(isset($data_parameters[$send_btn_key])){
                    $clear_button_text = $data_parameters[$clear_btn_key];
                }else{
                    $clear_button_text = __('Clear','oc3-ai-lab');
                }
                
                
                
                ?>
                <div class="oc3ailab-bot-chatbot-input-box"> 
                    <textarea style="overflow: hidden scroll; overflow-wrap: break-word; height: 60px;" rows="1" id="oc3ailabbotchatbotpromptinput" class="oc3ailab-bot-chatbot-prompt-input oc3ailab-bot-chatbot-prompt-inputs-all" name="oc3ailab_bot_chatbot_prompt" id="oc3ailab-bot-chatbot-prompt" placeholder="<?php echo esc_html($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'message_placeholder']); ?>"></textarea>
                    <button class="oc3ailab-bot-chatbot-send-button"  onclick="oc3ailabSendMessage(event);">
                        <span><?php echo esc_html($send_button_text);  ?></span>	
                    </button>
                </div>
                <?php
                $compliance_text = isset($data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'compliance_text'])?$data_parameters[OC3AILAB_CHATGPT_BOT_OPTIONS_PREFIX.'compliance_text']:'';
                if(strlen($compliance_text) > 0){
                ?>
                    <div class="oc3ailab-bot-chatbot-compliance-text" style="padding:4px 20px">
                                                                    <span><?php 
                $allowed = array(
                            'a' => array(
                                'href' => array(),
                                'title' => array(),
                                'target' => array(),
                                'style' => array()   
                            )
                        );                                                    
                                                                    echo wp_kses($compliance_text,$allowed); ?></span>
                    </div>
                <?php
                }
                $bot_hash = $data_parameters['bot_id']; // your “bot hash”
                
                ?>
                <input type="hidden" id="oc3ailabidbot" value="<?php echo esc_html($data_parameters['bot_id']); ?>"/>
                <input type="hidden" id="oc3daigchatid" value="<?php echo isset($data_parameters['chat_id'])?esc_html($data_parameters['chat_id']):''; ?>"/>
                <input type="hidden" id="oc3daigbotview" value="<?php echo esc_html($data_parameters['bot_view']); ?>"/>
                <input type="hidden" id="oc3ailabnoisv" value="<?php echo esc_html($data_version); ?>"/>
                <?php 

                $ns = trim($this->namespace, '/'); // e.g. "oc3ailab/v1"
                $rest_base = untrailingslashit( get_rest_url() );       // e.g. http://localhost/usof2b/wp-json
                $start_url = $rest_base . '/' . $ns . '/chat/start';
                $token_url = $rest_base . '/' . $ns . '/chat/token';
                
                ?>
                    <input type="hidden" id="oc3ailab_rest_start" value="<?php echo esc_url($start_url); ?>"/>
                    <input type="hidden" id="oc3ailab_rest_token" value="<?php echo esc_url($token_url); ?>"/>
                <?php 
                
                ?>
            </div>
        </div>
    </div>
    <?php
    if($display_custom_css){
        echo '<style type="text/css">';
		echo esc_html(wp_strip_all_tags( $custom_css ));
	echo '</style>';
    }
    

    if ( $exclude_chatid_onshortcode === 1 ) {
        ?>
<script>
(function(){
  // ---------- helpers ----------
  function getCookie(n){
    return document.cookie.split('; ').find(r => r.startsWith(n + '='))?.split('=')[1];
  }
  function setCookie(n, v, maxAgeSec, isHttps){
    var parts = [n + '=' + v, 'Path=/', 'SameSite=Lax'];
    if (isHttps) parts.push('Secure');
    if (maxAgeSec > 0) parts.push('Max-Age=' + parseInt(maxAgeSec, 10));
    document.cookie = parts.join('; ');
  }
  function setChatId(id, key, bot, maxAge, isHttps){
    setCookie(key, id, maxAge, isHttps);
    setCookie('oc3ailab_bothash', bot, maxAge, isHttps);
    var h = document.getElementById('oc3daigchatid');
    if (h) h.value = id;
    if (typeof window.oc3ailab_chat_id !== 'undefined') window.oc3ailab_chat_id = id;
  }

  // ---------- inputs from DOM ----------
  var botHashEl = document.getElementById('oc3ailabidbot');
  var startURLEl = document.getElementById('oc3ailab_rest_start');
  var tokenURLEl = document.getElementById('oc3ailab_rest_token');
  var botHash = botHashEl ? botHashEl.value : '';
  if (!botHash) { return; } // nothing to do without bot id

  var isHttps = (location.protocol === 'https:');
  var startURL = startURLEl ? startURLEl.value : '';
  var tokenURL = tokenURLEl ? tokenURLEl.value : '';
  var cookieKey = 'oc3ailab_chatid_' + botHash.replace(/[^A-Za-z0-9_-]/g, '');
  var existing = getCookie(cookieKey);

  // Optional: configure cookie lifetime (seconds). 0 = session cookie.
  var COOKIE_MAX_AGE = 0;

  // ---------- multi-tab race lock ----------
  var lockKey = 'oc3ailab_lock_' + cookieKey;
  var lockTTL = 3000; // ms
  function acquireLock(){
    var now = Date.now();
    var v = localStorage.getItem(lockKey);
    if (v && (now - parseInt(v, 10)) < lockTTL) return false;
    localStorage.setItem(lockKey, String(now));
    return true;
  }
  function releaseLock(){ localStorage.removeItem(lockKey); }

  // If we already have a chat for this bot, just reuse it.
  if (existing) {
    setChatId(existing, cookieKey, botHash, COOKIE_MAX_AGE, isHttps);
    return;
  }

  // Another tab might be creating it—if lock can't be acquired, poll briefly.
  if (!acquireLock()) {
    var tries = 20, iv = setInterval(function(){
      var c = getCookie(cookieKey);
      if (c) { clearInterval(iv); setChatId(c, cookieKey, botHash, COOKIE_MAX_AGE, isHttps); }
      else if (--tries <= 0) { clearInterval(iv); }
    }, 150);
    return;
  }

  // ---------- REST helpers ----------
  var headers = { 'Content-Type': 'application/json' };
  if (window.wpApiSettings && wpApiSettings.nonce) {
    headers['X-WP-Nonce'] = wpApiSettings.nonce; // logged-in fast-path
  }

  function startWith(body){
    return fetch(startURL, {
      method: 'POST',
      headers: headers,
      credentials: 'same-origin',
      cache: 'no-store',
      body: JSON.stringify(body)
    }).then(function(r){ return r.ok ? r.json() : Promise.reject(r); });
  }

  function startForLoggedIn(){
    // Nonce verified server-side; no ts/sig needed.
    return startWith({ bot_hash: botHash })
      .then(function(d){ if (d && d.chat_id) setChatId(d.chat_id, cookieKey, botHash, COOKIE_MAX_AGE, isHttps); })
      .catch(function(){ /* silent; user can retry later */ })
      .finally(releaseLock);
  }

  function startForAnonymous(){
    // Fetch fresh ts/sig from uncached token endpoint
    try {
      var tokenURLObj = new URL(tokenURL, window.location.origin);
      tokenURLObj.searchParams.set('bot_hash', botHash);
      tokenURLObj.searchParams.set('_', Date.now()); // cache-buster
    } catch(e) {
      // Fallback if URL() not supported (very old browsers)
      var sep = (tokenURL.indexOf('?') === -1) ? '?' : '&';
      var tokenURLObj = { toString: function(){ return tokenURL + sep + 'bot_hash=' + encodeURIComponent(botHash) + '&_=' + Date.now(); } };
    }

    fetch(tokenURLObj.toString(), { credentials: 'same-origin', cache: 'no-store' })
      .then(function(r){ return r.ok ? r.json() : Promise.reject(r); })
      .then(function(tok){ return startWith({ bot_hash: botHash, ts: tok.ts, sig: tok.sig }); })
      .then(function(d){ if (d && d.chat_id) setChatId(d.chat_id, cookieKey, botHash, COOKIE_MAX_AGE, isHttps); })
      .catch(function(){ /* silent; user can retry later */ })
      .finally(releaseLock);
  }

  // ---------- choose path ----------
  if (headers['X-WP-Nonce']) startForLoggedIn();
  else startForAnonymous();
})();
</script>


        <?php
    }
?>
    <script>
    let oc3ailab_button_config_general_send = '<?php echo esc_html($send_button_text); ?>';
    let oc3ailab_button_config_general_clear = '<?php echo esc_html($clear_button_text); ?>';
    let oc3ailab_bot_view = '<?php echo (int)$data_parameters['bot_view']; ?>';
    let oc3ailab_chat_id = '<?php echo esc_html($data_parameters['chat_id']); ?>';
    let oc3ailab_alert_log_msg_exist = <?php echo $show_alert?'true':'false'; ?>;
    let oc3ailab_use_markdown = <?php echo (int)$use_markdown; ?>;
    let oc3ailab_use_entersend = <?php echo (int)$use_entersend; ?>;
    
    
    <?php if($view_mode == 1){  ?>
        jQuery(document).ready(function () {
            
            jQuery('body').addClass('oc3ailab-bot-chatbot-disabled-scroll-body');

        });
    <?php }  ?>    
    </script>

				<?php
                echo  '<style>'.esc_html(OC3AiLab_ChatBotUtils::getChatBotStyles($data_parameters)).'</style>'  ;              
		$content = ob_get_clean();
                return $content;
        }
    }
    
}
