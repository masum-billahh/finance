# Azura — Financial Dashboard
## Setup Guide

### 1. Database
- Open phpMyAdmin on your cPanel
- Create a new database: `azura_finance`
- Import `sql/schema.sql` (copy-paste or import file)
- This creates all tables + seeds default categories, partners, and admin user

### 2. Upload files
Upload to your subdomain (e.g. `finance.yourdomain.com`):
```
/public_html/
  index.html        ← frontend
  api/
    config.php
    auth.php
    summary.php
    expenses.php
    sales.php
    investments.php
    categories.php
```

### 3. Edit config.php
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'azura_finance');
define('DB_USER', 'your_cpanel_db_user');   // from cPanel → MySQL Databases
define('DB_PASS', 'your_db_password');
```

### 4. Edit index.html
Change the API base URL at the top of the <script>:
```js
const API = 'https://finance.yourdomain.com/api';
```

### 5. Change admin password
The default password is `admin123`. Change it:
- Open phpMyAdmin → azura_finance → users table
- Run this SQL (replace `newpassword`):
```sql
UPDATE users
SET pass_hash = '$2y$10$' || SUBSTRING(MD5(RAND()), 1, 22) -- use php hash_password instead
WHERE username = 'admin';
```
Or easier — create a one-time PHP file `set-password.php`:
```php
<?php
require 'api/config.php';
$hash = password_hash('your_new_password', PASSWORD_DEFAULT);
db()->prepare("UPDATE users SET pass_hash=? WHERE username='admin'")->execute([$hash]);
echo "Done. Delete this file now.";
```
Run it once, then delete it.

### 6. Update partners
Edit the partner names/colors in phpMyAdmin → partners table,
or update the seed data in schema.sql before importing.

---

### API Endpoints
| Endpoint | Methods | Description |
|---|---|---|
| `/api/auth.php?action=login` | POST | Login |
| `/api/auth.php?action=logout` | POST | Logout |
| `/api/summary.php` | GET | KPIs + monthly + by category |
| `/api/expenses.php` | GET, POST, DELETE | Expenses CRUD |
| `/api/sales.php` | GET, POST, DELETE | Sales CRUD |
| `/api/investments.php` | GET, POST, DELETE | Partner contributions |
| `/api/categories.php` | GET | List categories |
