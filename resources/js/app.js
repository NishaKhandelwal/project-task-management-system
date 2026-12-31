import Alpine from 'alpinejs';
import $ from 'jquery';
import './comments';
import './preview';
import { uploadFromModal, hasQueuedFiles } from './attachments';
window.Alpine = Alpine;
window.$ = window.jQuery = $;

Alpine.start();

// Existing client-side password confirmation validation.
document.querySelectorAll('[data-password-form]').forEach((form) => {
    const passwordInput = form.querySelector('input[name="password"]');
    const confirmationInput = form.querySelector('[data-password-confirmation]');

    if (!passwordInput || !confirmationInput) return;

    const validatePasswordConfirmation = () => {
        if (confirmationInput.value === '') {
            confirmationInput.setCustomValidity('');
            return;
        }

        if (passwordInput.value !== confirmationInput.value) {
            confirmationInput.setCustomValidity(
                'The password confirmation does not match.'
            );
        } else {
            confirmationInput.setCustomValidity('');
        }
    };

    passwordInput.addEventListener('input', validatePasswordConfirmation);
    confirmationInput.addEventListener('input', validatePasswordConfirmation);

    validatePasswordConfirmation();
});

// Configure headers for AJAX requests.
$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute('content'),
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
    }
});

// Display a message on pages that have an AJAX feedback area.
function showAjaxMessage(message, type = 'error') {
    const feedback = $('#ajax-feedback');

    if (!feedback.length) {
        alert(message);
        return;
    }

    feedback.empty().append(
        $('<p>').addClass(type).text(message)
    );
}

// Keep search and filter controls in sync with the current URL.
function syncFilterForm(url) {
    const parsedUrl = new URL(url, window.location.origin);

    $('[data-ajax-list-form]').each(function () {
        $(this).find('input[name], select[name], textarea[name]').each(function () {
            const value = parsedUrl.searchParams.get(this.name) ?? '';
            $(this).val(value);
        });
    });
}

// Load only the list content, not the whole page.
function loadAjaxList(url, updateHistory = true) {
    return $.ajax({
        url: url,
        method: 'GET',
        dataType: 'json'
    })
        .done(function (response) {
            $('#ajax-list-container').html(response.html);
            $('#ajax-feedback').empty();

            if (updateHistory) {
                window.history.pushState({}, '', url);
            }
        })
        .fail(function () {
            showAjaxMessage('Unable to load the list. Please try again.');
        });
}

// AJAX search and filtering.
$(document).on('submit', '[data-ajax-list-form]', function (event) {
    event.preventDefault();

    const form = $(this);
    const url = form.attr('action');
    const query = form.serialize();
    const requestUrl = query ? `${url}?${query}` : url;

    loadAjaxList(requestUrl);
});

// Clear search and filters.
$(document).on('click', '[data-ajax-clear]', function (event) {
    event.preventDefault();

    const link = $(this);
    const form = link.closest('form');

    if (form.length) {
        form[0].reset();
    }

    loadAjaxList(link.attr('href'));
});

// AJAX pagination.
$(document).on('click', '#ajax-list-container .pagination a', function (event) {
    event.preventDefault();

    loadAjaxList($(this).attr('href'));
});
function finishTaskModal(form, message) {
    document.getElementById('task-modal').close();
    form[0].reset();
    form.find('input[name="_method"]').remove();
    loadAjaxList(window.location.href).done(() => showAjaxMessage(message, 'success'));
}
// AJAX create and edit forms.
$(document).on('submit', '[data-ajax-form]', function (event) {
    event.preventDefault();

    const form = $(this);
    const submitButtons = form.find(':submit');
    if (form.data('uploading')) return;
    // The task is already saved; only the file needs another try.
    const pendingId = form.data('pendingTaskId');
    if (pendingId) {
        const done = (message) => finishTaskModal(form, message);
        if (hasQueuedFiles(form)) {
            uploadFromModal(form, pendingId, done);
        } else {
            form.removeData('pendingTaskId');
            done('Task saved without a file.');
        }
        return;
    }

    // Clear previous validation messages.
    form.find('[data-error-for]').text('');
    form.find('.ajax-form-error').remove();

    submitButtons.prop('disabled', true);

    $.ajax({
        url: form.attr('action'),

        // Keep the actual request as POST.
        // Laravel reads _method=PUT from an edit form.
        method: form.attr('method').toUpperCase(),

        data: form.serialize(),
        dataType: 'json',

        success: function (response) {
            const fileInput = form.find('[data-attachment-input]')[0];

            if (form.attr('id') === 'task-modal-form' && hasQueuedFiles(form)) {
                const taskId = response.task_id || form.attr('action').split('/').pop();
                uploadFromModal(form, taskId, (message) => finishTaskModal(form, message));
                return;
            }
            if (response.redirect_url) {
                window.location.href = response.redirect_url;
                return;
            }

            if (
                form.attr('id') === 'project-modal-form' ||
                form.attr('id') === 'task-modal-form' ||
                form.attr('id') === 'admin-project-modal-form'
            ) {
                const formId = form.attr('id');

                const modalId = formId === 'task-modal-form'
                    ? 'task-modal'
                    : formId === 'admin-project-modal-form'
                        ? 'admin-project-modal'
                        : 'project-modal';

                const modal = document.getElementById(modalId);

                modal.close();
                form[0].reset();

                form.find('input[name="_method"]').remove();

                // Reload the Admin Dashboard to update its project list and statistics.
                if (formId === 'admin-project-modal-form') {
                    window.location.reload();
                    return;
                }

                loadAjaxList(window.location.href).done(function () {
                    showAjaxMessage(response.message, 'success');
                });
            }
            
        },
        error: function (xhr) {
            const response = xhr.responseJSON;

            if (xhr.status === 422 && response) {
                if (response.errors) {
                    $.each(response.errors, function (field, messages) {
                        const errorElement = form
                            .find('[data-error-for]')
                            .filter(function () {
                                return $(this).attr('data-error-for') === field;
                            });

                        errorElement.text(messages[0]);
                    });
                } else if (response.message) {
                    form.prepend(
                        $('<p>')
                            .addClass('error ajax-form-error')
                            .text(response.message)
                    );
                }

                return;
            }

            if (xhr.status === 403) {
                form.prepend(
                    $('<p>')
                        .addClass('error ajax-form-error')
                        .text('You do not have permission to do this.')
                );

                return;
            }

            if (xhr.status === 401 || xhr.status === 419) {
                form.prepend(
                    $('<p>')
                        .addClass('error ajax-form-error')
                        .text('Your session or authorization may have expired. Please sign in again.')
                );

                return;
            }

            form.prepend(
                $('<p>')
                    .addClass('error ajax-form-error')
                    .text('Something went wrong. Please try again.')
            );
        },

        complete: function () {
            submitButtons.prop('disabled', false);
        }
    });
});

// AJAX delete.
$(document).on('submit', '[data-ajax-delete]', function (event) {
    event.preventDefault();

    const form = $(this);

    if (!confirm(form.data('confirm'))) {
        return;
    }

    const submitButton = form.find(':submit');
    submitButton.prop('disabled', true);

    $.ajax({
        url: form.attr('action'),

        // The serialized form includes _method=DELETE.
        method: 'POST',

        data: form.serialize(),
        dataType: 'json',

        success: function (response) {
            // Retain search/filter values but return to page one.
            const refreshUrl = new URL(window.location.href);
            refreshUrl.searchParams.delete('page');

            window.history.replaceState(
                {},
                '',
                refreshUrl.pathname + refreshUrl.search + refreshUrl.hash
            );

            loadAjaxList(refreshUrl.toString(), false).done(function () {
                showAjaxMessage(
                    response.message || 'Deleted successfully.',
                    'success'
                );
            });
        },

        error: function (xhr) {
            const message = xhr.responseJSON?.message
                || 'Unable to delete this item. Please try again.';

            showAjaxMessage(message, 'error');
        },

        complete: function () {
            submitButton.prop('disabled', false);
        }
    });
});
// Open the modal for creating a project.
$(document).on('click', '[data-open-project-modal]', function () {
    const modal = document.getElementById('project-modal');
    const form = $('#project-modal-form');

    form[0].reset();
    form.attr('action', form.data('store-url') || '/projects');

    // Remove PUT method spoofing when creating a project.
    form.find('input[name="_method"]').remove();

    form.find('[data-error-for]').text('');
    form.find('.ajax-form-error').remove();

    $('#project-modal-title').text('Create Project');
    $('#project-modal-submit').text('Create Project');

    modal.showModal();
});

// Open the modal with existing details for editing.
$(document).on('click', '[data-edit-project]', function () {
    const button = $(this);
    const form = $('#project-modal-form');
    const modal = document.getElementById('project-modal');

    form[0].reset();

    form.attr('action', button.attr('data-update-url'));

    // Add PUT method spoofing for Laravel.
    form.find('input[name="_method"]').remove();

    $('<input>', {
        type: 'hidden',
        name: '_method',
        value: 'PUT'
    }).appendTo(form);

    $('#modal-project-name').val(button.attr('data-name'));
    $('#modal-project-description').val(button.attr('data-description'));
    $('#modal-project-owner').val(button.attr('data-owner-id'));

    form.find('[data-error-for]').text('');
    form.find('.ajax-form-error').remove();

    $('#project-modal-title').text('Edit Project');
    $('#project-modal-submit').text('Update Project');

    modal.showModal();
});

// Close the modal.
$(document).on('click', '[data-close-project-modal]', function () {
    document.getElementById('project-modal').close();
});
// Open the modal for creating a task.
$(document).on('click', '[data-open-task-modal]', function () {
    const modal = document.getElementById('task-modal');
    const form = $('#task-modal-form');

    form[0].reset();

    form.attr('action', form.attr('data-store-url'));

    // Remove PUT method spoofing when creating a task.
    form.find('input[name="_method"]').remove();

    form.find('[data-error-for]').text('');
    form.find('.ajax-form-error').remove();

    $('#task-modal-title').text('Create Task');
    $('#task-modal-submit').text('Create Task');

    modal.showModal();
});

// Open the modal with existing task details for editing.
$(document).on('click', '[data-edit-task]', function () {
    const button = $(this);
    const form = $('#task-modal-form');
    const modal = document.getElementById('task-modal');

    form[0].reset();

    form.attr('action', button.attr('data-update-url'));

    // Add PUT method spoofing for Laravel.
    form.find('input[name="_method"]').remove();

    $('<input>', {
        type: 'hidden',
        name: '_method',
        value: 'PUT'
    }).appendTo(form);

    // Populate the form with existing task details.
    $('#modal-task-project').val(button.attr('data-project-id'));
    $('#modal-task-title').val(button.attr('data-title'));
    $('#modal-task-description').val(button.attr('data-description'));
    $('#modal-task-status').val(button.attr('data-status'));
    $('#modal-task-due-date').val(button.attr('data-due-date'));
    // Populate the existing assignee for administrators.
    $('#modal-task-assignee').val(button.attr('data-assignee-id'));

    form.find('[data-error-for]').text('');
    form.find('.ajax-form-error').remove();

    $('#task-modal-title').text('Edit Task');
    $('#task-modal-submit').text('Update Task');

    modal.showModal();
});

// Close the Task modal.
$(document).on('click', '[data-close-task-modal]', function () {
    document.getElementById('task-modal').close();
});
// Support the browser's back and forward buttons.
window.addEventListener('popstate', function () {
    if ($('#ajax-list-container').length) {
        syncFilterForm(window.location.href);
        loadAjaxList(window.location.href, false);
    }
});

// New assignment pop-up and one-minute highlight.
const newTasks = document.querySelector('meta[name="new-tasks"]');

if (newTasks) {
    const key = `new-tasks-${newTasks.dataset.user}`;

    const highlightNewTasks = () => {
        const until = JSON.parse(sessionStorage.getItem(key) || '{}');

        $('[data-task-id]').each(function () {
            const left = (until[this.dataset.taskId] || 0) - Date.now();

            if (left > 0) {
                const card = $(this).addClass('task-new');
                setTimeout(() => card.removeClass('task-new'), left);
            }
        });
    };

    const checkNewTasks = () => $.post(newTasks.content).done(({ tasks }) => {
        const until = JSON.parse(sessionStorage.getItem(key) || '{}');

        tasks.forEach((task) => {
            until[task.id] = Date.now() + 20000;
        });
        sessionStorage.setItem(key, JSON.stringify(until));

        if (tasks.length) {
            const text = tasks.length === 1
                ? `New task assigned: ${tasks[0].title}`
                : `${tasks.length} new tasks assigned to you`;
            const link = tasks.length === 1 ? `/tasks/${tasks[0].id}` : '/tasks';
            const toast = $('<a class="toast" role="status">').attr('href', link).text(text);

            $('body').append(toast);
            setTimeout(() => toast.remove(), 8000);
        }

        highlightNewTasks();
    });

    $(checkNewTasks);
    // Re-apply after the list is reloaded by AJAX.
    $(document).ajaxComplete((event, xhr, settings) => {
        if (settings.type === 'GET') setTimeout(highlightNewTasks);
    });
}

// Admin dashboard tabs
$(function () {
    $('[data-admin-tabs]').each(function () {
        const container = $(this);
        const tabs = container.find('[data-admin-tab]');
        const panels = container.find('[data-admin-panel]');

        tabs.on('click', function () {
            const selectedTab = $(this).attr('data-admin-tab');

            tabs.each(function () {
                const isActive =
                    $(this).attr('data-admin-tab') === selectedTab;

                $(this)
                    .attr('aria-selected', isActive ? 'true' : 'false')
                    .attr('tabindex', isActive ? '0' : '-1')
                    .toggleClass('active', isActive);
            });

            panels.each(function () {
                const isActive =
                    $(this).attr('data-admin-panel') === selectedTab;

                $(this).prop('hidden', !isActive);
            });
        });
    });
    // Open the admin project creation modal.
    $(document).on('click', '[data-open-admin-project-modal]', function () {
        const modal = document.getElementById('admin-project-modal');
        const form = $('#admin-project-modal-form');

        form[0].reset();
        form.find('[data-error-for]').text('');
        form.find('.ajax-form-error').remove();

        modal.showModal();
    });

    // Close the admin project creation modal.
    $(document).on('click', '[data-close-admin-project-modal]', function () {
        document.getElementById('admin-project-modal').close();
    });
});


