/*
 * The star on a conversation row (SDD T6, 08.3): a click toggles the star of
 * that conversation (PUT inbox.star) without opening it.
 */
(function () {
    'use strict';

    var app = document.getElementById('inboxApp');
    var list = document.getElementById('conversationList');

    if (!app || !list) {
        return;
    }

    var template = app.getAttribute('data-star-url-template');
    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var pending = {};

    function render(star, starred) {
        var label = starred ? 'Hapus bintang' : 'Beri bintang';

        star.classList.remove('bx-loader-alt', 'bx-spin', 'is-loading');
        star.classList.toggle('bxs-star', starred);
        star.classList.toggle('text-warning', starred);
        star.classList.toggle('bx-star', !starred);
        star.setAttribute('aria-pressed', String(starred));
        star.setAttribute('aria-label', label);
        star.setAttribute('title', label);
        star.removeAttribute('aria-busy');
    }

    // While the request runs the star is a spinner; render() brings the star back.
    function showLoading(star) {
        star.classList.remove('bx-star', 'bxs-star', 'text-warning');
        star.classList.add('bx-loader-alt', 'bx-spin', 'is-loading');
        star.setAttribute('aria-busy', 'true');
        star.setAttribute('title', 'Memproses...');
    }

    function toggle(star) {
        var row = star.closest('.conversation-row');
        var id = row ? row.getAttribute('data-conversation-id') : null;

        if (!id || pending[id]) {
            return;
        }

        pending[id] = true;

        var wasStarred = star.getAttribute('aria-pressed') === 'true';

        showLoading(star);

        fetch(template.replace('__ID__', encodeURIComponent(id)), {
            method: 'PUT',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf,
            },
            credentials: 'same-origin',
        }).then(function (response) {
            return response.ok ? response.json() : Promise.reject(new Error());
        }).then(function (data) {
            render(star, Boolean(data.is_starred));
        }).catch(function () {
            render(star, wasStarred);
        }).then(function () {
            pending[id] = false;
        });
    }

    // The star lives inside the row link, so the click must not follow it.
    list.addEventListener('click', function (event) {
        var star = event.target.closest('[data-row-star]');

        if (star) {
            event.preventDefault();
            toggle(star);
        }
    });

    list.addEventListener('keydown', function (event) {
        var star = event.target.closest('[data-row-star]');

        if (star && (event.key === 'Enter' || event.key === ' ')) {
            event.preventDefault();
            toggle(star);
        }
    });
})();
