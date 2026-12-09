-- Public product-catalog landing page + its own admin login, separate from the
-- internal ERP. No demo/sample content is seeded here - only the structural
-- singleton settings row every fresh install needs (same idea as the `settings`
-- table above), left blank for the shop owner to fill in from the admin panel.

CREATE TABLE IF NOT EXISTS catalog_admins (
  id CHAR(36) PRIMARY KEY,
  email VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS catalog_settings (
  id INT PRIMARY KEY DEFAULT 1,
  shop_name VARCHAR(255) NOT NULL DEFAULT '',
  tagline VARCHAR(255) NOT NULL DEFAULT '',
  hero_heading VARCHAR(255) NOT NULL DEFAULT '',
  hero_subheading VARCHAR(255) NOT NULL DEFAULT '',
  about_text TEXT NOT NULL,
  hero_image_path VARCHAR(255),
  logo_path VARCHAR(255),
  phone VARCHAR(50) NOT NULL DEFAULT '',
  whatsapp VARCHAR(50) NOT NULL DEFAULT '',
  email VARCHAR(255) NOT NULL DEFAULT '',
  address VARCHAR(255) NOT NULL DEFAULT '',
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_catalog_settings_id CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO catalog_settings (id, about_text) VALUES (1, '');

CREATE TABLE IF NOT EXISTS catalog_sections (
  id CHAR(36) PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  subtitle VARCHAR(255),
  sort_order INT NOT NULL DEFAULT 0,
  visible TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS catalog_products (
  id CHAR(36) PRIMARY KEY,
  section_id CHAR(36) NULL,
  name VARCHAR(255) NOT NULL,
  description TEXT,
  price DECIMAL(12,2),
  image_path VARCHAR(255),
  in_stock TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  visible TINYINT(1) NOT NULL DEFAULT 1,
  on_sale TINYINT(1) NOT NULL DEFAULT 0,
  sale_price DECIMAL(12,2),
  tag VARCHAR(50),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_catalog_products_section FOREIGN KEY (section_id) REFERENCES catalog_sections(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
