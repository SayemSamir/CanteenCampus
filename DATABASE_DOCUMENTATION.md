# Database Documentation — Campus Canteen

Database: `canteen_db` (MariaDB 10.4, utf8mb4) · Defined in `database.sql` (fresh) + `migration_v2/v3/v4.sql` (existing DB upgrades)

## ER Diagram
See `ER_DIAGRAM.md` (Mermaid). Summary:

```
categories 1─< food_items 1─< order_items >1 orders 1─< payments
customers  1─< orders        users      >─0 customers (student login link)
food_items 1─< inventory_logs >─0 orders
orders     1─< order_status_history
daily_token_counter (token_date PK, last_seq) — used by application transactions
```

## Tables

| Table | Purpose | Key columns |
|---|---|---|
| categories | Food groups (Breakfast, Lunch, Snacks, Drinks) | id PK, name UNIQUE |
| food_items | Menu items | id PK, name, price CHECK≥0, category_id FK, calories, benefit, best_for, image, stock CHECK≥0, is_available |
| customers | Students / buyers | id PK, name, student_id UNIQUE, phone, class_name |
| orders | One order = one row | id PK, customer_id FK, token_no, token_date, order_date, status ENUM, total_amount; UNIQUE(token_date, token_no) |
| order_items | Junction: order ↔ food (many-to-many) | id PK, order_id FK CASCADE, food_id FK RESTRICT, quantity CHECK>0, price (order-time price) |
| payments | Money records | id PK, order_id FK CASCADE, amount CHECK>0, method ENUM, type ENUM(Payment/Refund), note, paid_at |
| users | Login accounts | id PK, username UNIQUE, password_hash, role ENUM(admin,student), customer_id FK UNIQUE NULL |
| daily_token_counter | Per-day token sequence | token_date PK, last_seq |
| order_status_history | Status audit trail | id PK, order_id FK CASCADE, old_status, new_status, changed_by, created_at |
| inventory_logs | Stock audit trail | id PK, food_id FK CASCADE, order_id FK SET NULL, qty_change, reason, created_at |

## Relationships
- categories 1—N food_items (RESTRICT delete: category with foods cannot be deleted)
- customers 1—N orders (RESTRICT)
- orders 1—N order_items (CASCADE), food_items 1—N order_items (RESTRICT — sold food cannot be deleted)
- orders 1—N payments (CASCADE), orders 1—N order_status_history (CASCADE)
- food_items 1—N inventory_logs (CASCADE)
- customers 0—1 users (student account linked; SET NULL keeps customer if user deleted)

## Normalization
- **1NF**: atomic values; order items split into order_items rows (no comma lists).
- **2NF**: non-key facts depend on the whole key (order-time price lives in order_items by design — a historical fact, not derived from food_items).
- **3NF**: names/prices/categories stored once (food_items, categories, customers); totals are transaction facts stored on orders/payments, not duplicated customer/food attributes.

## Views
- `daily_sales_view` — orders & billed per day (non-cancelled)
- `monthly_sales_view` — same per month (`DATE_FORMAT %Y-%m`)
- `food_sales_summary_view` — sold qty & revenue per food (JOIN + GROUP BY)
- `customer_order_summary_view` — orders & billed per customer (LEFT JOIN)
- `payment_summary_view` — per-order paid_net (Payment − Refund) & due (CASE)

## Trigger
`trg_payments_validate` (BEFORE INSERT on payments): signals SQLSTATE 45000 if a Payment exceeds the order's outstanding due. Stock deduction/restore and status history are done **only in PHP transactions** (single mechanism, no double execution).

## Stored procedures
- `sp_daily_sales(p_date)` · `sp_monthly_sales(p_year,p_month)` · `sp_customer_history(p_customer_id)`

## Transactions (application)
- Order creation: lock food rows `FOR UPDATE` → validate stock → deduct + log → daily token (`INSERT ... ON DUPLICATE KEY UPDATE last_seq=LAST_INSERT_ID(last_seq+1)`) → insert order/items/logs → COMMIT/ROLLBACK.
- Status change to Cancelled: restore stock + logs + history in one transaction.
- Payment/refund: lock order row, recompute due, insert — COMMIT/ROLLBACK.

## Example queries used in the app
```sql
-- Recent orders with customer name (INNER JOIN)
SELECT o.*, c.name FROM orders o JOIN customers c ON o.customer_id=c.id ORDER BY o.id DESC LIMIT 5;
-- Top sellers (GROUP BY + ORDER BY + LIMIT)
SELECT f.name, SUM(oi.quantity) sold FROM order_items oi JOIN food_items f ON f.id=oi.food_id
 GROUP BY oi.food_id ORDER BY sold DESC LIMIT 5;
-- Due orders (LEFT JOIN + GROUP BY + HAVING)
SELECT o.id, SUM(CASE WHEN p.type='Payment' THEN p.amount ELSE -p.amount END) paid
FROM orders o LEFT JOIN payments p ON p.order_id=o.id
GROUP BY o.id HAVING paid < o.total_amount;
-- Search (LIKE), range report (BETWEEN), category filter (IN via prepared param)
SELECT ... WHERE o.order_date BETWEEN ? AND ? AND o.status IN ('Pending','Confirmed');
-- Collected revenue excluding cancelled (JOIN + CASE)
SELECT SUM(CASE WHEN p.type='Payment' THEN p.amount ELSE -p.amount END)
FROM payments p JOIN orders o ON o.id=p.order_id WHERE o.status!='Cancelled';
```
