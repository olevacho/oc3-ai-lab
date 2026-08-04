<?php
if ( ! defined( 'ABSPATH' ) ) exit;
if(true){
$oc3ailab_adm_url = admin_url( 'admin-post.php' );

?>
<div id="oc3ailab-tabs-2" class="oc3ailab_tab_panel" data-oc3ailab="2">
    <div class="inside">
        <form action="<?php echo esc_url($oc3ailab_adm_url); ?>" method="post" enctype="multipart/form-data" id="oc3ailab_chatkit_manage_form">
        <div class="oc3ailab_config_items_wrapper">
            <?php
        $oc3ailab_v = get_option('oc3al_chatkit_widget_default_options', '');

        if (!$oc3ailab_v) {
            // sensible initial JSON defaults
            $oc3ailab_v = wp_json_encode(
                [
                    "theme" => [
                        "colorScheme" => "light",
                        "radius"      => "round",
                        "density"     => "normal",
                    ],
                    "composer" => [
                        "placeholder" => "Ask me anything…",
                    ],
                    "startScreen" => [
                        "greeting" => "How can I help?",
                    ],
                ],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
        }





?>
            
<div class="ckw-shortcode-generator" style="margin-top:20px;padding:12px;border:1px solid #ccd0d4;border-radius:4px;background:#f8f9fa;">
    <h4 class="oc3ailab_instruction" style="color:blue !important;text-align: center;">
        
    </h4>

    <h4 class="oc3ailab_instruction" style="text-align: center;">
        <?php esc_html_e(
            'Fine-grained styling of individual elements (like the composer text color) is currently not exposed by the ChatKit theming API. Advanced users can experiment with custom CSS/JS, but compatibility is not guaranteed.',
            'oc3-ai-lab'
        ); ?>
    </h4>

    <div class="oc3ailab_data_column_container">
        <div class="oc3ailab_data_column">

            <h3 style="margin-top:0;">
                <?php esc_html_e( 'Shortcode generator. Copy and paste it to any post.', 'oc3-ai-lab' ); ?>
            </h3>

            <p>
                <?php esc_html_e(
                    'Fill in the fields below; the shortcode will update automatically. Copy it and paste wherever you need the widget.',
                    'oc3-ai-lab'
                ); ?>
            </p>

            <!-- Common fields -->
            <div class="ckw-sc-group ckw-sc-group-common">
                <p>
                    <label for="ckw-sc-workflow">
                        <strong><?php esc_html_e( 'Workflow ID', 'oc3-ai-lab' ); ?></strong>
                        <?php esc_html_e( '(required)', 'oc3-ai-lab' ); ?>
                    </label><br>
                    <input
                        type="text"
                        id="ckw-sc-workflow"
                        class="regular-text"
                        placeholder="<?php esc_attr_e( 'wf_123...', 'oc3-ai-lab' ); ?>"
                    />
                </p>

                <details class="chatkit-shortcode-help" style="margin-top:20px;">
                    <summary style="font-weight:600; cursor:pointer;">
                        <?php esc_html_e( 'Click to find out how to get Workflow ID', 'oc3-ai-lab' ); ?>
                    </summary>

                    <div style="margin-top:10px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px; font-size:13px; line-height:1.6;">
                        <ol style="margin:0 0 0 18px; padding:0;">
                            <li>
                                <?php

                                printf( /* translators: %s: Agent Builder link HTML. */
                                    esc_html__( 'Open %s.', 'oc3-ai-lab' ),
                                    '<a href="https://platform.openai.com/agent-builder" target="_blank" rel="noopener noreferrer">Agent Builder</a>'
                                );

                                ?>
                            </li>

                            <li>
                                <?php esc_html_e( 'Click “New Agent” and:', 'oc3-ai-lab' ); ?>
                                <ul style="margin:6px 0 0 18px; padding:0; list-style:disc;">
                                    <li>
                                        <?php esc_html_e( 'Enter a name.', 'oc3-ai-lab' ); ?>
                                    </li>
                                    <li>
                                        <?php esc_html_e(
                                            'Write clear instructions (what this Agent should do for your users).',
                                            'oc3-ai-lab'
                                        ); ?>
                                    </li>
                                </ul>
                            </li>

                            <li>
                                <?php esc_html_e( '(Optional) Add:', 'oc3-ai-lab' ); ?>
                                <ul style="margin:6px 0 0 18px; padding:0; list-style:disc;">
                                    <li>
                                        <?php esc_html_e(
                                            'Tools (e.g. web browsing, your own HTTP tools).',
                                            'oc3-ai-lab'
                                        ); ?>
                                    </li>
                                    <li>
                                        <?php esc_html_e(
                                            'Knowledge (uploaded files / docs).',
                                            'oc3-ai-lab'
                                        ); ?>
                                    </li>
                                </ul>
                                <?php esc_html_e( 'Docs:', 'oc3-ai-lab' ); ?>
                                <a href="https://platform.openai.com/docs/guides/agent-builder" target="_blank" rel="noopener noreferrer">
                                    <?php esc_html_e( 'https://platform.openai.com/docs/guides/agent-builder', 'oc3-ai-lab' ); ?>
                                </a>
                            </li>

                            <li>
                                <?php esc_html_e(
                                    'Click Save and then Publish the Agent.',
                                    'oc3-ai-lab'
                                ); ?>
                            </li>

                            <li>
                                <?php esc_html_e(
                                    'Copy the Workflow ID shown for this Agent in Agent Builder.',
                                    'oc3-ai-lab'
                                ); ?>
                            </li>
                        </ol>
                    </div>
                </details>

                <p>
                    <label for="ckw-sc-mode">
                        <strong><?php esc_html_e( 'Mode', 'oc3-ai-lab' ); ?></strong>
                    </label><br>
                    <select id="ckw-sc-mode">
                        <option value="inline">
                            <?php esc_html_e( 'inline', 'oc3-ai-lab' ); ?>
                        </option>
                        <option value="bubble" selected>
                            <?php esc_html_e( 'bubble', 'oc3-ai-lab' ); ?>
                        </option>
                        <option value="modal">
                            <?php esc_html_e( 'modal', 'oc3-ai-lab' ); ?>
                        </option>
                    </select>
                </p>

                <p class="ckw-sc-label-icon">
                    <label for="ckw-sc-label">
                        <strong><?php esc_html_e( 'Label', 'oc3-ai-lab' ); ?></strong>
                        <?php esc_html_e( '(launcher text)', 'oc3-ai-lab' ); ?>
                    </label><br>
                    <input
                        type="text"
                        id="ckw-sc-label"
                        class="regular-text"
                        placeholder="<?php esc_attr_e( 'Chat, Help?...', 'oc3-ai-lab' ); ?>"
                    />
                </p>

                <p class="ckw-sc-label-icon">
                    <label for="ckw-sc-icon">
                        <strong><?php esc_html_e( 'Icon', 'oc3-ai-lab' ); ?></strong>
                        <?php esc_html_e( '(optional)', 'oc3-ai-lab' ); ?>
                    </label><br>
                    <input
                        type="text"
                        id="ckw-sc-icon"
                        class="regular-text"
                        placeholder="<?php esc_attr_e( '🤖 or <svg>...', 'oc3-ai-lab' ); ?>"
                    />
                </p>

                <p>
                    <label for="ckw-sc-launcher-bg">
                        <strong><?php esc_html_e( 'Launcher background', 'oc3-ai-lab' ); ?></strong>
                        <?php esc_html_e( '(CSS color)', 'oc3-ai-lab' ); ?>
                    </label><br>
                    <input
                        type="color"
                        id="ckw-sc-launcher-bg"
                        name="ckw-sc-launcher-bg"
                        value="#1a73e8"
                    />
                </p>

                <p>
                    <label for="ckw-sc-launcher-color">
                        <strong><?php esc_html_e( 'Launcher text/icon color', 'oc3-ai-lab' ); ?></strong>
                    </label><br>
                    <input
                        type="color"
                        id="ckw-sc-launcher-color"
                        name="ckw-sc-launcher-color"
                        value="#ffffff"
                    />
                </p>

                <p>
                    <label>
                        <input type="checkbox" id="ckw-sc-launcher-shadow-disable" />
                        <?php esc_html_e( 'Disable launcher shadow', 'oc3-ai-lab' ); ?>
                        (<code>launcher_shadow="0"</code>)
                    </label>
                </p>

                <p>
                    <label>
                        <input type="checkbox" id="ckw-sc-start-open" />
                        <?php esc_html_e(
                            'Automatically open on page load',
                            'oc3-ai-lab'
                        ); ?>
                        (<code>start_open="1"</code>)
                    </label>
                </p>

                <p>
                    <label>
                        <input type="checkbox" id="ckw-sc-hide-mobile" />
                        <?php esc_html_e(
                            'Hide on screens < 768px',
                            'oc3-ai-lab'
                        ); ?>
                        (<code>hide_on_mobile="1"</code>)
                    </label>
                </p>
                
                <p>
                    <label>
                        <input type="checkbox" id="ckw-sc-allow-upload" />
                        <?php esc_html_e(
                            'Allow file upload',
                            'oc3-ai-lab'
                        ); ?>
                        (<code>allow_upload="1"</code>)
                    </label>
                </p>
                
                <p>
                    <label for="ckw-sc-zindex">
                        <strong><?php esc_html_e( 'z_index', 'oc3-ai-lab' ); ?></strong>
                        <?php esc_html_e( '(integer)', 'oc3-ai-lab' ); ?>
                    </label><br>
                    <input
                        type="number"
                        id="ckw-sc-zindex"
                        class="small-text"
                        placeholder="<?php esc_attr_e( 'e.g. 9999', 'oc3-ai-lab' ); ?>"
                    />
                </p>
            </div>

        </div>

        <div class="oc3ailab_data_column">
            <p>
                <label for="ckw-sc-output">
                    <strong><?php esc_html_e( 'Generated shortcode', 'oc3-ai-lab' ); ?></strong>
                </label><br>
                <textarea id="ckw-sc-output" class="large-text code" rows="12" readonly></textarea>
            </p>

            <p>
                <button type="button" class="button" id="ckw-sc-copy">
                    <?php esc_html_e( 'Copy to clipboard', 'oc3-ai-lab' ); ?>
                </button>
                <span id="ckw-sc-copy-status" style="margin-left:8px;"></span>
            </p>

            <hr style="margin:12px 0;">

            <!-- Bubble-only fields (mode = bubble) -->
            <div class="ckw-sc-group ckw-sc-group-bubble" style="margin-top:10px;">
                <h4 style="margin-bottom:6px;">
                    <?php esc_html_e( 'Bubble mode options', 'oc3-ai-lab' ); ?>
                </h4>

                <p>
                    <label for="ckw-sc-position">
                        <strong><?php esc_html_e( 'Position', 'oc3-ai-lab' ); ?></strong>
                    </label><br>
                    <select id="ckw-sc-position">
                        <option value="br" selected>
                            <?php esc_html_e( 'br (bottom-right)', 'oc3-ai-lab' ); ?>
                        </option>
                        <option value="bl">
                            <?php esc_html_e( 'bl (bottom-left)', 'oc3-ai-lab' ); ?>
                        </option>
                        <option value="tr">
                            <?php esc_html_e( 'tr (top-right)', 'oc3-ai-lab' ); ?>
                        </option>
                        <option value="tl">
                            <?php esc_html_e( 'tl (top-left)', 'oc3-ai-lab' ); ?>
                        </option>
                    </select>
                </p>

                <p>
                    <label for="ckw-sc-panel-width">
                        <strong><?php esc_html_e( 'Panel width', 'oc3-ai-lab' ); ?></strong>
                        <?php esc_html_e( '(px)', 'oc3-ai-lab' ); ?>
                    </label><br>
                    <input
                        type="number"
                        id="ckw-sc-panel-width"
                        class="small-text"
                        placeholder="<?php esc_attr_e( 'e.g. 500', 'oc3-ai-lab' ); ?>"
                    />
                    <span class="description">
                        <?php esc_html_e( 'px will be added automatically.', 'oc3-ai-lab' ); ?>
                    </span>
                </p>

                <p>
                    <label for="ckw-sc-panel-height">
                        <strong><?php esc_html_e( 'Panel height', 'oc3-ai-lab' ); ?></strong>
                        <?php esc_html_e( '(px)', 'oc3-ai-lab' ); ?>
                    </label><br>
                    <input
                        type="number"
                        id="ckw-sc-panel-height"
                        class="small-text"
                        placeholder="<?php esc_attr_e( 'e.g. 620', 'oc3-ai-lab' ); ?>"
                    />
                    <span class="description">
                        <?php esc_html_e( 'px will be added automatically.', 'oc3-ai-lab' ); ?>
                    </span>
                </p>
            </div>

            <!-- Modal-only note (mode = modal) -->
            <div class="ckw-sc-group ckw-sc-group-modal" style="margin-top:10px;display:none;">
                <h4 style="margin-bottom:6px;">
                    <?php esc_html_e( 'Modal mode note', 'oc3-ai-lab' ); ?>
                </h4>
                <p class="description">
                    <?php esc_html_e(
                        'In modal mode, panel_width and panel_height shortcode attributes are currently ignored; the size is controlled by CSS on .ckw-modal.',
                        'oc3-ai-lab'
                    ); ?>
                </p>
            </div>

        </div>
    </div>
</div>
    
            
        <script>
        (function() {
          var wf          = document.getElementById('ckw-sc-workflow');
          if (!wf) return; // safety

          var mode        = document.getElementById('ckw-sc-mode');
          var labelEl     = document.getElementById('ckw-sc-label');
          var iconEl      = document.getElementById('ckw-sc-icon');
          var launchBg    = document.getElementById('ckw-sc-launcher-bg');
          var launchColor = document.getElementById('ckw-sc-launcher-color');
          var disableShadow = document.getElementById('ckw-sc-launcher-shadow-disable');
          var startOpen   = document.getElementById('ckw-sc-start-open');
          var hideMobile  = document.getElementById('ckw-sc-hide-mobile');
          var allowUpload = document.getElementById('ckw-sc-allow-upload');
          var zIndex      = document.getElementById('ckw-sc-zindex');

          var posEl       = document.getElementById('ckw-sc-position');
          var panelW      = document.getElementById('ckw-sc-panel-width');
          var panelH      = document.getElementById('ckw-sc-panel-height');

          var bubbleGroup = document.querySelector('.ckw-sc-group-bubble');
          var modalGroup  = document.querySelector('.ckw-sc-group-modal');

          var out         = document.getElementById('ckw-sc-output');
          var copyBtn     = document.getElementById('ckw-sc-copy');
          var copyStatus  = document.getElementById('ckw-sc-copy-status');

          function escAttr(val) {
            return String(val).replace(/"/g, '&quot;');
          }

          function updateModeVisibility() {
            var m = mode.value || 'inline';
            if (bubbleGroup) bubbleGroup.style.display = (m === 'bubble') ? '' : 'none';
            if (modalGroup)  modalGroup.style.display  = (m === 'modal')  ? '' : 'none';
          }

          function rebuildShortcode() {
            var m = mode.value || 'inline';
            var attrs = [];

            function add(name, value) {
              if (value === undefined || value === null || value === '') return;
              attrs.push(name + '="' + escAttr(value) + '"');
            }

            var wfVal = wf.value.trim();
            if (wfVal) {
              add('workflow', wfVal);
            }

            // Always include mode explicitly
            add('mode', m);

            // Common fields
            var labelVal = labelEl.value.trim();
            if (labelVal) add('label', labelVal);

            var iconVal = iconEl.value.trim();
            if (iconVal) add('icon', iconVal);

            var bgVal = launchBg.value.trim();
            if (bgVal) add('launcher_bg', bgVal);

            var colorVal = launchColor.value.trim();
            if (colorVal) add('launcher_color', colorVal);

            // launcher_shadow: checkbox acts as "disable shadow"
            if (disableShadow.checked) {
              add('launcher_shadow', '0'); // 0 = disable shadow
            }

            if (startOpen.checked) {
              add('start_open', '1');
            }

            if (hideMobile.checked) {
              add('hide_on_mobile', '1');
            }
            
            if (allowUpload && allowUpload.checked) {
              add('allow_upload', '1');
            }

            var zVal = zIndex.value.trim();
            if (zVal && zVal !== '0') {
              add('z_index', zVal);
            }

            // Bubble-specific attributes
            if (m === 'bubble') {
              var posVal = posEl.value || '';
              if (posVal) add('position', posVal);

              var wNum = parseInt(panelW.value, 10);
              if (!isNaN(wNum) && wNum > 0) {
                add('panel_width', wNum + 'px');
              }

              var hNum = parseInt(panelH.value, 10);
              if (!isNaN(hNum) && hNum > 0) {
                add('panel_height', hNum + 'px');
              }
            }

            var shortcode;
		if (attrs.length === 0) {
		  shortcode = '[oc3ailab_chatkit_widget]';
		} else {
		  shortcode = '[oc3ailab_chatkit_widget ' + attrs.join(' ') + ']';
		}


            out.value = shortcode;
          }

          function bind(el) {
            if (!el) return;
            el.addEventListener('input', rebuildShortcode);
            el.addEventListener('change', function() {
              if (el === mode) updateModeVisibility();
              rebuildShortcode();
            });
          }

          [
            wf, mode, labelEl, iconEl, launchBg, launchColor,
            disableShadow, startOpen, hideMobile, zIndex,
            allowUpload, posEl, panelW, panelH
          ].forEach(bind);

          if (copyBtn) {
            copyBtn.addEventListener('click', function() {
              if (!out.value) return;
              out.focus();
              out.select();
              var ok = false;

              try {
                ok = document.execCommand('copy');
              } catch (e) {}

              if (!ok && navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(out.value).then(function() {
                  ok = true;
                  showCopyStatus(true);
                }).catch(function() {
                  showCopyStatus(false);
                });
              } else {
                showCopyStatus(ok);
              }
            });
          }

          function showCopyStatus(success) {
            if (!copyStatus) return;
            copyStatus.textContent = success ? 'Copied!' : 'Press Ctrl+C / Cmd+C to copy.';
            setTimeout(function() {
              copyStatus.textContent = '';
            }, 2000);
          }

          // Init
          updateModeVisibility();
          rebuildShortcode();
        })();
        </script>
        
      


        <div style="margin-top:16px;padding:12px;border:1px solid #ccd0d4;border-radius:4px;background:#f8f9fa;">
        <h3 style="margin-top:0;"><?php esc_html_e( 'JSON CONFIGURATION. (These settings apply to each chatbot)', 'oc3-ai-lab' ); ?></h3>
        <h4 class="oc3ailab_instruction" ><?php esc_html_e( 'Be careful when you edit! It may break chatbot completely!', 'oc3-ai-lab' ); ?></h4>
       
        <textarea name="chatkit_widget_default_options" id="chatkit_widget_default_options" rows="18" style="width:100%;font-family:monospace;">
        <?php
             echo esc_textarea($oc3ailab_v);
        ?>     
        </textarea>

       </div>   
        
       <div class="oc3ailab_data_column_container">
<div class="oc3ailab_data_column">
  <div id="ckw-theme-editor" style="margin-top:16px;padding:12px;border:1px solid #ccd0d4;border-radius:4px;background:#f8f9fa;">

    <h3 style="margin-top:0;">
      <?php esc_html_e( 'Theme editor (JSON helper)', 'oc3-ai-lab' ); ?>
    </h3>

    <p class="description">
      <?php esc_html_e(
        'These controls only modify the theme section of the JSON above. All other settings remain untouched. If the theme section is missing, a default one will be created.',
        'oc3-ai-lab'
      ); ?>
    </p>

    <div style="display:flex;flex-wrap:wrap;gap:16px;margin-top:8px;">

      <div>
        <label for="ckw-theme-scheme">
          <strong><?php esc_html_e( 'Color scheme', 'oc3-ai-lab' ); ?></strong>
        </label><br>
        <select id="ckw-theme-scheme">
          <option value="light"><?php esc_html_e( 'light', 'oc3-ai-lab' ); ?></option>
          <option value="dark"><?php esc_html_e( 'dark', 'oc3-ai-lab' ); ?></option>
        </select>
      </div>

      <div>
        <label for="ckw-theme-accent">
          <strong><?php esc_html_e( 'Accent primary', 'oc3-ai-lab' ); ?></strong>
        </label><br>
        <input type="color" id="ckw-theme-accent" value="#204a87">
      </div>

      <div>
        <label for="ckw-theme-bg">
          <strong><?php esc_html_e( 'Surface background', 'oc3-ai-lab' ); ?></strong>
        </label><br>
        <input type="color" id="ckw-theme-bg" value="#e9b96e">
      </div>

      <div>
        <label for="ckw-theme-fg">
          <strong><?php esc_html_e( 'Surface foreground', 'oc3-ai-lab' ); ?></strong>
        </label><br>
        <input type="color" id="ckw-theme-fg" value="#202020">
      </div>

      <div>
        <label for="ckw-theme-hue">
          <strong><?php esc_html_e( 'Grayscale hue', 'oc3-ai-lab' ); ?></strong>
        </label><br>
        <input
          type="number"
          id="ckw-theme-hue"
          class="small-text"
          min="0"
          max="360"
          value="219"
        >
        <span class="description" style="display:block;">
          <?php esc_html_e( '0–360', 'oc3-ai-lab' ); ?>
        </span>
      </div>

      <div>
        <label for="ckw-theme-tint">
          <strong><?php esc_html_e( 'Grayscale tint', 'oc3-ai-lab' ); ?></strong>
        </label><br>
        <input
          type="number"
          id="ckw-theme-tint"
          class="small-text"
          min="0"
          max="9"
          value="0"
        >
        <span class="description" style="display:block;">
          <?php esc_html_e( '0–9 (use 0 if unsure)', 'oc3-ai-lab' ); ?>
        </span>
      </div>

    </div>

    <p id="ckw-theme-status" class="description" style="margin-top:8px;"></p>
  </div>
</div>

<?php

$oc3ailab_stored_presets = get_option('oc3al_chatkit_widget_presets', []);
if (!is_array($oc3ailab_stored_presets)) {
    $oc3ailab_stored_presets = [];
}
$oc3ailab_all_presets = OC3AiLab_Utils::chatkitGetAllPresets();
?>
        <div class="oc3ailab_data_column">
<div id="ckw-presets-container"
     style="margin-top:16px;padding:12px;border:1px solid #ccd0d4;border-radius:4px;background:#f8f9fa;"
     data-all-presets="<?php echo esc_attr( wp_json_encode( $oc3ailab_all_presets ) ); ?>"
     data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
     data-nonce="<?php echo esc_attr( wp_create_nonce( 'chatkit_save_presets' ) ); ?>">

  <h3 style="margin-top:0;">
    <?php esc_html_e( 'JSON presets (themes)', 'oc3-ai-lab' ); ?>
  </h3>

  <p class="description">
    <?php esc_html_e(
      'Presets are named JSON configurations (typically different themes). You can load a preset into the editor, tweak it, and save it as your own.',
      'oc3-ai-lab'
    ); ?>
  </p>

  <p>
    <label for="ckw-preset-select">
      <strong><?php esc_html_e( 'Select preset', 'oc3-ai-lab' ); ?></strong>
    </label><br>

    <select id="ckw-preset-select">
      <option value="">
        <?php esc_html_e( '— choose preset —', 'oc3-ai-lab' ); ?>
      </option>

      <?php foreach ( $oc3ailab_all_presets as $oc3ailab_key => $oc3ailab_preset ): ?>
        <option value="<?php echo esc_attr( $oc3ailab_key ); ?>">
          <?php echo esc_html( $oc3ailab_preset['label'] ); ?>
        </option>
      <?php endforeach; ?>
    </select>

    <button type="button" class="button" id="ckw-preset-load">
      <?php esc_html_e( 'Load into JSON editor', 'oc3-ai-lab' ); ?>
    </button>
  </p>

  <hr>

  <p>
    <label for="ckw-preset-name">
      <strong><?php esc_html_e( 'Save current JSON as new preset', 'oc3-ai-lab' ); ?></strong>
    </label><br>

    <input
      type="text"
      id="ckw-preset-name"
      class="regular-text"
      placeholder="<?php esc_attr_e( 'My custom dark theme', 'oc3-ai-lab' ); ?>"
    >

    <button type="button" class="button button-secondary" id="ckw-preset-save">
      <?php esc_html_e( 'Save preset', 'oc3-ai-lab' ); ?>
    </button>
  </p>

  <p class="description">
    <?php esc_html_e(
      'Only your custom presets are stored in the database. Built-in presets stay read-only.',
      'oc3-ai-lab'
    ); ?>
  </p>

  <!-- Hidden field for submitting stored presets -->
  <input type="hidden"
         name="chatkit_widget_presets"
         id="ckw-presets-field"
         value="<?php echo esc_attr( wp_json_encode( $oc3ailab_stored_presets ) ); ?>">

</div>

  </div>          
   </div>      
         
         <script>
(function() {
  var textarea = document.getElementById('chatkit_widget_default_options');
  var container = document.getElementById('ckw-presets-container');
  if (!textarea || !container) return;

  var select      = document.getElementById('ckw-preset-select');
  var loadBtn     = document.getElementById('ckw-preset-load');
  var saveBtn     = document.getElementById('ckw-preset-save');
  var nameInput   = document.getElementById('ckw-preset-name');
  var hiddenField = document.getElementById('ckw-presets-field');

  var allPresets = {};
try {
  var parsedAll = JSON.parse(container.getAttribute('data-all-presets') || '{}');
  if (parsedAll && typeof parsedAll === 'object' && !Array.isArray(parsedAll)) {
    allPresets = parsedAll;
  } else {
    allPresets = {};
  }
} catch(e) {
  allPresets = {};
}


  var userPresets = {};
try {
  var parsedUser = JSON.parse(hiddenField.value || '{}');
  if (parsedUser && typeof parsedUser === 'object' && !Array.isArray(parsedUser)) {
    userPresets = parsedUser;
  } else {
    userPresets = {};
  }
} catch(e) {
  userPresets = {};
}


  function loadSelectedPreset() {
    var key = select.value;
    if (!key || !allPresets[key] || !allPresets[key].json) return;

    textarea.value = allPresets[key].json;
    textarea.focus();
  }

  function slugify(str) {
    str = (str || '').toLowerCase();
    // basic slug
    str = str.replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    if (!str) str = 'preset';
    // ensure not colliding with builtin unless user really wants to overwrite by renaming
    return str;
  }

  function saveCurrentAsPreset() {
  var name = (nameInput.value || '').trim();
  if (!name) {
    alert('Please enter a preset name.');
    return;
  }
  var json = (textarea.value || '').trim();
  if (!json) {
    alert('JSON is empty. Nothing to save.');
    return;
  }

  // Check JSON is valid
  try {
    JSON.parse(json);
  } catch(e) {
    if (!confirm('JSON appears invalid (parse error). Save anyway?')) {
      return;
    }
  }

  var ajaxUrl = container.getAttribute('data-ajax-url');
  var nonce   = container.getAttribute('data-nonce');

  if (!ajaxUrl || !nonce) {
    alert('AJAX configuration missing. Cannot save preset.');
    return;
  }

  // Disable button during request
  saveBtn.disabled = true;
  saveBtn.textContent = 'Saving...';

  var params = new URLSearchParams();
  params.append('action', 'oc3al_save_presets');
  params.append('nonce', nonce);
  params.append('name', name);
  params.append('json', json);

  fetch(ajaxUrl, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
    },
    body: params.toString()
  })
  .then(function(response) {
    return response.json();
  })
  .then(function(data) {
    if (!data || !data.success) {
      var msg = (data && data.data && data.data.message) ? data.data.message : 'Unknown error.';
      alert('Error saving preset: ' + msg);
      return;
    }

    var result = data.data || {};
    var key    = result.key;
    var label  = result.label || name;
    var presetsFromServer = result.presets || null;

    // Update userPresets from server result if provided
    if (presetsFromServer && typeof presetsFromServer === 'object' && !Array.isArray(presetsFromServer)) {
      userPresets = presetsFromServer;
      hiddenField.value = JSON.stringify(userPresets);
    } else {
      // fallback: at least update local userPresets
      userPresets[key] = { label: label, json: json };
      hiddenField.value = JSON.stringify(userPresets);
    }

    // Update allPresets for runtime
    allPresets[key] = { label: label, json: json };

    // Add to select if not already there
    if (!select.querySelector('option[value="' + key + '"]')) {
      var opt = document.createElement('option');
      opt.value = key;
      opt.textContent = label;
      select.appendChild(opt);
    }

    // Select the newly created preset
    select.value = key;

    alert('Preset saved as "' + label + '".');
  })
  .catch(function(err) {
    console.error('AJAX error saving preset', err);
    alert('AJAX error while saving preset. Check console for details.');
  })
  .finally(function() {
    saveBtn.disabled = false;
    saveBtn.textContent = 'Save preset';
  });
}


  if (loadBtn) {
    loadBtn.addEventListener('click', loadSelectedPreset);
  }
  if (saveBtn) {
    saveBtn.addEventListener('click', saveCurrentAsPreset);
  }
})();
</script>

 
      <?php      
            
    
           echo ''; 
            
            
            ?>
            
            <script>
(function() {
  var textarea = document.getElementById('chatkit_widget_default_options');
  var editor   = document.getElementById('ckw-theme-editor');
  if (!textarea || !editor) return;

  var schemeEl = document.getElementById('ckw-theme-scheme');
  var accentEl = document.getElementById('ckw-theme-accent');
  var bgEl     = document.getElementById('ckw-theme-bg');
  var fgEl     = document.getElementById('ckw-theme-fg');
  var hueEl    = document.getElementById('ckw-theme-hue');
  var tintEl   = document.getElementById('ckw-theme-tint');
  var statusEl = document.getElementById('ckw-theme-status');

  function safeParse(jsonText) {
    if (!jsonText || !jsonText.trim()) return {};
    try {
      return JSON.parse(jsonText);
    } catch (e) {
      return null;
    }
  }

  function ensureTheme(config) {
    if (!config.theme || typeof config.theme !== 'object') {
      config.theme = {};
    }
    var theme = config.theme;

    if (!theme.colorScheme) {
      theme.colorScheme = 'light';
    }

    if (!theme.color || typeof theme.color !== 'object') {
      theme.color = {};
    }
    var color = theme.color;

    if (!color.grayscale || typeof color.grayscale !== 'object') {
      color.grayscale = { hue: 219, tint: 0 };
    } else {
      if (typeof color.grayscale.hue !== 'number') {
        color.grayscale.hue = 219;
      }
      if (typeof color.grayscale.tint !== 'number') {
        color.grayscale.tint = 0;
      }
    }

    if (!color.accent || typeof color.accent !== 'object') {
      color.accent = { primary: '#204a87', level: 1 };
    } else {
      if (typeof color.accent.primary !== 'string') {
        color.accent.primary = '#204a87';
      }
      if (typeof color.accent.level !== 'number') {
        color.accent.level = 1;
      }
    }

    if (!color.surface || typeof color.surface !== 'object') {
      color.surface = { background: '#e9b96e', foreground: '#202020' };
    } else {
      if (typeof color.surface.background !== 'string') {
        color.surface.background = '#e9b96e';
      }
      if (typeof color.surface.foreground !== 'string') {
        color.surface.foreground = '#202020';
      }
    }

    return config;
  }

  function loadControlsFromJson() {
    var cfg = safeParse(textarea.value);
    if (!cfg) {
      if (statusEl) {
        statusEl.textContent = 'Theme editor: JSON is invalid. Fix the JSON above to use these controls.';
      }
      return;
    }
    cfg = ensureTheme(cfg);

    var t   = cfg.theme;
    var col = t.color;
    var gs  = col.grayscale;
    var ac  = col.accent;
    var sf  = col.surface;

    if (schemeEl) schemeEl.value = (t.colorScheme === 'dark') ? 'dark' : 'light';
    if (accentEl && typeof ac.primary === 'string') accentEl.value = ac.primary;
    if (bgEl && typeof sf.background === 'string')  bgEl.value = sf.background;
    if (fgEl && typeof sf.foreground === 'string')  fgEl.value = sf.foreground;
    if (hueEl && typeof gs.hue === 'number')        hueEl.value = gs.hue;
    if (tintEl && typeof gs.tint === 'number')      tintEl.value = gs.tint;

    if (statusEl) {
      statusEl.textContent = 'Theme editor is synced with JSON.';
    }

    // Write back (ensures theme section exists in JSON)
    textarea.value = JSON.stringify(cfg, null, 2);
  }

  function writeControlsToJson() {
    var cfg = safeParse(textarea.value);
    if (!cfg) {
      if (statusEl) {
        statusEl.textContent = 'Theme editor: JSON is invalid. Changes not applied.';
      }
      return;
    }
    cfg = ensureTheme(cfg);

    var t   = cfg.theme;
    var col = t.color;
    var gs  = col.grayscale;
    var ac  = col.accent;
    var sf  = col.surface;

    if (schemeEl) {
      t.colorScheme = (schemeEl.value === 'dark') ? 'dark' : 'light';
    }

    if (accentEl && accentEl.value) {
      ac.primary = accentEl.value;
    }

    if (bgEl && bgEl.value) {
      sf.background = bgEl.value;
    }

    if (fgEl && fgEl.value) {
      sf.foreground = fgEl.value;
    }

    var hueVal  = parseInt(hueEl && hueEl.value, 10);
    if (!isNaN(hueVal)) {
      gs.hue = hueVal;
    }

    var tintVal = parseInt(tintEl && tintEl.value, 10);
    if (!isNaN(tintVal)) {
      gs.tint = tintVal;
    }

    textarea.value = JSON.stringify(cfg, null, 2);

    if (statusEl) {
      statusEl.textContent = 'Theme updated in JSON.';
    }
  }

  function bind(el) {
    if (!el) return;
    el.addEventListener('change', writeControlsToJson);
    el.addEventListener('input',  writeControlsToJson);
  }

  bind(schemeEl);
  bind(accentEl);
  bind(bgEl);
  bind(fgEl);
  bind(hueEl);
  bind(tintEl);

  // If user manually edits textarea JSON, we can resync the controls on blur
  textarea.addEventListener('blur', loadControlsFromJson);

  // Initial sync
  loadControlsFromJson();
})();
</script>

            
            <?php
            
            $oc3ailab_css = get_option('oc3al_chatkit_widget_custom_css', 'openai-chatkit{display:block;min-height:560px;border-radius:14px;overflow:hidden;}');
		echo '<textarea name="chatkit_widget_custom_css" rows="10" style="width:100%;font-family:monospace;">'
		     . esc_textarea($oc3ailab_css)
		     . '</textarea>';
		echo '<p class="description">'.esc_html__('Optional. Extra CSS applied to the ChatKit shell ', 'oc3-ai-lab').' (.ckw-launcher, .ckw-panel, etc.).</p>';
            
   $oc3ailab_wp_nonce = wp_create_nonce(OC3AILAB_PREFIX_SHORT . 'chatbot_chatkit_nonce');

?>
        </div>
            <input type="hidden" id="oc3ailab_chatkit_manage_action" name="action" value="<?php echo esc_html(OC3AILAB_PREFIX_SHORT); ?>store_chatkit"/>
            <input type="hidden" name="<?php echo esc_html(OC3AILAB_PREFIX_SHORT); ?>chatbot_chatkit_nonce" value="<?php echo esc_html($oc3ailab_wp_nonce); ?>"/>
    <input type="submit" value="<?php echo esc_html__('Save', 'oc3-ai-lab') ?>" 
                                       name="oc3ailab_submit" 
                                       id="oc3ailab_submit" class="button button-primary button-large" 
                                       " >
        </form>
    </div>
</div>


<?php
}

?>
