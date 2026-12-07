(function () {
    const root = document.getElementById('user-notif-root');
    if (!root) return;

    const endpoint = root.dataset.endpoint;
    const readEndpoint = root.dataset.readEndpoint;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const bellBtn = document.getElementById('user-notif-btn');
    const bellBadge = document.getElementById('user-notif-badge');
    const listEl = document.getElementById('user-notif-list');
    const totalLabel = document.getElementById('user-notif-total-label');
    const markReadBtn = document.getElementById('user-notif-mark-read');
    const bookingBadge = document.getElementById('nav-user-booking-badge');
    const chatBadge = document.getElementById('nav-chat-badge');
    const toastStack = document.getElementById('user-notif-toast-stack');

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
            case 'confirmed':
                return { cls: 'confirmed', icon: '&#10004;' };
            case 'selesai':
                return { cls: 'booking', icon: '&#127942;' };
            case 'ditolak':
                return { cls: 'ditolak', icon: '&#10006;' };
            default:
                return { cls: 'booking', icon: '&#128276;' };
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
            osc.frequency.setValueAtTime(784, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(1046.5, ctx.currentTime + 0.14);
            gain.gain.setValueAtTime(0.06, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.38);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.39);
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
        if (item.type === 'confirmed') {
            toast.style.borderLeftColor = '#16a34a';
        } else if (item.type === 'ditolak') {
            toast.style.borderLeftColor = '#dc2626';
        }
        toast.innerHTML =
            '<a href="' + escapeHtml(item.url) + '" class="admin-notif-toast-body text-decoration-none">' +
                '<span class="admin-notif-icon ' + meta.cls + '">' + meta.icon + '</span>' +
                '<span class="min-w-0 flex-grow-1">' +
                    '<span class="d-flex align-items-center justify-content-between gap-2">' +
                        '<span class="fw-bold text-dark small text-truncate">' + escapeHtml(item.title) + '</span>' +
                        '<span class="badge rounded-pill admin-notif-pill ' + meta.cls + '">' + escapeHtml(item.label) + '</span>' +
                    '</span>' +
                    '<span class="d-block text-secondary small mt-1">' + escapeHtml(item.subtitle) + '</span>' +
                '</span>' +
            '</a>' +
            '<button type="button" class="btn-close admin-notif-toast-close" aria-label="Tutup"></button>';

        const closeBtn = toast.querySelector('.admin-notif-toast-close');
        function dismiss() {
            toast.classList.add('leaving');
            window.setTimeout(function () { toast.remove(); }, 220);
        }
        if (closeBtn) closeBtn.addEventListener('click', dismiss);

        toastStack.appendChild(toast);
        window.setTimeout(dismiss, 8000);
    }

    function renderDropdown(data) {
        const unreadCount = Number(data.unread_count || 0);
        const items = Array.isArray(data.items) ? data.items : [];

        setBadge(bellBadge, unreadCount);
        setBadge(bookingBadge, Number(data.unread_booking || 0));
        setBadge(chatBadge, Number(data.chat_unread || 0));

        if (totalLabel) {
            totalLabel.textContent = unreadCount > 0 ? unreadCount + ' baru' : 'Terbaru';
        }

        if (!listEl) return;

        if (items.length === 0) {
            listEl.innerHTML =
                '<div class="text-center text-secondary small py-4 px-3">' +
                    '<div class="fw-semibold text-dark mb-1">Belum ada notifikasi</div>' +
                    '<div>Notifikasi akan muncul saat admin mengonfirmasi booking Anda.</div>' +
                '</div>';
            return;
        }

        listEl.innerHTML = items.map(function (item) {
            const meta = typeMeta(item.type);
            const unreadCls = item.is_unread ? ' style="background:#f0fdf4;"' : '';
            return (
                '<a href="' + escapeHtml(item.url) + '" class="admin-notif-item text-decoration-none"' + unreadCls + '>' +
                    '<span class="admin-notif-icon ' + meta.cls + '">' + meta.icon + '</span>' +
                    '<span class="min-w-0 flex-grow-1">' +
                        '<span class="d-flex align-items-center justify-content-between gap-2">' +
                            '<span class="fw-semibold text-dark small text-truncate">' + escapeHtml(item.title) + '</span>' +
                            '<span class="badge rounded-pill admin-notif-pill ' + meta.cls + '">' + escapeHtml(item.label) + '</span>' +
                        '</span>' +
                        '<span class="d-block text-secondary small">' + escapeHtml(item.subtitle) + '</span>' +
                        '<span class="d-block text-muted mt-1" style="font-size:.72rem">' + escapeHtml(item.time_ago) + '</span>' +
                    '</span>' +
                '</a>'
            );
        }).join('');
    }

    async function markAllRead() {
        if (!readEndpoint || loggingOut) return;
        try {
            await fetch(readEndpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            setBadge(bellBadge, 0);
            setBadge(bookingBadge, 0);
            if (totalLabel) totalLabel.textContent = 'Terbaru';
        } catch (_) {}
    }

    if (bellBtn) {
        bellBtn.addEventListener('shown.bs.dropdown', function () {
            if (bellBadge && !bellBadge.classList.contains('d-none')) {
                markAllRead();
            }
        });
    }
    if (markReadBtn) {
        markReadBtn.addEventListener('click', function (e) {
            e.preventDefault();
            markAllRead();
        });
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
