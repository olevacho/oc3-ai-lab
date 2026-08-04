jQuery(document).ready(function ($) {
    console.log('oc3ailab seo-compare.js loaded');
    window.OC3AILAB_AgentFormHandlers = window.OC3AILAB_AgentFormHandlers || {};
    window.OC3AILAB_ModalHelper = window.OC3AILAB_ModalHelper || {};
    // Handle task creation (SEO compare form)
    $('#oc3ailab-seo-form').on('submit', function (e) {
        e.preventDefault();

        const data = {
            action: 'oc3ailab_create_compare_task',
            nonce: $('#oc3ailab_nonce').val(),
            post_id: $('#oc3ailab_post_id').val(),
            external_url: $('#oc3ailab_external_url').val(),
            custom_prompt: $('#oc3ailab_custom_prompt').val(),
            in_queue: $('#oc3ailab_in_queue').is(':checked') ? '1' : '0',
            model:$('#oc3ailab_seo_model').val(),
            timeout:$('#oc3ailab_seo_response_timeout').val(),
        };

        $.post(OC3AILAB_TaskAgent.ajax_url, data, function (response) {
            if (response.success) {
                $('#oc3ailab-seo-output').html('<div class="alert alert-success">Task Created</div>');

                const perPage = $('#oc3ailab-per-page').val() || 10;
                const newTaskId = response.data.task_id;

                oc3ailab_ReloadTaskTable(1, perPage, function () {
                    const row = $('#oc3ailab-task-table').find(`tr[data-task-id="${newTaskId}"]`);
                    row.addClass('oc3ailab-new-task');
                    setTimeout(() => row.removeClass('oc3ailab-new-task'), 3000);
                });

            } else {
                $('#oc3ailab-seo-output').html('<div class="alert alert-danger">Error: ' + response.data.error + '</div>');
            }
        });
    });

    window.OC3AILAB_AgentFormHandlers['Oc3ailab_SeoComparePostUrlAgent'] = function ($form, res) {
        const $taskId = $form.find('input[name="task_id"]');
        const data = {
            action: 'oc3ailab_create_compare_task',
            nonce: $('#oc3ailab_nonce').val(),
            post_id: $('#oc3ailab_post_id').val(),
            external_url: $('#oc3ailab_external_url').val(),
            prompt: $('#oc3ailab_prompt').val(),
            in_queue: $('#oc3ailab_in_queue').is(':checked') ? '1' : '0',
            model: $('#oc3ailab_seo_model').val(),
            timeout: $('#oc3ailab_seo_response_timeout').val(),
        };
            // Add task_id ONLY if present and > 0
        if ($taskId.length) {
            const tid = parseInt($taskId.val(), 10);
            if (!isNaN(tid) && tid > 0) {
                data.task_id = tid.toString();
            }
        }

        $.post(OC3AILAB_TaskAgent.ajax_url, data, function (response) {
            if (response.success) {
                $('#oc3ailab-seo-output').html('<div class="alert alert-success">Task Created</div>');

                const perPage = $('#oc3ailab-per-page').val() || 10;
                const newTaskId = response.data.task_id;

                oc3ailab_ReloadTaskTable(1, perPage, function () {
                    const row = $('#oc3ailab-task-table').find(`tr[data-task-id="${newTaskId}"]`);
                    row.addClass('oc3ailab-new-task');
                    setTimeout(() => row.removeClass('oc3ailab-new-task'), 3000);
                });

                window.OC3AILAB_ModalHelper.hideModal($('.oc3ailab-agent-form-modal'));
            } else {
                $('#oc3ailab-seo-output').html('<div class="alert alert-danger">Error: ' + response.data.error + '</div>');
            }
        });
    };
    
    window.OC3AILAB_AgentRenderers = window.OC3AILAB_AgentRenderers || {};

    window.OC3AILAB_AgentRenderers['Oc3ailab_SeoComparePostUrlAgent'] = function (res) {
        const modalHTML = `
            <div class="modal fade" id="oc3ailabResultModal" tabindex="-1" role="dialog" aria-hidden="true">
              <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title">SEO Compare Result</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                      <span>&times;</span>
                    </button>
                  </div>
                  <div class="modal-body">${res.data.html}</div>
                </div>
              </div>
            </div>`;
        jQuery('#oc3ailabResultModal').remove();
        jQuery('body').append(modalHTML);
        jQuery('#oc3ailabResultModal').modal('show');
    };

    window.OC3AILAB_AgentDetailsRenderers = window.OC3AILAB_AgentDetailsRenderers || {};

    window.OC3AILAB_AgentDetailsRenderers['Oc3ailab_SeoComparePostUrlAgent'] = function (res) {
        console.log('Oc3ailab_SeoComparePostUrlAgent');
        const modalHTML = `
            <div class="modal fade" id="oc3ailabDetailModal" tabindex="-1" role="dialog" aria-hidden="true">
              <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title">SEO Compare Details</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                      <span>&times;</span>
                    </button>
                  </div>
                  <div class="modal-body">${res.data.html}</div>
                </div>
              </div>
            </div>`;
        jQuery('#oc3ailabDetailModal').remove();
        jQuery('body').append(modalHTML);
        jQuery('#oc3ailabDetailModal').modal('show');
    };

});

document.addEventListener('click', function (e) {
  const btn = e.target.closest('[data-oc3ailab-use-default-prompt]');
  if (!btn) return;

  const form = btn.closest('form');
  if (!form) return;

  const ta = form.querySelector('textarea[name="prompt"]');
  if (!ta) return;

  ta.value = btn.getAttribute('data-default-prompt') || '';
  ta.focus();
});
