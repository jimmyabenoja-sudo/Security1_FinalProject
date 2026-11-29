/* ==========================================================================
   RealEstate — Architectural Luxury interactions
   - AOS scroll animation initialisation
   - Floating-label state for fields that are prefilled or changed by JS
   ========================================================================== */
(function () {
    'use strict';

    var root = document.documentElement;

    if (window.AOS) {
        // The fallback in luxury.css only shows [data-aos] content when AOS
        // has actually loaded. Add the marker before initialising.
        root.classList.add('aos-ready');

        window.AOS.init({
            duration: 850,
            easing: 'ease-out-cubic',
            once: true,
            offset: 70,
            anchorPlacement: 'top-bottom'
        });

        window.addEventListener('load', function () {
            if (window.AOS && typeof window.AOS.refreshHard === 'function') {
                window.AOS.refreshHard();
            }
        });
    }

    function controlFor(group) {
        return group.querySelector(
            'input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]), select, textarea'
        );
    }

    function syncGroup(group, control) {
        if (!control) {
            return;
        }

        var value = control.value;
        group.classList.toggle('has-value', value !== '' && value !== null && value !== undefined);
    }

    // Register wizard: labels float when a field is focused, filled, or
    // prefilled by the server/old-input script.
    Array.prototype.forEach.call(
        document.querySelectorAll('.page-register .form-group'),
        function (group) {
            if (group.classList.contains('privacy-consent')) {
                return;
            }

            var control = controlFor(group);
            if (!control) {
                return;
            }

            ['input', 'change', 'blur'].forEach(function (eventName) {
                control.addEventListener(eventName, function () {
                    syncGroup(group, control);
                });
            });

            syncGroup(group, control);
        }
    );

    // Login fields use the same state class as a robust fallback to the
    // :not(:placeholder-shown) selector.
    Array.prototype.forEach.call(
        document.querySelectorAll('.lux-field'),
        function (field) {
            var control = field.querySelector('.lux-input');
            if (!control) {
                return;
            }

            ['input', 'change', 'blur'].forEach(function (eventName) {
                control.addEventListener(eventName, function () {
                    syncGroup(field, control);
                });
            });

            syncGroup(field, control);
        }
    );
})();
