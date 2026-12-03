<?php
$page_title = 'Sign In';
$container_class = 'login-main-container';
$body_class = 'page-login';
include 'config/db.php';
require_once 'includes/otp.php';
require_once 'includes/captcha.php';

$pending_otp = otp_current_flow();

// Do not show a stale "Verification code pending" panel once the code has
// expired. Clear the pending flow so the user starts a fresh login.
if ($pending_otp) {
    $pending_status = otp_status($conn, $pending_otp['user_id'], $pending_otp['purpose']);

    if (!empty($pending_status['expired'])) {
        otp_clear_flow();
        $pending_otp = null;
    }
}

$login_lockout = $_SESSION['login_lockout'] ?? null;
$is_login_locked = false;
$lockout_seconds_left = 0;
$lockout_username = '';

if (is_array($login_lockout)) {
    $lockout_username = (string) ($login_lockout['username'] ?? '');
    $lockout_until = (int) ($login_lockout['locked_until'] ?? 0);
    $lockout_seconds_left = max(0, $lockout_until - time());

    if ($lockout_seconds_left > 0) {
        $is_login_locked = true;
    } else {
        unset($_SESSION['login_lockout']);
        $login_lockout = null;
    }
}

// Attempts left before the next temporary lock, set by login_process.php on a
// wrong password. The username that failed is carried along only so the form
// can keep it filled in; the visible notice never repeats it.
$failed_attempts_left = isset($_GET['attempts_left']) ? max(0, (int) $_GET['attempts_left']) : 0;
$failed_attempts_user = '';

if (isset($_GET['attempt_user']) && is_string($_GET['attempt_user'])) {
    $candidate = trim($_GET['attempt_user']);

    if (preg_match('/^[A-Za-z][A-Za-z0-9_]{0,49}$/', $candidate)) {
        $failed_attempts_user = $candidate;
    }
}

// Keep the submitted account visible after a failure, or show the account that
// is currently locked. Other accounts can still be entered while one is locked.
$username_value = $lockout_username !== '' ? $lockout_username : $failed_attempts_user;

// Whenever the username is already filled in (after a wrong password or during
// a lockout), put the cursor straight in the empty password field so nobody has
// to type the username again. This applies to every account.
$focus_password = $username_value !== '';

include 'includes/header.php';
?>

<div class="auth-ambient-bg" aria-hidden="true">
    <div class="auth-bg-photo"></div>
    <div class="auth-bg-scrim"></div>
    <div class="auth-bg-grid"></div>
    <span class="auth-bg-orb auth-bg-orb--1"></span>
    <span class="auth-bg-orb auth-bg-orb--2"></span>
    <span class="auth-bg-orb auth-bg-orb--3"></span>
    <span class="auth-bg-mote auth-bg-mote--1"></span>
    <span class="auth-bg-mote auth-bg-mote--2"></span>
    <span class="auth-bg-mote auth-bg-mote--3"></span>
    <span class="auth-bg-mote auth-bg-mote--4"></span>
</div>

<div class="login-neon-wrap">
<div class="login-showcase-wrapper" data-aos="fade-up">
    <!-- Left Panel: Luxury Real Estate Visual Showcase -->
    <div class="login-visual-panel">
        <div class="visual-top-badge">
            <span class="badge-dot"></span>
            <span class="badge-gold-star">&#9733;</span>
            <span>Curated Luxury Living</span>
        </div>

        <div class="visual-gallery-showcase">
            <div class="visual-photo-card visual-photo-card--featured">
                <img src="assets/images/luxury_villa.jpg" alt="Coastal Luxury Villa">
                <span class="visual-photo-label">Coastal Villa</span>
            </div>
            <div class="visual-photo-stack">
                <div class="visual-photo-card">
                    <img src="assets/images/penthouse.jpg" alt="Modern Sky Penthouse">
                    <span class="visual-photo-label">Sky Penthouse</span>
                </div>
                <div class="visual-photo-card">
                    <img src="assets/images/mansion.jpg" alt="Private Estate Mansion">
                    <span class="visual-photo-label">Private Mansion</span>
                </div>
            </div>
        </div>

        <div class="visual-bottom-content">
            <div class="visual-quote-tag">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                </svg>
                Private Client Access
            </div>
            <h2 class="visual-title">Premier Real Estate <span>Portfolio</span></h2>
            <p class="visual-description">
                Access bespoke coastal villas, modern private estates, and verified residential listings tailored for discerning clients.
            </p>

            <div class="visual-stats-grid">
                <div class="stat-glass-card">
                    <div class="stat-value">5,400<span class="stat-value-gold">+</span></div>
                    <div class="stat-label">Verified Estates</div>
                </div>
                <div class="stat-glass-card">
                    <div class="stat-value">4.9<span class="stat-value-gold">&#9733;</span></div>
                    <div class="stat-label">Client Rating</div>
                </div>
                <div class="stat-glass-card">
                    <div class="stat-value">100<span class="stat-value-gold">%</span></div>
                    <div class="stat-label">Secure Access</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Panel: Remodeled Login Form -->
    <div class="login-form-panel">
        <div class="login-brand-meta">
            <div class="portal-tag">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                Secure Client Portal
            </div>
            <h1 class="login-title">Welcome Back</h1>
            <p class="login-subtitle">Sign in to your private real estate portfolio. We will email a 6-digit code to finish signing in.</p>
        </div>

        <!-- Alert messages -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success" role="alert">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <span><?php echo htmlspecialchars($_GET['success']); ?></span>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error" role="alert">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span>
                    <?php echo htmlspecialchars($_GET['error']); ?>
                    <?php if ($failed_attempts_left > 0): ?>
                        <span class="alert-attempts">
                            <?php echo (int) $failed_attempts_left; ?>
                            <?php echo $failed_attempts_left === 1 ? 'attempt' : 'attempts'; ?>
                            left before a temporary lock.
                        </span>
                    <?php endif; ?>
                </span>
            </div>
        <?php endif; ?>

        <?php if ($is_login_locked): ?>
            <div class="login-lockout-box" id="loginLockoutBox" data-seconds-left="<?php echo (int) $lockout_seconds_left; ?>">
                <div class="login-lockout-title">
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <span>Too many failed login attempts</span>
                </div>
                <p class="login-lockout-copy">
                    Please wait <span class="login-lockout-countdown" id="lockoutCountdown"><?php echo htmlspecialchars(otp_countdown_text($lockout_seconds_left)); ?></span>
                    before trying again.
                </p>
                <p class="login-lockout-reset">
                    <a href="forgot_password.php">Forgot Password? Reset Here</a>
                </p>
            </div>
        <?php endif; ?>

        <?php if ($pending_otp): ?>
            <div class="otp-pending-box">
                <div class="otp-pending-title">
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                        <polyline points="3 7 12 13 21 7"></polyline>
                    </svg>
                    <span>Verification code pending</span>
                </div>
                <p class="otp-pending-copy">
                    A code was sent to <strong><?php echo htmlspecialchars(otp_mask_email($pending_otp['email'])); ?></strong>.
                    Enter it on the verification page to continue.
                </p>
                <div class="otp-pending-actions">
                    <a href="verify_otp.php" class="btn btn-primary">Enter Code</a>
                </div>
            </div>
        <?php endif; ?>

        <form action="login_process.php" method="POST" class="login-form" id="loginForm" autocomplete="off">
            <div aria-hidden="true" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">
                <label for="hp_website">Website</label>
                <input type="text" id="hp_website" name="website" tabindex="-1" autocomplete="off">
            </div>
            <?php echo csrf_field(); ?>
            <!-- Username Input -->
            <div class="lux-field lux-field--icon has-icon">
                <span class="lux-field-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </span>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="lux-input"
                    placeholder=" "
                    pattern="[A-Za-z][A-Za-z0-9_]{0,49}"
                    maxlength="50"
                    title="1-50 characters, starts with a letter"
                    value="<?php echo htmlspecialchars($username_value); ?>"
                    required
                    <?php echo $focus_password ? '' : 'autofocus'; ?>
                    autocomplete="off"
                >
                <label for="username" class="lux-label">Username</label>
            </div>

            <!-- Password Input -->
            <div class="lux-field lux-field--icon lux-field--password has-icon">
                <span class="lux-field-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                </span>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="lux-input"
                    placeholder=" "
                    minlength="1"
                    maxlength="64"
                    title="Enter your password"
                    required
                    <?php echo $focus_password ? 'autofocus' : ''; ?>
                    autocomplete="off"
                >
                <label for="password" class="lux-label">Password</label>
                <button
                    type="button"
                    id="togglePassword"
                    class="lux-eye"
                    aria-label="Show password"
                    aria-controls="password"
                    aria-pressed="false"
                    title="Show password"
                >
                    <svg id="eyeIcon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                </button>
            </div>

            <!-- Remember & Forgot Password -->
            <div class="form-utility-row">
                <label class="remember-label">
                    <input type="checkbox" name="remember" id="rememberMe">
                    <span>Remember me</span>
                </label>
                <a href="forgot_password.php" class="forgot-link">Forgot Password?</a>
            </div>

            <?php echo captcha_widget(); ?>

            <!-- Submit Button -->
            <button type="submit" class="btn-login-cta" id="loginSubmitBtn"<?php echo $is_login_locked ? ' disabled aria-disabled="true"' : ''; ?>>
                <span>Sign in to RealEstate</span>
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </button>

            <!-- Support / Trust Note -->
            <div class="login-support-note">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                </svg>
                <span>Password protection plus a one-time email verification code keeps your account secure.</span>
            </div>
        </form>

        <!-- Footer / Registration links -->
        <div class="form-footer-block">
            <div class="form-divider">
                <span>Don't have an account?</span>
            </div>
            <a
                <?php echo $is_login_locked ? 'href="#" data-href="register.php"' : 'href="register.php"'; ?>
                id="registerLink"
                class="btn-create-account<?php echo $is_login_locked ? ' is-disabled' : ''; ?>"
                <?php echo $is_login_locked ? 'aria-disabled="true" tabindex="-1"' : ''; ?>
            >
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="8.5" cy="7" r="4"></circle>
                    <line x1="20" y1="8" x2="20" y2="14"></line>
                    <line x1="23" y1="11" x2="17" y2="11"></line>
                </svg>
                <span>Please register here</span>
            </a>
            <a
                <?php echo $is_login_locked ? 'href="#" data-href="index.php"' : 'href="index.php"'; ?>
                id="returnHomeLink"
                class="back-to-home-link<?php echo $is_login_locked ? ' is-disabled' : ''; ?>"
                <?php echo $is_login_locked ? 'aria-disabled="true" tabindex="-1"' : ''; ?>
            >
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Return to Homepage</span>
            </a>
        </div>
    </div>
</div>
</div><!-- /.login-neon-wrap -->

<script>
    // Password visibility toggle (eye icon and visible text control)
    (function () {
        const togglePasswordBtn = document.getElementById('togglePassword');
        const togglePasswordText = document.getElementById('togglePasswordText');
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');

        if (!passwordInput) {
            return;
        }

        function setVisible(show) {
            passwordInput.setAttribute('type', show ? 'text' : 'password');

            if (togglePasswordText) {
                togglePasswordText.textContent = show ? 'Hide Password' : 'Show Password';
                togglePasswordText.setAttribute('aria-pressed', show ? 'true' : 'false');
            }

            if (togglePasswordBtn) {
                togglePasswordBtn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                togglePasswordBtn.setAttribute('title', show ? 'Hide password' : 'Show password');
                togglePasswordBtn.setAttribute('aria-pressed', show ? 'true' : 'false');
            }

            if (eyeIcon) {
                if (show) {
                    eyeIcon.innerHTML = `
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                        <line x1="1" y1="1" x2="23" y2="23"></line>
                    `;
                } else {
                    eyeIcon.innerHTML = `
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    `;
                }
            }
        }

        function toggleVisibility() {
            setVisible(passwordInput.getAttribute('type') === 'password');
        }

        if (togglePasswordBtn) {
            togglePasswordBtn.addEventListener('click', toggleVisibility);
        }

        if (togglePasswordText) {
            togglePasswordText.addEventListener('click', toggleVisibility);
        }
    })();

    // Progressive lockout countdown
    (function () {
        const box = document.getElementById('loginLockoutBox');
        if (!box) {
            return;
        }

        let remaining = parseInt(box.getAttribute('data-seconds-left') || '0', 10);
        const countdown = document.getElementById('lockoutCountdown');
        const loginButton = document.getElementById('loginSubmitBtn');
        const registerLink = document.getElementById('registerLink');
        const extraLockedLinks = [
            document.getElementById('returnHomeLink'),
            document.getElementById('navHomeLink'),
            document.getElementById('navRegisterLink'),
            document.getElementById('navLogoLink')
        ];

        // While the lockout countdown is running, keep the user on this page.
        // A Back press fires popstate; pushing the same state again cancels the
        // navigation, so the temporary lock cannot be skipped with the browser
        // Back button. The guard is removed as soon as the countdown ends.
        const lockoutGuardState = { realestateLockoutGuard: true };

        try {
            history.pushState(lockoutGuardState, '', location.href);
        } catch (e) {
            // History state is unavailable in some embedded contexts.
        }

        function guardLockoutBack() {
            if (remaining <= 0) {
                return;
            }

            try {
                history.pushState(lockoutGuardState, '', location.href);
            } catch (e) {
                // Ignore: the countdown still finishes normally.
            }
        }

        window.addEventListener('popstate', guardLockoutBack);

        function formatSeconds(total) {
            total = Math.max(0, Math.floor(total));
            const minutes = Math.floor(total / 60);
            const seconds = total % 60;
            return minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
        }

        function enableLink(link, fallbackHref) {
            if (!link) {
                return;
            }

            link.classList.remove('is-disabled');
            link.removeAttribute('aria-disabled');
            link.removeAttribute('tabindex');
            link.setAttribute('href', link.getAttribute('data-href') || fallbackHref);
        }

        function enableControls() {
            if (loginButton) {
                loginButton.disabled = false;
                loginButton.removeAttribute('disabled');
                loginButton.removeAttribute('aria-disabled');
                loginButton.style.opacity = '';
                loginButton.style.pointerEvents = '';
            }

            enableLink(registerLink, 'register.php');
            extraLockedLinks.forEach(function (link) {
                enableLink(link, 'index.php');
            });
        }

        function tick() {
            if (remaining <= 0) {
                window.removeEventListener('popstate', guardLockoutBack);
                if (countdown) {
                    countdown.textContent = '0:00';
                }
                box.style.display = 'none';
                enableControls();
                return;
            }

            if (countdown) {
                countdown.textContent = formatSeconds(remaining);
            }

            remaining -= 1;
            window.setTimeout(tick, 1000);
        }

        tick();
    })();

    // Interactive button loading feedback
    const loginForm = document.getElementById('loginForm');
    const loginSubmitBtn = document.getElementById('loginSubmitBtn');

    if (loginForm && loginSubmitBtn) {
        loginForm.addEventListener('submit', function (event) {
            if (loginSubmitBtn.disabled) {
                event.preventDefault();
                return;
            }

            loginSubmitBtn.style.opacity = '0.85';
            loginSubmitBtn.style.pointerEvents = 'none';
            loginSubmitBtn.querySelector('span').textContent = 'Signing In...';
        });
    }
</script>

<?php include 'includes/footer.php'; ?>
