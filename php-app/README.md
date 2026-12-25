# Choose Yourself — PHP + MySQL + jQuery Edition

Full conversion of **Choose Yourself** into **HTML + CSS + JavaScript + jQuery + PHP + MySQL**, keeping the exact Espresso + Umber + Oatmeal Cream UI (light & dark themes), schedule-aware streak engine, XP/levels/ranks, achievements, calendar, heatmap, and auth.

## URLs (once XAMPP Apache & MySQL are started)

- **Website:** http://localhost/choose-yourself/
- **phpMyAdmin:** http://localhost/phpmyadmin/
- **Database name:** `choose_yourself` (user `root`, empty password — completely empty tables, no demo data)

## Folder Structure

- `database/schema.sql` — MySQL / MariaDB schema for `choose_yourself` (6 tables: `users`, `profiles`, `activities`, `activity_schedule_versions`, `activity_completions`, `activity_events`)
- `includes/config.php` — DB credentials & auto-detected base URL
- `api/` — PHP + PDO JSON API (`auth.php`, `preferences.php`, `activities.php`, `completions.php`, `dashboard.php`, `calendar.php`, `statistics.php`, `domain.php`, `bootstrap.php`)
- `assets/css/app.css` — Complete Espresso + Umber + Oatmeal Cream CSS design system (zero build step)
- `assets/js/` — Local bundled `jquery.min.js` (3.7.1), `icons.js`, `api.js`, `app.js`
- Pages: `index.php`, `login.php`, `signup.php`, `reset-password.php`, `dashboard.php`, `activities.php`, `activity.php`, `calendar.php`, `statistics.php`, `settings.php`
- `test_e2e.php` — CLI end-to-end test suite (creates a temporary user, verifies every endpoint & streak/XP formula, then deletes all test rows so the DB stays empty)

## Manual Setup (if deploying on another machine)

1. Copy this folder to `C:\xampp\htdocs\choose-yourself\`
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Open http://localhost/phpmyadmin/, go to **Import**, and import `database/schema.sql` (creates `choose_yourself` with 6 empty tables).
4. Open http://localhost/choose-yourself/ and click **Get Started Free** to create your account!
