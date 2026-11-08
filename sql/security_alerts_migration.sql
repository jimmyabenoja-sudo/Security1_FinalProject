USE realstate_db;

-- Run this once on an existing installation. Fresh installations already get
-- these objects from setup.php, reset_db.php, or sql/database.sql.

ALTER TABLE login_attempts
    ADD COLUMN alerted_tier TINYINT UNSIGNED NOT NULL DEFAULT 0
    AFTER consecutive_failures;

CREATE TABLE IF NOT EXISTS activity_logs (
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
    INDEX idx_activity_logs_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
