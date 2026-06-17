# TIPid Login Troubleshooting Guide

## ✅ Quick Start - Follow These Steps

### Step 1: Initialize the Database

1. Open your browser and go to: **http://localhost/TIPid/setup.php**
2. You should see green checkmarks (✓) for all tables created
3. If you see errors, check that:
   - XAMPP is running (both Apache and MySQL)
   - MySQL password is blank (root user with no password)

### Step 2: Test Database Connection

Go to: **http://localhost/TIPid/api/debug.php?action=test**

You should see something like:
```json
{
  "ok": true,
  "database": {
    "status": "Connected"
  },
  "tables": {
    "users": "Exists",
    "categories": "Exists",
    "expenses": "Exists"
  }
}
```

**If you see "Failed" or "Missing":**
- Run setup.php again
- Check that MySQL is running: `xampp control panel`

### Step 3: Create a Test User

Go to: **http://localhost/TIPid/api/debug.php?action=test-register**

Copy the email and password shown. You'll use this to test login.

### Step 4: Try Logging In

1. Go to: **http://localhost/TIPid/**
2. Click "Create one free" to register a new account, OR
3. Use the test credentials from Step 3 to log in

---

## 🔧 Troubleshooting

### Problem: "Database connection failed"

**Solution:**
- Make sure MySQL is running in XAMPP
- Check that database name is `tipid` (lowercase)
- Verify credentials in `db.php`:
  ```php
  $DB_HOST = 'localhost';
  $DB_USER = 'root';
  $DB_PASS = '';  // Empty password
  $DB_NAME = 'tipid';
  ```

### Problem: "Method not allowed" or API errors

**Solution:**
- Make sure your fetch requests are using POST for login/register
- Check browser console (F12) for errors
- Go to debug endpoint: `http://localhost/TIPid/api/debug.php?action=test`

### Problem: Login shows "No account found"

**Solution:**
- Make sure you registered first OR use the test user from `debug.php?action=test-register`
- Check that the email is correct
- Verify users table has data: Check phpMyAdmin

### Problem: "Not authenticated" errors on Dashboard

**Solution:**
- Session might have expired
- Log out completely and log back in
- Clear browser cookies: Settings → Privacy → Clear Cookies
- Or use incognito/private window

### Problem: Blank page or JavaScript errors

**Solution:**
1. Open Developer Tools (F12)
2. Go to Console tab
3. Look for red error messages
4. Common issues:
   - API path wrong (should be `../api` from pages)
   - Database not initialized
   - Session not starting

---

## 📋 Checklist

Before logging in, verify ALL of these:

- [ ] XAMPP is running (Apache + MySQL green)
- [ ] Setup page ran successfully: `http://localhost/TIPid/setup.php`
- [ ] Database test shows "Connected": `http://localhost/TIPid/api/debug.php?action=test`
- [ ] All 3 tables exist (users, categories, expenses)
- [ ] You created a test user or registered a new account
- [ ] Browser console (F12) shows no red errors
- [ ] Cookies are enabled in your browser

---

## 🚀 Quick Commands

**Start XAMPP (Windows):**
```bash
# Or use XAMPP control panel GUI
cd C:\xampp
apache_start.bat
mysql_start.bat
```

**Access MySQL directly (check data):**
```bash
cd C:\xampp\mysql\bin
mysql -u root -p  # Press Enter (no password)

# Then in MySQL:
USE tipid;
SELECT * FROM users;
```

---

## 📊 Database Structure

After running `setup.php`, you should have:

**users table:**
```
id, name, email (UNIQUE), password_hash, monthly_income, created_at
```

**categories table:**
```
id, user_id (FK), name, icon, budget_limit, created_at
```

**expenses table:**
```
id, user_id (FK), category_id (FK), amount, note, date, created_at
```

---

## ⚠️ Important Notes

1. **Never commit sensitive data** - `db.php` should be in `.gitignore`
2. **Update credentials** if you change MySQL password
3. **Delete `setup.php`** after initial setup for security
4. **Delete `api/debug.php`** after testing
5. Session storage uses browser cookies - clearing them logs you out

---

## Need More Help?

1. Check `DATABASE_SETUP.md` for schema details
2. Review error messages in browser console (F12)
3. Test API directly: `http://localhost/TIPid/api/auth.php?action=login` (POST with JSON)
4. Verify all files are in correct locations (check folder structure in VS Code)

