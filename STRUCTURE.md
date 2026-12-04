# Project Structure

```
p-tracker/
│
├── assets/                          # Static assets
│   ├── css/
│   │   ├── style.css               # Main styles
│   │   └── responsive.css          # Responsive design
│   ├── js/
│   │   └── main.js                 # Main JavaScript
│   └── card-images/                 # Routine/tip card images
│
├── config/                          # Configuration files
│   ├── config.php                  # Active configuration (DB credentials, settings)
│   ├── config.sample.php           # Sample config (copy this if config.php is missing)
│   └── Database.php                # Singleton PDO database class
│
├── database/                        # Database files
│   └── database_setup.sql           # Complete DB setup: schema + sample data (import this)
│
├── error-pages/                     # HTTP error pages
│   ├── 403.php                     # Forbidden
│   ├── 404.php                     # Not found
│   └── 500.php                     # Server error
│
├── includes/                        # Shared PHP components
│   ├── init.php                    # App initialization (session, DB, helpers)
│   ├── functions.php               # 28+ helper functions (auth guards, rendering, logging)
│   ├── header.php                  # Role-based navigation header
│   └── footer.php                  # Page footer
│
├── modules/                         # Role-based feature modules
│   │
│   ├── admin/                      # Admin panel (role: admin)
│   │   ├── dashboard.php           # Admin dashboard with system statistics
│   │   ├── users.php               # User CRUD (add, edit, delete, role/status management)
│   │   ├── trainers.php            # Trainer management (specialization, bio, certification)
│   │   ├── routines.php            # View all routines + statistics
│   │   ├── edit-routine.php        # Create and edit routines
│   │   ├── tips.php                # Fitness tips CRUD (add, edit, delete, featured toggle)
│   │   ├── logs.php                # Activity logs and user feedback viewer
│   │   └── reports.php             # System-wide usage and performance reports
│   │
│   ├── trainer/                    # Trainer panel (role: trainer)
│   │   ├── dashboard.php           # Trainer dashboard with stats and recent feedback
│   │   ├── routines.php            # Manage own routines
│   │   ├── create-routine.php      # Create and edit a routine with exercises
│   │   └── feedback.php            # View and reply to user feedback on routines
│   │
│   └── user/                       # User panel (role: user)
│       ├── dashboard.php           # User dashboard with stats and active routines
│       ├── activities.php          # Log workouts, meals, and water intake
│       ├── progress.php            # Progress charts (Chart.js) — weekly/monthly
│       ├── routines.php            # Browse public routines (redirect stub)
│       ├── routine-details.php     # View routine details, exercises, and submit feedback
│       └── profile.php             # Edit personal info, fitness metrics, password
│
├── public/                          # Public-facing pages (no login required)
│   ├── login.php                   # Login page
│   ├── register.php                # Registration page
│   ├── logout.php                  # Logout handler
│   ├── tips.php                    # Browse fitness tips (with modal view, search, filter)
│   ├── routines.php                # Browse public routines (follow for logged-in users)
│   ├── routine-details.php         # View routine details and community feedback
│   ├── about.php                   # About the project
│   └── increment-tip-view.php      # AJAX endpoint to increment tip view count
│
├── logs/                            # Application logs (auto-generated, not committed)
│
├── .htaccess                        # Apache URL rewriting and error page routing
├── .gitignore                       # Git ignore rules
├── index.php                        # Landing page / application entry point
├── README.md                        # Project overview and quick-start
├── STRUCTURE.md                     # This file
└── SUPERVISOR_SETUP.md              # Setup guide for supervisor (import DB, run project)
```

## Role Access Summary

| Role | Module | Key Features |
|---|---|---|
| **Admin** | `modules/admin/` | Manage users, trainers, routines, tips, view logs & reports |
| **Trainer** | `modules/trainer/` | Create/manage own routines, respond to user feedback |
| **User** | `modules/user/` | Log activities, track progress, follow routines, give feedback |
| **Public** | `public/` | Browse tips and routines without login |

## Database

A single SQL file handles everything:

```
database/database_setup.sql
```

It creates the database, all 15 tables, 3 views, 4 triggers, and inserts sample data with 10 test accounts (2 admins, 3 trainers, 5 users). Password for all: `password123`.
