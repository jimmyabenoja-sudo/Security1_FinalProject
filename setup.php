<?php
$host = 'localhost';
$username = 'root';
$password = '';

$admin_config = require __DIR__ . '/config/admin.php';
$admin_email = (string) ($admin_config['email'] ?? 'laarn8@gmail.com');

try {
    $conn = new PDO("mysql:host=$host", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create database
    $conn->exec("CREATE DATABASE IF NOT EXISTS realstate_db");
    $conn->exec("USE realstate_db");

    // Create users table
    $conn->exec("CREATE TABLE IF NOT EXISTS users (
        id_number VARCHAR(20) PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        account_type ENUM('buyer', 'seller', 'admin') NOT NULL DEFAULT 'buyer',
        role VARCHAR(20) NOT NULL DEFAULT 'user',
        password VARCHAR(255) NOT NULL,
        first_name VARCHAR(50) NOT NULL,
        middle_name VARCHAR(50) DEFAULT NULL,
        last_name VARCHAR(50) NOT NULL,
        name_extension VARCHAR(10) DEFAULT NULL,
        birthdate DATE NOT NULL,
        age INT NOT NULL,
        gender ENUM('Male', 'Female', 'Other') NOT NULL,
        email VARCHAR(100) NOT NULL,
        contact_number VARCHAR(255) NOT NULL,
        purok_street VARCHAR(100) NOT NULL,
        barangay VARCHAR(100) NOT NULL,
        municipal_city VARCHAR(100) NOT NULL,
        province VARCHAR(100) NOT NULL,
        country VARCHAR(100) NOT NULL,
        zip_code VARCHAR(10) NOT NULL,
        auth_question1 VARCHAR(255) NOT NULL,
        auth_answer1 VARCHAR(255) NOT NULL,
        auth_question2 VARCHAR(255) NOT NULL,
        auth_answer2 VARCHAR(255) NOT NULL,
        auth_question3 VARCHAR(255) NOT NULL,
        auth_answer3 VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        email_verified_at DATETIME DEFAULT NULL,
        privacy_consent_at DATETIME DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Add the verification column when upgrading an existing installation.
    $columnCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'email_verified_at'");
    if ($columnCheck->rowCount() === 0) {
        $conn->exec("ALTER TABLE users ADD COLUMN email_verified_at DATETIME DEFAULT NULL AFTER created_at");
        $conn->exec("UPDATE users SET email_verified_at = created_at WHERE email_verified_at IS NULL");
    }

    // Record when the account accepted the Privacy Notice.
    $columnCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'privacy_consent_at'");
    if ($columnCheck->rowCount() === 0) {
        $conn->exec("ALTER TABLE users ADD COLUMN privacy_consent_at DATETIME DEFAULT NULL AFTER email_verified_at");
        $conn->exec("UPDATE users SET privacy_consent_at = created_at WHERE privacy_consent_at IS NULL");
    }

    // Administrators are ordinary users with an explicit role. They sign in
    // through the same login.php + OTP flow as buyers and sellers.
    $columnCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
    if ($columnCheck->rowCount() === 0) {
        $conn->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'user' AFTER account_type");
    }

    $conn->exec("ALTER TABLE users MODIFY COLUMN account_type ENUM('buyer', 'seller', 'admin') NOT NULL DEFAULT 'buyer'");

    // contact_number now stores AES-256-GCM ciphertext, which is longer than
    // the original 15-character plaintext column.
    $conn->exec("ALTER TABLE users MODIFY COLUMN contact_number VARCHAR(255) NOT NULL");

    // Seed the administrator directly in the database. Registration never
    // creates an admin account. Username Admin, password @dm1n.
    $admin_stmt = $conn->prepare(
        "INSERT INTO users (
            id_number, username, account_type, role, password,
            first_name, middle_name, last_name, name_extension,
            birthdate, age, gender, email, contact_number,
            purok_street, barangay, municipal_city, province, country, zip_code,
            auth_question1, auth_answer1, auth_question2, auth_answer2,
            auth_question3, auth_answer3, created_at, email_verified_at, privacy_consent_at
        )
        SELECT ?, ?, 'admin', 'admin', ?,
            'System', NULL, 'Administrator', NULL,
            '2000-01-01', 26, 'Other', ?, ?,
            'Admin Office', 'Admin', 'Admin', 'Admin', 'Philippines', '0000',
            'Admin account recovery', ?, 'Admin account recovery', ?,
            'Admin account recovery', ?, NOW(), NOW(), NOW()
        WHERE NOT EXISTS (
            SELECT 1 FROM users WHERE username = 'Admin' OR id_number = 'ADMIN-0001'
        )"
    );
    $admin_stmt->execute([
        'ADMIN-0001',
        'Admin',
        '$2y$10$UUhTpPRRj0zzuy6e4K4L1uPTrrHiWJLK6eqOYvV6N.M78Clvl8un2',
        $admin_email,
        contact_encrypt('00000000000'),
        '$2y$10$C12y3BEnB0Z4lLRJrSQvs.e3jMDdffSamWRh5zN4P2o5p24EcIwNi',
        '$2y$10$C12y3BEnB0Z4lLRJrSQvs.e3jMDdffSamWRh5zN4P2o5p24EcIwNi',
        '$2y$10$C12y3BEnB0Z4lLRJrSQvs.e3jMDdffSamWRh5zN4P2o5p24EcIwNi',
    ]);

    // Create login_attempts table
    $conn->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL,
        consecutive_failures INT DEFAULT 0,
        alerted_tier TINYINT UNSIGNED NOT NULL DEFAULT 0,
        locked_until DATETIME DEFAULT NULL,
        last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_login_attempts_username (username)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Add the alert-tier column when upgrading an existing installation.
    $columnCheck = $conn->query("SHOW COLUMNS FROM login_attempts LIKE 'alerted_tier'");
    if ($columnCheck->rowCount() === 0) {
        $conn->exec("ALTER TABLE login_attempts ADD COLUMN alerted_tier TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER consecutive_failures");
    }

    // Create the activity log used for security alerts.
    $conn->exec("CREATE TABLE IF NOT EXISTS activity_logs (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id VARCHAR(20) DEFAULT NULL,
        username VARCHAR(50) DEFAULT NULL,
        action VARCHAR(64) NOT NULL,
        details TEXT DEFAULT NULL,
        ip_address VARCHAR(45) DEFAULT NULL,
        user_agent VARCHAR(512) DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        INDEX idx_activity_logs_user (user_id),
        INDEX idx_activity_logs_action (action),
        INDEX idx_activity_logs_created (created_at),
        INDEX idx_activity_logs_ip (ip_address),
        INDEX idx_activity_logs_action_created (action, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Blocked addresses enforced by config/db.php.
    $conn->exec("CREATE TABLE IF NOT EXISTS blocked_ips (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        ip_address VARCHAR(45) NOT NULL,
        reason VARCHAR(255) NOT NULL,
        blocked_until DATETIME DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_blocked_ip (ip_address),
        INDEX idx_blocked_ips_until (blocked_until),
        INDEX idx_blocked_ips_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Findings written by security_monitor.php.
    $conn->exec("CREATE TABLE IF NOT EXISTS security_flags (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        flag_type VARCHAR(64) NOT NULL,
        severity ENUM('low', 'medium', 'high', 'critical') NOT NULL DEFAULT 'medium',
        title VARCHAR(255) NOT NULL,
        details TEXT DEFAULT NULL,
        ip_address VARCHAR(45) DEFAULT NULL,
        username VARCHAR(50) DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        INDEX idx_security_flags_created (created_at),
        INDEX idx_security_flags_type (flag_type),
        INDEX idx_security_flags_severity (severity),
        INDEX idx_security_flags_ip (ip_address),
        INDEX idx_security_flags_username (username)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Create OTP table
    $conn->exec("CREATE TABLE IF NOT EXISTS otp_codes (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id VARCHAR(20) NOT NULL,
        purpose ENUM('register', 'login', 'reset') NOT NULL,
        code_hash VARCHAR(255) NOT NULL,
        expires_at DATETIME NOT NULL,
        attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL,
        used_at DATETIME DEFAULT NULL,
        cancelled_at DATETIME DEFAULT NULL,
        PRIMARY KEY (id),
        INDEX idx_otp_user_purpose_created (user_id, purpose, created_at),
        INDEX idx_otp_active (user_id, purpose, used_at, cancelled_at),
        INDEX idx_otp_expires (expires_at),
        CONSTRAINT fk_otp_user
            FOREIGN KEY (user_id) REFERENCES users (id_number)
            ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Create properties table
    $conn->exec("CREATE TABLE IF NOT EXISTS properties (
        id INT AUTO_INCREMENT PRIMARY KEY,
        seller_id VARCHAR(20) NOT NULL,
        seller_name VARCHAR(100) NOT NULL,
        title VARCHAR(150) NOT NULL,
        description TEXT NOT NULL,
        property_type ENUM('house','condo','apartment','villa','lot','commercial') NOT NULL,
        listing_type ENUM('sale','rent') NOT NULL,
        price DECIMAL(12,2) NOT NULL,
        city VARCHAR(100) NOT NULL,
        address VARCHAR(255) NOT NULL,
        beds INT NOT NULL DEFAULT 0,
        baths DECIMAL(3,1) NOT NULL DEFAULT 0,
        area_sqft INT NOT NULL DEFAULT 0,
        status ENUM('available','occupied','sold','unavailable') NOT NULL DEFAULT 'available',
        image VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Create property gallery table
    $conn->exec("CREATE TABLE IF NOT EXISTS property_images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        property_id INT NOT NULL,
        image VARCHAR(255) NOT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_property_images_property (property_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Backfill a gallery row for existing listings that only have a cover image
    $conn->exec("INSERT INTO property_images (property_id, image, sort_order)
        SELECT p.id, p.image, 0 FROM properties p
        WHERE p.image IS NOT NULL AND p.image <> ''
        AND NOT EXISTS (SELECT 1 FROM property_images pi WHERE pi.property_id = p.id)");

    // Create favorites table
    $conn->exec("CREATE TABLE IF NOT EXISTS favorites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        buyer_id VARCHAR(20) NOT NULL,
        property_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_buyer_property (buyer_id, property_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Create messages table
    $conn->exec("CREATE TABLE IF NOT EXISTS messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        property_id INT NOT NULL,
        sender_id VARCHAR(20) NOT NULL,
        recipient_id VARCHAR(20) NOT NULL,
        message TEXT NOT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Create transactions table
    $conn->exec("CREATE TABLE IF NOT EXISTS transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        seller_id VARCHAR(20) NOT NULL,
        property_id INT NOT NULL,
        buyer_id VARCHAR(20) DEFAULT NULL,
        buyer_name VARCHAR(100) DEFAULT NULL,
        amount DECIMAL(12,2) NOT NULL,
        transaction_type ENUM('sale','rent') NOT NULL,
        status ENUM('completed','pending','cancelled') NOT NULL DEFAULT 'completed',
        notes VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_transactions_seller (seller_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Create the per-listing activity record.
    $conn->exec("CREATE TABLE IF NOT EXISTS listing_activity (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        seller_id VARCHAR(20) NOT NULL,
        property_id INT NOT NULL,
        buyer_id VARCHAR(20) DEFAULT NULL,
        event_type ENUM('listed','updated','inquiry','status_changed','transaction') NOT NULL,
        reference_id BIGINT UNSIGNED DEFAULT NULL,
        old_status VARCHAR(20) DEFAULT NULL,
        new_status VARCHAR(20) DEFAULT NULL,
        details VARCHAR(500) DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_listing_activity_ref (event_type, reference_id),
        INDEX idx_listing_activity_seller (seller_id),
        INDEX idx_listing_activity_property (property_id),
        INDEX idx_listing_activity_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    include __DIR__ . '/seed_properties.php';

    echo "<h1>Setup Complete!</h1>";
    echo "<p>Database and tables created successfully.</p>";
    echo "<p><a href='home.php'>Go to Home Page</a></p>";

} catch (PDOException $e) {
    echo "<h1>Error</h1>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>
