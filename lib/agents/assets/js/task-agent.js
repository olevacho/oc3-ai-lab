window.OC3AILAB_AgentRenderers = window.OC3AILAB_AgentRenderers || {};
window.OC3AILAB_AgentDetailsRenderers = window.OC3AILAB_AgentDetailsRenderers || {};
window.OC3AILAB_AgentClassPrefixes = window.OC3AILAB_AgentClassPrefixes || {};
window.OC3AILAB_AgentFormHandlers = window.OC3AILAB_AgentFormHandlers || {};
let oc3ailabCurrentSearch = '';
let oc3ailabCurrentFilters = { agent:'',  progress:'', in_queue:'' };

    function oc3ailab_ReloadTaskTable(
        page     = 1,
        perPage  = 10,
        search   = oc3ailabCurrentSearch,
        filters  = oc3ailabCurrentFilters,
        callback = null) {

    jQuery('#oc3ailab-task-loader').addClass('show');

    jQuery.post(OC3AILAB_TaskAgent.ajax_url, {
        action  : 'oc3ailab_reload_task_table',
        page    : page,
        per_page: perPage,
        search  : search,
        filters : filters            
     }, function (html) {
            jQuery('#oc3ailab-task-table').html(html);
            //jQuery('#oc3ailab-task-loader').hide(); // Always hide loader here
            jQuery('#oc3ailab-task-loader').removeClass('show');
            // Smooth scroll to the task table
            jQuery('html, body').animate({
                scrollTop: jQuery('#oc3ailab-task-table').offset().top - 60
            }, 600);

            if (typeof callback === 'function') {
                callback();
            }
        });
    }
    
    function oc3ailabTurnAgProvider(elid) {
        //e.preventDefault();

        let el = document.getElementById(elid);
        let selectedvalue = el.value;
        //let text = el.options[el.selectedIndex].text;
        let classnametoshow = 'oc3ailab_ag_panel_' + selectedvalue;
        //var x = document.getElementById("mySelect");
        let optval = "";
        let i;
        for (i = 0; i < el.length; i++) {
            optval = el.options[i].value;
            if(optval === selectedvalue){
                continue;
            }
            let classtohide = 'oc3ailab_ag_panel_' + optval;
            var ellstohide = document.getElementsByClassName(classtohide);
            let j;
            for (j = 0; j < ellstohide.length; j ++) {
                ellstohide[j].style.display = 'none';
            }
        }
        
        var ellstoshow = document.getElementsByClassName(classnametoshow);

        for (i = 0; i < ellstoshow.length; i ++) {
                ellstoshow[i].style.display = 'flex';
        }
        //document.querySelector('#oc3ailab_botprovider'+itmsuffix).value = selectedvalue;
    }
    
    
    
    function oc3ailab_RunStepLoop(taskId, nonce) {
    const $statusMsg = jQuery('#oc3ailab-task-status-msg');
    jQuery.post(OC3AILAB_TaskAgent.ajax_url, {
        action: 'oc3ailab_run_task_now',
        task_id: taskId,
        nonce: nonce
    }, function (response) {
        if (response.success) {
            const html = response.data.updated_row_html;
            const is_done = response.data.is_done;
            const isfront = response.data.is_frontend;
            //
                jQuery('#task-row-' + taskId).replaceWith(html);
            if(isfront == 1){
                const html2 = response.data.updated_row_html_mob;
                jQuery('#oc3ailab_child-' + taskId).replaceWith(html2);
            }
            if (!is_done) {
                jQuery('.oc3ailab-processing').remove();
                let rrrow = jQuery(`#task-row-${taskId}`);
                rrrow.find('td:last').append('<span class="oc3ailab-processing ms-2 s4baiag_danger">Processing...</span>');
                setTimeout(function () {
                    oc3ailab_RunStepLoop(taskId, nonce);
                }, 1000);
            } else {
                $statusMsg.html('<div class="alert alert-success">Task #'+taskId+' completed or failed.</div>');
                jQuery('.oc3ailab-run-task').prop('disabled', false);
                jQuery('#oc3ailab-task-loader').removeClass('show');
                jQuery('.oc3ailab-processing').remove();
            }

        } else {
            $statusMsg.html('<div class="alert alert-danger">Error: ' + response.data.error + '</div>');
            jQuery('.oc3ailab-run-task').prop('disabled', false);
            jQuery('#oc3ailab-task-loader').removeClass('show');
            jQuery('.oc3ailab-processing').remove();
        }
    });
}

function oc3ailabCopyToClipboard(e,elementid){
    e.preventDefault();
    let tarea = document.querySelector('#'+elementid);
    if(!tarea){
        return;
    }
    let lxt = tarea.innerHTML;
    if (!navigator.clipboard) {
        return;
    }
    
    navigator.clipboard.writeText(lxt).then(function() {
    alert(OC3AILAB_TaskAgent.oc3ailab_copy_clipboard_sucess);
  }, function(err) {
    alert(OC3AILAB_TaskAgent.oc3ailab_copy_clipboard_fail + ': '+ err);
  });
  
}

jQuery(document).ready(function ($) {
    console.log('oc3ailab task-agent.js loaded');
    //let oc3ailabCurrentSearch  = '';
    

    // Handle task re-queue
    $(document).on('click', '.oc3ailab-requeue-task', function () {
        const taskId = $(this).data('task-id');

        if (!confirm('Re-queue this task and reset it to step 0?')) return;

        $('#oc3ailab-task-status-msg').html('');

        $.post(OC3AILAB_TaskAgent.ajax_url, {
            action: 'oc3ailab_requeue_task',
            task_id: taskId
        }, function (response) {
            const perPage = $('#oc3ailab-per-page').val() || 10;

            if (response.success) {
                oc3ailab_ReloadTaskTable(1, perPage, oc3ailabCurrentSearch, oc3ailabCurrentFilters, function () {
                    $('#oc3ailab-task-status-msg').html('<div class="alert alert-success">Task re-queued successfully.</div>');
                });
            } else {
                $('#oc3ailab-task-status-msg').html('<div class="alert alert-danger">Error: ' + response.data.error + '</div>');
            }
        });
    });

    // Handle pagination click
    $(document).on('click', '.oc3ailab-pagination-link', function (e) {
        e.preventDefault();
        const page = $(this).data('page');
        const perPage = $(this).data('per-page') || 10;
        
        oc3ailab_ReloadTaskTable(page, perPage, oc3ailabCurrentSearch, oc3ailabCurrentFilters);
    });

    // Handle per-page dropdown change
    $(document).on('change', '#oc3ailab-per-page', function () {
        const perPage = $(this).val();
        oc3ailab_ReloadTaskTable(1, perPage, oc3ailabCurrentSearch, oc3ailabCurrentFilters);
    });
    

    $(document).on('click', '.oc3ailab-toggle-inqueue', function () {
        const taskId = $(this).data('task-id');
        const currentVal = $(this).data('in-queue');
        const newVal = currentVal === 1 || currentVal === '1' ? 0 : 1;

        if (!confirm(`Are you sure you want to ${newVal ? 'enable' : 'disable'} queueing for this task?`)) return;

        $('#oc3ailab-task-status-msg').html('');

        $.post(OC3AILAB_TaskAgent.ajax_url, {
            action: 'oc3ailab_agent_toggle_in_queue',
            task_id: taskId,
            in_queue: newVal
        }, function (response) {
            const perPage = $('#oc3ailab-per-page').val() || 10;

            if (response.success) {
                oc3ailab_ReloadTaskTable(1, perPage, oc3ailabCurrentSearch, oc3ailabCurrentFilters , function () {
                    $('#oc3ailab-task-status-msg').html('<div class="alert alert-success">Queueing status updated.</div>');
                });
            } else {
                $('#oc3ailab-task-status-msg').html('<div class="alert alert-danger">Error: ' + response.data.error + '</div>');
            }
        });
    });



$(document).on('click', '.oc3ailab-run-task', function () {
        const $btn = $(this);
        const taskId = $btn.data('task-id');
        const nonce = $btn.data('nonce');
        const $card    = $(`#task-card-${taskId}`);
        const $footer  = $card.find('.card-footer');  
        const $statusMsg = $('#oc3ailab-task-status-msg');

        if (!taskId || !nonce) return;

        //  Disable all run-task buttons
        $('.oc3ailab-run-task').prop('disabled', true);
        $statusMsg.html('');
        $footer.append('<span class="oc3ailab-processing text-muted ms-2">Processing…</span>');
        //oc3ailab-task-loader
        jQuery('#oc3ailab-task-loader').addClass('show');  

        oc3ailab_RunStepLoop(taskId,nonce);
    });
    
    jQuery(document).on('click', '.oc3ailab-show-result-btn', function () {
        const $btn = jQuery(this);
        const taskId = $btn.data('task-id');
        const nonce = $btn.data('nonce');

        $btn.prop('disabled', true);//.text('Loading...');

        jQuery.post(OC3AILAB_TaskAgent.ajax_url, {
            action: 'oc3ailab_fetch_task_result',
            task_id: taskId,
            _ajax_nonce: nonce
        }, function (res) {
            $btn.prop('disabled', false);//.text('Show Result');

            if (res.success) {
                const agentClass = res.data.agent_class;
                const renderer = window.OC3AILAB_AgentRenderers?.[agentClass];

                if (typeof renderer === 'function') {
                    renderer(res);
                } else {
                    alert(`No renderer defined for ${agentClass}`);
                    console.warn(`Missing renderer for ${agentClass}`, res);
                }
            } else {
                alert(res.data.message || 'Error fetching result.');
            }
        });
    });

    jQuery(document).on('click', '.oc3ailab-show-details-btn', function () {
        const $btn = jQuery(this);
        const taskId = $btn.data('task-id');
        const nonce = $btn.data('nonce');

        $btn.prop('disabled', true);//.text('Loading...');

        jQuery.post(OC3AILAB_TaskAgent.ajax_url, {
            action: 'oc3ailab_fetch_task_details',
            task_id: taskId,
            _ajax_nonce: nonce
        }, function (res) {
            $btn.prop('disabled', false);//.text('Show Result');

            if (res.success) {
                const agentClass = res.data.agent_class;
                const renderer = window.OC3AILAB_AgentDetailsRenderers?.[agentClass];

                if (typeof renderer === 'function') {
                    renderer(res);
                } else {
                    alert(`No renderer defined for ${agentClass}`);
                    console.warn(`Missing renderer for ${agentClass}`, res);
                }
            } else {
                alert(res.data.message || 'Error fetching result.');
            }
        });
    });

    


const s4baiag_data_toggle = $('[data-toggle="tooltip"]');
if(s4baiag_data_toggle && typeof $.fn.tooltip === "function" ){
    s4baiag_data_toggle.tooltip();
}


    // Re-enable tooltips after AJAX table reload
    $(document).on('DOMNodeInserted', '#oc3ailab-task-table', function () {
        $('[data-toggle="tooltip"]').tooltip();
    });
    
});




(function ($) {

  function oc3ailabSetStatus(state, text) {
    const $s = $("#oc3ailab-cron-debug-status");

    $s.removeClass("is-hidden");

    if (state === "saving") {
      $s.text("Saving…").css("color", "#6c757d");
      return;
    }

    if (state === "saved") {
      $s.text(text || "Saved").css("color", "#218838");
      setTimeout(() => $s.addClass("is-hidden"), 1800);
      return;
    }

    if (state === "error") {
      $s.text(text || "Error").css("color", "#b32d2e");
      return;
    }
  }

  function oc3ailabSaveSettings(payload) {
    const nonce = $("#oc3ailab_cron_debug_nonce").val();

    oc3ailabSetStatus("saving");

    return $.ajax({
      url: ajaxurl,
      method: "POST",
      dataType: "json",
      data: Object.assign(
        {
          action: "oc3ailab_update_cron_debug_settings",
          nonce: nonce
        },
        payload
      )
    });
  }

  function syncUiState() {
    const cronEnabled  = $("#oc3ailab_agent_cron_enabled").is(":checked");
    const debugEnabled = $("#oc3ailab_cron_debug_enabled").is(":checked");

    // interval only relevant when debug is enabled
    //$("#oc3ailab_cron_debug_interval").prop("disabled", !debugEnabled);
  }

  $(document).on("change", "#oc3ailab_agent_cron_enabled", function () {
    const enabled = $(this).is(":checked") ? 1 : 0;

    oc3ailabSaveSettings({ cron_enabled: enabled })
      .done(function (res) {
        if (res && res.success) {
          oc3ailabSetStatus("saved", enabled ? "Agent cron enabled" : "Agent cron paused");
          syncUiState();
        } else {
          oc3ailabSetStatus("error", "Failed to save");
        }
      })
      .fail(function () {
        oc3ailabSetStatus("error", "AJAX error");
      });
  });

  $(document).on("change", "#oc3ailab_cron_debug_enabled", function () {
    const enabled = $(this).is(":checked") ? 1 : 0;

    oc3ailabSaveSettings({ debug_enabled: enabled })
      .done(function (res) {
        if (res && res.success) {
          oc3ailabSetStatus("saved", enabled ? "Debug enabled" : "Debug disabled");
          syncUiState();
        } else {
          oc3ailabSetStatus("error", "Failed to save");
        }
      })
      .fail(function () {
        oc3ailabSetStatus("error", "AJAX error");
      });
  });

  $(document).on("change", "#oc3ailab_cron_debug_interval", function () {
    const interval = parseInt($(this).val(), 10) || 60;

    oc3ailabSaveSettings({ interval: interval })
      .done(function (res) {
        if (res && res.success) {
          oc3ailabSetStatus("saved", "Interval: " + interval + "s");
        } else {
          oc3ailabSetStatus("error", "Failed to save");
        }
      })
      .fail(function () {
        oc3ailabSetStatus("error", "AJAX error");
      });
  });

  // initial UI sync on page load
  $(function () {
    syncUiState();
  });

})(jQuery);



(function () {
  "use strict";

  function oc3ailabSetResetStatus(msg, type) {
    var el = document.getElementById("oc3ailab-reset-status");
    if (!el) return;

    el.classList.remove("is-hidden", "text-success", "text-danger", "text-muted");
    if (type === "success") el.classList.add("text-success");
    else if (type === "error") el.classList.add("text-danger");
    else el.classList.add("text-muted");

    el.textContent = msg;
  }

  document.addEventListener("click", function (e) {
    var btn = e.target.closest("#oc3ailab_reset_tasks_btn");
    if (!btn) return;

    e.preventDefault();

    if (!window.confirm("This will erase all results, settings and then it sets defaults! Are you sure?")) {
      return;
    }

    // Prevent double-click spam
    if (btn.disabled) return;
    btn.disabled = true;

    oc3ailabSetResetStatus("Processing...", "info");

    var ajaxUrl = (window.ajaxurl) ? window.ajaxurl : (window.OC3AILAB_TaskAgent && OC3AILAB_TaskAgent.ajax_url ? OC3AILAB_TaskAgent.ajax_url : "");
    if (!ajaxUrl) {
      oc3ailabSetResetStatus("AJAX URL not found.", "error");
      btn.disabled = false;
      return;
    }

    // Nonce: prefer an existing global (adjust key names to  plugin)
    var nonce =
      (window.OC3AILAB_TaskAgent && OC3AILAB_TaskAgent.nonce_admin) ? OC3AILAB_TaskAgent.nonce_admin :
      (window.OC3AILAB_TaskAgent && OC3AILAB_TaskAgent.nonce) ? OC3AILAB_TaskAgent.nonce :
      "";

    var fd = new FormData();
    fd.append("action", "oc3ailab_agent_reset");
    var nonce = btn.getAttribute("data-nonce") || "";
        if (nonce) {
          fd.append("nonce", nonce);
        }

    fetch(ajaxUrl, {
      method: "POST",
      credentials: "same-origin",
      body: fd
    })
      .then(function (r) { return r.json(); })
      .then(function (json) {
        if (json && json.success) {
          oc3ailabSetResetStatus("Done.", "success");
          oc3ailab_ReloadTaskTable(1, 10, oc3ailabCurrentSearch, oc3ailabCurrentFilters);
          // Optional: refresh task table if  already have such function/event
          // document.dispatchEvent(new CustomEvent("oc3ailab:tasks-reset"));
        } else {
          var err = (json && json.data && (json.data.error || json.data.message)) ? (json.data.error || json.data.message) : "Reset failed.";
          oc3ailabSetResetStatus(err, "error");
        }
      })
      .catch(function (err) {
        oc3ailabSetResetStatus("Request error: " + (err && err.message ? err.message : err), "error");
      })
      .finally(function () {
        btn.disabled = false;
      });
  });
})();



