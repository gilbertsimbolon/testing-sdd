/*
 * "Select all" of the conversation list (SDD T6, 08.3): a checkbox per row, a
 * select-all checkbox, and bulk actions (read, unread, star, unstar) that appear
 * once something is selected.
 */
(function () {
    'use strict';

    var list = document.getElementById('conversationList');
    var selectAll = document.getElementById('selectAllConversations');
    var bulk = document.getElementById('conversationBulk');
    var counter = document.getElementById('selectedCount');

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
        bulk.classList.toggle('d-none', chosen.length === 0);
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

        busy = true;
        bulk.classList.add('opacity-50');

        fetch(bulk.getAttribute('data-bulk-url'), {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf,
            },
            credentials: 'same-origin',
            body: JSON.stringify({ ids: ids, action: button.getAttribute('data-bulk-action') }),
        }).then(function (response) {
            if (!response.ok) {
                throw new Error();
            }

            // The agent asked for this change, so reloading is fine here (polling never reloads).
            window.location.reload();
        }).catch(function () {
            /* the selection stays so the agent can try again */
        }).then(function () {
            busy = false;
            bulk.classList.remove('opacity-50');
        });
    });

    // Rows added or replaced by polling change the selection state.
    new MutationObserver(sync).observe(list, { childList: true });

    sync();
})();
