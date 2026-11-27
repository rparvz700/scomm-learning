# Teachify LMS (SComm Learning Portal) — Codebase Documentation

> **Status update:** the issues listed in §7 and the Phase 0/1/2 recommendations in §8 have been implemented on the
> `upgrade/laravel13` branch (Laravel 13, PHP 8.3, standard authentication, no purchases, proper migrations, security fixes,
> tests). See [`UPGRADE_NOTES.md`](UPGRADE_NOTES.md) for what changed and how to deploy. The text below describes the code
> base **as it was before** that work and is kept as the baseline for the Udemy-style redesign (§9).

> Generated from a read-through of the repository on branch `live6`.
> Purpose: give the team a shared map of the system so we can (1) fix the existing problems and (2) rebuild the
> features and UI/UX in the style of Udemy on top of it.
>
> Scope of the read: routes, all controllers, all models, helper/function files, plugin module, providers,
> middleware, migrations, seeders, config, theme structure (`public/themes/edugator`), admin views, and static
> asset layout. Blade templates and the theme's CSS/JS were skimmed for structure, not line-audited.

---

## 1. What this project is

| | |
|---|---|
| Product | **Teachify LMS** (commercial Themeqx script, `APP_NAME=Teachify`) customised into the **Summit Communications "SComm Learning" portal** |
| Framework | Laravel **8.x** (locked at v8.83.29), PHP `^7.2.5`, platform pinned to **7.3.7** in `composer.json` |
| Database | MySQL (default DB name `lms`; production log shows `learning_mng_sys`) |
| Front end | Server-rendered Blade, Bootstrap 4 (file header says v3.3.6, incorrect), jQuery, Line Awesome icons, CKEditor 4, Select2, Chart.js, Toastr |
| Auth | **Keycloak SSO** (primary, via Socialite) + local email/password fallback at `/local-login`; Facebook/Google/Twitter/LinkedIn code exists |
| Payments | Stripe (charge), PayPal (IPN), bank transfer, offline — **disabled/unused in the current deployment** (it is an internal corporate L&D portal) |
| Storage | Local `public/uploads` or S3 (switchable from admin settings) |
| Extensibility | WordPress-style hooks (`add_filter`/`apply_filters`/`add_action`/`do_action`) + plugin folder `app/Plugins` + theme folder `public/themes/*` |

### SComm-specific customisations (added on top of stock Teachify)

- Keycloak login (`AuthController@loginKeycloak/callback`), `/login` redirects to Keycloak.
- Two companies: `scomm` and `stl`. Course list is filtered by `courses.company` (`all` / `scomm` / `stl`) in `HomeController@courses`.
- **Training Sessions** module (in-person sessions, attendance, evaluation/feedback): `TrainingSessionController`, `TrainingSession`, `SessionAttendance`, `TrainingEvaluation`, `EvaluationRating`.
- Employee master data lookup (`employee_table`) via `User::employee_info()`.
- PDF **certificate** and **acknowledgement** download (mPDF through `niklasravnsborg/laravel-pdf`).
- Mandatory-course workflow: estimated completion date on courses, bulk enroll by email list, reminder emails, Telegram notifications.
- `/api/new-user` endpoint: HR system pushes new employees → creates a student and auto-enrolls in course 7 (scomm) or 8 (stl).
- `lms_reminder.bat/.php`: a Windows scheduled task that calls `/api/send-coc-reminder`.
- First-login forced password change (`users.first_login_success`), user access log (`user_access_log_table`).
- Course/quiz question banks, random question selection, timed quiz with server-side remaining time.

---

## 2. Repository layout

```
app/
  *.php                    Eloquent models (flat, no Models/ namespace), plus functions.php/helpers.php/theme_functions.php
  Http/Controllers/        21 controllers (see §5)
  Http/Middleware/         standard + Admin, Instructor
  Module/                  plugin + hook engine (TeachifyHook, Plugin, PluginManager, ClassLoader …)
  Plugins/                 empty (test.txt only) — plugin install folder
  ID3/                     vendored getID3 library (video/audio metadata) — 19 files, ~lib code inside app/
  Providers/               AppServiceProvider (loads DB options into config!), PluginServiceProvider …
  Mail/SendPasswordResetLink.php
config/                    standard + media.php (image sizes) ; services.php has keycloak block
database/migrations/       25 migrations (INCOMPLETE — see §7)
database/seeds/            Country, Option, Users seeders
public/
  index.php, installations/  web installer
  assets/                  admin CSS/JS, vendor plugins (75 MB, 6 100 files, committed to git)
  themes/edugator/         the active front-end theme (126 files): Blade templates, css, js, language file
  uploads/                 user media (275 MB, git-ignored but present)
resources/views/
  admin/                   admin panel
  layouts/admin.blade.php, theme.blade.php
  installations/, extend/ (plugin & theme manager), pdf/ (certificate, acknowledgement), emails/
routes/web.php             all application routes (401 lines); routes/api.php has 2 routes
lms_reminder.php/.bat      Windows scheduler helper
```

**Unusual (non-Laravel-standard) things to know**

1. Blade views for the *public site* live in `public/themes/<theme>/` (a web-served directory) and are loaded through a custom `themes.` view namespace; `theme('course')` → `themes.edugator.course`.
2. App settings are **not** in `.env`/config files but in an `options` DB table, loaded on every request in `AppServiceProvider::boot()` into `config('options')`. Read with `get_option('key')`, write with `update_option()`.
3. Helpers use deprecated Laravel 5 globals (`array_get`, `str_random`, `array_except` …) re-implemented in `app/helpers.php` so they keep working on Laravel 8.
4. Translations: front-end strings `__t('key')` come from `public/themes/<theme>/languages/en.php`; admin strings `__a('key')` come from `resources/lang/en/admin.php`.

---

## 3. Roles & access control

`users.user_type`: `admin`, `instructor`, `student` (code also references `user`, `support`, `sub_admin`).
`users.active_status`: 0 pending, 1 active, 2 blocked (**never enforced at login**).

| Middleware | Rule |
|---|---|
| `auth` | logged in |
| `instructor` | `isInstructor()` = instructor **or admin** |
| `admin` | `isAdmin()` |

Authorization inside controllers is ad-hoc: `$course->i_am_instructor` checks on *some* course-edit routes only.
There are no Policies/Gates.

---

## 4. Domain model (core tables → models)

```
users ─┬─< course_user (instructors) >─ courses ─< sections ─< contents (item_type: lecture | assignment | quiz)
       ├─< enrolls (student ↔ course; status success|pending; payment_id; course_price)
       ├─< completes (per content, or per course via completed_course_id)
       ├─< reviews, wishlists, discussions(+replies), attempts ─< answers
       ├─< payments ─< earnings (instructor/admin split) ; withdraws
       └─< media (uploads) ; options (key/value site settings) ; posts (pages & blog) ; categories (2-level tree)

contents(quiz) ─< questions (question_bank_id) ─< question_options
training_sessions ─< session_attendance ; evaluation_table ─< evaluation_rating_table      (SComm custom)
employee_table / employee_stl (HR master data)                                              (SComm custom)
```

Key behaviours
- **Course status**: 0 draft, 1 published, 2 pending approval, 3 blocked, 4 unpublished.
- **Price plan**: `free` / `paid`; `sale_price` overrides `price`. Free courses may require login/enroll/approval (`require_approval` → enroll status `pending`).
- **Progress**: `complete_content()` writes `completes` rows and caches `% complete` and completed content ids as JSON inside `users.options['completed_courses'][course_id]`.
- **Drip content**: `unlock_date` / `unlock_days` on sections & contents (`Content::getDripAttribute`).
- **Ratings**: `courses.rating_value/rating_count/*_star_count` are denormalised counters synced by `Review::save_and_sync`.
- **Course/lecture counters**: `Course::sync_everything()` recalculates total lectures/assignments/quizzes/video time.
- **Quiz**: `Quiz` is the same table as `Content` (`contents`); a user can only have **one** attempt per quiz (`User::get_attempt`); time left stored as a string `"MM:SS"`; radio/checkbox graded automatically, other types reviewed by an instructor (`attemptReview`).
- **Earnings**: on payment, `Payment::distribute_earning()` splits `course_price` by `admin_share/instructor_share` options.

---

## 4a. Request flow (typical page)

`public/index.php` → `HttpKernel` → web middleware → route → controller → `view(theme('x'))` → theme Blade that calls model methods and helpers (a lot of query logic lives in Blade).
Ajax-heavy instructor tools (curriculum builder, quiz question editor, media manager) return arrays/HTML fragments rendered with `view_template_part()`.

---

## 5. Routes & controllers (feature map)

| Area | URL prefix / examples | Controller | Notes |
|---|---|---|---|
| Home / catalogue | `/`, `/courses`, `/featured-courses`, `/popular-courses` | `HomeController` | all under `auth` — **no public browsing** |
| Course player | `/courses/{slug}`, `/courses/{slug}/lecture/{id}`, `.../assignment/{id}`, `.../quiz/{id}` | `CourseController`, `QuizController` | |
| Categories | `/topics`, `/topics/{slug}` | `CategoriesController` | 2 levels (category → topic) |
| Auth | `/login` (Keycloak), `/local-login`, `/forgot-password*`, `/logout` | `AuthController` | registration disabled (commented out) |
| Cart/checkout | `/add-to-cart`, `/checkout`, `/gateway-ipn/*` | `CartController`, `GatewayController`, `IPNController` | session cart; unused in production |
| Student dashboard | `/dashboard`, `/dashboard/enrolled-courses`, `wishlist`, `settings`, `purchases`, `my-quiz-attempts`, `my-sessions` | `DashboardController`, `QuizController`, `TrainingSessionController` | |
| Instructor | `/dashboard/courses/new`, `{id}/information|curriculum|pricing|drip|publish`, `my-courses`, `assignments`, `courses-has-quiz`, `earning`, `withdraw`, `discussions`, `training_session`, `attendance` | `CourseController`, `CurriculumController`, `QuizController`, `AssignmentController`, `EarningController`, `DiscussionController`, `TrainingSessionController` | |
| Media | `/dashboard/media/upload|load_filemanager|delete` | `MediaController` | image resize + video metadata (getID3) |
| Admin | `/admin`, `/admin/cms`, `/admin/categories`, `/admin/courses`, `/admin/plugins`, `/admin/themes`, `/admin/settings/*`, `/admin/payments`, `/admin/withdraws`, `/admin/users` | `AdminController`, `PostController`, `CategoriesController`, `ExtendController`, `SettingsController`, `PaymentController`, `UserController` | |
| Public API | `POST /api/new-user`, `GET /api/send-coc-reminder` | `ApiController` | **no authentication** |
| Installer | `/installations`, `/installation_final` | `InstallationController` | route definitions are not in `routes/web.php`; `public/installations/` handles it |
| CMS | `/blog`, `/{slug}`, `/post/{id}` | `PostController` | catch-all `/{slug}` at the end of web routes |

### Plugin / hook system
`app/Module/Plugin.php` defines the WordPress-style API (`add_filter`, `apply_filters`, `add_action`, `do_action`, `has_filter` …).
`PluginManager` scans `app/Plugins/*` (currently empty), `ClassLoader` autoloads plugin classes, active plugins are stored in the `active_plugins` option. Themes can run PHP through `public/themes/<slug>/functions.php`, which `AppServiceProvider` `require`s on every request.
Hook points used in core: `app_configs`, `options`, `page_json_data`, `do_enroll`, `complete_course`, `payment_thankyou`.

---

## 6. Environment / run notes

- `.env.example` contains `APP_KEY`, `APP_URL=http://localhost/lms/source/public` and DB `root/root` defaults.
- Extra `.env` keys required: `KEYCLOAK_CLIENT_ID`, `KEYCLOAK_CLIENT_SECRET`, `KEYCLOAK_REDIRECT_URI`, `KEYCLOAK_BASE_URL`, `KEYCLOAK_REALM` (not in `.env.example`).
- PHP extensions: mbstring, curl, gd (Intervention), mysqli, zip; mPDF temp dir `storage/app/mpdf` must exist/writable.
- Run locally (Laragon): point vhost to `public/`, `composer install`, create DB, copy `.env`, `php artisan key:generate` **only on a fresh install**, then restore the DB from a dump (migrations alone will not build the schema — see §7).
- Scheduling: nothing in `app/Console/Kernel.php`; reminders rely on an external Windows task.

---

## 7. Issues found

Severity: 🔴 critical (security / data loss / broken) · 🟠 high · 🟡 medium · ⚪ low.
Each item names the file so it can be verified quickly.

### 7.1 Security

| # | Sev | Issue | Where |
|---|---|---|---|
| S1 | 🔴 | **Privilege escalation:** profile update mass-assigns every posted field (`$user->update(array_except($request->input(), ['_token','social']))`) and `User` has `$guarded = []`. Any logged-in user can POST `user_type=admin`, `active_status`, `email`, `password`, etc. | `DashboardController@profileSettingsPost`, `User.php:16` |
| S2 | 🔴 | **Unauthenticated public API that creates users** with the hard-coded password `abc123` and auto-enrolls them. No token, no throttle beyond default. Also leaks the full existing user record on duplicate email (409). | `ApiController@addNewUser`, `routes/api.php` |
| S3 | 🔴 | **Unauthenticated mass-mail endpoint** `GET /api/send-coc-reminder` (hard-coded user-id range and course id 7, prints addresses, `sleep(1)` per user, can be triggered by anyone to spam staff). | `ApiController@sendReminder` |
| S4 | 🔴 | **Hard-coded credentials & internal endpoints in source:** email-gateway user/password (`oss`/`oss`), internal IPs (`172.20.17.50`, `172.16.136.80`), Telegram chat id, staff emails. Also repeated in 3 controllers. | `ApiController`, `AuthController@sendResetToken`, `CourseController@sendReminderMail` |
| S5 | 🔴 | **`/clear` is public** (no auth). Runs `cache:clear`, `config:clear`, `optimize:clear` and deletes log files; anyone can hit it repeatedly (DoS / log wiping). | `routes/web.php:21`, `HomeController@clearCache` |
| S6 | 🔴 | **Password reset is broken & unsafe:** reset email is sent through an external HTTP gateway with `to` and `cc` = the user; the reset token is stored in plain text, never expires, is not cleared after use, and reset by token does not check `isset`. | `AuthController@sendResetToken/passwordReset` |
| S7 | 🔴 | **IDOR on purchases:** `/dashboard/purchases/view/{id}` loads *any* `Payment` with no ownership check. Similar missing ownership checks on instructor routes: `newSection`, `newSectionPost`, `updateSection`, `deleteSection`, `newLecture`, `updateLecture`, `editItem`, `deleteItem`, `dripPost`, `deleteAttachment`, discussion reply, quiz attempt review (`attemptDetail/attemptReview`), assignment evaluation — any instructor can modify any course. | `CourseController`, `QuizController`, `AssignmentController`, `DashboardController@purchaseView` |
| S8 | 🔴 | **Lecture/assignment/quiz content access:** `lectureView` fetches by ID only (slug ignored) and for **free** courses with `require_enroll` unset marks content open; `assignmentView` and `quizView` do not check enrollment at all. Attachments of *any* assignment submission are downloadable by any logged-in user who knows the hash. | `CourseController@lectureView/assignmentView/attachmentDownload` |
| S9 | 🔴 | **Stripe/PayPal flow flaws:** `gateway-ipn/stripe` is CSRF-exempt and has no `auth` middleware (`Auth::user()` null → crash); PayPal IPN handler does not verify `receiver_email`, `mc_gross`, currency or duplicate `txn_id`, and dereferences a possibly null `$payment`; if PayPal returns neither VERIFIED nor INVALID it returns `null` and marks declined. Enrollment is granted at checkout time (before payment confirmation) with status copied from the payment. | `GatewayController`, `IPNController`, `Payment::create_and_sync` |
| S10 | 🔴 | **File upload risks:** allowed types are checked with the *client-supplied* extension from an admin-editable option; original filename is used to build the slug; files go to `public/uploads` (web-executable). If `php`/`phtml` ever enters `allowed_file_types`, it is RCE. No server-side MIME sniffing, no size limit, no antivirus. | `MediaController@store` |
| S11 | 🔴 | **Disabled TLS verification** to Keycloak (`verify=false`) and to the mail gateway (`CURLOPT_SSL_VERIFYPEER=0`). | `AuthController@callback/callAPI`, `config/services.php` |
| S12 | 🟠 | `.env.example` ships a real-looking `APP_KEY`, and `InstallationController::env_default_value()` writes that same fixed key into every new install → all installs share a key (session/cookie forgery). | `.env.example`, `InstallationController` |
| S13 | 🟠 | **Installer** can `DROP DATABASE IF EXISTS` from user input and uses `die()`/`chmod 0777` on `.env`; guarded only by "no `.env` exists". | `InstallationController@installationPost` |
| S14 | 🟠 | **XSS surface:** ~407 unescaped `{!! !!}` in templates; `clean_html()` is `strip_tags` with an allow-list that includes `<iframe>`, `<link>`, `<a>`, `<img>` (attributes such as `onerror=`/`onload=`/`style` are not stripped; only the literal `javascript:` is removed). Stored XSS reachable via course descriptions, discussions, reviews, assignments, posts. | `functions.php:clean_html` + themes |
| S15 | 🟠 | `Option::update` accepts **any** key/value from the request (`SettingsController@update`) with no whitelist; also stores secrets (Stripe/S3/social keys) in plain text in `options`. | `SettingsController@update` |
| S16 | 🟠 | Blocked users (`active_status=2`) can still log in; Keycloak callback creates users with `user_type = NULL` and **no password** and logs in any email returned by SSO (existing local account is silently taken over by email match). | `AuthController` |
| S17 | 🟠 | Sessions: `AuthenticateSession` middleware commented out; logout is `Route::any` (CSRF-able, GET logout); no login throttling on local login. | `Kernel.php`, `routes/web.php` |
| S18 | 🟠 | SQL built by string interpolation (`DB::raw($sql)` with `{$this->id}` etc.). Values are internal ids today but the pattern is injection-prone. | `User::getGetRatingAttribute`, `Dashboard/Admin/EarningController` |
| S19 | 🟡 | `/ckfinder` route `require`s a plugin PHP file directly from `public/assets/plugins/ckeditor/ckfinder/` — an unauthenticated file manager endpoint if its config authenticates by default. | `routes/web.php:398` |
| S20 | 🟡 | `APP_DEBUG` + `Invalid Host` errors in the log show host-header injection probes (`foo"><script>…`); `TrustProxies`/trusted hosts not configured. | `storage/logs/laravel.log` |
| S21 | 🟡 | `LoginPost` open redirect via `_redirect_back_to`. | `AuthController@loginPost` |
| S22 | 🟡 | `UserController@users`: bulk delete/update by raw ids, admin id `1` special-cased, no self-protection; admin routes `add_administrator`, `storeAdministrator`, `administratorBlockUnblock`, `featureCourses`, `popularCourses` point to **non-existent methods** (404/500). | `UserController`, `AdminController`, `routes/web.php` |
| S23 | 🟡 | Video/attachment URLs are plain public files (`/uploads/...mp4`), so enrolled-only video is downloadable by anyone with the URL. No signed URLs / HLS. | `media_file_uri`, `video-player.blade.php` |
| S24 | ⚪ | Repository hygiene: `error_log` files (committed), `.DS_Store`, `public/assets.zip`, `resources/views/admin.zip`, `certificate.blade - Copy.php` committed; `vendor/` is correctly ignored but 6 108 asset files are tracked. | repo root |

### 7.2 Correctness / bugs

| # | Sev | Issue | Where |
|---|---|---|---|
| B1 | 🔴 | **Database cannot be rebuilt from migrations.** Models/code use tables and columns that no migration creates: `training_sessions`, `session_attendance`, `evaluation_table`, `evaluation_rating_table`, `employee_table`, `employee_stl`, `user_access_log_table`, `question_banks`, and columns `users.keycloak_id/emp_id/first_login_success`, `courses.company/est_completion_date/require_approval` (grep of `database/` finds none of these). `laravel.log` already shows `Table 'session_attendance' doesn't exist`. A new environment is only reproducible from a DB dump. | `database/migrations` |
| B2 | 🔴 | **`Course::delete_and_sync` bug:** `->whereCourseId('completed_course_id', $this->id)` is a wrong call (dynamic where with 2 args) → exception on course delete; also does not delete enrolls, reviews, discussions, wishlists, quizzes' attempts/answers. | `Course.php:71` |
| B3 | 🟠 | `Content::enrolled_course()` uses `Auth::check()` (boolean) as `$user_id`. `Content::getDripAttribute` uses `$this->unlock_days` of the *course* in `Course::getDripItemsAttribute` (should be `$dripContent->unlock_days`). | `Content.php:206`, `Course.php:410` |
| B4 | 🟠 | `CourseController::deleteSection` hard-deletes contents but not their attachments/completions; `deleteItem` uses `Content::destroy` with no recalculation (`sync_everything`) or ownership check. | `CourseController` |
| B5 | 🟠 | `QuizController::quizTimer` returns early in the middle of the method (`return $minutes;`), the rest is dead code; `Attempt::findOrFail($id)->first()` returns the **first row of the table**, not the requested attempt. Two routes point to it. | `QuizController.php:38` |
| B6 | 🟠 | `answerSubmit`: `$is_correct`/`$r_answer` undefined if `questions` is empty; `$option->id` on null if question has no correct option; only first attempt per quiz is supported (no retakes); only radio/checkbox are auto-graded. | `QuizController.php:233` |
| B7 | 🟠 | `freeEnroll`/`isEnrolled` use `DB::table` queries instead of relations → N+1 in listing pages (enrolled check per course card). `Course::completed_percent`, `getContinueUrlAttribute` run queries per course card. | `User.php`, `Course.php` |
| B8 | 🟠 | `Review::save_and_sync` and rating counters: `rating_count`, `*_star_count` columns are `tinyInteger` (max 127) → counters overflow after 127 reviews. Same for `total_lectures/assignments/quiz` (`tinyInteger`). | `create_courses_table` |
| B9 | ⚪ | Money columns use Laravel's default `decimal(16)` = (16,2); fine for now, but `courses.rating_value` is `decimal(3)` = (3,2) which cannot hold `5.00` reliably if the scale changes — consider a dedicated money type/integer cents before adding coupons and multi-currency. | `create_courses_table` |
| B10 | 🟡 | `GatewayController::stripeCharge` uses `$charge->source->US` (invalid property) for `card_country`; returns nothing when status ≠ succeeded. | `GatewayController.php:62` |
| B11 | 🟡 | `HomeController@courses`: company filter hard-codes `scomm`/`stl`; guests see only `scomm`+`all` but the route requires login anyway. User with neither company sees everything. | `HomeController.php:61` |
| B12 | 🟡 | `CourseController::acknowledgementStore` is a bulk-generation utility with a hard-coded quiz id (65) exposed as a GET route for any logged-in user; `pdfDownload`/`acknowledgementDownload` trust `name`, `emp_id`, `date_compl` from the **query string** → anyone can print a certificate for any name/course without completing it. | `CourseController.php:903-1007` |
| B13 | 🟡 | `ExtendController::activateTheme` includes `ThemeInfo.php` with `include_once` for each theme dir (fatal if a theme folder lacks it); `pluginAction` has no whitelist; theme `functions.php` executed on every request. | `ExtendController`, `AppServiceProvider` |
| B14 | 🟡 | `plugin_activated()` is wrapped in `if ( function_exists(...))` (missing `!`) so it is **never defined**. | `functions.php:1676` |
| B15 | 🟡 | `AppServiceProvider::boot` swallows **all** exceptions silently and runs 20+ option reads and a full `options` table load on every request (including `Option::all()` and DB connect). If the DB is down the site silently runs without configuration. | `AppServiceProvider.php` |
| B16 | 🟡 | Bulk-enroll in `informationPost` sends one HTTP email per user with `sleep(2)` inside the web request (timeouts for >15 users) and inserts `enrolls` without checking course is published; emails are sent **before** the DB insert. | `CourseController.php:296` |
| B17 | 🟡 | Debug leftovers: many commented-out `dd()` blocks, unreachable code after `return`, `print_r` + `echo` in controllers, 600 lines of dead commented code in `curriculum()`. | various |
| B18 | ⚪ | `unique_slug` appends the counter twice in some paths; `Route::get('post/{id?}')` is declared *after* `Route::get('{slug}')` so `/post/5` is matched by the catch-all first. | `functions.php`, `routes/web.php:395` |

### 7.3 Architecture & code quality

- **Fat controllers, no service layer.** `CourseController` (1 010 lines), `TrainingSessionController` (931), `QuizController` (688). `TrainingSessionController` contains a **copy-pasted duplicate of ~550 lines of `CourseController`** (curriculum, pricing, drip, publish, reviews, PDF, …), most of it unreachable.
- **Duplicated infrastructure code:** `callAPI()` cURL helper copy-pasted in 3 controllers, email HTML bodies inline in controllers, 6× copy-pasted transaction-id generation in `GatewayController`.
- **Business logic in views** (Blade runs queries such as `Category::whereStep(0)...` in `header.blade.php`, calls `Auth::user()->...` in loops).
- **Config in the database + helper globals** (`get_option`, `config('options')`) make code hard to test and cache (`php artisan config:cache` must not be used with the current provider logic).
- **Stringly-typed state**: statuses (`'success'`, `'pending'`, `'onhold'`, `1..4`), `item_type`, `user_type` are raw strings/ints; JSON stored in text columns (`users.options`, `contents.options`, `courses.video_src`) including progress data that should be relational.
- **Eloquent models in `app/` root**, `$guarded = []` everywhere, route model binding unused (`Course::find($id)` then manual 404), no form requests / validation classes, no API resources, no policies.
- **No automated tests** (only the default `ExampleTest`, which itself will fail because `/` requires login).
- **No queues / jobs / events**: emails, PDF generation, bulk enrollment, Telegram notifications all run synchronously. `QUEUE_CONNECTION=sync`, `CACHE/SESSION=file`.
- **No caching** of catalogue, categories, ratings.
- **Legacy stack:** Laravel 8 (EOL), PHP 7.3 (EOL since 2021), Stripe SDK 7.x, `fzaninotto/faker` (abandoned), `fideloper/proxy` and `fruitcake/laravel-cors` (now in core), `facade/ignition` (replaced), `minimum-stability: dev`, `app/ID3` vendored instead of `james-heinrich/getid3`, `public/assets/plugins/ckeditor` 4 (EOL), `bootstrap.min.css` header comment says v3.3.6.
- **Internationalisation:** two translation systems and many hard-coded English strings (emails, `"Dear Colleagues"` text, JS alerts).
- **Logging/ops:** `laravel.log` is 1.2 MB with repeated errors; `error_log` files committed; no health check; `.bat` scheduler hitting a public URL instead of `artisan schedule:run`.

### 7.4 Performance

- Option table + theme `functions.php` loaded on every request (see B15).
- N+1 queries on course listing (author, rating, enrolled, progress per card) and in the dashboard.
- Unpaginated or `->get()` usage in several instructor pages; `User::users` paginates at 100.
- Search uses `LIKE '%…%'` on `courses.title`, no full-text/indices; `courses.slug`, `contents.slug`, `enrolls(user_id, course_id, status)`, `completes(user_id, course_id)` indexes are missing in migrations.
- Static assets: 75 MB `public/assets`, un-minified/unbundled CSS (`style.css` 2 469 lines) and 1 259-line `main.js`; `webpack.mix.js` exists but themes do not use it; no cache busting.
- Videos served from the PHP host's disk (no CDN/streaming/HLS).

### 7.5 UI / UX gaps (relative to a modern marketplace like Udemy)

- Whole site requires login; no public landing, search, or course preview.
- Header/hero are tied to hard-coded SComm assets (`img-scl-logo.png`, inline CSS in `header.blade.php` pointing to `../public/assets/images/img-01.png`).
- Theme is jQuery + server-rendered; no component system, partial page updates are hand-written ajax returning HTML strings.
- Course player is a basic page per lecture (`lecture.blade.php`); no persistent sidebar, notes, speed control, auto-play next, resume position, Q&A inside the player, or transcript.
- Cards (`template-part/course-loop.blade.php`) lack hover preview, "bestseller" badges, instructor line, duration/lecture count formatting, wishlist heart on card.
- Mobile/responsive behaviour is partial (Bootstrap 4 grid but fixed paddings, 55 px hero padding).
- RTL stylesheet exists but is not fully maintained.
- No dark mode, accessibility audit (alt text, keyboard focus, ARIA), or skeleton loaders.

---

## 8. Recommended improvements (priority order)

### Phase 0 — Safety net (do first, ~1–2 days)
1. Export the current DB schema (`mysqldump --no-data`) and create a **baseline migration** (or `schema:dump`) covering all missing tables/columns (B1).
2. Rotate and externalise all secrets: the mail-gateway credentials, Keycloak secret, `APP_KEY` (note: rotating `APP_KEY` logs everyone out), S3/Stripe keys; move to `.env` + `config/services.php`; remove them from git history.
3. Lock down: delete or protect `/clear`, `/api/new-user`, `/api/send-coc-reminder`, `/ckfinder`, installer routes (S2, S3, S5, S13, S19). Use an API token (Sanctum or a shared-secret middleware) + IP allow-list for the HR integration.
4. Fix S1 immediately: whitelist fillable fields on profile update (`name, job_title, phone, about_me, photo, ...`) and remove `$guarded = []` from `User`.
5. Add ownership checks (S7/S8) — introduce `CoursePolicy`, `ContentPolicy`, `PaymentPolicy` and use `$this->authorize()`.
6. Enforce `active_status` at login; replace Keycloak auto-link by email with a `keycloak_id` match.
7. Make certificate/acknowledgement generation use server-side data (completion record) not query-string input (B12).
8. Turn TLS verification back on for Keycloak and the mail gateway (install the corporate CA instead).

### Phase 1 — Stabilise & clean (1–2 weeks)
- Remove dead code: delete the duplicated half of `TrainingSessionController`, all commented `dd()` blocks, `resources/views/pdf/certificate.blade - Copy.php`, `*.zip`, `error_log`, `.DS_Store`; add them to `.gitignore`.
- Create one `Mail`/`Notification` layer: `App\Services\MailGateway` (single `callAPI`), queue it (database queue), move the HTML to Blade mail templates.
- Move option/config loading to a cached service (`Cache::rememberForever('options')`, bust on save). Stop swallowing exceptions in `AppServiceProvider`.
- Add Form Requests for every POST, whitelist `Option` keys, store secrets encrypted (`Crypt`).
- Replace `clean_html` with `mews/purifier` (HTMLPurifier) and escape by default in Blade; audit the 407 `{!! !!}`.
- Fix bugs B2–B14; widen integer/decimal columns (B8, B9) via migration.
- Add DB indexes and eager loading to kill N+1.
- Add feature tests for: login/roles, enroll, lecture access, progress/completion, quiz attempt, payment status transitions, API auth.

### Phase 2 — Standardise (2–4 weeks)
- Upgrade path: PHP 7.3 → **8.2/8.3**, Laravel 8 → 10 → 11 (step by step), drop `fideloper/proxy`, `fruitcake/laravel-cors`, `facade/ignition`, `fzaninotto/faker`; Stripe SDK → current, use PaymentIntents + webhooks (signature-verified) rather than direct `Charge`.
- Namespaces: move models to `App\Models`, controllers to resource controllers + route model binding, domain folders (`Courses`, `Learning`, `Payments`, `TrainingSessions`).
- Introduce Services/Actions (`EnrollStudent`, `CompleteLesson`, `GradeAttempt`) and Events/Listeners (`StudentEnrolled`, `LessonCompleted`, `CourseCompleted` → certificate/notification).
- Replace JSON progress in `users.options` with a proper `lesson_progress` table (user_id, content_id, completed_at, last_position_seconds).
- Enums for statuses (`CourseStatus`, `EnrollStatus`, `PaymentStatus`, `ContentType`, `UserRole`).
- Add `spatie/laravel-permission` (or Gates) for roles/permissions; support multiple roles per user.
- Frontend build pipeline: Vite + npm, bundle/minify, versioned assets, remove vendored copies from git (install via npm).
- CI: GitHub Actions with PHPUnit, Pint/PHPStan (Larastan level 5+), `composer audit`.
- Observability: Sentry/Bugsnag, structured logs, daily log rotation; scheduler via `Kernel::schedule()` + one cron/Task Scheduler entry (`php artisan schedule:run`).

---

## 9. Plan: turning it into a Udemy-style platform

Build **on top of** the cleaned codebase; do the Phase 0/1 work first, otherwise every new feature inherits the security gaps.

### 9.1 Product features (gap vs. Udemy)

| Area | Udemy behaviour | Current state | Work |
|---|---|---|---|
| Public marketing site | public home, category pages, SEO course pages | login-wall on everything | remove `auth` from catalogue routes; add SEO (meta, OpenGraph, sitemap, JSON-LD `Course`), public preview lectures (field `is_preview` already exists) |
| Search | instant suggestions, filters (level, price, duration, rating, language, features), sort | basic `LIKE` + filters | add Laravel Scout (Meilisearch/Typesense), facets, autosuggest, store `language`, `has_subtitles` |
| Course landing page | hero with preview video, price box sticky, "What you'll learn", curriculum accordion, instructor, reviews w/ distribution bars, "students also bought" | partially present (`course.blade.php`) | redesign + related-courses query, sticky purchase card, rating histogram (data exists) |
| Course cards | image, title, instructor, rating, enrolments, price, badges, hover popover | simple card | new Blade component + `bestseller/new/updated` computed flags |
| Cart & checkout | multi-course cart, coupons, promo pricing, multiple gateways | cart exists (session), no coupons | persist cart in DB, add `coupons` + `coupon_usages`, tax/fees, order table (rename `payments` → `orders` + `order_items`) |
| Learning player | left curriculum sidebar, video with speed/quality/captions/resume, notes with timestamps, Q&A, announcements, "mark complete" auto at 90 % | per-lecture page | new SPA-like player (Alpine/Vue/Livewire) with `lesson_progress`, `lesson_notes`, `captions` (VTT), HLS via S3+CloudFront/Mux/Bunny |
| Progress & certificates | % progress, completion certificate with verification URL | progress cached in JSON, certificate from query string | `certificates` table with unique code + public verify page; generated on `CourseCompleted` event |
| Quizzes | multiple attempts, practice tests, explanations | one attempt, 2 types | `quiz_attempts` retake rules, show explanations, more question types |
| Instructor studio | course creation wizard, performance dashboard, reviews, Q&A, revenue reports, promotions | present but dated | new wizard UI, analytics (enrolments/revenue per course, completion rate, rating trend) |
| Student profile | "My learning" tabs (All, Wishlist, Archived, Learning tools), progress bars | basic dashboard | redo as "My learning" |
| Ratings & reviews | helpful votes, instructor replies, filters | basic | add `review_replies`, `review_votes` |
| Notifications | in-app + email | none (ad-hoc emails) | Laravel Notifications (database + mail), preferences |
| Wishlist, gifts, collections | yes | wishlist only | optional |
| Subscription / business plan | Udemy Business | custom company/company filter | translate to **organisation/team** model: `organizations`, `teams`, learning paths, mandatory assignments w/ due dates (replaces `company` column + hard-coded course ids 7/8) |
| i18n | multi-language UI & courses | partial | `lang/` JSON translations, course `language` |
| API | public API + mobile apps | none | Sanctum-protected REST/JSON API (`/api/v1`) with API Resources; later mobile app |

### 9.2 UI/UX redesign approach
1. Create a **design system**: tokens (colours, spacing, type scale), then Blade components (`<x-course-card>`, `<x-rating>`, `<x-price>`, `<x-accordion>`, `<x-modal>`). Use Tailwind or keep Bootstrap 5 — pick one and stop mixing.
2. Replace the `edugator` theme with a new theme folder (`public/themes/udemy-like`) *or* move views to `resources/views` and drop the dynamic-theme system (recommended: the multi-theme feature is unused and is a maintenance/security cost).
3. Keep server-rendered Blade for SEO pages; use **Livewire/Alpine** (or Inertia+Vue) for interactive areas: player, curriculum builder, search, cart.
4. Performance budgets: LCP < 2.5 s, lazy-load images, responsive `srcset` (Intervention already generates sizes in `config/media.php`), CDN for assets and video.
5. Accessibility: WCAG 2.1 AA — keyboard navigable player, captions, contrast, form labels.
6. Mobile-first layouts; consider a PWA for offline notes/progress.

### 9.3 Suggested sequence
1. **Sprint 0–1:** Phase 0 security + baseline migration + tests harness + CI.
2. **Sprint 2–3:** Clean/refactor core domain (Enroll, Progress, Quiz, Payments) behind services, add policies; PHP/Laravel upgrade.
3. **Sprint 4:** New design system + public landing/catalogue/search + course landing page.
4. **Sprint 5–6:** New learning player + progress table + certificates with verification.
5. **Sprint 7:** Instructor studio revamp + analytics.
6. **Sprint 8:** Cart/coupons/orders (if monetisation needed) or organisation/learning-paths (if staying corporate).
7. **Later:** notifications, API/mobile, subscriptions/business plans.

---

## 10. Open questions for the team

1. Is monetisation (Stripe/PayPal/cart) needed, or will this stay an internal/corporate portal? (Decides whether to keep or delete the payment code.)
2. Must Keycloak remain the only login? (Decides whether local login/social login/registration code can be removed.)
3. Are multiple themes/plugins required, or can the dynamic theme/plugin system be removed to simplify?
4. Where is the authoritative production DB schema/dump (the repo's migrations are incomplete)?
5. Target PHP version on the production server (the repo is pinned to 7.3.7)?
6. Is the HR → `/api/new-user` integration still active, and who calls `/api/send-coc-reminder`?
7. Preferred front-end stack for the redesign (Blade + Livewire/Alpine, Inertia + Vue, or a separate SPA)?
