(function () {
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const selector = [
        'button:not(.btn-close)',
        '.btn',
        '.btn-kenji',
        '.btn-dashboard',
        '.btn-auth-primary',
        '.btn-event-cta',
        '.admin-sidebar .nav-link',
        '.site-nav .nav-link',
        '.badge-admin',
        '.chat-send-circle',
        '.chat-plus-btn',
        '.chat-thread-item',
        '.list-group-item-action',
        '.page-link',
        'label.btn'
    ].join(', ');

    document.addEventListener('pointerdown', function (event) {
        if (event.button !== 0 && event.pointerType === 'mouse') {
            return;
        }

        const target = event.target.closest(selector);
        if (!target || target.disabled || target.classList.contains('disabled')) {
            return;
        }

        // Efek tekan membal tetap terlihat meski klik sangat cepat
        target.classList.remove('kenji-pressed');
        void target.offsetWidth;
        target.classList.add('kenji-pressed');
        window.setTimeout(function () {
            target.classList.remove('kenji-pressed');
        }, 200);

        // Efek riak gelombang dari titik klik
        const rect = target.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height, 44);
        const wave = document.createElement('span');

        wave.className = 'kenji-ripple-wave';
        wave.style.width = size + 'px';
        wave.style.height = size + 'px';
        wave.style.left = (event.clientX - rect.left - size / 2) + 'px';
        wave.style.top = (event.clientY - rect.top - size / 2) + 'px';

        target.appendChild(wave);
        window.setTimeout(function () {
            wave.remove();
        }, 580);
    }, { passive: true });
})();
