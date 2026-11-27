# Component inventory and design rules (phase 0, v0.1)

Tokens live in [`design/tokens.css`](../../design/tokens.css). Prototypes live in
[`design/prototypes/`](../../design/prototypes/index.html) (open `index.html`; every page is static HTML + one CSS file).

## 1. Measured contrast (WCAG 2.1 AA needs 4.5:1 for normal text, 3:1 for large text and UI shapes)

| Combination | Ratio | Verdict |
|---|---|---|
| white on navy 700 `#2b388f` | 10.2 | primary buttons, nav |
| white on navy 900 `#1b2360` | 14.4 | header, hero |
| navy 900 on blue 500 `#26a9e0` | 5.4 | accent buttons (text must be navy, **not white**) |
| blue 700 `#0b6f9e` on white | 5.6 | links and blue text |
| muted `#6a6f73` on white | 5.1 | secondary text |
| blue 500 on white | 2.7 | **fails** as text - progress bars and icons only |
| blue 600 `#0f8fc7` on white | 3.6 | **fails** for small text - hover fills / large icons only |
| green `#1e8e5a` / amber `#b4690e` on white | 4.1 / 4.2 | **fail** - status *text* uses `--success-text #167a4a` (5.4) and `--warning-text #9a5a0a` (5.5) |
| `#412402` on highlight `#ffc400` | 8.9 | "Mandatory" badge |


### Dark mode contrast (measured)

| Combination | Ratio |
|---|---|
| text `#e9ebf3` on surface `#171c3a` / page `#0e1230` | 14.0 / 15.4 |
| secondary text `#c5cadb` / muted `#98a0b8` on surface | 10.2 / 6.4 |
| link `#8fd4f2` on surface | 10.2 |
| primary button: `#141a4a` on blue `#26a9e0` (hover `#8fd4f2`) | 6.1 (10.1) |
| status text on its tinted background: success / warning / danger / info | 7.7 / 7.6 / 7.1 / 7.8 |
| white on header `#141a4a` | 16.5 |

Dark mode swaps the *primary* button from navy to blue (navy would vanish on a navy page) and keeps navy only for the header,
course hero and footer.
This corrects the first palette table in `REDESIGN_PLAN.md` (blue 600 was suggested for text; use blue 700).

## 2. Rules

1. One primary button per view. Navy fill = primary, blue fill = accent/secondary highlight, outline = secondary, ghost = tertiary.
2. Status is never colour alone: always icon + word (`Due in 9 days`, `Overdue`, `Completed`).
3. Blue progress bar on a light-blue track; the numeric percentage is always printed next to it.
4. Navy surfaces: header, course hero, footer, player chrome. Content areas are white on the off-white page.
5. Focus ring is always visible (`--focus-ring`); every interactive element is keyboard reachable; no hover-only information (the card hover preview must have a keyboard/touch equivalent: the card opens the course page, which carries the same facts).
6. Motion is limited to 150 ms hover transitions and respects `prefers-reduced-motion`.
7. Strings never hard-coded in views (EN + BN via translation files); Bangla uses `--font-bangla` with +10 % line height; layouts must tolerate 30 % longer text; icon fonts must keep their own font family when `lang="bn"`.
9. Every component is designed and checked in **both themes** and both languages before it is accepted; only semantic tokens (`--surface`, `--ink`, `--sem-*`) are used, never raw palette variables.
8. No raw hex or pixel values in views - tokens only.

## 3. Component inventory

Names are the Blade components (`resources/views/components/...`) planned for phase 1. "Seen in" refers to the prototypes.

### Foundation
| Component | Variants / states | Seen in |
|---|---|---|
| `ui.button` | primary, accent, outline, ghost; sm/md; block; loading; icon | all |
| `ui.icon-button` | with badge dot | header |
| `ui.input`, `ui.select`, `ui.textarea`, `ui.checkbox`, `ui.radio`, `ui.switch`, `ui.file-upload` | error, hint, disabled | filters, notes, studio |
| `ui.badge` / `ui.pill` | mandatory, info, success, warning, danger, neutral | cards, tables |
| `ui.avatar` | initials, image, size | header, instructor |
| `ui.progress` | bar, ring (player header), with label | cards, player, my learning |
| `ui.rating` | read-only stars + count; input; histogram | course page |
| `ui.tabs`, `ui.accordion` | underline tabs; curriculum accordion | course, player, studio |
| `ui.modal`, `ui.drawer`, `ui.dropdown`, `ui.tooltip`, `ui.toast`, `ui.alert` | | everywhere |
| `ui.table` | sortable, bulk select, empty state, pagination | home, studio, admin |
| `ui.empty-state`, `ui.skeleton`, `ui.pagination`, `ui.breadcrumb` | | lists |

### Layout and shell
| Component | Notes |
|---|---|
| `layout.app` | header (logo, nav, search, wishlist, bell, company chip, avatar), optional sub-nav, footer |
| `layout.player` | no footer, split view (stage + curriculum), collapsible sidebar |
| `layout.studio` | side or top tabs, wide tables |
| `shell.search` | suggestions dropdown across modules (courses, sessions, surveys) |
| `shell.notification-bell` | unread count, list, mark all read |
| `shell.company-switch` | SComm / STL badge (data scope, not a theme switch) |
| `shell.theme-toggle` | light / dark, remembered per user, follows the OS until chosen |
| `shell.language-switch` | English / Bangla, remembered per user; every string comes from translation files |
| `shell.user-menu` | profile, language, theme, sign out (SSO aware) |

### Learning
| Component | Notes |
|---|---|
| `learning.card` | thumbnail, badge(s), title, provider, rating, duration, level, progress, due date; hover preview |
| `learning.row` | table row for "Assigned to you" (course, session, survey, path) |
| `learning.carousel` | scroll-snap row with arrows, used on home |
| `course.hero` | navy hero with breadcrumb, meta line, badges |
| `course.enroll-card` | Enroll / Requested / Continue; includes "this course includes" list |
| `course.curriculum` | accordion with durations, preview links, lock/drip state |
| `course.reviews` | histogram, filters, review item with instructor reply |
| `player.video` | resume, speed, captions, shortcuts, quality; YouTube/Vimeo embed wrapper |
| `player.sidebar` | curriculum with checks and current item |
| `player.tabs` | Overview, Q&A, Notes, Announcements, Reviews |
| `quiz.question`, `quiz.result` | single/multi choice, timer, review of answers, retake |
| `certificate.card` / `certificate.verify` | code, PDF, public verification page |
| `path.card` / `path.timeline` | ordered items with locks |

### Course builder (studio)
| Component | Notes |
|---|---|
| `builder.outline` | sortable tree of sections/items, multi-select, drag handles + keyboard move, inline rename, quick add (Enter), `/` insert palette |
| `builder.editor.*` | one editor per item type: video, article, document, audio, quiz, assignment, link, acknowledgement |
| `builder.question-editor` | question types, options, points, explanation, bank/pool assignment, CSV import |
| `builder.settings-panel` | course / section / item settings with "More options" |
| `builder.readiness` | live checklist with jump-to-problem and one-click fixes |
| `builder.preview` | preview as student (device width, theme, language, enrolment state) |
| `builder.save-state` | Saved / Saving / Offline, undo/redo, version history drawer |
| `builder.import-wizard` | upload -> validate -> preview/diff -> commit report; JSON, zip, CSV/Excel, Word/PowerPoint |
| `builder.export-dialog` | JSON or zip (with assets), options, verify export |
| `builder.templates` | template gallery and save-as-template |
| `builder.bulk-upload` | drop zone with per-file progress and auto-created lessons |
| `builder.automation-log` | what automations did, with undo |

### Studio and admin
| Component | Notes |
|---|---|
| `studio.stat`, `studio.bars`, `studio.dropoff` | chart wrappers (a single small chart library; tokens for colours) |
| `studio.wizard` | course information -> curriculum -> enrolment -> publish, with save state |
| `studio.request-row` | approve / reject enrolment requests |
| `admin.filter-bar`, `admin.bulk-bar`, `admin.import` | CSV import with dry-run preview |

Counts: 18 foundation, 9 shell/layout, 14 learning, 7 studio/admin = **48 components** to build in phase 1 (foundation and shell first; learning and studio components are built with their screens in phases 3 and 4).

## 4. Screen inventory (all modules share the shell)

| Screen | Phase | Notes |
|---|---|---|
| Home, Browse/search, Course page, Player, My learning, Certificates + verify | 3 | prototypes exist |
| Instructor studio: overview, courses, wizard, Q&A, requests, reviews, announcements, analytics | 4 | overview + requests prototyped |
| Admin: users, companies/org, roles, categories, pages, settings, assignments, reports, imports | 2 and 4 | tables only prototyped as pattern |
| Auth: login, forgot/reset password, change password, (SSO later) | 1 | restyle of the current standard screens |
| Error pages (403, 404, 500, maintenance), empty states | 1 | |
