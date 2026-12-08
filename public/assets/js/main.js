/**
 * Site-wide behaviour, loaded on every page:
 *   - "Menu" button for the phone navigation (public header and admin sidebar)
 *   - Light / Dark theme switch, saved in localStorage
 *   - back-to-top button
 *   - scroll-in animations for elements with class "reveal"
 *   - carousels (home hero slider and student testimonials)
 * The saved theme is applied earlier by a small inline script in <head>,
 * so the page never flashes in the wrong theme.
 */
(function () {
    'use strict';

    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- Phone menus ---------- */
    document.querySelectorAll('.nav-toggle').forEach(function (toggle) {
        var menu = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!menu) return;

        function setOpen(open) {
            toggle.setAttribute('aria-expanded', String(open));
            menu.classList.toggle('is-open', open);
        }
        toggle.addEventListener('click', function () {
            setOpen(toggle.getAttribute('aria-expanded') !== 'true');
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && menu.classList.contains('is-open')) {
                setOpen(false);
                toggle.focus();
            }
        });
        // Close after following an in-page link such as #contact.
        menu.addEventListener('click', function (event) {
            var link = event.target.closest('a');
            if (link && link.hash && link.pathname === window.location.pathname) setOpen(false);
        });
    });

    /* ---------- Light / Dark switch ---------- */
    var root = document.documentElement;
    var themeButtons = document.querySelectorAll('[data-theme-set]');

    function applyTheme(theme) {
        root.setAttribute('data-theme', theme);
        themeButtons.forEach(function (button) {
            button.setAttribute('aria-pressed', String(button.getAttribute('data-theme-set') === theme));
        });
    }
    applyTheme(root.getAttribute('data-theme') || 'light');
    themeButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            var theme = button.getAttribute('data-theme-set');
            applyTheme(theme);
            try { localStorage.setItem('theme', theme); } catch (e) { /* private mode: not saved */ }
        });
    });

    /* ---------- Back to top ---------- */
    var backToTop = document.querySelector('.back-to-top');
    if (backToTop) {
        backToTop.hidden = false;
        var ticking = false;
        window.addEventListener('scroll', function () {
            if (ticking) return;
            ticking = true;
            window.requestAnimationFrame(function () {
                backToTop.classList.toggle('is-visible', window.scrollY > 500);
                ticking = false;
            });
        }, { passive: true });
        backToTop.addEventListener('click', function () {
            window.scrollTo({ top: 0 });
            document.getElementById('main').focus({ preventScroll: true });
        });
    }

    /* ---------- Scroll animations ---------- */
    var revealItems = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window && !reduceMotion) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -40px 0px' });
        revealItems.forEach(function (item) { observer.observe(item); });
    } else {
        revealItems.forEach(function (item) { item.classList.add('is-visible'); });
    }

    /* ---------- Carousels ----------
       Markup: [data-carousel data-autoplay="6000"] containing [data-slide]
       elements and optional [data-prev], [data-next], [data-pause], [data-count].
       Auto-play pauses on hover or keyboard focus, when the tab is hidden,
       and never starts when the visitor prefers reduced motion. The Pause
       button lets anyone stop it (WCAG 2.2.2). */
    document.querySelectorAll('[data-carousel]').forEach(function (carousel) {
        var slides = Array.prototype.slice.call(carousel.querySelectorAll('[data-slide]'));
        if (slides.length < 2) return;

        var count = carousel.querySelector('[data-count]');
        var pauseButton = carousel.querySelector('[data-pause]');
        var delay = parseInt(carousel.getAttribute('data-autoplay'), 10) || 0;
        var index = 0;
        var timer = null;
        var stoppedByUser = reduceMotion || !delay;

        function pad(n) { return (n < 10 ? '0' : '') + n; }

        function show(next) {
            index = (next + slides.length) % slides.length;
            slides.forEach(function (slide, i) {
                slide.hidden = i !== index;
                slide.setAttribute('aria-label', (i + 1) + ' of ' + slides.length);
            });
            if (count) count.textContent = pad(index + 1) + ' / ' + pad(slides.length);
        }

        function stop() { clearInterval(timer); timer = null; }
        function start() {
            stop();
            if (!stoppedByUser) timer = setInterval(function () { show(index + 1); }, delay);
        }
        function updatePauseButton() {
            if (!pauseButton) return;
            pauseButton.textContent = stoppedByUser ? 'Play' : 'Pause';
            pauseButton.setAttribute('aria-label', stoppedByUser ? 'Start automatic slides' : 'Stop automatic slides');
        }

        var prev = carousel.querySelector('[data-prev]');
        var next = carousel.querySelector('[data-next]');
        if (prev) prev.addEventListener('click', function () { show(index - 1); start(); });
        if (next) next.addEventListener('click', function () { show(index + 1); start(); });
        if (pauseButton) {
            if (!delay) pauseButton.hidden = true;
            pauseButton.addEventListener('click', function () {
                stoppedByUser = !stoppedByUser;
                updatePauseButton();
                start();
            });
        }

        carousel.addEventListener('mouseenter', stop);
        carousel.addEventListener('mouseleave', start);
        carousel.addEventListener('focusin', stop);
        carousel.addEventListener('focusout', function (event) {
            if (!carousel.contains(event.relatedTarget)) start();
        });
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) stop(); else start();
        });

        show(0);
        updatePauseButton();
        start();
    });
})();
