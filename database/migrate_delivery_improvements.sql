ALTER TABLE orders
  MODIFY COLUMN delivery_type ENUM('delivery','courier','pickup') NOT NULL,
  ADD COLUMN lat  DECIMAL(10,7) NULL AFTER county,
  ADD COLUMN lng  DECIMAL(10,7) NULL AFTER lat;
