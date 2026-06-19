# Rent Management System
PHP + MySQL Admin System for managing 4 rooms and monthly bills.

---

## FOLDER STRUCTURE

```
rent-system/
├── config.php          # DB config + shared functions
├── index.php           # Entry point (redirects to login or dashboard)
├── dashboard.php       # Shows 4 rooms overview
├── tenant.php          # Bill entry form + bill history per room
├── save_bill.php       # Handles bill save + payment toggle
├── database.sql        # SQL to set up DB tables
├── auth/
│   ├── login.php       # Admin login page
│   └── logout.php      # Destroys session, redirects to login
└── README.md
```

---

## SETUP INSTRUCTIONS

### 1. Requirements
- PHP 7.4+ with mysqli extension
- MySQL 5.7+ or MariaDB
- Apache or Nginx web server (XAMPP/WAMP/LAMP works)

### 2. Database Setup
1. Open phpMyAdmin or MySQL CLI
2. Run the contents of `database.sql`
   ```sql
   SOURCE /path/to/database.sql;
   ```
   This creates:
   - `rent_management` database
   - `admin` table with default login
   - `tenants` table (4 rooms pre-loaded)
   - `bills` table

### 3. Configure Database Connection
Edit `config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Your MySQL username
define('DB_PASS', '');           // Your MySQL password
define('DB_NAME', 'rent_management');
```

### 4. Deploy Files
Place the `rent-system/` folder in your web server's root:
- XAMPP: `C:/xampp/htdocs/rent-system/`
- WAMP: `C:/wamp/www/rent-system/`
- Linux: `/var/www/html/rent-system/`

### 5. Access the System
Open your browser: `http://localhost/rent-system/`

---

## DEFAULT LOGIN
| Field    | Value     |
|----------|-----------|
| Username | admin     |
| Password | admin123  |

---

## ROOM RENT (FIXED, NOT EDITABLE)
| Room   | Rent   |
|--------|--------|
| Room 1 | Rs. 3500 |
| Room 2 | Rs. 3500 |
| Room 3 | Rs. 3500 |
| Room 4 | Rs. 3000 |

---

## ELECTRICITY RATE
- Fixed rate: **Rs. 15 per unit**
- Electricity Bill = Units × 15

---

## BILL CALCULATION
Total = Rent + Internet + Water + Electricity Bill

---

## NEPALI MONTHS SUPPORTED (2083)
Baishakh, Jestha, Ashadh, Shrawan, Bhadra, Ashwin,
Kartik, Mangsir, Poush, Magh, Falgun, Chaitra

---

## FEATURES
- Admin login with session management
- 4 fixed rooms with fixed rents
- Monthly bill entry (internet, water, electricity)
- Auto-calculation of electricity bill and total
- Payment status tracking (Paid/Unpaid)
- Toggle payment status from bill history
- Bill history per room
- Prevents duplicate bills for same month/room

---

## CHANGING ADMIN PASSWORD
Run this in MySQL to update the password hash:
```sql
USE rent_management;
UPDATE admin SET password = '$2y$10$YOUR_HASH_HERE' WHERE username = 'admin';
```

Generate a new hash in PHP:
```php
echo password_hash('your_new_password', PASSWORD_DEFAULT);
```
