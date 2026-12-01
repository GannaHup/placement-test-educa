START TRANSACTION;
-- Lock the default account until its dependent rows have been removed.
UPDATE users SET id=id WHERE email='demo@orderly.test';
DELETE p FROM payments p
  JOIN orders o ON o.id=p.order_id JOIN users u ON u.id=o.user_id
  WHERE u.email='demo@orderly.test';
DELETE i FROM order_items i
  JOIN orders o ON o.id=i.order_id JOIN users u ON u.id=o.user_id
  WHERE u.email='demo@orderly.test';
DELETE o FROM orders o JOIN users u ON u.id=o.user_id
  WHERE u.email='demo@orderly.test';
DELETE FROM users WHERE email='demo@orderly.test';
COMMIT;
