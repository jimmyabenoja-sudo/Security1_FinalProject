<?php
$page_title = 'Security & Change Password';
$container_class = 'login-main-container';
include 'config/db.php';
require_once 'includes/password_reset.php';

$reset_mode = false;
$reset_verified = null;

if (isset($_SESSION['user_id'])) {
    // A signed-in user uses the normal current-password flow.
    password_reset_clear_verified();
} else {
    $reset_verified = password_reset_verified_current(900);

    if (!$reset_verified) {
        header('Location: forgot_password.php?error=' . urlencode('Your password reset session has expired. Please start again.'));
        exit();
    }

    $reset_mode = true;
}

include 'includes/header.php';
?>

<div class="login-showcase-wrapper">
    <!-- Left Panel: Security Visual Showcase -->
    <div class="login-visual-panel" style="background-image: url('assets/images/penthouse.jpg');">
        <div class="visual-top-badge">
            <span class="badge-dot"></span>
            <span class="badge-gold-star">&#9733;</span>
            <span>Security Center</span>
        </div>

        <div class="visual-bottom-content">
            <div class="visual-quote-tag">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                </svg>
                Private Portfolio Protection
            </div>
            <h2 class="visual-title">Keep Your Account <span>Protected</span></h2>
            <p class="visual-description">
                Update your master security credentials regularly to maintain uninterrupted protection of your property data and valuations.
            </p>

            <div class="visual-stats-grid">
                <div class="stat-glass-card">
                    <div class="stat-value">SHA-256</div>
                    <div class="stat-label">Encrypted Hash</div>
                </div>
                <div class="stat-glass-card">
                    <div class="stat-value">Active</div>
                    <div class="stat-label">Session Status</div>
                </div>
                <div class="stat-glass-card">
                    <div class="stat-value">Verified</div>
                    <div class="stat-label">Security Tier</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Panel: Password Change Form -->
    <div class="login-form-panel">
        <div class="login-brand-meta">
            <div class="portal-tag">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <?php echo $reset_mode ? 'Account Recovery' : 'Security Settings'; ?>
            </div>
            <h1 class="login-title">Change Password</h1>
            <p class="login-subtitle">
                <?php if ($reset_mode): ?>
                    Your email was verified. Choose a new password to finish resetting your account.
                <?php else: ?>
                    Enter your current password followed by your desired new password.
                <?php endif; ?>
            </p>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error" role="alert">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span><?php echo htmlspecialchars($_GET['error']); ?></span>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success" role="alert">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <span><?php echo htmlspecialchars($_GET['success']); ?></span>
            </div>
        <?php endif; ?>

        <form action="change_password_process.php" method="POST" class="login-form" id="changePassForm">
            <?php if (!$reset_mode): ?>
                <!-- Current Password -->
                <div class="form-field-group">
                    <label for="current_password">Current Password</label>
                    <div class="input-with-icon">
                        <span class="field-icon">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </span>
                        <input type="password" id="current_password" name="current_password" class="form-input" placeholder="Enter current password" required autocomplete="current-password">
                        <button type="button" class="btn-toggle-visibility" onclick="togglePass('current_password', this)" aria-label="Toggle password">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <!-- New Password -->
            <div class="form-field-group">
                <label for="new_password">New Password</label>
                <div class="input-with-icon">
                    <span class="field-icon">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                    </span>
                    <input type="password" id="new_password" name="new_password" class="form-input" placeholder="Create new password" minlength="8" maxlength="64" required autocomplete="new-password">
                    <button type="button" class="btn-toggle-visibility" onclick="togglePass('new_password', this)" aria-label="Toggle password">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
                <div class="password-strength" id="passwordStrength">
                    <div class="password-strength-track">
                        <div class="password-strength-fill" id="passwordStrengthFill"></div>
                    </div>
                    <div class="password-strength-text" id="passwordStrengthText" role="status" aria-live="polite">
                        Use 8-64 characters with uppercase, lowercase, number, and symbol.
                    </div>
                </div>
            </div>

            <!-- Confirm New Password -->
            <div class="form-field-group">
                <label for="re_new_password">Re-enter New Password</label>
                <div class="input-with-icon">
                    <span class="field-icon">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                    </span>
                    <input type="password" id="re_new_password" name="re_new_password" class="form-input" placeholder="Confirm new password" minlength="8" maxlength="64" required autocomplete="new-password">
                    <button type="button" class="btn-toggle-visibility" onclick="togglePass('re_new_password', this)" aria-label="Toggle password">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
                <div class="password-match-text" id="passwordMatchText" role="status" aria-live="polite"></div>
            </div>

            <button type="submit" class="btn-login-cta" id="changePassSubmit" style="margin-top: 6px;">
                <span>Update Password</span>
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </button>
        </form>

        <div class="form-footer-block">
            <?php if ($reset_mode): ?>
                <a href="login.php" class="back-to-home-link">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                    <span>Cancel and return to sign in</span>
                </a>
            <?php else: ?>
                <a href="<?php echo $is_buyer ? 'buyer_home.php' : 'home.php'; ?>" class="back-to-home-link">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                    <span>Return to <?php echo $is_buyer ? 'Home' : 'Client Dashboard'; ?></span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function togglePass(id, btn) {
    const el = document.getElementById(id);
    if (!el) return;
    const isPw = el.type === 'password';
    el.type = isPw ? 'text' : 'password';
    btn.querySelector('svg').innerHTML = isPw ? `
        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
        <line x1="1" y1="1" x2="23" y2="23"></line>
    ` : `
        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
        <circle cx="12" cy="12" r="3"></circle>
    `;
}

(function () {
    var password = document.getElementById('new_password');
    var confirmPassword = document.getElementById('re_new_password');
    var currentPassword = document.getElementById('current_password');
    var form = document.getElementById('changePassForm');
    var meter = document.getElementById('passwordStrength');
    var text = document.getElementById('passwordStrengthText');
    var matchText = document.getElementById('passwordMatchText');
    var submit = document.getElementById('changePassSubmit');
    var defaultHint = 'Use 8-64 characters with uppercase, lowercase, number, and symbol.';

    if (!password || !confirmPassword || !form || !meter || !text || !matchText || !submit) {
        return;
    }

    function checkStrength(value) {
        var missing = [];

        if (value.length < 8) {
            missing.push('8+ characters');
        }
        if (value.length > 64) {
            missing.push('at most 64 characters');
        }
        if (!/[a-z]/.test(value)) {
            missing.push('lowercase');
        }
        if (!/[A-Z]/.test(value)) {
            missing.push('uppercase');
        }
        if (!/[0-9]/.test(value)) {
            missing.push('number');
        }
        if (!/[^A-Za-z0-9]/.test(value)) {
            missing.push('symbol');
        }

        if (missing.length === 0) {
            return { level: 'strong', missing: missing };
        }
        if (value.length >= 8 && value.length <= 64 && missing.length === 1) {
            return { level: 'medium', missing: missing };
        }
        return { level: 'weak', missing: missing };
    }

    function update() {
        var value = password.value;
        var result = checkStrength(value);

        meter.classList.remove('is-weak', 'is-medium', 'is-strong');

        if (value === '') {
            text.textContent = defaultHint;
        } else {
            meter.classList.add('is-' + result.level);

            if (result.level === 'strong') {
                text.textContent = 'Strong password.';
            } else if (result.level === 'medium') {
                text.textContent = 'Medium password — add: ' + result.missing.join(', ') + '.';
            } else {
                text.textContent = 'Weak password — missing: ' + result.missing.join(', ') + '.';
            }
        }

        var matches = confirmPassword.value !== '' && confirmPassword.value === value;

        if (confirmPassword.value === '') {
            matchText.textContent = '';
            matchText.className = 'password-match-text';
        } else if (matches) {
            matchText.textContent = 'Passwords match.';
            matchText.className = 'password-match-text is-match';
        } else {
            matchText.textContent = 'Passwords do not match.';
            matchText.className = 'password-match-text is-mismatch';
        }

        var currentOk = !currentPassword || currentPassword.value !== '';
        var canSubmit = result.level === 'strong' && matches && currentOk;

        submit.disabled = !canSubmit;
        submit.title = canSubmit
            ? ''
            : 'Use a strong password, make sure both passwords match, and enter your current password if asked.';
    }

    password.addEventListener('input', update);
    password.addEventListener('change', update);
    confirmPassword.addEventListener('input', update);
    confirmPassword.addEventListener('change', update);

    if (currentPassword) {
        currentPassword.addEventListener('input', update);
        currentPassword.addEventListener('change', update);
    }

    update();
})();
</script>

<?php include 'includes/footer.php'; ?>
