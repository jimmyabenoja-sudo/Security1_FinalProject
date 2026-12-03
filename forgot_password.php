<?php
$page_title = 'Reset Password';
$container_class = 'login-main-container';
$body_class = 'page-forgot';
include 'config/db.php';
require_once 'includes/otp.php';
require_once 'includes/captcha.php';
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

<div class="forgot-standard">
    <div class="forgot-standard-card">
        <h1 class="forgot-standard-title"><?php echo $reset ? 'Choose Your Security Question' : 'Reset Password'; ?></h1>
        <p class="forgot-standard-subtitle">
            <?php if ($reset): ?>
                Select one of your registered security questions, then enter your answer twice.
            <?php else: ?>
                Enter your username and solve the CAPTCHA to begin the recovery process.
            <?php endif; ?>
        </p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert" style="margin-bottom: 14px;">
                <span><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="alert alert-success" role="alert" style="margin-bottom: 14px;">
                <span><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($is_locked): ?>
            <div class="login-lockout-box" id="resetLockoutBox" data-seconds-left="<?php echo (int) $lockout_seconds_left; ?>">
                <div class="login-lockout-title">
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
                <span id="recovery_client_error_text"></span>
            </div>

            <form action="forgot_password_process.php" method="POST" class="forgot-standard-form" id="recoveryQuestionForm" autocomplete="off">
                <input type="hidden" name="action" value="answer">
                <input type="hidden" name="flow_token" value="<?php echo htmlspecialchars($reset['flow_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <div aria-hidden="true" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">
                    <label for="hp_website_answer">Website</label>
                    <input type="text" id="hp_website_answer" name="website" tabindex="-1" autocomplete="off">
                </div>
                <?php echo csrf_field(); ?>

                <div class="forgot-field">
                    <label>Security question</label>
                    <div class="forgot-options">
                        <?php foreach ($reset['questions'] as $index => $question): ?>
                            <label class="forgot-option">
                                <input
                                    type="radio"
                                    name="question_index"
                                    value="<?php echo (int) ($index + 1); ?>"
                                    required
                                    <?php echo $index === 0 ? 'checked' : ''; ?>
                                >
                                <span><?php echo htmlspecialchars($question, ENT_QUOTES, 'UTF-8'); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="forgot-field">
                    <label for="answer">Your answer</label>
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

                <div class="forgot-field">
                    <label for="reanswer">Re-enter answer</label>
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

                <p class="forgot-hint">Both answers must match. A correct answer sends a 6-digit reset code to the account email.</p>

                <button type="submit" class="btn btn-primary forgot-submit">Verify Answer &amp; Send Code</button>

                <p class="forgot-alt"><a href="forgot_password.php?restart=1">Start over</a></p>
            </form>
        <?php else: ?>
            <form action="forgot_password_process.php" method="POST" class="forgot-standard-form" id="forgotIdentifyForm" autocomplete="off">
                <input type="hidden" name="action" value="identify">
                <div aria-hidden="true" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">
                    <label for="hp_website_identify">Website</label>
                    <input type="text" id="hp_website_identify" name="website" tabindex="-1" autocomplete="off">
                </div>
                <?php echo csrf_field(); ?>

                <div class="forgot-field">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-input"
                        placeholder="Enter your username"
                        pattern="[A-Za-z][A-Za-z0-9_]{5,17}"
                        maxlength="18"
                        title="6-18 characters, starts with a letter"
                        required
                        autofocus
                        autocomplete="off"
                    >
                </div>

                <?php echo captcha_widget(); ?>

                <button type="submit" class="btn btn-primary forgot-submit">Continue</button>
            </form>
        <?php endif; ?>

        <p class="forgot-back"><a href="login.php">Back to Sign In</a></p>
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
