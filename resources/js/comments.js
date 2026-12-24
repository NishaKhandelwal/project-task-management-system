import $ from 'jquery';
import '../css/comments.css';

function errorMessage(xhr) {
    if (xhr.status === 422) {
        return xhr.responseJSON?.errors?.body?.[0] || 'Please check your comment.';
    }
    if (xhr.status === 403) {
        return 'You do not have permission to do this.';
    }
    if (xhr.status === 401 || xhr.status === 419) {
        return 'Your session has expired. Please reload and sign in again.';
    }
    return 'Something went wrong. Please try again.';
}

// Load existing comments when the page opens.
$(function () {
    $('[data-comments]').each(function () {
        const list = $(this).find('[data-comments-list]');

        $.ajax({ url: $(this).data('url'), dataType: 'json' })
            .done((response) => list.html(response.html))
            .fail((xhr) => list.text(errorMessage(xhr)));
    });
});

// Post, reply, edit and delete without reloading the page.
$(document).on('submit', '[data-comment-form]', function (event) {
    event.preventDefault();

    const form = $(this);
    const button = form.find(':submit');
    const error = form.find('[data-comment-error]');
    const list = form.closest('[data-comments]').find('[data-comments-list]');

    if (form.data('confirm') && !confirm(form.data('confirm'))) return;

    error.text('');
    button.prop('disabled', true);

    $.ajax({
        url: form.attr('action'),
        method: 'POST', // _method carries PUT or DELETE
        data: form.serialize(),
        dataType: 'json'
    })
        .done((response) => {
            form[0].reset();
            list.html(response.html);
        })
        .fail((xhr) => error.text(errorMessage(xhr)))
        .always(() => button.prop('disabled', false));
});
