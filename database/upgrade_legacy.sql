-- One-time migration for databases created from the original prototype schema.
-- Back up speedparts_db before running this file.

USE speedparts_db;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS role ENUM('customer', 'admin', 'superadmin') NOT NULL DEFAULT 'customer' AFTER account_type,
  ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER role;

ALTER TABLE products
  ADD COLUMN IF NOT EXISTS vehicle_types VARCHAR(255) NOT NULL DEFAULT '' AFTER category,
  ADD COLUMN IF NOT EXISTS compatible_engines VARCHAR(255) NOT NULL DEFAULT '' AFTER compatible_models,
  ADD COLUMN IF NOT EXISTS compatible_years VARCHAR(100) NOT NULL DEFAULT '' AFTER compatible_engines,
  ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  MODIFY image_url VARCHAR(500) NOT NULL DEFAULT 'frontend/images/placeholder.svg';

ALTER TABLE products
  ALTER COLUMN vehicle_types SET DEFAULT '';

CREATE TABLE IF NOT EXISTS orders (
    order_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_ref      VARCHAR(40) NOT NULL UNIQUE,
    user_id        INT UNSIGNED NOT NULL,
    customer_name  VARCHAR(120) NOT NULL,
    customer_email VARCHAR(150) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    delivery_type  ENUM('delivery', 'pickup') NOT NULL,
    address        VARCHAR(255) NULL,
    city           VARCHAR(100) NULL,
    county         VARCHAR(100) NULL,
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

ALTER TABLE orders
  MODIFY order_ref VARCHAR(40) NOT NULL,
  MODIFY payment_method VARCHAR(30) NOT NULL,
  ADD COLUMN IF NOT EXISTS payment_status ENUM('pending', 'paid', 'failed', 'refunded') NOT NULL DEFAULT 'pending' AFTER payment_method,
  ADD COLUMN IF NOT EXISTS tracking_code VARCHAR(100) NULL AFTER status;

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

UPDATE products
SET image_url = CASE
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

-- Run product-specific matching after this migration:
-- php database/assign_product_images.php --apply
-- To add unlisted part types from the dataset as inactive drafts:
-- php database/import_dataset_parts.php --apply
