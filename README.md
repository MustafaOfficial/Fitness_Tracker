# Personal Fitness Tracker

A web-based fitness tracking application with role-based access control.

## Project Information
- **Group ID**: F25PROJECT7E8A5
- **Version**: 1.0
- **Supervisor**: Muhammad Zafar Nazir

## Features
- Multi-role user system (Admin, Trainer, Registered User, Unregistered User)
- Activity logging (workouts, meals, water intake)
- Progress tracking with charts
- Trainer-user feedback system
- Admin content management

## Technology Stack
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript
- **Server**: Apache (XAMPP/WAMP)

## Installation

### Prerequisites
- XAMPP/WAMP installed
- PHP 7.4 or higher
- MySQL 5.7 or higher

### Setup Steps

1. **Clone/Copy Project**
   ```bash
   Copy this folder to: C:/xampp/htdocs/p-tracker
   ```

2. **Database Setup**
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create new database: `fitness_tracker_db`
   - Import: `database/database_setup.sql` (includes schema + sample data)

3. **Configuration**
   - Configuration file `config/config.php` is already created
   - Update database credentials if needed in `config/config.php`

4. **Access Application**
   - Open browser: http://localhost/p-tracker

## Default Login Credentials

> **Password for all accounts: `password123`**

| Role    | Email                |
|---------|----------------------|
| Admin   | admin@fitness.com    |
| Admin   | admin2@fitness.com   |
| Trainer | trainer@fitness.com  |
| Trainer | trainer2@fitness.com |
| User    | user@fitness.com     |
| User    | user2@fitness.com    |

See `SUPERVISOR_SETUP.md` for the full list of test accounts.

## Project Structure
```
p-tracker/
├── assets/              # Static files (CSS, JS, images)
├── config/              # Configuration files
├── database/            # Database setup SQL
├── error-pages/         # 403, 404, 500 error pages
├── includes/            # Reusable PHP components
├── modules/             # Feature modules (admin, trainer, user)
├── public/              # Public-facing pages
└── index.php            # Application entry point
```

See `STRUCTURE.md` for the full detailed file tree.

## Development Guidelines
- Follow MVC-like separation
- Use prepared statements for all database queries
- Validate all user inputs
- Hash passwords using bcrypt
- Implement proper error handling

## Security Notes
- Change default passwords immediately after importing sample data
- Use HTTPS in production (uncomment the HTTPS redirect rules in `.htaccess`)
- Keep `config/config.php` and `.env` secure and out of version control
- Regular security updates

## FYP Deployment Quick-Guide (Shared Hosting / VPS)

1. **Upload Project Files:** Upload the project folder to your host's web root (e.g., `public_html/` or `/var/www/html/`).
2. **Create `.env`:** Copy `.env.example` to `.env` and set your production database credentials (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`), `DEBUG_MODE=false`, and `APP_URL` (optional; auto-detected if omitted).
3. **Import Database:** In phpMyAdmin (or MySQL CLI), select your host database and import `database/database_setup.sql`.
4. **Directory Permissions:** Ensure `logs/` is writable by the web server (e.g., `750` or `755`).
5. **Enable HTTPS & Subdirectory Error Pages:**
   - If SSL is active, uncomment the `RewriteCond` / `RewriteRule` HTTPS block at the top of `.htaccess`.
   - If hosted in a subdirectory (e.g., `/p-tracker`), prepend `/p-tracker` to the `ErrorDocument` paths in `.htaccess`.

## Support
For issues or questions, contact your supervisor or teaching assistant.
