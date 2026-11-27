# QA plan: full system check through the browser

Status: plan only, nothing run yet. Skill: `.claude/skills/senior-qa-engineer` (method, severity scale, report format).
Scope today: 333 routes (sessions 68, dashboard 64, admin 29, learning 26, manage 20, studio 17, courses 11, career 9, plus auth, API, quiz, paths, reviews, surveys), 61 PHPUnit test files, English and Bangla, light and dark.

## 1. What this pass is (and is not)
- **Is:** a person-like walk through every screen and action in the in-app browser, looking for wrong results, broken flows, permission leaks, layout problems, console and network errors, and data that is stored wrongly.
- **Is not:** a replacement for the PHPUnit suite (it already checks logic). The browser pass finds what tests cannot: real rendering, JavaScript, clicks, timing, layout, and the way pieces work together.

## 2. Safe setup (before anything is clicked)
1. **A QA copy, never the real database.** Clone `learning_mng_system` into `learning_mng_qa` (structure plus a trimmed, anonymised data set), with its own `.env.qa` and a second address (`php artisan serve --env=qa --port=8001`). Real data is never touched.
2. **Mail off** (`MAIL_ENABLED=false`), HR sync off, SQuiz link pointed at a dummy address.
3. **QA accounts** created in the QA copy only, one per role: learner, learner with a manager, line manager (with 5 reports), L&D admin, admin, a blocked user, a user with no company. Passwords are generated for the QA copy and kept in a QA notes file, not in chat.
4. **Seed data** so every state exists: empty course, big course (20 quizzes), course with video, PDF and assignment, published and draft sessions, announced and unannounced sessions, 31 attempts on a quiz, paths with and without tags, 60+ courses for paging.
5. **Browser matrix** fixed up front: desktop 1280, tablet 768, phone 375; English and Bangla; light and dark; reduced motion on and off.

## 3. How each area is tested
For every area: **charter** (purpose, users, risks) then **happy path**, **validation and edge input**, **permissions** (each role plus a stranger), **states** (empty, one, many, error), **refresh, back, double submit**, **console and network check on every page**, and a **stored-data check** in the QA database.

## 4. Areas and what to look for (in testing order)

| # | Area | Main checks |
|---|---|---|
| 1 | **Sign in and accounts**: login, logout, forgot and reset password, registration, SSO, forced password change, blocked and inactive users, bcrypt `$2a$` login | wrong password, locked states, redirects after login (never the old dashboard), session expiry, remember me |
| 2 | **Shell**: header, navigation per role, language and theme switch, search, notifications, page loader, blur, ease-in animation, nudges | no missing items, nothing visible to the wrong role, the loader always clears, no layout jump while blurred |
| 3 | **Home**: every widget in order, hiding rules (career, open sessions), live counts, privacy threshold of 5 | empty widgets hidden, numbers match the database |
| 4 | **Courses catalogue**: search, filters, sort, paging, save (heart), mandatory flag | filter combinations, URL kept, empty result, saved list in My learning |
| 5 | **Course page**: header, image card, enrol, reviews, tabs, sticky card, drip, preview lessons | enrol states, locked lessons, ratings |
| 6 | **Lesson player**: video (own file, YouTube, Vimeo, embedded), captions, play button, notes, bookmarks, Q&A, resume position, complete and continue | player on phone, resume time, next lesson at course end |
| 7 | **Quiz**: start, timer (clock, expiry reload), every question type, retake, max attempts, result time, next lesson button, **show correct answers** (all 4 modes), time limit 0 | answers never in the page when off, timer survives refresh, can't answer twice |
| 8 | **Assignments and discussions** | upload limits, resubmit, grading view |
| 9 | **My learning** (overview, courses, paths, sessions, surveys, certificates, transcript, saved) | counts, empty states, survey table search, filter and paging, achievements tick |
| 10 | **Learning paths**: learner path page, join, progress, manage (create, edit, reorder, tags), 10 starter paths | node line and states, finishing a path, draft vs published |
| 11 | **Career finder**: 6 steps, back and skip, result, save, edit, clear, share with manager, goal card, L&D tags and report | each answer changes the suggestion sensibly, no path found fallback |
| 12 | **Sessions**: list, calendar, workbench tabs (details, announce, interest, participants, attendance, results), create and edit form, trainers, KPIs and questions | dates, seats, attendance matrix, imports, permission per tab |
| 13 | **Announcements**: publish, letter page, PDF, e-mail text (mail off, check the outbox log), interest, approve, waitlist, cutoff, seats, open-sessions page, home strip | hard seat limit, cutoff time zone, files and images, unannounced redirect message |
| 14 | **Team**: manager sessions month and 12-month calendar, team survey progress and answers, reports from HR sync | only own reports, privacy |
| 15 | **Surveys**: participant, manager, did not attend, windows, reminders, results, reports hub | closed windows, double submit, scores equal the formula |
| 16 | **Studio**: course builder outline (add lecture, quiz, assignment, delete with confirm, loaders, drag and drop, locks), quiz builder (settings, questions, banks), publish | autosave, two editors at once, delete cascade |
| 17 | **Admin and manage**: people, roles and permissions, password reset, CMS pages and posts, settings, categories, reports, compliance, assignments | role changes take effect at once, last admin protection |
| 18 | **Media, files and PDFs**: uploads, downloads, certificates, announcement PDFs, missing file handling | wrong type, big file, deleted file |
| 19 | **Notifications and mail log**: in-portal notices, preferences, mail switch | links go to the new pages, no old UI |
| 20 | **API and background**: API tokens, scheduled commands (survey notify, reminders), CLI commands (`hr:sync-managers`, `learning:starter-paths`, `career:tag-courses`) | dry run vs apply, idempotence |

## 5. Cross-cutting passes (run over the whole system)
- **Permissions sweep:** a script lists every route; the browser opens each as each role and a stranger; expect 200, redirect to Home with a message, 403 or 404 as designed. Any other result is a finding.
- **Old-interface sweep:** find any address that still shows the old theme.
- **Console and network sweep:** zero JavaScript errors, zero failed requests, no mixed content, no request slower than 1 second without a loader.
- **Accessibility sweep:** one `h1`, labels, focus order, contrast in both themes, keyboard-only run of the main flows.
- **Language sweep:** Bangla for every screen: no raw keys (`ui.xxx`), no clipped text, correct plurals.
- **Responsive sweep:** all main screens at 375 and 768 widths.
- **Data integrity checks:** counts on Home, My learning and reports against the database; deleting a course, lesson or session leaves no orphans.
- **Performance:** query counts per page, heaviest pages with 60+ courses, 31 attempts, 600 users.
- **Security basics:** CSRF on every form, stored XSS in titles and comments, guessing ids (other people's attempts, announcements, files), mass assignment on settings forms, uploads.

## 6. Order of work and timing
1. **Day 1: setup** (QA copy, accounts, seed data, route inventory).
2. **Day 2: areas 1 to 6** (access, shell, home, catalogue, course, player).
3. **Day 3: areas 7 to 11** (quiz, assignments, My learning, paths, career).
4. **Day 4: areas 12 to 16** (sessions, announcements, team, surveys, studio).
5. **Day 5: areas 17 to 20 and the cross-cutting sweeps.**
6. **Day 6: triage, fixes with regression tests, re-test, report.**

I work through the areas in batches, report after each batch, and keep a running findings list at `docs/design/QA_FINDINGS.md`.

## 7. Output
- **Findings list** with severity (S1 to S4), steps, expected, actual, evidence and likely cause.
- **Fixes** for confirmed S1 to S3 bugs, each with a PHPUnit regression test; the suite, Larastan and Pint stay green. Nothing is committed.
- **Coverage report**: what was tested, what was not (for example anything needing real HR or real mail), and the remaining risks.

## 8. Exit criteria
- No open S1 or S2.
- Every area has had its happy path, its permission check and its Bangla and phone check.
- Console and network sweeps clean.
- The permission sweep shows no unexpected result.

## 9. Decisions needed from you
1. **QA database:** may I create `learning_mng_qa` as a copy of your database (trimmed and anonymised) and run a second copy of the site on port 8001?
2. **Accounts:** may I create the QA test accounts in that QA copy only (I will not use your real account or password)?
3. **Scope of fixes:** fix S1 to S3 as I go (with tests), or only report and let you choose?
4. **Depth:** the full six-day plan, or a first pass on the areas you use most (Home, Courses, Lesson and Quiz, Sessions, Surveys)?
