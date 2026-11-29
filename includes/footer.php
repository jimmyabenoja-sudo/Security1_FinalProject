    </main>
    <footer>
        <p>&copy; <?php echo date('Y'); ?> <span class="footer-gold">RealEstate</span>. All rights reserved.</p>
        <div class="footer-links">
            <a href="privacy.php" style="color: #2563eb; text-decoration: none;">Privacy Notice</a>
            <span>&middot;</span>
            <span>Terms of Service</span>
        </div>
    </footer>

    <div class="image-lightbox" id="imageLightbox" role="dialog" aria-modal="true" aria-label="Full-size image viewer" aria-hidden="true">
        <button type="button" class="image-lightbox-close" id="imageLightboxClose" aria-label="Close full image">&times;</button>
        <button type="button" class="image-lightbox-nav image-lightbox-prev" id="imageLightboxPrev" aria-label="Previous image">&#10094;</button>
        <img id="imageLightboxImage" src="" alt="">
        <button type="button" class="image-lightbox-nav image-lightbox-next" id="imageLightboxNext" aria-label="Next image">&#10095;</button>
        <div class="image-lightbox-count" id="imageLightboxCount" aria-live="polite"></div>
    </div>

    <script>
        (function () {
            var lightbox = document.getElementById('imageLightbox');
            if (!lightbox) {
                return;
            }

            var image = document.getElementById('imageLightboxImage');
            var closeButton = document.getElementById('imageLightboxClose');
            var prevButton = document.getElementById('imageLightboxPrev');
            var nextButton = document.getElementById('imageLightboxNext');
            var countLabel = document.getElementById('imageLightboxCount');
            var images = [];
            var currentIndex = 0;
            var imageAlt = '';
            var lastFocused = null;

            function render() {
                if (images.length === 0) {
                    return;
                }

                currentIndex = Math.max(0, Math.min(currentIndex, images.length - 1));
                image.src = images[currentIndex];
                image.alt = imageAlt
                    ? imageAlt + ' (photo ' + (currentIndex + 1) + ' of ' + images.length + ')'
                    : 'Full-size listing photo';

                var hasMultiple = images.length > 1;
                prevButton.style.display = hasMultiple ? 'flex' : 'none';
                nextButton.style.display = hasMultiple ? 'flex' : 'none';
                countLabel.style.display = hasMultiple ? 'block' : 'none';
                countLabel.textContent = hasMultiple ? (currentIndex + 1) + ' / ' + images.length : '';
            }

            function open(imageList, startIndex, altText) {
                images = Array.isArray(imageList) ? imageList.filter(Boolean) : [];
                if (images.length === 0) {
                    return;
                }

                currentIndex = Number.isInteger(startIndex) ? startIndex : 0;
                imageAlt = altText || '';
                lastFocused = document.activeElement;
                render();

                lightbox.classList.add('is-open');
                lightbox.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
                closeButton.focus();
            }

            function close() {
                lightbox.classList.remove('is-open');
                lightbox.setAttribute('aria-hidden', 'true');
                image.removeAttribute('src');
                document.body.style.overflow = '';

                if (lastFocused && typeof lastFocused.focus === 'function') {
                    lastFocused.focus();
                }
            }

            function showPrevious() {
                if (images.length < 2) {
                    return;
                }
                currentIndex = (currentIndex - 1 + images.length) % images.length;
                render();
            }

            function showNext() {
                if (images.length < 2) {
                    return;
                }
                currentIndex = (currentIndex + 1) % images.length;
                render();
            }

            closeButton.addEventListener('click', close);
            prevButton.addEventListener('click', showPrevious);
            nextButton.addEventListener('click', showNext);

            lightbox.addEventListener('click', function (event) {
                if (event.target === lightbox) {
                    close();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (!lightbox.classList.contains('is-open')) {
                    return;
                }

                if (event.key === 'Escape') {
                    event.preventDefault();
                    close();
                } else if (event.key === 'ArrowLeft') {
                    event.preventDefault();
                    showPrevious();
                } else if (event.key === 'ArrowRight') {
                    event.preventDefault();
                    showNext();
                }
            });

            window.openImageLightbox = open;

            // Any image or button with data-full-image opens in the viewer.
            document.addEventListener('click', function (event) {
                var trigger = event.target.closest ? event.target.closest('[data-full-image]') : null;
                if (!trigger || trigger.closest('#imageLightbox')) {
                    return;
                }

                var fullImage = trigger.getAttribute('data-full-image');
                if (!fullImage) {
                    return;
                }

                event.preventDefault();
                var altText = trigger.getAttribute('data-image-alt') || trigger.getAttribute('alt') || '';
                open([fullImage], 0, altText);
            });
        })();
    </script>

    <?php if (isset($_SESSION['user_id'])): ?>
        <?php require_once __DIR__ . '/session_security.php'; ?>
        <script>
            window.REALESTATE_SESSION = <?php echo json_encode([
                'idleTimeout' => session_security_idle_seconds(),
                'warningSeconds' => session_security_warning_seconds(),
                'pingUrl' => 'session_ping.php',
                'logoutUrl' => 'logout.php?timeout=1',
                'manualLogoutUrl' => 'logout.php',
                'loginUrl' => 'login.php?error=' . urlencode('Your session expired due to inactivity. Please log in again.'),
            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        </script>
        <script src="js/session-timeout.js?v=<?php echo filemtime(__DIR__ . '/../js/session-timeout.js'); ?>"></script>
    <?php endif; ?>

    <script src="assets/vendor/aos/aos.js?v=<?php echo filemtime(__DIR__ . '/../assets/vendor/aos/aos.js'); ?>"></script>
    <script src="assets/js/luxury.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/luxury.js'); ?>"></script>
</body>
</html>
