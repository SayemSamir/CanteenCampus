# Testing Report — Campus Canteen

Environment: XAMPP, PHP 8.2.12, MariaDB 10.4.32, Windows. Tests executed with curl (cookie jars) + MySQL CLI against the real database. Test data (TestFoodXYZ, test orders TK-012/TK-013, test users) was removed afterwards; original orders kept (10 → 8 after removing 2 test orders).

| # | Test | Expected | Actual | Result |
|---|---|---|---|---|
| 1 | Unauthenticated GET index.php | Redirect to login | 302 → login.php | PASS |
| 2 | First admin creation (setup.php) | Admin row created | users: testadmin/admin | PASS |
| 3 | Admin login (correct) | 200 dashboard | 200, username shown | PASS |
| 4 | Admin login (wrong password) | Stay on login | index → 302 login | PASS |
| 5 | SQL injection login `' OR 1=1 --` | Not authenticated | index → 302 login | PASS |
| 6 | Student registration | Account + auto-login | Initially FAILED: `Commands out of sync` (two prepared statements not consumed) → fixed register.php → 302 + index 200 | PASS (after fix) |
| 7 | Student POST add food | Blocked (admin only) | 0 rows created | PASS |
| 8 | Student tampered customer_id=1 on order | Order belongs to student | customer_id = own (9) | PASS |
| 9 | Student GET reports.php | Redirect to dashboard | 302 → index.php | PASS |
| 10 | Admin add food (stock 3) | Row created, stock 3 | id 13, stock 3 | PASS |
| 11 | Upload .txt as food image | Rejected by MIME check | 0 rows | PASS |
| 12 | Place order qty=2 | Token, stock deducted | TK-012, stock 3→1 | PASS |
| 13 | Resubmit same order form (same CSRF) | Blocked | Still 1 order | PASS |
| 14 | Order qty=5 with stock 1 | Rejected, stock unchanged | Stock stays 1 | PASS |
| 15 | Status Pending→Delivered (skip) | Blocked | Stays Pending | PASS |
| 16 | Pending→Confirmed→Preparing→Ready→Delivered | Allowed stepwise | Delivered, history rows = 4 | PASS |
| 17 | Overpay 9999 via web form | Blocked | 0 payment rows | PASS |
| 18 | Partial 40 + rest 60 | Paid = 100 | SUM = 100.00 | PASS |
| 19 | Direct SQL overpay insert | DB trigger blocks | ERROR 1644 “Payment exceeds due amount”, 0 rows | PASS |
| 20 | Order 2 (qty 1, stock→0), pay, cancel | Stock restored | Status Cancelled, stock 0→1 | PASS |
| 21 | Refund cancelled paid order | Net paid = 0 | 0.00 (Payment 50 − Refund 50) | PASS |
| 22 | Receipt page (admin / student own / student other) | Shows / shows / denied message | 200 / 200 / “not found or not yours” | PASS |
| 23 | Reports CSV export | CSV download with header | `Campus Canteen Report,2026-12-01,2026-12-08` … | PASS |
| 24 | Inventory set stock = 7 | Stock updated + log | stock = 7 | PASS |
| 25 | Daily view + procedure | Rows returned | daily_sales_view & sp_daily_sales(CURDATE()) returned 8 orders / 1405.00 | PASS |
| 26 | Bengali mojibake scan (7 pages × bn/en) | 0 occurrences of Óª | 0 on all pages | PASS |
| 27 | PHP syntax (all files) | No errors | `php -l` clean on 21 files | PASS |
| 28 | Existing data preserved after cleanup | Original orders/foods intact | Orders 8 remain, foods 12, test users removed | PASS |

## Notes
- Test 6 found a real bug during testing (register.php prepared-statement sync). Fixed immediately and re-tested — this is why test reports matter.
- Multi-item orders (2+ different foods in one order) use the same code path as test 12 with per-item stock checks; quantity math was also verified in the earlier UI version.
- Not tested: real payment gateway (out of scope by design — manual recording), email/password-reset mail (no mail server in XAMPP; reset = admin-assisted), concurrent-load stress (daily-token safety is by DB counter + UNIQUE constraint, verified logically + trigger test).
