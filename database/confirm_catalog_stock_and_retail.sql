-- Apply after the estimated dataset listings have been activated.
-- The owner-approved catalogue confirms retail prices; it does not confirm wholesale pricing.
-- These listings were also confirmed at 50 units each.
UPDATE products
SET stock_qty = 50,
    description = 'Retail price confirmed from owner-provided catalogue. Wholesale pricing requires separate confirmation. Confirm exact specifications and vehicle compatibility with the owner before ordering.'
WHERE is_active = 1
  AND description LIKE 'ESTIMATE ONLY: Retail and wholesale prices are based on current active catalog category averages and part-type estimates.%'
  AND description LIKE '%Stock quantities are placeholders, not confirmed physical inventory.%';
