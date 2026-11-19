-- Brings login_attempts in line with the live table and AuthService:
-- both timestamps are DATETIME NOT NULL (the code writes SQL datetimes, never
-- NULL or epoch ints) and (email, ip_address) is unique so the
-- ON DUPLICATE KEY UPDATE in AuthService::registerFailure() actually fires.
--
-- For tables created by an older copy of this file, prefer:
--   ALTER TABLE login_attempts
--     MODIFY first_attempt_at DATETIME NOT NULL,
--     MODIFY last_attempt_at DATETIME NOT NULL;
-- (CREATE IF NOT EXISTS below is a no-op if the table already exists.)

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempts INT NOT NULL DEFAULT 0,
    first_attempt_at DATETIME NOT NULL,
    last_attempt_at DATETIME NOT NULL,
    UNIQUE KEY unique_email_ip (email, ip_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
