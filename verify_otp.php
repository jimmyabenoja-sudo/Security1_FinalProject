<?php
require_once 'config/db.php';
require_once 'includes/otp.php';

$flow = otp_current_flow();

if (!$flow) {
    header('Location: login.php?error=' . urlencode('Your verification session has expired. Please sign in or register again.'));
    exit();
}

$purpose = $flow['purpose'];
$purpose_text = otp_purpose_text($purpose);
$status = otp_status($conn, $flow['user_id'], $purpose);
$can_verify = !empty($status['active']);

$flash_error = $_SESSION['otp_flash_error'] ?? '';
$flash_success = $_SESSION['otp_flash_success'] ?? '';
unset($_SESSION['otp_flash_error'], $_SESSION['otp_flash_success']);

$page_title = $purpose_text['title'];
$container_class = 'login-main-container';
include 'includes/header.php';
?>

<div class="login-showcase-wrapper">
    <div class="login-visual-panel" style="background-image: url('assets/images/mansion.jpg');">
        <div class="visual-top-badge">
            <span class="badge-dot"></span>
            <span class="badge-gold-star">&#9733;</span>
            <span>Secure Account Verification</span>
        </div>

        <div class="visual-bottom-content">
            <div class="visual-quote-tag">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                </svg>
                Identity Protection
            </div>
            <h2 class="visual-title">One Code. <span>One Secure Step.</span></h2>
            <p class="visual-description">
                We verify every account change with a short-lived one-time password sent to the email address on file.
            </p>

            <div class="visual-stats-grid">
                <div class="stat-glass-card">
                    <div class="stat-value">6<span class="stat-value-gold">-digit</span></div>
                    <div class="stat-label">Secure Code</div>
                </div>
                <div class="stat-glass-card">
                    <div class="stat-value"><?php echo (int) otp_config()['expiry_minutes']; ?><span class="stat-value-gold">min</span></div>
                    <div class="stat-label">Code Lifetime</div>
                </div>
                <div class="stat-glass-card">
                    <div class="stat-value">3<span class="stat-value-gold">&#9733;</span></div>
                    <div class="stat-label">Max Attempts</div>
                </div>
            </div>
        </div>
    </div>

    <div class="login-form-panel">
        <div class="login-brand-meta">
            <div class="portal-tag">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    <path d="M9 12l2 2 4-4"></path>
                </svg>
                Email Verification
            </div>
            <h1 class="login-title"><?php echo htmlspecialchars($purpose_text['title']); ?></h1>
            <p class="login-subtitle"><?php echo htmlspecialchars($purpose_text['subtitle']); ?></p>
        </div>

        <?php if ($flash_success !== ''): ?>
            <div class="alert alert-success" role="alert">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <span><?php echo htmlspecialchars($flash_success); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($flash_error !== ''): ?>
            <div class="alert alert-error" role="alert">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span><?php echo htmlspecialchars($flash_error); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($purpose === 'register' && !empty($flow['first_name'])): ?>
            <p class="otp-greeting">Welcome, <?php echo htmlspecialchars($flow['first_name']); ?>. Your account is not active yet.</p>
        <?php endif; ?>

        <div class="otp-email-card">
            <div class="otp-email-icon">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                    <polyline points="3 7 12 13 21 7"></polyline>
                </svg>
            </div>
            <div>
                <div class="otp-email-label">Code sent to</div>
                <strong><?php echo htmlspecialchars(otp_mask_email($flow['email'])); ?></strong>
            </div>
        </div>

        <?php if ($status['expired']): ?>
            <div class="alert alert-error" role="alert" style="margin-top:12px;">
                <span>Your previous code has expired. Request a new code below.</span>
            </div>
        <?php elseif ($status['last_cancelled_after_attempts']): ?>
            <div class="alert alert-error" role="alert" style="margin-top:12px;">
                <span>Your previous code was canceled after 3 incorrect attempts. Request a new code below.</span>
            </div>
        <?php endif; ?>

        <?php if ($can_verify): ?>
            <form action="otp_verify_process.php" method="POST" class="login-form otp-form" id="otpForm" style="margin-top:16px;">
                <input type="hidden" name="flow_token" value="<?php echo htmlspecialchars($flow['flow_token']); ?>">

                <div class="form-field-group">
                    <label for="otp_code">6-digit code</label>
                    <input
                        type="text"
                        id="otp_code"
                        name="otp_code"
                        class="otp-code-input"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        placeholder="000000"
                        autocomplete="one-time-code"
                        required
                        autofocus
                    >
                </div>

                <div class="otp-meta-row">
                    <span>Expires: <strong><?php echo htmlspecialchars(otp_format_expiry($status['expires_at'])); ?></strong></span>
                    <span><?php echo (int) $status['attempts_left']; ?> attempt(s) left</span>
                </div>

                <button type="submit" class="btn-login-cta">
                    <span>Verify Code</span>
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </button>
            </form>
        <?php else: ?>
            <div class="otp-no-active">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span>There is no active code for this step. Request a new code to continue.</span>
            </div>
        <?php endif; ?>

        <div class="otp-resend-block" id="resendOtpBlock">
            <div class="otp-resend-heading">Didn't receive the code?</div>
            <form action="otp_resend_process.php" method="POST" class="otp-resend-form">
                <input type="hidden" name="flow_token" value="<?php echo htmlspecialchars($flow['flow_token']); ?>">
                <button
                    type="submit"
                    class="btn btn-primary otp-resend-btn"
                    id="resendOtpBtn"
                    data-cooldown-until="<?php echo time() + (int) $status['cooldown_remaining']; ?>"
                    data-limit-until="<?php echo time() + (int) $status['limit_remaining']; ?>"
                    data-resends-left="<?php echo (int) $status['resends_left']; ?>"
                >Request New Code</button>
                <span class="otp-resend-status" id="resendStatus" aria-live="polite">
                    <?php
                    if ((int) $status['limit_remaining'] > 0) {
                        echo 'Resend limit reached. Try again in ' . htmlspecialchars(otp_countdown_text($status['limit_remaining'])) . '.';
                    } elseif ((int) $status['cooldown_remaining'] > 0) {
                        echo 'Resend available in ' . htmlspecialchars(otp_countdown_text($status['cooldown_remaining'])) . '.';
                    } elseif ((int) $status['resends_left'] <= 0) {
                        echo 'No resends left in this 15-minute window.';
                    } else {
                        echo 'You can request a new code now. ' . (int) $status['resends_left'] . ' resend(s) left.';
                    }
                    ?>
                </span>
            </form>
            <p class="otp-resend-note">Each new code cancels the previous code. Resends are limited to 3 per 15 minutes. If the email does not arrive, check your spam folder.</p>
        </div>

        <div class="form-footer-block" style="margin-top:18px;">
            <a href="login.php" class="back-to-home-link">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Cancel and return to sign in</span>
            </a>
        </div>
    </div>
</div>

<script>
    (function () {
        var button = document.getElementById('resendOtpBtn');
        var status = document.getElementById('resendStatus');

        if (!button || !status) {
            return;
        }

        var cooldownUntil = parseInt(button.getAttribute('data-cooldown-until') || '0', 10);
        var limitUntil = parseInt(button.getAttribute('data-limit-until') || '0', 10);
        var resendsLeft = parseInt(button.getAttribute('data-resends-left') || '0', 10);
        var timer = null;

        function format(seconds) {
            seconds = Math.max(0, Math.ceil(seconds));
            var minutes = Math.floor(seconds / 60);
            var remainder = seconds % 60;
            return minutes + ':' + String(remainder).padStart(2, '0');
        }

        function tick() {
            var now = Math.floor(Date.now() / 1000);
            var waiting = false;
            var message = '';

            if (limitUntil > now) {
                waiting = true;
                message = 'Resend limit reached. Try again in ' + format(limitUntil - now) + '.';
            } else if (cooldownUntil > now) {
                waiting = true;
                message = 'Resend available in ' + format(cooldownUntil - now) + '.';
            } else if (resendsLeft <= 0) {
                waiting = true;
                message = 'No resends left in this 15-minute window.';
            } else {
                message = 'You can request a new code now. ' + resendsLeft + ' resend(s) left.';
            }

            // Keep the button clickable. The server still enforces the
            // 60-second cooldown and the resend limit, but the user can always
            // request a code and receive a clear message if it is too soon.
            button.disabled = false;
            button.setAttribute('aria-disabled', waiting ? 'true' : 'false');
            status.textContent = message;

            if (!waiting && timer !== null) {
                clearInterval(timer);
                timer = null;
            }
        }

        tick();
        if (cooldownUntil > Math.floor(Date.now() / 1000) || limitUntil > Math.floor(Date.now() / 1000)) {
            timer = setInterval(tick, 1000);
        }
    })();
</script>

<?php include 'includes/footer.php'; ?>
