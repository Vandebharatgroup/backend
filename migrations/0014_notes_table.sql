CREATE TABLE IF NOT EXISTS notes (
  id char(36) NOT NULL,
  title varchar(255) NOT NULL,
  items text NOT NULL,
  created_at datetime NOT NULL DEFAULT current_timestamp(),
  updated_at datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
