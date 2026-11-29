/**
 * Seller / Buyer dashboard micro-interactions.
 * Animates the numeric stat values once they scroll into view.
 */
(function () {
    'use strict';

    var counters = document.querySelectorAll('[data-count]');
    if (!counters.length) {
        return;
    }

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function finalValue(el) {
        var raw = el.getAttribute('data-count');
        var parsed = Number(raw);
        return isFinite(parsed) ? parsed : 0;
    }

    function render(el, value) {
        el.textContent = Math.round(value).toLocaleString('en-US');
    }

    function animate(el) {
        if (el.dataset.counted === '1') {
            return;
        }
        el.dataset.counted = '1';

        var target = finalValue(el);
        if (reduceMotion || target === 0) {
            render(el, target);
            return;
        }

        var duration = 900;
        var start = null;

        function step(timestamp) {
            if (start === null) {
                start = timestamp;
            }
            var progress = Math.min((timestamp - start) / duration, 1);
            var eased = 1 - Math.pow(1 - progress, 3);
            render(el, target * eased);
            if (progress < 1) {
                window.requestAnimationFrame(step);
            } else {
                render(el, target);
            }
        }

        window.requestAnimationFrame(step);
    }

    if ('IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    animate(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.4 });

        counters.forEach(function (el) {
            observer.observe(el);
        });
    } else {
        counters.forEach(animate);
    }
})();
