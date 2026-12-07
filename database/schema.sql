-- Dakaste Autoparts - shared customer and owner portal database
-- Import this file into MySQL/MariaDB before using either portal.

CREATE DATABASE IF NOT EXISTS speedparts_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE speedparts_db;

CREATE TABLE IF NOT EXISTS users (
    user_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    phone         VARCHAR(20) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    account_type  ENUM('B2C', 'B2B') NOT NULL DEFAULT 'B2C',
    is_trade_approved TINYINT(1) NOT NULL DEFAULT 0,
    role          ENUM('customer', 'admin', 'superadmin') NOT NULL DEFAULT 'customer',
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    company_name  VARCHAR(150) NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role_active (role, is_active)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_resets (
    reset_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    token       VARCHAR(64) NOT NULL UNIQUE,
    expires_at  DATETIME NOT NULL,
    used        TINYINT(1) NOT NULL DEFAULT 0,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_password_resets_user_created (user_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    product_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sku                VARCHAR(50) NOT NULL UNIQUE,
    name               VARCHAR(200) NOT NULL,
    description        TEXT NOT NULL,
    category           VARCHAR(100) NOT NULL,
    vehicle_types      VARCHAR(255) NOT NULL DEFAULT '',
    compatible_makes  VARCHAR(255) NOT NULL DEFAULT '',
    compatible_models VARCHAR(255) NOT NULL DEFAULT '',
    compatible_engines VARCHAR(255) NOT NULL DEFAULT '',
    compatible_years   VARCHAR(100) NOT NULL DEFAULT '',
    price_retail       DECIMAL(10,2) NOT NULL,
    price_wholesale    DECIMAL(10,2) NOT NULL,
    stock_qty          INT UNSIGNED NOT NULL DEFAULT 0,
    image_url          VARCHAR(500) NOT NULL DEFAULT 'frontend/images/placeholder.svg',
    is_active          TINYINT(1) NOT NULL DEFAULT 1,
    created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_products_category (category),
    INDEX idx_products_active (is_active),
    INDEX idx_products_name (name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    order_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_ref      VARCHAR(40) NOT NULL UNIQUE,
    user_id        INT UNSIGNED NOT NULL,
    customer_name  VARCHAR(120) NOT NULL,
    customer_email VARCHAR(150) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    delivery_type  ENUM('delivery', 'courier', 'pickup') NOT NULL,
    address        VARCHAR(255) NULL,
    city           VARCHAR(100) NULL,
    county         VARCHAR(100) NULL,
    lat            DECIMAL(10,7) NULL,
    lng            DECIMAL(10,7) NULL,
    landmark       VARCHAR(255) NULL,
    notes          TEXT NULL,
    payment_method VARCHAR(30) NOT NULL,
    payment_status ENUM('pending', 'paid', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
    payment_ref    VARCHAR(100) NULL,
    subtotal       DECIMAL(10,2) NOT NULL,
    delivery_fee   DECIMAL(10,2) NOT NULL DEFAULT 0,
    discount       DECIMAL(10,2) NOT NULL DEFAULT 0,
    total          DECIMAL(10,2) NOT NULL,
    status         ENUM('pending', 'confirmed', 'processing', 'dispatched', 'delivered', 'cancelled')
                   NOT NULL DEFAULT 'pending',
    tracking_code  VARCHAR(100) NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(user_id),
    INDEX idx_orders_user_created (user_id, created_at),
    INDEX idx_orders_status_created (status, created_at),
    INDEX idx_orders_payment_status (payment_status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    item_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id     INT UNSIGNED NOT NULL,
    product_id   INT UNSIGNED NULL,
    sku          VARCHAR(50) NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    unit_price   DECIMAL(10,2) NOT NULL,
    qty          INT UNSIGNED NOT NULL,
    line_total   DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE SET NULL,
    INDEX idx_order_items_product (product_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_status_history (
    history_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id   INT UNSIGNED NOT NULL,
    status     VARCHAR(30) NOT NULL,
    note       VARCHAR(255) NULL,
    changed_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_history_order FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    CONSTRAINT fk_order_history_user FOREIGN KEY (changed_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_order_history_order_created (order_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stock_movements (
    movement_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id  INT UNSIGNED NOT NULL,
    order_id    INT UNSIGNED NULL,
    changed_by  INT UNSIGNED NULL,
    quantity_change INT NOT NULL,
    reason      VARCHAR(100) NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_stock_product FOREIGN KEY (product_id) REFERENCES products(product_id),
    CONSTRAINT fk_stock_order FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE SET NULL,
    CONSTRAINT fk_stock_user FOREIGN KEY (changed_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_stock_movements_product_created (product_id, created_at)
) ENGINE=InnoDB;

INSERT IGNORE INTO products
  (sku, name, description, category, vehicle_types, compatible_makes, compatible_models,
   compatible_engines, compatible_years, price_retail, price_wholesale, stock_qty, image_url)
VALUES
  ('SP-OIL-001', 'Castrol GTX 10W-40 Engine Oil (4L)', 'Semi-synthetic engine oil for compatible petrol and diesel engines.', 'Lubricants', 'Car,Truck,Tractor,Motorcycle,Engine', 'Toyota,Nissan,Mitsubishi,Isuzu', 'Universal', 'Universal', 'Universal', 2800.00, 2400.00, 120, 'frontend/images/placeholder.svg'),
  ('SP-FLT-002', 'Genuine Oil Filter - Toyota', 'OEM-grade oil filter. Confirm engine code before ordering.', 'Filters', 'Car', 'Toyota', 'Corolla,Fielder,Premio,Allion', '1NZ-FE,1ZZ-FE', '2000-2025', 850.00, 700.00, 200, 'frontend/images/placeholder.svg'),
  ('SP-BRK-003', 'Bosch Brake Pads - Front Set', 'Premium front brake pads. Confirm model and year compatibility.', 'Brakes', 'Car', 'Toyota,Nissan,Honda', 'Corolla,Tiida,Fit,Civic', 'Universal', '2005-2025', 3200.00, 2700.00, 85, 'frontend/images/placeholder.svg'),
  ('SP-BLT-004', 'Timing Belt Kit - Mitsubishi 4D56', 'Timing belt kit with tensioner and idler pulley.', 'Engine Parts', 'Car,Truck,Tractor,Engine', 'Mitsubishi', 'L200,Pajero,Canter', '4D56', '1990-2025', 7500.00, 6500.00, 40, 'frontend/images/placeholder.svg'),
  ('SP-BAT-005', '12V 60Ah Maintenance-Free Battery', '12 volt battery for compatible vehicles and equipment.', 'Electrical', 'Car,Truck,Bus,Van,Tractor,Motorcycle', 'Toyota,Nissan,Isuzu,Mitsubishi', 'Universal', 'Universal', 'Universal', 9800.00, 8500.00, 60, 'frontend/images/placeholder.svg'),
  ('SP-SPK-006', 'NGK Spark Plugs - Set of 4', 'Iridium spark plugs. Check the engine specification before ordering.', 'Engine Parts', 'Car,Motorcycle,Engine', 'Toyota,Honda,Nissan', 'Vitz,Fit,March', '1KR-FE,L13A,HR12DE', '2005-2025', 2200.00, 1900.00, 150, 'frontend/images/placeholder.svg'),
  ('SP-TRC-007', 'Tractor Hydraulic Filter', 'Hydraulic system filter for selected agricultural tractors.', 'Filters', 'Tractor', 'Massey Ferguson,New Holland,John Deere', 'Universal', 'Universal', 'Universal', 4200.00, 3600.00, 25, 'frontend/images/placeholder.svg'),
  ('SP-MCY-008', 'Motorcycle Chain and Sprocket Kit', 'Drive chain and sprocket kit for compatible motorcycles.', 'Transmission', 'Motorcycle', 'Bajaj,TVS,Yamaha,Honda', 'Boxer,Apache,FZ,CG', '100cc-250cc', 'Universal', 3500.00, 3000.00, 30, 'frontend/images/placeholder.svg'),
  ('SP-HDV-009', 'Heavy-Duty Air Filter', 'Air filter for compatible light and heavy commercial vehicles.', 'Filters', 'Truck,Bus,Van', 'Isuzu,Mitsubishi,Toyota', 'NQR,Canter,Coaster,Hiace', '4HK1,4D34,1KD-FTV', '2005-2025', 5600.00, 4900.00, 18, 'frontend/images/placeholder.svg'),
  ('SP-ENG-010', 'Universal Engine Gasket Sealant', 'Engine assembly sealant for compatible automotive and agricultural applications.', 'Engine Parts', 'Engine,Car,Truck,Tractor', 'Universal', 'Universal', 'Universal', 'Universal', 900.00, 750.00, 75, 'frontend/images/placeholder.svg');

UPDATE products
SET image_url = CASE
    WHEN sku = 'SP-OIL-001' THEN 'frontend/images/auto_parts_dataset/all_parts/459_engine_oil/000001.jpg'
    WHEN sku = 'SP-FLT-002' THEN 'frontend/images/auto_parts_dataset/all_parts/447_oil_filter/000002.jpg'
    WHEN sku = 'SP-BRK-003' THEN 'frontend/images/auto_parts_dataset/all_parts/171_brake_pads/000001.jpg'
    WHEN sku = 'SP-BLT-004' THEN 'frontend/images/auto_parts_dataset/all_parts/451_timing_belt_kit/000002.jpg'
    WHEN sku = 'SP-BAT-005' THEN 'frontend/images/auto_parts_dataset/all_parts/121_car_battery/000001.jpg'
    WHEN sku = 'SP-SPK-006' THEN 'frontend/images/auto_parts_dataset/all_parts/129_spark_plug/000001.jpg'
    WHEN sku = 'SP-TRC-007' THEN 'frontend/images/auto_parts_dataset/tractor_tires_hydraulics/000001.jpg'
    WHEN sku = 'SP-MCY-008' THEN 'frontend/images/auto_parts_dataset/bike_chains_sprockets/000001.jpg'
    WHEN sku = 'SP-HDV-009' THEN 'frontend/images/auto_parts_dataset/all_parts/446_air_filter/000001.jpg'
    WHEN sku = 'SP-ENG-010' THEN 'frontend/images/auto_parts_dataset/all_parts/469_gasket_maker/000001.jpg'
    WHEN category = 'Lubricants' THEN 'frontend/images/auto_parts_dataset/all_parts/459_engine_oil/000001.jpg'
    WHEN category = 'Filters' THEN 'frontend/images/auto_parts_dataset/all_parts/447_oil_filter/000002.jpg'
    WHEN category = 'Brakes' THEN 'frontend/images/auto_parts_dataset/all_parts/171_brake_pads/000001.jpg'
    WHEN category = 'Engine Parts' THEN 'frontend/images/auto_parts_dataset/all_parts/001_engine_block/000005.jpg'
    WHEN category = 'Electrical' AND name LIKE 'Starter Motor -%' THEN 'frontend/images/auto_parts_dataset/all_parts/125_starter_motor/000004.jpg'
    WHEN category = 'Electrical' THEN 'frontend/images/auto_parts_dataset/all_parts/121_car_battery/000001.jpg'
    WHEN category = 'Transmission' THEN 'frontend/images/auto_parts_dataset/bike_chains_sprockets/000001.jpg'
    WHEN category = 'Suspension' THEN 'frontend/images/auto_parts_dataset/all_parts/211_shock_absorber/000001.jpg'
    WHEN category = 'Body Parts' THEN 'frontend/images/auto_parts_dataset/all_parts/359_side_mirror/000002.jpg'
    WHEN category = 'Tyres & Wheels' THEN 'frontend/images/auto_parts_dataset/all_parts/484_tyres/000004.jpg'
    WHEN category = 'Cooling' THEN 'frontend/images/auto_parts_dataset/all_parts/051_radiator/000002.jpg'
    WHEN category = 'Tools' THEN 'frontend/images/auto_parts_dataset/all_parts/490_jack/000002.jpg'
    ELSE image_url
END
WHERE image_url = 'frontend/images/placeholder.svg';

-- For product-specific photo matching after import, run:
-- php database/assign_product_images.php --apply
-- To add unlisted part types from the dataset as inactive drafts, run:
-- php database/import_dataset_parts.php --apply
