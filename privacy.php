<?php
$page_title = 'Privacy Notice';
$container_class = 'wide-container';
include 'config/db.php';
include 'includes/header.php';
?>

<div class="section-headline" style="text-align: left;">
    <span class="badge-pill">Privacy</span>
    <h2>Privacy Notice</h2>
    <p>This notice explains what information we collect, why we collect it, and how we protect it.</p>
</div>

<div class="privacy-page-card">
    <p><strong>Last updated:</strong> October 31, 2026</p>

    <h2>1. Information We Collect</h2>
    <p>When you create an account or use the platform, we may collect the following information:</p>
    <ul>
        <li>Account details such as your username, account type, password, and security questions and answers.</li>
        <li>Personal details such as your full name, birthdate, age, gender, email address, and Philippine mobile number.</li>
        <li>Address details such as your purok or street, barangay, municipality or city, province, country, and ZIP code.</li>
        <li>Activity on the platform, including property listings, favorites, messages, and transaction records.</li>
        <li>One-time verification code records, including the code hash, purpose, expiry time, attempt count, and send time.</li>
    </ul>

    <h2>2. How We Use Your Information</h2>
    <p>We use your information to:</p>
    <ul>
        <li>Create and manage your account and verify your identity.</li>
        <li>Send one-time codes to verify your email address, sign in, and confirm password resets.</li>
        <li>Allow buyers and sellers to communicate about property listings.</li>
        <li>Process favorites, inquiries, and transaction records.</li>
        <li>Protect the platform, prevent misuse, and comply with applicable legal requirements.</li>
    </ul>

    <h2>3. How We Protect Your Information</h2>
    <p>Passwords, security answers, and one-time codes are stored as secure hashes. Access to personal information is limited to authorized personnel who need it to operate and maintain the platform. We use reasonable technical and organizational measures to protect your data, but no system can guarantee absolute security.</p>

    <h2>4. Sharing of Information</h2>
    <p>We do not sell your personal information. Information may be shared only when necessary to facilitate a property transaction, when you ask us to share it, or when required by law.</p>

    <h2>5. Retention of Information</h2>
    <p>We retain personal information for as long as your account remains active or as needed to provide the service, resolve disputes, and meet legal obligations. You may request deletion of your account and personal information, subject to applicable legal requirements.</p>

    <h2>6. Your Rights</h2>
    <p>You may request access to, correction of, or deletion of your personal information. You may also withdraw your consent to processing, subject to legal and contractual limitations. To make a request, contact the site administrator.</p>

    <h2>7. Cookies and Sessions</h2>
    <p>The platform uses session cookies to keep you logged in and to protect your account. These cookies are necessary for the service to function and are not used for advertising.</p>

    <h2>8. Your Consent</h2>
    <p>By clicking &ldquo;I Agree&rdquo; in the privacy consent banner during registration, you confirm that you have read and agree to this Privacy Notice and to the collection and use of your information as described here.</p>

    <h2>9. Contact</h2>
    <p>For privacy questions or requests, please contact the site administrator through the contact details provided on the website.</p>
</div>

<div style="text-align: center; margin-top: 20px;">
    <a href="register.php" class="btn btn-primary">Back to Registration</a>
</div>

<?php include 'includes/footer.php'; ?>
