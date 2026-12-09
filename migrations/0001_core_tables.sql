CREATE TABLE IF NOT EXISTS categories (
  id CHAR(36) PRIMARY KEY,
  name VARCHAR(255) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS suppliers (
  id CHAR(36) PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  contact_person VARCHAR(255),
  phone VARCHAR(50),
  alt_phone VARCHAR(50),
  email VARCHAR(255),
  gstin VARCHAR(50),
  address TEXT,
  opening_balance DECIMAL(12,2) NOT NULL DEFAULT 0,
  payment_terms VARCHAR(255),
  notes TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customers (
  id CHAR(36) PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  phone VARCHAR(50),
  alt_phone VARCHAR(50),
  email VARCHAR(255),
  gstin VARCHAR(50),
  billing_address TEXT,
  shipping_address TEXT,
  city VARCHAR(255),
  state VARCHAR(255),
  pin_code VARCHAR(20),
  group_name VARCHAR(100) NOT NULL DEFAULT 'Retail',
  credit_limit DECIMAL(12,2) NOT NULL DEFAULT 0,
  opening_balance DECIMAL(12,2) NOT NULL DEFAULT 0,
  notes TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS products (
  id CHAR(36) PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  category_id CHAR(36) NULL,
  brand VARCHAR(255),
  model_number VARCHAR(255),
  sku VARCHAR(255),
  barcode VARCHAR(255),
  description TEXT,
  purchase_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  selling_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  wholesale_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  min_selling_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  mrp DECIMAL(12,2) NOT NULL DEFAULT 0,
  gst_rate DECIMAL(5,2) NOT NULL DEFAULT 18,
  hsn_code VARCHAR(50),
  opening_stock DECIMAL(12,2) NOT NULL DEFAULT 0,
  current_stock DECIMAL(12,2) NOT NULL DEFAULT 0,
  min_stock_alert DECIMAL(12,2) NOT NULL DEFAULT 0,
  warranty_months INT NOT NULL DEFAULT 0,
  `condition` VARCHAR(20) NOT NULL DEFAULT 'New',
  supplier_id CHAR(36) NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  is_phone TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_products_condition CHECK (`condition` IN ('New','Used','Refurbished','Damaged')),
  CONSTRAINT chk_products_stock CHECK (current_stock >= 0),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  CONSTRAINT fk_products_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_supplier ON products(supplier_id);

-- individual IMEI/serial tracking for phones, enforced unique across the whole shop
CREATE TABLE IF NOT EXISTS product_imeis (
  id CHAR(36) PRIMARY KEY,
  product_id CHAR(36) NOT NULL,
  imei VARCHAR(100) NOT NULL UNIQUE,
  status VARCHAR(20) NOT NULL DEFAULT 'available',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_product_imeis_status CHECK (status IN ('available','reserved','sold','returned','damaged','under_repair')),
  CONSTRAINT fk_product_imeis_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE INDEX idx_product_imeis_product ON product_imeis(product_id);
