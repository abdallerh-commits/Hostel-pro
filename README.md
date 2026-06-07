# 🏠 Hostel Pro – Hostel Management System

Hostel Pro automates hostel allocation using a constraint-based algorithm. Built with PHP, MySQL, and vanilla JavaScript.

---

## 📁 Project Files

```
hostel-pro/
├── ajax.php           # Backend logic
├── config.php         # Database connection
├── dashboard.php      # Main interface
├── index.php          # Landing page
├── logout.php         # Session cleanup
├── script.js          # Frontend JavaScript
├── style.css          # Styling
├── schema.sql         # Database schema
└── uploads/           # Profile photos folder
```

---

## ⚡ Quick Setup (5 Minutes)

### 1. Start Your Web Server

Download and install XAMPP from [Apache Friends](https://www.apachefriends.org/). Open XAMPP Control Panel and click "Start" for both Apache and MySQL.

### 2. Place Project in Web Root

Copy the `hostel-pro` folder to your web server's root directory:

- **Windows**: `C:\xampp\htdocs\hostel-pro`
- **macOS/Linux**: `/opt/lampp/htdocs/hostel-pro`

### 3. Create Database

Open `http://localhost/phpmyadmin` in your browser. Create a new database named `hostel_pro` with collation `utf8mb4_general_ci`. Click on the database, go to Import, select `schema.sql` from your project folder, and click Go.

### 4. Verify Database Connection

Open `config.php` and confirm these settings match your MySQL installation:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'hostel_pro');
define('DB_USER', 'root');
define('DB_PASS', '');
```

If you set a MySQL password during XAMPP setup, enter it in `DB_PASS`.

### 5. Run the Application

Open your browser and visit `http://localhost/hostel-pro`. You should see the homepage.

To test as admin, click Login and enter:

- **Email**: admin@hostelpro.com
- **Password**: Admin@123

If you can log in and see the dashboard, the system is working.

---

## 🛠️ Tech Stack

- **Backend**: PHP (no framework)
- **Database**: MySQL with PDO
- **Frontend**: HTML5, CSS3, JavaScript
- **Server**: Apache (XAMPP)

---

## 🚀 Common Issues

**Database connection fails**: Make sure MySQL is running in XAMPP Control Panel.

**Login fails**: Verify the admin account exists in phpMyAdmin. If missing, insert it manually with email `admin@hostelpro.com` and status `active`.

**Photos don't upload**: Create an `uploads` folder in the project root and ensure it has write permissions.

**CSRF token error**: Clear browser cookies and refresh the page.

**Allocation times out**: If you have more than 500 students, increase `max_execution_time` in `php.ini` to 300 seconds.

---

## 📝 Default Login

- **Email**: admin@hostelpro.com
- **Password**: Admin@123

---

## 📚 Full Documentation

See `HOSTEL_PRO_UPDATED.docx` for complete project report and testing results.
