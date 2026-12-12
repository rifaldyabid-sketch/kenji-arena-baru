(function (window, document) {
    'use strict';

    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const STORAGE_KEY = 'kenji_pt_active';

    function isSameOriginLink(anchor) {
        if (!anchor || !anchor.href) return false;
        if (anchor.target && anchor.target !== '_self') return false;
        if (anchor.hasAttribute('download')) return false;
        if (anchor.hasAttribute('data-bs-toggle')) return false;
        if (anchor.hasAttribute('data-no-transition')) return false;

        const rawHref = anchor.getAttribute('href') || '';
        if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:') || rawHref.startsWith('javascript:')) {
            return false;
        }

        let url;
        try {
            url = new URL(anchor.href, window.location.href);
        } catch (e) {
            return false;
        }

        if (url.origin !== window.location.origin) return false;

        // Ignore pure same-page hash jump
        if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) {
            return false;
        }

        // Ignore clicking exact same URL without hash
        if (url.href === window.location.href) return false;

        return true;
    }

    document.addEventListener('DOMContentLoaded', function () {
        const overlay = document.getElementById('kenji-page-transition');
        if (!overlay) return;

        const layers = overlay.querySelectorAll('.kenji-pt-layer');
        const brand = overlay.querySelector('.kenji-pt-brand');
        const progressBar = document.getElementById('kenji-pt-bar');
        const mainEl = document.querySelector('main');

        if (reduceMotion || typeof window.gsap === 'undefined') {
            overlay.classList.remove('is-covering');
            overlay.style.display = 'none';
            return;
        }

        const gsap = window.gsap;
        let isNavigating = false;
        const cameFromTransition = (function () {
            try {
                const v = window.sessionStorage.getItem(STORAGE_KEY) === '1';
                window.sessionStorage.removeItem(STORAGE_KEY);
                return v;
            } catch (e) {
                return false;
            }
        })();

        function dispatchEntered() {
            window.__kenjiPageTransitionPending = false;
            window.dispatchEvent(new CustomEvent('kenji:page-entered'));
        }

        function resetOverlayHidden() {
            isNavigating = false;
            overlay.classList.remove('is-covering', 'is-leaving');
            gsap.set(overlay, { autoAlpha: 0, pointerEvents: 'none' });
            gsap.set(layers, { yPercent: 105 });
            if (brand) gsap.set(brand, { autoAlpha: 0, scale: 0.9 });
            if (progressBar) gsap.set(progressBar, { scaleX: 0, autoAlpha: 0 });
            if (mainEl) gsap.set(mainEl, { clearProps: 'transform,opacity' });
        }

        // Handle browser Back/Forward cache restore so screen is never stuck covered
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                resetOverlayHidden();
                dispatchEntered();
            }
        });

        // 1. Page Enter Animation
        if (cameFromTransition) {
            window.__kenjiPageTransitionPending = true;
            gsap.set(overlay, { autoAlpha: 1, pointerEvents: 'all' });
            gsap.set(layers, { yPercent: 0 });
            if (brand) gsap.set(brand, { autoAlpha: 1, scale: 1 });
            if (mainEl) gsap.set(mainEl, { opacity: 0, y: 18, scale: 0.99 });

            const enterTl = gsap.timeline({
                onComplete: function () {
                    resetOverlayHidden();
                }
            });

            if (brand) {
                enterTl.to(brand, {
                    autoAlpha: 0,
                    y: -22,
                    scale: 0.92,
                    duration: 0.28,
                    ease: 'power2.in'
                }, 0.06);
            }

            enterTl.to(layers, {
                yPercent: -105,
                duration: 0.68,
                stagger: 0.065,
                ease: 'expo.inOut'
            }, 0.12);

            if (mainEl) {
                enterTl.to(mainEl, {
                    opacity: 1,
                    y: 0,
                    scale: 1,
                    duration: 0.62,
                    ease: 'power3.out',
                    clearProps: 'transform,opacity'
                }, 0.34);
            }

            enterTl.call(dispatchEntered, null, 0.38);
        } else {
            // Direct visit: lightweight crisp entrance without blocking LCP
            resetOverlayHidden();
            if (mainEl) {
                gsap.fromTo(
                    mainEl,
                    { opacity: 0, y: 14 },
                    { opacity: 1, y: 0, duration: 0.55, ease: 'power3.out', clearProps: 'transform,opacity' }
                );
            }
            dispatchEntered();
        }

        // 2. Intercept Internal Links for Smooth Page Leave Curtain
        document.addEventListener('click', function (event) {
            if (isNavigating) return;
            if (event.defaultPrevented || event.button !== 0) return;
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

            const anchor = event.target.closest('a[href]');
            if (!isSameOriginLink(anchor)) return;

            event.preventDefault();
            isNavigating = true;
            const targetUrl = anchor.href;

            try {
                window.sessionStorage.setItem(STORAGE_KEY, '1');
            } catch (e) {
                // ignore storage errors
            }

            overlay.classList.add('is-leaving');
            gsap.set(overlay, { autoAlpha: 1, pointerEvents: 'all' });
            gsap.set(layers, { yPercent: 105 });
            if (brand) gsap.set(brand, { autoAlpha: 0, y: 20, scale: 0.9 });

            const leaveTl = gsap.timeline({
                onComplete: function () {
                    window.location.href = targetUrl;
                }
            });

            if (progressBar) {
                leaveTl.fromTo(
                    progressBar,
                    { scaleX: 0, autoAlpha: 1 },
                    { scaleX: 1, duration: 0.44, ease: 'power2.inOut' },
                    0
                );
            }

            if (mainEl) {
                leaveTl.to(mainEl, {
                    opacity: 0.35,
                    scale: 0.985,
                    duration: 0.34,
                    ease: 'power2.in'
                }, 0);
            }

            // Gold laser -> Royal Blue -> Deep Obsidian sweep up
            leaveTl.to(Array.from(layers).reverse(), {
                yPercent: 0,
                duration: 0.48,
                stagger: 0.055,
                ease: 'expo.inOut'
            }, 0.02);

            if (brand) {
                leaveTl.to(brand, {
                    autoAlpha: 1,
                    y: 0,
                    scale: 1,
                    duration: 0.3,
                    ease: 'power3.out'
                }, 0.24);
            }
        });
    });
})(window, document);
