/*
 * mobile.de bundle for Contao Open Source CMS
 *
 * Copyright (c) 2026 pdir / digital agentur // pdir GmbH
 *
 * @package    mobilede-bundle
 * @link       https://pdir.de/mobilede.html
 * @license    proprietary / pdir license - All-rights-reserved - commercial extension
 * @author     Mathias Arzberger <support@pdir.dev>
 *
 * Image gallery and back link of the Twig vehicle detail page (without jQuery).
 */
(function () {
    'use strict';

    function initGallery(gallery) {
        const track = gallery.querySelector('[data-vehicle-gallery-track]');
        const slides = Array.from(track.children);
        const status = gallery.querySelector('[data-vehicle-gallery-status]');
        const prev = gallery.querySelector('[data-vehicle-gallery-prev]');
        const next = gallery.querySelector('[data-vehicle-gallery-next]');
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (slides.length < 2) {
            return;
        }

        function current() {
            return Math.round(track.scrollLeft / (track.clientWidth || 1));
        }

        function goTo(index) {
            const target = (index + slides.length) % slides.length;
            track.scrollTo({ left: slides[target].offsetLeft - track.offsetLeft, behavior: reduceMotion ? 'auto' : 'smooth' });
        }

        function update() {
            const index = Math.min(current(), slides.length - 1);

            if (status) {
                status.textContent = index + 1 + ' / ' + slides.length;
            }

            slides.forEach((slide, i) => slide.setAttribute('aria-hidden', i === index ? 'false' : 'true'));
        }

        prev?.addEventListener('click', () => goTo(current() - 1));
        next?.addEventListener('click', () => goTo(current() + 1));

        track.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                goTo(current() - 1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                goTo(current() + 1);
            }
        });

        let timeout;

        track.addEventListener('scroll', () => {
            clearTimeout(timeout);
            timeout = setTimeout(update, 50);
        }, { passive: true });

        update();
    }

    // Show the back link only if the visitor came from this website
    function initBackLink(element) {
        let referrer;

        try {
            referrer = new URL(document.referrer);
        } catch (e) {
            return;
        }

        if (referrer.origin !== location.origin || referrer.href === location.href) {
            return;
        }

        const link = element.querySelector('a');
        link.href = referrer.href;
        link.addEventListener('click', (event) => {
            if (history.length > 1) {
                event.preventDefault();
                history.back();
            }
        });

        element.hidden = false;
    }

    function init() {
        document.querySelectorAll('[data-vehicle-gallery]').forEach(initGallery);
        document.querySelectorAll('[data-vehicle-back]').forEach(initBackLink);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
