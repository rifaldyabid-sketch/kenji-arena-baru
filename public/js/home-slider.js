(function (window, document) {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const slider = document.getElementById('kenji-home-slider');
        if (!slider) return;

        const slides = Array.from(slider.querySelectorAll('.kenji-slide'));
        const dots = Array.from(slider.querySelectorAll('.kenji-slider-dot'));
        const prevBtn = slider.querySelector('.kenji-slider-prev');
        const nextBtn = slider.querySelector('.kenji-slider-next');
        const progressBar = slider.querySelector('.kenji-slider-progress-fill');

        if (slides.length === 0) return;

        const intervalMs = Number(slider.dataset.interval || 5000);
        const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        let current = 0;
        let timer = null;
        let paused = false;
        let touchStartX = 0;
        let touchStartY = 0;

        function restartProgress() {
            if (!progressBar || slides.length <= 1 || reduceMotion) return;
            progressBar.style.transition = 'none';
            progressBar.style.width = '0%';
            void progressBar.offsetWidth;
            progressBar.style.transition = 'width ' + intervalMs + 'ms linear';
            progressBar.style.width = '100%';
        }

        function goTo(index) {
            const total = slides.length;
            const nextIdx = ((index % total) + total) % total;

            slides.forEach(function (slide, idx) {
                const active = idx === nextIdx;
                slide.classList.toggle('is-active', active);
                slide.setAttribute('aria-hidden', active ? 'false' : 'true');
            });

            dots.forEach(function (dot, idx) {
                const active = idx === nextIdx;
                dot.classList.toggle('is-active', active);
                dot.setAttribute('aria-current', active ? 'true' : 'false');
            });

            current = nextIdx;
            if (!paused) {
                restartProgress();
            }
        }

        function startAuto() {
            stopAuto();
            if (slides.length <= 1 || reduceMotion) return;
            restartProgress();
            timer = window.setInterval(function () {
                if (!paused && !document.hidden) {
                    goTo(current + 1);
                }
            }, intervalMs);
        }

        function stopAuto() {
            if (timer) {
                window.clearInterval(timer);
                timer = null;
            }
            if (progressBar) {
                progressBar.style.transition = 'none';
            }
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                goTo(current - 1);
                if (!paused) startAuto();
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                goTo(current + 1);
                if (!paused) startAuto();
            });
        }

        dots.forEach(function (dot, idx) {
            dot.addEventListener('click', function () {
                goTo(idx);
                if (!paused) startAuto();
            });
        });

        // Pause saat mouse di atas slider, resume saat mouse keluar
        slider.addEventListener('mouseenter', function () {
            paused = true;
            stopAuto();
        });
        slider.addEventListener('mouseleave', function () {
            paused = false;
            startAuto();
        });

        // Dukungan swipe pada perangkat mobile / sentuh
        slider.addEventListener('touchstart', function (e) {
            if (!e.touches || !e.touches.length) return;
            touchStartX = e.touches[0].clientX;
            touchStartY = e.touches[0].clientY;
            paused = true;
            stopAuto();
        }, { passive: true });

        slider.addEventListener('touchend', function (e) {
            if (!e.changedTouches || !e.changedTouches.length) return;
            const dx = e.changedTouches[0].clientX - touchStartX;
            const dy = e.changedTouches[0].clientY - touchStartY;
            if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
                if (dx < 0) {
                    goTo(current + 1);
                } else {
                    goTo(current - 1);
                }
            }
            paused = false;
            startAuto();
        }, { passive: true });

        goTo(0);
        startAuto();
    });
})(window, document);
