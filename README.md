# SComm Learning Portal

Internal company learning portal (originally Teachify LMS), rebuilt on **Laravel 13 / PHP 8.3**.
Employees sign in with a normal e-mail + password account, enrol themselves in courses (no purchases), follow
lectures, assignments and quizzes, and download completion certificates. Instructors author courses; administrators
manage users, categories, pages and settings.

* Documentation of the code base: [`docs/PROJECT_DOCUMENTATION.md`](docs/PROJECT_DOCUMENTATION.md)
* What changed in the Laravel 13 upgrade and how to deploy it: [`docs/UPGRADE_NOTES.md`](docs/UPGRADE_NOTES.md)

## Requirements

PHP 8.3 with `mbstring, gd, intl, zip, fileinfo, curl, pdo_mysql` · MySQL 8 / MariaDB 10.6+ · Composer 2 · Node 22+ (only to build the new `summit` theme's CSS/JS).

## Local setup

```powershell
composer install
copy .env.example .env
php artisan key:generate
# create an empty database, put DB_* in .env, optionally ADMIN_EMAIL / ADMIN_PASSWORD
php artisan migrate --seed
npm install && npm run build   # front-end bundle for the summit theme (npm run dev while designing)
php artisan serve
```

The redesigned interface is the `summit` theme: set `LMS_THEME=summit` in `.env`. Screens not yet redesigned fall back to the
`edugator` theme automatically. Admins can browse every component at `/ui` (summit theme only).

`php artisan db:seed` also creates demo accounts in non-production environments
(`admin@demo.test`, `instructor@demo.test`, `student@demo.test`, password `password`).

To start from the old production data: restore the SQL dump into a **new** database, point `DB_DATABASE` at it and run
`php artisan migrate` (it upgrades the legacy schema in place).

## Everyday commands

| | |
|---|---|
| Tests | `php artisan test` |
| Code style | `vendor/bin/pint` |
| Build learning records from existing data (run once after `migrate`) | `php artisan lms:sync-learning` |
| Export / import a course (JSON) | `php artisan course:export 12 --out=course.json` · `php artisan course:import course.json --dry-run` |
| Install starter course templates | `php artisan lms:seed-templates` |
| Assignment reminders (scheduled daily) | `php artisan lms:remind-assignments` |
| Reminder e-mails | `php artisan lms:send-reminders --upcoming` (scheduled weekly; `--dry-run` to preview) |
| Scheduler | `* * * * * php artisan schedule:run` |

## Configuration

Everything environment specific is in `.env` (see `.env.example`); portal behaviour is in `config/lms.php`
(registration, companies and their default course, HR API token, reminders). Site settings that administrators edit
(title, date format, allowed upload types …) live in the `options` table, managed under *Admin → Settings*.

## HR integration

`POST /api/v1/employees` with `Authorization: Bearer <LMS_API_TOKEN>` creates a student and enrols them in their
company's default course. See `app/Http/Controllers/Api/EmployeeController.php` for the payload.
