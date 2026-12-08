# Installation Guide — Campus Canteen (XAMPP / Windows)

## A. Fresh installation (new PC / lab machine)
1. Install **XAMPP**, open Control Panel → Start **Apache** + **MySQL**.
2. Copy project folder to `C:\xampp\htdocs\canteen-dbms-lab`.
3. Browser: `http://localhost/phpmyadmin` → **Import** tab → choose `database.sql` → Go.
   (Creates `canteen_db`, all tables/views/procedures, sample foods/customers.)
4. Browser: `http://localhost/canteen-dbms-lab/setup.php`
   → create the **first admin** (username + 8+ char password, shown only once).
5. **Delete `setup.php`** from the folder (security), then go to `login.php` and sign in as admin.
6. Students register themselves at `register.php`.

## B. Upgrading an existing installation (keeps current data)
Run these in phpMyAdmin → Import, in order (skip any already applied):
`migration_v2.sql` → `migration_v3.sql` → `repair_bangla.sql` (only if text looks like Óª...) → `migration_v4.sql`.
Then copy new PHP files, open `setup.php` once to create admin, delete it, log in.

> Tip: import via phpMyAdmin (browser) preserves UTF-8 Bengali correctly. Avoid piping SQL through old command tools without `--default-character-set=utf8mb4`.

## C. Day-to-day use
- Admin: Dashboard → Menu/Categories → Customers → New Order / Orders (status) → Payments → Inventory → Reports.
- Student: Register → New Order (own name auto-selected) → Orders (track) → Receipt (print) → Payment history.
- Language: top-right **বাংলা / English** toggle (saved in a cookie).

## D. Backup
- Files: copy the `canteen-dbms-lab` folder.
- Database (phpMyAdmin → Export, or PowerShell):
```powershell
& "C:\xampp\mysql\bin\mysqldump.exe" -u root canteen_db --result-file="C:\backup\canteen_db.sql"
```

## E. Troubleshooting
| Problem | Fix |
|---|---|
| “ডেটাবেজে সংযোগ করা যায়নি” | MySQL is not started, or DB not imported |
| Login page loops / setup says admin exists | Admin already created — delete `setup.php`, log in normally |
| Bengali shows as Óª... | Import `repair_bangla.sql` in phpMyAdmin |
| 404 | Folder must be inside `C:\xampp\htdocs\` |
| Photo not showing | Check `uploads/` folder exists and image ≤2 MB JPG/PNG/WebP |
