USE realstate_db;

-- ---------------------------------------------------------------------------
-- Security monitoring tables
--
-- Administrator accounts now live in users.role = 'admin'. Run
-- sql/admin_migration.sql before this file on an existing installation.
-- ---------------------------------------------------------------------------

-- ---------------------------------------------------------------------------
-- Append-only security activity log indexes
-- ---------------------------------------------------------------------------

SET @ip_index_exists = (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'activity_logs'
      AND INDEX_NAME = 'idx_activity_logs_ip'
);
SET @ip_index_sql = IF(
    @ip_index_exists = 0,
    'ALTER TABLE activity_logs ADD INDEX idx_activity_logs_ip (ip_address)',
    'SELECT 1'
);
PREPARE ip_index_stmt FROM @ip_index_sql;
EXECUTE ip_index_stmt;
DEALLOCATE PREPARE ip_index_stmt;

SET @action_index_exists = (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'activity_logs'
      AND INDEX_NAME = 'idx_activity_logs_action_created'
);
SET @action_index_sql = IF(
    @action_index_exists = 0,
    'ALTER TABLE activity_logs ADD INDEX idx_activity_logs_action_created (action, created_at)',
    'SELECT 1'
);
PREPARE action_index_stmt FROM @action_index_sql;
EXECUTE action_index_stmt;
DEALLOCATE PREPARE action_index_stmt;

-- ---------------------------------------------------------------------------
-- Blocked IP addresses
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS blocked_ips (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ip_address VARCHAR(45) NOT NULL,
    reason VARCHAR(255) NOT NULL,
    blocked_until DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_blocked_ip (ip_address),
    INDEX idx_blocked_ips_until (blocked_until),
    INDEX idx_blocked_ips_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Security findings produced by security_monitor.php
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS security_flags (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
