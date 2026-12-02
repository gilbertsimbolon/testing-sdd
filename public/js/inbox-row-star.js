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

        star.classList.toggle('bxs-star', starred);
        star.classList.toggle('text-warning', starred);
        star.classList.toggle('bx-star', !starred);
        star.setAttribute('aria-pressed', String(starred));
        star.setAttribute('aria-label', label);
        star.setAttribute('title', label);
    }

    function toggle(star) {
        var row = star.closest('.conversation-row');
        var id = row ? row.getAttribute('data-conversation-id') : null;

        if (!id || pending[id]) {
            return;
        }

        pending[id] = true;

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
            /* the star keeps its state */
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
