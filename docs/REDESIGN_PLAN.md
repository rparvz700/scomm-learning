# SComm & STL Learning Portal — redesign and platform plan

Status: **phase 0 closed; phase 1 (UI foundation) built: Vite + Tailwind 4 + Alpine + Livewire, `summit` theme beside `edugator` with automatic fallback, 22 `x-ui.*` components in light/dark, EN/BN language files and switch, header/search/footer shell, restyled login/forgot/reset/register and error pages, `/ui` gallery. **Phase 2 (core platform) built: organisation, roles, learning items/assignments/records, notifications, course uid + JSON export/import (see UPGRADE_NOTES section 11). Phase 3 (learner experience) built: personalised home, My learning, catalogue filters, course page, player v2, certificates with public verification, transcript (UPGRADE_NOTES section 12). Phase 4 (instructor and admin experience) built: assignments, compliance and team views, approval workflow, studio hub, import wizard, templates, versions, outline editor with automations (UPGRADE_NOTES section 13); plus learning paths, scheduling, recertification, drag and drop, edit locks, inline lecture editor, insights and a people table (sections 13 and 13.1); bulk file/slides import and the in-studio quiz editor need decisions. Phase 5 (switch-over) done in part: summit is the default theme (falls back safely without the build), quiz, settings, CMS and blog screens added, query budget and axe audit passed, go-live checklist in docs/GO_LIVE.md; the classic theme stays for instructor editors, assignments and legacy admin. Phase 6 scaffolds are in (SSO, HR sync, module contract: docs/PHASE6_INTEGRATIONS.md) and most classic screens have been rebuilt; real integration needs the IdP, HR access and the other app's code.** Added in v0.4: **a very feature-rich yet easy instructor course builder with JSON export/import and extensive automation** (see `docs/design/COURSE_BUILDER.md`). Decided: dark + light mode, English + Bangla, working logo, existing standard authentication for now; **SSO (Keycloak), HR database connection and the other Laravel application's modules are deliberately postponed to the last phase.** Deliverables so far: `design/tokens.css`, clickable prototypes in `design/prototypes/`, `docs/design/COMPONENTS.md`, `docs/design/PHASE0_DECISIONS.md`. Nothing is built in the application yet.
Context: the code base is now Laravel 13 / PHP 8.3 with tests, policies and proper migrations
(see `UPGRADE_NOTES.md`). This plan covers (1) the Udemy-style UI/UX in the Summit brand colours,
(2) the features that go beyond what exists today, and (3) the architecture that lets other
learning & development modules (online courses from the other application, surveys, session
attendance, …) live in the same portal.

---

## 0. Decisions made in phase 0 review

| Decision | What it changes in this plan |
|---|---|
| **Dark and light mode** | tokens have a light and a dark set (`design/tokens.css`); components never use raw palette colours; the toggle in the header stores the choice per user and falls back to the OS setting. Dark contrast is measured (all pairs pass AA). |
| **English + Bangla** | translation files from day one (`lang/en`, `lang/bn`, one file per module), language switch in the header, per-user preference, Bangla font stack, localised dates and numbers, text-expansion tolerant layouts. |
| **Authentication now** | keep the **existing standard e-mail + password login**. Single sign-on (Keycloak, OIDC) is **postponed to the last phase**; the identity code is kept behind one guard so it can be added without touching screens. |
| **Employee / HR data now** | no HR database connection yet. Company, department, designation and manager are maintained in the portal (admin screens, existing `users.company_name` and `emp_id` are kept). The tables carry a nullable external reference so the HR sync can fill them later. **HR database sync is postponed to the last phase.** |
| **Other Laravel application** | nothing is ported or designed against it now. The Core contracts are written so a module can be added later; **integration is the last phase.** |
| **Logo** | working logo set in `design/brand/` (mark, full, on-dark) until official artwork exists. |
---

## 1. What we are building

One **learning portal for Summit Communications (SComm) and STL**. The Udemy-style e-learning
experience is **one module** ("Courses") of it, not the whole product.

```
┌──────────────────────────── Learning portal (shell) ────────────────────────────┐
│  Sign-in · people & companies · "My learning" home · search · notifications     │
│  reports · certificates & transcript · admin                                    │
├───────────────┬───────────────┬────────────────┬──────────────┬─────────────────┤
│ Courses       │ Training      │ Surveys        │ Attendance   │ … future        │
│ (this app,    │ sessions &    │ (from the      │ (from the    │ modules         │
│  redesigned)  │ classroom     │  other app)    │  other app)  │                 │
└───────────────┴───────────────┴────────────────┴──────────────┴─────────────────┘
```

Rule of thumb for every decision below: **anything two modules need goes in the shell; anything
specific to one kind of learning stays inside its module.**

## 2. Brand and visual system

Brand colours (already present in the current theme: `#2b388f` is the most used colour in
`style.css`, `#26a9e0` the second):

| Token | Value | Use |
|---|---|---|
| `--navy-900` | `#1b2360` | page header, footer, player chrome |
| `--navy-700` | `#2b388f` | **primary brand navy** — nav bar, headings, primary buttons |
| `--navy-100` | `#e6e8f4` | navy tints, selected rows |
| `--blue-500` | `#26a9e0` | **primary brand blue** — links, progress bars, highlights |
| `--blue-700` | `#0b6f9e` | **blue for text and links on white** (5.6:1) |
| `--blue-600` | `#0f8fc7` | hover / pressed fills, large decorative use only (3.6:1 on white) |
| `--blue-100` | `#e3f4fc` | info backgrounds, "in progress" chips |
| Neutrals | `#1c1d1f` text · `#6a6f73` muted · `#d1d7dc` borders · `#f7f9fa` page | Udemy-like greys |
| Semantic | green `#1e8e5a` done · amber `#b4690e` due soon · red `#c0392b` overdue | status only, never decoration |
| Accent for "badges/new" | `#ffc400` (already used by the theme) | sparingly |

Rules (contrast measured in `docs/design/COMPONENTS.md`): navy for structure and primary actions, blue for progress and fills with *navy* text (white on `#26a9e0` is only 2.7:1), `--blue-700` for blue text, **one primary button
per screen**, never blue text on navy (use white). Contrast checked against WCAG AA. The
semantic colours are the *only* red/green/amber in the product so status is always readable.

Typography: one family (Inter or the system UI stack, self-hosted — no Google Fonts), sizes
12/14/16/20/24/32, two weights (400/700). Spacing scale 4/8/12/16/24/32/48. Radius 4 (controls)
and 8 (cards). Elevation: flat cards with a 1 px border, a single hover shadow.

Implementation: design tokens as CSS variables in one file; **Tailwind CSS 4 + Alpine.js + Livewire
(latest compatible with Laravel 13) via Vite**, Blade components (`<x-ui.button>`,
`<x-ui.card>`, `<x-course.card>` …) in `resources/views/components`. The whole system is built
as a **new theme `summit`** next to `edugator` (the theme switch `LMS_THEME` already exists), so
the old UI keeps working until the new one is complete and tested.

## 3. Udemy-style UX, mapped to our screens

| Screen | Udemy pattern we adopt | Notes for Summit |
|---|---|---|
| **Header** | Logo · category menu · big search with suggestions · *My learning* · wishlist · bell · avatar menu | no cart/prices; company badge (SComm / STL) in the avatar menu |
| **Home** | "Continue learning" strip → "Assigned to you / due soon" → recommended rows (carousels) per category/department → featured | personalised by company, department, designation |
| **Catalogue / search** | Left filters (topic, level, duration, rating, language, "has certificate"), sort, result cards with hover preview | server-side search first (MySQL fulltext), Meilisearch later |
| **Course card** | thumbnail, title, instructor, rating + count, duration, level, "Mandatory" / "New" / "Updated" badge, hover popover with 3 bullets and Enroll | |
| **Course page** | dark navy hero (title, subtitle, rating, enrolled count, last updated, language) · sticky enrol card with preview video · "What you'll learn" · expandable curriculum with durations · requirements · instructor · reviews with histogram and filters · related courses | the enrol card shows *Enroll* / *Continue* / *Requested* — never a price |
| **Learning player** | video left, collapsible curriculum right, tabs under video: **Overview · Q&A · Notes · Announcements · Reviews**; resume position, speed, captions, keyboard shortcuts, auto-next, mark-complete at ~90 %, progress ring in header | quizzes/assignments open inside the same shell |
| **My learning** | tabs: *All · Assigned · In progress · Completed · Wishlist · Archived*, progress bars, certificates | single place for **all modules** (courses, sessions, surveys) |
| **Instructor studio** | course wizard (information → curriculum → enrolment → publish), per-course analytics, Q&A inbox, reviews, announcements | replaces today's dashboard pages |
| **Admin** | modern table views with filters, bulk actions, CSV import/export | |

Responsive from 360 px, WCAG 2.1 AA (keyboard-operable player, captions, focus rings,
reduced-motion), optional dark mode later, English + Bangla (i18n) from day one in the
component layer so strings are never hard-coded again.

## 4. Features that outstand the current system

Priority: **P1** = needed for the redesign to feel complete, **P2** = high value next, **P3** = later.
"Corporate" marks features Udemy does not have but an L&D department needs.

| # | Feature | Why it matters here | Pri |
|---|---|---|---|
| 1 | **Personalised home** (continue learning, due soon, recommendations) | today every user sees the same list | P1 |
| 2 | **Search with suggestions and filters** | today: a title `LIKE` search | P1 |
| 3 | **Modern player**: resume position, speed, captions, keyboard shortcuts, auto-next, progress ring | the current player is a page per lecture | P1 |
| 4 | **Course landing page** with curriculum accordion, durations, rating histogram, related courses | | P1 |
| 5 | **Notes with timestamps and bookmarks** | study tool Udemy learners use daily | P2 |
| 6 | **Q&A per lecture** with upvotes, "answered by instructor", search | exists in a basic form | P2 |
| 7 | **Announcements** from instructors to enrolled students (e-mail + in-app) | | P2 |
| 8 | **Notification centre** (bell + e-mail digest, preferences) | replaces ad-hoc e-mails | P1 |
| 9 | **Certificates with a unique code and public verify page**, plus a *transcript* of everything a person completed | today certificates are not verifiable | P1 |
| 10 | **Learning paths** (ordered bundles of courses/sessions, e.g. "New joiner — NOC") | Udemy "learning paths"; replaces hard-coded course 7/8 | P2 |
| 11 | **Assigned / mandatory learning with due dates, reminders and escalation** — *Corporate* | replaces `lms_reminder.bat`, the hard-coded Code-of-Conduct logic and the `company` column hack | P1 |
| 12 | **Manager and team view**: team progress, overdue list, nudge, export — *Corporate* | managers cannot see anything today | P2 |
| 13 | **Compliance dashboard** per company/department/designation with CSV/PDF export — *Corporate* | audit evidence | P2 |
| 14 | **Bulk enrol / assign by CSV, department, designation, company** — *Corporate* | today: paste e-mails one course at a time | P1 |
| 15 | **Quiz upgrades**: question pools (exists), explanations after answering, practice mode, review of answers, per-question analytics | retakes are already done | P2 |
| 16 | **Instructor analytics**: enrolments over time, completion rate, drop-off per lecture, quiz item analysis, rating trend | | P2 |
| 17 | **Course lifecycle**: draft preview as a student, versions ("last updated"), approval workflow with comments | approval exists, without a workflow | P2 |
| 18 | **Subtitles / transcripts** (WebVTT) and **HLS video** behind signed URLs | confidentiality + bandwidth; private storage is already in place | P2 |
| 19 | **Ratings & reviews** with helpful votes and instructor replies | | P3 |
| 20 | **Light gamification**: streak, badges for completed paths (opt-in) | motivation without leaderboards | P3 |
| 21 | **PWA / offline notes, mobile layout polish**, later a native app on the same API | | P3 |
| 22 | **Single sign-on** (Keycloak via OIDC) on top of the standard login — *Corporate* | postponed to the last phase (phase 6) | P3 |
| 23 | **Public JSON API** (`/api/v1`) with tokens for the other applications — *Corporate* | needed by the integration plan below | P1 |
| 24 | **Course builder studio**: one-screen outline editor, autosave + undo, drag and drop, inline quick add, student preview (light/dark, EN/BN), readiness checklist, versions and trash, templates, co-instructors and review comments | the instructor experience is the product's core; today it is a set of modal forms | P1 |
| 25 | **Course export / import in JSON** (and JSON + assets zip): stable ids, validate -> preview/diff -> import as draft, safe sanitising, round-trip tested; also quiz CSV/Excel and outline import | backup, copy between SComm and STL, templates, bulk authoring, environment moves | P1 |
| 26 | **Builder automation** (20 scopes in the spec): bulk upload to outline, outline from Word/PowerPoint/CSV, slides to lessons, auto durations/totals, quiz import and templates, readiness lint, bulk edit, smart defaults, publish scheduling, assignment rules, auto-announce, captions, video processing, link checks | removes the repetitive work of building courses | P1 (tier A) / P2 (tier B) / P3 (tier C) |
| 27 | **SCORM 1.2/2004 and xAPI support** (sandboxed player, built-in xAPI endpoint) | decided in the course-builder questions; lets L&D reuse packages from other authoring tools | P2 (phase 4b) |
| 28 | **Course review/approval workflow with item locking, comments and scheduled backups** | decided: L&D approves publishing; several instructors co-edit | P1 |

Udemy features we deliberately **skip**: payments, cart, coupons, affiliate, marketplace
reviews from strangers, instructor revenue, public course pages.

## 5. Platform architecture for the other modules

### 5.1 Recommended approach: a modular monolith

One Laravel application, one database, one login, one design system — with modules as folders:

```
app/
  Core/                  identity, companies, org structure, permissions, notifications,
                         learning records, assignments, search, settings, audit log
  Modules/
    Courses/             today's code, moved here (models, controllers, policies, routes, views)
    Surveys/             ported from the other application
    Attendance/          sessions, attendance, evaluations (ported)
    …
resources/views/components/   shared design system (every module uses it)
```

Each module owns its migrations, routes (`/learn/...`, `/surveys/...`), policies, language files and
tests, and registers itself with the shell (menu entries, "My learning" cards, dashboard widgets,
search sources, notification types) through a small contract (`ModuleServiceProvider`
implementing `LearningModule`). The shell never contains module-specific code.

Why not microservices / separate apps: one team, internal users, shared people data, shared
reporting — a monolith is simpler to run, secure and test. Modules keep the option to be split
out later because they only talk through the Core contracts.

Alternative if the other application cannot be ported (different stack, owned by another team):
keep it separate and integrate through **SSO + API + embedded links**, with its events pushed to
`learning_records` (section 5.3). The Core is designed so both options work; the choice depends on
the answers in section 8.

### 5.2 Shared Core (build before porting any module)

| Core piece | Contents |
|---|---|
| **People & organisation** | `companies` (SComm, STL …), `departments`, `designations`, `locations`, `employees` (HR master data: employee id, manager, joining date, status) linked 1:1 to `users`. Replaces the `company_name` string and the missing `employee_table`. HR feed via the existing API. |
| **Roles & permissions** | replace the single `user_type` string with roles + permissions (e.g. spatie/laravel-permission): learner, instructor, manager, HR/L&D admin, module admins, super admin; scoped by company. |
| **Learning catalogue** | a polymorphic `learning_items` registry (type = course / session / survey / path, title, owner module, company visibility, mandatory flag). Lets the portal list, search and recommend *everything* in one place. |
| **Assignments** | `learning_assignments` (who/what group, item, due date, reminder schedule, assigned by). One engine drives mandatory courses, session invitations and survey requests. |
| **Learning records** | `learning_records`: one row per person × item × status (not started / in progress / completed / expired), progress %, score, completed date, certificate id. Every module writes to it (an event: `LearningActivityCompleted`). Powers *My learning*, the transcript, manager views and compliance reports. |
| **Notifications** | Laravel notifications (database + mail), per-user preferences, digest, templates shared by all modules. |
| **Search** | one index over `learning_items` (+ people for admins). |
| **Files** | private storage + signed URLs (done). |
| **Audit log** | who changed what (courses, assignments, roles, exports). |
| **Reporting** | query layer on `learning_records` with saved filters and exports. |

### 5.3 How the other application's modules attach

| Other-app module | Becomes | Touches the Core through |
|---|---|---|
| Online courses | merged with / mapped onto **Courses** (decide: migrate content or keep two catalogues) | `learning_items`, `learning_records` |
| Survey | **Surveys** module: builder, anonymous/identified responses, assigned via the engine, results dashboard | assignments, notifications, records (completed = submitted) |
| Session attendance | **Attendance** module: session calendar, invitations, QR/self check-in, attendance sheet, trainer evaluation | assignments (invite), records (attended = completed), certificates |
| Other | any module implementing the `LearningModule` contract | |

Data migration for each module is a scripted, repeatable import with a dry-run report (same
approach as the `lms:clean-orphans` / `lms:move-private-media` commands).

## 6. Roadmap

Each phase ends with a demo, passing tests (`php artisan test`, Pint, Larastan) and a deployable
build. The old theme stays selectable until phase 5.

| Phase | Weeks* | Deliverable | Exit criteria |
|---|---|---|---|
| **0 — Decisions & design** ✔ | done | prototypes (light + dark, EN + BN), tokens, component inventory, logo set, decisions recorded | closed |
| **1 — Foundation** | 2–3 | Tailwind/Alpine/Livewire + Vite; `summit` theme skeleton running beside `edugator`; component library in light **and** dark; language switch EN/BN with translation files; layout shell (header, search box, notification bell, theme toggle, footer); restyled login / forgot / reset screens; `/ui` component page; browser smoke tests | every component documented, accessible and checked in both themes and both languages |
| **2 — Core platform** | 3–4 | `companies / departments / designations` and employee profile fields (admin-maintained, with nullable external reference for a later HR sync); roles & permissions; `learning_items`, `learning_assignments`, `learning_records`; notifications centre; move current code into `Modules/Courses` behind the module contract; **`uid` columns, course export/import services, JSON schema v1, `course:export` / `course:import --dry-run`, import jobs, versions** (builder foundations) | existing features unchanged (all current tests green), records written on completion |
| **3 — Learner experience** | 4–5 | personalised home, search + filters, course card/landing page, **player v2** (resume, speed, captions, shortcuts, notes, Q&A tabs), My learning, certificates with verify page + transcript | usability test with 5 employees from each company |
| **4 — Instructor & admin experience** | 5–7 | **course builder studio** (outline editor, autosave, drag and drop, preview, readiness panel, templates, versions, import/export screens with preview and diff, automation tier A), studio analytics, announcements, approval workflow, bulk assign/CSV enrol, learning paths, manager & compliance dashboards, new admin tables | L&D team builds a 20-lesson course from a dropped folder in under 5 minutes, exports it, imports it into another company, and runs it to certificate |
| **5 — Switch over** | 1–2 | data/URL redirects, switch `LMS_THEME=summit`, remove old theme, performance pass (caching, image sizes, query budget), accessibility audit | go-live checklist signed |
| **6 — Integrations (last phase)** | 4–8 | **(a)** single sign-on with Keycloak (OIDC) beside the standard login; **(b)** read-only HR database connection + scheduled sync of employees, org structure, managers and leavers; **(c)** port the other Laravel application's modules (surveys, session attendance, ...) onto the Core contracts, one module at a time | each item has its own plan after a technical review (needs: IdP details, HR DB schema and access, the other app's code and schema); each module passes the module checklist |

\*Calendar weeks for one full-time developer plus design input; parallelising design and
foundation shortens phases 0–1. Phase 2 (Core) stays before the heavy UI work because every screen reads
through `learning_records` / `learning_items`; it no longer depends on SSO, HR or the other application.

Quality bars used throughout: ≥ 90 % of pages under 20 database queries, LCP < 2.5 s on the
intranet, no CDN dependencies, every new screen has a feature test and a keyboard-accessibility
check, brand tokens only (no raw hex in views).

## 7. Risks and mitigations

| Risk | Mitigation |
|---|---|
| Building UI before the data model is settled | Phase 2 (Core) is scheduled before the heavy UI phases; screens read through `learning_records` / `learning_items` from the start |
| Two catalogues of online courses (this app + the other) | decide in phase 0 whether content is migrated or only linked; the registry supports both |
| The other application, SSO and HR data are not available yet | deliberately last (phase 6); phases 1–5 do not depend on them; the Core keeps nullable external references and a single auth guard so adding them later is additive |
| Scope creep from "like Udemy" | section 4 is the contract; anything else goes to a backlog with a P-rating |
| Legacy data quality (orphans, duplicate enrolments, no employee master) | already measured; cleanup commands exist; HR import is a Core deliverable |
| Builder scope is large (rich + easy + automation) | export/import and data model first (phase 2), builder UI in slices (outline -> editors -> preview -> import/export -> automation tier A), usability tests with 3 real instructors after each slice; tiers B/C only after launch |
| Brand drift between modules | one component library + token file, a visual regression snapshot per component |

## 8. Decisions needed from you (phase 0 blockers)

1. **The other application**: stack (Laravel? PHP version?), its database/size, who owns it, can its code be ported into this repository, or must it stay separate?
2. **Online courses overlap**: migrate its courses into this catalogue, run both, or link only?
3. **Identity**: keep local e-mail/password only, or add SSO (Keycloak/AD) for the whole portal?
4. **Roles**: who are the "manager" and "HR/L&D admin" — is there an HR master file (employee id, manager, department, designation) we can import regularly?
5. **Mandatory learning rules**: how do deadlines and reminders work today per company (e.g. the Code-of-Conduct campaign) so we can model them as assignments?
6. **Languages**: English only, or English + Bangla UI?
7. **Brand assets**: logo files (SVG), font preference, any official palette beyond navy `#2b388f` and blue `#26a9e0`.
8. **Hosting & scale**: concurrent users at peak (e.g. company-wide mandatory course day), video storage plan (local disk, NAS, object storage, CDN) — decides when HLS/streaming moves up.
9. **UI stack sign-off**: Tailwind + Alpine + Livewire (recommended) versus staying on Bootstrap.
10. **Calendar**: target dates for first usable new theme and for the first imported module.
11. **Course builder** questions are **answered** (SCORM + xAPI, YouTube/Vimeo videos, no external AI services, L&D approval to publish, item-locked co-editing, first templates compliance/onboarding/soft skills, exports for backup/restore, quiz banks only in the old portal); see section 7 of `docs/design/COURSE_BUILDER.md`.
