jQuery(document).ready(function ($) {
    window.OC3AILAB_AgentFormHandlers = window.OC3AILAB_AgentFormHandlers || {};
    console.log('oc3ailab seo-compare.js loaded');
    const myprefix = window.OC3AILAB_AgentClassPrefixes['Oc3ailab_SeoCompareUrlsAgent'];
    const myprefix_ = myprefix + '_';
    const myprefix_minus = myprefix + '-';
    const myprefix_id = '#' + myprefix_;
    
    
    // Handle task creation (SEO compare form)
    $('#oc3ailab-seo-urls-form').on('submit', function (e) {
        e.preventDefault();
const $taskId = jQuery('#oc3ailab_seo_urls_task_id');
        
        const data = {
            action: myprefix_ + 'create_compare_task',
            nonce: $(myprefix_id + 'nonce').val(),
            external_url2: $(myprefix_id + 'external_url2').val(),
            external_url1: $(myprefix_id + 'external_url1').val(),
            prompt: $(myprefix_id + 'prompt').val(),
            in_queue: $(myprefix_id + 'in_queue').is(':checked') ? '1' : '0',
            model:$(myprefix_id + 'seourls_model').val(),
            timeout:$(myprefix_id + 'seourls_response_timeout').val(),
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
                $('#' + myprefix_minus + 'seo-urls-output').html('<div class="alert alert-success">Task Created</div>');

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
    
    window.OC3AILAB_AgentFormHandlers['Oc3ailab_SeoCompareUrlsAgent'] = function ($form, res) {
        const $taskId = $form.find('input[name="task_id"]');
        const data = {
            action: myprefix_ + 'create_compare_task',
            nonce: $(myprefix_id + 'nonce').val(),
            external_url2: $(myprefix_id + 'external_url2').val(),
            external_url1: $(myprefix_id + 'external_url1').val(),
            prompt: $(myprefix_id + 'prompt').val(),
            in_queue: $(myprefix_id + 'in_queue').is(':checked') ? '1' : '0',
            model:$(myprefix_id + 'seourls_model').val(),
            timeout:$(myprefix_id + 'seourls_response_timeout').val(),
        };

        if ($taskId.length) {
            const tid = parseInt($taskId.val(), 10);
            if (!isNaN(tid) && tid > 0) {
                data.task_id = tid.toString();
            }
        }
        
    $.post(OC3AILAB_TaskAgent.ajax_url, data, function (response) {
            if (response.success) {
                $('#' + myprefix_minus + 'seo-urls-output').html('<div class="alert alert-success">Task Created</div>');

                const perPage = $('#oc3ailab-per-page').val() || 10;
                const newTaskId = response.data.task_id;

                oc3ailab_ReloadTaskTable(1, perPage, function () {
                    const row = $('#oc3ailab-task-table').find(`tr[data-task-id="${newTaskId}"]`);
                    row.addClass('oc3ailab-new-task');
                    setTimeout(() => row.removeClass('oc3ailab-new-task'), 3000);
                });

                window.OC3AILAB_ModalHelper.hideModal($('#oc3ailabAgentFormModal'));
            } else {
                $('#oc3ailab-seo-output').html('<div class="alert alert-danger">Error: ' + response.data.error + '</div>');
            }
        });
    };
    
    window.OC3AILAB_AgentRenderers = window.OC3AILAB_AgentRenderers || {};

    window.OC3AILAB_AgentRenderers['Oc3ailab_SeoCompareUrlsAgent'] = function (res) {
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

    window.OC3AILAB_AgentDetailsRenderers['Oc3ailab_SeoCompareUrlsAgent'] = function (res) {
        console.log('Oc3ailab_SeoCompareUrlsAgent');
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

window.OC3AILAB_AgentClassPrefixes = window.OC3AILAB_AgentClassPrefixes || {};
window.OC3AILAB_AgentClassPrefixes['Oc3ailab_SeoCompareUrlsAgent'] = 'oc3ailabseourls';



