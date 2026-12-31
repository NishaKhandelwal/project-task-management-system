import $ from 'jquery';
import Dropzone from 'dropzone';
import 'dropzone/dist/dropzone.css';
import '../css/attachments.css';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;
const dropzoneIn = (container) => container.find('[data-dropzone]')[0]?.dropzone;
const noticeIn = (dz) => $(dz.element).siblings('[data-attachment-error]');

// A compact row in place of Dropzone's large tile.
const rowTemplate = `
    <div class="upload-row">
        <span class="upload-icon"><img data-dz-thumbnail alt=""></span>
        <div class="upload-info">
            <span class="upload-name" data-dz-name></span>
            <small data-dz-size></small>
            <small class="error" data-dz-errormessage></small>
        </div>
        <div class="upload-bar"><span data-dz-uploadprogress></span></div>
        <small class="upload-status">Waiting</small>
    </div>`;

function showProgress(dz) {
    const set = (file, text, saving = false) => {
        file.previewElement.querySelector('.upload-status').textContent = text;
        file.previewElement.classList.toggle('upload-saving', saving);
    };

    dz.on('sending', (file) => set(file, '0%'));
    dz.on('uploadprogress', (file, progress) => {
        // At 100% the browser has sent the file, but the server is still saving it.
        if (progress < 100) set(file, `${Math.round(progress)}%`);
        else set(file, 'Saving…', true);
    });
    dz.on('success', (file) => set(file, 'Done'));
    dz.on('error', (file) => set(file, 'Failed'));
}

// Files still waiting, including ones that failed and can be retried.
const pendingFiles = (dz) => dz.files.filter((file) => file.accepted && file.status !== Dropzone.SUCCESS);

export const hasQueuedFiles = (form) => pendingFiles(dropzoneIn(form)).length > 0;

function serverError(status, body) {
    if (status === 422) return Object.values(body?.errors || {})[0]?.[0] || 'This file is not allowed.';
    if (status === 413) return 'The file is too large.';
    if (status === 401 || status === 419) return 'Your session expired. Please reload and sign in again.';
    if (status === 403) return 'You are not allowed to do this.';
    return 'The file could not be saved. Please try again.';
}

function createDropzone(element) {
    const uploadUrl = element.dataset.url; // only set on the task page

    const dz = new Dropzone(element, {
        url: uploadUrl || '#', // the modal sets this after saving the task
        paramName: 'file',
        previewTemplate: rowTemplate,
        thumbnailWidth: 72,
        thumbnailHeight: 72,
        acceptedFiles: element.dataset.types,
        maxFilesize: Number(element.dataset.maxMb),
        filesizeBase: 1024,
        // One at a time, so requests never refresh the OAuth token in parallel.
        parallelUploads: 1,
        autoProcessQueue: Boolean(uploadUrl),
        addRemoveLinks: true,
        timeout: 60000,
        hiddenInputContainer: element.parentElement, // keeps it usable inside <dialog>
        headers: { 'X-CSRF-TOKEN': csrf() },
        dictInvalidFileType: `only ${element.dataset.types.replaceAll('.', '').replaceAll(',', ', ').toUpperCase()} files are allowed.`,
        dictFileTooBig: 'it is {{filesize}} MB and the limit is {{maxFilesize}} MB.',
        accept: (file, done) => done(file.size === 0 ? 'the file is empty.' : undefined),
    });

    showProgress(dz);

    const clearNotice = () => noticeIn(dz).empty();
    element.addEventListener('click', clearNotice);
    dz.on('drop', clearNotice);

    dz.on('error', (file, message, xhr) => {
        const reason = xhr ? serverError(xhr.status, message) : message;
        // A file that breaks the rules is dropped; other failures can be retried.
        const rejected = !file.accepted || xhr?.status === 422 || xhr?.status === 413;
        const advice = rejected ? 'Please choose another file.' : 'Please try again.';

        noticeIn(dz).append($('<p>').text(`"${file.name}" was not uploaded: ${reason} ${advice}`));

        if (rejected) {
            setTimeout(() => dz.removeFile(file), 0);
        } else {
            $(file.previewElement).find('[data-dz-errormessage]').text(reason);
            if (uploadUrl) {
                noticeIn(dz).append('<button type="button" data-attachment-retry>Retry</button>');
            }
        }
    });

    if (uploadUrl) {
        dz.on('success', (file, response) => {
            $(element).closest('[data-attachments]').find('[data-attachment-list]').html(response.html);
            dz.removeFile(file);
        });
    }
}

function retryFailed(dz) {
    pendingFiles(dz)
        .filter((file) => file.status === Dropzone.ERROR)
        .forEach((file) => {
            file.status = Dropzone.QUEUED;
            file.previewElement.classList.remove('dz-error', 'dz-complete');
        });
}

// Stop listening for the end of a modal upload.
function detach(dz) {
    if (!dz.finish) return;
    dz.off('queuecomplete', dz.finish);
    dz.off('error', dz.markFailed);
    dz.finish = null;
    dz.options.autoProcessQueue = false;
}

// Used by the task modal after the task itself has been saved.
export function uploadFromModal(form, taskId, onDone) {
    const dz = dropzoneIn(form);
    const button = form.find('#task-modal-submit');
    let failed = false;

    form.data('uploading', true);
    button.prop('disabled', true).text('Uploading…');
    noticeIn(dz).empty();

    dz.markFailed = () => { failed = true; };
    dz.finish = () => {
        detach(dz);
        form.removeData('uploading');
        button.prop('disabled', false);

        if (failed) {
            form.data('pendingTaskId', taskId);
            noticeIn(dz).prepend('<p>Your task was saved, but not every file was uploaded.</p>');
            button.text(pendingFiles(dz).length ? 'Retry upload' : 'Save');
            return;
        }

        form.removeData('pendingTaskId');
        onDone('Task saved and files uploaded.');
    };

    dz.on('error', dz.markFailed);
    dz.on('queuecomplete', dz.finish);
    retryFailed(dz);
    dz.options.url = `/tasks/${taskId}/attachments`;
    dz.options.autoProcessQueue = true;
    dz.processQueue();
}

function loadList(box, url) {
    const list = box.find('[data-attachment-list]').text('Loading files…');

    $.ajax({ url, dataType: 'json' })
        .done((response) => list.html(response.html))
        .fail(() => list.text('Could not load the files.'));
}

$(document).on('click', '[data-attachment-retry]', function () {
    const dz = dropzoneIn($(this).closest('[data-attachments]'));
    noticeIn(dz).empty();
    retryFailed(dz);
    dz.processQueue();
});

$(document).on('click', '[data-attachment-delete]', function () {
    if (!confirm('Delete this file?')) return;

    const button = $(this).prop('disabled', true);
    const list = button.closest('[data-attachment-list]');

    $.ajax({ url: button.data('url'), method: 'POST', data: { _method: 'DELETE' }, dataType: 'json' })
        .done((response) => list.html(response.html))
        .fail((xhr) => {
            alert(serverError(xhr.status, xhr.responseJSON));
            button.prop('disabled', false);
        });
});

// Reset the modal's attachment area each time it opens.
$(document).on('click', '[data-open-task-modal], [data-edit-task]', function () {
    const form = $('#task-modal-form').removeData('pendingTaskId').removeData('uploading');
    const box = form.find('[data-attachments]');
    const dz = dropzoneIn(form);

    detach(dz);
    dz.removeAllFiles(true);
    noticeIn(dz).empty();
    form.find('#task-modal-submit').prop('disabled', false);
    box.find('[data-attachment-list]').empty();

    if ($(this).is('[data-edit-task]')) {
        loadList(box, `${$(this).attr('data-update-url')}/attachments`);
    }
});

$(function () {
    $('[data-dropzone]').each(function () {
        createDropzone(this);
    });

    // Load the file list on the task page.
    $('[data-attachment-list][data-url]').each(function () {
        loadList($(this).closest('[data-attachments]'), $(this).data('url'));
    });
});