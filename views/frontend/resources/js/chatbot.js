// From wp_localize_script: window.oc3ailab_settings.chat_persistent === '0' or '1'
var OC3AILAB_PERSIST = !!(
    window.oc3ailab_settings &&
    String(window.oc3ailab_settings.chat_persistent) === '1'
);

var Oc3ailabStore     = null;
var Oc3ailabBotId     = null;
var Oc3ailabThreadKey = null;

function oc3ailabGetCookie(name) {
    var value = null;
    var parts = document.cookie ? document.cookie.split(';') : [];
    for (var i = 0; i < parts.length; i++) {
        var c = parts[i].trim();
        if (!c) continue;
        if (c.indexOf(name + '=') === 0) {
            value = decodeURIComponent(c.substring(name.length + 1));
            break;
        }
    }
    return value;
}


if (OC3AILAB_PERSIST) {
    (function(){

        function oc3ailabNormalizeChatId(chatId) {
            if (!chatId) return '';
            // strip anything weird, including trailing colons
            return String(chatId).replace(/[^A-Za-z0-9_-]/g, '');
        }

        function Oc3ailabLocalOnlyStore(ns) {
            this.ns = ns || 'oc3ailab';
        }

        Oc3ailabLocalOnlyStore.prototype._key = function (botId, threadKey) {
            return this.ns + ':messages:' + botId + ':' + threadKey;
        };

        Oc3ailabLocalOnlyStore.prototype._dsidKey = function (botId) {
            return this.ns + ':dsid:' + botId;
        };

        Oc3ailabLocalOnlyStore.prototype.getOrCreateDeviceSessionId = function (botId) {
            var k = this._dsidKey(botId);
            var v = sessionStorage.getItem(k);
            if (!v) {
                if (window.crypto && crypto.randomUUID) {
                    v = crypto.randomUUID();
                } else {
                    v = String(Date.now()) + '_' + Math.random().toString(16).slice(2);
                }
                sessionStorage.setItem(k, v);
            }
            return v; // raw UUID; we'll prefix "ds_" later
        };

        Oc3ailabLocalOnlyStore.prototype.load = function (botId, threadKey, limit) {
            limit = limit || 50;
            var k = this._key(botId, threadKey);
            var raw = sessionStorage.getItem(k) || '[]';
            var msgs;
            try { msgs = JSON.parse(raw); } catch(e) { msgs = []; }
            if (!Array.isArray(msgs)) msgs = [];
            return msgs.slice(-limit);
        };

        Oc3ailabLocalOnlyStore.prototype.save = function (botId, threadKey, msgs) {
            if (!Array.isArray(msgs)) msgs = [];
            var trimmed = msgs.slice(-50);
            var k = this._key(botId, threadKey);
            sessionStorage.setItem(k, JSON.stringify(trimmed));
            try {
                localStorage.setItem(k + ':last', JSON.stringify(trimmed.slice(-20)));
            } catch(e){}
        };

        Oc3ailabLocalOnlyStore.prototype.migrate = function (botId, fromThreadKey, toThreadKey) {
            if (!fromThreadKey || fromThreadKey === toThreadKey) return;
            var srcK = this._key(botId, fromThreadKey);
            var dstK = this._key(botId, toThreadKey);
            var src = [], dst = [];
            try { src = JSON.parse(sessionStorage.getItem(srcK) || '[]') || []; } catch(e){}
            try { dst = JSON.parse(sessionStorage.getItem(dstK) || '[]') || []; } catch(e){}
            if (!Array.isArray(src)) src = [];
            if (!Array.isArray(dst)) dst = [];

            var seen = {};
            var merged = dst.concat(src).filter(function(m){
                if (!m || !m.id) return false;
                if (seen[m.id]) return false;
                seen[m.id] = 1;
                return true;
            }).slice(-50);

            sessionStorage.setItem(dstK, JSON.stringify(merged));
            sessionStorage.removeItem(srcK);
            try { localStorage.removeItem(srcK + ':last'); } catch(e){}
        };

        // poll helper (fallback if cookie wasn’t ready at init)
        function Oc3ailabPollChatId(ms, every) {
            ms = ms || 3000;
            every = every || 100;
            return new Promise(function(resolve, reject){
                var start = Date.now();
                (function tick(){
                    var v = '';
                    var el = document.getElementById('oc3daigchatid');
                    if (el && el.value) v = el.value;
                    if (!v && typeof window.oc3ailab_chat_id !== 'undefined' && window.oc3ailab_chat_id) {
                        v = window.oc3ailab_chat_id;
                    }
                    if (v) return resolve(v);
                    if (Date.now() - start >= ms) return reject(new Error('chat id not ready'));
                    setTimeout(tick, every);
                })();
            });
        }

        window.Oc3ailabNormalizeChatId = oc3ailabNormalizeChatId;
        window.Oc3ailabPollChatId      = Oc3ailabPollChatId;
        Oc3ailabStore = new Oc3ailabLocalOnlyStore('oc3ailab');
    })();
}





let oc3ailabbotparameters = false;
let oc3ailabcpbindex = 0;
let oc3ailab_start_msg = "Hi! How can I help you?";
let oc3ailab_chatbot_messages = [{"id":oc3ailabGenId(),"role":"assistant","content":oc3ailab_start_msg,"actor":"AI: ","timestamp":new Date().getTime()}];
let oc3al_markdown = null;
let oc3ailab_chatbot_button_mode = 1;//send
jQuery(document).ready(function () {
      
    if(typeof oc3ailab_alert_log_msg_exist !== 'undefined' ){
        oc3ailab_chatbot_messages = [{"id":oc3ailabGenId(),"role":"assistant","content":oc3ailab_start_msg,"actor":"AI: ","timestamp":new Date().getTime()},{"id":oc3ailabGenId(),"role":"assistant","content":"","actor":"AI: ","timestamp":new Date().getTime()}];
        oc3ailab_chatbot_messages = [];
    }
    
    
     if (typeof oc3ailab_use_markdown !== 'undefined' &&  oc3ailab_use_markdown === 2) {
         oc3al_markdown = window.markdownit({
            html:        true,        // enable HTML tags in source
            linkify:     true,        // autoconvert URL-like text to links
            typographer: true         // enable some sweet typographic replacements
          });
     }

    });  

 
jQuery(document).ready(function () {
    if (!OC3AILAB_PERSIST || !Oc3ailabStore) return;

    var box = document.querySelector('div.oc3ailab-bot-chatbot-messages-box');
    if (!box) return; // no bot on this page

    // 1) get bot id / hash
    var botInput = document.querySelector('#oc3ailabidbot');
    if (!botInput) return;
    Oc3ailabBotId = botInput.value;
    var botHash = Oc3ailabBotId;

    // 2) try canonical c_<chat_id> from cookie synchronously
    var cookieKey  = 'oc3ailab_chatid_' + botHash.replace(/[^A-Za-z0-9_-]/g, '');
    var cookieVal  = oc3ailabGetCookie(cookieKey);
    var canonicalKeyUsed = false;

    if (cookieVal && window.Oc3ailabNormalizeChatId) {
        var clean = window.Oc3ailabNormalizeChatId(cookieVal);
        if (clean) {
            var cKey = 'c_' + clean;
            var storedC = Oc3ailabStore.load(Oc3ailabBotId, cKey, 50);
            if (storedC && storedC.length) {
                // ✅ existing canonical history → use it; DO NOT overwrite with defaults
                Oc3ailabThreadKey = cKey;
                oc3ailab_chatbot_messages = storedC;
                canonicalKeyUsed = true;
            } else {
                // no stored history yet → canonical thread with fresh default messages
                Oc3ailabThreadKey = cKey;
                Oc3ailabStore.save(Oc3ailabBotId, Oc3ailabThreadKey, oc3ailab_chatbot_messages);
                canonicalKeyUsed = true;
            }
        }
    }

    // 3) if we didn't get a canonical c_ thread, use provisional ds_...
    if (!canonicalKeyUsed) {
        var dsid = Oc3ailabStore.getOrCreateDeviceSessionId(Oc3ailabBotId);
        var dsKey = 'ds_' + dsid;
        Oc3ailabThreadKey = dsKey;

        var storedDs = Oc3ailabStore.load(Oc3ailabBotId, dsKey, 50);
        if (storedDs && storedDs.length) {
            // there was local provisional history → use it
            oc3ailab_chatbot_messages = storedDs;
        } else {
            // first time ever → save whatever default messages you built earlier
            Oc3ailabStore.save(Oc3ailabBotId, Oc3ailabThreadKey, oc3ailab_chatbot_messages);
        }

        // 4) optional: upgrade ds_ → c_ later if cookie appears *after* init
        if (window.Oc3ailabPollChatId && window.Oc3ailabNormalizeChatId) {
            window.Oc3ailabPollChatId(3000, 100).then(function(chatIdRaw){
                var clean2 = window.Oc3ailabNormalizeChatId(chatIdRaw);
                if (!clean2) return;
                var newCKey = 'c_' + clean2;
                Oc3ailabStore.migrate(Oc3ailabBotId, Oc3ailabThreadKey, newCKey);
                Oc3ailabThreadKey = newCKey;
                // IMPORTANT: reload canonical history into memory and re-render
                var canonicalMsgs = Oc3ailabStore.load(Oc3ailabBotId, Oc3ailabThreadKey, 50);
                if (canonicalMsgs && canonicalMsgs.length) {
                    oc3ailab_chatbot_messages = canonicalMsgs;
                    oc3ailabRenderAllFromState();
                }
            }).catch(function(){
                // no cookie yet, we just stay on ds_ for this session
            });
        }
    }

    // 5) initial render from current in-memory state (canonical or ds_)
    oc3ailabRenderAllFromState();
});



function oc3ailabRenderAllFromState() {
    var box = document.querySelector('div.oc3ailab-bot-chatbot-messages-box');
    if (!box) return;

    var loader = box.querySelector('.oc3ailab-bot-chatbot-loading-box');

    var children = Array.prototype.slice.call(box.children);
    children.forEach(function(child){
        if (child !== loader) {
            box.removeChild(child);
        }
    });

    for (var i = 0; i < oc3ailab_chatbot_messages.length; i++) {
        var m = oc3ailab_chatbot_messages[i];
        var mdiv = document.createElement('div');

        if (m.role === 'user') {
            mdiv.setAttribute('class', 'oc3ailab-bot-chatbot-user-message-box');
            mdiv.innerHTML = (m.content || '') + oc3ailabGetAIButtons(2);
        } else {
            mdiv.setAttribute('class', 'oc3ailab-bot-chatbot-ai-message-box');
            var html = m.content || '';
            if (typeof oc3ailab_use_markdown !== 'undefined' &&  oc3ailab_use_markdown === 1) {
                html = oc3ailabRenderMarkdown(html);
            } else if (typeof oc3ailab_use_markdown !== 'undefined' &&  oc3ailab_use_markdown === 2) {
                html = oc3ailabRenderMarkdown2(html);
            }
            mdiv.innerHTML =
                '<span class="oc3ailab-bot-chatbot-ai-response-message">' +
                  html +
                '</span>' +
                oc3ailabGetAIButtons(1);
        }

        box.appendChild(mdiv);
    }

    box.scrollTop = box.scrollHeight;
}





function oc3ailabGetAIButtons(button_type) {
    let cpButtonSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" fill="#636a84"><path d="M64 464H288c8.8 0 16-7.2 16-16V384h48v64c0 35.3-28.7 64-64 64H64c-35.3 0-64-28.7-64-64V224c0-35.3 28.7-64 64-64h64v48H64c-8.8 0-16 7.2-16 16V448c0 8.8 7.2 16 16 16zM224 304H448c8.8 0 16-7.2 16-16V64c0-8.8-7.2-16-16-16H224c-8.8 0-16 7.2-16 16V288c0 8.8 7.2 16 16 16zm-64-16V64c0-35.3 28.7-64 64-64H448c35.3 0 64 28.7 64 64V288c0 35.3-28.7 64-64 64H224c-35.3 0-64-28.7-64-64z"/></svg>'
    let buttons = '';
    oc3ailabcpbindex = oc3ailabcpbindex + 1;
    buttons += '<div class="oc3ailab-bot-chatbot-ai-message-buttons">';
        buttons = buttons + '<div class="oc3ailab-bot-chatbot-ai-message-copy" title="Click to Copy" id=\'oc3ailab_bot_chatbot_ai_message_copy_'+oc3ailabcpbindex+'\' onclick="oc3ailabCopyText(\'oc3ailab_bot_chatbot_ai_message_copy_'+oc3ailabcpbindex+'\',null, '+button_type+'  );" >' +cpButtonSvg + '</div>';
    buttons += '</div>';
    return buttons;
}

function oc3ailabGenId(){
    return Math.random().toString(36).substring(2);
}

function oc3ailabClearText(){
    oc3ailab_chatbot_messages = [];
    oc3ailab_chatbot_button_mode = 1;
    let sndbtntext = 'Send';
    if(oc3ailab_button_config_general_send){
        sndbtntext = oc3ailab_button_config_general_send;
    }
    let sendbuttonspan = document.querySelector('.oc3ailab-bot-chatbot-send-button span');
    if(sendbuttonspan){
        sendbuttonspan.innerHTML = sndbtntext;
    }
    let usermsgs = document.querySelectorAll('.oc3ailab-bot-chatbot-user-message-box');
    while(usermsgs && usermsgs.length > 0){
        usermsgs[0].parentNode.removeChild(usermsgs[0]);
        usermsgs = document.querySelectorAll('.oc3ailab-bot-chatbot-user-message-box');
    }
    let aimsgs = document.querySelectorAll('.oc3ailab-bot-chatbot-ai-message-box');
    while(aimsgs && aimsgs.length > 0){
        aimsgs[0].parentNode.removeChild(aimsgs[0]);
        aimsgs = document.querySelectorAll('.oc3ailab-bot-chatbot-ai-message-box');
    }
    
    
}

function oc3ailabRemoveElementsByClass(className){
    const elements = document.getElementsByClassName(className);
    while(elements.length > 0){
        elements[0].parentNode.removeChild(elements[0]);
    }
}

function oc3ailabSendMessage(e) {
  e.preventDefault();  
  if(oc3ailab_chatbot_button_mode !== 1){
      oc3ailabClearText();
      return;
  }
  let userInputEl = document.getElementById("oc3ailabbotchatbotpromptinput");
  let userInput = userInputEl.value;
  var loader = document.querySelector('.oc3ailab-bot-chatbot-loading-box');

  let mdiv = document.createElement("div");
  mdiv.setAttribute("class", "oc3ailab-bot-chatbot-user-message-box");
  mdiv.innerHTML = userInput + oc3ailabGetAIButtons(2);
  let chathistory = document.querySelector('div.oc3ailab-bot-chatbot-messages-box');
  chathistory.appendChild(mdiv);
  userInputEl.style.height = "54px";
  let scrolledHeight = document.querySelector('.oc3ailab-bot-chatbot-messages-box').scrollHeight;
  let elementHeight = Math.round(document.querySelector('.oc3ailab-bot-chatbot-messages-box').offsetHeight);
  let oc3ailabidbot = document.querySelector('#oc3ailabidbot').value;
  loader.style.bottom = (10 + elementHeight - scrolledHeight)+'px';
  loader.style.display = 'block';
  chathistory.scrollTop = chathistory.scrollHeight;
  let msgitem = {"id":oc3ailabGenId(),"role":"user","content":userInput,"actor":"ME: ","timestamp":new Date().getTime()};
  oc3ailab_chatbot_messages.push(msgitem);
  // after pushing user message:

  if (OC3AILAB_PERSIST && Oc3ailabStore && Oc3ailabBotId && Oc3ailabThreadKey) {
	    Oc3ailabStore.save(Oc3ailabBotId, Oc3ailabThreadKey, oc3ailab_chatbot_messages);
	}

  let bdy = {'messages':oc3ailab_chatbot_messages,'bot_id':oc3ailabidbot,'message':userInput};
  userInputEl.value = '';
  fetch(oc3ailabbotparameters.rest_url, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      "X-WP-Nonce": oc3ailabbotparameters.rest_nonce
    },
    body: JSON.stringify(bdy)
  })
  .then(response => response.text(),error=>{loader.style.display = 'none';})
  .then(data => {
      //console.log(data);

    let inputprompt = document.getElementById("oc3ailabbotchatbotpromptinput"); // clear input field
    inputprompt.value = '';
    loader.style.display = 'none';
    let chathistory = document.querySelector('div.oc3ailab-bot-chatbot-messages-box');
    let dataobj = false;
    try {
        
        dataobj = JSON.parse(data);
    } catch (e) {
        console.log('parse issue');
        console.log(data);
        console.log('+++++++++++');
        return false;
    }

    let mdiv = document.createElement("div");
    mdiv.setAttribute("class", "oc3ailab-bot-chatbot-ai-message-box");
    if('success' in dataobj && dataobj.success == true && 'reply' in dataobj){
            let reply = dataobj.reply;
            msgitem = {"id":oc3ailabGenId(),"role":"assistant","content":reply,"actor":"AI: ","timestamp":new Date().getTime()};
            oc3ailab_chatbot_messages.push(msgitem);

	    if (OC3AILAB_PERSIST && Oc3ailabStore && Oc3ailabBotId && Oc3ailabThreadKey) {
		    Oc3ailabStore.save(Oc3ailabBotId, Oc3ailabThreadKey, oc3ailab_chatbot_messages);
	    }


            if (typeof oc3ailab_use_markdown !== 'undefined' &&  oc3ailab_use_markdown === 1) {
                const html = oc3ailabRenderMarkdown(reply);

                  mdiv.innerHTML =
                    '<span class="oc3ailab-bot-chatbot-ai-response-message">' +
                      html +
                    '</span>' +
                    oc3ailabGetAIButtons(1);  
            }else if (typeof oc3ailab_use_markdown !== 'undefined' &&  oc3ailab_use_markdown === 2) {
                const html = oc3ailabRenderMarkdown2(reply);

                  mdiv.innerHTML =
                    '<span class="oc3ailab-bot-chatbot-ai-response-message">' +
                      html +
                    '</span>' +
                    oc3ailabGetAIButtons(1);  
            }else{
                mdiv.innerHTML = '<span class="oc3ailab-bot-chatbot-ai-response-message">'+reply+'</span>' + oc3ailabGetAIButtons(1);
            }
            chathistory.appendChild(mdiv);
            let sendbuttonspan = document.querySelector('.oc3ailab-bot-chatbot-send-button span');
            if(sendbuttonspan){
                let clrbtntxt = 'Clear';
                if(oc3ailab_button_config_general_clear){
                    clrbtntxt = oc3ailab_button_config_general_clear;
                }
                sendbuttonspan.innerHTML = clrbtntxt;
                oc3ailab_chatbot_button_mode = 0;
            }
    }else{
        let errmsg = dataobj.message;
        if (typeof oc3ailab_use_markdown !== 'undefined' &&  oc3ailab_use_markdown === 1) {
                

               mdiv.innerHTML =
                    '<span class="oc3ailab-bot-chatbot-ai-response-message">' +
                      oc3ailabRenderMarkdown(errmsg) +
                    '</span>' +
                    oc3ailabGetAIButtons(1);     
        }else{
            mdiv.innerHTML = '<span class="oc3ailab-bot-chatbot-ai-response-message">'+errmsg+'</span>' + oc3ailabGetAIButtons(1);
        }
        chathistory.appendChild(mdiv);
    }
    
    chathistory.scrollTop = chathistory.scrollHeight;
    //inputprompt.focus();
    //oc3ailabSetPromptFocus(inputprompt);
  });
}


function oc3ailabCopyText(idelement,thbut,button_type){
    
        let thisButton = undefined;
        if(idelement.length > 0){
            thisButton = jQuery('#' + idelement);
        }else{
           thisButton =  thbut;
        }
        
        let lxt = '';
        if(button_type === 1){        
            lxt = thisButton.parents(".oc3ailab-bot-chatbot-ai-message-box").find('span.oc3ailab-bot-chatbot-ai-response-message').text();
        }else{
            lxt = thisButton.parents(".oc3ailab-bot-chatbot-user-message-box").text();
        }
        let el = jQuery('<textarea>').appendTo('body').val(lxt).select();
	document.execCommand('copy');
	el.remove();
        jQuery(thisButton).attr('title', 'Copied!');
    
	let copyIcon = jQuery(thisButton).html();
        jQuery(thisButton).html('<span class="oc3ailab-copied-result-msg">+</span>');
	setTimeout(function() {
		thisButton.html(copyIcon);
        }, 900);
    
        
  
    }
    
    
function oc3ailabSetPromptFocus(inputprompt){
    let prompt = false;
    if(!inputprompt === undefined){
        prompt = inputprompt;
    }else{
        prompt = document.getElementById("oc3ailabbotchatbotpromptinput");
    }
    prompt.focus();
}

function oc3ailabEscapeHtml(str) {
  return str
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

function oc3ailabExtractBareUrls(str) {
  // match http:// or https://
  // then any number of characters that are NOT
  //   whitespace, ", ', <, > or )
  const bareUrlRe = /\bhttps?:\/\/[^\s"'<>)]*/g;
  return str.match(bareUrlRe) || [];
}

function oc3ailabEscapeRegex(str) {
  return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}


function oc3ailabRenderMarkdown(src) {
 
  let text = oc3ailabEscapeHtml(src);
    let bare_urls = oc3ailabExtractBareUrls(src);
  console.log(bare_urls);
    // links
  /*text = text.replace(/\[([^\]]+)\]\(([^)]+)\)/g, 
    `<a href="$2" target="_blank" rel="noopener">$1</a>`);*/
  // bold italic
  text = text.replace(/\*\*\*([\s\S]+?)\*\*\*/g, `<strong><em>$1</em></strong>`);
  // bold
  text = text.replace(/\*\*([\s\S]+?)\*\*/g, `<strong>$1</strong>`);
  text = text.replace(/__([\s\S]+?)__/g, `<strong>$1</strong>`);
  // italic
  text = text.replace(/\*([\s\S]+?)\*/g, `<em>$1</em>`);
  text = text.replace(/_([\s\S]+?)_/g, `<em>$1</em>`);
  // strikethrough
  text = text.replace(/~~([\s\S]+?)~~/g, `<del>$1</del>`);


    if (Array.isArray(bare_urls) && bare_urls.length) {
        let iii = 1;
        text = text + '<p> </p><p> <b>list of urls/downloads in answer</b> </p>';
        for(let urrl in bare_urls){
            text = text + '<p><a href="'+bare_urls[urrl]+ '"  target="_blank"  > '+'URL#'+' '+ iii +'</a></p>';
            iii++;

        }  
    }
  return text;
}


// 1) Pre-strip excess indent so 4+ spaces aren’t seen as code
function dedentHeadings(src) {
  return src.replace(/^[ \t]{4,}(?=#)/gm, '');
}

function oc3ailabRenderMarkdown2(src) {
  // 0) Unwrap any fenced-MD blocks so their contents become live markdown
  src = src.replace(
    /```(?:markdown|md)?\n([\s\S]*?)```/gi,
    (_, inner) => inner
  );

  // 1) Render as block-level markdown (headings, lists, etc.)
  const dirty = oc3al_markdown.render(src);

  // 2) Sanitize (allow headings!):
  return DOMPurify.sanitize(dirty, {
    ALLOWED_TAGS: [
      'h1','h2','h3','h4','h5','h6',
      'p','em','strong','code','pre',
      'ul','ol','li','blockquote','a','hr',
      'table','thead','tbody','tr','th','td','caption'
    ],
    ALLOWED_ATTR: ['href','target','rel','colspan','rowspan','align','valign']
  });
}

(function($) {
$(document).ready(function () {
    let oc3ailabmaximizebtn = $('.oc3ailab-bot-chatbot');
    
    let oc3ailabbotelement = document.querySelector(".oc3ailab-bot-chatbot");
    if(!oc3ailabbotelement){//to prevent returning error on other pages where bot is not loaded
        return;
    }
    
    
    try {
        oc3ailabbotparameters = JSON.parse(oc3ailabbotelement.getAttribute("data-parameters"));
    } catch (e) {
        console.log('parse issue');
        console.log(oc3ailabbotelement.getAttribute("data-parameters"));
        console.log('+++++++++++');
        return false;
    }
    if(oc3ailabmaximizebtn){
        //let _this = oc3ailabmaximizebtn;
        
         oc3ailabmaximizebtn.find('.oc3ailab-bot-chatbot-resize-bttn').on('click', function () {
                        let _this = oc3ailabmaximizebtn;
			var container = $(this).parents('.oc3ailab-bot-chatbot-main-container');
			var bg = _this.find('.oc3ailab-bot-chatbot-maximized-bg');
			var src = $(this).attr('src');
			if (!container.hasClass('oc3ailab-bot-chatbot-main-container-maximized-view')) {
				$(this).attr('src', src.replace('maximize', 'minimize'));
				$(this).attr('alt', "Minimize");
				container.addClass('oc3ailab-bot-chatbot-main-container-maximized-view');
				bg.show();
				$('body').addClass('oc3ailab-bot-chatbot-disabled-scroll-body');
			} else {
				$(this).attr('src', src.replace('minimize', 'maximize'));
				$(this).attr('alt', "Maximize");
				container.removeClass('oc3ailab-bot-chatbot-main-container-maximized-view');
				bg.hide();
				$('body').removeClass('oc3ailab-bot-chatbot-disabled-scroll-body');
			}
                        //oc3ailabSetPromptFocus();
		});    
               
        $('.oc3ailab-bot-chatbot-end-bttn').on('click' ,function () {
            let _this = oc3ailabmaximizebtn;
			var container = $(this).parents('.oc3ailab-bot-chatbot-main-container');
			var bg = _this.find('.oc3ailab-bot-chatbot-maximized-bg');
			if (container.hasClass('oc3ailab-bot-chatbot-main-container-maximized-view')) {
				bg.hide();
				$('body').removeClass('oc3ailab-bot-chatbot-disabled-scroll-body');
			}
			container.hide();
			_this.find('.oc3ailab-bot-chatbot-closed-view').show();
		});
                
          $('.oc3ailab-bot-chatbot-closed-view').on('click', function () {
			$(this).hide();
			var container = $('.oc3ailab-bot-chatbot-main-container');
			var bg = $('.ays-assistant-chatbot-maximized-bg');
			if (container.hasClass('oc3ailab-bot-chatbot-main-container-maximized-view')) {
				bg.show();
				$('body').addClass('oc3ailab-bot-chatbot-disabled-scroll-body');
			}
			container.show();

                        //oc3ailabSetPromptFocus();
		});
        
        
    }
    
    $('#oc3ailabbotchatbotpromptinput').keydown(function (e) {
        
        if (typeof oc3ailab_use_entersend !== 'undefined' &&  oc3ailab_use_entersend === 1) {//Use Enter for send request and Shift + Enter to new line
		if (e.key === 'Enter') {

		// ── Shift + Enter → just insert a new line ───────────────
		if (e.shiftKey) {
		    // let the browser keep its default behaviour (newline in <textarea>)
		    return;                             // !! do NOT call preventDefault()
		}

		// ── Plain Enter → send the message ───────────────────────
		e.preventDefault();                     // stop the newline
		oc3ailabSendMessage(e);                   // your existing send function
	    }
            
        }else{//default
            if ((e.keyCode == 10 || e.keyCode == 13) && e.ctrlKey){
                e.preventDefault();
                oc3ailabSendMessage(e);
                return;
            }
        }
        let sendbuttonspan = document.querySelector('.oc3ailab-bot-chatbot-send-button span');
            if(sendbuttonspan){
                let sndbtntext = 'Send';
                if(oc3ailab_button_config_general_send){
                    sndbtntext = oc3ailab_button_config_general_send;
                }
                sendbuttonspan.innerHTML = sndbtntext;
                oc3ailab_chatbot_button_mode = 1;
            }
        
        
    });
    
    
    
    $('.oc3ailab-bot-chatbot-ai-message-copy').on('click', function(){
			    let thisButton = $(this);
                            oc3ailabCopyText('',thisButton);
  
		});
                
    let oc3ailabpromptinput = document.querySelector('#oc3ailabbotchatbotpromptinput');
    
    if(oc3ailabpromptinput){
            oc3ailabpromptinput.addEventListener('focus', function() {
                    let sendbuttonspan = document.querySelector('.oc3ailab-bot-chatbot-send-button span');
                    if(sendbuttonspan){
                        let sndbtntext = 'Send';
                        if(oc3ailab_button_config_general_send){
                            sndbtntext = oc3ailab_button_config_general_send;
                        }
                        sendbuttonspan.innerHTML = sndbtntext;
                        oc3ailab_chatbot_button_mode = 1;
                    }
            });
    }
	});
		
})(jQuery);           

