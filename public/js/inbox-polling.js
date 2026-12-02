/*
 * Polling for the Conversations page (SDD T6, 08.3). GHL has no webhook here,
 * so the list is refreshed every 7s and the open thread every 5s. Polling only
 * runs while the tab is visible and never starts a request while the previous
 * one is still running (single-flight). The page is never reloaded.
 */
(function () {
    'use strict';

    var LIST_POLL_MS = 7000;
    var MESSAGES_POLL_MS = 5000;

    var app = document.getElementById('inboxApp');
    var list = document.getElementById('conversationList');

    if (!app || !list) {
        return;
    }

    var listBusy = false;
    var messagesBusy = false;

    function isVisible() {
        return document.visibilityState === 'visible';
    }

    function getJson(url) {
        return fetch(url, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store',
            credentials: 'same-origin',
        }).then(function (response) {
            // A login page, 419 or 500 page is HTML: ignore it.
            if ((response.headers.get('Content-Type') || '').indexOf('json') === -1) {
                return null;
            }

            return response.ok ? response.json() : null;
        });
    }

    function toElement(html) {
        var template = document.createElement('template');

        template.innerHTML = html.trim();

        return template.content.firstElementChild;
    }

    function normalized(element) {
        // The time text is rewritten in the browser (inbox-time.js), so it is not compared.
        return element.outerHTML
            .replace(/\s*bg-label-primary/g, '')
            .replace(/(<time\b[^>]*?)\s+title="[^"]*"/g, '$1')
            .replace(/(<time\b[^>]*>)[^<]*(<\/time>)/g, '$1$2')
            .replace(/\s+/g, ' ');
    }

    function pollList() {
        // Not while a tab switch is replacing the list (inbox-tabs.js).
        if (listBusy || !isVisible() || app.hasAttribute('data-list-loading')) {
            return;
        }

        listBusy = true;

        var url = app.getAttribute('data-list-poll-url');
        var version = app.getAttribute('data-list-version');

        getJson(url)
            .then(function (data) {
                // The answer belongs to a tab that is no longer shown, or to a list a row has since left: drop it.
                if (!data || !Array.isArray(data.items) || url !== app.getAttribute('data-list-poll-url') || app.hasAttribute('data-list-loading')
                    || version !== app.getAttribute('data-list-version')) {
                    return;
                }

                var activeId = app.getAttribute('data-active-conversation-id');
                var previous = null;

                data.items.forEach(function (item) {
                    var fresh = toElement(item.html);
                    var existing = list.querySelector('[data-conversation-id="' + CSS.escape(item.id) + '"]');

                    if (existing) {
                        if (normalized(existing) !== normalized(fresh)) {
                            var oldBox = existing.querySelector('[data-select-conversation]');
                            var newBox = fresh.querySelector('[data-select-conversation]');

                            if (oldBox && newBox) {
                                newBox.checked = oldBox.checked;
                            }

                            if (item.id === activeId) {
                                fresh.classList.add('bg-label-primary');
                            }

                            existing.replaceWith(fresh);
                            existing = fresh;
                        }
                    } else {
                        if (item.id === activeId) {
                            fresh.classList.add('bg-label-primary');
                        }

                        if (previous) {
                            previous.after(fresh);
                        } else {
                            list.prepend(fresh);
                        }

                        existing = fresh;
                    }

                    // A conversation that got a new message moves to its place in the order GHL answered.
                    var expectedNext = previous ? previous.nextElementSibling : list.querySelector('.conversation-row');

                    if (expectedNext !== existing) {
                        if (previous) {
                            previous.after(existing);
                        } else {
                            list.prepend(existing);
                        }
                    }

                    previous = existing;
                });

                // A row that sits inside the polled window but is no longer in GHL's answer has left the list
                // (read in the unread tab, deleted, pushed beyond the page): take it out. Rows below the window
                // (loaded with "Muat lebih banyak") are left alone.
                if (previous) {
                    var answered = {};

                    data.items.forEach(function (item) { answered[item.id] = true; });

                    var stale = [];

                    for (var row = list.querySelector('.conversation-row'); row; row = row.nextElementSibling) {
                        if (!answered[row.getAttribute('data-conversation-id')]) {
                            stale.push(row);
                        }

                        if (row === previous) {
                            break;
                        }
                    }

                    stale.forEach(function (row) { row.remove(); });
                }
            })
            .catch(function () { /* try again on the next tick */ })
            .then(function () { listBusy = false; });
    }

    function pollMessages() {
        var id = app.getAttribute('data-active-conversation-id');
        var container = document.getElementById('threadMessages');

        if (messagesBusy || !isVisible() || !id || !container) {
            return;
        }

        var bubbles = container.querySelectorAll('.message-bubble');
        var last = bubbles.length ? bubbles[bubbles.length - 1] : null;
        var since = last ? last.getAttribute('data-sent-at') : '';
        var url = app.getAttribute('data-messages-poll-url-template').replace('__ID__', encodeURIComponent(id))
            + (since ? '?since=' + encodeURIComponent(since) : '');

        messagesBusy = true;

        getJson(url)
            .then(function (data) {
                if (!data || !data.success || !Array.isArray(data.messages)) {
                    return;
                }

                var nearBottom = container.scrollTop + container.clientHeight >= container.scrollHeight - 80;
                var added = false;

                data.messages.forEach(function (message) {
                    if (container.querySelector('[data-message-id="' + CSS.escape(message.id) + '"]')) {
                        return;
                    }

                    var empty = container.querySelector('.conversations-empty');

                    if (empty) {
                        empty.remove();
                    }

                    container.querySelectorAll('[data-last-message]').forEach(function (old) {
                        old.removeAttribute('data-last-message');
                    });
                    container.appendChild(toElement(message.html));
                    added = true;
                });

                if (added) {
                    document.dispatchEvent(new CustomEvent('inbox:messages-appended', { detail: { container: container } }));

                    if (nearBottom) {
                        container.scrollTop = container.scrollHeight;
                    }
                }
            })
            .catch(function () { /* try again on the next tick */ })
            .then(function () { messagesBusy = false; });
    }

    window.setInterval(pollList, LIST_POLL_MS);
    window.setInterval(pollMessages, MESSAGES_POLL_MS);
})();
