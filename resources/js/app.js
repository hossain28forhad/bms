import '../css/app.css';

import $ from 'jquery';
import Swal from 'sweetalert2';
import toastr from 'toastr';

import DataTable from 'datatables.net-dt';
import 'datatables.net-dt/css/dataTables.dataTables.css';

window.$ = window.jQuery = $;
window.Swal = Swal;
window.toastr = toastr;
window.DataTable = DataTable;

toastr.options = {
    closeButton: true,
    progressBar: true,
    positionClass: 'toast-top-right',
    timeOut: 3000,
};

// AJAX CSRF setup
$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
        'Accept': 'application/json',
    }
});

// AJAX Login Handler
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

// BMS Theme and Mobile Sidebar
function initializeBMSLayout() {
    const root = document.documentElement;

    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const themeLabel = document.getElementById('themeLabel');

    const sidebar = document.getElementById('bmsSidebar');
    const menuToggle = document.getElementById('menuToggle');

    if (themeToggle && themeIcon && themeLabel) {
        let savedTheme = 'light';

        try {
            savedTheme = localStorage.getItem('bms-theme') || 'light';
        } catch (error) {
            console.warn('Theme storage unavailable:', error);
        }

        function setTheme(theme) {
            const selectedTheme = theme === 'dark' ? 'dark' : 'light';

            root.setAttribute('data-theme', selectedTheme);

            themeIcon.textContent = selectedTheme === 'dark' ? '☀' : '☾';
            themeLabel.textContent = selectedTheme === 'dark' ? 'Light' : 'Dark';

            try {
                localStorage.setItem('bms-theme', selectedTheme);
            } catch (error) {
                console.warn('Could not save theme:', error);
            }
        }

        setTheme(savedTheme);

        themeToggle.addEventListener('click', function () {
            const currentTheme = root.getAttribute('data-theme');
            setTheme(currentTheme === 'dark' ? 'light' : 'dark');
        });
    }

    if (sidebar && menuToggle) {
        menuToggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
        });

        // Close sidebar after clicking outside on mobile
        document.addEventListener('click', function (event) {
            const isMobile = window.matchMedia('(max-width: 768px)').matches;

            if (
                isMobile &&
                sidebar.classList.contains('open') &&
                !sidebar.contains(event.target) &&
                !menuToggle.contains(event.target)
            ) {
                sidebar.classList.remove('open');
            }
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeBMSLayout);
} else {
    initializeBMSLayout();
}
