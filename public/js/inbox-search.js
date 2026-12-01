/*
 * Search panel of the Conversations sidebar (SDD T6, 08.3). Typing (after a short
 * pause) or pressing Enter searches the conversations of GHL by contact name,
 * email or phone and lists the matches below the input, inside the panel.
 * Escape closes the panel and returns to the previous sidebar.
 */
(function () {
    'use strict';

    var DEBOUNCE_MS = 300;
    var MIN_LENGTH = 2;

    var box = document.getElementById('inboxSearchBox');
    var form = document.getElementById('inboxSearchForm');
    var input = document.getElementById('inboxSearchInput');
    var results = document.getElementById('inboxSearchResults');

    if (!box || !form || !input || !results) {
        return;
    }

    var url = box.getAttribute('data-search-url');
    var timer = null;
    var controller = null;
    var lastQuery = '';

    function message(text) {
        var paragraph = document.createElement('p');

        paragraph.className = 'search-results-message';
        paragraph.textContent = text;
        results.replaceChildren(paragraph);
    }

    function render(items, query) {
        if (items.length === 0) {
            message('Tidak ada hasil untuk "' + query + '".');

            return;
        }

        var list = document.createElement('div');

        list.className = 'search-results-list';

        items.forEach(function (item) {
            var link = document.createElement('a');
            var avatar = document.createElement('span');
            var initial = document.createElement('span');
            var text = document.createElement('span');
            var name = document.createElement('span');
            var detail = document.createElement('span');

            link.className = 'search-result';
            link.href = item.url;
            link.setAttribute('data-conversation-id', item.id);

            avatar.className = 'avatar avatar-sm';
            initial.className = 'avatar-initial';
            initial.textContent = (item.name || '?').charAt(0);
            avatar.appendChild(initial);

            text.className = 'search-result-text';
            name.className = 'search-result-name text-truncate';
            name.textContent = item.name;
            detail.className = 'search-result-detail text-truncate';
            detail.textContent = [item.email, item.phone].filter(Boolean).join(' · ') || item.preview || '';
            text.appendChild(name);
            text.appendChild(detail);

            link.appendChild(avatar);
            link.appendChild(text);
            list.appendChild(link);
        });

        results.replaceChildren(list);
    }

    function search(query) {
        query = query.trim();

        if (controller) {
            controller.abort();
        }

        if (query.length < MIN_LENGTH) {
            lastQuery = '';
            results.replaceChildren();

            return;
        }

        if (query === lastQuery) {
            return;
        }

        lastQuery = query;
        controller = new AbortController();
        message('Mencari…');

        fetch(url + '?q=' + encodeURIComponent(query), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            cache: 'no-store',
            signal: controller.signal,
        }).then(function (response) {
            if ((response.headers.get('Content-Type') || '').indexOf('json') === -1) {
                throw new Error('Sesi berakhir. Muat ulang halaman lalu masuk kembali.');
            }

            return response.json().then(function (data) {
                if (!response.ok) {
                    throw new Error(data.message || 'Pencarian gagal.');
                }

                return data;
            });
        }).then(function (data) {
            render(data.results || [], query);
        }).catch(function (error) {
            if (error.name !== 'AbortError') {
                lastQuery = '';
                message(error.message);
            }
        });
    }

    input.addEventListener('input', function () {
        window.clearTimeout(timer);
        timer = window.setTimeout(function () { search(input.value); }, DEBOUNCE_MS);
    });

    // Enter searches at once; the form is not submitted, so the page does not reload.
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        window.clearTimeout(timer);
        lastQuery = '';
        search(input.value);
    });

    // Escape returns to the previous sidebar (the icon strip) and gives focus back to the icon.
    box.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') {
            return;
        }

        var toggle = document.getElementById('inboxSearchToggle');

        if (toggle && toggle.getAttribute('aria-expanded') === 'true') {
            toggle.click();
            toggle.focus();
        }
    });

    // A search text already in the field (from the URL) is searched when the panel opens.
    var app = document.getElementById('inboxApp');

    if (app) {
        new MutationObserver(function () {
            if (app.getAttribute('data-rail') === 'open' && results.childElementCount === 0) {
                search(input.value);
            }
        }).observe(app, { attributes: true, attributeFilter: ['data-rail'] });
    }
})();
