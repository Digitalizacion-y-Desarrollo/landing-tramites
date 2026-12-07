(() => {
    'use strict';

    const { gsap, ScrollTrigger } = window;

    if (!gsap || !ScrollTrigger) {
        return;
    }

    gsap.registerPlugin(ScrollTrigger);

    const motion = gsap.matchMedia();

    motion.add('(prefers-reduced-motion: no-preference)', () => {
        const reveal = (selector, offset = 28) => {
            document.querySelectorAll(selector).forEach((item) => {
                gsap.from(item, {
                    opacity: 0,
                    y: offset,
                    duration: 0.72,
                    ease: 'power2.out',
                    scrollTrigger: {
                        trigger: item,
                        start: 'top 88%',
                        once: true,
                    },
                });
            });
        };

        gsap.from('.hero-copy > *', {
            opacity: 0,
            y: 18,
            duration: 0.72,
            ease: 'power2.out',
            stagger: 0.08,
        });

        gsap.from('.hero-visual', {
            opacity: 0,
            duration: 1,
            ease: 'power1.out',
        });

        reveal('.categories-section .section-heading');
        reveal('.category-card', 36);
        reveal('.catalog-section .section-heading');
        reveal('.filter-panel');
        reveal('.results-bar', 18);
        reveal('.service-grid');
        reveal('.help-section .section-heading');
        reveal('.steps-grid li', 30);
        reveal('.contact-grid > *', 32);

        window.addEventListener('load', () => ScrollTrigger.refresh(), { once: true });
    });
})();
