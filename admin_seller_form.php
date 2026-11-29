<?php
/**
 * Admin seller form.
 *
 * Administrators can create a new seller account or edit an existing one.
 * Sellers added here are saved directly (no email OTP step) and can sign in
 * with the password set on this form.
 */

$page_title = 'Add Seller';
require_once 'config/db.php';
require_once 'includes/admin_auth.php';
require_once 'includes/helpers.php';

admin_require_login($conn);

$questions = [
    "What is your mother's maiden name?",
    "What was the name of your first pet?",
    "What is the name of your elementary school?",
    "What city were you born in?",
    "What is your favorite book?",
    "What is your favorite food?",
    "What was your childhood nickname?",
    "What is the name of your best friend in high school?",
];

$editing = false;
$seller = [
    'id_number' => '',
    'username' => '',
    'first_name' => '',
    'middle_name' => '',
    'last_name' => '',
    'name_extension' => '',
    'gender' => '',
    'birthdate' => '',
    'email' => '',
    'contact_number' => '',
    'purok_street' => '',
    'barangay' => '',
    'municipal_city' => '',
    'province' => '',
    'country' => 'Philippines',
    'zip_code' => '',
    'auth_question1' => '',
    'auth_question2' => '',
    'auth_question3' => '',
];

$edit_id = trim((string) ($_GET['id'] ?? ''));

if ($edit_id !== '') {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id_number = ? AND account_type = 'seller' AND role <> 'admin'");
    $stmt->execute([$edit_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        header('Location: admin_sellers.php?error=' . urlencode('That seller account could not be found.'));
        exit();
    }

    foreach ($seller as $key => $value) {
        if (array_key_exists($key, $row)) {
            $seller[$key] = (string) $row[$key];
        }
    }

    $editing = true;
    $page_title = 'Edit Seller';
}

$errors = $_SESSION['admin_seller_errors'] ?? [];
$old = $_SESSION['admin_seller_old'] ?? [];
unset($_SESSION['admin_seller_errors'], $_SESSION['admin_seller_old']);

if ($old) {
    foreach ($old as $key => $value) {
        if (array_key_exists($key, $seller)) {
            $seller[$key] = (string) $value;
        }
    }
}

$show_admin_nav = true;
include 'includes/admin_header.php';
?>

<div class="security-dashboard-head">
    <div class="security-dashboard-title">
        <div class="portal-tag security-tag">Seller Accounts</div>
        <h1><?php echo $editing ? 'Edit Seller' : 'Add Seller'; ?></h1>
        <p>
            <?php echo $editing
                ? 'Update this seller\'s account details. Leave the password fields blank to keep the current password.'
                : 'Create a seller account. The seller can sign in right away with the password you set here.'; ?>
        </p>
    </div>
    <div class="admin-head-actions">
        <a href="admin_sellers.php" class="btn btn-secondary admin-btn-ghost">Back to Sellers</a>
    </div>
</div>

<?php if ($errors): ?>
    <div class="alert alert-error" role="alert">
        <div>
            <?php if (count($errors) === 1): ?>
                <span><?php echo htmlspecialchars($errors[0]); ?></span>
            <?php else: ?>
                <ul style="margin: 0; padding-left: 18px;">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<form action="admin_seller_save.php" method="POST" autocomplete="off" class="admin-form">
    <?php if ($editing): ?>
        <input type="hidden" name="id_number" value="<?php echo htmlspecialchars($seller['id_number']); ?>">
    <?php endif; ?>

    <section class="admin-card admin-form-card">
        <div class="admin-form-card-head">
            <h2>Login Details</h2>
            <p>Username and password the seller uses to sign in.</p>
        </div>
        <div class="admin-form-grid">
            <div class="admin-field">
                <label for="username">Username <span class="admin-required">*</span></label>
                <input type="text" id="username" name="username" maxlength="18"
                       value="<?php echo htmlspecialchars($seller['username']); ?>"
                       pattern="[A-Za-z][A-Za-z0-9_]{5,17}"
                       title="6-18 characters, starts with a letter"
                       required autocomplete="off">
                <span class="admin-field-hint">6-18 characters, starts with a letter.</span>
            </div>
            <div class="admin-field">
                <label for="email">Email Address <span class="admin-required">*</span></label>
                <input type="email" id="email" name="email" maxlength="100"
                       value="<?php echo htmlspecialchars($seller['email']); ?>" required autocomplete="off">
            </div>
            <div class="admin-field">
                <label for="password"><?php echo $editing ? 'New Password' : 'Password'; ?> <?php echo $editing ? '' : '<span class="admin-required">*</span>'; ?></label>
                <div class="password-field">
                    <input type="password" id="password" name="password" minlength="8"
                           <?php echo $editing ? '' : 'required'; ?> autocomplete="off">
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
                <span class="admin-field-hint">
                    <?php echo $editing
                        ? 'Leave blank to keep the current password. Enter a new password to change it.'
                        : 'At least 8 characters with upper case, lower case, a number, and a symbol.'; ?>
                </span>
            </div>
            <div class="admin-field">
                <label for="confirm_password">Confirm Password <?php echo $editing ? '' : '<span class="admin-required">*</span>'; ?></label>
                <div class="password-field">
                    <input type="password" id="confirm_password" name="confirm_password" minlength="8"
                           <?php echo $editing ? '' : 'required'; ?> autocomplete="off">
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
            </div>
        </div>
    </section>

    <section class="admin-card admin-form-card">
        <div class="admin-form-card-head">
            <h2>Personal Information</h2>
            <p>Name, gender, and birthdate of the seller.</p>
        </div>
        <div class="admin-form-grid admin-form-grid--3">
            <div class="admin-field">
                <label for="first_name">First Name <span class="admin-required">*</span></label>
                <input type="text" id="first_name" name="first_name" maxlength="50"
                       value="<?php echo htmlspecialchars($seller['first_name']); ?>" required autocomplete="off">
            </div>
            <div class="admin-field">
                <label for="middle_name">Middle Name</label>
                <input type="text" id="middle_name" name="middle_name" maxlength="50"
                       value="<?php echo htmlspecialchars($seller['middle_name']); ?>" autocomplete="off">
            </div>
            <div class="admin-field">
                <label for="last_name">Last Name <span class="admin-required">*</span></label>
                <input type="text" id="last_name" name="last_name" maxlength="50"
                       value="<?php echo htmlspecialchars($seller['last_name']); ?>" required autocomplete="off">
            </div>
            <div class="admin-field">
                <label for="name_extension">Name Extension</label>
                <input type="text" id="name_extension" name="name_extension" maxlength="10"
                       value="<?php echo htmlspecialchars($seller['name_extension']); ?>" autocomplete="off">
            </div>
            <div class="admin-field">
                <label for="gender">Gender <span class="admin-required">*</span></label>
                <select id="gender" name="gender" required autocomplete="off">
                    <option value="">Select gender</option>
                    <?php foreach (['Male', 'Female', 'Other'] as $gender): ?>
                        <option value="<?php echo $gender; ?>" <?php echo $seller['gender'] === $gender ? 'selected' : ''; ?>>
                            <?php echo $gender; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="admin-field">
                <label for="birthdate">Birthdate <span class="admin-required">*</span></label>
                <input type="date" id="birthdate" name="birthdate"
                       value="<?php echo htmlspecialchars($seller['birthdate']); ?>" required autocomplete="off">
            </div>
        </div>
    </section>

    <section class="admin-card admin-form-card">
        <div class="admin-form-card-head">
            <h2>Contact &amp; Address</h2>
            <p>Where the seller can be reached.</p>
        </div>
        <div class="admin-form-grid admin-form-grid--3">
            <div class="admin-field">
                <label for="contact_number">Contact Number <span class="admin-required">*</span></label>
                <input type="text" id="contact_number" name="contact_number" maxlength="15"
                       value="<?php echo htmlspecialchars($seller['contact_number']); ?>"
                       placeholder="09171234567" required autocomplete="off">
                <span class="admin-field-hint">Philippine mobile number (09xxxxxxxxx or +639xxxxxxxxx).</span>
            </div>
            <div class="admin-field">
                <label for="purok_street">Purok / Street <span class="admin-required">*</span></label>
                <input type="text" id="purok_street" name="purok_street" maxlength="100"
                       value="<?php echo htmlspecialchars($seller['purok_street']); ?>" required autocomplete="off">
            </div>
            <div class="admin-field">
                <label for="barangay">Barangay <span class="admin-required">*</span></label>
                <input type="text" id="barangay" name="barangay" maxlength="100"
                       value="<?php echo htmlspecialchars($seller['barangay']); ?>" required autocomplete="off">
            </div>
            <div class="admin-field">
                <label for="municipal_city">Municipality / City <span class="admin-required">*</span></label>
                <input type="text" id="municipal_city" name="municipal_city" maxlength="100"
                       value="<?php echo htmlspecialchars($seller['municipal_city']); ?>" required autocomplete="off">
            </div>
            <div class="admin-field">
                <label for="province">Province <span class="admin-required">*</span></label>
                <input type="text" id="province" name="province" maxlength="100"
                       value="<?php echo htmlspecialchars($seller['province']); ?>" required autocomplete="off">
            </div>
            <div class="admin-field">
                <label for="country">Country</label>
                <input type="text" id="country" name="country" maxlength="100"
                       value="<?php echo htmlspecialchars($seller['country']); ?>" autocomplete="off">
            </div>
            <div class="admin-field">
                <label for="zip_code">ZIP Code <span class="admin-required">*</span></label>
                <input type="text" id="zip_code" name="zip_code" maxlength="4"
                       value="<?php echo htmlspecialchars($seller['zip_code']); ?>"
                       pattern="\d{4}" title="4 digits" required autocomplete="off">
            </div>
        </div>
    </section>

    <section class="admin-card admin-form-card">
        <div class="admin-form-card-head">
            <h2>Account Recovery</h2>
            <p>
                Security questions used on the forgot-password page.
                <?php echo $editing ? 'Leave an answer blank to keep the current one.' : ''; ?>
            </p>
        </div>
        <div class="admin-form-grid admin-form-grid--3">
            <?php for ($i = 1; $i <= 3; $i++): ?>
                <div class="admin-field">
                    <label for="auth_question<?php echo $i; ?>">Security Question <?php echo $i; ?> <span class="admin-required">*</span></label>
                    <select id="auth_question<?php echo $i; ?>" name="auth_question<?php echo $i; ?>" required autocomplete="off">
                        <option value="">Select a question</option>
                        <?php foreach ($questions as $question): ?>
                            <option value="<?php echo htmlspecialchars($question); ?>"
                                <?php echo $seller['auth_question' . $i] === $question ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($question); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="admin-field">
                    <label for="auth_answer<?php echo $i; ?>">Answer <?php echo $i; ?> <?php echo $editing ? '' : '<span class="admin-required">*</span>'; ?></label>
                    <input type="text" id="auth_answer<?php echo $i; ?>" name="auth_answer<?php echo $i; ?>" maxlength="255"
                           <?php echo $editing ? '' : 'required'; ?> autocomplete="off"
                           placeholder="<?php echo $editing ? 'Leave blank to keep current answer' : ''; ?>">
                </div>
            <?php endfor; ?>
        </div>
    </section>

    <div class="admin-form-actions">
        <a href="admin_sellers.php" class="btn btn-secondary admin-btn-ghost">Cancel</a>
        <button type="submit" class="btn btn-primary">
            <?php echo $editing ? 'Save Changes' : 'Add Seller'; ?>
        </button>
    </div>
</form>

<script>
    // Password visibility toggles for the seller password fields.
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

<?php include 'includes/admin_footer.php'; ?>
