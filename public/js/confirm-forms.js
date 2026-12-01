/*
 * Confirmation dialog for destructive forms: <form data-confirm="Pesan konfirmasi">.
 * Uses SweetAlert2 when available and falls back to submitting normally.
 */
(function () {
    'use strict';

    document.addEventListener('submit', function (event) {
        var form = event.target;
        var message = form.getAttribute ? form.getAttribute('data-confirm') : null;

        if (!message || !window.Swal || form.dataset.confirmed === 'true') {
            return;
        }

        event.preventDefault();

        var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';

        window.Swal.fire({
            title: 'Apakah Anda yakin?',
            text: message,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, lanjutkan',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc3545',
            background: dark ? '#2b2c40' : undefined,
            color: dark ? '#e6e8f5' : undefined,
        }).then(function (result) {
            if (result.isConfirmed) {
                form.dataset.confirmed = 'true';
                HTMLFormElement.prototype.submit.call(form);
            }
        });
    });
})();
