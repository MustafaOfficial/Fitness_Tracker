# Personal Fitness Tracker — Supervisor Setup Guide

## Prerequisites

Make sure you have **XAMPP** installed on your computer.  
Download from: [https://www.apachefriends.org](https://www.apachefriends.org)

---

## Step 1 — Copy the Project

Copy the entire `p-tracker` folder into your XAMPP's `htdocs` directory:

```
C:\xampp\htdocs\p-tracker\
```

---

## Step 2 — Start XAMPP Services

1. Open **XAMPP Control Panel**
2. Click **Start** next to **Apache**
3. Click **Start** next to **MySQL**

---

## Step 3 — Import the Database

1. Open your browser and go to: **http://localhost/phpmyadmin**
2. Click **"New"** on the left sidebar
3. Enter database name: `fitness_tracker_db` → Click **Create**
4. Select `fitness_tracker_db` from the left sidebar
5. Click the **"Import"** tab at the top
6. Click **"Choose File"** and select this file:
   ```
   p-tracker/database/database_setup.sql
   ```
7. Scroll down and click **"Go"**
8. You should see: *"Database setup complete!"*

---

## Step 4 — Configure the Project

1. Go to the `p-tracker/config/` folder.
2. **If `config.php` is missing** (this can happen if the project was shared via Git):
   - Make a copy of `config.sample.php`
   - Rename the copy to `config.php`
3. The default settings work for standard XAMPP with no changes needed.
4. **Only if your MySQL has a password**, open `config.php` and update line 10:
   ```php
   define('DB_PASS', 'your_mysql_password_here');
   ```

---

## Step 5 — Run the Project

Open your browser and go to:

**http://localhost/p-tracker**

---

## Test Accounts

> **Password for all accounts: `password123`**

| Role    | Email                   |
|---------|-------------------------|
| Admin   | admin@fitness.com       |
| Admin   | admin2@fitness.com      |
| Trainer | trainer@fitness.com     |
| Trainer | trainer2@fitness.com    |
| Trainer | trainer3@fitness.com    |
| User    | user@fitness.com        |
| User    | user2@fitness.com       |
| User    | user3@fitness.com       |
| User    | user4@fitness.com       |
| User    | user5@fitness.com       |

---

## Troubleshooting

| Problem | Solution |
|---------|----------|
| "Database connection failed" | Make sure MySQL is started in XAMPP |
| "Table not found" error | Re-import `database_setup.sql` from scratch |
| Page shows PHP errors | Make sure Apache is started in XAMPP |
| Images not showing | Make sure the `uploads/` folder exists inside `p-tracker/` |
