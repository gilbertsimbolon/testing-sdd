/*
 * Switching tab, filter or sort in the conversation list (SDD T6, 08.3) without
 * a page reload: the list shows skeleton rows right away, the target page is
 * fetched and only the list, the tabs, the filter/sort buttons and the polling
 * URL are replaced. Any problem falls back to a normal page load.
 */
(function () {
    'use strict';

    var SKELETON_ROWS = 7;
    var MIN_SKELETON_MS = 250;

    var app = document.getElementById('inboxApp');
    var list = document.getElementById('conversationList');

    if (!app || !list) {
        return;
    }

    var controller = null;

    function skeletonRows() {
        var rows = '';

        for (var i = 0; i < SKELETON_ROWS; i++) {
            rows += '<div class="conversation-skeleton-row">'
                + '<span class="skeleton-line conversation-skeleton-avatar"></span>'
                + '<div class="conversation-skeleton-body">'
                + '<span class="skeleton-line ' + (i % 2 === 0 ? 'w-50' : 'w-75') + '"></span>'
                + '<span class="skeleton-line ' + (i % 3 === 0 ? 'w-75' : '') + '"></span>'
                + '</div></div>';
        }

        return '<div class="conversation-skeleton" role="status" aria-label="Memuat percakapan">' + rows + '</div>';
    }

    function replaceFrom(doc, selector) {
        var fresh = doc.querySelector(selector);
        var current = document.querySelector(selector);

        if (fresh && current) {
            current.replaceWith(fresh);
        }
    }

    function markActiveRow() {
        var activeId = app.getAttribute('data-active-conversation-id') || '';

        list.querySelectorAll('.conversation-row').forEach(function (row) {
            row.classList.toggle('bg-label-primary', activeId !== '' && row.getAttribute('data-conversation-id') === activeId);
        });
    }

    function swap(doc) {
        var freshList = doc.getElementById('conversationList');
        var freshApp = doc.getElementById('inboxApp');

        // A login page or an error page has no list: let the browser show it.
        if (!freshList || !freshApp) {
            throw new Error('not a list page');
        }

        replaceFrom(doc, '.conversation-tabs');
        replaceFrom(doc, '.conversation-list-actions');
        replaceFrom(doc, '#inboxSearchForm');
        app.setAttribute('data-list-poll-url', freshApp.getAttribute('data-list-poll-url'));

        list.innerHTML = freshList.innerHTML;
        markActiveRow();
    }

    function load(url, push) {
        if (controller) {
            controller.abort();
        }

        var current = new AbortController();

        controller = current;
        app.setAttribute('data-list-loading', '1');
        list.setAttribute('aria-busy', 'true');
        list.innerHTML = skeletonRows();
        list.scrollTop = 0;

        // Keep the skeleton visible long enough to read as a transition, not a flicker.
        var minimum = new Promise(function (resolve) { window.setTimeout(resolve, MIN_SKELETON_MS); });

        fetch(url, {
            headers: { 'Accept': 'text/html' },
            credentials: 'same-origin',
            cache: 'no-store',
            signal: current.signal,
        }).then(function (response) {
            if (!response.ok || (response.headers.get('Content-Type') || '').indexOf('text/html') === -1) {
                throw new Error('unexpected response');
            }

            return response.text();
        }).then(function (html) {
            return minimum.then(function () { return html; });
        }).then(function (html) {
            swap(new DOMParser().parseFromString(html, 'text/html'));

            if (push) {
                window.history.pushState({ conversation: null, list: true }, '', url);
            }
        }).catch(function (error) {
            if (error.name !== 'AbortError') {
                window.location.href = url;
            }
        }).then(function () {
            if (controller === current) {
                controller = null;
                app.removeAttribute('data-list-loading');
                list.removeAttribute('aria-busy');
            }
        });
    }

    // "Muat lebih banyak" appends the next rows in place: the page is not reloaded, the open thread and the scroll
    // position of the list stay as they are, and rows already shown are not duplicated.
    document.addEventListener('click', function (event) {
        var more = event.target.closest('[data-load-more]');

        if (!more || more.tagName !== 'A' || event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) {
            return;
        }

        event.preventDefault();

        if (more.getAttribute('aria-busy') === 'true') {
            return;
        }

        var label = more.textContent;

        more.setAttribute('aria-busy', 'true');
        more.classList.add('disabled');
        more.textContent = 'Memuat…';

        fetch(more.getAttribute('href'), {
            headers: { 'Accept': 'text/html' },
            credentials: 'same-origin',
            cache: 'no-store',
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('unexpected response');
            }

            return response.text();
        }).then(function (html) {
            var doc = new DOMParser().parseFromString(html, 'text/html');
            var freshList = doc.getElementById('conversationList');

            if (!freshList) {
                throw new Error('not a list page');
            }

            var known = {};

            list.querySelectorAll('.conversation-row').forEach(function (row) {
                known[row.getAttribute('data-conversation-id')] = true;
            });

            freshList.querySelectorAll('.conversation-row').forEach(function (row) {
                if (!known[row.getAttribute('data-conversation-id')]) {
                    more.parentNode.insertBefore(document.importNode(row, true), more);
                }
            });

            var nextMore = freshList.querySelector('[data-load-more]');

            if (nextMore) {
                more.setAttribute('href', nextMore.getAttribute('href'));
                more.removeAttribute('aria-busy');
                more.classList.remove('disabled');
                more.textContent = label;
            } else {
                more.remove();
            }

            markActiveRow();
        }).catch(function () {
            more.removeAttribute('aria-busy');
            more.classList.remove('disabled');
            more.textContent = 'Gagal memuat, coba lagi';
        });
    });

    document.addEventListener('click', function (event) {
        var link = event.target.closest('.conversation-tab, .conversation-list-actions .dropdown-item');

        if (!link || link.tagName !== 'A' || event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) {
            return;
        }

        event.preventDefault();

        // Instant feedback: the tab is active before its list has arrived.
        if (link.classList.contains('conversation-tab')) {
            document.querySelectorAll('.conversation-tab').forEach(function (tab) {
                tab.classList.toggle('active', tab === link);
            });
        }

        load(link.href, true);
    });
})();
