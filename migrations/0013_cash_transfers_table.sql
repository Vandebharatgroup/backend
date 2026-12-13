CREATE TABLE IF NOT EXISTS cash_transfers (
  id char(36) NOT NULL,
  from_method varchar(50) NOT NULL,
  to_method varchar(50) NOT NULL,
  amount decimal(12,2) NOT NULL,
  date date NOT NULL,
  note varchar(255) DEFAULT NULL,
  payment_id char(36) NOT NULL,
  created_at datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
