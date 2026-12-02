/*
 * Escalation modal of the thread header (SDD T7): picking an escalation type asks the server to read the whole
 * conversation and have the AI write the reason and the problem details (POST inbox.escalation-summary).
 */
(function () {
    'use strict';

    var root = document.querySelector('[data-escalation-summary]');
    var modal = document.getElementById('threadEscalationModal');

    if (!root || !modal) {
        return;
    }

    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var template = root.getAttribute('data-summary-url-template');
    var panels = {
        choices: root.querySelector('[data-escalation-choices]'),
        loading: root.querySelector('[data-escalation-loading]'),
        error: root.querySelector('[data-escalation-error]'),
        done: root.querySelector('[data-escalation-done]')
    };
    var current = null;
    var request = 0;
    var controller = null;
    var result = null;

    function show(name) {
        Object.keys(panels).forEach(function (key) {
            panels[key].classList.toggle('d-none', key !== name);
        });
    }

    function conversationId() {
        var header = document.querySelector('.thread-header[data-ghl-conversation-id]');

        return header ? header.getAttribute('data-ghl-conversation-id') : '';
    }

    function fail(message) {
        root.querySelector('[data-escalation-error-text]').textContent = message;
        show('error');
    }

    function resetCreate() {
        var box = root.querySelector('[data-escalation-create-result]');
        var button = root.querySelector('[data-escalation-create]');

        box.className = 'alert d-none py-2';
        box.textContent = '';
        button.disabled = false;
    }

    function showCreate(kind, message, url) {
        var box = root.querySelector('[data-escalation-create-result]');

        box.className = 'alert alert-' + kind + ' py-2';
        box.textContent = message + ' ';

        if (url) {
            var link = document.createElement('a');

            link.href = url;
            link.textContent = 'Buka kasus';
            box.appendChild(link);
        }
    }

    function createCase() {
        var id = conversationId();
        var button = root.querySelector('[data-escalation-create]');

        if (!id || !current || !result) {
            return;
        }

        button.disabled = true;

        fetch(root.getAttribute('data-confirm-url-template').replace('__ID__', encodeURIComponent(id)), {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                escalation: current.key,
                reason: result.reason,
                reason_id: result.reason_id,
                problem_details: result.problem_details,
                problem_details_id: result.problem_details_id,
                product: result.product_name || '',
                placeholder_values: result.extra || {}
            }),
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (data) {
                return { ok: response.ok, data: data };
            });
        }).then(function (outcome) {
            if (outcome.ok && outcome.data.success) {
                showCreate('success', 'Kasus eskalasi dibuat.', outcome.data.escalation_url);

                return;
            }

            button.disabled = false;
            showCreate('danger', outcome.data.message || 'Kasus tidak dapat dibuat. Coba lagi.', outcome.data.escalation_url);
        }).catch(function () {
            button.disabled = false;
            showCreate('danger', 'Kasus tidak dapat dibuat. Periksa koneksi lalu coba lagi.');
        });
    }

    function renderTexts(texts) {
        var box = root.querySelector('[data-escalation-texts]');
        var list = root.querySelector('[data-escalation-texts-list]');

        list.textContent = '';

        (texts || []).forEach(function (item) {
            var wrap = document.createElement('div');
            var head = document.createElement('div');
            var name = document.createElement('span');
            var copy = document.createElement('button');
            var pre = document.createElement('pre');

            head.className = 'd-flex align-items-center justify-content-between mb-1';
            name.className = 'text-muted small';
            name.textContent = item.name;
            copy.type = 'button';
            copy.className = 'btn btn-sm btn-outline-secondary';
            copy.textContent = 'Salin';
            copy.setAttribute('data-copy', item.text);
            pre.className = 'mb-0 small border rounded p-2';
            pre.style.whiteSpace = 'pre-wrap';
            pre.textContent = item.text;
            head.appendChild(name);
            head.appendChild(copy);
            wrap.appendChild(head);
            wrap.appendChild(pre);
            list.appendChild(wrap);
        });

        box.classList.toggle('d-none', !texts || texts.length === 0);
    }

    function render(data) {
        result = data;
        resetCreate();
        renderTexts(data.texts);

        root.querySelector('[data-escalation-title]').textContent = current.name;

        ['reason', 'reason_id', 'problem_details', 'problem_details_id'].forEach(function (field) {
            var node = root.querySelector('[data-escalation-field="' + field + '"]');

            node.textContent = data[field] || '';
        });

        var notes = [];

        if (data.incomplete) {
            notes.push('Sebagian pesan tidak berhasil diambil dari GoHighLevel; ringkasan mungkin tidak lengkap.');
        }

        if (data.truncated) {
            notes.push('Percakapan sangat panjang; bagian paling lama tidak ikut diringkas.');
        }

        var notice = root.querySelector('[data-escalation-notice]');

        notice.textContent = notes.join(' ');
        notice.classList.toggle('d-none', notes.length === 0);
        root.querySelector('[data-escalation-open]').setAttribute('href', current.url);
        show('done');
    }

    function summarize(choice) {
        var id = conversationId();

        if (!id) {
            fail('Buka percakapan terlebih dahulu.');

            return;
        }

        current = choice;
        request += 1;

        var mine = request;

        if (controller) {
            controller.abort();
        }

        controller = window.AbortController ? new AbortController() : null;
        show('loading');

        fetch(template.replace('__ID__', encodeURIComponent(id)), {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ escalation: choice.key }),
            credentials: 'same-origin',
            signal: controller ? controller.signal : undefined
        }).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (data) {
                return { ok: response.ok, data: data };
            });
        }).then(function (outcome) {
            if (mine !== request) {
                return;
            }

            if (outcome.ok && outcome.data.success) {
                render(outcome.data);
            } else {
                fail(outcome.data.message || 'Ringkasan tidak dapat dibuat. Coba lagi.');
            }
        }).catch(function (error) {
            if (mine === request && !(error && error.name === 'AbortError')) {
                fail('Ringkasan tidak dapat dibuat. Periksa koneksi lalu coba lagi.');
            }
        });
    }

    root.addEventListener('click', function (event) {
        var choice = event.target.closest('[data-escalation-key]');

        if (choice) {
            summarize({
                key: choice.getAttribute('data-escalation-key'),
                name: choice.getAttribute('data-escalation-name'),
                url: choice.getAttribute('data-escalation-url')
            });

            return;
        }

        if (event.target.closest('[data-escalation-retry]') && current) {
            summarize(current);

            return;
        }

        if (event.target.closest('[data-escalation-create]')) {
            createCase();

            return;
        }

        if (event.target.closest('[data-escalation-back]')) {
            request += 1;
            show('choices');

            return;
        }

        var copy = event.target.closest('[data-escalation-copy]');

        if (copy && result) {
            var field = copy.getAttribute('data-escalation-copy');

            // Copies the English text and its Indonesian translation together.
            copy.setAttribute('data-copy', (result[field] || '') + '\n\n' + (result[field + '_id'] || ''));
        }
    }, true);

    // A closed modal forgets the last result so it opens on the choices again.
    modal.addEventListener('hidden.bs.modal', function () {
        request += 1;
        result = null;
        show('choices');
    });
}());
