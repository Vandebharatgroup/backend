-- Backs the PHP login rate limiter (no shared in-memory store across requests
-- the way the original's express-rate-limit middleware had, so failed attempts
-- are tracked here instead).
CREATE TABLE IF NOT EXISTS catalog_login_attempts (
  id CHAR(36) PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_catalog_login_attempts_ip_time ON catalog_login_attempts(ip, attempted_at);
