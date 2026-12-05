-- Development-only capacity seed.
-- Run manually in a test database after loading suka_dessert_inventory.sql.
-- This creates 500 clearly labelled suppliers and purchase orders.

USE suka_dessert_inventory;

START TRANSACTION;

INSERT INTO suppliers
    (supplier_name, contact_person, phone, email, address)
WITH RECURSIVE numbers AS (
    SELECT 1 AS n
    UNION ALL
    SELECT n + 1 FROM numbers WHERE n < 500
)
SELECT
    CONCAT('Capacity Test Supplier ', n),
    CONCAT('Test Contact ', n),
    CONCAT('+60-10-', LPAD(n, 4, '0')),
    CONCAT('capacity-test-', n, '@example.test'),
    CONCAT('Capacity Test Address ', n)
FROM numbers
WHERE NOT EXISTS (
    SELECT 1
    FROM suppliers s
    WHERE s.email = CONCAT('capacity-test-', n, '@example.test')
);

INSERT INTO purchase_orders
    (supplier_id, material_id, quantity_ordered, order_status, order_date)
SELECT
    s.supplier_id,
    1,
    10 + MOD(s.supplier_id, 90),
    CASE MOD(s.supplier_id, 3)
        WHEN 0 THEN 'Pending'
        WHEN 1 THEN 'Received'
        ELSE 'Cancelled'
    END,
    DATE_SUB(CURDATE(), INTERVAL MOD(s.supplier_id, 365) DAY)
FROM suppliers s
WHERE s.email LIKE 'capacity-test-%@example.test'
  AND NOT EXISTS (
      SELECT 1
      FROM purchase_orders po
      WHERE po.supplier_id = s.supplier_id
  );

COMMIT;
