-- Demo order gula - dashboard sundor dekhanor jonno
-- WARNING: Eta sudhu notun/fresh database e (database.sql import er pore) ekbar run koro.
-- Age theke order thakle egulo run koro na.
USE canteen_db;

INSERT IGNORE INTO orders (customer_id, token_no, order_date, status, total_amount) VALUES
 (2, 'TK-003', DATE_SUB(NOW(), INTERVAL 5 HOUR), 'Delivered', 220),
 (4, 'TK-004', DATE_SUB(NOW(), INTERVAL 3 HOUR), 'Preparing', 240),
 (5, 'TK-005', DATE_SUB(NOW(), INTERVAL 1 HOUR), 'Pending',   150),
 (3, 'TK-006', DATE_SUB(NOW(), INTERVAL 30 MINUTE), 'Ready',  230);

-- TK-003: Biriyani x1, Milk Tea x2
INSERT INTO order_items (order_id, food_id, quantity, price)
 SELECT id, 4, 1, 180 FROM orders WHERE token_no='TK-003' AND NOT EXISTS (SELECT 1 FROM order_items WHERE order_id=orders.id);
INSERT INTO order_items (order_id, food_id, quantity, price)
 SELECT id, 10, 2, 20 FROM orders WHERE token_no='TK-003' AND NOT EXISTS (SELECT 1 FROM order_items oi JOIN orders o2 ON oi.order_id=o2.id WHERE o2.token_no='TK-003' AND oi.food_id=10);

-- TK-004: Tehari x1, Momo x1
INSERT INTO order_items (order_id, food_id, quantity, price)
 SELECT id, 5, 1, 150 FROM orders WHERE token_no='TK-004' AND NOT EXISTS (SELECT 1 FROM order_items WHERE order_id=orders.id);
INSERT INTO order_items (order_id, food_id, quantity, price)
 SELECT id, 7, 1, 90 FROM orders WHERE token_no='TK-004' AND NOT EXISTS (SELECT 1 FROM order_items oi JOIN orders o2 ON oi.order_id=o2.id WHERE o2.token_no='TK-004' AND oi.food_id=7);

-- TK-005: Khichuri x2, Singara x2
INSERT INTO order_items (order_id, food_id, quantity, price)
 SELECT id, 1, 2, 60 FROM orders WHERE token_no='TK-005' AND NOT EXISTS (SELECT 1 FROM order_items WHERE order_id=orders.id);
INSERT INTO order_items (order_id, food_id, quantity, price)
 SELECT id, 3, 2, 15 FROM orders WHERE token_no='TK-005' AND NOT EXISTS (SELECT 1 FROM order_items oi JOIN orders o2 ON oi.order_id=o2.id WHERE o2.token_no='TK-005' AND oi.food_id=3);

-- TK-006: Burger x1, French Fry x1, Cold Coffee x1
INSERT INTO order_items (order_id, food_id, quantity, price)
 SELECT id, 8, 1, 100 FROM orders WHERE token_no='TK-006' AND NOT EXISTS (SELECT 1 FROM order_items WHERE order_id=orders.id);
INSERT INTO order_items (order_id, food_id, quantity, price)
 SELECT id, 9, 1, 60 FROM orders WHERE token_no='TK-006' AND NOT EXISTS (SELECT 1 FROM order_items oi JOIN orders o2 ON oi.order_id=o2.id WHERE o2.token_no='TK-006' AND oi.food_id=9);
INSERT INTO order_items (order_id, food_id, quantity, price)
 SELECT id, 11, 1, 70 FROM orders WHERE token_no='TK-006' AND NOT EXISTS (SELECT 1 FROM order_items oi JOIN orders o2 ON oi.order_id=o2.id WHERE o2.token_no='TK-006' AND oi.food_id=11);
