USE realstate_db;

-- ---------------------------------------------------------------------------
-- Idempotent seed: administrator account
--
-- The public registration form never creates administrators. This file is safe
-- to run repeatedly: it inserts the admin once and only refreshes the email,
-- role, account type, and verification timestamp on later runs.
-- ---------------------------------------------------------------------------

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS role VARCHAR(20) NOT NULL DEFAULT 'user' AFTER account_type;

ALTER TABLE users
    MODIFY COLUMN account_type ENUM('buyer', 'seller', 'admin') NOT NULL DEFAULT 'buyer';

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
    SELECT 1 FROM users WHERE id_number = 'ADMIN-0001' OR username = 'Admin'
);

UPDATE users
SET email = 'kenjeeabenoja@gmail.com',
    role = 'admin',
    account_type = 'admin',
    email_verified_at = COALESCE(email_verified_at, NOW())
WHERE id_number = 'ADMIN-0001' OR username = 'Admin';

-- Demo property data is seeded by seed.php / seed_properties.php.
