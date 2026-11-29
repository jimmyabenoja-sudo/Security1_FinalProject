    </main>
    <footer style="text-align: center; padding: 20px 14px 26px; color: #94a3b8; font-size: 12px;">
        &copy; <?php echo date('Y'); ?> RealEstate Admin Portal &middot; Restricted area for authorized administrators only.
    </footer>

    <?php if (isset($_SESSION['user_id'])): ?>
        <?php require_once __DIR__ . '/session_security.php'; ?>
        <script>
            window.REALESTATE_SESSION = <?php echo json_encode([
                'idleTimeout' => session_security_idle_seconds(),
                'warningSeconds' => session_security_warning_seconds(),
                'pingUrl' => 'session_ping.php',
                'logoutUrl' => 'logout.php?timeout=1',
                'manualLogoutUrl' => 'admin_logout.php',
                'loginUrl' => 'login.php?error=' . urlencode('Your session expired due to inactivity. Please log in again.'),
            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        </script>
        <script src="js/session-timeout.js?v=<?php echo filemtime(__DIR__ . '/../js/session-timeout.js'); ?>"></script>
    <?php endif; ?>
</body>
</html>
