# Plan: sessions inside My learning, and My learning as a motivating dashboard

Status: **plan for review (v0.1)**. Nothing is built.

---

## 1. The two answers first

**Should the Sessions menu be independent, or only under Manage > L&D > Sessions?**
Both, but for different people, and neither as a top-level header link:

| Who | Where | What |
|---|---|---|
| Learner / trainee | **My learning > Sessions** | my upcoming sessions, past sessions, calendar, today's check-in, my surveys |
| L&D / admin | **Manage > L&D > Sessions** | all sessions, create/edit, participants, attendance, results, reports, trainers, questions, manager e-mails |
| Trainer (assigned to a session) | **My learning > Sessions** (section "Sessions I run") | roster and PIN of their own sessions |

So the header's **Sessions** link goes away. A learner never needs a list of other people's sessions (no self-enrolment), so a separate catalogue has no job. This matches how Courses and Paths already work: the learner's view is in My learning, the staff view is in Manage.

**Should My learning be a dashboard?** Yes. It is the one page every learner opens, so it should answer, in one glance: *what do I do next, how am I doing, and what have I achieved*. Today it is a set of tabs with lists. The plan turns the first tab into an overview, keeps the lists as the other tabs, and adds a light, optional, non-childish layer of progress and achievements.

---

## 2. Navigation after the change

```
Header (learner):  Home   Courses   My learning                          [Manage]  search  bell  theme  EN  avatar
```

- **Sessions** link removed from the header. `/sessions` becomes the staff list (Manage > L&D > Sessions). A learner who opens it is redirected to My learning > Sessions.
- `/sessions/{id}` (session page) stays, for the learner's own sessions, the trainer's, and L&D. Its breadcrumb for a learner is My learning > Sessions.
- The Manage panel keeps "Sessions" in the L&D column (already there).
- Old bookmarks keep working (redirects).

---

## 3. My learning: new structure

Tabs (left to right): **Overview** (default) · Courses · Learning paths · Sessions · Certificates · Saved.
The current in-progress / not started / completed groups become filters inside **Courses**. "My surveys" becomes a card on Overview and a section in Sessions (it is about sessions).

### 3.1 Overview (the dashboard)

```
┌ Good morning, Rima ───────────────────────────────────────────────────────────┐
│  Level 3 · Practitioner      ████████░░ 420 / 500 points      🔥 5-week streak │
└───────────────────────────────────────────────────────────────────────────────┘
┌ Today ───────────────────────────────┐  ┌ Next up ──────────────────────────┐
│ Session: Negotiation, 10:00 Room 2   │  │ Continue "Excel basics" · 62%     │
│ [ Check in ]                         │  │ Lecture 7: Pivot tables  [Resume] │
│ Survey due: Leadership 101 (2 days)  │  │ Almost there: Onboarding path 80% │
└──────────────────────────────────────┘  └───────────────────────────────────┘
 In progress 3 │ Completed 12 │ Certificates 5 │ Sessions attended 9 │ Paths 1/2
┌ My learning paths ────────────────────┐ ┌ Due soon ─────────────────────────┐
│ New joiner path  ██████░░ 3 of 5      │ │ Fire safety (mandatory) · 3 days  │
│ Leadership path  ██░░░░░░ 1 of 4      │ │ Data privacy · overdue            │
└───────────────────────────────────────┘ └───────────────────────────────────┘
┌ Achievements ─────────────────────────────────────────────────────────────────┐
│ (First step) (Finisher) (Path walker) (Session regular)  ... 3 more to earn    │
│ New: "Feedback giver" ·  Next: "Finisher x10" (7 of 10)                        │
└───────────────────────────────────────────────────────────────────────────────┘
┌ This year ───────────────────────────────────────────────────────────────────┐
│ small bar chart: items completed per month · hours learned                    │
└───────────────────────────────────────────────────────────────────────────────┘
```

Rules for the content:
- **Today** appears only when there is something today (a session, a survey closing, a due item). Otherwise a calm "Nothing due today".
- **Next up** is one primary action (resume the last lecture), plus at most two "almost there" nudges (a path or course above 70%).
- Counts are links into the matching tab with the filter applied.
- Overdue and mandatory items are shown plainly with the action to fix it, never as a shaming red banner.
- Everything has a text equivalent (not colour only), works in dark mode and Bangla, and animations respect `prefers-reduced-motion`.

### 3.2 Sessions tab
- **Upcoming** (cards with date block, place, trainer; Check in button on the day) and **Past** (attended days, survey status), with a **List | Calendar** toggle (the existing month calendar, learner's own sessions only).
- **Check in**: a prominent PIN box when a session day is today, same rules as now (5 tries/minute).
- **Surveys to do**: the current My surveys list, inline.
- **Sessions I run** (only for assigned trainers): roster and PIN links.

### 3.3 Other tabs
- **Courses**: the existing lists with a status filter; **Learning paths**: the current tab; **Certificates**: new list (title, date, download) reusing the certificate engine; **Saved**: unchanged.

### 3.4 Home vs My learning
Home keeps its job (greeting, due, recommended, discovery). My learning overview does not repeat "recommended"; it focuses on progress and achievements. The greeting band on Home may show the same level and streak chip (read only) so the two feel connected.

---

## 4. The gamified layer (light, optional, adult)

Principles: encouraging, not competitive; private by default; never tied to HR or compliance decisions; can be switched off by the person.

### 4.1 Points and levels
- Points are awarded once per event (idempotent) and stored in a ledger so they can be explained ("why do I have 420 points?").
- Suggested values (editable in one config file): course completed 100, path completed 200 (on top of its courses), session day attended 30, session completed 50 more, survey sent 20, quiz passed first time 30, finished before the due date +20, weekly streak week 10.
- Levels: Starter 0, Explorer 100, Practitioner 300, Specialist 700, Expert 1500, Master 3000 (named, not "Level 3 of 99"). The profile band shows progress to the next one.

### 4.2 Badges (first set of about 14)
| Group | Badges |
|---|---|
| Getting going | First step (started a course), Finisher (first completion), Certified (first certificate) |
| Consistency | Streak 4 weeks, Streak 12 weeks |
| Volume | Finisher x5, x10, x25 |
| Paths | Path walker (first path completed), Path master (3 paths) |
| Sessions | Session regular (3 session days), Always there (10 session days) |
| Feedback | Feedback giver (5 surveys) |
| Quality | Quiz ace (a quiz at 90% or more) |
| Timeliness | On time (a mandatory item finished before its due date) |

Each badge has: icon, name, one-line "how to earn", progress ("7 of 10"), earned date. Unearned badges are visible as goals (greyed, with progress). A new badge shows once as a small toast and a "New" marker.

### 4.3 Streak
Measured in **weeks**, not days (fairer for people with real jobs): a week counts if there was any learning activity (lecture progress, a completion, a session day, a survey). One missed week can be absorbed by a "grace" once per quarter. The streak number is shown with plain wording ("5 weeks in a row"), not loss-aversion messages.

### 4.4 Encouragement
- Next-step nudges ("You are 1 lecture from finishing Excel basics").
- A small celebration when you complete a course, path or session (a check mark animation; none when reduced motion is on).
- Optional Monday summary notification: "Last week: 2 lectures, 1 session. Keep going!" (opt-in).

### 4.5 Guardrails
- **Opt-out**: Profile > "Show points and achievements" (default on). Off hides the band, badges and toasts; the learning data is unaffected.
- **Privacy**: points and badges are visible only to the person. Managers and L&D do not see them (they see completion and compliance as today). A team or leaderboard view is *not* built; if wanted later it is opt-in per person.
- **No effect on records**: points never change compliance status, certificates, reports or assignments.
- **Fairness**: all values come from the ledger, rules are shown on a "How it works" panel.

---

## 5. Data and code

### 5.1 New tables
- `learning_points` (id, user_id, source, source_id, points, reason key, awarded_at, unique user_id+source+source_id): the ledger.
- `user_badges` (id, user_id, badge_key, awarded_at, seen_at, unique user_id+badge_key).
- `users.show_achievements` (boolean, default true) or a row in the existing profile settings.
- No table for streaks or levels: both are computed from existing data (lecture progress, learning records, session attendance, survey submissions) and the ledger.

### 5.2 Code
- `App\Services\Achievements\Catalogue` (badge definitions with rule closures and progress), `PointsLedger`, `Streak`, `AchievementService::awardFor(User)` (idempotent, runs the rules).
- Listeners on the existing `LearningActivityCompleted` event, plus small hooks after attendance marked and survey submitted; a nightly `achievements:sweep` for time-based badges and streak bonuses.
- `achievements:backfill` command: awards everything a person already earned from existing history (so day one is not empty), with a dry-run.
- `LearnerOverview` service builds the dashboard data (counts, next up, today, paths, badges, yearly chart) in a handful of queries, cached for a minute per person.
- Views: `dashboard/overview` plus partial cards (`today`, `next-up`, `counts`, `paths`, `badges`, `year`); the Sessions tab reuses the existing session card, calendar and check-in components.
- Language: all strings and badge texts in English and Bangla.

### 5.3 Performance and quality
- Query budget test for the overview (fixed ceiling, no growth with data), as for other busy pages.
- Tests: each badge rule and boundary, idempotent awarding, streak weeks and grace, backfill, opt-out hides the UI, learner redirect from `/sessions`, trainer section, privacy (managers cannot read points).
- Accessibility: progress with text values, badge states announced, no colour-only meaning, reduced motion.

---

## 6. Phases

| Phase | Deliverable | Effort |
|---|---|---|
| **G1 Navigation and shell** | Remove header Sessions, redirect learners, My learning tabs (Overview shell with counts, Next up, Today, due, path progress), Certificates tab, Courses filter | 2.5 days |
| **G2 Sessions in My learning** | Sessions tab: upcoming/past/calendar, check-in card, surveys inline, trainer section; staff `/sessions` list stays in Manage | 2 days |
| **G3 Points, levels, badges** | Tables, ledger, catalogue, listeners, backfill command, achievements panel and toasts | 4 days |
| **G4 Streak and encouragement** | Weekly streak with grace, nudges, celebration, optional weekly summary, opt-out in profile, "How it works" | 2 days |
| **G5 Hardening** | Tests, query budgets, accessibility, Bangla review, docs | 1.5 days |

About **12 days**. G1 and G2 already deliver the navigation fix and a dashboard feel; G3 and G4 add the gamified layer and can be shipped later or trimmed.

---

## 7. Risks

| Risk | Mitigation |
|---|---|
| Feels childish for staff | Named levels, calm visuals, no leaderboards, opt-out, wording reviewed with L&D |
| Points gamed (marking attendance, clicking through) | Points only from verified events (completion, attendance mark, submitted survey); one award per source; L&D-only attendance edits are logged |
| Counts slow the page | Cached 60 s, indexed counts, query-budget test |
| Backfill surprises people ("I got 800 points today") | Backfill is explicit, dry-run first, shown as "earned over time" with original dates |
| Overlap with Home | Clear split (Home = discover and due; My learning = progress and achievements) |

---

## 8. Decisions needed

1. **Intensity**: full (points, levels, badges, streak) or lighter (badges and streak only, no points/levels)?
2. **Remove the header Sessions link** and redirect learners (recommended: yes).
3. **Streak unit**: weeks with one grace per quarter (recommended) or days.
4. **Visibility**: private to the person (recommended) or also visible to their manager.
5. **Leaderboard**: none (recommended) or an opt-in team view later.
6. **Point values and badge list**: accept the suggested ones, or send changes.
7. **Weekly summary notification**: include as opt-in, or skip.

---

## 9. Status: built (2026-11-24)

Decisions taken: full gamification; header Sessions link removed (learners reach sessions in My learning, `/sessions` is the staff list); streak in weeks with one forgiven week per quarter; achievements visible to the person **and their manager** (team view shows level, points and badge count; a person who switches it off in their profile is hidden from both); leaderboard later; point values and badges as in section 4; no weekly summary.

Built: My learning tabs Overview, Courses, Learning paths, Sessions, Certificates, Saved. Overview: level band with streak, count tiles, Today (check-in box, surveys closing, due items), Next up (resume, almost there), path progress, achievements (15 badges, how it works), this-year chart. Points ledger (`learning_points`), badges (`user_badges`), `users.show_achievements`. `AchievementService` derives everything from existing records, so it is idempotent; it runs on completion, attendance and survey events, when the overview is opened (at most every 10 minutes) and nightly (`achievements:sync`, 03:15). Notices (`badge_earned`, `level_up`) go to the bell for established learners; a person's first run is silent.

**To switch on:** `php artisan migrate`, then `php artisan achievements:sync --dry-run` and `php artisan achievements:sync` once to backfill history (original dates kept, no notices).
