# Career goal finder: plan

Status: plan only, nothing built. Sizes: S ≈ 1 day, M ≈ 2–4 days, L ≈ 1–2 weeks.

## 1. What it is

A short guided conversation that asks a learner where they are and where they want to go, then **suggests up to three of our learning paths** (with the reason and the gaps) and lets them join one in a click. The chosen goal is saved on their profile, shown on My learning, and tracked ("Data analyst path: 40%"). L&D get a view of what people want and where we have no path.

Two design rules:

1. **Suggestions are always real.** The finder only ever recommends paths (and courses) that exist and are published for that person's company. It never invents learning.
2. **It works without AI.** The first release is a deterministic questionnaire plus tag matching, so it is predictable, explainable and free to run. AI can later make the conversation more natural and the explanations richer, as an add-on behind a switch (section 9).

## 2. What exists today (and what is missing)

| Have | Missing for this feature |
|---|---|
| Published learning paths with ordered courses, join in one click (`paths.start`), progress and certificates | Nothing says **who a path is for** or **what it prepares you for**: paths have only title, description, company, status |
| Learner profile with company, department, designation, manager, joined date | No career goal, no interests, no time budget |
| Learning records and progress per course and path | No notion of skills or levels |
| Sign-in pop-ups (Nudges), My learning page with cards and tabs | No place to ask the questions or show a goal |
| Reports and L&D to-do list | No demand data (what people want to learn) |

So the work is mostly three new things: **tags on paths**, **a questionnaire and matcher**, and **a saved goal**.

## 3. The learner journey

### 3.1 Entry points
- A **"Plan my career"** card on My learning (overview tab) when the person has no goal; after that the same card shows their goal and progress.
- A link from **Home** ("Find your path") and from an empty "My paths" tab.

### 3.2 The questions (one screen each, 5 to 6 taps, about 2 minutes, saved as they go)

| # | Question | Answer type | Used for |
|---|---|---|---|
| 1 | "What do you do today?" | prefilled from profile (department, designation), editable family: Operations, Sales, Finance, HR, IT, Engineering, Customer service, Management, Other | current role family |
| 2 | "How long have you been in this kind of work?" | Under 1 year, 1 to 3, 3 to 7, over 7 | level of path (starter, builder, advanced) |
| 3 | "Where would you like to be in 1 to 3 years?" | choose one: **Grow in my current role**, **Lead a team**, **Move to another area**, **Become a specialist**, **Not sure yet** | direction |
| 4 | "Which areas interest you?" | pick up to 3 from the **skill areas** L&D maintain (for example Data and Excel, Communication, Leadership, Customer care, Project management, Digital skills, Compliance and safety) | topic match |
| 5 | "How much time can you give each week?" | up to 1 hour, 1 to 3 hours, 3 to 5 hours, more than 5 | path length fit |
| 6 | "Do you want paths that count towards a role, or short topics?" | roles or topics | path versus course suggestions |

Rules: every question is skippable except 3 and 4; the person can go back; progress is autosaved; the questions and answers are available in English and Bangla; it works fully by keyboard and screen reader.

### 3.3 The result
- **Up to three suggested paths**, each as a card: cover, title, number of courses and hours, **"Why this fits you"** (one short sentence built from their answers, for example "It prepares people for team lead roles and covers Communication and Coaching"), **"You would gain"** (the skill areas), **"Time"** ("about 6 weeks at 2 hours a week" from their time answer), and the buttons **Join this path** and **See the courses**.
- A **"best match" ribbon** on the first, with a match label (Strong, Good, Partial) instead of a fake percentage.
- If nothing fits well: "We do not have a path for that yet", plus up to five **courses** that match the interest areas, plus **"Tell L&D"** (records the need, see 6.3).
- **Save my goal** or **Choose later**. Re-taking the finder is always possible; the history is kept.

### 3.4 After choosing
- The goal is saved (direction, interest areas, chosen path) and shown on **My learning** as a card: "Your goal: Lead a team · Path: Leading your first team · 40%", with the next course to take.
- Joining the path uses the existing path join, so progress and certificates work unchanged.
- When the path is finished, the card proposes the next step ("Ready for the advanced path?") and offers to re-run the finder.
- A person can also pick a goal without a path ("I will decide later") and come back.

## 4. How matching works (no AI)

### 4.1 Tags on paths (L&D maintain)
Each path gets:
- **Skill areas** (several, from a managed list).
- **Prepares for** roles or directions (for example "Team lead", "Analyst", "Specialist").
- **Level**: Starter, Builder or Advanced.
- **For role families** (optional): which families it suits best.
- **Estimated hours** (computed from its courses where possible, editable).

### 4.2 Scoring
For every published path the person may see:

| Signal | Weight (starting values, tunable in config) |
|---|---|
| Skill area overlap with the 1 to 3 chosen areas | 40 |
| "Prepares for" matches the chosen direction | 25 |
| Level fits years of experience (Starter for under 1 year, Builder for 1 to 7, Advanced for over 7; one step either way scores half) | 15 |
| Role family match | 10 |
| Length fits the weekly time (path hours under roughly 12 weeks at their time budget) | 10 |
| **Penalties**: already completed (hidden), already started (shown as "Continue"), mandatory-only compliance paths (never suggested as a career move) | |

Result: the top three with a score above a minimum (default 40). Ties are broken by newest path and by how many colleagues in the same role family completed it. The **reason text** is built from templates that name the matching tags, so it is accurate and translatable.

### 4.3 Fallbacks
- No path above the minimum: suggest courses by skill-area overlap (courses get the same tags, optional and inherited from their paths where untagged).
- No tags exist yet (first week): suggest paths by **category and department** of their courses, with a plain "These are popular in your area" message, and L&D see a banner "Tag your paths to make suggestions better".

## 5. Data model

New tables (small, separate from existing learning tables):

- **`skill_areas`**: `id`, `slug`, `name_en`, `name_bn`, `position`, `active`. L&D managed (about 10 to 20 rows).
- **`learning_path_tags`**: `learning_path_id`, `skill_area_id` (many to many).
- **`learning_paths`** gets columns: `level` (starter, builder, advanced, nullable), `prepares_for` (JSON list of direction keys), `role_families` (JSON list), `estimated_hours` (nullable int).
- **`career_goals`**: one per person (latest active): `user_id`, `direction`, `role_family`, `experience`, `weekly_hours`, `skill_area_ids` (JSON), `chosen_path_id` (nullable), `status` (active, achieved, dropped), `share_with_manager` (boolean, default false), `created_at`, `updated_at`.
- **`career_goal_history`** (optional S): previous goals and results, for the person's own view.
- **`career_suggestions`** (optional): what was suggested and the scores, for tuning and reports.
- **`learning_demand`**: each "Tell L&D" or "no path fits" event: `user_id` (nullable for anonymised reports), `direction`, `skill_area_ids`, `created_at`.

Direction keys, role families and levels are fixed lists in config with translations (so the questionnaire does not depend on data entry), while **skill areas** are data L&D control.

## 6. L&D tools

### 6.1 Manage skill areas and tag paths (M)
- Manage → L&D → **Skill areas**: add, rename (English and Bangla), reorder, switch off.
- On the **path edit page**: a "Career tags" box with skill areas (checkboxes), "Prepares for" (checkboxes), level, role families, estimated hours.
- A **tagging overview**: list of published paths with missing tags highlighted, bulk tag.

### 6.2 Goals report (S–M)
- Counts of goals by direction, role family and department; most chosen skill areas; **conversion** (goal set, path joined, path completed).
- **Gaps**: skill areas and directions people pick that no published path covers (the "learning demand" list), counted, never as individual lines.
- Export to CSV. Small groups (under 5) are hidden, the same privacy rule as Home.

### 6.3 Demand loop
"We do not have a path for that" creates a demand record; L&D see the top gaps and can create a path or add tags. When a matching new path is published, people who asked get a notice ("A new path matches what you asked for"), once.

## 7. Privacy, trust and fairness

- The goal is **private by default**: visible to the person. A switch **"Share my goal with my manager"** (off by default, changeable any time) lets the line manager see direction and chosen path (not the free text).
- L&D see **aggregates**; individual goals only for people who opted to share, or in the person's own export.
- The finder does **not** use age, gender, performance ratings or HR notes. It uses only what the person types and their department and designation.
- Suggestions are guidance, not decisions: no impact on appraisal, promotion or mandatory assignments; this is stated on the screen.
- Delete: "Clear my goal" removes the goal, history and demand records linked to the person.
- Explanations are shown ("why this fits you") so people can disagree and re-run.

## 8. Screens and routes

| Screen | Route (proposed) | Who |
|---|---|---|
| Finder (step by step) | `career` and `career/step/{n}` | signed-in people |
| Result and save | `career/result` | signed-in |
| My goal card | part of My learning overview | signed-in |
| Edit or clear goal, sharing switch | `career/goal` | signed-in |
| Skill areas | `learning/skills` | L&D (`courses.approve`) |
| Path career tags | on `learning/paths/{id}` | L&D |
| Goals report and demand list | `learning/career-report` | L&D (`reports.view`) |
| Manager view of team goals (shared only) | tab on the team page | line managers |

Live behaviour: each step posts and moves on without a full reload (the same in-place pattern as live tables), with plain form fallbacks.

## 9. Adding AI later (optional, after the shared AI foundation)

Only when the AI foundation from the main plan exists:
- **Conversational mode** as an alternative to the form: the same questions asked in chat, answers mapped to the same fields, so matching stays identical.
- **Richer "why this fits you"** and **a short personal learning plan** (week by week) written from the tags and the person's time budget.
- All of it grounded: the model sees only the person's answers and the catalogue (path and course titles, tags, durations), never names, e-mails or records; suggestions still come from the matcher and the AI can only explain or reorder within them; a kill switch and daily limits as in the AI plan.

## 10. Quality and testing

- Unit tests for the scoring (each signal, penalties, ties, minimum), the reason text and the fallbacks.
- Feature tests: the full journey, skip rules, autosave and resume, join a suggested path, re-run, clear goal, sharing switch and manager visibility, tagging screens, reports with privacy thresholds, demand notice.
- Accessibility test for the finder pages (labels, one heading, focus order) as already done for sessions.
- Bangla pages checked in a browser; keyboard-only run.
- Success measures after launch: share of active people who finish the finder, share who join a suggested path within 30 days, share who complete it, and the size of the "no path" demand list.

## 11. Build order

1. **Foundations (S–M):** skill areas, path tags and new path columns, L&D screens to maintain them, config lists for directions, families and levels.
2. **Finder and matcher (M):** questionnaire, scoring, results, join a path, saved goal, goal card on My learning. This is the first usable release.
3. **Entry points (S):** the My learning card, the Home link and empty-state links (no pop-up, by decision).
4. **L&D reports and demand loop (M):** goals report, gaps, "new path matches" notice.
5. **Manager sharing (S):** the sharing switch and the manager's team tab.
6. **Optional AI mode (M)** after the AI foundation.

Phases 1 and 2 deliver the feature; 3 to 5 make it stick.

## 12. Risks

- **Empty tags** make poor suggestions: mitigated by the fallback, the tagging overview and seeding a starter list of skill areas.
- **Over-trust in suggestions:** explanations, "guidance not decision" wording, easy re-run.
- **Survey fatigue:** short, skippable, saved as you go, one nudge only.
- **Privacy worries about goals:** private by default, opt-in sharing, aggregates for L&D.

## 13. Decisions (answered)

1. **AI:** start without AI; a chat mode comes later on the shared AI foundation.
2. **Tagging:** L&D only.
3. **Skill areas:** the suggested starter list (Data and Excel, Communication, Leadership and management, Customer care, Project management, Digital skills, Compliance and safety, Finance basics, Sales, Technical skills), editable by L&D.
4. **Visibility:** private unless the person shares it with their manager.
5. **Courses:** yes, up to five matching courses as a fallback when no path fits, plus a note to L&D.
6. **Entry points:** the My learning card and a Home link only; no first-sign-in step and no pop-up.
7. **Free text:** dropped. The finder is fully structured and stores no free text.
