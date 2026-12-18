import Alpine from 'alpinejs';
import $ from 'jquery';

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

// AJAX create and edit forms.
$(document).on('submit', '[data-ajax-form]', function (event) {
    event.preventDefault();

    const form = $(this);
    const submitButtons = form.find(':submit');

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
            if (response.redirect_url) {
                window.location.href = response.redirect_url;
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

            if (xhr.status === 401 || xhr.status === 403) {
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

// Support the browser's back and forward buttons.
window.addEventListener('popstate', function () {
    if ($('#ajax-list-container').length) {
        syncFilterForm(window.location.href);
        loadAjaxList(window.location.href, false);
    }
});
