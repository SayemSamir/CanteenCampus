# Project Features — Campus Canteen Management System

## Authentication & Roles
- Admin login/logout (hashed passwords, session regeneration, 30-min idle timeout)
- Student registration + login, linked to a customer record
- Role-based UI & server-side guards: students see only their own orders/payments/profile;
  identity always comes from the session, never from browser-supplied IDs

## Menu (admin manages, everyone views)
- Add/edit/delete foods (POST+CSRF), categories page, search, category filter, sort by price/stock, pagination
- Photo upload (real MIME check: JPG/PNG/WebP ≤2 MB, server-generated names, uploads protected by .htaccess) or image URL; emoji fallback
- Benefit, calories, “best for” details shown on menu and order page; stock quantity with low/out badges

## Orders
- Multi-item order with live total, stock validated + deducted in a transaction (`FOR UPDATE` lock)
- Daily token `TK-001, TK-002…` reset each day via `daily_token_counter` (race-safe, UNIQUE per day)
- Status flow Pending → Confirmed → Preparing → Ready → Delivered (+ Cancelled with stock restore)
- Status history audit log; filters by status/search/date/customer; pagination
- Duplicate-submission protection (submit-disable + CSRF rotation after success)

## Payments (manual recording, no gateway)
- Cash / bKash / Nagad / Card; full & partial payments; due auto-calculated
- Overpayment blocked in PHP **and** by DB trigger; cancelled orders excluded from revenue
- Refunds for cancelled paid orders; full payment history with pagination

## Inventory
- Stock per food, low-stock (≤5) & out-of-stock alerts, manual adjustment with reason log
- Automatic deduction on order, restoration on cancel — every change in `inventory_logs`

## Reports & Receipts
- Today / last 7 days / this month / this year / custom range; billed, collected, due, cancelled count
- Best sellers, most active customers, inventory summary; **CSV export** and print
- Database-driven receipt page (token, items, paid/due, method, status) with print

## UI / UX
- Orange & white sidebar layout (role-based navigation), responsive (mobile collapses sidebar)
- Dark-mode toggle (saved), Bangla ⇄ English toggle (saved, incl. food names/benefits translation)
- Dashboard: stats, recent orders/payments, top sellers, category sales bars, low-stock alerts

## Database (DBMS lab)
- 10 tables with PK/FK/UNIQUE/CHECK/indexes; 5 views; payment-guard trigger; 3 stored procedures
- Transactions for order creation, cancellation, payments, stock adjustments — see `DATABASE_DOCUMENTATION.md`
