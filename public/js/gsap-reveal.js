(function (window, document) {
    'use strict';

    function splitNodeIntoWords(node, extraWordClass) {
        if (node.nodeType === Node.TEXT_NODE) {
            const text = node.nodeValue || '';
            if (!text.trim()) {
                return;
            }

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

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof window.gsap === 'undefined' || typeof window.ScrollTrigger === 'undefined') {
            return;
        }

        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        window.gsap.registerPlugin(window.ScrollTrigger);

        const headings = document.querySelectorAll('.hero h1, .section-title');
        headings.forEach(function (heading) {
            if (heading.dataset.gsapSplit === '1') return;
            heading.dataset.gsapSplit = '1';

            Array.from(heading.childNodes).forEach(function (child) {
                splitNodeIntoWords(child, '');
            });

            const words = heading.querySelectorAll('.gsap-word');
            if (!words.length) return;

            const isHero = Boolean(heading.closest('.hero'));

            window.gsap.fromTo(
                words,
                {
                    yPercent: 115,
                    opacity: 0
                },
                {
                    yPercent: 0,
                    opacity: 1,
                    duration: 0.72,
                    ease: 'power3.out',
                    stagger: isHero ? 0.08 : 0.09,
                    clearProps: 'transform',
                    scrollTrigger: {
                        trigger: heading,
                        start: isHero ? 'top 95%' : 'top 88%',
                        once: true
                    }
                }
            );
        });
    });
})(window, document);
