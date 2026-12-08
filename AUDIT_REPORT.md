# Audit Report — Campus Canteen

Date: 2026-12-08 | PHP 8.2.12 | MariaDB 10.4.32 | Backup: `F:\canteen-backup-20261208-1900`

## Existing working features (verified by running them)
- Dashboard counts, recent orders (JOIN), top-selling (GROUP BY), category sales bar
- Food items: add/edit/delete/search/category filter, image upload (extension check), benefits/calories display
- Customers: add/delete/search
- Orders: create with token (MAX+1), multi-item, live total JS, status buttons, JOIN details
- Payments: record payment, due calculation, overpay blocked (added), history
- Receipt print on order create (client-printed, not DB-driven page)
- Bangla/English toggle (cookie), Bengali data repaired (mojibake fixed)

## Broken / risky behaviours found
| # | Issue | Severity |
|---|---|---|
| 1 | No authentication at all — every page public, anyone can delete/edit/pay | Critical |
| 2 | No prepared statements anywhere (89 interpolated queries found) — SQL injection risk in search/inputs | Critical |
| 3 | GET-based deletes (items/customers) and GET status change — CSRF-able by a link | High |
| 4 | No CSRF tokens on any form | High |
| 5 | Token = MAX(id)+1 — race condition, wrong after deletions, duplicates possible | High |
| 6 | Collected revenue includes payments of Cancelled orders (index + payments totals use plain SUM over payments) | Medium |
| 7 | Image upload checks extension only, no MIME validation, uploads dir has no protection file | Medium |
| 8 | DB errors (`mysqli_error`) shown to end users | Medium |
| 9 | No stock tracking — overselling impossible to detect, available flag is manual only | Medium |
| 10 | No order status history, no Confirmed status, any status can jump to any status | Medium |
| 11 | No pagination (long lists), no price sort | Low |
| 12 | Customer edit missing; categories cannot be managed in UI | Low |
| 13 | Duplicate-payment prevention relies only on due check (no DB-level guard) | Medium |

## Database issues
- 6 tables, FKs present and mostly correct. `token_no` globally UNIQUE (prevents daily reset).
- Missing indexes on orders(status, order_date), payments(order_id), order_items(food_id/order_id).
- No CHECK constraints (negative price/amount possible at DB level).
- No users, inventory, status-history tables.

## Missing features (to implement)
Admin/student auth with roles, inventory & stock deduction/restore, categories page, customer edit +
order history per customer, receipt page from DB, reports (daily/weekly/monthly/yearly + CSV + print),
status history + valid transitions, refunds, views, triggers (payment guard), stored procedures,
sidebar premium UI + dark mode, pagination, price sorting.

## Implementation plan (incremental, tested each step)
1. `migration_v4.sql` — users, stock, status enum + Confirmed, daily token counter, history/inventory
   logs, payment type (Payment/Refund), indexes, CHECKs, 5 views, payment-guard trigger, 3 procedures.
2. Auth (`auth` helpers in config, login/register/setup/logout/profile) + role guards + CSRF + prepared statements.
3. Convert deletes/status changes to POST+CSRF; stock deduction/restore in transactions (PHP only);
   daily token generation in transaction.
4. New pages: categories, inventory, reports (+CSV), receipt, profile.
5. Sidebar layout + dark mode, pagination, price sort.
6. Run migration, create test admin/student, execute test cases, clean test data, write docs.
