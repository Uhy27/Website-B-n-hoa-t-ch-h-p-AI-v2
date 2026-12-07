-- Bloomora Login Rate Limiting Table
CREATE TABLE IF NOT EXISTS `login_rate_limits` (
    `rate_key` VARCHAR(128) NOT NULL PRIMARY KEY,
    `attempts` INT NOT NULL DEFAULT 0,
    `first_attempt_at` DATETIME NOT NULL,
    `locked_until` DATETIME NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_login_rl_locked_until` (`locked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
