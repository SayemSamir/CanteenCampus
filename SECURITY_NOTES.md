# Security Notes — Campus Canteen

## Implemented
- **Prepared statements everywhere** user input touches SQL (food, customers, orders, payments,
  auth, reports) — search/filter/login inputs are bound parameters, never interpolated.
- **Passwords**: `password_hash()` / `password_verify()` (bcrypt, PASSWORD_DEFAULT). Plain passwords never stored.
- **Sessions**: strict mode, HttpOnly + SameSite=Lax cookies, `session_regenerate_id()` after login,
  30-minute idle timeout (`requireLogin()`), security headers (`X-Content-Type-Options`, `X-Frame-Options`).
- **Authorization from session only**: student customer_id, role and ownership checks come from
  `$_SESSION`, never from `$_POST/$_GET` user IDs (tampered customer_id on order form is ignored for students).
- **CSRF**: token on every POST form (deletes are POST+confirm now, status changes, payments, uploads…);
  token rotated after successful order/payment/status actions, which also blocks duplicate resubmission.
- **Uploads**: real MIME sniffing (`mime_content_type`) — only JPG/PNG/WebP, ≤2 MB, random server filenames,
  extension taken from verified MIME, `uploads/.htaccess` denies script execution.
- **Output escaping**: `htmlspecialchars()` on displayed data (XSS), generic error messages (no `mysqli_error` to users).
- **Database guards**: FK constraints, CHECKs (price/stock/amount ≥ 0), UNIQUE(token_date, token_no),
  payment trigger rejecting overpayment, transactions with row locks for stock & payments.
- **setup.php**: works only while zero admins exist; delete the file after creating the admin (documented).

## Known limits (lab scope)
- Runs on localhost XAMPP with MySQL root/no-password (default XAMPP). Never expose this setup to the internet.
- No HTTPS (localhost only), no rate limiting on login, no real payment gateway (manual recording by design).
- `setup.php` deletion is a manual instruction — forgetting it is mitigated because it refuses to run
  once an admin exists.
