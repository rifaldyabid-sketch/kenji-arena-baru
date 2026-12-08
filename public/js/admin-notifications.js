(function () {
    const root = document.getElementById('admin-notif-root');
    if (!root) return;

    const endpoint = root.dataset.endpoint;
    const bellBtn = document.getElementById('admin-notif-btn');
    const bellBadge = document.getElementById('admin-notif-badge');
    const listEl = document.getElementById('admin-notif-list');
    const countTotalEl = document.getElementById('admin-notif-total-label');
    const chipBooking = document.getElementById('notif-chip-booking');
    const chipBayar = document.getElementById('notif-chip-pembayaran');
    const chipEvent = document.getElementById('notif-chip-event');
    const chipChat = document.getElementById('notif-chip-chat');
    const toastStack = document.getElementById('admin-notif-toast-stack');

    const navBadges = {
        booking: document.getElementById('nav-booking-badge'),
        pembayaran: document.getElementById('nav-pembayaran-badge'),
        event: document.getElementById('nav-event-badge'),
        chat: document.getElementById('nav-chat-badge'),
    };

    let knownKeys = new Set(
        (root.dataset.initialKeys || '')
            .split(',')
            .map(function (s) { return s.trim(); })
            .filter(Boolean)
    );
    let loggingOut = false;

    function fmtBadge(n) {
        const num = Number(n || 0);
        return num > 99 ? '99+' : String(num);
    }

    function setBadge(el, count) {
        if (!el) return;
        const num = Number(count || 0);
        el.textContent = fmtBadge(num);
        el.classList.toggle('d-none', num <= 0);
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function typeMeta(type) {
        switch (type) {
            case 'booking':
                return { cls: 'booking', icon: '&#128197;' };
            case 'pembayaran':
                return { cls: 'pembayaran', icon: '&#128179;' };
            case 'event':
                return { cls: 'event', icon: '&#127942;' };
            case 'chat':
            default:
                return { cls: 'chat', icon: '&#128172;' };
        }
    }

    function playSoftDing() {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            const ctx = new AudioCtx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(880, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(1174.66, ctx.currentTime + 0.12);
            gain.gain.setValueAtTime(0.06, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.36);
        } catch (_) {}
    }

    function ringBell() {
        if (!bellBtn) return;
        bellBtn.classList.remove('ringing');
        void bellBtn.offsetWidth;
        bellBtn.classList.add('ringing');
        window.setTimeout(function () {
            bellBtn.classList.remove('ringing');
        }, 900);
    }

    function showToast(item) {
        if (!toastStack) return;
        const meta = typeMeta(item.type);
        const toast = document.createElement('div');
        toast.className = 'admin-notif-toast';
        toast.innerHTML =
            '<a href="' + escapeHtml(item.url) + '" class="admin-notif-toast-body text-decoration-none">' +
                '<span class="admin-notif-icon ' + meta.cls + '">' + meta.icon + '</span>' +
                '<span class="min-w-0 flex-grow-1">' +
                    '<span class="d-flex align-items-center justify-content-between gap-2">' +
                        '<span class="fw-bold text-dark small text-truncate">' + escapeHtml(item.title) + '</span>' +
                        '<span class="badge rounded-pill admin-notif-pill ' + meta.cls + '">' + escapeHtml(item.label) + '</span>' +
                    '</span>' +
                    '<span class="d-block text-secondary small text-truncate mt-1">' + escapeHtml(item.subtitle) + '</span>' +
                '</span>' +
            '</a>' +
            '<button type="button" class="btn-close admin-notif-toast-close" aria-label="Tutup"></button>';

        const closeBtn = toast.querySelector('.admin-notif-toast-close');
        function dismiss() {
            toast.classList.add('leaving');
            window.setTimeout(function () { toast.remove(); }, 220);
        }
        if (closeBtn) {
            closeBtn.addEventListener('click', dismiss);
        }

        toastStack.appendChild(toast);
        window.setTimeout(dismiss, 7000);
    }

    function renderDropdown(data) {
        const counts = data.counts || {};
        const items = Array.isArray(data.items) ? data.items : [];

        const lapanganCounts = data.lapangan_counts || {};
        const totalLapanganAktif = Object.values(lapanganCounts).reduce(function (sum, v) {
            return sum + Number(v || 0);
        }, 0);

        setBadge(bellBadge, counts.total);
        setBadge(navBadges.booking, Math.max(Number(counts.booking || 0) + Number(counts.pembayaran || 0), totalLapanganAktif));
        setBadge(navBadges.pembayaran, counts.pembayaran);
        setBadge(navBadges.event, counts.event);
        setBadge(navBadges.chat, counts.chat);

        document.querySelectorAll('[data-lapangan-badge]').forEach(function (el) {
            const lapId = el.dataset.lapanganBadge;
            setBadge(el, lapanganCounts[lapId] || 0);
        });

        if (countTotalEl) {
            countTotalEl.textContent = (counts.total || 0) > 0
                ? counts.total + ' menunggu'
                : 'Semua beres';
        }
        if (chipBooking) chipBooking.textContent = 'Booking: ' + (counts.booking || 0);
        if (chipBayar) chipBayar.textContent = 'Bayar: ' + (counts.pembayaran || 0);
        if (chipEvent) chipEvent.textContent = 'Event: ' + (counts.event || 0);
        if (chipChat) chipChat.textContent = 'Chat: ' + (counts.chat || 0);

        if (!listEl) return;

        if (items.length === 0) {
            listEl.innerHTML =
                '<div class="text-center text-secondary small py-4 px-3">' +
                    '<div class="fw-semibold text-dark mb-1">Tidak ada notifikasi masuk</div>' +
                    '<div>Booking, pembayaran, event, dan chat sudah ditangani.</div>' +
                '</div>';
            return;
        }

        listEl.innerHTML = items.map(function (item) {
            const meta = typeMeta(item.type);
            return (
                '<a href="' + escapeHtml(item.url) + '" class="admin-notif-item text-decoration-none">' +
                    '<span class="admin-notif-icon ' + meta.cls + '">' + meta.icon + '</span>' +
                    '<span class="min-w-0 flex-grow-1">' +
                        '<span class="d-flex align-items-center justify-content-between gap-2">' +
                            '<span class="fw-semibold text-dark small text-truncate">' + escapeHtml(item.title) + '</span>' +
                            '<span class="badge rounded-pill admin-notif-pill ' + meta.cls + '">' + escapeHtml(item.label) + '</span>' +
                        '</span>' +
                        '<span class="d-block text-secondary small text-truncate">' + escapeHtml(item.subtitle) + '</span>' +
                        '<span class="d-block text-muted" style="font-size:.72rem">' + escapeHtml(item.time_ago) + '</span>' +
                    '</span>' +
                '</a>'
            );
        }).join('');
    }

    async function pollNotifications() {
        if (document.hidden || loggingOut || !endpoint) return;

        try {
            const res = await fetch(endpoint, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            if (!res.ok) return;

            const data = await res.json();
            const items = Array.isArray(data.items) ? data.items : [];
            const newItems = items.filter(function (item) {
                return item.key && !knownKeys.has(item.key);
            });

            renderDropdown(data);

            if (newItems.length > 0) {
                ringBell();
                playSoftDing();
                newItems.slice(0, 3).forEach(showToast);
            }

            knownKeys = new Set(items.map(function (item) { return item.key; }).filter(Boolean));
        } catch (_) {}
    }

    const timer = window.setInterval(pollNotifications, 5000);

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden && !loggingOut) {
            pollNotifications();
        }
    });

    document.querySelectorAll('form[action$="/logout"]').forEach(function (form) {
        form.addEventListener('submit', function () {
            loggingOut = true;
            window.clearInterval(timer);
        });
    });
})();
