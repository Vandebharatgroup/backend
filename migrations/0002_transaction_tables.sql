-- ---------- purchases ----------
CREATE TABLE IF NOT EXISTS purchases (
  id CHAR(36) PRIMARY KEY,
  invoice_no VARCHAR(50) NOT NULL UNIQUE,
  supplier_id CHAR(36) NOT NULL,
  date DATE NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  gst DECIMAL(12,2) NOT NULL DEFAULT 0,
  shipping DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0,
  remaining DECIMAL(12,2) NOT NULL DEFAULT 0,
  payment_method VARCHAR(50) NOT NULL DEFAULT 'Cash',
  status VARCHAR(20) NOT NULL DEFAULT 'confirmed',
  notes TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_purchases_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS purchase_items (
  id CHAR(36) PRIMARY KEY,
  purchase_id CHAR(36) NOT NULL,
  product_id CHAR(36) NOT NULL,
  product_name VARCHAR(255) NOT NULL,
  qty DECIMAL(12,2) NOT NULL,
  rate DECIMAL(12,2) NOT NULL,
  gst_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_purchase_items_purchase FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
  CONSTRAINT fk_purchase_items_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- sales ----------
CREATE TABLE IF NOT EXISTS sales (
  id CHAR(36) PRIMARY KEY,
  invoice_no VARCHAR(50) NOT NULL UNIQUE,
  customer_id CHAR(36) NOT NULL,
  date DATE NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  gst DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0,
  remaining DECIMAL(12,2) NOT NULL DEFAULT 0,
  payment_method VARCHAR(50) NOT NULL DEFAULT 'Cash',
  sale_type VARCHAR(20) NOT NULL DEFAULT 'retail',
  status VARCHAR(20) NOT NULL DEFAULT 'completed',
  notes TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_sales_status CHECK (status IN ('completed','return')),
  CONSTRAINT fk_sales_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sale_items (
  id CHAR(36) PRIMARY KEY,
  sale_id CHAR(36) NOT NULL,
  product_id CHAR(36) NOT NULL,
  product_name VARCHAR(255) NOT NULL,
  qty DECIMAL(12,2) NOT NULL,
  rate DECIMAL(12,2) NOT NULL,
  gst_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
  cost_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  imei VARCHAR(100),
  CONSTRAINT fk_sale_items_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
  CONSTRAINT fk_sale_items_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- repairs ----------
CREATE TABLE IF NOT EXISTS repairs (
  id CHAR(36) PRIMARY KEY,
  repair_no VARCHAR(50) NOT NULL UNIQUE,
  customer_id CHAR(36) NOT NULL,
  customer_name VARCHAR(255),
  phone VARCHAR(50),
  email VARCHAR(255),
  brand VARCHAR(255),
  model VARCHAR(255),
  imei VARCHAR(100),
  color VARCHAR(100),
  device_condition VARCHAR(255),
  reported_problem TEXT,
  physical_damage TEXT,
  accessories_received TEXT,
  estimated_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  final_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  service_charge DECIMAL(12,2) NOT NULL DEFAULT 0,
  advance_payment DECIMAL(12,2) NOT NULL DEFAULT 0,
  remaining_payment DECIMAL(12,2) NOT NULL DEFAULT 0,
  assigned_technician VARCHAR(255),
  received_date DATE NOT NULL DEFAULT (CURRENT_DATE),
  expected_delivery_date DATE,
  actual_delivery_date DATE,
  status VARCHAR(30) NOT NULL DEFAULT 'Received',
  notes TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_repairs_status CHECK (status IN ('Received','Diagnosing','Waiting for Parts','Repairing','Ready for Delivery','Delivered','Cancelled')),
  CONSTRAINT fk_repairs_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS repair_status_history (
  id CHAR(36) PRIMARY KEY,
  repair_id CHAR(36) NOT NULL,
  status VARCHAR(30) NOT NULL,
  date DATE NOT NULL DEFAULT (CURRENT_DATE),
  CONSTRAINT fk_repair_status_history_repair FOREIGN KEY (repair_id) REFERENCES repairs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS repair_parts (
  id CHAR(36) PRIMARY KEY,
  repair_id CHAR(36) NOT NULL,
  product_id CHAR(36) NOT NULL,
  name VARCHAR(255) NOT NULL,
  qty DECIMAL(12,2) NOT NULL,
  cost DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_repair_parts_repair FOREIGN KEY (repair_id) REFERENCES repairs(id) ON DELETE CASCADE,
  CONSTRAINT fk_repair_parts_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- expenses / other income ----------
CREATE TABLE IF NOT EXISTS expenses (
  id CHAR(36) PRIMARY KEY,
  exp_no VARCHAR(50),
  name VARCHAR(255) NOT NULL,
  category VARCHAR(100) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  date DATE NOT NULL,
  payment_method VARCHAR(50) NOT NULL DEFAULT 'Cash',
  paid_from VARCHAR(255),
  description TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS other_income (
  id CHAR(36) PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  category VARCHAR(100) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  date DATE NOT NULL,
  payment_method VARCHAR(50) NOT NULL DEFAULT 'Cash',
  description TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- cash/bank, payments, accounting ledger ----------
CREATE TABLE IF NOT EXISTS cash_bank_accounts (
  id CHAR(36) PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  type VARCHAR(10) NOT NULL,
  balance DECIMAL(12,2) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_cash_bank_accounts_type CHECK (type IN ('cash','bank','upi'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payments (
  id CHAR(36) PRIMARY KEY,
  type VARCHAR(20) NOT NULL,
  party_type VARCHAR(20) NOT NULL,
  party_id CHAR(36) NOT NULL,
  party_name VARCHAR(255),
  amount DECIMAL(12,2) NOT NULL,
  method VARCHAR(50) NOT NULL DEFAULT 'Cash',
  date DATE NOT NULL,
  ref_type VARCHAR(30),
  ref_id CHAR(36),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_payments_type CHECK (type IN ('payment_in','payment_out')),
  CONSTRAINT chk_payments_party_type CHECK (party_type IN ('customer','supplier'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ledger_entries (
  id CHAR(36) PRIMARY KEY,
  date DATE NOT NULL,
  type VARCHAR(30) NOT NULL,
  ref_id CHAR(36),
  debit_account VARCHAR(100),
  credit_account VARCHAR(100),
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  note TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- estimates / quotations ----------
CREATE TABLE IF NOT EXISTS estimates (
  id CHAR(36) PRIMARY KEY,
  estimate_no VARCHAR(50) NOT NULL UNIQUE,
  customer_id CHAR(36) NOT NULL,
  customer_name VARCHAR(255),
  date DATE NOT NULL,
  valid_till DATE,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  gst DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  notes TEXT,
  converted_sale_id CHAR(36),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_estimates_status CHECK (status IN ('pending','accepted','rejected','expired','converted')),
  CONSTRAINT fk_estimates_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_estimates_sale FOREIGN KEY (converted_sale_id) REFERENCES sales(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS estimate_items (
  id CHAR(36) PRIMARY KEY,
  estimate_id CHAR(36) NOT NULL,
  product_id CHAR(36) NOT NULL,
  product_name VARCHAR(255) NOT NULL,
  qty DECIMAL(12,2) NOT NULL,
  rate DECIMAL(12,2) NOT NULL,
  gst_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_estimate_items_estimate FOREIGN KEY (estimate_id) REFERENCES estimates(id) ON DELETE CASCADE,
  CONSTRAINT fk_estimate_items_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- sales orders ----------
CREATE TABLE IF NOT EXISTS sales_orders (
  id CHAR(36) PRIMARY KEY,
  order_no VARCHAR(50) NOT NULL UNIQUE,
  customer_id CHAR(36) NOT NULL,
  customer_name VARCHAR(255),
  date DATE NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  gst DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  status VARCHAR(20) NOT NULL DEFAULT 'open',
  notes TEXT,
  converted_sale_id CHAR(36),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_sales_orders_status CHECK (status IN ('open','converted')),
  CONSTRAINT fk_sales_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_sales_orders_sale FOREIGN KEY (converted_sale_id) REFERENCES sales(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sales_order_items (
  id CHAR(36) PRIMARY KEY,
  sales_order_id CHAR(36) NOT NULL,
  product_id CHAR(36) NOT NULL,
  product_name VARCHAR(255) NOT NULL,
  qty DECIMAL(12,2) NOT NULL,
  rate DECIMAL(12,2) NOT NULL,
  gst_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_sales_order_items_order FOREIGN KEY (sales_order_id) REFERENCES sales_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_sales_order_items_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- delivery challans ----------
CREATE TABLE IF NOT EXISTS delivery_challans (
  id CHAR(36) PRIMARY KEY,
  challan_no VARCHAR(50) NOT NULL UNIQUE,
  sale_id CHAR(36) NOT NULL,
  vehicle_no VARCHAR(50),
  notes TEXT,
  date DATE NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_delivery_challans_sale FOREIGN KEY (sale_id) REFERENCES sales(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- email ----------
CREATE TABLE IF NOT EXISTS email_templates (
  id CHAR(36) PRIMARY KEY,
  event VARCHAR(100) NOT NULL,
  subject VARCHAR(255),
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS email_logs (
  id CHAR(36) PRIMARY KEY,
  event VARCHAR(100),
  recipient VARCHAR(255),
  subject VARCHAR(255),
  content TEXT,
  related_id CHAR(36),
  sent_date DATE NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'failed',
  failure_reason TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- settings & counters ----------
CREATE TABLE IF NOT EXISTS settings (
  id INT PRIMARY KEY DEFAULT 1,
  business_name VARCHAR(255) NOT NULL DEFAULT 'My Mobile Shop',
  address TEXT,
  phone VARCHAR(50),
  email VARCHAR(255),
  gstin VARCHAR(50),
  currency VARCHAR(10) NOT NULL DEFAULT 'INR',
  timezone VARCHAR(50) NOT NULL DEFAULT 'Asia/Kolkata',
  invoice_prefix VARCHAR(20) NOT NULL DEFAULT 'INV',
  financial_year_start VARCHAR(5) NOT NULL DEFAULT '04-01',
  date_format VARCHAR(20) NOT NULL DEFAULT 'DD/MM/YYYY',
  theme VARCHAR(20) NOT NULL DEFAULT 'light',
  CONSTRAINT chk_settings_id CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO settings (id) VALUES (1);

CREATE TABLE IF NOT EXISTS counters (
  `key` VARCHAR(50) PRIMARY KEY,
  next_value INT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO counters (`key`, next_value) VALUES
  ('invoice', 1001), ('purchase', 501), ('repair', 2001),
  ('estimate', 1), ('sales_order', 1), ('challan', 1);
