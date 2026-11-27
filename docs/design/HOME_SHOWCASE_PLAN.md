# Plan: Home as the L&D showcase

Status: **plan for review (v0.1)**. Nothing is built.

---

## 1. The idea

Today Home repeats what My learning now does better (due, continue, recommended). The redesign gives each page one job:

| Page | Job | Audience |
|---|---|---|
| **My learning** | *My* progress, tasks, achievements, **Recommended for you** (moved here) | one person |
| **Home** | *Our* learning culture: how L&D is going, who is shining, what is coming, what people think, what is new | everyone, the same for all (scoped by company) |

Home becomes a rich, visual, mostly read-only "pulse of learning" page. It should make people feel part of something, show leadership that L&D is working, and give a reason to come back weekly.

A one-line personal ribbon stays at the top ("5-week streak · 2 items due → My learning") so nobody loses the way to their own work.

---

## 2. Page layout (desktop, top to bottom)

```
┌ Hero: welcome + rotating Spotlight (announcement, featured course, next big session, SQuiz) ┐
├ L&D Pulse: 6 KPI tiles with trend arrows and sparklines          [All | SComm | STL | Ezone] ┤
├ Leaderboard (this month)                 │ Upcoming sessions (next 6, with a mini heat calendar) ┤
├ Trending courses │ New this month │ Mandatory spotlight   (card rails)                     ┤
├ Top reviews (carousel of 5-star quotes)  │ Highest rated courses this quarter                  ┤
├ SQuiz corner (news, next quiz, latest winners)   │ Hall of fame: new certificates, badge of the month ┤
├ News & stories (posts)                                                                       ┤
└ Browse by topic (category tiles) and help / L&D contact                                       ┘
```
Phones: single column in the same order, rails scroll sideways, carousels swipe.

---

## 3. The sections in detail

### 3.1 Hero and Spotlight
- Welcome line and a rotating **Spotlight** (3 to 5 slides): a pinned announcement, a featured course, the next big session, the SQuiz event, a success story.
- Each slide: image or gradient, headline, one line, one button. Auto-rotates every 7 s, pauses on hover and focus, has Previous/Next and dots, respects reduced motion (no auto-rotate then).
- Managed by L&D (see 5.4): title, text, image, link, start/end date, company, priority.

### 3.2 L&D Pulse (organisation numbers)
Six tiles, each with this month's value, change versus last month (arrow and %), and a 12-week sparkline:
1. **Learning hours** (from lecture progress durations and session days attended)
2. **Courses completed**
3. **Active learners** (share of people with any activity in 30 days)
4. **Session attendance rate**
5. **Satisfaction** (average course rating plus the session impact index, one 0 to 5 scale shown as stars)
6. **Mandatory compliance** (organisation or company level percentage only, never names)

A company switcher (All / SComm / STL / Ezone) filters every tile. Clicking a tile opens a small explainer ("how this is calculated"). Tiles are aggregates only; a tile hides itself when fewer than 5 people are behind it.

### 3.3 Leaderboard
- **Individuals**: top 10 by points for *This month / This quarter / All time*, with rank, avatar, name, level, points, and a streak chip. Scope switch: Everyone / My company / My department. A pinned row shows "You are #23" for people who take part.
- **Teams** (department board): average points per active person, so groups compete rather than only individuals; shown only for departments with at least 5 participants.
- **Rails for variety** (small cards): *Rising star* (largest gain this month), *Streak champions*, *Most sessions attended*. Different winners keep it fair for people who do not compete on raw points.
- **Privacy first**: taking part is **opt-in** (a clear switch in the profile and a one-time prompt on Home); people who are not in see the board but are not listed. People who switched off achievements are never listed. Points still come only from verified events.
- Anti-gaming: no points for self-marked things; daily cap on streak and survey points; admins and L&D staff are excluded from ranking.

### 3.3b Upcoming sessions
- The next six sessions across the organisation (information only, since there is no self-enrolment): date block, title, place or online, focus colour; a ribbon "You are enrolled" on the person's own.
- A mini month heat calendar (reusing the session calendar) and a link to the full calendar and My learning > Sessions.
- "Today" strip when sessions run today.

### 3.4 Card rails
- **Trending now** (most enrolments in the last 14 days), **New this month**, **Mandatory spotlight** (current mandatory items with a deadline countdown, framed positively). Each rail is a horizontally scrolling row of the existing course cards; scoped to the person's company.
- **Recommended for you moves to My learning** (Overview and Courses tab), based on the existing recommendation logic.

### 3.5 Reviews
- **Top reviews** carousel: 5-star (and 4-star) reviews with an excerpt, course name, reviewer shown as first name and initial, date. Only approved, non-flagged reviews with a minimum length; hidden when there are too few.
- **Highest rated courses this quarter** list: stars, number of ratings (minimum 5), link.
- L&D can hide a review from Home without deleting it.

### 3.6 SQuiz corner (placeholder now, built after we talk)
A reserved widget with three small blocks: **latest news** headlines, **next quiz** (date, time, join button), **recent winners / top scores**. It plugs in through the widget contract (section 4) with a provider class we write once you describe the SQuiz platform (API, SSO, what data we may show). Until then it is hidden by default, or shows an "Coming soon" card if you prefer. It must be failure safe: a slow or broken SQuiz never slows or breaks Home (timeout, cache, hide on error).

### 3.7 Hall of fame
- **New certificates this week** (a ticker of names and course titles, only for people who opted in) and **Badge of the month** (the most earned badge, with a congratulation line).
- **New joiners' journey**: a gentle card pointing newcomers to their learning path.

### 3.8 News and stories
Latest posts (the existing blog) as three cards: L&D announcements, success stories, tips. A "pinned" post can also be a Spotlight slide.

### 3.9 Browse by topic
Category tiles with course counts and an icon, linking to the catalogue filtered by that category.

---

## 4. Structure (industry standard parts)

### 4.1 Widget architecture
- A `HomeWidget` contract and registry, like the existing module registry: each widget has a key, title, size (full / half / third), who may see it, company scope, cache time, `data()` and a view. Core widgets (pulse, leaderboard, sessions, rails, reviews, news, topics, spotlight) ship with the portal; **SQuiz is a module widget** registered the same way.
- Heavy widgets load lazily (Livewire lazy placeholders with skeletons) so the page paints fast and one slow widget cannot block the rest.
- Each widget is isolated: an exception in one renders a quiet fallback, never a broken Home.

### 4.2 Admin layout and content
- **Home layout** page (admin / L&D): enable or disable widgets, reorder them, choose columns, set per company, preview. Stored as settings, with a sensible default.
- **Spotlight manager**: create, schedule, order and hide slides.
- **Review curation**: hide/show a review on Home.

### 4.3 Data and performance
- A small **daily metrics table** (`org_metrics_daily`: date, company, metric, value) filled nightly (and recalculated for the current day hourly). Pulse tiles and sparklines read from it, so they are cheap and trends are exact.
- **Leaderboard snapshots**: computed from the points ledger, cached 5 to 10 minutes, with weekly and monthly archives for "winners of last month".
- Query budget tests for Home (fixed ceiling, no growth with data), Core Web Vitals targets (LCP under 2.5 s on a normal laptop), images lazy-loaded and sized, widget payloads small.

### 4.4 Trust, privacy and governance
- Aggregates only, minimum group size of 5, no individual compliance anywhere on Home.
- Leaderboard and certificate ticker are opt-in; reviewer names shortened; review content moderated.
- A short "What is shown here and why" panel, and a works-council friendly description. Everything can be switched off centrally.
- Audit trail for Home layout and Spotlight changes.

### 4.5 Experience quality
- Light and dark, English and Bangla (including number and date formats), RTL-safe.
- Accessibility: pausable carousels, keyboard and screen-reader support, charts with a text or table alternative, no colour-only meaning, reduced motion honoured.
- Skeleton loaders, graceful empty states ("No sessions this week yet"), and seed data so a new installation does not look empty.
- Light analytics (impressions and clicks per widget, no personal data) so we can see what people use and tune the page.

---

## 5. What changes elsewhere

| Item | Change |
|---|---|
| Home (current) | Due, continue and counts removed (already in My learning); replaced by the showcase |
| My learning > Overview | Gains **Recommended for you** (four course cards, and a link to the full Courses tab) |
| Profile | New switch "Show me on the leaderboard and in the hall of fame" (default off) |
| My learning "How points work" text | Updated: leaderboard is opt-in |
| Plan decisions | The earlier "leaderboard later" is replaced by this opt-in design |

---

## 6. Data readiness

| Widget | Source today | Status |
|---|---|---|
| Pulse tiles | learning records, lecture progress, attendance, surveys, reviews | ready (needs the daily metrics table) |
| Leaderboard | points ledger | ready (needs the opt-in flag) |
| Sessions | training sessions | ready |
| Trending / new / mandatory | enrolments, courses, learning items | ready |
| Reviews | course reviews | ready (needs a "hide on Home" flag) |
| News | posts | ready |
| Hall of fame | certificates, badges | ready (opt-in applies) |
| Spotlight | new table | to build |
| SQuiz | external platform | to discuss |

---

## 7. Phases

| Phase | Deliverable | Effort |
|---|---|---|
| **H1 Foundations** | Widget contract and registry, Home shell with lazy loading and fallbacks, move Recommended to My learning, personal ribbon | 3 days |
| **H2 Pulse and sessions** | Daily metrics table and job, six KPI tiles with trends and company switch, upcoming sessions with mini heat calendar, trending / new / mandatory rails | 4 days |
| **H3 Voices and content** | Top reviews carousel, highest rated list, news cards, topic tiles, review hide flag | 2.5 days |
| **H4 Leaderboard** | Opt-in switch and prompt, individual and team boards, scopes, rails, snapshots, anti-gaming rules, hall of fame | 4 days |
| **H5 Spotlight and admin** | Spotlight slides and manager, Home layout page (enable, order, per company), audit | 3 days |
| **H6 SQuiz slot** | Provider contract, hidden or "coming soon" card, failure-safe fetch; real integration after we discuss it | 1 day |
| **H7 Hardening** | Tests, query budgets, accessibility, Bangla review, performance pass, docs | 2.5 days |

About **20 days**. H1 + H2 already give a convincing new Home; H4 and H5 can follow.

---

## 8. Risks

| Risk | Mitigation |
|---|---|
| Leaderboard pressure or unfairness | Opt-in, team board, varied rails, exclusions, caps, clear rules |
| Numbers look bad early (low usage) | Show trends and "this month so far", hide tiles under the minimum size, friendly wording, seed/benchmark text |
| Slow page | Metrics table, caching, lazy widgets, query budget test |
| External SQuiz instability | Failure-safe widget, timeouts, hide on error |
| Content upkeep (spotlight, news) | Defaults fall back to featured course and latest post when nothing is scheduled |
| Compliance data sensitivity | Aggregates only, minimum group size, central off switch |

---

## 9. Decisions needed

1. **Leaderboard**: opt-in (recommended) or opt-out; individuals, teams or both (recommended: both); scopes (everyone / company / department).
2. **Names**: full name, first name plus initial, or avatar and initials only on the board and certificate ticker.
3. **Compliance tile**: show the organisation percentage on Home, or keep it off Home.
4. **Company switcher**: should people see other companies' numbers, or only their own?
5. **After sign-in** people land on Home (current) or on My learning.
6. **Review display rules**: minimum rating, minimum length, minimum number of ratings for a course.
7. **SQuiz**: hide until ready, or show a "Coming soon" card.
8. **Spotlight owners**: who may publish slides (L&D admin only, or also instructors).
9. **Metrics wording**: confirm the six tiles, or swap any (for example add "mandatory completed on time").

---

## 10. v0.2: simplified, and built (2026-11-24)

The brief became "clean, bigger titles and numbers, nothing that clutters", so the plan was cut down before building. **Removed**: the Spotlight carousel and its manager, the mandatory-compliance tile, sparklines, the company switcher, the second and third card rails, highest-rated list, hall of fame ticker, new-joiner card, topic tiles, mini heat calendar, department team board and the Home layout admin page. **Kept**: a calm hero with a one-line personal ribbon; four very large pulse numbers; a top-5 leaderboard (opt-in); the next four sessions; one "Trending now" rail; three large review quotes; the latest three news posts. SQuiz is hidden until it is ready (the widget contract is in place so it can be added without touching Home).

Defaults taken for the open decisions: leaderboard opt-in, individuals only, names as first name plus last initial; numbers are for the person's own company (admins and L&D see the whole organisation); compliance stays off Home; people land on Home after sign-in; reviews need 4 or 5 stars, at least 40 characters and at least three of them; hidden sections simply do not appear. **Recommended for you** now lives in My learning > Overview.
