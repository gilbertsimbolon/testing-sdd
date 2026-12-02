/*
 * Copyable values in the right panel (SDD T6, 08.5): a click on an element with
 * data-copy copies its value. The panel is loaded after the page, so the handler is delegated.
 */
(function () {
    'use strict';

    function fallbackCopy(text) {
        var area = document.createElement('textarea');

        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();

        try {
            return document.execCommand('copy');
        } catch (e) {
            return false;
        } finally {
            document.body.removeChild(area);
        }
    }

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text).then(function () { return true; }, function () { return fallbackCopy(text); });
        }

        return Promise.resolve(fallbackCopy(text));
    }

    function flash(button, copied) {
        button.classList.toggle('is-copied', copied);
        button.setAttribute('title', copied ? 'Tersalin' : 'Gagal menyalin');

        window.setTimeout(function () {
            button.classList.remove('is-copied');
            button.setAttribute('title', 'Klik untuk menyalin');
        }, 1200);
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest ? event.target.closest('[data-copy]') : null;

        if (!button) {
            return;
        }

        event.preventDefault();
        copyText(button.getAttribute('data-copy') || '').then(function (copied) { flash(button, copied); });
    });
}());
