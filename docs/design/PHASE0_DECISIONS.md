# Phase 0 - decision sheet

Fill in or tick one option per question. "Default" is what I will assume (and build against) if you do not
answer; every default can be changed later, but the ones marked **blocks phase 2** are expensive to change after
the core platform is built.

## Phase 0 outcome (closed)

| Topic | Decision | When |
|---|---|---|
| Visual direction | prototypes approved ("mostly fine"); navy `#2b388f` + blue `#26a9e0`, Udemy-style layouts | phase 1 builds it |
| Themes | **light and dark mode**, user toggle, OS default | phase 1 |
| Languages | **English and Bangla**, translation files from day one | phase 1 |
| Logo | working set in `design/brand/` (placeholder until official artwork) | now |
| Authentication | **keep the existing standard login for now** | phases 1–5 |
| Single sign-on | **Keycloak (OIDC)** | **last phase** |
| HR database | read-only connection and sync | **last phase**, not needed now |
| Other Laravel application (surveys, session attendance, ...) | its courses do not overlap with ours; port as modules | **last phase**, not needed now |
| UI stack | Tailwind CSS + Alpine.js + Livewire via Vite, Blade components (recommended default, accepted) | phase 1 |

Sections A (other application), B1/B5 (HR file, SSO) and G (SSO provider, HR database details) of this sheet are therefore
**deferred to phase 6**; they stay here as the checklist for that phase. Everything else below keeps its default unless you change it.
## A. The other application ("learning management": online courses, survey, session attendance, ...)

| # | Question | Options | Default | Blocks |
|---|---|---|---|---|
| A1 | Technology of the other application | Laravel (version?) / other PHP / other stack | - (I must see it) | phase 2 |
| A2 | Can its code and database be moved into this repository as modules? | yes / no, it stays separate / partly | yes, as modules | phase 2 |
| A3 | Who owns and maintains it, and may we change it? | us / another team / vendor | - | phase 2 |
| A4 | Rough size | tables, rows of data, number of users who use it today | - | phase 6 |
| A5 | Its "online courses" vs the courses in this portal | migrate its courses here / keep both catalogues and link / retire one | migrate into one catalogue | phase 2 |
| A6 | Which of its modules first? | surveys / session attendance / other | surveys, then attendance | phase 6 |

**Technical review checklist (one day, needs read access to the other application):** framework + PHP version;
authentication method; list of tables with row counts; roles/permissions model; file storage; scheduled jobs;
e-mail/SMS/Telegram integrations; reports that people depend on; how sessions and attendance are recorded (QR, manual, HR system);
whether surveys are anonymous; any API it already exposes; deployment (server, DB, backups).

## B. People, companies and roles

| # | Question | Options | Default | Blocks |
|---|---|---|---|---|
| B1 | Is there an HR master file we can import regularly? | yes (CSV/API/DB) / no | CSV import of: employee id, name, e-mail, company, department, designation, manager, joining date, status | phase 2 |
| B2 | Companies | SComm and STL only / more coming | two now, data model supports more | phase 2 |
| B3 | Roles needed | learner, instructor, manager, L&D admin, module admin, super admin / other | these six, scoped per company | phase 2 |
| B4 | Can an instructor from SComm teach STL employees (and vice versa)? | yes / no | yes if the course is marked "all companies" | phase 2 |
| B5 | Sign-in | e-mail + password only / add SSO (Keycloak, AD) for the whole portal | password now, SSO optional later | phase 2 |

## C. Mandatory learning and compliance

| # | Question | Default |
|---|---|---|
| C1 | How are mandatory courses chosen today (everyone / by company / by department / by designation)? | assignment rules by company, department, designation |
| C2 | Deadlines and reminders: how many days before, how often, who is copied (manager, HR)? | 14, 7, 1 days before and every Monday after the due date; manager copied when overdue |
| C3 | What counts as "complete" (100 % of lessons, pass mark of a quiz, acknowledgement)? | per course setting, default 100 % lessons + quiz pass mark if present |
| C4 | Certificates: layout and signatories, validity/expiry (e.g. yearly renewal) | one template per company, optional expiry date with renewal assignment |
| C5 | Which compliance reports do auditors ask for? | completion by department/designation, overdue list, certificate verification |

## D. Brand, language and look

| # | Question | Default |
|---|---|---|
| D1 | Official brand colours beyond navy `#2b388f` and blue `#26a9e0`; logo files (SVG/PNG, light and dark versions) | colours as in `tokens.css`; logo from the current theme until supplied |
| D2 | Font | Inter, self-hosted (system fonts as fallback) |
| D3 | Languages | English now; translation files prepared for Bangla |
| D4 | Dark mode | not in v1, tokens are ready |
| D5 | Prototype review: any screen you want changed before phase 1? | - |

## E. Technology, hosting and scale

| # | Question | Default |
|---|---|---|
| E1 | UI stack | Tailwind CSS + Alpine.js + Livewire via Vite (Blade components); alternative: stay on Bootstrap |
| E2 | Peak concurrent users (for example a company-wide mandatory course day) | assume 300 |
| E3 | Video | keep local private storage for now; plan HLS/object storage when total video > 200 GB or > 100 concurrent viewers |
| E4 | Server | current Laragon/Apache or nginx on the intranet; PHP 8.3, MySQL 8, queue worker + scheduler available |
| E5 | Mobile | responsive web first, PWA later, native app only if the API proves worth it |

## F. Delivery

| # | Question | Default |
|---|---|---|
| F1 | Target date for first usable new theme (phase 3 done) | about 12 weeks after phase 0 sign-off |
| F2 | Who reviews and signs off prototypes and phase demos | L&D lead + one representative from each company |
| F3 | Pilot group for usability testing (5 people per company) | volunteers from L&D, Network and Customer Care |

## Phase 0 exit checklist

- [ ] A1-A5 answered (or the other application reviewed)
- [ ] B1 and B3 answered
- [ ] C1-C4 answered (can be refined later; the model supports all of them)
- [ ] D1 logo and palette confirmed
- [ ] Prototypes reviewed, change list recorded
- [ ] E1 stack signed off
- [ ] Phase 1 scope and start date agreed
