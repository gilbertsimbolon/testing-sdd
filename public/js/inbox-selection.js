/*
 * "Select all" of the conversation list (SDD T6, 08.3): a checkbox per row, a
 * select-all checkbox that turns into "N selected", and an Actions dropdown
 * (mark as read/unread, add/remove star, delete) that appears once something
 * is selected. Delete asks for a confirmation first.
 */
(function () {
    'use strict';

    var list = document.getElementById('conversationList');
    var selectAll = document.getElementById('selectAllConversations');
    var bulk = document.getElementById('conversationBulk');
    var counter = document.getElementById('selectedCount');
    var allText = document.getElementById('selectAllText');
    var selectedText = document.getElementById('selectedText');

    if (!list || !selectAll || !bulk) {
        return;
    }

    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var busy = false;

    function boxes() {
        return Array.prototype.slice.call(list.querySelectorAll('[data-select-conversation]'));
    }

    function selected() {
        return boxes().filter(function (box) { return box.checked; });
    }

    function sync() {
        var all = boxes();
        var chosen = selected();

        selectAll.checked = all.length > 0 && chosen.length === all.length;
        selectAll.indeterminate = chosen.length > 0 && chosen.length < all.length;
        selectAll.disabled = all.length === 0;
        counter.textContent = String(chosen.length);
        allText.classList.toggle('d-none', chosen.length > 0);
        selectedText.classList.toggle('d-none', chosen.length === 0);
        bulk.classList.toggle('d-none', chosen.length === 0);
    }

    function dialogColors() {
        var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';

        return { background: dark ? '#2b2c40' : undefined, color: dark ? '#e6e8f5' : undefined };
    }

    /**
     * Deleting is permanent (GHL and this system), so it always asks first.
     * Resolves to true only when the agent confirmed.
     */
    function confirmDelete(count) {
        var title = bulk.getAttribute('data-delete-title');
        var text = count + ' percakapan dipilih. ' + bulk.getAttribute('data-delete-text');

        if (!window.Swal) {
            return Promise.resolve(window.confirm(title + '\n\n' + text));
        }

        return window.Swal.fire(Object.assign({
            title: title,
            text: text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc3545',
        }, dialogColors())).then(function (result) { return result.isConfirmed; });
    }

    // The agent asked for this change, so reloading is fine here (polling never reloads).
    function finish(action) {
        if (action === 'delete') {
            // The open conversation may be one of the deleted ones.
            var url = new URL(window.location.href);

            url.searchParams.delete('conversation');
            window.location.href = url.toString();

            return;
        }

        window.location.reload();
    }

    function send(action, ids) {
        busy = true;
        bulk.classList.add('opacity-50');

        return fetch(bulk.getAttribute('data-bulk-url'), {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf,
            },
            credentials: 'same-origin',
            body: JSON.stringify({ ids: ids, action: action }),
        }).then(function (response) {
            if (!response.ok) {
                throw new Error();
            }

            return response.json();
        }).then(function (data) {
            if (action === 'delete' && data.failed > 0 && window.Swal) {
                return window.Swal.fire(Object.assign({
                    icon: 'warning',
                    title: 'Sebagian gagal dihapus',
                    text: data.updated + ' percakapan terhapus, ' + data.failed + ' gagal. Coba lagi nanti.',
                }, dialogColors())).then(function () { finish(action); });
            }

            finish(action);
        }).catch(function () {
            /* the selection stays so the agent can try again */
        }).then(function () {
            busy = false;
            bulk.classList.remove('opacity-50');
        });
    }

    selectAll.addEventListener('change', function () {
        boxes().forEach(function (box) { box.checked = selectAll.checked; });
        sync();
    });

    list.addEventListener('change', function (event) {
        if (event.target.matches('[data-select-conversation]')) {
            sync();
        }
    });

    bulk.addEventListener('click', function (event) {
        var button = event.target.closest('[data-bulk-action]');
        var ids = selected().map(function (box) { return box.value; });

        if (!button || busy || ids.length === 0) {
            return;
        }

        var action = button.getAttribute('data-bulk-action');

        if (action !== 'delete') {
            send(action, ids);

            return;
        }

        confirmDelete(ids.length).then(function (confirmed) {
            if (confirmed) {
                send(action, ids);
            }
        });
    });

    // Rows added or replaced by polling change the selection state.
    new MutationObserver(sync).observe(list, { childList: true });

    sync();
})();
