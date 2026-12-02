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

    // The Starred tab lists starred conversations only (the filter is in the polling URL).
    function isStarredTab() {
        try {
            return new URL(app.getAttribute('data-list-poll-url'), window.location.origin).searchParams.get('filter') === 'starred';
        } catch (e) {
            return false;
        }
    }

    /*
     * A conversation that is no longer starred leaves the Starred tab right away, without a reload.
     * The list version tells polling to drop an answer that started before the removal.
     */
    function removeRow(row) {
        if (!row.isConnected) {
            return;
        }

        app.setAttribute('data-list-version', String(Number(app.getAttribute('data-list-version') || 0) + 1));

        function finish() {
            row.remove();

            if (!list.querySelector('.conversation-row')) {
                list.insertAdjacentHTML('afterbegin', '<div class="conversations-empty"><i class="bx bx-user-voice"></i><p class="mb-0">Belum ada percakapan.</p></div>');
            }
        }

        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            finish();

            return;
        }

        row.style.maxHeight = row.offsetHeight + 'px';
        row.getBoundingClientRect();
        row.classList.add('is-removing');
        window.setTimeout(finish, 260);
    }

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

    // A star that goes back to its old state must not do so silently.
    function notifyFailure(error) {
        if (window.console) {
            window.console.error('Bintang gagal diperbarui', error);
        }

        if (window.Swal) {
            window.Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: 'Bintang gagal diperbarui. Coba lagi.',
                showConfirmButton: false,
                timer: 3000,
            });
        }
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
            var starred = Boolean(data.is_starred);

            render(star, starred);

            if (!starred && isStarredTab()) {
                removeRow(row);
            }
        }).catch(function (error) {
            render(star, wasStarred);
            notifyFailure(error);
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

    // The star in the thread header (inbox-navigation.js) keeps the row of the list in step.
    document.addEventListener('inbox:star-changed', function (event) {
        var row = list.querySelector('[data-conversation-id="' + CSS.escape(event.detail.id) + '"]');
        var star = row ? row.querySelector('[data-row-star]') : null;

        if (!row) {
            return;
        }

        if (star && !star.classList.contains('is-loading')) {
            render(star, event.detail.starred);
        }

        if (!event.detail.starred && isStarredTab()) {
            removeRow(row);
        }
    });
})();
