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

    // Frames finish loading after the thread is shown and grow it; for a few seconds (or until the agent scrolls) the thread stays at its end.
    var keepAtBottomUntil = 0;

    function scrollThreadToBottom(keep) {
        var messages = document.getElementById('threadMessages');

        if (keep) {
            keepAtBottomUntil = Date.now() + 4000;
        }

        if (messages) {
            messages.scrollTop = messages.scrollHeight;
        }
    }

    /*
     * Message bodies live in sandboxed same-origin iframes without scripts. Each frame is made as tall as its
     * content so the thread itself scrolls and the frame has no small scroll area of its own. The content grows
     * after the load event (images, fonts), so the height is also followed by a ResizeObserver and re-measured
     * a few times while the page settles.
     */
    function fitFrames(root) {
        (root || document).querySelectorAll('iframe.message-bubble-frame').forEach(function (frame) {
            if (frame.hasAttribute('data-fitted') && typeof frame.fitNow === 'function') {
                frame.fitNow();

                return;
            }

            frame.setAttribute('data-fitted', '1');

            function fit() {
                try {
                    var doc = frame.contentDocument;

                    if (!doc || !doc.documentElement || !doc.body || frame.offsetParent === null) {
                        return;
                    }

                    // The root element's own box is the content height; scrollHeight would never go below the frame's height.
                    var height = Math.ceil(doc.documentElement.getBoundingClientRect().height);

                    if (height > 0 && Math.abs(height - frame.clientHeight) > 1) {
                        frame.style.height = height + 'px';

                        if (Date.now() < keepAtBottomUntil) {
                            scrollThreadToBottom(false);
                        }
                    }
                } catch (e) { /* cross-origin: keep the default height */ }
            }

            frame.fitNow = fit;
            frame.addEventListener('load', function () {
                fit();

                try {
                    if (window.ResizeObserver && frame.contentDocument) {
                        new window.ResizeObserver(fit).observe(frame.contentDocument.documentElement);
                    }
                } catch (e) { /* no observer: the timers below still re-measure */ }

                [150, 600, 1500, 3500].forEach(function (delay) { window.setTimeout(fit, delay); });
            });
            fit();
        });
    }

    ['wheel', 'touchmove', 'keydown'].forEach(function (name) {
        threadPanel.addEventListener(name, function () { keepAtBottomUntil = 0; }, { passive: true });
    });

    function markActive(id) {
        document.querySelectorAll('.conversation-row').forEach(function (row) {
            row.classList.toggle('bg-label-primary', row.getAttribute('data-conversation-id') === id);
        });
    }

    // The Unread tab badge follows a conversation that turns read or unread (it shows a count, abbreviated like GHL).
    function shiftUnreadBadge(delta) {
        var badge = document.querySelector('.conversation-tab[data-tab="unread"] .conversation-tab-badge');
        var total = badge ? Number(badge.getAttribute('data-count')) : NaN;

        if (!badge || isNaN(total)) {
            return;
        }

        total = Math.max(0, total + delta);
        badge.setAttribute('data-count', String(total));
        badge.setAttribute('title', total.toLocaleString('en-US'));
        badge.textContent = total >= 1000 ? (Math.floor(total / 100) / 10).toString().replace(/\.0$/, '') + 'K' : String(total);
        if (total === 0) {
            badge.remove();
        }
    }

    function setRowRead(id, isRead) {
        document.querySelectorAll('.conversation-row').forEach(function (row) {
            if (row.getAttribute('data-conversation-id') !== id) {
                return;
            }

            var wasUnread = row.classList.contains('is-unread');

            if (wasUnread === isRead) {
                shiftUnreadBadge(isRead ? -1 : 1);
            }

            row.classList.toggle('is-unread', !isRead);
            row.setAttribute('data-is-read', isRead ? '1' : '0');

            var badge = row.querySelector('.badge.bg-primary');

            if (badge && isRead) {
                badge.remove();
            }
        });
    }

    /*
     * Search mode: the search icon (or the arrow) swaps the list column for the search panel,
     * joined to the icon strip; clicking again returns to the list (data-rail on #inboxApp).
     */
    function setRail(open) {
        app.setAttribute('data-rail', open ? 'open' : 'closed');

        document.querySelectorAll('[data-inbox-toggle="rail"]').forEach(function (button) {
            button.setAttribute('aria-expanded', String(open));
        });
    }

    /*
     * The skeleton follows the order of an opened conversation: contact header, then
     * date pill, message cards (subject bar + sender row), another day, and the composer.
     */
    function skeletonCard(wide) {
        return '<div class="thread-skeleton-card">'
            + '<div class="thread-skeleton-bar"><span class="skeleton-line ' + (wide ? 'w-50' : 'w-75') + '"></span></div>'
            + '<div class="thread-skeleton-row"><span class="skeleton-line thread-skeleton-avatar"></span>'
            + '<div class="thread-skeleton-who"><span class="skeleton-line w-50"></span><span class="skeleton-line' + (wide ? '' : ' w-75') + '"></span></div>'
            + '<span class="skeleton-line thread-skeleton-time"></span></div></div>';
    }

    function skeleton() {
        return '<div class="conversations-panel-header thread-header" aria-hidden="true"><div class="thread-header-row">'
            + '<span class="skeleton-line thread-skeleton-avatar"></span>'
            + '<div class="thread-skeleton-who flex-grow-1"><span class="skeleton-line w-50"></span><span class="skeleton-line w-75"></span></div>'
            + '<span class="skeleton-line thread-skeleton-icon"></span><span class="skeleton-line thread-skeleton-icon"></span><span class="skeleton-line thread-skeleton-icon"></span>'
            + '</div></div>'
            + '<div class="conversations-panel-body thread-messages thread-skeleton" role="status" aria-label="Memuat percakapan">'
            + '<div class="thread-day"><span class="skeleton-line thread-skeleton-pill"></span></div>'
            + skeletonCard(true) + skeletonCard(false)
            + '<div class="thread-day"><span class="skeleton-line thread-skeleton-pill"></span></div>'
            + skeletonCard(false)
            + '</div>'
            + '<div class="conversations-panel-footer" aria-hidden="true"><div class="thread-composer">'
            + '<span class="skeleton-line thread-skeleton-icon"></span><span class="skeleton-line thread-skeleton-input"></span><span class="skeleton-line thread-skeleton-icon"></span>'
            + '</div></div>';
    }

    function showError(message) {
        threadPanel.innerHTML = '<div class="conversations-panel-body"><div class="alert alert-danger mb-0"></div></div>';
        threadPanel.querySelector('.alert').textContent = message;
    }

    /*
     * The profile panel (contact + payments) takes several GHL calls, so the thread shows first with a
     * placeholder and the panel is fetched afterwards. An answer for a conversation that is no longer open is dropped.
     */
    var profileRequest = null;

    function loadProfile() {
        var placeholder = infoBody ? infoBody.querySelector('[data-info-url]') : null;

        if (profileRequest) {
            profileRequest.abort();
            profileRequest = null;
        }

        if (!placeholder) {
            return;
        }

        var id = activeId();
        var controller = new AbortController();

        profileRequest = controller;

        fetch(placeholder.getAttribute('data-info-url'), { headers: headers(), credentials: 'same-origin', cache: 'no-store', signal: controller.signal })
            .then(function (response) {
                if ((response.headers.get('Content-Type') || '').indexOf('json') === -1 || !response.ok) {
                    throw new Error();
                }

                return response.json();
            })
            .then(function (data) {
                if (id === activeId() && infoBody.contains(placeholder)) {
                    infoBody.innerHTML = data.ai_panel_html;
                }
            })
            .catch(function (error) {
                if (error.name !== 'AbortError' && id === activeId() && infoBody.contains(placeholder)) {
                    infoBody.innerHTML = '<div class="conversations-empty"><i class="bx bx-error-circle"></i><p class="mb-0">Detail profil tidak dapat dimuat.</p></div>';
                }
            });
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
                loadProfile();
                scrollThreadToBottom(true);
                document.dispatchEvent(new CustomEvent('inbox:thread-loaded', { detail: { id: data.conversation_id } }));
            })
            .catch(function (error) {
                if (error.name !== 'AbortError') {
                    showError(error.message);
                }
            });
    }

    document.addEventListener('click', function (event) {
        // The star of a row has its own handler (inbox-row-star.js); it must not open the conversation.
        if (event.target.closest('[data-row-star]')) {
            return;
        }

        var link = event.target.closest('.conversation-item');

        if (link && !event.metaKey && !event.ctrlKey && !event.shiftKey && event.button === 0) {
            event.preventDefault();
            openConversation(link.href, link.closest('.conversation-row').getAttribute('data-conversation-id'), true);

            return;
        }

        var railToggle = event.target.closest('[data-inbox-toggle="rail"]');

        if (railToggle) {
            var willOpen = app.getAttribute('data-rail') !== 'open';

            setRail(willOpen);
            setView('list');

            if (willOpen) {
                document.querySelector('#inboxSearchBox input[type="search"]').focus();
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

                        document.dispatchEvent(new CustomEvent('inbox:star-changed', { detail: { id: id, starred: Boolean(data.is_starred) } }));
                    } else {
                        setRowRead(id, data.is_read);
                        read.setAttribute('aria-pressed', String(data.is_read));
                        read.setAttribute('title', data.is_read ? 'Tandai belum dibaca' : 'Tandai sudah dibaca');
                        read.setAttribute('aria-label', data.is_read ? 'Tandai belum dibaca' : 'Tandai sudah dibaca');
                        read.querySelector('.bx').classList.toggle('bx-envelope-open', Boolean(data.is_read));
                        read.querySelector('.bx').classList.toggle('bx-envelope', !data.is_read);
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

    window.addEventListener('popstate', function (event) {
        if (event.state && event.state.conversation) {
            openConversation(window.location.href, event.state.conversation, false);
        } else {
            window.location.reload();
        }
    });

    // "Coba lagi" in the notice of an incomplete thread loads the open conversation again.
    document.addEventListener('click', function (event) {
        if (!event.target.closest('[data-thread-retry]') || !activeId()) {
            return;
        }

        var url = new URL(window.location.href);

        url.searchParams.set('conversation', activeId());
        openConversation(url.toString(), activeId(), false);
    });

    // The trash icon of the thread header deletes the open conversation through the bulk endpoint (same dialog as Actions).
    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-action="delete-conversation"]');
        var bulk = document.getElementById('conversationBulk');
        var id = activeId();

        if (!button || !bulk || !id || button.disabled) {
            return;
        }

        var title = bulk.getAttribute('data-delete-title');
        var text = '1 percakapan dipilih. ' + bulk.getAttribute('data-delete-text');
        var confirmation = window.Swal
            ? window.Swal.fire({
                title: title,
                text: text,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545',
            }).then(function (result) { return result.isConfirmed; })
            : Promise.resolve(window.confirm(title + '\n\n' + text));

        confirmation.then(function (confirmed) {
            if (!confirmed) {
                return null;
            }

            button.disabled = true;

            return fetch(bulk.getAttribute('data-bulk-url'), {
                method: 'POST',
                headers: headers({ 'Content-Type': 'application/json' }),
                credentials: 'same-origin',
                body: JSON.stringify({ ids: [id], action: 'delete' }),
            }).then(function (response) {
                return response.ok ? response.json() : Promise.reject(new Error());
            }).then(function (data) {
                if (data.failed > 0) {
                    throw new Error();
                }

                var url = new URL(window.location.href);

                url.searchParams.delete('conversation');
                window.location.href = url.toString();
            }).catch(function () {
                button.disabled = false;

                if (window.Swal) {
                    window.Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: 'Percakapan gagal dihapus. Coba lagi.', showConfirmButton: false, timer: 3000 });
                }
            });
        });
    });

    // An attached picture opens large in a viewer, shown by the browser itself (nothing is downloaded). Inside the
    // message modal the link keeps its own behaviour (it opens the picture in a new tab) because modals do not stack.
    document.addEventListener('click', function (event) {
        var link = event.target.closest('[data-image-viewer]');

        if (!link || event.target.closest('#messageModal') || event.ctrlKey || event.metaKey || event.shiftKey || event.button === 1) {
            return;
        }

        var viewer = document.getElementById('imageViewerModal');

        if (!viewer || !window.bootstrap) {
            return;
        }

        event.preventDefault();
        viewer.querySelector('.image-viewer-image').setAttribute('src', link.getAttribute('data-image-src'));
        viewer.querySelector('.image-viewer-image').setAttribute('alt', link.getAttribute('title') || '');
        window.bootstrap.Modal.getOrCreateInstance(viewer).show();
    });

    // The quoted history can be closed again from its own end (long histories hide the heading), and its frame is fitted when it opens.
    document.addEventListener('click', function (event) {
        var close = event.target.closest('[data-quote-close]');

        if (!close) {
            return;
        }

        var details = close.closest('details');
        var summary = details.querySelector('summary');

        details.open = false;
        summary.scrollIntoView({ block: 'nearest' });
    });

    document.addEventListener('toggle', function (event) {
        if (event.target.matches && event.target.matches('details.message-bubble-quoted') && event.target.open) {
            fitFrames(event.target);
        }
    }, true);

    /*
     * A message card opens and closes its full content when its header (subject bar or sender row) is clicked, anywhere
     * but on a link or a button; the sandboxed frame is fitted once it is visible. The expand icon shows the message
     * in a large modal instead.
     */
    function toggleMessage(bubble) {
        var content = bubble.querySelector('.message-bubble-content');
        var open = content.hasAttribute('hidden');

        content.toggleAttribute('hidden', !open);
        bubble.classList.toggle('is-open', open);
        bubble.querySelector('[data-message-toggle]').setAttribute('aria-expanded', String(open));

        if (open) {
            fitFrames(content);
        }
    }

    function openMessageModal(bubble) {
        var modal = document.getElementById('messageModal');

        if (!modal || !window.bootstrap) {
            return;
        }

        var body = modal.querySelector('.message-modal-body');
        var head = bubble.querySelector('.message-bubble-head').cloneNode(true);
        var content = bubble.querySelector('.message-bubble-content').cloneNode(true);

        modal.querySelector('.modal-title').textContent = bubble.querySelector('.message-bubble-subject').textContent;
        head.classList.add('message-modal-head');
        content.removeAttribute('hidden');
        content.querySelectorAll('iframe').forEach(function (frame) {
            frame.removeAttribute('loading');
            frame.removeAttribute('data-fitted');
            frame.style.height = '';
        });
        body.replaceChildren(head, content);
        window.bootstrap.Modal.getOrCreateInstance(modal).show();
    }

    document.addEventListener('shown.bs.modal', function (event) {
        if (event.target.id === 'messageModal') {
            fitFrames(event.target.querySelector('.message-modal-body'));
        }
    });

    document.addEventListener('click', function (event) {
        var bubble = event.target.closest('.message-bubble');

        if (!bubble) {
            return;
        }

        if (event.target.closest('[data-message-expand]')) {
            openMessageModal(bubble);

            return;
        }

        var header = event.target.closest('.message-bubble-bar, .message-bubble-head');

        // Selecting text in the header must not fold the card, and a link keeps its own behaviour.
        if (!header || event.target.closest('a') || String(window.getSelection()).length > 0) {
            return;
        }

        toggleMessage(bubble);
    });

    document.addEventListener('inbox:messages-appended', function (event) {
        fitFrames(event.detail.container);
    });

    window.history.replaceState({ conversation: activeId() || null }, '', window.location.href);
    fitFrames(threadPanel);
    loadProfile();
    scrollThreadToBottom(true);

    /*
     * A thread opens with its newest few messages only (a thread of hundreds of emails could not be read from GHL
     * within the time limit of PHP). While the agent scrolls up, the next older few are read: a skeleton shows
     * while they load, and the scroll position is kept so the message being read does not jump.
     */
    var olderObserver = null;
    var olderLoading = false;

    function olderSentinel() {
        return document.querySelector('#threadMessages [data-thread-older]');
    }

    function setupOlderMessages() {
        var container = document.getElementById('threadMessages');
        var sentinel = olderSentinel();

        if (olderObserver) {
            olderObserver.disconnect();
            olderObserver = null;
        }

        olderLoading = false;

        if (!container || !sentinel || !window.IntersectionObserver) {
            return;
        }

        olderObserver = new window.IntersectionObserver(function (entries) {
            if (entries.some(function (entry) { return entry.isIntersecting; })) {
                loadOlderMessages();
            }
        }, { root: container, rootMargin: '200px 0px 0px 0px' });
        olderObserver.observe(sentinel);
    }

    function loadOlderMessages() {
        var container = document.getElementById('threadMessages');
        var sentinel = olderSentinel();

        if (olderLoading || !container || !sentinel) {
            return;
        }

        olderLoading = true;
        sentinel.classList.remove('is-error');
        sentinel.classList.add('is-loading');

        var url = new URL(sentinel.getAttribute('data-older-url'), window.location.origin);

        url.searchParams.set('before', sentinel.getAttribute('data-before'));

        fetch(url.toString(), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            cache: 'no-store',
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('older messages failed');
            }

            return response.json();
        }).then(function (data) {
            // The agent moved to another conversation meanwhile: this answer belongs to the old thread.
            if (!document.body.contains(sentinel) || olderSentinel() !== sentinel) {
                return;
            }

            var template = document.createElement('template');

            template.innerHTML = data.html || '';

            var fragment = template.content;
            var days = fragment.querySelectorAll('[data-thread-day]');
            var lastNewDay = days.length ? days[days.length - 1].getAttribute('data-thread-day') : null;
            var firstOldDay = sentinel.parentNode.querySelector('.thread-day');

            // The same day continues from the older chunk into the newer one: keep one separator.
            if (lastNewDay !== null && firstOldDay && firstOldDay.getAttribute('data-thread-day') === lastNewDay) {
                firstOldDay.remove();
            }

            var heightBefore = container.scrollHeight;
            var topBefore = container.scrollTop;

            sentinel.classList.remove('is-loading');
            sentinel.after(fragment);

            if (data.next_cursor) {
                sentinel.setAttribute('data-before', data.next_cursor);
            } else {
                sentinel.remove();
            }

            container.scrollTop = topBefore + (container.scrollHeight - heightBefore);
            fitFrames(container);
            olderLoading = false;

            // Still at the top (a short chunk): ask for the next one right away.
            var next = olderSentinel();

            if (next && container.scrollTop < 120) {
                window.setTimeout(loadOlderMessages, 50);
            }
        }).catch(function () {
            sentinel.classList.remove('is-loading');
            sentinel.classList.add('is-error');
            olderLoading = false;
        });
    }

    document.addEventListener('click', function (event) {
        if (event.target.closest('[data-older-retry]')) {
            loadOlderMessages();
        }
    });

    document.addEventListener('inbox:thread-loaded', setupOlderMessages);
    setupOlderMessages();
})();
