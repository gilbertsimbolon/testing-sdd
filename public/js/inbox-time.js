/*
 * Time labels of the conversation list, as GoHighLevel shows them, in the
 * user's own time zone: "12:49 AM" today, "Aug 14" earlier this year,
 * "Aug 14, 2025" in earlier years. The server renders the same label in the app
 * time zone as a fallback; this script replaces it, also for rows that polling
 * adds later.
 */
(function () {
    'use strict';

    var list = document.getElementById('conversationList');

    if (!list) {
        return;
    }

    var timeFormat = new Intl.DateTimeFormat('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
    var dayFormat = new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric' });
    var yearFormat = new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    var fullFormat = new Intl.DateTimeFormat('en-US', { dateStyle: 'medium', timeStyle: 'short' });

    function clean(text) {
        // Newer ICU versions put a narrow no-break space before AM/PM.
        return text.replace(/[  ]/g, ' ');
    }

    function label(date, now) {
        if (date.toDateString() === now.toDateString()) {
            return clean(timeFormat.format(date));
        }

        return clean((date.getFullYear() === now.getFullYear() ? dayFormat : yearFormat).format(date));
    }

    function apply(root) {
        var now = new Date();

        root.querySelectorAll('time[data-conversation-time]').forEach(function (element) {
            var date = new Date(element.getAttribute('datetime'));

            if (isNaN(date.getTime())) {
                return;
            }

            var text = label(date, now);

            // Only write when it changes, so the observer below does not loop.
            if (element.textContent !== text) {
                element.textContent = text;
            }

            element.setAttribute('title', clean(fullFormat.format(date)));
        });
    }

    new MutationObserver(function () { apply(list); }).observe(list, { childList: true, subtree: true });

    // The label of "today" changes at midnight.
    window.setInterval(function () { apply(list); }, 60000);

    apply(list);
})();
