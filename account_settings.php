<?php
$page_title = 'Account Settings';
$container_class = 'wide-container';
include 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$member_id = $_SESSION['user_id'];
$is_buyer = (($_SESSION['account_type'] ?? '') === 'buyer');
$dashboard = $is_buyer ? 'buyer_dashboard.php' : 'seller_dashboard.php';

$stmt = $conn->prepare('SELECT * FROM users WHERE id_number = ?');
$stmt->execute([$member_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: logout.php');
    exit();
}

$gender_options = ['Male', 'Female', 'Other'];

include 'includes/header.php';
?>

<div class="dashboard-welcome">
    <div class="welcome-info">
        <div class="portal-tag" style="background: rgba(37,99,235,0.25); color: #93c5fd; margin-bottom: 8px;">
            <span class="badge-dot" style="margin-right: 4px;"></span> <?php echo $is_buyer ? 'Buyer Account' : 'Seller Account'; ?>
        </div>
        <h1>Account <span>Settings</span></h1>
        <p>Update your personal information, contact details, and address.</p>
    </div>
    <div class="welcome-actions">
        <a href="<?php echo $dashboard; ?>" class="btn btn-secondary" style="font-size: 13.5px; padding: 9px 18px;">
            Back to <?php echo $is_buyer ? 'Home' : 'Dashboard'; ?>
        </a>
        <a href="change_password.php" class="btn btn-primary" style="font-size: 13.5px; padding: 9px 18px;">
            Change Password
        </a>
    </div>
</div>

<div class="settings-layout">
    <!-- Profile summary -->
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; box-shadow: var(--shadow-sm);">
        <div style="width: 72px; height: 72px; border-radius: 50%; background: linear-gradient(135deg, #1e40af, #2563eb); color: #ffffff; display: flex; align-items: center; justify-content: center; font-family: var(--font-heading); font-size: 28px; font-weight: 800; margin-bottom: 14px;">
            <?php echo htmlspecialchars(strtoupper(substr($user['first_name'], 0, 1))); ?>
        </div>
        <div style="font-family: var(--font-heading); font-size: 18px; font-weight: 700; color: #0b1527;">
            <?php
            echo htmlspecialchars(trim(
                $user['first_name'] . ' ' . ($user['middle_name'] !== '' ? $user['middle_name'] . ' ' : '') . $user['last_name'] . ($user['name_extension'] ? ' ' . $user['name_extension'] : '')
            ));
            ?>
        </div>
        <div style="font-size: 13px; color: #64748b; margin-top: 2px;">@<?php echo htmlspecialchars($user['username']); ?></div>

        <div style="border-top: 1px solid #e2e8f0; margin-top: 18px; padding-top: 14px; font-size: 13px; color: #475569; line-height: 2;">
            <div><strong>Member ID:</strong> <?php echo htmlspecialchars($user['id_number']); ?></div>
            <div><strong>Account:</strong> <?php echo htmlspecialchars(ucfirst($user['account_type'])); ?></div>
            <div><strong>Age:</strong> <?php echo (int) $user['age']; ?></div>
            <div><strong>Member since:</strong> <?php echo date('M Y', strtotime($user['created_at'])); ?></div>
        </div>
    </div>

    <!-- Edit form -->
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 26px 28px; box-shadow: var(--shadow-sm);">
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error" role="alert" style="margin-bottom: 16px;">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span><?php echo htmlspecialchars($_GET['error']); ?></span>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success" role="alert" style="margin-bottom: 16px;">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <span><?php echo htmlspecialchars($_GET['success']); ?></span>
            </div>
        <?php endif; ?>

        <form action="account_settings_process.php" method="POST" autocomplete="off">
            <div class="section-title">Account</div>
            <div class="form-row">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" readonly style="background: #f1f5f9; color: #64748b; cursor: not-allowed;" autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="account_type">Account Type</label>
                    <input type="text" id="account_type" value="<?php echo htmlspecialchars(ucfirst($user['account_type'])); ?>" readonly style="background: #f1f5f9; color: #64748b; cursor: not-allowed;" autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="id_number">Member ID</label>
                    <input type="text" id="id_number" value="<?php echo htmlspecialchars($user['id_number']); ?>" readonly style="background: #f1f5f9; color: #64748b; cursor: not-allowed;" autocomplete="off">
                </div>
            </div>

            <div class="section-title">Personal Information</div>
            <div class="form-row">
                <div class="form-group">
                    <label for="first_name">First Name</label>
                    <input type="text" id="first_name" name="first_name" maxlength="50" value="<?php echo htmlspecialchars($user['first_name']); ?>" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="middle_name">Middle Name</label>
                    <input type="text" id="middle_name" name="middle_name" maxlength="50" value="<?php echo htmlspecialchars($user['middle_name']); ?>" autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="last_name">Last Name</label>
                    <input type="text" id="last_name" name="last_name" maxlength="50" value="<?php echo htmlspecialchars($user['last_name']); ?>" required autocomplete="off">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="name_extension">Name Extension</label>
                    <input type="text" id="name_extension" name="name_extension" maxlength="10" value="<?php echo htmlspecialchars($user['name_extension']); ?>" placeholder="Jr., Sr., III" autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="gender">Gender</label>
                    <select id="gender" name="gender" required>
                        <?php foreach ($gender_options as $g): ?>
                            <option value="<?php echo $g; ?>" <?php echo $user['gender'] === $g ? 'selected' : ''; ?>><?php echo $g; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="birthdate">Birthdate</label>
                    <input type="date" id="birthdate" name="birthdate" value="<?php echo htmlspecialchars($user['birthdate']); ?>" required autocomplete="off">
                </div>
            </div>

            <div class="section-title">Contact Details</div>
            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" maxlength="100" value="<?php echo htmlspecialchars($user['email']); ?>" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="contact_number">Contact Number</label>
                    <input type="text" id="contact_number" name="contact_number" maxlength="15" value="<?php echo htmlspecialchars(contact_decrypt($user['contact_number'])); ?>" required autocomplete="off">
                </div>
            </div>

            <div class="section-title">Address</div>
            <div class="form-row">
                <div class="form-group">
                    <label for="purok_street">Purok / Street</label>
                    <input type="text" id="purok_street" name="purok_street" maxlength="100" value="<?php echo htmlspecialchars($user['purok_street']); ?>" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="barangay">Barangay</label>
                    <input type="text" id="barangay" name="barangay" maxlength="100" value="<?php echo htmlspecialchars($user['barangay']); ?>" required autocomplete="off">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="municipal_city">Municipal / City</label>
                    <input type="text" id="municipal_city" name="municipal_city" maxlength="100" value="<?php echo htmlspecialchars($user['municipal_city']); ?>" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="province">Province</label>
                    <input type="text" id="province" name="province" maxlength="100" value="<?php echo htmlspecialchars($user['province']); ?>" required autocomplete="off">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="country">Country</label>
                    <input type="text" id="country" name="country" maxlength="100" value="<?php echo htmlspecialchars($user['country']); ?>" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="zip_code">ZIP Code</label>
                    <input type="text" id="zip_code" name="zip_code" maxlength="4" value="<?php echo htmlspecialchars($user['zip_code']); ?>" required autocomplete="off">
                </div>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 8px;">
                <button type="submit" class="btn btn-primary" style="padding: 10px 28px;">Save Changes</button>
                <a href="<?php echo $dashboard; ?>" class="btn" style="padding: 10px 24px; background: #e2e8f0; color: #334155;">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
