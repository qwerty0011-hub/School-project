# ShopPOS — Setup Guide for XAMPP

## Quick Setup (5 steps)

### Step 1 — Copy files to XAMPP
Copy the entire `shoppos` folder to:
```
C:\xampp\htdocs\shoppos\
```

### Step 2 — Start XAMPP
Open XAMPP Control Panel and start:
- ✅ Apache
- ✅ MySQL

### Step 3 — Create the database
1. Go to http://localhost/phpmyadmin
2. Click **New** on the left sidebar
3. Enter database name: `pos_system`
4. Click **Create**
5. Click the **SQL** tab
6. Open the file `setup_database.sql`, copy all its contents
7. Paste into the SQL box and click **Go**

### Step 4 — Open the system
Go to: http://localhost/shoppos/

### Step 5 — Login
| Role     | Email                  | Password    |
|----------|------------------------|-------------|
| Admin    | admin@shoppos.com      | admin123    |
| Cashier  | cashier@shoppos.com    | cashier123  |

---

## Folder Structure
```
shoppos/
├── index.php          ← Login page
├── dashboard.php      ← Main dashboard
├── checkout.php       ← New sale / POS screen
├── products.php       ← Product management
├── inventory.php      ← Stock management
├── sales.php          ← Sales history
├── reports.php        ← Analytics & reports
├── logout.php         ← Logout
├── style.css          ← All styles
├── setup_database.sql ← Run this in phpMyAdmin
│
├── includes/
│   ├── db.php         ← Database connection
│   ├── auth.php       ← Session/login helpers
│   ├── layout.php     ← Shared sidebar/header
│   └── footer.php     ← Closing HTML tags
│
└── api/
    ├── auth.php        ← Login/logout API
    ├── products.php    ← Products CRUD API
    ├── sales.php       ← Process & fetch sales API
    ├── inventory.php   ← Stock management API
    ├── reports.php     ← Analytics data API
    └── categories.php  ← Categories API
```

## Changing Database Password
If your MySQL has a password, open `includes/db.php` and update:
```php
define('DB_PASS', 'your_password_here');
```

## Troubleshooting
- **Blank page**: Check Apache & MySQL are running in XAMPP
- **Database error**: Make sure you ran setup_database.sql in phpMyAdmin
- **Login not working**: Confirm the database was created correctly
