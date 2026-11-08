<?php
$page_title = 'Reset Password';
$container_class = 'login-main-container';
include 'config/db.php';
require_once 'includes/otp.php';
require_once 'includes/recaptcha.php';
require_once 'includes/password_reset.php';

if (isset($_SESSION['user_id'])) {
    header('Location: change_password.php');
    exit();
}

// Allow a user to abandon a half-finished recovery without touching the
// account-specific lockout row.
if (isset($_GET['restart'])) {
    password_reset_clear();
    password_reset_clear_verified();
    unset($_SESSION['login_lockout']);
    header('Location: forgot_password.php');
    exit();
}

$reset = password_reset_current();
$is_locked = false;
$lockout_seconds_left = 0;

if ($reset) {
    $attempt = login_lockout_get($conn, $reset['username']);

    if ($attempt && !empty($attempt['is_locked'])) {
        $is_locked = true;
        $lockout_seconds_left = max(1, (int) $attempt['seconds_left']);
        $is_login_locked = true;

        // Keep the normal sign-in page consistent with the same lockout.
        $_SESSION['login_lockout'] = [
            'username' => (string) $reset['username'],
            'locked_until' => time() + $lockout_seconds_left,
            'failures' => (int) $attempt['consecutive_failures'],
        ];
    } else {
        unset($_SESSION['login_lockout']);
    }
}

$error = trim((string) ($_GET['error'] ?? ''));
$success = trim((string) ($_GET['success'] ?? ''));

include 'includes/header.php';
?>

<div class="login-showcase-wrapper">
    <!-- Left Panel: Recovery Visual Showcase -->
    <div class="login-visual-panel" style="background-image: url('assets/images/mansion.jpg');">
        <div class="visual-top-badge">
            <span class="badge-dot"></span>
            <span class="badge-gold-star">&#9733;</span>
            <span>Identity Security & Recovery</span>
        </div>

        <div class="visual-bottom-content">
            <div class="visual-quote-tag">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                </svg>
                Secure Client Portal
            </div>
            <h2 class="visual-title">Safeguarding Your <span>Estate Assets</span></h2>
            <p class="visual-description">
                Our multi-step recovery verifies your identity with a security question, then a 6-digit email code, before opening the password change step.
            </p>

            <div class="visual-stats-grid">
                <div class="stat-glass-card">
                    <div class="stat-value">256<span class="stat-value-gold">-Bit</span></div>
                    <div class="stat-label">Encryption</div>
                </div>
                <div class="stat-glass-card">
                    <div class="stat-value">3-Tier<span class="stat-value-gold">&#9733;</span></div>
                    <div class="stat-label">Auth Verification</div>
                </div>
                <div class="stat-glass-card">
                    <div class="stat-value">Instant<span class="stat-value-gold">✓</span></div>
                    <div class="stat-label">Password Sync</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Panel: Password Recovery Form -->
    <div class="login-form-panel">
        <div class="login-brand-meta">
            <div class="portal-tag">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5">
                    <circle cx="12" cy="12" r="10"></circle>
                    <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
                Account Recovery
            </div>
            <h1 class="login-title"><?php echo $reset ? 'Choose Your Security Question' : 'Reset Password'; ?></h1>
            <p class="login-subtitle">
                <?php if ($reset): ?>
                    Select one of your registered security questions, then enter your answer twice.
                <?php else: ?>
                    Enter your username and solve the CAPTCHA to begin the recovery process.
                <?php endif; ?>
            </p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert" style="margin-bottom: 14px;">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="alert alert-success" role="alert" style="margin-bottom: 14px;">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <span><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($is_locked): ?>
            <div class="login-lockout-box" id="resetLockoutBox" data-seconds-left="<?php echo (int) $lockout_seconds_left; ?>">
                <div class="login-lockout-title">
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <span>Too many failed recovery attempts</span>
                </div>
                <p class="login-lockout-copy">
                    Please wait <span class="login-lockout-countdown" id="resetLockoutCountdown"><?php echo htmlspecialchars(otp_countdown_text($lockout_seconds_left)); ?></span>
                    before trying again.
                </p>
                <p class="login-lockout-reset">
                    <a href="forgot_password.php?restart=1">Try a different account</a>
                    &nbsp;&middot;&nbsp;
                    <a href="login.php">Back to Sign In</a>
                </p>
            </div>
        <?php elseif ($reset): ?>
            <div id="recovery_client_error" class="alert alert-error" role="alert" style="display:none; margin-bottom:14px;">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span id="recovery_client_error_text"></span>
            </div>

            <form action="forgot_password_process.php" method="POST" class="login-form" id="recoveryQuestionForm">
                <input type="hidden" name="action" value="answer">
                <input type="hidden" name="flow_token" value="<?php echo htmlspecialchars($reset['flow_token'], ENT_QUOTES, 'UTF-8'); ?>">

                <div class="form-field-group">
                    <div style="font-size:13px; font-weight:700; color:var(--primary); margin-bottom:10px; display:flex; align-items:center; gap:6px;">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" style="color:var(--brand-blue);">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                        Choose the following question
                    </div>

                    <div style="display:grid; gap:8px;">
                        <?php foreach ($reset['questions'] as $index => $question): ?>
                            <label class="auth-question-group" style="display:flex; align-items:flex-start; gap:10px; padding:12px; margin:0; cursor:pointer;">
                                <input
                                    type="radio"
                                    name="question_index"
                                    value="<?php echo (int) ($index + 1); ?>"
                                    required
                                    <?php echo $index === 0 ? 'checked' : ''; ?>
                                    style="margin-top:3px; flex:0 0 auto;"
                                >
                                <span style="font-size:12.5px; font-weight:700; color:var(--brand-blue); line-height:1.5;">
                                    Q<?php echo (int) ($index + 1); ?>:
                                    <span style="color:var(--primary);"><?php echo htmlspecialchars($question, ENT_QUOTES, 'UTF-8'); ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-field-group">
                    <label for="answer">Your Answer</label>
                    <input
                        type="text"
                        id="answer"
                        name="answer"
                        class="form-input"
                        placeholder="Enter your answer"
                        maxlength="255"
                        autocomplete="off"
                        spellcheck="false"
                        required
                    >
                </div>

                <div class="form-field-group">
                    <label for="reanswer">Re-enter Answer</label>
                    <input
                        type="text"
                        id="reanswer"
                        name="reanswer"
                        class="form-input"
                        placeholder="Re-enter your answer"
                        maxlength="255"
                        autocomplete="off"
                        spellcheck="false"
                        required
                    >
                </div>

                <div class="login-support-note" style="margin-bottom:14px;">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                    <span>Both answers must match. A correct answer sends a 6-digit reset code to the account email.</span>
                </div>

                <button type="submit" class="btn-login-cta">
                    <span>Verify Answer & Send Code</span>
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </button>

                <p style="margin:14px 0 0; text-align:center; font-size:13px;">
                    <a href="forgot_password.php?restart=1" style="color:var(--brand-blue); font-weight:600;">Start over</a>
                </p>
            </form>
        <?php else: ?>
            <form action="forgot_password_process.php" method="POST" class="login-form" id="forgotIdentifyForm">
                <input type="hidden" name="action" value="identify">

                <div class="form-field-group">
                    <label for="username">Username</label>
                    <div class="input-with-icon">
                        <span class="field-icon">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </span>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            class="form-input"
                            placeholder="Enter your registered username"
                            pattern="[A-Za-z][A-Za-z0-9_]{5,17}"
                            maxlength="18"
                            title="6-18 characters, starts with a letter"
                            required
                            autofocus
                            autocomplete="username"
                        >
                    </div>
                </div>

                <?php echo recaptcha_widget(); ?>

                <button type="submit" class="btn-login-cta" style="margin-top:10px;">
                    <span>Continue</span>
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </button>
            </form>
        <?php endif; ?>

        <div class="form-footer-block">
            <div class="form-divider">
                <span>Remember your password?</span>
            </div>
            <a href="login.php" class="btn-create-account">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                    <polyline points="10 17 15 12 10 7"></polyline>
                    <line x1="15" y1="12" x2="3" y2="12"></line>
                </svg>
                <span>Back to Sign In</span>
            </a>
        </div>
    </div>
</div>

<script>
(function () {
    // Question form: matching answers are checked before the form is sent.
    var form = document.getElementById('recoveryQuestionForm');

    if (form) {
        form.addEventListener('submit', function (event) {
            var answer = document.getElementById('answer');
            var reanswer = document.getElementById('reanswer');
            var box = document.getElementById('recovery_client_error');
            var text = document.getElementById('recovery_client_error_text');

            if (!answer || !reanswer) {
                return;
            }

            if (answer.value.trim() !== reanswer.value.trim()) {
                event.preventDefault();

                if (box && text) {
                    text.textContent = 'The answers do not match.';
                    box.style.display = 'flex';
                }

                reanswer.focus();
                return;
            }

            if (box) {
                box.style.display = 'none';
            }
        });
    }

    // Live lockout countdown. The page reloads once it reaches zero so the
    // question form returns only after the server-side lock has expired.
    var lockoutBox = document.getElementById('resetLockoutBox');

    if (lockoutBox) {
        var remaining = parseInt(lockoutBox.getAttribute('data-seconds-left') || '0', 10);
        var countdown = document.getElementById('resetLockoutCountdown');
        var reloaded = false;

        function formatSeconds(total) {
            total = Math.max(0, Math.floor(total));
            var minutes = Math.floor(total / 60);
            var seconds = total % 60;
            return minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
        }

        function tick() {
            if (remaining <= 0) {
                if (countdown) {
                    countdown.textContent = '0:00';
                }

                if (!reloaded) {
                    reloaded = true;
                    window.setTimeout(function () {
                        window.location.reload();
                    }, 300);
                }

                return;
            }

            if (countdown) {
                countdown.textContent = formatSeconds(remaining);
            }

            remaining -= 1;
            window.setTimeout(tick, 1000);
        }

        tick();
    }
})();
</script>

<?php include 'includes/footer.php'; ?>
