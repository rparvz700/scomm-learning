# Plan: bringing "training-survey" (sessions, attendance, surveys) into the learning portal

Status: **plan for review (v0.1)**. Nothing has been built. Sources read: the folder `training-survey-main/` (Laravel 11 application, 210 files) and the database dump `learning_impact_live.sql` (loaded into a scratch database to measure it, then dropped).

---

## 1. What the other application is

An internal **L&D operations tool** for *classroom / live training sessions* and the **learning-impact survey** that follows them. It is not an online-course system; it does not overlap with the Courses module.

### 1.1 What it does (as built)
| Area | What happens today |
|---|---|
| **Sessions ("trainings")** | L&D creates a training with a batch number, mode (offline / online / hybrid), location, category (Competence, Culture, Leadership, Diversity & Inclusion), a trainer, a description / outline / summary, and one or more **days** (date, start and end time). Excel **bulk upload** of trainings with their participants (staged, validated, correctable before commit). |
| **Trainers** | Directory of 44 trainers (37 external, 7 internal), name, e-mail, institute, active flag. |
| **Trainees (participants)** | Employees are added to a training from the **HR database** (company, hr id, designation, department). Adding a participant also creates their local login (default password) and the **supervisor's** login, and creates two survey "slots": one for the trainee and one for the supervisor ("HoD"). |
| **Attendance** | Per training day. The trainee opens "My attendance", sees today's sessions, and enters a **6-digit PIN** that L&D generated (with an expiry in minutes) during the session window. L&D can also toggle attendance by hand in a matrix (participants × days) and export it to Excel. |
| **Learning-impact survey** | After a training, within a **survey window** (start and expiry date, separate windows for trainee and supervisor): the trainee answers Likert questions chosen by the training's **category** and mapped to **KPIs** (16 KPIs with weights, 20 questions); the supervisor ("HoD") answers a parallel set about the employee they manage. Each submission stores per-KPI scores, an **average index** (1–5) and open text. A trainee can also answer "I did not attend". Daily job e-mails people whose window is open and who attended. |
| **HoD calendar e-mails** | L&D compiles a monthly list of upcoming trainings per head of department (their team members enrolled), reviews it, and sends it manually; batches, items, de-duplication, exclusions list, resend, log / redirect / live delivery modes. |
| **Reports** | Completion report, survey report, training report (trainee vs supervisor index per training), **Impact report** (overview cards and list, by year and month), **Department report**, Excel exports of each. Dashboard with yearly totals, response rates and category scores. |
| **Access** | Spatie roles (`Super Admin`, `admin`, `trainee`, `hod`) and 16 permissions (training / trainee / trainer / KPI / question / survey / reports management, team surveys, all submissions, dashboard, user and role admin). Keycloak SSO (Socialite) beside a manual login. |
| **Integrations** | HR **database** (read-only, separate connection) with `employee_table`, `company_table`, `department_table`, `designation_table`, `supervisor_table`; an HR **API** (`getHods`, supervisors by e-mail, employee roster) with a bearer token; an internal **mail API** ("OSS") used instead of Laravel mail; one public JSON endpoint `/api/trainings?email&year`. |

### 1.2 Size of the data (measured on the dump)
| | Rows | Notes |
|---|---|---|
| Trainings | 65 | 30 in 2025, 35 in 2026; 56 offline, 7 hybrid, 2 online; 47 Competence, 15 Culture, 2 Leadership, 1 D&I |
| Training days | 48 | only 35 trainings have day rows; 10 have an attendance PIN |
| Trainee rows | 1,818 (613 distinct people) | company code 1 = 1,554, 2 = 258, 3 = 6 (**unknown code**) |
| Submissions | 3,023 | trainee: 837 completed, 977 pending, 7 "not attended"; supervisor: 273 completed, 929 pending |
| Responses | ~3,069 | Likert answers |
| Attendance rows | 684 | |
| Users | 797 | roles: 524 trainee, 164 hod, 4 admin, 1 super admin |
| KPIs / questions / trainers | 16 / 20 / 44 | |

**Overlap with this portal:** 776 of the 797 users (97 %) and 600 of the 613 distinct trainees already have an account here (matched by e-mail), so people do not need new accounts.

### 1.3 Quality and security findings (to fix while migrating, not to copy)
1. **Shared default password**: 515 accounts carry the same bcrypt hash (the code creates users with a fixed password). *Never import password hashes.*
2. **Unauthenticated API**: `/api/trainings?email=&year=` returns a person's trainings to anyone who knows an e-mail.
3. **TLS verification switched off** for the HR API and Keycloak (`withoutVerifying`, `verify => false`).
4. **PIN check** has no rate limit (6 digits can be brute-forced) and compares day / time as strings in server time.
5. **DataTables HTML built in controllers** with unescaped names and titles (stored XSS risk).
6. **Survey answers are not validated** (any text accepted for a 1–5 question) and a double submit creates duplicate responses.
7. **Data quality**: 3 trainee e-mails with trailing spaces, 6 trainee submissions without a trainee row, 30 trainings with no survey window, dates stored as `0000-00-00`, 187 users who were never trainees, company code 3 unexplained, `EngagementService` / `ReportingService` refer to classes that do not exist (dead code from another project).
8. Names that look like e-mail addresses in `trainee_name`; duplicated identity data (users, trainees, HR) with no single owner.

---

## 2. How it fits our Core (the idea in one paragraph)

A training session is **a learning item** like a course. It is registered in `learning_items` (`type = session`, `module = training`), people enrolled in it get a `learning_record`, attendance moves that record from *enrolled* to *completed*, and the follow-up survey is **a second learning item** (`type = survey`) assigned to the attendee and to their manager with a due date. Everything the learner needs then appears in the places they already look: **Home** (due soon, today's sessions), **My learning**, **notifications**, the **transcript**, search, and the **compliance / manager** views. L&D gets one **Training operations** workspace for everything the old application did.

The module plugs in through the contract already built (`App\Contracts\LearningModule`, `ModuleRegistry`) and the Core services (assignments, records, notifications, completion event).

### 2.1 Concept mapping
| Old application | New home in the portal |
|---|---|
| `trainings` | `training_sessions` (module table) + one `learning_items` row (`type = session`) |
| `training_days` | `training_session_days` |
| `trainees` | `training_session_participants` + a `learning_records` row per person |
| `training_attendances` | `training_session_attendance` (per person per day, with how it was marked: PIN / manual / QR) |
| `trainers` | `trainers` (optionally linked to a portal user, so a trainer can open their own roster) |
| `kpis`, `survey_questions` | `survey_kpis`, `survey_questions` (audience: participant / manager; category-based question sets) |
| `submissions` + `responses` | `survey_submissions` + `survey_answers`; each submission is also a `learning_records` row of a `survey` learning item |
| HoD notification tables | `training_calendar_batches` / `_messages` + the portal's notification and mail layer |
| Spatie roles & permissions | existing roles: learner, **manager** (= HoD), **L&D admin**, admin, plus new permissions `sessions.manage`, `attendance.manage`, `surveys.manage`, `training.reports` |
| HR database / API | the planned **HR sync** (section 7) filling company, department, designation, manager |
| Keycloak login | the planned **SSO** (phase 6a), shared |
| Training categories | portal topics/categories (keep the four as a "learning focus" tag) |

### 2.2 What stays out
- The old user, role and login screens (the portal has them).
- Their Excel template for users and the dashboards built on DataTables: rebuilt on the portal's components.
- Dead code (`EngagementService`, `ReportingService`, dimension scores).
- The OSS mail gateway as a hard dependency: wrapped as one *mail channel* behind a setting (log / redirect / live kept), so it can be replaced by normal SMTP later.

---

## 3. Data model (additive; nothing existing changes)

New tables, all with `uid`, soft integrity checks in the importer (no foreign keys, matching the rest of the schema):

```
training_sessions            id, uid, title, batch_no, mode, location, online_link, focus (Competence|Culture|Leadership|D&I|other),
                             description, outline, summary, trainer_id, company, capacity, status (draft|published|completed|cancelled),
                             survey_start, survey_expiry, manager_survey_start, manager_survey_expiry,
                             pin_hash, pin_generated_at, pin_expires_at, legacy_id, timestamps
training_session_days        id, session_id, date, starts_at, ends_at
training_session_participants id, session_id, user_id, status (invited|enrolled|attended|partial|absent|cancelled), source (hr|self|manager|import), unique(session_id,user_id)
training_session_attendance  id, session_day_id, user_id, method (pin|manual|qr|import), marked_by, marked_at, unique(session_day_id,user_id)
trainers                     id, name, email, institute, type (internal|external), user_id?, active
survey_kpis                  id, name, description, weight
survey_questions             id, kpi_id, focus, audience (participant|manager), text (translatable), scale (1-5 | yes-no | text), active
survey_submissions           id, learning_item_id, session_id, user_id, audience, status (pending|submitted|not_attended|expired), submitted_at,
                             average_index, kpi_scores json, open_text, subject_user_id? (manager survey is about a person)
survey_answers               id, submission_id, question_id, value
training_calendar_batches    (the HoD calendar e-mail, same idea as the old batches/notifications/items/exclusions)
```
`learning_items.type` gains `session` and `survey`; `learning_records.status` is reused (a session: *not started → in progress → completed* by attendance rule; a survey: *not started → completed*, with `not_attended` mapped to *completed with outcome "did not attend"*). A `legacy_id` column keeps the old ids for traceability and for the dry-run reports.

**Rules decided up front (to confirm, see section 9):**
- A session record is **completed** when the person attended every day (or the configured minimum, e.g. all-but-one).
- The participant survey opens when `survey_start` passes **and** the person attended at least one day; the manager survey opens on its own window and is about each attendee on the manager's team.
- Survey answers are validated (1–5 integers), one submission per person per session and audience (unique), and become read-only after submit.
- Average index = the existing weighted KPI formula; keep the old numbers reproducible so historic reports match.

---

## 4. Migration of the existing data

A repeatable importer with a **dry-run report**, in the style of `course:import --dry-run`: `php artisan training:import-legacy --source=<db or sql> [--dry-run]`.

1. **People**: match `users.email` (trimmed, lower-cased) to portal users: 776 of 797 match. Unmatched (21) are listed for L&D: create as inactive learners or skip. **No password is imported.** Roles map: `hod` → *manager* role, `admin` / `Super Admin` → *L&D admin* / admin, `trainee` → learner.
2. **Trainers** → `trainers` (link to a user when the e-mail matches).
3. **Trainings** → sessions (+ days; trainings without day rows are imported as they are (no day created, decision 13); survey windows of `0000-00-00` become empty and are reported).
4. **Participants** → participants + learning records; trailing-space e-mails trimmed; company code 3 reported for a decision; submissions without a trainee row reported (6).
5. **Attendance** → attendance rows (`trainee_id` is the *old* users id, mapped through e-mail); method = `pin` where the training had a PIN, otherwise `manual`.
6. **KPIs, questions, submissions, responses** → survey tables; the stored `average_index` and `kpis` JSON are kept as imported, and a check recomputes them from the responses and lists differences.
7. **HoD notification history** (empty in the dump) is not migrated; the exclusion list (1 row) is.
8. Report at the end: counts per table, unmatched, merged, skipped, and a reconciliation (e.g. *837 completed trainee surveys in, 837 out; average index unchanged*).

Cut-over: freeze the old app (read-only) for one day, run the importer once more for the delta (idempotent on `legacy_id`), redirect the old URLs, keep the dump archived.

---

## 5. Navigation plan (graceful, role-aware, nothing crowded)

### 5.1 Header (everyone)
Today: `Home · Browse · Learning paths · My learning · [Instructor studio]`. Proposed:

```
Home · Courses · Sessions · Paths · My learning        [search] [🔔] [🌓] [EN|বাংলা] [avatar ▾]
```
- **Browse → Courses**: names the two kinds of learning clearly.
- **Sessions** (new, everyone): the calendar and catalogue of live training.
- The header never gets a seventh item: the L&D and manager tools live in the avatar menu and in one workspace (below). Modules registered through `ModuleRegistry` can add an entry, but only a *learner-facing* one.
- On phones the primary items collapse into the existing menu; **Sessions** and **My learning** stay the two primary actions.

### 5.2 Avatar menu (by role)
| Group | Items | Who |
|---|---|---|
| Learning | My learning · Transcript · My surveys (badge with the number due) | everyone |
| Team | My team · Team surveys (badge) | managers |
| Teaching | Instructor studio · Course assignments | instructors |
| **L&D workspace** | **Training operations** · Assign learning · Compliance · Reports · Approvals · Paths | L&D admin, admin |
| Administration | People · Organisation · Categories · CMS · Media · Settings | admin |
Group titles in the menu, thin dividers, counts as small badges.

### 5.3 "My learning" becomes the learner's one home
Tabs: **Courses · Sessions · Surveys to do · Certificates**. Sessions shows *Upcoming / Attended*, surveys shows the *window* ("closes in 3 days"). Same card language as courses, so nothing feels bolted on.

### 5.4 Home additions (no new page)
- A **"Today"** strip at the top when the user has a session today: title, time, place or link, and a primary **Check in** button (disabled with an explanation outside the window).
- The existing *Due soon* list also contains **surveys** (type icon + deadline).
- *Recommended* stays course-focused; upcoming sessions appear as a compact "Coming up" row (next 3).

### 5.5 L&D workspace: `/training` (one tab bar, same pattern as the admin area)
`Overview · Sessions · Calendar · Participants · Attendance · Surveys · Questions & KPIs · Trainers · Calendar e-mails · Reports`
- Visible only with the new permissions; each tab is a normal page with the portal breadcrumb. No second layout, no separate app shell.

### 5.6 Old URLs
`/surveys`, `/my-attendances`, `/trainings/*`, `/report/*` redirect to the new equivalents for a transition period.

---

## 6. UI / UX plan

Design rules: reuse the summit components (cards, badges, tabs, accordion, progress, alerts, modal), the navy / blue tokens, light and dark, English and Bangla, keyboard and screen-reader support, mobile first for everything a *participant* touches (they use phones in the training room).

### 6.1 Learner screens
| Screen | Design |
|---|---|
| **Sessions** (`/sessions`) | Two views, toggle **List | Calendar**. List: cards grouped *Today / This week / Later*, each with date block, title, mode badge (Offline / Online / Hybrid), place, trainer, seats left, and one action (*Enrol*, *Enrolled*, *Waitlist*, *Full*). Filters: month, mode, focus, company, "my sessions". Calendar: month grid with colour by focus, click opens the card. |
| **Session page** | Like the course landing page: header band (title, date range, mode, place or join link), right card with the action and an **Add to calendar (.ics)** link, tabs *Overview · Agenda (days and times) · Trainer · Materials* (later: slides after the session). Shows your status per day (attended ✓ / upcoming). |
| **Check in** | On the Today strip and on the session page: a large 6-box **PIN input** (numeric keypad on phones), live state line ("Check-in is open until 13:00" / "opens at 10:00"), success state with a check mark and the next step ("Your feedback survey opens on 12 Aug"). Rate-limited and explained errors ("That PIN has expired: ask your trainer"). QR option later (scan opens the same screen pre-filled). |
| **Survey (participant)** | One page, **stepper by KPI group** (e.g. "Content 1/4"), each question a row with five large labelled choices (1 Strongly disagree … 5 Strongly agree) as radio buttons that work by touch and keyboard, progress bar, autosave of answers in the browser, an optional comment, a clear **"I did not attend"** link (confirm dialog), review step, success page. Expired and not-yet-open states explain themselves. |
| **My surveys** | List with status chips (*Open · Closes in 2 days · Done · Expired*), included in the bell and the Home due list. |

### 6.2 Manager ("HoD") screens
- **Team surveys**: sessions your team members attended in the last N months, with a progress ring (*5 of 8 assessed*). Opening a session shows the team members as rows with a short assessment each (same rating component, side panel or inline accordion, "Next person" button), plus your own overall comment. Saved per person.
- **My team** (exists): gains a **Sessions** column (attended, upcoming) so managers also see what their people are enrolled in.
- Calendar e-mail: managers receive the monthly list (replaces the HoD notification mail) and can see the same list online under *Team → Upcoming sessions*.

### 6.3 Trainer view
If the trainer is a portal user: *My sessions* shows rosters and a **Generate PIN** panel: the PIN in very large type, countdown to expiry, *Regenerate*, and a live count of check-ins. Read-only roster otherwise.

### 6.4 L&D workspace screens
| Screen | Design |
|---|---|
| **Overview** | Four stat tiles (sessions this year, participants, attendance rate, survey response rate), *Needs attention* list (sessions starting soon without a trainer or roster, surveys closing with low response, cancelled seats), small trend chart by month, category bars. |
| **Sessions** | Table with filters (year, month, focus, mode, trainer, status), bulk actions (publish, duplicate to next batch, cancel), and a **Create session** button. Row opens the **session workbench**. |
| **Session workbench** (one page, tabs) | *Details* (the form, in sections: basics, schedule with day rows and "repeat weekly", trainer, survey windows with sensible defaults such as +1 day to +14 days, focus) · *Participants* (add from HR by search, paste e-mails, upload Excel/CSV with the same validation preview as the old bulk upload, self-enrolment on/off, capacity and waitlist) · *Attendance* (matrix: participants × days, tap to toggle, "mark all present" per day, PIN panel, export) · *Survey* (windows, who has answered, send reminder, preview the form) · *Results* (KPI bars, comments, trainee vs manager comparison) · *Activity* (what changed). |
| **Bulk upload** | Keep the strong part of the old tool: upload → staged validation table with inline fixes → commit; plus a template download. Opens as a modal wizard from *Sessions*. |
| **Calendar** | Month / week grid of all sessions, drag-free (click opens the workbench), colour by focus, conflict warning when a trainer or room is double-booked. |
| **Questions & KPIs** | Two tabs. KPIs: name, weight, description. Questions: grouped by focus and audience, add / edit in place, reorder, translations (EN/BN), "used in N sessions" before deleting. |
| **Trainers** | Simple list with type, institute, active toggle; link to portal user. |
| **Calendar e-mails** | The batch workflow of the old app on one screen: choose month → *Compile* → review per head of department (preview of the e-mail) → *Send* / *Discard* / *Resend*; exclusions list; delivery mode shown as a banner (Live / Redirect to test address / Log only). |
| **Reports** | A reports hub (also home for existing compliance): *Completion, Survey, Training, **Impact**, Department*, each with filters (year, month, focus, company, department), summary tiles, chart, table, **CSV / Excel export** and print. Saved filters and a weekly e-mail digest are an optional later step. |

### 6.5 New shared components (added to `/ui`)
`session-card`, `date-block`, `month-calendar`, `stat-tile` with trend, `rating-scale` (1–5 radio group), `pin-input`, `attendance-matrix`, `stepper`, `empty-state` variants, `status-chip` for survey windows. Each documented in light and dark, English and Bangla.

### 6.6 Notifications (portal bell + e-mail)
Session reminder (day before and morning of), check-in open, survey opened / closing in 2 days / closed, manager survey requested, seat confirmed or waitlist promoted, calendar e-mail for managers. Per-user preferences (in-portal always, e-mail on/off) and the old delivery modes kept as an admin setting.

---

## 7. Sharing the HR and login work (phase 6 gets simpler)

The other application reveals the HR system's real shape, which is exactly what our HR sync needed:

```
employee_table   id, name, hr_id, email, company_id, designation (→designation_table.id), department (→department_table.id), status ('Active')
company_table    id, short_name           (1 = SComm, 2 = STL)
department_table id, name, short_name
designation_table id, name
supervisor_table email, status (1 = active)     + HR API: getHods?company=, employees by supervisor e-mail
```
Plan: configure `config/hr.php` against these tables (company map, department short name, designation name, **supervisor → `users.manager_id`**), and retire the old app's direct HR queries: managers ("HoDs") then come from `manager_id`, not from a second lookup. The same Keycloak realm serves both (SSO scaffold already built). One identity, one org structure.

---

## 8. Roadmap

| Phase | Weeks* | Deliverable | Exit criteria |
|---|---|---|---|
| **T0 Decisions** | 0.5 | answers to section 9; HR DB read access; export of the 21 unmatched users | decisions recorded |
| **T1 Foundation** | 2 | tables, models, `session`/`survey` item types, module registered, **importer with dry-run**, read-only *Sessions* list + session page + *My learning → Sessions* tab | dry-run on the dump reconciles; learners see their historic sessions |
| **T2 Operations** | 3 | session workbench (create/edit, days, trainers, participants incl. HR search and Excel/CSV upload), enrolment and capacity, attendance by PIN and manual, trainer view, calendar, notifications for sessions | L&D can run a real session end to end without the old app |
| **T3 Surveys** | 3 | KPIs and question bank, participant survey flow, manager survey flow, windows and reminders, "did not attend", results tab | a new session collects both surveys; scores equal the old formula |
| **T4 Reporting and HoD mail** | 2 | reports hub (completion, survey, training, impact, department, exports), L&D overview, calendar e-mails, compliance integration (mandatory sessions) | old reports reproduced for 2025 and 2026 within rounding |
| **T5 Cut-over** | 1–2 | final delta import, redirects, SSO, old app read-only then retired, accessibility and query-budget pass | go-live checklist signed |

\*one developer plus L&D input; T2 and T3 can overlap by one week. Total about **11–12 weeks**.

Quality bars (same as the rest of the portal): feature test per screen, query budget per page, axe check, both languages, light and dark.

---

## 9. Decisions and information needed

1. **Company code 3** (6 trainee rows): what is it? (a third company, "RSL"?)
2. **Completion rule** for a multi-day session: all days, or a minimum (for example all but one)?
3. **Who may self-enrol** in sessions? Today L&D adds people; should learners also request or join open sessions (with seats)? Approval needed?
4. **Survey anonymity**: are participant answers identified to L&D (as now) or anonymous to the manager?
5. **Manager survey subject**: one assessment per team member per session (as now), or one overall? Keep both?
6. **Pending survey backlog**: 977 trainee and 929 manager surveys are *pending* in the dump, many for old sessions. Import as *expired* (recommended) or reopen?
7. **Mail**: keep the OSS mail API as the channel, or move to normal SMTP? Keep log / redirect / live modes?
8. **Excel bulk upload**: keep as is (an important L&D time-saver), including the allowed categories list?
9. **Trainer access**: should internal trainers get a portal login view (rosters and PIN), or only L&D?
10. **Certificates of attendance**: wanted for sessions (uses the existing certificate engine)?
11. **Retention**: how long are survey answers kept, and who may see individual answers?
12. **HR access**: read-only credentials and the real schema for `supervisor_table`, plus the HR API token policy.
13. **Date semantics**: `start_date_time` / `end_date_time` look like first and last day only, with the real days in `training_days` (35 of 65 trainings have them). Is that right, and should the other 30 get a single day?

---

## 10. Risks
| Risk | Mitigation |
|---|---|
| Two sources of truth during overlap | freeze the old app at cut-over; importer is idempotent on `legacy_id` |
| Historic scores change after migration | keep stored values, recompute only for comparison and report differences |
| Survey fatigue / duplicate notices | one reminder schedule per survey; the bell groups surveys |
| Attendance fraud (shared PIN) | rate limit, short PIN lifetime, optional QR / location later, manual override logged |
| HR data gaps (managers missing) | manager survey falls back to the HR supervisor table; unresolved people listed for L&D (as the old "unresolved trainees" list does) |
| Scope creep ("also do payroll-like training budgets") | this plan is the contract; extras go to a backlog |

---

## 11. Quick win while waiting for T0

Before any build: run the importer's **dry-run only** (T1 step 1) against the dump to give L&D the unmatched and data-quality lists. That can start as soon as decisions 1 and 13 are answered.

---

## 12. Decisions recorded (2026-11-24)

| # | Decision | Effect on the plan |
|---|---|---|
| 1 | Company code 3 = **SComm Ezone** | Add as a third company value; the 6 rows import normally. |
| 2 | Attend **every day** to complete | Completion rule fixed: all days attended. No per-session minimum. |
| 3 | **No self-enrolment** | L&D adds participants only; no enrol/waitlist/capacity UI for learners (drops seat counts and "Enrol" buttons from section 6.1). |
| 4 | Survey anonymity: no change needed | Keep current behaviour (answers identified, as in the old app). |
| 5 | Manager rates the **session** the employee joined; keep current code | Keep the old supervisor-survey model unchanged; no per-person assessment screen. |
| 6 | Pending surveys **kept as is** | Import pending surveys with their original status and windows; no bulk expiry. |
| 7 | Mail **as is** | Keep the OSS mail API and log / redirect / live modes. |
| 8 | Excel bulk upload **as is** | Keep, as a wizard in the L&D workspace. |
| 9 | Trainer access when the user is **assigned as trainer by L&D** on the session | Trainer view (roster + PIN) is granted per session via the session's trainer, not by role. |
| 10 | **No** attendance certificates | Dropped. |
| 11 | Retention **forever** | No purge job. |
| 12 | Use the **synced HR data in the SQL** | HR fields come from the dump; live HR DB access deferred. |
| 13 | Dates: **keep as is** (corrected 2026-11-24) | Import trainings exactly as stored: no synthetic day is created for the 30 trainings without day rows; they keep their start/end date-times only. Section 4 step 3 is superseded. |

---

## 13. Phase T1 status (built 2026-11-24)

Built: migration `2026_12_01_000200_create_training_tables` (tables are prefixed `training_`: `training_sessions`, `_session_days`, `_session_participants`, `_session_attendance`, `_trainers`, `_kpis`, `_survey_questions`, `_survey_submissions`, `_survey_answers`); models in `app/Models/Training`; `TrainingModule` registered (item types `session`, `survey`; header entry "Sessions"); permission `sessions.manage` (L&D admin and admin); read-only pages `/sessions` and `/sessions/{id}` (learner, L&D, assigned trainer views); a Sessions tab in My learning; `php artisan training:import-legacy <database> [--dry-run]` (idempotent on legacy ids).

Differences from the design above: survey submissions are imported as data only; survey learning items and records arrive with T3. The dump contains no HR tables, only `users.department` and `hr_id`, so HR sync stays a separate step.

Dry run on the dump (against a stand-in portal that contains every legacy user): 65 sessions, 48 days (30 sessions have none), 1,816 of 1,818 participants, 684 attendance rows, 3,023 survey submissions, 3,057 unique answers (12 duplicate answers in the old data collapse to the last one). Run the dry run against the real portal database to get the true list of unmatched people.

## 14. Phase T2 status (built 2026-11-24)

Built: L&D workbench (`/sessions/create`, `/sessions/{id}/edit` with a day repeater and survey windows, `/participants` with e-mail paste or CSV upload and a match preview before anything is added, `/attendance` with a per-day matrix, "mark all", PIN generation, CSV export), trainer directory (`/sessions/trainers`), learner check-in by PIN on the session page (5 wrong tries per minute locks it), completion through the learning record and `LearningActivityCompleted` (no certificates for sessions), notifications (`session_added`, `session_reminder` from `training:remind`, scheduled 08:00 daily). The assigned trainer can run attendance and the PIN for their own sessions only.

Not in T2 (decisions needed or moved): Excel (.xlsx) upload (needs a spreadsheet library; CSV works today), the month calendar view, drag-free conflict warnings, bulk publish/duplicate actions.

## 15. T2 follow-up (built 2026-11-24)

Month calendar `/sessions/calendar?month=YYYY-MM` (List | Calendar toggle on the Sessions page; Sunday-first grid on desktop, a day agenda on phones; colour by focus; cancelled struck through, drafts dashed; sessions without day rows appear on the dates between their start and end). Trainer and place clash warnings (never blocking): shown after creating a session and as a banner on its edit page. Bulk actions on the session list for L&D: publish, set to draft, cancel, duplicate as draft (optionally moved later by N days; copies details, days and survey windows, never people, attendance or PIN). L&D now also sees draft sessions in the list and calendar.

## 16. Phase T3 status (built 2026-11-24)

Built: KPI and question bank (`/sessions/questions`, L&D); participant survey (`/sessions/{id}/survey`) with 1-5 ratings per question grouped by KPI, a comment and "I did not attend"; manager survey (`/sessions/{id}/team-survey`), one rating of the session per manager for the team members (users.manager_id) who took part; My surveys (`/sessions/surveys`, also linked from Sessions and My learning); survey card on the session page; L&D Results tab (counts, index, KPI means, comments); `training:survey-notify` (daily 11:30, in-portal notices once per person and session; participants who attended, or everybody when the session has no day rows).

Rules: every question must be answered with 1-5; a sent survey cannot be changed; questions apply when their focus equals the session focus or is empty; the window decides open / opens later / closed (no end date = closed); index = mean of the KPI means (verified: recomputing 1,110 submitted legacy surveys from their answers reproduces every stored index).

Differences from the design: surveys are not learning items (they live in My surveys and notifications, so the assignment picker is not flooded); no e-mail for survey notices yet (in-portal only; the OSS mail channel is a later step); question text is not translated to Bangla yet.

## 17. Phase T4 status (built 2026-11-24)

Built: Reports hub `/sessions/reports/{overview|completion|survey|training|impact|department}` for L&D (filters year, month, focus, company; CSV export of every table report; overview with tiles, sessions per month and participant index by focus). Mandatory sessions: a "Mandatory session" switch on the session form flags its learning item, so it appears in the existing compliance report (`/learning/compliance`) with assigned / completed counts. Monthly manager e-mails `/sessions/manager-mail`: compile a month (one draft per month, rebuilt on re-compile), review per manager, send or discard; managers on the do-not-e-mail list are skipped; delivery follows `TRAINING_MAIL_MODE` (`log` default, `redirect` to `TRAINING_MAIL_REDIRECT`, `live`). The legacy exclusion list is imported.

Checked on the real dump (stand-in portal): 2026 has 35 sessions and 800 seats; completion 70 %, survey response 37 %, participant index 4.28, manager index 4.24.

Not done: the OSS mail gateway (standard Laravel mail is used; point `MAIL_*` at the gateway or add a transport later), the weekly e-mail digest of reports, Bangla text for survey questions. Department and manager figures need the HR sync (`department_id`, `manager_id`) on the real users.

## 18. Phase T5 status (built 2026-11-24)

Built: old-URL redirects (`/surveys`, `/trainings/{id}`, `/surveys/{id}/take`, `/report/*`, `/hod-notifications` ...); a token-protected replacement for the old open `GET /api/trainings` (also `/api/v1/trainings`, same answer shape); `php artisan training:reconcile <db>` (id-by-id comparison and index recomputation, non-zero exit on gaps); query-budget tests (no growth from 3 to 15 sessions on ten screens); accessibility tests (one h1, page language, every field and button named); `docs/TRAINING_CUTOVER.md` (steps, checks, rollback). Not done by me: the cut-over itself (freezing and retiring the old application, pointing its address at the portal) and a real screen-reader / axe pass in a browser.
