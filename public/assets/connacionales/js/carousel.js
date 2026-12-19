(() => {
    'use strict';

    const carousel = document.querySelector('[data-carousel]');

    if (!carousel) {
        return;
    }

    const track = carousel.querySelector('[data-carousel-track]');
    const slides = [...carousel.querySelectorAll('[data-carousel-slide]')];
    const dots = [...carousel.querySelectorAll('[data-carousel-dot]')];
    const status = carousel.querySelector('[data-carousel-status]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const pauseReasons = new Set();
    let activeIndex = 0;
    let intervalId;
    let cooldownId;
    let pointerStartX;
    let pointerScrollLeft;
    let didDrag = false;

    const stopAutoplay = () => {
        clearInterval(intervalId);
        intervalId = undefined;
    };

    // Solo existe un intervalo mientras el carrusel puede avanzar.
    const startAutoplay = () => {
        stopAutoplay();

        if (slides.length < 2 || reducedMotion.matches || document.hidden || pauseReasons.size > 0) {
            return;
        }

        intervalId = setInterval(() => goTo(activeIndex + 1, false), 10000);
    };

    const pause = (reason) => {
        pauseReasons.add(reason);
        stopAutoplay();
    };

    const resume = (reason) => {
        pauseReasons.delete(reason);
        startAutoplay();
    };

    const manualCooldown = () => {
        pause('cooldown');
        clearTimeout(cooldownId);
        cooldownId = setTimeout(() => resume('cooldown'), 2500);
    };

    const setActive = (index, announce) => {
        if (activeIndex === index && !announce) {
            return;
        }

        activeIndex = index;
        dots.forEach((dot, dotIndex) => {
            if (dotIndex === index) {
                dot.setAttribute('aria-current', 'true');
            } else {
                dot.removeAttribute('aria-current');
            }
        });
        status.setAttribute('aria-live', announce ? 'polite' : 'off');
        status.textContent = `Imagen ${index + 1} de ${slides.length}`;
    };

    function goTo(index, manual = true) {
        const nextIndex = (index + slides.length) % slides.length;

        if (manual) {
            manualCooldown();
        }

        setActive(nextIndex, manual);
        track.scrollTo({
            left: slides[nextIndex].offsetLeft - slides[0].offsetLeft,
            behavior: reducedMotion.matches ? 'auto' : 'smooth',
        });
    }

    // El slide visible también cambia al desplazar con el dedo o el mouse.
    const observer = new IntersectionObserver((entries) => {
        const visible = entries
            .filter((entry) => entry.isIntersecting && entry.intersectionRatio >= 0.55)
            .sort((first, second) => second.intersectionRatio - first.intersectionRatio)[0];

        if (visible) {
            setActive(slides.indexOf(visible.target), false);
        }
    }, { root: track, threshold: [0.55, 0.7, 0.85, 1] });

    slides.forEach((slide) => observer.observe(slide));

    carousel.querySelector('[data-carousel-prev]').addEventListener('click', () => goTo(activeIndex - 1));
    carousel.querySelector('[data-carousel-next]').addEventListener('click', () => goTo(activeIndex + 1));
    dots.forEach((dot, index) => dot.addEventListener('click', () => goTo(index)));

    carousel.addEventListener('pointerenter', (event) => {
        if (event.pointerType === 'mouse') {
            pause('hover');
        }
    });
    carousel.addEventListener('pointerleave', (event) => {
        if (event.pointerType === 'mouse') {
            resume('hover');
        }
    });
    carousel.addEventListener('focusin', () => pause('focus'));
    carousel.addEventListener('focusout', (event) => {
        if (!carousel.contains(event.relatedTarget)) {
            resume('focus');
        }
    });

    track.addEventListener('touchstart', () => pause('touch'), { passive: true });
    track.addEventListener('touchend', () => {
        resume('touch');
        manualCooldown();
    }, { passive: true });
    track.addEventListener('touchcancel', () => resume('touch'), { passive: true });
    track.addEventListener('wheel', manualCooldown, { passive: true });

    track.addEventListener('pointerdown', (event) => {
        if (event.pointerType !== 'mouse' || event.button !== 0) {
            return;
        }

        pointerStartX = event.clientX;
        pointerScrollLeft = track.scrollLeft;
        didDrag = false;
        pause('drag');
    });
    track.addEventListener('pointermove', (event) => {
        if (pointerStartX === undefined) {
            return;
        }

        const distance = event.clientX - pointerStartX;

        if (Math.abs(distance) > 5) {
            didDrag = true;
            track.classList.add('is-dragging');
            track.scrollLeft = pointerScrollLeft - distance;
            event.preventDefault();
        }
    });
    const finishDrag = () => {
        if (pointerStartX === undefined) {
            return;
        }

        pointerStartX = undefined;
        track.classList.remove('is-dragging');
        resume('drag');

        if (didDrag) {
            manualCooldown();
        }
    };
    track.addEventListener('pointerup', finishDrag);
    track.addEventListener('pointercancel', finishDrag);
    track.addEventListener('pointerleave', finishDrag);
    track.addEventListener('click', (event) => {
        if (didDrag) {
            event.preventDefault();
            didDrag = false;
        }
    }, true);

    track.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            goTo(activeIndex + (event.key === 'ArrowRight' ? 1 : -1));
        }
    });
    document.addEventListener('visibilitychange', startAutoplay);
    reducedMotion.addEventListener('change', startAutoplay);

    carousel.classList.add('is-ready');
    startAutoplay();
})();
