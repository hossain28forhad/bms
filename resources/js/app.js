import '../css/app.css';

import $ from 'jquery';
import Swal from 'sweetalert2';
import toastr from 'toastr';

window.$ = window.jQuery = $;
window.Swal = Swal;
window.toastr = toastr;

toastr.options = {
    closeButton: true,
    progressBar: true,
    positionClass: 'toast-top-right',
    timeOut: 3000,
};




// AJAX Login Handler
$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
        'Accept': 'application/json',
    }
});

$(document).on('submit', '#loginForm', function (e) {
    e.preventDefault();

    const form = $(this);
    const button = $('#loginBtn');

    button.prop('disabled', true).text('Signing in...');

    $.ajax({
        url: '/login',
        method: 'POST',
        data: form.serialize(),

        success: function (response) {
            toastr.success(response.message);
            window.location.href = response.redirect;
        },

        error: function (xhr) {
            if (xhr.status === 422) {
                const errors = xhr.responseJSON.errors || {};

                Object.values(errors).flat().forEach(function (message) {
                    toastr.error(message);
                });
            } else if (xhr.status === 429) {
                toastr.error('Too many attempts. Please try again later.');
            } else {
                toastr.error(
                    xhr.responseJSON?.message || 'Something went wrong.'
                );
            }
        },

        complete: function () {
            button.prop('disabled', false).text('Sign In');
        }
    });
});
