<?php
$page_title = 'Create Account';
$container_class = 'wide-container';
$body_class = 'page-register';
include 'config/db.php';
require_once 'includes/captcha.php';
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
<?php

require_once 'includes/security_questions.php';

$questions = security_questions();

// A failed submission stores non-sensitive fields in the session so the
// wizard can be prefilled after the redirect.
$old = $_SESSION['register_old'] ?? [];
unset($_SESSION['register_old']);
?>
<div class="register-neon-wrap">
<div class="register-layout" data-aos="fade-up">
    <!-- Left Panel: Visual & Steps -->
    <aside class="register-sidebar">
        <div class="register-sidebar-content">
            <div class="visual-top-badge">
                <span class="badge-dot"></span>
                Client Registration
            </div>

            <ul class="register-steps-list">
                <li class="register-step-item is-active" data-step="1">
                    <span class="step-num-bubble">1</span>
                    <div class="step-text">
                        <h4>Account Type &amp; Credentials</h4>
                        <p>Choose buyer or seller, then your login details.</p>
                    </div>
                </li>
                <li class="register-step-item" data-step="2">
                    <span class="step-num-bubble">2</span>
                    <div class="step-text">
                        <h4>Personal Information</h4>
                        <p>Tell us about yourself.</p>
                    </div>
                </li>
                <li class="register-step-item" data-step="3">
                    <span class="step-num-bubble">3</span>
                    <div class="step-text">
                        <h4>Address &amp; Contact</h4>
                        <p>Where can we reach you?</p>
                    </div>
                </li>
                <li class="register-step-item" data-step="4">
                    <span class="step-num-bubble">4</span>
                    <div class="step-text">
                        <h4>Account Recovery</h4>
                        <p>Set your security questions.</p>
                    </div>
                </li>
                <li class="register-step-item" data-step="5">
                    <span class="step-num-bubble">5</span>
                    <div class="step-text">
                        <h4>Verify &amp; Create</h4>
                        <p>Agree to privacy and verify the CAPTCHA.</p>
                    </div>
                </li>
            </ul>
        </div>
    </aside>

    <!-- Right Panel: Registration Form -->
    <div class="register-main-card">
        <div class="login-brand-meta">
            <div class="portal-tag">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="8.5" cy="7" r="4"></circle>
                    <line x1="20" y1="8" x2="20" y2="14"></line>
                    <line x1="23" y1="11" x2="17" y2="11"></line>
                </svg>
                New Client Portal
            </div>
            <h1 class="login-title">Create Your Account</h1>
            <p class="login-subtitle">Fill in the details below to start browsing exclusive properties.</p>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error" role="alert" style="margin-bottom: 16px;">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span><?php echo htmlspecialchars($_GET['error']); ?></span>
            </div>
        <?php endif; ?>

        <form action="register_process.php" method="POST" id="registerForm" autocomplete="off">
            <div aria-hidden="true" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">
                <label for="hp_website">Website</label>
                <input type="text" id="hp_website" name="website" tabindex="-1" autocomplete="off">
            </div>
            <?php echo csrf_field(); ?>

            <noscript>
                <style>
                    .register-step-viewport { overflow: visible; }
                    .register-step-track { display: block; transform: none !important; }
                    .register-step-panel { display: block; margin-bottom: 18px; }
                    .register-step-nav .register-step-back,
                    .register-step-nav .register-step-next { display: none; }
                    .register-step-nav .register-step-submit { display: inline-flex !important; }
                </style>
            </noscript>

            <div class="register-step-viewport" id="registerStepViewport">
            <div class="register-step-track" id="registerStepTrack">
            <section class="register-step-panel" data-step="1" aria-label="Step 1: Account Type and Credentials">

            <!-- 1. Account Credentials -->
            <div class="form-section-header">
                <div class="form-section-icon">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                </div>
                <div class="form-section-title">Account Type &amp; Credentials</div>
            </div>

            <div class="form-row">
                <div class="form-group form-group--select">
                    <label for="account_type">Register As <span class="label-required" aria-hidden="true">*</span></label>
                    <select id="account_type" name="account_type" required>
                        <option value="">Select account type</option>
                        <option value="buyer">Buyer &mdash; I want to buy or rent</option>
                        <option value="seller">Seller &mdash; I want to list properties</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="username">Username <span class="label-required" aria-hidden="true">*</span></label>
                    <input type="text" id="username" name="username" placeholder="e.g. juan_dela"
                           pattern="[A-Za-z][A-Za-z0-9_]{5,17}" maxlength="18"
                           title="6-18 characters, starts with a letter" required autocomplete="off">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password <span class="label-required" aria-hidden="true">*</span></label>
                    <div class="password-field">
                        <input type="password" id="password" name="password"
                               minlength="8" required autocomplete="off">
                        <button type="button" class="password-toggle" data-password-toggle data-target="password"
                                aria-label="Show password" aria-pressed="false" title="Show password">
                            <svg class="icon-eye" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg class="icon-eye-off" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                    <div class="password-strength" id="passwordStrength">
                        <div class="password-strength-track">
                            <div class="password-strength-fill" id="passwordStrengthFill"></div>
                        </div>
                        <div class="password-strength-text" id="passwordStrengthText" role="status" aria-live="polite">
                            Use 8+ characters with uppercase, lowercase, number, and symbol.
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Re-enter Password <span class="label-required" aria-hidden="true">*</span></label>
                    <div class="password-field">
                        <input type="password" id="confirm_password" name="confirm_password"
                               minlength="8" required autocomplete="off">
                        <button type="button" class="password-toggle" data-password-toggle data-target="confirm_password"
                                aria-label="Show password" aria-pressed="false" title="Show password">
                            <svg class="icon-eye" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg class="icon-eye-off" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                    <div class="password-match-text" id="passwordMatchText" role="status" aria-live="polite"></div>
                </div>
            </div>

            </section>

            <section class="register-step-panel" data-step="2" aria-label="Step 2: Personal Information">

            <!-- 2. Personal Information -->
            <div class="form-section-header">
                <div class="form-section-icon">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </div>
                <div class="form-section-title">Personal Information</div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="first_name">First Name <span class="label-required" aria-hidden="true">*</span></label>
                    <input type="text" id="first_name" name="first_name" placeholder="e.g. Juan" maxlength="50"
                           title="Must start with a capital letter. No numbers, special characters, double spaces, or ALL CAPS."
                           required autocomplete="off">
                    <div class="field-error" id="first_name_error" role="alert"></div>
                </div>
                <div class="form-group">
                    <label for="middle_name">Middle Name <span class="label-optional">(optional)</span></label>
                    <input type="text" id="middle_name" name="middle_name" placeholder="e.g. Santos" maxlength="50"
                           title="Must start with a capital letter. No numbers, special characters, double spaces, or ALL CAPS." autocomplete="off">
                    <div class="field-error" id="middle_name_error" role="alert"></div>
                </div>
                <div class="form-group">
                    <label for="last_name">Last Name <span class="label-required" aria-hidden="true">*</span></label>
                    <input type="text" id="last_name" name="last_name" placeholder="e.g. Dela Cruz" maxlength="50"
                           title="Must start with a capital letter. No numbers, special characters, double spaces, or ALL CAPS."
                           required autocomplete="off">
                    <div class="field-error" id="last_name_error" role="alert"></div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group form-group--select">
                    <label for="name_extension">Name Extension <span class="label-optional">(optional)</span></label>
                    <select id="name_extension" name="name_extension">
                        <option value="">None</option>
                        <option value="Jr.">Jr.</option>
                        <option value="Sr.">Sr.</option>
                        <option value="II">II</option>
                        <option value="III">III</option>
                        <option value="IV">IV</option>
                    </select>
                </div>
                <div class="form-group form-group--select">
                    <label for="gender">Gender <span class="label-required" aria-hidden="true">*</span></label>
                    <select id="gender" name="gender" required>
                        <option value="">Select gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group form-group--date">
                    <label for="birthdate">Birthdate <span class="label-required" aria-hidden="true">*</span></label>
                    <input type="date" id="birthdate" name="birthdate" required autocomplete="off">
                </div>
                <div class="form-group form-group--readonly">
                    <label for="age">Age <span class="label-optional">(auto-computed)</span></label>
                    <input type="number" id="age" name="age" placeholder="Auto-computed" readonly autocomplete="off">
                </div>
            </div>

            </section>

            <section class="register-step-panel" data-step="3" aria-label="Step 3: Address and Contact">

            <!-- 3. Address & Contact -->
            <div class="form-section-header">
                <div class="form-section-icon">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                        <circle cx="12" cy="10" r="3"></circle>
                    </svg>
                </div>
                <div class="form-section-title">Address &amp; Contact</div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="purok_street">Purok / Street <span class="label-required" aria-hidden="true">*</span></label>
                    <input type="text" id="purok_street" name="purok_street" placeholder="e.g. Purok 2, Mabini St." maxlength="100" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="barangay">Barangay <span class="label-required" aria-hidden="true">*</span></label>
                    <input type="text" id="barangay" name="barangay" placeholder="e.g. Poblacion" maxlength="100" required autocomplete="off">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="municipal_city">Municipality / City <span class="label-required" aria-hidden="true">*</span></label>
                    <input type="text" id="municipal_city" name="municipal_city" placeholder="e.g. Cagayan de Oro" maxlength="100"
                           title="Must start with a capital letter. No numbers, special characters, double spaces, or ALL CAPS."
                           required autocomplete="off">
                    <div class="field-error" id="municipal_city_error" role="alert"></div>
                </div>
                <div class="form-group">
                    <label for="province">Province <span class="label-required" aria-hidden="true">*</span></label>
                    <input type="text" id="province" name="province" placeholder="e.g. Misamis Oriental" maxlength="100"
                           title="Must start with a capital letter. No numbers, special characters, double spaces, or ALL CAPS."
                           required autocomplete="off">
                    <div class="field-error" id="province_error" role="alert"></div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="country">Country <span class="label-required" aria-hidden="true">*</span></label>
                    <input type="text" id="country" name="country" value="Philippines" maxlength="100" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="zip_code">ZIP Code <span class="label-required" aria-hidden="true">*</span></label>
                    <input type="text" id="zip_code" name="zip_code" placeholder="e.g. 9000"
                           pattern="[0-9]{4}" maxlength="4" title="4-digit ZIP code" required autocomplete="off">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email Address <span class="label-required" aria-hidden="true">*</span></label>
                    <input type="email" id="email" name="email" placeholder="e.g. juan.dela@email.com" maxlength="100" required autocomplete="off">
                </div>
                <div class="form-group form-group--phone">
                    <label for="contact_number">Contact Number <span class="label-required" aria-hidden="true">*</span></label>
                    <div class="phone-input-group">
                        <div class="phone-country-code">
                            <span class="phone-code">+63</span>
                            <span class="phone-code-label">Country Code</span>
                        </div>
                        <input type="tel" id="contact_number" name="contact_number" placeholder="e.g. 917 123 4567"
                               maxlength="20" inputmode="tel" autocomplete="off"
                               title="Enter the 10-digit Philippine mobile number after +63, e.g. 9171234567" required>
                    </div>
                    <div class="field-error" id="contact_number_error" role="alert"></div>
                </div>
            </div>

            </section>

            <section class="register-step-panel" data-step="4" aria-label="Step 4: Account Recovery">

            <!-- 4. Account Recovery -->
            <div class="form-section-header">
                <div class="form-section-icon">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                </div>
                <div class="form-section-title">Account Recovery</div>
            </div>

            <?php for ($i = 1; $i <= 3; $i++): ?>
                <div class="form-row">
                    <div class="form-group form-group--select">
                        <label for="auth_question<?php echo $i; ?>">Security Question <?php echo $i; ?> <span class="label-required" aria-hidden="true">*</span></label>
                        <select id="auth_question<?php echo $i; ?>" name="auth_question<?php echo $i; ?>" required>
                            <option value="">Select a question</option>
                            <?php foreach ($questions as $q): ?>
                                <option value="<?php echo htmlspecialchars($q); ?>"><?php echo htmlspecialchars($q); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="auth_answer<?php echo $i; ?>">Answer <?php echo $i; ?> <span class="label-required" aria-hidden="true">*</span></label>
                        <input type="text" id="auth_answer<?php echo $i; ?>" name="auth_answer<?php echo $i; ?>"
                               placeholder="e.g. Santos" maxlength="255" required autocomplete="off">
                    </div>
                </div>
            <?php endfor; ?>

            </section>

            <section class="register-step-panel" data-step="5" aria-label="Step 5: Privacy, CAPTCHA, and Create Account">

            <div class="form-section-header">
                <div class="form-section-icon">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        <path d="M9 12l2 2 4-4"></path>
                    </svg>
                </div>
                <div class="form-section-title">Privacy &amp; Verification</div>
            </div>

            <div class="form-group privacy-consent">
                <input type="hidden" id="privacy_consent" value="">
                <div class="privacy-consent-note" id="privacyConsentNote">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                    <span id="privacyConsentText">Privacy consent is required before you can create an account.</span>
                    <button type="button" class="privacy-consent-review" id="reviewPrivacy">Review Privacy Notice</button>
                </div>
                <div class="field-error" id="privacy_consent_error" role="alert"></div>
                <noscript>
                    <label class="privacy-consent-label" for="privacy_consent_fallback">
                        <input type="checkbox" id="privacy_consent_fallback" name="privacy_consent" value="1" required>
                        <span>I have read and agree to the <a href="privacy.php" target="_blank" rel="noopener">Privacy Notice</a>. <span class="label-required" aria-hidden="true">*</span></span>
                    </label>
                </noscript>
            </div>

            <p class="register-otp-note">
                After registration, we will email a 6-digit code to activate your account. You cannot log in until it is verified.
            </p>

            <?php echo captcha_widget(); ?>

            </section>
            </div>
            </div>

            <div class="register-step-error" id="registerStepError" role="alert"></div>

            <div class="register-step-nav is-first" id="registerStepNav">
                <button type="button" class="btn register-step-back" id="registerPrev">Back</button>
                <button type="button" class="btn btn-primary register-step-next" id="registerNext">Next</button>
                <button type="submit" class="btn btn-primary register-step-submit" id="registerSubmit">
                    <span>Create Account</span>
                </button>
            </div>

            <p class="register-login-redirect">
                Already have an account? <a href="login.php">Log in here</a>
            </p>
        </form>
    </div>
</div>
</div><!-- /.register-neon-wrap -->

<!-- Floating Privacy Consent Banner -->
<div class="privacy-banner" id="privacyBanner" role="region" aria-label="Privacy consent" hidden>
    <div class="privacy-banner-inner">
        <div class="privacy-banner-icon">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                <path d="M9 12l2 2 4-4"></path>
            </svg>
        </div>
        <div class="privacy-banner-content">
            <h2>Privacy Notice</h2>
            <p>We collect and use your personal information to create and manage your account, connect buyers and sellers, and keep the platform secure. By clicking &ldquo;I Agree&rdquo;, you confirm that you have read and agree to our <a href="privacy.php" target="_blank" rel="noopener">Privacy Notice</a>.</p>
            <p class="privacy-banner-error" id="privacyBannerError" role="alert"></p>
        </div>
        <div class="privacy-banner-actions">
            <button type="button" class="btn btn-secondary" id="declinePrivacy">Decline</button>
            <button type="button" class="btn btn-primary" id="agreePrivacy">I Agree</button>
        </div>
    </div>
</div>

<?php if (!empty($old)): ?>
<script type="application/json" id="registerOldInput"><?php echo json_encode((object) $old, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
<script>
    (function () {
        var data = document.getElementById('registerOldInput');
        if (!data) {
            return;
        }

        var old;
        try {
            old = JSON.parse(data.textContent || '{}');
        } catch (error) {
            return;
        }

        var fields = [
            'account_type', 'username',
            'first_name', 'middle_name', 'last_name', 'name_extension', 'gender', 'birthdate',
            'purok_street', 'barangay', 'municipal_city', 'province', 'country', 'zip_code',
            'email', 'contact_number',
            'auth_question1', 'auth_question2', 'auth_question3'
        ];

        fields.forEach(function (id) {
            var element = document.getElementById(id);
            if (element && typeof old[id] === 'string' && old[id] !== '') {
                element.value = old[id];
            }
        });

        var consent = document.getElementById('privacy_consent');
        if (consent && old.privacy_consent === '1') {
            consent.value = '1';
        }
    })();
</script>
<?php endif; ?>

<script>
    (function () {
        var questionExamples = {
            "What is your mother's maiden name?": "e.g. Santos",
            "What was the name of your first pet?": "e.g. Brownie",
            "What is the name of your elementary school?": "e.g. Mabini Elementary School",
            "What city were you born in?": "e.g. Cagayan de Oro",
            "What is your favorite book?": "e.g. Noli Me Tangere",
            "What is your favorite food?": "e.g. Adobo",
            "What was your childhood nickname?": "e.g. Jun",
            "What is the name of your best friend in high school?": "e.g. Maria"
        };

        var selects = [];
        var answers = [];

        for (var i = 1; i <= 3; i++) {
            var select = document.getElementById('auth_question' + i);
            var answer = document.getElementById('auth_answer' + i);

            if (select && answer) {
                selects.push(select);
                answers.push(answer);
            }
        }

        if (selects.length === 0) {
            return;
        }

        // Capture the full list before any options are removed.
        var allQuestions = [];
        Array.prototype.forEach.call(selects[0].options, function (option) {
            if (option.value) {
                allQuestions.push(option.value);
            }
        });

        function updateAnswerExample(index) {
            var select = selects[index];
            var answer = answers[index];

            if (!select || !answer) {
                return;
            }

            answer.placeholder = questionExamples[select.value] || 'e.g. Enter your answer';
        }

        function refreshOptions(priorityIndex) {
            var selected = selects.map(function (item) {
                return item.value;
            });

            selects.forEach(function (item, index) {
                var current = selected[index];
                var usedByOthers = selected.filter(function (value, otherIndex) {
                    return otherIndex !== index && value !== '';
                });
                var keepCurrent = index === priorityIndex;

                // Keep the "Select a question" placeholder and rebuild the
                // available questions, leaving out questions used in another
                // dropdown.
                while (item.options.length > 1) {
                    item.remove(1);
                }

                allQuestions.forEach(function (question) {
                    if (usedByOthers.indexOf(question) !== -1 && !(keepCurrent && question === current)) {
                        return;
                    }

                    var option = document.createElement('option');
                    option.value = question;
                    option.textContent = question;
                    item.appendChild(option);
                });

                if (!keepCurrent && current !== '' && usedByOthers.indexOf(current) !== -1) {
                    item.value = '';
                } else {
                    item.value = current;
                }

                updateAnswerExample(index);
            });
        }

        selects.forEach(function (item, index) {
            item.addEventListener('change', function () {
                refreshOptions(index);
            });
        });

        refreshOptions(-1);
    })();
</script>

<script>
    (function () {
        var birthdate = document.getElementById('birthdate');
        var age = document.getElementById('age');

        function computeAge() {
            if (!birthdate.value) {
                age.value = '';
                return;
            }
            var birth = new Date(birthdate.value + 'T00:00:00');
            var today = new Date();
            var years = today.getFullYear() - birth.getFullYear();
            var m = today.getMonth() - birth.getMonth();
            if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) {
                years--;
            }
            age.value = years;
        }

        birthdate.addEventListener('change', computeAge);
        computeAge();
    })();
</script>

<script>
    (function () {
        var password = document.getElementById('password');
        var confirmPassword = document.getElementById('confirm_password');
        var form = document.getElementById('registerForm');
        var meter = document.getElementById('passwordStrength');
        var text = document.getElementById('passwordStrengthText');
        var matchText = document.getElementById('passwordMatchText');
        var submit = document.getElementById('registerSubmit');
        var defaultHint = 'Use 8+ characters with uppercase, lowercase, number, and symbol.';

        if (!password || !confirmPassword || !form || !meter || !text || !matchText || !submit) {
            return;
        }

        function checkStrength(value) {
            var missing = [];
            if (value.length < 8) {
                missing.push('8+ characters');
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
            if (value.length >= 8 && missing.length === 1) {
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

            var canSubmit = result.level === 'strong' && matches;
            submit.disabled = !canSubmit;
            submit.title = canSubmit ? '' : 'Use a strong password and make sure both passwords match.';
        }

        password.addEventListener('input', update);
        password.addEventListener('change', update);
        confirmPassword.addEventListener('input', update);
        confirmPassword.addEventListener('change', update);

        form.addEventListener('submit', function (event) {
            var result = checkStrength(password.value);
            if (result.level !== 'strong') {
                event.preventDefault();
                update();
                password.focus();
            } else if (password.value !== confirmPassword.value) {
                event.preventDefault();
                update();
                confirmPassword.focus();
            }
        });

        update();
    })();
</script>

<script>
    // Password visibility toggles for the two password fields.
    (function () {
        var toggles = document.querySelectorAll('[data-password-toggle]');

        Array.prototype.forEach.call(toggles, function (toggle) {
            toggle.addEventListener('click', function () {
                var input = document.getElementById(toggle.getAttribute('data-target'));
                if (!input) {
                    return;
                }

                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                toggle.classList.toggle('is-visible', show);
                toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                toggle.setAttribute('title', show ? 'Hide password' : 'Show password');
                input.focus({ preventScroll: true });
            });
        });
    })();
</script>

<script>
    (function () {
        var form = document.getElementById('registerForm');
        if (!form) {
            return;
        }

        var nameFields = [
            { id: 'first_name', label: 'First name', required: true },
            { id: 'middle_name', label: 'Middle name', required: false },
            { id: 'last_name', label: 'Last name', required: true },
            { id: 'municipal_city', label: 'Municipality / City', required: true },
            { id: 'province', label: 'Province', required: true }
        ];

        function showFieldError(input, errorElement, message) {
            input.setCustomValidity(message);
            input.classList.toggle('is-invalid', message !== '');
            if (errorElement) {
                errorElement.textContent = message;
                errorElement.classList.toggle('is-visible', message !== '');
            }
        }

        function nameMessage(value, label, required) {
            value = value.trim();

            if (value === '') {
                return required ? label + ' is required.' : '';
            }
            if (/[0-9]/.test(value)) {
                return label + ' must not contain numbers.';
            }
            if (/[^A-Za-z ]/.test(value)) {
                return label + ' must not contain special characters.';
            }
            if (/ {2,}/.test(value)) {
                return label + ' must not contain double spaces.';
            }
            if (/([A-Za-z])\1\1/i.test(value)) {
                return label + ' must not contain three consecutive identical letters.';
            }
            if (value === value.toUpperCase() && /[A-Za-z]{2,}/.test(value)) {
                return label + ' must not be in ALL CAPS.';
            }
            if (!/^[A-Z][A-Za-z]*(?: [A-Za-z]+)*$/.test(value)) {
                return label + ' must start with a capital letter.';
            }

            return '';
        }

        function validateNameField(field) {
            var input = document.getElementById(field.id);
            var errorElement = document.getElementById(field.id + '_error');
            if (!input) {
                return true;
            }

            var message = nameMessage(input.value, field.label, field.required);
            showFieldError(input, errorElement, message);
            return message === '';
        }

        nameFields.forEach(function (field) {
            var input = document.getElementById(field.id);
            if (!input) {
                return;
            }

            var handler = function () {
                validateNameField(field);
            };
            input.addEventListener('input', handler);
            input.addEventListener('blur', handler);
            input.addEventListener('invalid', handler);
        });

        var contact = document.getElementById('contact_number');
        var contactError = document.getElementById('contact_number_error');

        function validateContact() {
            if (!contact) {
                return true;
            }

            var raw = contact.value.trim().replace(/[\s\-()]/g, '');
            var value = raw;

            if (/^0(9\d{9})$/.test(raw)) {
                value = '+63' + raw.slice(1);
            } else if (/^9\d{9}$/.test(raw)) {
                value = '+63' + raw;
            } else if (/^\+?63(9\d{9})$/.test(raw)) {
                value = '+63' + raw.replace(/^\+?63/, '');
            }

            var message = '';

            if (raw === '') {
                message = 'Contact number is required.';
            } else if (!/^\+639\d{9}$/.test(value)) {
                message = 'Please enter a valid 10-digit Philippine mobile number after +63 (e.g., 9171234567).';
            }

            showFieldError(contact, contactError, message);
            return message === '';
        }

        if (contact) {
            contact.addEventListener('input', validateContact);
            contact.addEventListener('blur', validateContact);
            contact.addEventListener('invalid', validateContact);
        }

        var consent = document.getElementById('privacy_consent');
        var consentError = document.getElementById('privacy_consent_error');
        var consentNote = document.getElementById('privacyConsentNote');
        var consentText = document.getElementById('privacyConsentText');
        var privacyBanner = document.getElementById('privacyBanner');
        var privacyBannerError = document.getElementById('privacyBannerError');
        var agreePrivacy = document.getElementById('agreePrivacy');
        var declinePrivacy = document.getElementById('declinePrivacy');
        var reviewPrivacy = document.getElementById('reviewPrivacy');

        // The hidden input is used when JavaScript is enabled. The <noscript>
        // checkbox remains the fallback when JavaScript is disabled.
        if (consent) {
            consent.name = 'privacy_consent';
        }

        function privacyIsAgreed() {
            return !!consent && consent.value === '1';
        }

        function showPrivacyBanner() {
            if (!privacyBanner) {
                return;
            }
            privacyBanner.hidden = false;
            document.body.classList.add('privacy-banner-open');
            if (privacyBannerError) {
                privacyBannerError.textContent = '';
            }
        }

        function hidePrivacyBanner() {
            if (!privacyBanner) {
                return;
            }
            privacyBanner.hidden = true;
            document.body.classList.remove('privacy-banner-open');
        }

        function setPrivacyNote(agreed, declined) {
            if (!consentNote || !consentText) {
                return;
            }
            consentNote.classList.toggle('is-agreed', agreed);
            if (agreed) {
                consentText.textContent = 'You have agreed to the Privacy Notice.';
            } else if (declined) {
                consentText.textContent = 'You declined privacy consent. You cannot register without agreeing.';
            } else {
                consentText.textContent = 'Privacy consent is required before you can create an account.';
            }
        }

        function setPrivacyConsent(agreed) {
            if (consent) {
                consent.value = agreed ? '1' : '';
            }
            if (consentError) {
                consentError.textContent = '';
                consentError.classList.remove('is-visible');
            }
            setPrivacyNote(agreed, !agreed);
            hidePrivacyBanner();
        }

        function validateConsent(showMessage) {
            if (!consent) {
                return true;
            }

            var agreed = privacyIsAgreed();

            if (showMessage && !agreed) {
                if (consentError) {
                    consentError.textContent = 'You must agree to the Privacy Notice to create an account.';
                    consentError.classList.add('is-visible');
                }
                showPrivacyBanner();
                if (privacyBannerError) {
                    privacyBannerError.textContent = 'You must agree to the Privacy Notice to create an account.';
                }
            }

            return agreed;
        }

        if (agreePrivacy) {
            agreePrivacy.addEventListener('click', function () {
                setPrivacyConsent(true);
            });
        }

        if (declinePrivacy) {
            declinePrivacy.addEventListener('click', function () {
                setPrivacyConsent(false);
                if (consentError) {
                    consentError.textContent = 'You must agree to the Privacy Notice to create an account.';
                    consentError.classList.add('is-visible');
                }
            });
        }

        if (reviewPrivacy) {
            reviewPrivacy.addEventListener('click', function () {
                showPrivacyBanner();
            });
        }

        // Keep the floating notice closed until the user reaches the final
        // step or asks to review it.
        setPrivacyNote(privacyIsAgreed(), false);

        form.addEventListener('submit', function (event) {
            var valid = true;

            nameFields.forEach(function (field) {
                if (!validateNameField(field)) {
                    valid = false;
                }
            });

            if (!validateContact()) {
                valid = false;
            }

            if (!validateConsent(true)) {
                valid = false;
            }

            if (!valid) {
                event.preventDefault();
                var firstInvalid = form.querySelector('.is-invalid') || form.querySelector(':invalid');
                if (firstInvalid) {
                    var invalidPanel = firstInvalid.closest('.register-step-panel');
                    if (invalidPanel && typeof window.registerGoToStep === 'function') {
                        var invalidStep = parseInt(invalidPanel.getAttribute('data-step'), 10) - 1;
                        window.registerGoToStep(invalidStep);
                    }
                    firstInvalid.focus();
                }
            }
        });
    })();
</script>

<script>
    (function () {
        var form = document.getElementById('registerForm');
        var viewport = document.getElementById('registerStepViewport');
        var track = document.getElementById('registerStepTrack');
        var nav = document.getElementById('registerStepNav');
        var prev = document.getElementById('registerPrev');
        var next = document.getElementById('registerNext');
        var stepError = document.getElementById('registerStepError');
        var sideSteps = Array.prototype.slice.call(document.querySelectorAll('.register-step-item'));
        var panels = track ? Array.prototype.slice.call(track.querySelectorAll('.register-step-panel')) : [];
        var current = 0;
        var passwordInput = document.getElementById('password');
        var confirmInput = document.getElementById('confirm_password');
        var strengthMeter = document.getElementById('passwordStrength');

        if (!form || !viewport || !track || !nav || panels.length === 0) {
            return;
        }

        function setStepError(message) {
            if (!stepError) {
                return;
            }

            stepError.textContent = message || '';
            stepError.classList.toggle('is-visible', message !== '');
        }

        function updateSidebar() {
            sideSteps.forEach(function (item, index) {
                item.classList.toggle('is-active', index === current);
                item.classList.toggle('is-complete', index < current);

                if (index === current) {
                    item.setAttribute('aria-current', 'step');
                } else {
                    item.removeAttribute('aria-current');
                }
            });
        }

        function updateHeight() {
            if (!panels[current]) {
                return;
            }

            viewport.style.height = panels[current].offsetHeight + 'px';
        }

        // The first step can only be left once the meter is green (strong) and
        // both password fields match.
        function passwordIsStrong() {
            return !!(strengthMeter
                && strengthMeter.classList.contains('is-strong')
                && passwordInput
                && confirmInput
                && passwordInput.value !== ''
                && passwordInput.value === confirmInput.value);
        }

        function syncNextButton() {
            if (!next) {
                return;
            }

            var locked = current === 0 && !passwordIsStrong();
            next.disabled = locked;
            next.setAttribute('aria-disabled', locked ? 'true' : 'false');
            next.title = locked
                ? 'Choose a strong password (green) and make sure both passwords match.'
                : '';
        }

        function setStep(index, focusFirst) {
            if (index < 0 || index >= panels.length) {
                return;
            }

            current = index;
            track.style.transform = 'translateX(-' + (index * 100) + '%)';

            panels.forEach(function (panel, panelIndex) {
                var isActive = panelIndex === index;
                panel.classList.toggle('is-active', isActive);
                panel.setAttribute('aria-hidden', isActive ? 'false' : 'true');

                if (isActive) {
                    panel.removeAttribute('inert');
                } else {
                    panel.setAttribute('inert', '');
                }
            });

            nav.classList.toggle('is-first', index === 0);
            nav.classList.toggle('is-last', index === panels.length - 1);
            updateSidebar();
            setStepError('');
            updateHeight();
            syncNextButton();

            if (focusFirst) {
                var firstField = panels[index].querySelector('input:not([type="hidden"]):not([readonly]), select, textarea');
                if (firstField) {
                    try {
                        firstField.focus({ preventScroll: true });
                    } catch (error) {
                        firstField.focus();
                    }
                }
            }
        }

        function validatePanel(panel) {
            var fields = panel.querySelectorAll('input:not([type="hidden"]), select, textarea');

            for (var i = 0; i < fields.length; i++) {
                var field = fields[i];

                if (field.disabled || field.readOnly) {
                    continue;
                }

                if (!field.checkValidity()) {
                    field.reportValidity();
                    setStepError('Please complete the required fields in this step.');
                    return false;
                }
            }

            return true;
        }

        function validatePasswordStep() {
            var password = document.getElementById('password');
            var confirmPassword = document.getElementById('confirm_password');

            if (!password || !confirmPassword) {
                return true;
            }

            var value = password.value;
            var strong = value.length >= 8
                && /[a-z]/.test(value)
                && /[A-Z]/.test(value)
                && /[0-9]/.test(value)
                && /[^A-Za-z0-9]/.test(value);

            if (!strong) {
                setStepError('Use a strong password with 8+ characters, uppercase, lowercase, number, and symbol.');
                password.focus();
                return false;
            }

            if (password.value !== confirmPassword.value) {
                setStepError('The two passwords do not match.');
                confirmPassword.focus();
                return false;
            }

            return true;
        }

        function validateStep(index) {
            setStepError('');

            if (index === 0 && !validatePasswordStep()) {
                return false;
            }

            return validatePanel(panels[index]);
        }

        if (prev) {
            prev.addEventListener('click', function () {
                if (current > 0) {
                    setStep(current - 1, true);
                }
            });
        }

        if (next) {
            next.addEventListener('click', function () {
                if (!validateStep(current)) {
                    return;
                }

                if (current < panels.length - 1) {
                    setStep(current + 1, true);
                }
            });
        }

        if (passwordInput) {
            passwordInput.addEventListener('input', syncNextButton);
            passwordInput.addEventListener('change', syncNextButton);
        }

        if (confirmInput) {
            confirmInput.addEventListener('input', syncNextButton);
            confirmInput.addEventListener('change', syncNextButton);
        }

        // The form submit validator can jump back to the step containing the
        // first invalid field.
        window.registerGoToStep = function (index) {
            setStep(index, false);
        };

        if (window.ResizeObserver) {
            var resizeObserver = new ResizeObserver(function () {
                updateHeight();
            });

            panels.forEach(function (panel) {
                resizeObserver.observe(panel);
            });
        }

        window.addEventListener('resize', updateHeight);
        form.addEventListener('input', updateHeight);
        form.addEventListener('change', updateHeight);

        // Enter should move to the next step instead of submitting the whole
        // form while the user is still on an earlier step.
        form.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' || event.shiftKey) {
                return;
            }

            var target = event.target;

            if (!target || target.tagName === 'TEXTAREA' || target.tagName === 'SELECT' || target.tagName === 'BUTTON') {
                return;
            }

            if (current < panels.length - 1) {
                event.preventDefault();
                if (next) {
                    next.click();
                }
            }
        });

        setStep(0, false);
    })();
</script>
<?php include 'includes/footer.php'; ?>
