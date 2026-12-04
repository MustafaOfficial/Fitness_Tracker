# Deployment Readiness Implementation Plan

**Project:** Personal Fitness Tracker (`p-tracker`)  
**Goal:** Resolve all production deployment blockers, security vulnerabilities, database portability issues, and broken UI/functionality before deploying to production.

---

## Execution & Review Rules (For Every Step)

1. **One Step Per Turn:** Implement **only one step** at a time in the order listed below.
2. **Stop After Each Step:** Stop the response immediately after completing the current step and wait for explicit user review and approval before starting the next step.
3. **Check Off Tasks & Update This File:** After completing each task inside a step, change `- [ ]` to `- ✅`, update the step's **Status** (`Pending` → `In Progress` → `Completed`), and record the files changed and verification results in the **Review Log** under that step.
4. **Verify Before Stopping:** Run `php -l` on all modified/created PHP files (and any relevant verification checks) before ending the turn.
5. **Summary for Review:** At the end of each step's response, list the exact files changed, key modifications made, verification output, and ask the user whether to proceed to the next step.

---

## Progress Overview

| Step   | Title                                                       | Status    |
| :----- | :---------------------------------------------------------- | :-------- |
| Step 1 | Environment Configuration & Server Hardening                | Completed |
| Step 2 | Session Security, Auth Hardening & Remember-Me Cleanup      | Completed |
| Step 3 | CSRF Protection & Converting GET State Mutations to POST    | Skipped   |
| Step 4 | Database Portability, Missing Procedure & SQL Compatibility | Completed |
| Step 5 | Output Escaping & Missing Public Pages                      | Completed |
| Step 6 | Final Verification & Pre-Deployment Checklist               | Completed |
| Step 7 | File Upload Dead Code Removal                               | Completed |

---

## Step 1: Environment Configuration & Server Hardening

**Status:** Completed

### Tasks

- ✅ Refactor `config/config.php` and `config/config.sample.php` to support environment variables / `.env` overrides (DB host, port, user, pass, name, `APP_URL`, `DEBUG_MODE`), defaulting `DEBUG_MODE` safely when not in local dev.
- ✅ Add an `.env.example` template with documented production variables (without real secrets) and ensure `.gitignore` ignores `.env`, `config/config.php`, `logs/*.log`, and `uploads/*`.
- ✅ Update `.htaccess`:
  - Replace Apache 2.2 `Order allow,deny` / `Deny from all` with Apache 2.4 `Require all denied` (with fallback if needed).
  - Fix `<IfModule mod_php7.c>` and remove the literal `/path/to/php-error.log` placeholder.
  - Fix hardcoded `/p-tracker/error-pages/...` `ErrorDocument` paths so deployment works both at domain root and subdirectories.
  - Block direct web access to `config.sample.php`, `.md` documentation files, and `database/` SQL files.
  - Include a clean production HTTPS redirect block (documented/ready for SSL termination).
- ✅ Create `uploads/.htaccess` to prevent script execution (`.php`, `.phtml`, etc.) inside uploaded files.
- ✅ Remove the unused empty `New folder/` directory and ensure `logs/` error logging works reliably when `DEBUG_MODE` is `false`.

### Review Log (Step 1)

**Modified:**

- `config/config.php` — Added `.env` loader, `app_env()`, dynamic `detectAppUrl()`, `DB_PORT`, safe `DEBUG_MODE = false` default, and `logs/` setup.
- `config/config.sample.php` — Mirrored env-aware configuration template.
- `config/Database.php` — Added `DB_PORT` to PDO MySQL DSN.
- `.gitignore` — Ignored `.env.*` (keeping `.env.example`) and tracked `uploads/.htaccess` + upload subfolders.
- `.htaccess` — Added Apache 2.4 `Require all denied` (2.2 fallback), blocked internal dirs/files, fixed `ErrorDocument` & HTTPS snippet.

**Created:**

- `.env.example` — Documented production environment variables without real secrets.
- `uploads/.htaccess` — Disabled PHP/CGI/script execution inside `uploads/`.


**Removed:**

- `New folder/` — Deleted unused empty directory.

**Verification:**

- `php -l` passed on `config/config.php`, `config/config.sample.php`, and `config/Database.php`.
- CLI smoke test confirmed constants: `APP_ENV = 'production'`, `DEBUG_MODE = false`, `APP_URL = 'http://localhost/p-tracker'`, `DB_HOST = 'localhost'`, `DB_PORT = '3306'`, `BASE_PATH = 'C:/xampp/htdocs/p-tracker/'`.

---

## Step 2: Session Security, Auth Hardening & Remember-Me Cleanup

**Status:** Completed

### Tasks

- ✅ Configure secure session cookie parameters (`httponly`, `samesite => 'Lax'`, `secure` when HTTPS is active, `session.use_strict_mode = 1`) in `includes/init.php` before `session_start()`.
- ✅ Call `session_regenerate_id(true)` upon successful login in `public/login.php` and upon registration in `public/register.php`.
- ✅ Fix or remove the non-functional `remember_token` cookie in `public/login.php` and `public/logout.php` (if kept, implement hashed DB-backed selector/validator tokens with `HttpOnly`/`Secure`/`SameSite`; otherwise remove the dead/insecure cookie and checkbox).
- ✅ Add basic brute-force / rate limiting on `public/login.php` (and registration throttling if appropriate) using session/activity tracking.
- ✅ Align password minimum length in `modules/user/profile.php` to use `PASSWORD_MIN_LENGTH` (8) consistently with `config/config.php` and `public/register.php`.

### Review Log (Step 2)

**Modified:**

- `includes/init.php` — Enforced `use_strict_mode`, `use_only_cookies`, `httponly`, `samesite=Lax`, HTTPS `secure`, and idle timeout.
- `includes/functions.php` — Added `getClientIp()`, `mutateRateLimitAttempts()`, `checkRateLimit()`, `recordRateLimitAttempt()`, and `clearRateLimit()`.
- `public/login.php` — Removed dead `remember_token` cookie & checkbox; added `session_regenerate_id(true)` and IP/email rate limiting.
- `public/register.php` — Added IP registration rate limiting and `session_regenerate_id(true)` on auto-login.
- `public/logout.php` — Expired session cookie with cookie params, cleared legacy `remember_token`, and regenerated ID for flash message.
- `modules/user/profile.php` — Aligned password minimum validation and HTML `minlength`/helper text to `PASSWORD_MIN_LENGTH` (8).
- `.gitignore` — Ignored `logs/ratelimit/` runtime rate-limit files.

**Verification:**

- `php -l` passed with 0 syntax errors on `includes/init.php`, `includes/functions.php`, `public/login.php`, `public/register.php`, `public/logout.php`, and `modules/user/profile.php`.
- PHP CLI test verified `checkRateLimit()`, `recordRateLimitAttempt()`, and `clearRateLimit()` block at 5 attempts and reset cleanly on clear.

---

## Step 3: CSRF Protection & Converting GET State Mutations to POST

**Status:** Skipped

### Tasks

- [ ] Add CSRF helper functions (`csrfToken()`, `csrfField()`, `verifyCsrfToken()`) in `includes/functions.php` using `hash_equals()`.
- [ ] Enforce CSRF validation on all `POST` handlers in `public/` (`login.php`, `register.php`, `routine-details.php`, `increment-tip-view.php`) and include the CSRF token in all HTML forms and the AJAX call in `public/tips.php`.
- [ ] Enforce CSRF validation on all `POST` handlers in `modules/admin/*`, `modules/trainer/*`, and `modules/user/*`, and include `csrfField()` in every form.
- [ ] Convert all state-changing `GET` actions to `POST` forms with CSRF tokens:
  - `modules/admin/users.php` (delete)
  - `modules/admin/trainers.php` (delete)
  - `modules/admin/routines.php` (delete)
  - `modules/admin/tips.php` (delete)
  - `modules/trainer/routines.php` (delete)
  - `modules/trainer/feedback.php` (mark_reviewed + validate/encode `status` redirect parameter)
  - `modules/user/routine-details.php`, `public/routine-details.php`, and `includes/functions.php` (`renderRoutineCard` follow/unfollow actions)

### Review Log (Step 3)

- **Status Note:** Skipped by user request ("skip section as of now"). Revisit before production deployment.

---

## Step 4: Database Portability, Missing Procedure & SQL Compatibility

**Status:** Completed (FYP Scope — sample demo seed data retained)

### Tasks

- ✅ Fix the missing `sp_update_trainer_rating` call in `modules/user/routine-details.php` and `public/routine-details.php` by adding a shared helper (`updateTrainerRating($db, $trainerId)`) in `includes/functions.php` so trainer ratings and review counts update reliably without requiring stored-procedure privileges.
- ✅ Make `database/database_setup.sql` portable for shared/managed MySQL hosts (while keeping sample FYP demo data intact):
  - ✅ Remove hardcoded `DEFINER='root'@'localhost'` / `SQL SECURITY DEFINER` from `view_popular_routines`, `view_trainer_performance`, and `view_user_statistics`.
  - ✅ Remove or comment out forced `CREATE DATABASE IF NOT EXISTS fitness_tracker_db` and `USE fitness_tracker_db` so phpMyAdmin / cPanel imports work on pre-created host databases.
  - [ ] _(Deferred for FYP)_ Separate clean schema (`database/schema.sql`) from demo/seed data (`database/seed_dev.sql`) so production deploys do not seed default `password123` accounts.
- ✅ Fix `ONLY_FULL_GROUP_BY` SQL violations in `includes/functions.php` (`getRoutinesData`), `modules/admin/reports.php` (`$mostActiveUsers` and `$topTrainers`), and `modules/trainer/routines.php` (`$routines`).
- ✅ Guard all `Database::selectOne()` and `Database::select()` callers against `false`/`null` returns in `modules/admin/dashboard.php`, `modules/admin/reports.php`, `modules/trainer/dashboard.php`, `modules/user/dashboard.php`, and `modules/user/progress.php`.

### Review Log (Step 4)

**Modified:**

- `database/database_setup.sql` — Commented out `CREATE DATABASE` & `USE` statements (kept demo data); switched views to `SQL SECURITY INVOKER` without `DEFINER`.
- `includes/functions.php` — Removed unnecessary `GROUP BY wr.routine_id` in `getRoutinesData()`, guarded `$followedRoutines`, and added `updateTrainerRating()`.
- `modules/user/routine-details.php` — Replaced missing `CALL sp_update_trainer_rating(?)` with `updateTrainerRating($db, $trainerId)` on insert & update.
- `public/routine-details.php` — Replaced missing `CALL sp_update_trainer_rating(?)` with `updateTrainerRating($db, $trainerId)` on insert & update.
- `modules/trainer/routines.php` — Replaced `GROUP BY` + joins with correlated subqueries for `ONLY_FULL_GROUP_BY` compliance.
- `modules/trainer/dashboard.php` — Replaced `GROUP BY` + join with correlated subquery; guarded `$trainerInfo` and query results.
- `modules/admin/reports.php` — Updated `$mostActiveUsers` and `$topTrainers` `GROUP BY` clauses; guarded all `selectOne()`/`select()` calls.
- `modules/admin/dashboard.php` — Guarded `selectOne()`/`select()` calls against `false`/`null`.
- `modules/user/dashboard.php` — Guarded `selectOne()`/`select()` calls against `false`/`null`.
- `modules/user/progress.php` — Guarded `select()` calls against `false`/`null`.

**Verification:**

- `php -l` passed with 0 syntax errors across all 9 modified PHP files.
- Verified no active `DEFINER`, `CREATE DATABASE`, `USE `, or `sp_update_trainer_rating` calls remain.

---

## Step 5: Output Escaping & Missing Public Pages

**Status:** Completed

### Tasks

- ✅ Separate input trimming/normalization (`cleanInput()`) from HTML output escaping (`e()`), fix double-encoding (`htmlspecialchars(sanitize(...))` in `public/tips.php`, `public/routines.php`, and `sanitize()` `double_encode = false`), and fix flash error `<br>` rendering in `includes/header.php` (covering `modules/user/profile.php`, `modules/admin/users.php`, and all other `implode('<br>', $errors)` callers).
- ✅ Create clean, consistent public pages (using `includes/header.php` and `includes/footer.php`) for all missing pages linked from `public/login.php`, `public/register.php`, and `includes/footer.php`:
  - ✅ `public/forgot-password.php` (password-reset notice / admin-assisted reset instructions since SMTP is not configured)
  - ✅ `public/privacy.php`
  - ✅ `public/terms.php`
  - ✅ `public/contact.php`
  - ✅ `public/faq.php`

### Review Log (Step 5)

**Created:**

- `public/forgot-password.php` — Password reset request notice & admin-assisted instructions (no SMTP required).
- `public/contact.php` — Public contact form and support details.
- `public/faq.php` — Public FAQ page covering registration, logging, routines, and password help.
- `public/privacy.php` — Public Privacy Policy page.
- `public/terms.php` — Public Terms of Service page.


**Modified:**

- `includes/functions.php` — Added `cleanInput()` and `e()`, set `double_encode = false` on `sanitize()`, and updated `getRoutinesData()` search.
- `includes/header.php` — Split flash messages on `<br>` / newlines and escaped each line with `e()` before rejoining with `<br>`.
- `public/tips.php` — Switched search input/output to `cleanInput()` + `e()` to prevent double-escaping.
- `public/routines.php` — Switched search output to `e()` to prevent double-escaping.

**Verification:**

- `php -l` passed with 0 syntax errors across all 9 modified/created files.
- PHP CLI test verified `cleanInput()`, `e(sanitize(...))` without double-encoding, and safe `<br>` flash rendering.

---

## Step 6: Final Verification & Pre-Deployment Checklist

**Status:** Completed (FYP Deployment Ready)

### Tasks

- ✅ Run `php -l` across all `.php` files and confirm 0 syntax errors.
- ✅ Audit all internal links (`APP_URL`), SQL queries, and `requireLogin`/`requireRole` guards for regressions.
- ✅ Verify production configuration defaults (`DEBUG_MODE = false`, dynamic `APP_URL`, `.htaccess` rules, `.env.example` completeness; note: default demo accounts retained in `database_setup.sql` for FYP evaluation).
- ✅ Update `README.md` with a concise **FYP Deployment Quick-Guide** (uploading files, creating `.env`, importing `database/database_setup.sql`, setting `logs/` permissions, and HTTPS / subdirectory `.htaccess` toggles).

### Review Log (Step 6)


**Modified:**

- `README.md` — Updated security notes and added the 5-step FYP Deployment Quick-Guide.

**Verification:**

- **PHP Syntax (`php -l`):** Checked all 42 `.php` files — 0 lint failures.
- **Internal Routes (`APP_URL`):** Checked all 19 unique routes — 0 missing target files.
- **Auth Guards:** Confirmed `requireLogin()` / `requireRole()` on all files under `modules/`.
- **Production Defaults:** CLI check verified `DEBUG_MODE === false`, `APP_ENV === 'production'`, non-empty `APP_URL`, `.htaccess`, and `.env.example` completeness (note: `uploads/` and `uploads/.htaccess` were subsequently removed in Step 7).

---

## Step 7: File Upload Dead Code Removal

**Status:** Completed

### Tasks

- ✅ Remove unused `validateFileUpload()` and `uploadFile()` functions from `includes/functions.php`.
- ✅ Remove unused `UPLOAD_DIR`, `MAX_FILE_SIZE`, and `ALLOWED_EXTENSIONS` constants from `config/config.php` and `config/config.sample.php`.
- ✅ Remove the unused `uploads/` directory (including `uploads/.htaccess`, `uploads/documents/`, `uploads/profiles/`).
- ✅ Remove `uploads/` ignore rules from `.gitignore` and stale `uploads/` references from `README.md` and `STRUCTURE.md`.

### Review Log (Step 7)

**Modified:**

- `includes/functions.php` — Removed unused `validateFileUpload()` and `uploadFile()` functions.
- `config/config.php` — Removed unused `UPLOAD_DIR`, `MAX_FILE_SIZE`, and `ALLOWED_EXTENSIONS`.
- `config/config.sample.php` — Removed unused `UPLOAD_DIR`, `MAX_FILE_SIZE`, and `ALLOWED_EXTENSIONS`.
- `.gitignore` — Removed `uploads/` ignore rules.
- `README.md` — Removed stale `uploads/` tree entry, note, and permission reference.
- `STRUCTURE.md` — Removed stale `uploads/` directory tree entry.

**Removed:**

- `uploads/` — Deleted unused directory (`uploads/.htaccess`, `documents/`, `profiles/`).

**Verification:**

- `php -l` passed with 0 syntax errors on `includes/functions.php`, `config/config.php`, and `config/config.sample.php`.
- Verified 0 remaining references to `validateFileUpload`, `uploadFile`, `UPLOAD_DIR`, `MAX_FILE_SIZE`, `ALLOWED_EXTENSIONS`, or `uploads/` in PHP/JS files, and confirmed `uploads/` no longer exists.
