/*
 * Light/dark mode (SDD T4 02.10). The chosen theme is stored in
 * localStorage.theme ('light' | 'dark') and applied as data-bs-theme on <html>.
 * Without a stored choice the device preference (prefers-color-scheme) is used.
 * The first paint is handled by a small inline script in layouts/app.
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'theme';
    var html = document.documentElement;
    var button = document.getElementById('theme-toggle');
    var media = window.matchMedia('(prefers-color-scheme: dark)');

    function stored() {
        try {
            var value = localStorage.getItem(STORAGE_KEY);

            return value === 'dark' || value === 'light' ? value : null;
        } catch (e) {
            return null;
        }
    }

    function apply(theme) {
        html.setAttribute('data-bs-theme', theme);

        if (!button) {
            return;
        }

        var dark = theme === 'dark';
        var icon = button.querySelector('[data-theme-icon]');

        button.setAttribute('aria-pressed', String(dark));
        button.setAttribute('aria-label', dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');

        if (icon) {
            icon.classList.toggle('bx-moon', !dark);
            icon.classList.toggle('bx-sun', dark);
        }
    }

    apply(stored() || (media.matches ? 'dark' : 'light'));

    if (button) {
        button.addEventListener('click', function () {
            var next = html.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';

            try {
                localStorage.setItem(STORAGE_KEY, next);
            } catch (e) { /* storage unavailable */ }

            apply(next);
        });
    }

    media.addEventListener('change', function (event) {
        if (stored() === null) {
            apply(event.matches ? 'dark' : 'light');
        }
    });
})();
