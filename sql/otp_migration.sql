USE realstate_db;

-- Existing accounts are treated as already verified. New accounts start NULL
-- and can only log in after completing the registration OTP step.
ALTER TABLE users
    ADD COLUMN email_verified_at DATETIME NULL DEFAULT NULL AFTER created_at;

UPDATE users
SET email_verified_at = created_at
WHERE email_verified_at IS NULL;

CREATE TABLE IF NOT EXISTS otp_codes (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id VARCHAR(20) NOT NULL,
    purpose ENUM('register', 'login', 'reset') NOT NULL,
    code_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    used_at DATETIME NULL DEFAULT NULL,
    cancelled_at DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (id),
    INDEX idx_otp_user_purpose_created (user_id, purpose, created_at),
    INDEX idx_otp_active (user_id, purpose, used_at, cancelled_at),
    INDEX idx_otp_expires (expires_at),
    CONSTRAINT fk_otp_user
        FOREIGN KEY (user_id) REFERENCES users (id_number)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
