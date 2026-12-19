CREATE TABLE IF NOT EXISTS investments (
  id char(36) NOT NULL,
  amount decimal(12,2) NOT NULL,
  date date NOT NULL,
  payment_method varchar(50) NOT NULL DEFAULT 'Cash',
  note varchar(255) DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
