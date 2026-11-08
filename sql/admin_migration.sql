USE realstate_db;

-- ---------------------------------------------------------------------------
-- Administrators use the same account table and login flow as buyers/sellers.
-- The separate `admins` portal table is retired; it is left in place on
-- existing installations so no historical data is destroyed.
-- ---------------------------------------------------------------------------

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS role VARCHAR(20) NOT NULL DEFAULT 'user' AFTER account_type;

ALTER TABLE users
    MODIFY COLUMN account_type ENUM('buyer', 'seller', 'admin') NOT NULL DEFAULT 'buyer';

-- Default administrator: username Admin, password @dm1n.
-- Administrators still complete the normal email OTP step after the password,
-- so replace the placeholder email with a real mailbox, or run setup.php /
-- reset_db.php with config/admin.local.php configured.
INSERT INTO users (
    id_number, username, account_type, role, password,
    first_name, middle_name, last_name, name_extension,
    birthdate, age, gender, email, contact_number,
    purok_street, barangay, municipal_city, province, country, zip_code,
    auth_question1, auth_answer1, auth_question2, auth_answer2,
    auth_question3, auth_answer3, created_at, email_verified_at
)
SELECT
    'ADMIN-0001', 'Admin', 'admin', 'admin',
    '$2y$10$UUhTpPRRj0zzuy6e4K4L1uPTrrHiWJLK6eqOYvV6N.M78Clvl8un2',
    'System', NULL, 'Administrator', NULL,
    '2000-01-01', 26, 'Other', 'kenjeeabenoja@gmail.com', '00000000000',
    'Admin Office', 'Admin', 'Admin', 'Admin', 'Philippines', '0000',
    'Admin account recovery', '$2y$10$C12y3BEnB0Z4lLRJrSQvs.e3jMDdffSamWRh5zN4P2o5p24EcIwNi',
    'Admin account recovery', '$2y$10$C12y3BEnB0Z4lLRJrSQvs.e3jMDdffSamWRh5zN4P2o5p24EcIwNi',
    'Admin account recovery', '$2y$10$C12y3BEnB0Z4lLRJrSQvs.e3jMDdffSamWRh5zN4P2o5p24EcIwNi',
    NOW(), NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM users WHERE username = 'Admin' OR id_number = 'ADMIN-0001'
);
