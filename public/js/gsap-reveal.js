(function (window, document) {
    'use strict';

    function splitNodeIntoWords(node, extraWordClass) {
        if (node.nodeType === Node.TEXT_NODE) {
            const text = node.nodeValue || '';
            if (!text.trim()) return;

            const frag = document.createDocumentFragment();
            const tokens = text.split(/(\s+)/);

            tokens.forEach(function (token) {
                if (!token) return;
                if (/^\s+$/.test(token)) {
                    frag.appendChild(document.createTextNode(token));
                    return;
                }

                const mask = document.createElement('span');
                mask.className = 'gsap-word-mask';

                const word = document.createElement('span');
                word.className = extraWordClass ? ('gsap-word ' + extraWordClass) : 'gsap-word';
                word.textContent = token;

                mask.appendChild(word);
                frag.appendChild(mask);
            });

            node.parentNode.replaceChild(frag, node);
            return;
        }

        if (node.nodeType === Node.ELEMENT_NODE && node.tagName !== 'BR') {
            const isGradasi = node.classList.contains('gradasi');
            const childExtra = isGradasi ? 'gradasi' : extraWordClass;
            if (isGradasi) {
                node.classList.remove('gradasi');
            }

            Array.from(node.childNodes).forEach(function (child) {
                splitNodeIntoWords(child, childExtra);
            });
        }
    }

    function initMaskingAnimations() {
        if (typeof window.gsap === 'undefined' || typeof window.ScrollTrigger === 'undefined') {
            return;
        }

        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const gsap = window.gsap;
        const ScrollTrigger = window.ScrollTrigger;
        gsap.registerPlugin(ScrollTrigger);

        // 1. Cinematic Word-by-Word Masking Reveal for Headings
        const headings = document.querySelectorAll('.hero h1, .section-title, .lokasi-heading');
        headings.forEach(function (heading) {
            if (heading.dataset.gsapSplit === '1') return;
            heading.dataset.gsapSplit = '1';
            heading.classList.add('gsap-mask-heading');

            Array.from(heading.childNodes).forEach(function (child) {
                splitNodeIntoWords(child, '');
            });

            const words = heading.querySelectorAll('.gsap-word');
            if (!words.length) return;

            const isHero = Boolean(heading.closest('.hero'));

            const tl = gsap.timeline({
                scrollTrigger: isHero ? undefined : {
                    trigger: heading,
                    start: 'top 88%',
                    once: true
                },
                delay: isHero ? 0.08 : 0
            });

            tl.fromTo(
                words,
                {
                    yPercent: 120,
                    rotateZ: 3.5,
                    opacity: 0,
                    clipPath: 'inset(0 0 100% 0)'
                },
                {
                    yPercent: 0,
                    rotateZ: 0,
                    opacity: 1,
                    clipPath: 'inset(0 0 0% 0)',
                    duration: isHero ? 0.92 : 0.84,
                    ease: 'expo.out',
                    stagger: isHero ? 0.065 : 0.075,
                    clearProps: 'transform,clipPath'
                }
            );

            // Subtle gold shimmer sweep class once unmasked
            tl.call(function () {
                heading.classList.add('is-unmasked');
            }, null, '-=0.45');
        });

        // 2. Smooth Clip-Path Mask Reveal for Hero Badges, Lead Paragraphs & Section Subtitles
        const maskBlocks = document.querySelectorAll('.hero-badge, .hero .lead, .lokasi-eyebrow, .lokasi-desc');
        maskBlocks.forEach(function (el, idx) {
            if (el.dataset.gsapMaskBlock === '1') return;
            el.dataset.gsapMaskBlock = '1';

            const isHero = Boolean(el.closest('.hero'));

            gsap.fromTo(
                el,
                {
                    y: 22,
                    opacity: 0,
                    clipPath: 'inset(0 0 100% 0)'
                },
                {
                    y: 0,
                    opacity: 1,
                    clipPath: 'inset(0 0 0% 0)',
                    duration: 0.85,
                    delay: isHero ? 0.16 + idx * 0.08 : 0.06,
                    ease: 'power4.out',
                    clearProps: 'transform,clipPath',
                    scrollTrigger: isHero ? undefined : {
                        trigger: el,
                        start: 'top 90%',
                        once: true
                    }
                }
            );
        });

        // 3. Staggered Rise Reveal for Cards on Scroll (excluding Hero Live Card so LCP stays instant)
        const scrollCards = Array.from(document.querySelectorAll('.section .card-kenji')).filter(function (c) {
            return !c.closest('.hero');
        });

        if (scrollCards.length) {
            gsap.set(scrollCards, { y: 26, opacity: 0, scale: 0.985 });
            ScrollTrigger.batch(scrollCards, {
                start: 'top 90%',
                once: true,
                onEnter: function (batch) {
                    gsap.to(batch, {
                        y: 0,
                        opacity: 1,
                        scale: 1,
                        duration: 0.72,
                        ease: 'power3.out',
                        stagger: 0.07,
                        clearProps: 'transform,opacity'
                    });
                }
            });
        }
    }

    let started = false;
    function startOnce() {
        if (started) return;
        started = true;
        initMaskingAnimations();
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (window.__kenjiPageTransitionPending) {
            window.addEventListener('kenji:page-entered', startOnce, { once: true });
            window.setTimeout(startOnce, 650);
        } else {
            startOnce();
        }
    });
})(window, document);
