# Plan: one "Manage" menu, three workspaces with their own landing pages

Status: **plan for review (v0.1)**. Nothing is built. It replaces the current spread of staff tools over the header, the avatar menu, the Admin page's own menu and the button rows on the Sessions page.

---

## 1. Why change

Staff tools are in four places today:

| Place | What is there |
|---|---|
| Header | Instructor studio (instructors only), Sessions |
| Avatar menu | Compliance, team, assign learning, paths, reviews, Admin, People, Organisation (one flat list, mixed roles) |
| Admin page menu | Dashboard, courses, people, organisation, categories, posts, pages, media, settings |
| Sessions page | Buttons: My surveys, Reports, Manager e-mails, Questions, Trainers, New session, view toggle |

A person has to know which of the four holds the thing they want. The same job (for example "see who has not finished") can sit in two of them. Nothing tells a manager what needs doing today.

## 2. The design in one paragraph

The header gets one extra item, **Manage**, shown only to people who have staff tools. It opens a small panel with up to three columns (**Teach**, **L&D**, **Admin**); you only see the columns you have access to. Each column lists its 4 or 5 most important links and a **See all** link. See all opens that group's **landing page** (a workspace home): a to-do strip with live counts, the group's quick actions, and the complete list of its tools in sections. The avatar menu keeps only personal items. The learner header stays as it is.

```
Header:  Home  Courses  Paths  Sessions  My learning  [ Manage v ]        search  bell  theme  EN  avatar

Manage panel (click to open; columns shown only if you have access)
┌─ Teach ──────────────┬─ L&D ───────────────────┬─ Admin ──────────────┐
│ Instructor studio    │ Assign learning         │ People               │
│ My courses           │ Sessions: manage        │ Organisation         │
│ Enrollment requests  │ Approvals (3)           │ All courses          │
│ Import a course      │ Compliance              │ Settings             │
│ See all →            │ Reports                 │ See all →            │
│                      │ See all →               │                      │
└──────────────────────┴─────────────────────────┴──────────────────────┘
```

## 3. Who sees what

| Group | Permission rule | Notes |
|---|---|---|
| **Teach** | `isInstructor()` (instructor or admin) | Admin sees it because admins can also author. |
| **L&D** | any of `assignments.manage`, `courses.approve`, `sessions.manage`, `reports.view` | A plain **manager** (team view only) does not get the L&D column; they get a single "My team" link (see section 7). |
| **Admin** | `isAdmin()` | |
| **Manage button** | at least one group is visible | Learners never see it. |

Because the rules are independent, someone who is instructor and L&D sees two columns. The panel width follows the number of columns (one column = a narrow dropdown, three = full panel).

## 4. What goes where

Menu = the short list in the panel. Landing page = everything.

### Teach (landing: `/manage/teach`)
Panel: Instructor studio, My courses, Enrollment requests, Import a course.
Landing sections:
- **To do**: enrollment requests waiting, courses returned from review, courses with unanswered discussion posts.
- **My courses**: list with status and learner counts (the existing studio home content moves here or is linked).
- **Create**: new course, from a template, import (JSON / ZIP), import as update.
- **Reviews and feedback**: reviews on my courses, announcements.

### L&D (landing: `/manage/lnd`)
Panel: Assign learning, Sessions (manage), Approvals, Compliance, Reports.
Landing sections:
- **To do**: courses waiting for approval, overdue assignments, sessions today (open attendance), surveys closing in 3 days, draft manager e-mails, sessions without a trainer.
- **Learning**: assign learning, learning paths, approvals and reviews, compliance.
- **Sessions**: all sessions (list and calendar), new session, trainers, question bank, session reports, manager e-mails, my surveys.
- **People**: team view, people lists (read), reports hub.

### Admin (landing: `/admin`, the existing dashboard, extended)
Panel: People, Organisation, All courses, Settings.
Landing sections:
- **To do**: inactive or unconfirmed accounts, HR sync status and last run, unpublished courses, accounts without a manager or department.
- **People and organisation**: people, organisation, categories.
- **Content**: all courses, posts, pages, media.
- **System**: general settings, LMS settings, audit.

### Avatar menu (personal only)
My learning, Profile, Change password, Sign out. Nothing else.

### Sessions page for everyone
Keeps search, Upcoming/Past, "Only mine" (staff) and the List/Calendar switch. The seven buttons move to the L&D landing page (and "My surveys" becomes a link in the learner's own area).

## 5. The landing page design

One shared layout for all three, so they feel like one system:

1. **Header band**: group name, one line of purpose, and the **quick actions** (2 to 4 primary buttons: for Teach "New course", L&D "Assign learning" and "New session", Admin "Add person").
2. **To do strip**: up to 6 count cards, each a link into the filtered list. A card with zero shows as quiet "nothing waiting". Counts are cheap indexed counts, cached for 60 seconds.
3. **Sections of links**: each section is a small card with an icon, a title, a one-line description and a list of links. This is the complete catalogue; the panel only shows the top few.
4. **Recent**: the last 3 things you opened in this group (optional, phase 3).

All strings in English and Bangla; cards stack on phones; every card is keyboard focusable with a visible name (no icon-only controls).

## 6. One place that defines navigation

Today links are written by hand in several templates. Replace that with a single registry:

- `App\Support\Navigation` returns the items for a user: `[group, section, label key, route, icon, permission, order, in_panel (bool), badge resolver]`.
- The header Manage panel, the mobile drawer, the landing pages and the Admin side menu all read from it. Add a link once and it appears everywhere it should.
- The existing `LearningModule::navigation()` contract is extended with `manageItems(User)` so modules (Training now, Surveys later) add their own staff links with a group and section instead of editing templates.
- Badges (counts) are small closures registered next to the item; they run only when the panel or landing is rendered and are cached briefly.
- A test walks the registry and fails when an item points to a route that does not exist or has no permission rule (so a staff tool can never be left visible to learners or hidden from the right people).

## 7. Edge cases

| Case | Behaviour |
|---|---|
| Manager with direct reports, no staff permission | No Manage button. They get "My team" and "Team surveys" in the **Sessions** page header area and in My learning (the existing team view), which is where they already look. |
| L&D admin who is not admin | Teach (if instructor) and L&D columns; no Admin. |
| Admin | All three columns; the Admin column lists the admin-only tools, L&D tools stay in L&D (no duplicates). |
| Trainer assigned to one session (not L&D) | No Manage button; they reach their roster and PIN from the session page and My learning, as today. |
| Old bookmarks | Every existing URL keeps working; only menus change. |
| Breadcrumbs and tab bars | Keep the page-level tab bars (session workbench, course tabs). Add the group landing as the first breadcrumb so people can always go "up". |
| Narrow screens | Manage becomes a section in the mobile drawer with the three groups as accordions; See all links remain. |

## 8. Build plan

| Phase | Work | Effort |
|---|---|---|
| N1 Registry | `Navigation` class, item definitions for all current staff links, module hook, registry test. No visual change yet. | 1 day |
| N2 Header and panel | Manage button and panel (click to open, Esc, arrow keys, focus return, adaptive columns), mobile accordion, slim avatar menu, remove the Sessions button row. | 1.5 days |
| N3 Landing pages | Shared landing layout; `/manage/teach` and `/manage/lnd` new; Admin dashboard gets the same structure; to-do counters. | 2.5 days |
| N4 Tidy and verify | Breadcrumb root links, Admin side menu reads from the registry, language strings, accessibility and query-budget tests, doc update. | 1 day |

About **6 days**. N1 and N2 already give the new menu; N3 can follow without blocking.

## 9. Quality bars

- One tab stop for Manage, `aria-expanded`, panel closes on Esc and outside click, focus returns to the button.
- No hover-only behaviour; works with touch and keyboard.
- Panel and landing pages: no more than the registry's queries plus counters; the existing query-budget test style is extended (counts must not grow with data).
- Tests: who sees which columns (learner, manager, instructor, L&D, admin, instructor+L&D); every registry item resolves; counters return numbers; the old Sessions buttons are gone but their routes still work.
- Light/dark and English/Bangla checked.

## 10. Risks

| Risk | Mitigation |
|---|---|
| People cannot find an item that moved | "See all" always lists everything; keep the old URLs; a one-line "moved to Manage" notice on the Sessions page for a few weeks (optional). |
| Landing pages become dashboards nobody maintains | Cap the to-do strip at 6 items; each counter is a link to an existing list, never new data. |
| Counters slow the page | Cached 60 seconds, indexed counts only, covered by a query-budget test. |
| Two admins disagree on grouping | The registry is one file; regrouping is a one-line change per item. |

## 11. Decisions needed

1. **Name**: "Manage" (recommended) or another word.
2. **Managers without staff permission**: confirm they do not get the Manage button and keep the team view where it is.
3. **Where "All courses" lives**: Admin only (recommended), or also in L&D for L&D admins who are not admins.
4. **Landing page for Teach**: new page, or turn the existing Instructor studio home into it (recommended: keep the studio home and add the to-do strip and quick actions to it).
5. **To-do counters**: confirm the ones listed in section 4, or add/remove.

---

## 12. Status: built (2026-11-24)

Built as planned, with these choices for the open decisions: name "Manage"; plain managers get no Manage button (their team view and, if they hold `reports.view`, Compliance stay in the avatar menu); "All courses" is Admin only; Teach has the same landing page as the other groups (`/manage/teach`), and the existing Instructor studio home also got the to-do strip.

- `App\Support\Navigation` is the one list (groups, sections, gates, panel order, counters, quick actions, to-do). Modules add staff items through `LearningModule::manageItems()` (Training registers its L&D items that way).
- Header: click-to-open Manage band with one column per group the person has (Esc closes and returns focus), mobile accordion, avatar menu personal only, Sessions page button rows removed (My surveys stays).
- Landing pages `/manage/{teach|lnd|admin}`: quick actions, to-do strip (counts cached 60 s), all tools in sections. The Admin menu now reads from the registry too.
- Checked in a browser as admin on desktop and phone width (dark theme); other roles covered by tests (`tests/Feature/NavigationTest.php`).
