# TIPid Database Setup Guide

## Overview
TIPid has been converted from a localStorage-based app to a **database-backed application** using MySQL and PHP.

---

## Setup Instructions

### 1. **Create MySQL Database**

Run the following SQL to create the database and tables:

```sql
CREATE DATABASE IF NOT EXISTS TIPid;

USE TIPid;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  monthly_income DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(80) NOT NULL,
  icon VARCHAR(4) NOT NULL DEFAULT '📦',
  budget_limit DECIMAL(10,2) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE expenses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  note VARCHAR(200) DEFAULT NULL,
  date DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### 2. **Configure Database Connection**

The database connection is defined in [`db.php`](db.php):

```php
$DB_HOST = 'localhost';    // Your MySQL host
$DB_USER = 'root';         // Your MySQL username
$DB_PASS = '';             // Your MySQL password
$DB_NAME = 'TIPid';        // Database name
```

**Update these credentials to match your MySQL setup.**

### 3. **Update Frontend Scripts**

All HTML pages now use the database-backed JavaScript:

```html
<script src="../public/js/app-db.js"></script>
```

This replaces the old localStorage-only version.

### 4. **Start XAMPP**

```bash
# Start Apache + MySQL
xampp start
```

### 5. **Access the App**

Navigate to: `http://localhost/TIPid/`

---

## API Endpoints

### Authentication (`api/auth.php`)

| Action | Method | Description |
|--------|--------|-------------|
| `register` | POST | Create new account |
| `login` | POST | Login user |
| `logout` | GET | Logout user |

**Example:**
```javascript
const result = await Auth.register({ name: 'Juan', email: 'juan@email.com', password: 'pass123' });
```

### Categories (`api/categories.php`)

| Action | Method | Description |
|--------|--------|-------------|
| `getAll` | GET | Get all user categories |
| `add` | POST | Add new category |
| `update` | POST | Update category |
| `delete` | POST | Delete category |

### Expenses (`api/expenses.php`)

| Action | Method | Description |
|--------|--------|-------------|
| `getAll` | GET | Get all user expenses |
| `add` | POST | Add new expense |
| `update` | POST | Update expense |
| `delete` | POST | Delete expense |

### User (`api/user.php`)

| Action | Method | Description |
|--------|--------|-------------|
| `getCurrent` | GET | Get current user profile |
| `updateProfile` | POST | Update name/income |
| `changePassword` | POST | Change password |
| `deleteAccount` | POST | Delete account & all data |

---

## File Structure

```
c:\xampp\htdocs\TIPid\
├── db.php                      # Database connection
├── database.sql                # SQL schema (reference)
├── index.php                   # Login page
├── Authenticator/
│   ├── register.php           # Registration page
│   └── Login.php              # (Empty placeholder)
├── pages/                      # App pages (dashboard, expenses, etc.)
├── api/                        # Backend API endpoints
│   ├── auth.php               # Authentication
│   ├── categories.php         # Categories CRUD
│   ├── expenses.php           # Expenses CRUD
│   └── user.php               # User profile
└── public/
    ├── css/style.css          # Styling
    └── js/
        ├── app-db.js          # Database-backed JS
        ├── app.js             # Old localStorage version (deprecated)
        └── nav.js             # Navigation
```

---

## Key Changes from localStorage Version

### Before (localStorage)
```javascript
const user = Storage.get(KEYS.USER);
Categories.add({ name: 'Food', icon: '🍚' });
```

### After (Database)
```javascript
const user = Auth.currentUser();
const result = await Categories.add({ name: 'Food', icon: '🍚' });
```

**Important:** All API calls are now **async** and use **`await`**.

---

## Security Notes

1. **Password Hashing:** Uses `PASSWORD_BCRYPT` - never stored in plaintext
2. **Session Management:** Uses PHP `$_SESSION` - persists across pages
3. **Input Validation:** All inputs validated on backend before database operations
4. **SQL Injection Protection:** Uses prepared statements with parameter binding
5. **Foreign Keys:** Enforce data integrity (deleting user cascades to categories/expenses)

---

## Troubleshooting

### "Database connection failed"
- Check MySQL is running: `xampp control`
- Verify credentials in `db.php`
- Check database "TIPid" exists

### "Not authenticated"
- Users must login first
- Session data is cleared on logout
- API endpoints require active session

### CORS Errors
- All API calls are same-origin (same domain)
- No CORS configuration needed for localhost

### 404 on API calls
- Verify file paths in `apiCall()` function
- Ensure `api/` folder exists and files are accessible

---

## Next Steps

1. ✅ Create database and import schema
2. ✅ Update `db.php` with your credentials
3. ✅ Start XAMPP
4. ✅ Test registration and login at `http://localhost/TIPid/`
5. ✅ Create categories and log expenses

**Questions?** Check the API endpoints in the `api/` folder for full implementation details.
