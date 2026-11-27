# Upgrade notes — Laravel 8 / PHP 7.3  →  Laravel 13 / PHP 8.3

Branch: `upgrade/laravel13` (created from `live6`; nothing was committed or pushed).
Everything described in `PROJECT_DOCUMENTATION.md` §7–§8 (phases 0, 1 and 2) has been worked through. This file is the
record of **what changed, why, and how to deploy it**.

---

## 1. Stack

| | Before | Now |
|---|---|---|
| PHP | `^7.2.5` (pinned 7.3.7) | **`^8.3`** (pinned to 8.3.16 for Composer's platform check) |
| Laravel | 8.83 | **13.x** (highest release that runs on PHP 8.3; 13 requires `^8.3`) |
| PHPUnit | 9 | 12 |
| PDF | mPDF wrapper + dompdf | `barryvdh/laravel-dompdf` |
| Images | Intervention Image 2 | Intervention Image 3 (GD driver) |
| HTML sanitising | `strip_tags` allow-list | HTMLPurifier (`mews/purifier`, `config/purifier.php`) |
| Removed | Socialite + Keycloak, Stripe, Mollie, PayPal, AWS S3, `fideloper/proxy`, `fruitcake/cors`, Guzzle pin, ignition, debugbar, faker (replaced by `fakerphp`) | |

Application skeleton is now the Laravel 11+ layout (`bootstrap/app.php` configures routing/middleware, no `Http\Kernel`,
`Console\Kernel`, `Handler`, `RouteServiceProvider` …). Models live in `App\Models`.

## 2. Database migrations (`database/migrations`)

Rebuilt from `learning_mng_system.sql` (the production dump), replacing the 25 incomplete originals.

| File | Creates |
|---|---|
| `0001_01_01_000000_create_users_table` | `users`, `password_reset_tokens`, `sessions` |
| `0001_01_01_000001/2` | `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` |
| `2026_11_01_000010_…` | `options`, `media`, `countries` |
| `2026_11_01_000020_…` | `categories`, `courses`, `course_user`, `sections`, `contents`, `attachments` |
| `2026_11_01_000030_…` | `enrolls`, `completes`, `reviews`, `wishlists`, `discussions`, `assignment_submissions` |
| `2026_11_01_000040_…` | `question_banks`, `questions`, `question_options`, `attempts`, `answers` |
| `2026_11_01_000050_…` | `posts`, `user_access_logs` |
| `2026_11_01_000060_upgrade_legacy_schema` | in-place upgrade of an existing/restored database (see below) |

* Every `create` is guarded with `Schema::hasTable()`, so the whole set can be run against the restored production database
  without touching it. The last migration then fixes the legacy tables: renames `user_access_log_table` →
  `user_access_logs`, adds the `attachments.assignment_submission_id` column that the code needed but the dump never had,
  widens `tinyint` counters (rating/lecture counts and `sort_order` overflowed at 127), adds missing indexes and converts
  `0000-00-00` dates to `NULL` (MySQL refuses to alter such tables otherwise).
* Verified on MySQL 8.4: a fresh database (`migrate --seed`) and a copy of the production dump (`migrate`, then the
  opt-in `LegacyDatabaseSmokeTest` against the real data) both work.
* Not recreated (not used by the code any more): `payments`, `earnings`, `withdraws`, `users2`, `nni_all`. They are
  **left untouched** in an existing database; archive and drop them manually when the team agrees.
* The dump has **no tables for the Training Session module** (`training_sessions`, `session_attendance`, evaluation and
  employee tables), although the old code queried them (and logged "table doesn't exist"). That module was dead code
  without a schema, a ~900-line copy of `CourseController`, and has been removed. It is still in git history
  (commit `a942ae7`) if you want to rebuild it properly.

## 3. Authentication — standard Laravel session auth

* Keycloak/Socialite code, social logins and the hard-coded external e-mail gateway are gone.
* `Auth\LoginController`, `RegisterController`, `PasswordResetController` use Laravel's guard, password broker
  (hashed, expiring, single-use tokens) and rate limiter (5 attempts / minute / e-mail+IP, plus route throttling).
* Login is refused for blocked accounts (`active_status = 2`) and `EnsureUserIsActive` ends the session of an account
  that is blocked later. Session id is regenerated at login; logout is `POST` only.
* HR-created accounts (and admin-created ones) have `first_login_success = false`: they can only reach *change password*
  until they pick their own password (`RequirePasswordChange`).
* Self registration exists but is **off by default** (`LMS_ALLOW_REGISTRATION`), restricted to
  `LMS_REGISTRATION_DOMAINS`, and always creates a student.
* Password reset e-mails use Laravel's mailer → **configure `MAIL_*` in `.env`** (the old code posted to
  `oss.summitcommunications.net`).

## 4. Product changes requested

* **No purchases.** Cart, checkout, payments, gateways, earnings, withdrawals, prices, coupons-ready columns, minicart,
  invoice/withdraw settings and all their views/routes were removed. Interested employees **enrol themselves** from the
  course page (`course_enroll`); a course can still require approval (pending → instructor/admin approves).
  The instructor "Pricing" tab became **Enrollment** (login / enrol-first / approval switches).
* Dashboards now show enrolment statistics instead of earnings.
* Plugin and theme manager, the WordPress-style hook engine (`add_action/add_filter`), the web installer and the
  theme-controlled `functions.php` were removed. Theme Blade files moved from `public/themes/edugator` (web-served!) to
  `resources/views/themes/edugator`; only static assets remain in `public/themes/edugator`.

## 5. Security fixes (Phase 0) — status of the original findings

| ID | Fix |
|---|---|
| S1 privilege escalation via profile update | `User::$fillable` whitelist, explicit `validate()` field list; role/status/e-mail/password can never be mass assigned. Test: `profile update cannot escalate privileges` |
| S2/S3 open `/api/new-user`, `/api/send-coc-reminder` | API now needs `Authorization: Bearer $LMS_API_TOKEN` (disabled while empty), throttled, random password + forced change, no data leak. The reminder is the scheduled command `php artisan lms:send-reminders`. |
| S4 hard-coded credentials / internal IPs | Removed. Mail goes through Laravel's mailer; Telegram relay is optional `.env` config. **Rotate the old gateway password (`oss`) and any key that was in git.** |
| S5 public `/clear` | Route deleted. |
| S6 password reset | Laravel broker (see §3). |
| S7/S8 IDOR / missing course authorization | `CoursePolicy` (`manage`, `view`, `access`) + `ResolvesOwnedRecords`; every id (URL or ajax body) is resolved to its course and authorised. Lecture/assignment/quiz/attachment access requires enrolment, preview lecture or an open course; submission files only for the owner and the course team. |
| S9 payment flaws | Payments removed. |
| S10 uploads | Extension allow-list **and** executable/script block-list (php, html, svg, js …) checked on client name and detected type, size limit, per-user ownership on delete, `public/uploads/.htaccess` disables script execution. |
| S11 TLS verification off | Removed with the Keycloak / gateway code. |
| S12 shared `APP_KEY` | `.env.example` has an empty key; installer removed. **Generate a new key for production** (`php artisan key:generate`; everyone is logged out once). |
| S13 installer `DROP DATABASE` | Installer removed. |
| S14 XSS | `clean_html()` is HTMLPurifier; titles use `clean_text()` + escaped output; flash messages escaped; 37 unescaped user fields in Blade now escaped or purified; video embed code purified (only YouTube/Vimeo iframes). |
| S15 arbitrary option keys | `SettingsController` whitelists keys and validates values. |
| S16 blocked users / Keycloak auto-link | See §3. |
| S17 sessions / GET logout / login throttling | See §3. |
| S18 string-built SQL | Replaced with query builder / bindings. |
| S19 CKFinder | **`public/assets/plugins/ckeditor/ckfinder` (4 000+ PHP files incl. an AWS SDK) was deleted.** Its `authentication` callback returned `true`, i.e. anybody could use its upload connector without logging in. The `/ckfinder` route and all references are gone as well (editor uploads go through the authenticated media library). `ckeditor_old` and the editor samples were deleted too. |
| S20 host header | `TRUSTED_HOSTS` allow-list (set it in production) and `TRUSTED_PROXIES`. |
| S21 open redirect | Login redirects only to `intended()`/fixed routes. |
| S22 missing controller methods | Admin user create/block implemented. |
| S23 public videos | Unchanged (files in `public/uploads`); see recommendations. |
| S24 repo hygiene | `error_log`, `.DS_Store`, `*.zip`, "Copy" view removed; `.gitignore` now ignores `*.sql` (the dump contains personal data/password hashes), uploads and logs. |

Also new: `SecurityHeaders` middleware (nosniff, frame-options, referrer-policy, HSTS over HTTPS), demo credentials/API
keys that were hard-coded in the old `OptionSeeder` (Stripe, Facebook, Google secrets) are gone.

## 6. Bugs fixed on the way (B-list)

* `Course::delete_and_sync` crashed and left orphans → rewritten transaction, deletes everything that belongs to a course;
  `Content::deleteWithDependencies` for sections/items.
* Quiz: `quizTimer` returned the first attempt of the table; answers were not scoped to the attempt (re-takes after a
  deleted attempt finished immediately); client-supplied remaining time was trusted; undefined variables in
  `answerSubmit`; questions of other quizzes could be answered; the same question could be answered repeatedly.
  Timing is now computed on the server.
* Drip content used the wrong `unlock_days`; `Content::enrolled_course()` used a boolean as user id;
  `Attachment::course()` could return `null` instead of a relation; `QuestionBank::questions()` used a wrong key.
* Counters overflowing at 127, drag & drop ordering of items across courses, lost `sort_order` for new sections.
* Certificates/acknowledgements are generated from stored data only (query-string name/date/employee id were trusted;
  one link hard-coded employee id 1300); certificates require 100 % progress.
* Bulk enrolment by e-mail now queues mails (was `sleep(2)` per user inside the web request) and inserts in a transaction.
* `route('post_proxy')` optional parameter, `plugin_activated()` defined with an inverted check — gone.

## 7. Structure (Phase 2)

```
app/
  Console/Commands/SendCourseReminders.php     lms:send-reminders (scheduled weekly, see routes/console.php)
  Http/Controllers/
    Auth/            Login, Register, PasswordReset
    Admin/           UserController
    Api/             EmployeeController (HR integration)
    Instructor/      CourseController, CurriculumController, QuizController, AssignmentController
    Concerns/ResolvesOwnedRecords.php          id -> record -> policy check
    Course, Quiz, Dashboard, Discussion, Certificate, Profile, Media, Home, Categories, Post, Settings, Admin
  Http/Middleware/   ApplySiteSettings, EnsureAdmin, EnsureInstructor, EnsureUserIsActive, RequirePasswordChange,
                     AuthenticateApiToken, SecurityHeaders
  Mail/              EnrolledInCourse, CourseReminder   (queued, markdown templates in resources/views/emails)
  Models/            all Eloquent models, User with roles/status constants, casts, fillable whitelist
  Policies/          CoursePolicy
  Services/          CourseEnrollmentService, MediaService, AttachmentService
  Support/           Options (cached key/value settings), helpers.php, theme_helpers.php, theme_functions.php
config/lms.php       theme, media disk, registration, companies, HR API token, reminder settings
database/factories   User, Course          database/seeders   Options, Countries, AdminUser, DemoData (non-production)
tests/Feature        Authentication, Security, LearningFlow, PagesSmoke (+ opt-in LegacyDatabaseSmoke)
```

* Site options are loaded **lazily and cached** (`App\Support\Options`) instead of on every request in a service
  provider that swallowed all exceptions.
* Company/course defaults (`scomm → course 7`, `stl → course 8`) moved from code to `config/lms.php` / `.env`.
* Legacy Laravel-5 globals (`array_get`, `str_random`, `array_except` …) replaced by `Arr`/`Str`; hooks removed.
* Code style: Laravel Pint (`vendor/bin/pint`). CI: `.github/workflows/tests.yml` runs Pint + PHPUnit.
* **52 automated tests** (362 assertions) cover auth, authorisation, enrolment, progress, quizzes, authoring, uploads,
  settings, API, PDFs and a render check of every page for student / instructor / admin. The opt-in
  `LegacyDatabaseSmokeTest` renders the main pages against a migrated copy of the real production data (it passed).

## 8. Deploying to the existing server

1. **Back up** the database and `public/uploads`.
2. Install PHP 8.3 (+ `mbstring, gd, intl, zip, pdo_mysql, fileinfo, curl`) and Composer 2.
3. Deploy the branch, then `composer install --no-dev --optimize-autoloader`.
4. Update `.env` from `.env.example`. Required: `APP_KEY` (new), `APP_URL` (real URL, **not** `/lms/source/public`),
   `DB_*`, `MAIL_*`, `TRUSTED_HOSTS`, `LMS_API_TOKEN` (give the same token to the HR system), `ADMIN_EMAIL` if you
   want the seeder to create an administrator. Old `KEYCLOAK_*`, `AWS_*`, `PUSHER_*`, `MAIL_*`-via-gateway keys can go.
5. `php artisan migrate --force` — upgrades the existing schema in place (idempotent). Do **not** run `db:seed` on
   production data unless you need the default options (it never overwrites existing options).
6. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
7. Point the web root at `public/`. Scheduler: one entry running `php artisan schedule:run` every minute (replaces
   `lms_reminder.bat`). If `QUEUE_CONNECTION` is not `sync`, run `php artisan queue:work`.
8. The old HR API created accounts with the same password (`abc123`) and most employees signed in through Keycloak, so
   many accounts have no password they know. Run `php artisan lms:invalidate-default-passwords --dry-run`, then without
   `--dry-run`, to replace that well known password with a random one on accounts that never logged in. Tell users to
   use **"Forgot password"** (or reset them from *Admin → Users*).
9. Rotate every secret that lived in the repository (mail gateway, Keycloak client secret, `APP_KEY`).

## 9. Not done / recommended next

* Videos and attachments are still plain files under `public/uploads` (anyone with a URL can fetch them). Move them to
  `storage/` and stream through a controller (or signed URLs / HLS) if confidentiality matters.
* Several theme pages still load Bootstrap-select, jQuery UI, fonts etc. from public CDNs; vendor them for an offline
  intranet.
* The theme still uses jQuery + server-rendered fragments; the Udemy-style redesign (see `PROJECT_DOCUMENTATION.md` §9)
  is the next project, now that the data layer, authorisation and tests are in place.
* Larastan/PHPStan is not configured yet; N+1 queries remain in some list pages (add eager loading as pages are redesigned).
* Training Session module (see §2) was removed, not migrated.

## 10. Second pass (the audit that followed the upgrade)

| # | Finding | Resolution |
|---|---|---|
| 1 | Nobody could approve **pending enrolments** | New *Enrollment requests* screen (`Instructor\EnrollmentController`): instructors see/approve/reject requests of their own courses, admins of all; the student is e-mailed (`EnrollmentDecision`). |
| 2 | Deleting a user caused **500 errors** (production has no foreign keys) | Author/reviewer/student relations fall back to a "Deleted user" placeholder; admin delete now removes the user's personal data (`User::deleteWithDependencies`) and **refuses users who still author courses**. `php artisan lms:clean-orphans [--delete]` finds rows pointing at missing users/courses/lectures (the production dump has **251**). |
| 3 | Password change kept **other sessions** alive | `AuthenticateSession` middleware + `logoutOtherDevices()` after every password change. |
| 4 | **GET** `content_complete` changed data (CSRF) | Now `POST` with a form/CSRF token. |
| 5 | Mail was sent inside the request | Default queue is `database`; **run `php artisan queue:work --tries=3`** (or set `QUEUE_CONNECTION=sync` to keep the old behaviour). |
| 6 | Outdated front-end libraries, CDN dependencies | jQuery 3.7.1 (was 1.12.0 / 2.1.1), Bootstrap 4.6.2, CKEditor 4.22.1 (last open-source 4.x release), pdf.js 4.10 (the old 2.9 had the "malicious PDF runs script" flaw, CVE-2024-4367), Swiper 11, bootstrap-select 1.13.18 — **all served from `public/assets`, no CDN left** (only the YouTube embed API). Browser-checked: curriculum builder, lecture page, PDF viewer, catalogue. |
| 7 | Videos/attachments were public URLs | **Private media**: non-image uploads live in `storage/app/private/media` and are delivered by `MediaStreamController` through short-lived signed URLs bound to the signed-in user; PDF preview uses the attachment permission check. `public/uploads` serves only images (Apache rule included). Existing files: `php artisan lms:move-private-media --dry-run` (23 files on the production data) then without `--dry-run`. On **nginx** add `location ~ ^/uploads/(?!images/\|placeholder-image\.png\|video\.png) { return 403; }`. |
| 8 | Two unescaped outputs | Admin page/post editor and blog excerpt now escaped. |
| 9 | Progress cached in `users.options` (stale, up to 143 %) | Always computed from the completion rows (`Course::completed_percent`); the JSON cache is no longer written or read. |
| 10 | No uniqueness on enrolments | Migration `2026_11_22_000070_add_unique_constraints` removes duplicates (best row kept; **6** duplicate groups in the production data) and adds unique indexes on `enrolls`, `wishlists`, `course_user`; a parallel double click is handled gracefully. |
| 11 | One quiz attempt only | New quiz option **Attempts allowed** (`max_attempts`, default 1) and a *Retake* button; latest attempt is the current one. |
| 12 | N+1 queries / queries in templates | List pages use denormalised counters, `withCount` and eager loading (e.g. instructor assignments page 500 → ~2 queries per page load); navigation categories are cached. |
| 13 | Leftovers | Empty theme folders, 29 unused images, the Teachify logo/generator tag removed. |
| 14 | No static analysis | Larastan level 5 (`phpstan.neon`) with a baseline of the 49 legacy inference issues (`phpstan-baseline.neon`); runs in CI. |
| 15 | Thin tests | 69 tests / 446 assertions (+1 opt-in legacy-data smoke test): private media, signed URLs, progress, uniqueness, retakes, admin CRUD, quiz authoring, enrolment approval, integrity, "no CDN" check. |

Also fixed on the way: finished quiz attempts without an end date crashed the result page; the "minutes taken" value was
negative (Carbon 3 argument order).

Remaining, deliberately not changed: CKEditor 4.22.1 is the last *open-source* 4.x release (later fixes are LTS-licensed)
— server-side HTMLPurifier remains the real protection, and replacing the editor belongs to the redesign; Larastan
baseline entries should be burnt down as models get typed relationship generics.

## 11. Redesign phase 2 — Core platform

Run `php artisan migrate` and then **`php artisan lms:sync-learning`** once on an existing database (tested on the production dump:
about 30 s, 1253 users, 35 courses, 1634 learning records, nothing in the old tables changes).

| Piece | What it is |
|---|---|
| Organisation | `companies` (filled from the company codes already in use), `departments`, `designations`; users gain `department_id`, `designation_id`, `manager_id`, `joined_at`, `external_ref` (every table has a nullable `external_ref` for the later HR sync). Admin screen: **Administration → `/admin/organisation`** (summit theme). |
| Roles | Spatie permissions beside `users.user_type`. Base role (learner / instructor / admin) follows `user_type` automatically; **manager** and **L&D admin** are granted on the organisation screen. Admins hold every permission with a dot in its name (`courses.approve`, `reports.view` ...). `App\Support\Access` lists roles and permissions. |
| Learning registry | `learning_items` (one row per course now; sessions/surveys later), `learning_assignments` (user / company / department / designation target, due date, reminder days), `learning_records` (status, progress, score, completion, certificate). Kept in step automatically on course save, enrolment, lesson completion and course completion; `LearningActivityCompleted` event fires once per completion. `AssignmentService::assign()` enrols and creates the records. |
| Notifications | database notifications (`LearningNotice`: assigned / completed / reminder), Livewire bell in the summit header (unread count, mark as read), `lms:remind-assignments` scheduled daily at 08:00. |
| Course export/import | `uid` on courses, sections, items, question banks, questions and options (backfilled). `CourseExporter` / `CourseImporter` (schema `database/schemas/summit-course.v1.json`, validated with path-based errors), `course:export {course} --out=file.json` and `course:import file.json [--dry-run] [--owner=email]`. Imports are always **new drafts**; a dry run executes everything inside a rolled-back transaction. `import_jobs` records each run, `course_versions` stores a snapshot after every import (restore = import a snapshot as a new draft). Round trip export → import → export is covered by a test and was verified on a production course (22 sections, 41 lectures, 20 quizzes, 100 questions: 270 KB, 1.4 s). Learner data is never exported. |

Not done in this phase (moved to the phases that need them): attached files are listed but not bundled (the `.zip` bundle comes with
the studio import/export screens in phase 4); import-as-update and version restore screens (phase 4); moving the code into
`Modules/Courses` behind the module contract is postponed to phase 6, when a second module exists to shape the contract.

## 12. Redesign phase 3 — Learner experience (summit theme)

Run `php artisan migrate` (adds `lecture_progress`, `lecture_notes`, `certificates`). Screens are in `resources/views/themes/summit/`; they
appear when `LMS_THEME=summit` and everything not redesigned yet falls back to the classic theme.

| Screen | What it does |
|---|---|
| Home | greeting + counters, **due soon** list (overdue / today / in N days, from assignments), **continue learning**, **recommended** (mandatory first, then popular; only courses the user may see and has not started). Data from `LearnerFeed` (reads `learning_records`). |
| My learning | tabs In progress / Not started / Completed / Saved, progress bars, certificate button, link to the transcript. |
| Catalogue | filter sidebar (search, topic, level, rating, video length, mandatory only), sorting, result count, course cards; mobile filter toggle. |
| Course page | objectives, curriculum accordion with preview/lock/done marks, instructors, one clear call to action (enrol / pending / start / continue / certificate). |
| Player v2 | video.js with **resume where you stopped** (saved every 15 s, on pause and on leaving), remembered speed (0.75–2×), **keyboard shortcuts** (space/K, J/L, M, F, Shift+,/.), **personal notes** with timestamps (click to jump), **Q&A tab** (existing discussion feature), resources, previous/next, mark complete and continue, caption tracks when a lecture's video settings list them (`captions: [{lang, label, media_id}]`; the editor for them comes with the studio). |
| Certificates | one per person and course, issued automatically on first completion (`LearningActivityCompleted` → `IssueCertificate`); holder name and title are frozen; code like `K7M2-QX9D-4PTA` is printed on the PDF; **public check page** `/verify/{code}` (rate limited, shows valid / withdrawn / not found); `certificates.revoked_at` withdraws one. Older completions get theirs the first time the PDF is downloaded. |
| Transcript | `/transcript` (and `?format=pdf`): everything the person completed with certificate numbers. |

Everything is available in English and Bangla (`ui.php`, keys `home`, `my`, `catalogue`, `levels`, `course`, `player`, `certificate`, `transcript`).

Not in this phase: automatic caption generation, a learner usability test with 5 employees per company (needs real users), recommendations beyond
"mandatory first, then popular" (no personalisation by department/designation yet), the wishlist button on cards.

## 13. Redesign phase 4 — Instructor and admin experience (summit theme)

Run `php artisan migrate` (adds `course_reviews`, `course_templates`) and once `php artisan lms:seed-templates` (three starter templates).
Nothing here changes existing course data; it only adds tables and screens.

| Area | Screens / behaviour |
|---|---|
| Assign learning (`/learning/assignments`, permission `assignments.manage`) | assign a course to a company, department, designation or one person with due date and reminder days; paste or upload e-mail lists (unknown addresses are reported); people are enrolled and notified; removing a rule keeps progress. |
| Compliance (`/learning/compliance`, `reports.view`) | per course: assigned / completed / in progress / not started / overdue / %, filter by company and department, drill down to people, **CSV export** (UTF-8 with BOM, spreadsheet-formula safe). Managers only ever see their direct reports. |
| My team (`/learning/team`) | a manager's direct reports with each person's assignments, due dates and overdue flags. |
| Approval workflow | the existing "Submit for review" now records the submission, snapshots a version and notifies L&D; **`/learning/reviews`** (`courses.approve`) lists waiting courses with the readiness findings, approve (publishes) or send back with a reason; the author is notified; everything is kept in `course_reviews`. |
| Studio (`/studio`) | my courses with status and readiness counts; per course a **hub**: readiness panel (errors and suggestions in plain words: no description, empty lecture, quiz without a correct answer, empty section, duplicate titles ...), versions (save by hand, restore as a **new draft**), export JSON, duplicate, save as template (personal / company / global), review history. |
| Import wizard (`/studio/import`) | upload a course JSON → **dry-run preview** with counts and warnings → confirm; or start from a template. Single-use, validated, always a draft. |
| Outline editor (`/studio/courses/{id}/outline`, Livewire) | rename in place with visible autosave, add lessons/quizzes/assignments by typing a title and pressing Enter, reorder with buttons (keyboard friendly), move between sections, multi-select with bulk preview on/off, rename by pattern (`Lesson {n}`), delete with confirmation. Automations: **outline from pasted text** (preview first) and **lessons from YouTube/Vimeo links**. |

Everything runs through `CoursePolicy::manage` / `can:` permissions and is covered by tests (`ComplianceTest`, `StudioTest`, `OutlineTest`); English and Bangla strings are in `ui.php` (`learning`, `studio`, `outline`).

Not in this phase (still on the list, in value order): learning paths; drag and drop (buttons work today); bulk file upload into lessons and slides/Word import (need the conversion service decision); publish scheduling, annual recertification and review-due reminders; item locking for co-editors; the lecture/quiz content editors inside the studio (the existing editors are linked); analytics-driven suggestions; the new admin tables for users/courses (the old admin screens still work).

### 13.1 Phase 4 completed

Run `php artisan migrate` (adds `learning_paths`, `learning_path_courses`, `outline_locks` and the course fields `publish_at`, `unpublish_at`, `review_due_at`, plus `learning_items.recertify_months`).

| Area | What it does |
|---|---|
| Learning paths | `/paths` (learners browse, join; joining enrols without an obligation), `/learning/paths` (L&D, `courses.approve`: create, order courses, publish). A path is a learning item: it can be assigned (enrols in every course, one record per course plus one for the path), its progress is the average of its courses, it completes when all courses do and then gets a certificate and a notice. |
| Scheduling | course hub card (for people who may publish): publish at, unpublish at, review by, recertify every N months. `php artisan lms:lifecycle` (daily 06:00) publishes/unpublishes on time, reminds owners when a review date has come or a published course was not touched for a year (re-arms for 30 days), and **recertifies**: completions older than N months restart with a 30 day assignment and a notice (certificates stay as history). `--dry-run` only counts. |
| Outline editor | **drag and drop** (buttons remain for keyboard use), **edit locks** per lesson (2 minutes, renewed while open; others see "X is editing" and their edits are refused), **inline lecture editor** (video link: YouTube, Vimeo or https .mp4/.webm; sanitised text; free preview). |
| Insights | course hub shows suggestions from learner data: lessons where learners drop off (25+ points, at least 10 enrolled) and quiz questions answered correctly by 95%+ or 30%- (at least 10 answers). |
| People (`/admin/people`) | admin table with search, company / department / role / status filters, manager and designation columns, CSV export. |

Still open after phase 4 (each needs a decision or is large): bulk file upload and PPTX/Word to lessons (needs the conversion service choice: LibreOffice on the server or an external service), quiz question editing inside the studio (the existing quiz editor is linked), co-instructor comments and per-item suggestions, automatic captions/translation (no external AI allowed).

## 14. Reviews and learning tools (course page)

Course page tabs: **Overview**, **Reviews**, **Announcements**, **Learning tools**.
- **Reviews:** average and star distribution (click a bar to filter), write or edit your review (enrolled learners and the course team), delete your own, **instructor replies** (stored as child rows with `review_id`, never counted as ratings), tidy 1-5 star input.
- **Announcements:** the course team posts; every enrolled learner gets a notification.
- **Learning tools:** **study reminder** (choose weekdays and a time; `lms:learning-reminders` runs hourly, sends at most one a day and stops when the course is finished), **bookmarks** (button in the player), **my notes** across the course with a link to the exact second.
Migration `2026_11_28_000170` adds the three tables. Tests: `ReviewsAndToolsTest`.

## 15. Course bundles: one `.zip`, one shot

**Export** (studio hub, outline page, studio list, or `php artisan course:export 12 --out=course.zip`) now produces a **`.zip`** by default:

```
field-safety.summit-course.zip
  course.json      the structure, pointing at files by key (thumbnail, intro video, lesson videos, posters, captions, attachments, question images)
  manifest.json    every file with size and SHA-256
  assets/a-12-handbook.pdf, assets/a-13-intro.mp4, ...
```
"JSON only" is still available (`?format=json` / `--json`) for hand editing and diffs.

**Import** (`/studio/import` or `php artisan course:import file.zip [--dry-run] [--owner=email]`) takes the `.zip` or the `.json`. The wizard shows a preview (counts, files, warnings), then one click creates a **draft course with all its files stored and attached**: thumbnail, uploaded lesson videos and posters, captions, lesson attachments, question and answer images. The importer owns the new copies.

Safety: the bundle is treated as hostile. Only `course.json`, `manifest.json` and flat `assets/<name>` entries are accepted (no `..`, no folders, no absolute paths), entry count and total size are capped (`lms.bundle.max_mb` / `LMS_BUNDLE_MAX_MB`, default 2048 MB, counted on the bytes really written, not the sizes the archive claims), every file must match its checksum, and each file goes through the same allow-list as any upload (`allowed_file_types`; scripts and executables are always refused). A refused or missing file is reported as a warning and its reference is dropped; the rest of the course still imports. Nothing is left behind on failure (stored files and temp folders are removed). Raise PHP `upload_max_filesize` / `post_max_size` for large videos.

Duplicate, version restore and "use template" re-use the files already stored in the portal (nothing is copied on disk).
Not in the bundle: YouTube/Vimeo videos stay as links (nothing to pack); learner data is never exported.

### 15.1 Import as new vs. import as update

The import page now has two clearly separate cards:

| | **Import as a NEW course** | **Update an EXISTING course** |
|---|---|---|
| Result | a separate draft copy (new ids, new slug), even if the course exists here | the *same* course is changed in place |
| Matching | none | by the internal id (`course.uid`) in the file; you must be allowed to edit that course (admins always) |
| Learner data | none copied | kept: lessons, questions and answers that exist in both are updated in place, so progress, attempts and certificates stay |
| Not in the file | n/a | kept by default; the optional checkbox "also remove lessons and questions that are not in the file" deletes them (with learner progress on them, listed in the preview) |
| Status / owner / slug / ratings / enrolments | draft, importer owns it | unchanged (a published course stays published, so changes go live at once: the preview warns) |
| Files (.zip) | all stored as new copies | same name and size = kept, different = added next to the old one, absent = left alone; refused or damaged files only produce a warning |
| Safety net | n/a | a version "Before update from <file>" is saved first; **Preview the changes** shows exact counts (sections, lessons, questions, files) and changes nothing |

Also: `php artisan course:import file.zip --update [--remove-missing] [--dry-run]`; an "Update from a file" button on the course hub. A file exported from a *copy* never matches the original (the copy has its own id): use import as new for that.
