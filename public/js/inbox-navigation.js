/*
 * Conversations page (SDD T6, 08.3): opens a conversation without a full page
 * load, toggles star/read/status, and switches between the list, thread and
 * profile panels on screens narrower than 1200px.
 */
(function () {
    'use strict';

    var app = document.getElementById('inboxApp');

    if (!app) {
        return;
    }

    var threadPanel = document.getElementById('threadPanel');
    var infoBody = document.getElementById('aiPanelBody');
    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var currentRequest = null;

    function fill(template, id) {
        return template.replace('__ID__', encodeURIComponent(id));
    }

    function headers(extra) {
        return Object.assign({
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrf,
        }, extra || {});
    }

    function setView(view) {
        app.setAttribute('data-view', view);
    }

    function activeId() {
        return app.getAttribute('data-active-conversation-id') || '';
    }

    /* Message bodies live in sandboxed same-origin iframes without scripts: fit them to their content. */
    function fitFrames(root) {
        (root || document).querySelectorAll('iframe.message-bubble-frame').forEach(function (frame) {
            function fit() {
                try {
                    var doc = frame.contentDocument;

                    if (doc && doc.documentElement) {
                        frame.style.height = doc.documentElement.scrollHeight + 'px';
                    }
                } catch (e) { /* cross-origin: keep the default height */ }
            }

            frame.addEventListener('load', fit);
            fit();
        });
    }

    function scrollThreadToBottom() {
        var messages = document.getElementById('threadMessages');

        if (messages) {
            messages.scrollTop = messages.scrollHeight;
        }
    }

    function markActive(id) {
        document.querySelectorAll('.conversation-row').forEach(function (row) {
            row.classList.toggle('bg-label-primary', row.getAttribute('data-conversation-id') === id);
        });
    }

    function setRowRead(id, isRead) {
        document.querySelectorAll('.conversation-row').forEach(function (row) {
            if (row.getAttribute('data-conversation-id') !== id) {
                return;
            }

            row.classList.toggle('is-unread', !isRead);
            row.setAttribute('data-is-read', isRead ? '1' : '0');

            var badge = row.querySelector('.badge.bg-primary');

            if (badge && isRead) {
                badge.remove();
            }
        });
    }

    /* The search box is a flyout of the icon rail: closed by a click outside it or by Escape. */
    function closeSearchFlyout(target) {
        var flyout = document.getElementById('inboxSearchBox');
        var toggle = document.getElementById('inboxSearchToggle');

        if (!flyout || flyout.classList.contains('d-none')) {
            return;
        }

        if (target && (flyout.contains(target) || toggle.contains(target))) {
            return;
        }

        flyout.classList.add('d-none');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.classList.remove('is-open');
    }

    function skeleton() {
        return '<div class="conversations-panel-body"><div class="skeleton-thread">'
            + '<div class="skeleton-line w-50"></div><div class="skeleton-line"></div><div class="skeleton-line w-75"></div>'
            + '<div class="skeleton-line"></div><div class="skeleton-line w-50"></div></div></div>';
    }

    function showError(message) {
        threadPanel.innerHTML = '<div class="conversations-panel-body"><div class="alert alert-danger mb-0"></div></div>';
        threadPanel.querySelector('.alert').textContent = message;
    }

    function openConversation(url, id, push) {
        if (currentRequest) {
            currentRequest.abort();
        }

        currentRequest = new AbortController();
        threadPanel.innerHTML = skeleton();
        setView('thread');

        fetch(url, { headers: headers(), credentials: 'same-origin', cache: 'no-store', signal: currentRequest.signal })
            .then(function (response) {
                var type = response.headers.get('Content-Type') || '';

                if (type.indexOf('json') === -1) {
                    throw new Error('Sesi berakhir. Muat ulang halaman lalu masuk kembali.');
                }

                return response.json().then(function (data) {
                    if (!response.ok) {
                        throw new Error(data.message || 'Percakapan tidak dapat dimuat.');
                    }

                    return data;
                });
            })
            .then(function (data) {
                threadPanel.innerHTML = data.thread_html;
                infoBody.innerHTML = data.ai_panel_html;
                app.setAttribute('data-active-conversation-id', data.conversation_id);

                if (push) {
                    window.history.pushState({ conversation: data.conversation_id }, '', url);
                }

                markActive(data.conversation_id);
                setRowRead(data.conversation_id, data.is_read);
                fitFrames(threadPanel);
                scrollThreadToBottom();
                document.dispatchEvent(new CustomEvent('inbox:thread-loaded', { detail: { id: data.conversation_id } }));
            })
            .catch(function (error) {
                if (error.name !== 'AbortError') {
                    showError(error.message);
                }
            });
    }

    document.addEventListener('click', function (event) {
        closeSearchFlyout(event.target);

        var link = event.target.closest('.conversation-item');

        if (link && !event.metaKey && !event.ctrlKey && !event.shiftKey && event.button === 0) {
            event.preventDefault();
            openConversation(link.href, link.closest('.conversation-row').getAttribute('data-conversation-id'), true);

            return;
        }

        var searchToggle = event.target.closest('[data-inbox-toggle="search"]');

        if (searchToggle) {
            var flyout = document.getElementById(searchToggle.getAttribute('aria-controls'));
            var open = flyout.classList.toggle('d-none') === false;

            searchToggle.setAttribute('aria-expanded', String(open));
            searchToggle.classList.toggle('is-open', open);
            setView('list');

            if (open) {
                flyout.querySelector('input[type="search"]').focus();
            }

            return;
        }


        var back = event.target.closest('[data-inbox-back]');

        if (back) {
            setView(back.getAttribute('data-inbox-back'));

            return;
        }

        var show = event.target.closest('[data-inbox-show]');

        if (show) {
            setView(show.getAttribute('data-inbox-show'));

            return;
        }

        var star = event.target.closest('[data-action="toggle-star"]');
        var read = event.target.closest('[data-action="toggle-read"]');
        var id = activeId();

        if ((star || read) && id) {
            var template = star ? app.getAttribute('data-star-url-template') : app.getAttribute('data-read-url-template');

            fetch(fill(template, id), { method: 'PUT', headers: headers(), credentials: 'same-origin' })
                .then(function (response) { return response.ok ? response.json() : Promise.reject(); })
                .then(function (data) {
                    if (star) {
                        var icon = star.querySelector('.bx');

                        star.setAttribute('aria-pressed', String(data.is_starred));
                        icon.classList.toggle('bxs-star', data.is_starred);
                        icon.classList.toggle('text-warning', data.is_starred);
                        icon.classList.toggle('bx-star', !data.is_starred);
                    } else {
                        setRowRead(id, data.is_read);
                    }
                })
                .catch(function () { /* the button keeps its state */ });
        }
    });

    document.addEventListener('change', function (event) {
        if (event.target.matches('[data-auto-submit]')) {
            event.target.form.submit();

            return;
        }

        var select = event.target.closest('[data-status-select]');

        if (select) {
            var previous = select.getAttribute('data-previous') || select.querySelector('option[selected]').value;

            fetch(select.getAttribute('data-url'), {
                method: 'PUT',
                headers: headers({ 'Content-Type': 'application/json' }),
                credentials: 'same-origin',
                body: JSON.stringify({ status: select.value }),
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error();
                }

                select.setAttribute('data-previous', select.value);
            }).catch(function () {
                select.value = previous;
            });
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeSearchFlyout(null);
        }
    });

    window.addEventListener('popstate', function (event) {
        if (event.state && event.state.conversation) {
            openConversation(window.location.href, event.state.conversation, false);
        } else {
            window.location.reload();
        }
    });

    document.addEventListener('inbox:messages-appended', function (event) {
        fitFrames(event.detail.container);
    });

    window.history.replaceState({ conversation: activeId() || null }, '', window.location.href);
    fitFrames(threadPanel);
    scrollThreadToBottom();
})();
