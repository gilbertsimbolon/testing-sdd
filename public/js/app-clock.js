/*
 * Local clock for the navbar (SDD T4 02.10): shows the time and date of the
 * user's device in the device time zone. Updates every second while the tab is
 * visible; no server time is involved.
 */
(function () {
    'use strict';

    var timeElement = document.getElementById('app-clock-time');
    var dateElement = document.getElementById('app-clock-date');
    var clock = document.getElementById('app-clock');

    if (!timeElement) {
        return;
    }

    var timeFormat = new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hourCycle: 'h23',
    });
    var dateFormat = new Intl.DateTimeFormat('id-ID', {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
    var zoneFormat = new Intl.DateTimeFormat('id-ID', { timeZoneName: 'short' });
    var timer = null;

    function zoneName() {
        var part = zoneFormat.formatToParts(new Date()).find(function (item) {
            return item.type === 'timeZoneName';
        });

        return part ? part.value : '';
    }

    function tick() {
        var now = new Date();

        timeElement.textContent = timeFormat.format(now).replace(/\./g, ':');
        timeElement.setAttribute('datetime', now.toISOString());

        if (dateElement) {
            dateElement.textContent = dateFormat.format(now);
        }
    }

    function start() {
        if (timer === null) {
            tick();
            timer = window.setInterval(tick, 1000);
        }
    }

    function stop() {
        window.clearInterval(timer);
        timer = null;
    }

    if (clock) {
        var zone = Intl.DateTimeFormat().resolvedOptions().timeZone;

        clock.setAttribute('title', 'Waktu lokal perangkat Anda (' + (zone || zoneName()) + ')');
    }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            stop();
        } else {
            start();
        }
    });

    start();
})();
