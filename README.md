# 🍽️ CanteenCampus — Campus Canteen Management System

A web-based **Campus Canteen Management System** built with PHP and MySQL. It helps manage food menus, student orders, payments, inventory, and canteen operations through a simple interface.

---
## 🏠 Homepage Preview

<p align="center">
  <img src="screenshots/Home deshboard.png" alt="CanteenCampus Homepage" width="100%">
</p>

[⬆ Back to Top](#-canteencampus--campus-canteen-management-system)
## 📌 Project Overview

CanteenCampus is designed to simplify daily campus canteen operations. Students can browse food items, place orders, and track their order status. Administrators can manage food items, customers, orders, payments, inventory, and reports.

### Main Features

- Student and Admin Login
- Student Registration
- Food Menu and Category Management
- Multi-Item Ordering
- Automatic Daily Order Tokens (e.g. TK-001)
- Order Status Management
- Payment Management
- Cash, bKash, Nagad, and Card Payment Options
- Partial Payment and Refund Support
- Inventory and Stock Management
- Sales and Business Reports
- Receipt Generation
- Bengali and English Language Support

---

## 🛠️ Technologies Used

| Technology | Purpose |
|---|---|
| PHP | Backend development |
| MySQL / MariaDB | Database management |
| HTML5 | Web page structure |
| CSS3 | Styling and layout |
| JavaScript | Client-side interaction |
| Bootstrap | Responsive UI components |
| XAMPP | Local development environment |
| Visual Studio Code | Code editor |
| phpMyAdmin | Database management |

---

## 📋 Requirements

Install the following software before running the project:

1. [XAMPP](https://www.apachefriends.org/)
2. [Visual Studio Code](https://code.visualstudio.com/)
3. [Git](https://git-scm.com/)
4. A modern web browser (Chrome, Firefox, or Edge)

Make sure PHP and MySQL are available through your XAMPP installation.

---

## 📥 Installation Guide

### Step 1: Clone the GitHub Repository

Open PowerShell or VS Code Terminal and run:

```powershell
cd F:\
git clone https://github.com/SayemSamir/CanteenCampus.git
cd .\CanteenCampus
```

### Step 2: Open the Project in VS Code

```powershell
code .
```

If the `code` command is not recognized, open VS Code manually and select:

**File → Open Folder → CanteenCampus**

### Step 3: Start MySQL

1. Open XAMPP Control Panel.
2. Start **MySQL**.
3. Wait until MySQL shows as running.

You do not need to start Apache when using the PHP built-in development server in Step 6.

### Step 4: Create the Database

1. Open your browser.
2. Visit:

   `http://localhost/phpmyadmin`

3. Select the **Import** tab.
4. Choose the project's `database.sql` file.
5. Click **Import** or **Go**.

The SQL file creates the `canteen_db` database and its initial tables and data.

> ⚠️ **Important:** `database.sql` is intended for a fresh installation. It contains database/table creation and drop statements. Do not import it into an existing database without taking a backup first.

### Step 5: Configure Database Connection

Open `config.php` in VS Code.

The default local XAMPP configuration is:

```php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "canteen_db";
```

If your MySQL username, password, or database name is different, update these values accordingly.

### Step 6: Run the Project Using VS Code Terminal

Open the VS Code terminal:

**Terminal → New Terminal**

Run this command:

```powershell
& "C:\xampp\php\php.exe" -S localhost:8000 -t "F:\CanteenCampus"
```

> **Important:** Replace `F:\CanteenCampus` with the actual location of your cloned project folder if you saved it somewhere else.

Wait until the terminal displays a message similar to:

```text
PHP Development Server started
```

Now open your browser and visit:

**Login Page:**

`http://localhost:8000/login.php`

The PHP built-in server is intended for local development and testing, not production hosting.

To stop the server, press:

```text
Ctrl + C
```

### Alternative: Run Through XAMPP Apache

If you prefer Apache:

1. Copy the project folder into:

   `C:\xampp\htdocs\CanteenCampus`

2. Start Apache and MySQL from XAMPP Control Panel.
3. Open:

   `http://localhost/CanteenCampus/login.php`

---

## 👤 Initial Admin Setup

For a fresh database installation:

1. Start the project.
2. Open:

   `http://localhost:8000/setup.php`

3. Follow the setup page to create the first administrator account.
4. After successful setup, **delete `setup.php`** from the project directory.
5. Visit the login page and sign in with the administrator account you created.

Students can create their accounts through:

`http://localhost:8000/register.php`

---

## 🔄 Updating an Existing Database

If you already have an older version of the database:

1. Back up your existing database first.
2. Do not import the fresh-install `database.sql` over your existing data.
3. Follow the project's `INSTALLATION_GUIDE.md`.
4. Apply only the migrations that have not already been applied.

The documented migration sequence is:

1. `migration_v2.sql`
2. `migration_v3.sql`
3. `repair_bangla.sql` — only if Bengali text is corrupted.
4. `migration_v4.sql`

Skip migrations that have already been applied.

---

## 📁 Project Structure

```text
CanteenCampus/
│
├── config.php
├── database.sql
├── setup.php
├── login.php
├── register.php
├── logout.php
├── profile.php
│
├── index.php
├── items.php
├── categories.php
├── customers.php
│
├── order_create.php
├── orders.php
├── receipt.php
├── payments.php
│
├── inventory.php
├── reports.php
│
├── header.php
├── footer.php
│
├── INSTALLATION_GUIDE.md
├── DATABASE_DOCUMENTATION.md
├── ER_DIAGRAM.md
├── PROJECT_FEATURES.md
├── TESTING_REPORT.md
├── AUDIT_REPORT.md
├── SECURITY_NOTES.md
│
└── README.md
```

*Note: The structure above highlights the main project files. Other supporting files and assets may also exist in the repository.*

---

## 🛒 Order Management Workflow

The general order workflow is:

```text
Student Login
     |
     v
Browse Food Menu
     |
     v
Select Food Items
     |
     v
Place Order
     |
     v
Generate Daily Token
     |
     v
Pending
     |
     v
Confirmed
     |
     v
Preparing
     |
     v
Ready
     |
     v
Delivered
```

---

## 🗄️ Database and Transaction Handling

The project uses MySQL/MariaDB for storing application data.

Important documented database operations include:

- Order creation and order-item storage
- Daily order token generation
- Inventory and stock tracking
- Payment records
- Inventory transaction logs
- Reports and database views/procedures

The documented order transaction sequence includes stock locking, token generation, order creation, order-item insertion, inventory logging, and transaction commit.

---

## 💾 Database Backup

To back up the database using XAMPP's MySQL tools, run this PowerShell command:

```powershell
& "C:\xampp\mysql\bin\mysqldump.exe" -u root canteen_db --result-file="canteen_db.sql"
```

If your MySQL root account has a password, use the appropriate authentication options.

---

## 🔐 Security Notes

- Keep database credentials private.
- Do not publish real passwords or API keys.
- Do not leave `setup.php` accessible after initial administrator setup.
- Use prepared statements for database operations.
- Back up the database before running migrations.
- Review `SECURITY_NOTES.md` before deployment.

---

## 📚 Documentation

Additional project documentation:

- `INSTALLATION_GUIDE.md` — Installation and database migration instructions
- `DATABASE_DOCUMENTATION.md` — Database documentation
- `ER_DIAGRAM.md` — Entity Relationship Diagram
- `PROJECT_FEATURES.md` — Project features
- `TESTING_REPORT.md` — Testing documentation
- `AUDIT_REPORT.md` — Project audit information
- `SECURITY_NOTES.md` — Security-related notes

---

## 👨‍💻 Developer

**Project:** CanteenCampus — Campus Canteen Management System

**GitHub:** [SayemSamir](https://github.com/SayemSamir)

**Repository:** [CanteenCampus](https://github.com/SayemSamir/CanteenCampus)

---

## 📄 License

This project is developed for academic and educational purposes. Contact the repository owner for permission before redistributing or using it commercially.

---

**CanteenCampus — Making Campus Canteen Management Easier.** 🍽️
