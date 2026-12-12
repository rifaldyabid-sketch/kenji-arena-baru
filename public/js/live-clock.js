(function (window, document) {
    'use strict';

    function formatWib(now, mode) {
        try {
            const dateFull = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                weekday: 'long',
                day: '2-digit',
                month: 'long',
                year: 'numeric'
            }).format(now);

            const dateShort = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            }).format(now);

            const timeStr = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            }).format(now).replace(/\./g, ':');

            if (mode === 'full') {
                return dateFull + ' • ' + timeStr + ' WIB';
            }
            if (mode === 'time') {
                return timeStr + ' WIB';
            }
            return dateShort + ' • ' + timeStr + ' WIB';
        } catch (e) {
            return now.toLocaleString('id-ID') + ' WIB';
        }
    }

    function tickClocks() {
        const els = document.querySelectorAll('[data-live-clock]');
        if (!els.length) return;
        const now = new Date();
        els.forEach(function (el) {
            el.textContent = formatWib(now, el.dataset.liveClock || 'short');
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        tickClocks();
        window.setInterval(tickClocks, 1000);
    });
})(window, document);
