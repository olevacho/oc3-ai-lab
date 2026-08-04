jQuery(document).ready(function ($) {
    console.log('oc3ailab seo-readability-rewrite-agent.js loaded');

    window.OC3AILAB_AgentFormHandlers = window.OC3AILAB_AgentFormHandlers || {};
    window.OC3AILAB_AgentRenderers = window.OC3AILAB_AgentRenderers || {};
    window.OC3AILAB_AgentDetailsRenderers = window.OC3AILAB_AgentDetailsRenderers || {};
    window.OC3AILAB_ModalHelper = window.OC3AILAB_ModalHelper || {};

    /**
     * Legacy direct form submit (if  still have #oc3ailab-seo-form on page)
     */
// Form submit (scoped selectors so IDs/names can repeat across multiple agent forms)
$('#oc3ailab-seo-readability-rewrite-agent-form').on('submit', function (e) {
    e.preventDefault();

    const $form = $(this);

    const data = {
        action: 'oc3ailab_seo_readability_rewrite_agent_create_task',

        // IMPORTANT: read values from THIS form only
        nonce: $form.find('[name="nonce"]').val() || $form.find('.oc3ailab-nonce').val() || '',
        post_id: $form.find('[name="post_id"]').val() || '0',

        threshold: $form.find('[name="threshold"]').val() || '',
        custom_prompt: $form.find('[name="custom_prompt"]').val() || '',

        in_queue: $form.find('[name="in_queue"]').is(':checked') ? '1' : '0',
        provider: $form.find('[name="provider"]').val() || '',
        model: $form.find('[name="model"]:visible').val() || '',
        timeout: $form.find('[name="timeout"]').val() || '',
    };

    $.post(OC3AILAB_TaskAgent.ajax_url, data, function (response) {
        const $output = $form.find('.oc3ailab-seo-output');
        const $status = $form.find('.oc3ailab-agent-status');

        // fallback to legacy container if not present
        const $target = $output.length ? $output : ($status.length ? $status : $('#oc3ailab-seo-output'));

        if (response && response.success) {
            $target.html('<div class="alert alert-success">Task Created</div>');

            const perPage = $('#oc3ailab-per-page').val() || 10;
            const newTaskId = response.data.task_id;

            oc3ailab_ReloadTaskTable(1, perPage, function () {
                const row = $('#oc3ailab-task-table').find(`tr[data-task-id="${newTaskId}"]`);
                row.addClass('oc3ailab-new-task');
                setTimeout(() => row.removeClass('oc3ailab-new-task'), 3000);
            });

        } else {
            const err = (response && response.data && (response.data.error || response.data.message))
                ? (response.data.error || response.data.message)
                : 'Unknown error';

            $target.html('<div class="alert alert-danger">Error: ' + err + '</div>');
        }
    });
});


$(document).on('click', '.oc3ailab-apply-preview', function () {
    const $btn = $(this);
    const data = {
        action: $btn.data('action'),
        nonce: $btn.data('nonce'),
        task_id: $btn.data('task-id'),
        post_id: $btn.data('post-id'),
        preview_hash: $btn.data('preview-hash')
    };

    const $status = $('#oc3ailabResultModal').find('.oc3ailab-apply-status');
    $status.html('<div class="alert alert-info">Applying…</div>');

    $.post(OC3AILAB_TaskAgent.ajax_url, data, function (response) {
        if (response && response.success) {
            $status.html('<div class="alert alert-success">Applied.</div>');
        } else {
            const err = (response && response.data && (response.data.error || response.data.message))
                ? (response.data.error || response.data.message)
                : 'Unknown error';
            $status.html('<div class="alert alert-danger">Error: ' + err + '</div>');
        }
    });
});


    /**
     * Modal-based handler (pattern used by  other addon).
     * IMPORTANT: register under the NEW agent class name.
     */
    window.OC3AILAB_AgentFormHandlers['Oc3ailab_SeoReadabilityRewriteAgent'] = function ($form, res) {
    // Strictly scope inputs to THIS form (no global IDs)
    const $cb = $form.find('[name="create_preview_draft"]');
    const $taskId = $form.find('input[name="task_id"]');
    const data = {
        action: 'oc3ailab_seo_readability_rewrite_agent_create_task',

        nonce: ($form.find('[name="nonce"]').val() || '').trim(),
        post_id: ($form.find('[name="post_id"]').val() || '0').toString(),
        dry_run:'1',
        create_preview_draft: ($cb.length && $cb.prop('checked')) ? '1' : '0',
        threshold: ($form.find('[name="threshold"]').val() || '').toString(),
        custom_prompt: ($form.find('[name="custom_prompt"]').val() || '').toString(),

        in_queue: $form.find('[name="in_queue"]').is(':checked') ? '1' : '0',
        provider: $form.find('[name="provider"]').val() || '',
        model: $form.find('[name="model"]:visible').val() || '',
        timeout: ($form.find('[name="timeout"]').val() || '').toString(),
    };
    // Add task_id ONLY if present and > 0
    if ($taskId.length) {
        const tid = parseInt($taskId.val(), 10);
        if (!isNaN(tid) && tid > 0) {
            data.task_id = tid.toString();
        }
    }
    // Prefer per-form output containers (avoid #oc3ailab-seo-output global collisions)
    const $output = $form.find('.oc3ailab-seo-output');
    const $status = $form.find('.oc3ailab-agent-status');
    const $target = $output.length ? $output : ($status.length ? $status : $form);

    $.post(OC3AILAB_TaskAgent.ajax_url, data, function (response) {
        if (response && response.success) {
            $target.html('<div class="alert alert-success">Task Created</div>');

            const perPage = $('#oc3ailab-per-page').val() || 10;
            const newTaskId = response.data.task_id;

            oc3ailab_ReloadTaskTable(1, perPage, function () {
                const row = $('#oc3ailab-task-table').find(`tr[data-task-id="${newTaskId}"]`);
                row.addClass('oc3ailab-new-task');
                setTimeout(() => row.removeClass('oc3ailab-new-task'), 3000);
            });

            // Close modal if this form lives in modal
            const $modal = $form.closest('.modal');
            if ($modal.length) {
                if (window.OC3AILAB_ModalHelper && typeof window.OC3AILAB_ModalHelper.hideModal === 'function') {
                    window.OC3AILAB_ModalHelper.hideModal($modal);
                } else if (typeof $modal.modal === 'function') {
                    $modal.modal('hide');
                }
            }

        } else {
            const err =
                (response && response.data && (response.data.error || response.data.message))
                    ? (response.data.error || response.data.message)
                    : 'Unknown error';

            $target.html('<div class="alert alert-danger">Error: ' + err + '</div>');
        }
    });
};


/**
 * Result renderer (modal)
 */
window.OC3AILAB_AgentRenderers['Oc3ailab_SeoReadabilityRewriteAgent'] = function (res) {
    const html = (res && res.data && res.data.html) ? res.data.html : '';
    const meta = (res && res.data && res.data.meta) ? res.data.meta : {};
    const preview = meta.preview || {};
    const apply = meta.apply || {};
    const copy = meta.copy || {};

    const copyTargetId = (copy && copy.target_id) ? String(copy.target_id) : '';

    const copyBtn = (copyTargetId)
        ? `<a href="#"
              class="btn btn-outline-dark btn-sm mr-2 oc3ailab-copy-result"
              data-target-id="${copyTargetId}">
              ${copy.button_label || 'Copy to clipboard'}
           </a>`
        : '';

    const previewBtn = (preview.preview_link)
        ? `<a class="btn btn-outline-primary btn-sm mr-2" href="${preview.preview_link}" target="_blank" rel="noopener">
                ${preview.button_label || 'Open preview'}
           </a>`
        : '';

    const editBtn = (preview.edit_link)
        ? `<a class="btn btn-outline-secondary btn-sm mr-2" href="${preview.edit_link}" target="_blank" rel="noopener">
                ${preview.edit_label || 'Edit preview'}
           </a>`
        : '';

    const applyBtn = (apply.can_apply)
        ? `<button type="button"
                   class="btn btn-success btn-sm mr-2 oc3ailab-apply-preview"
                   data-action="${apply.action}"
                   data-nonce="${apply.nonce}"
                   data-task-id="${apply.task_id}"
                   data-post-id="${apply.post_id}"
                   data-preview-hash="${apply.preview_hash}">
                ${apply.button_label || 'Apply to original'}
           </button>`
        : '';

    const actionsBar = (copyBtn || previewBtn || editBtn || applyBtn)
        ? `<div class="d-flex flex-wrap align-items-center mb-3">
                ${copyBtn}${previewBtn}${editBtn}${applyBtn}
           </div>`
        : '';

    // 🔑 THIS IS THE CRITICAL FIX:
    // Ensure the element with meta.copy.target_id EXISTS and contains HTML
    const wrappedHtml = copyTargetId
        ? `<div id="${copyTargetId}">${html}</div>`
        : html;

    const modalHTML = `
        <div class="modal fade" id="oc3ailabResultModal" tabindex="-1" role="dialog" aria-hidden="true">
          <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title">Readability Rewrite Result</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span>&times;</span>
                </button>
              </div>
              <div class="modal-body">
                ${actionsBar}
                ${wrappedHtml}
                <div class="oc3ailab-apply-status mt-3"></div>
              </div>
            </div>
          </div>
        </div>`;

    $('#oc3ailabResultModal').remove();
    $('body').append(modalHTML);
    $('#oc3ailabResultModal').modal('show');

    // Call your existing helper EXACTLY
    $('#oc3ailabResultModal')
        .off('click.oc3ailabCopy')
        .on('click.oc3ailabCopy', '.oc3ailab-copy-result', function (e) {
            e.preventDefault();
            const tid = String($(this).data('target-id') || '');
            if (!tid) return;

            if (typeof window.oc3ailabCopyToClipboard === 'function') {
                window.oc3ailabCopyToClipboard(e, tid);
            }
        });
};





    /**
     * Details renderer (modal)
     */
    window.OC3AILAB_AgentDetailsRenderers['Oc3ailab_SeoReadabilityRewriteAgent'] = function (res) {
        const modalHTML = `
            <div class="modal fade" id="oc3ailabDetailModal" tabindex="-1" role="dialog" aria-hidden="true">
              <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title">Readability Rewrite Details</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                      <span>&times;</span>
                    </button>
                  </div>
                  <div class="modal-body">${res.data.html}</div>
                </div>
              </div>
            </div>`;
        $('#oc3ailabDetailModal').remove();
        $('body').append(modalHTML);
        $('#oc3ailabDetailModal').modal('show');
    };
});

