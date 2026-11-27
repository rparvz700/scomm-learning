# Session announcements and "show interest": plan

Status: plan only, nothing built. Sizes: S ≈ 1 day, M ≈ 2–4 days, L ≈ 1–2 weeks.

## 1. What we want

L&D **announces** a session to chosen people (individuals, departments, whole organisation) with a **cutoff date and time**. People see it (Home, notification, My learning) and **register interest**. L&D **reviews the interested people and approves** them into the session. Anyone who was not taken, or came late, **stays on a waiting pool** that L&D can return to later, to fill a **later batch** of the same training. Home shows the **latest published sessions** with an "I'm interested" button.

## 2. How it fits what we already have

| Today | What we reuse |
|---|---|
| Sessions with days, trainer, status (draft, published, cancelled), batch number | An announcement hangs off a session (or a "training" a batch belongs to, see 5) |
| Participants table (`training_session_participants`) and the "add by e-mail" flow | **Approving** an interested person simply creates the participant row, then the existing record sync, calendar mail and notice run as now |
| `AssignmentService::resolveUsers` (company, department, designation, user) | Same target types for the audience, so the picker and the logic already exist |
| `LearningNotice` in-portal notifications and the Home Sessions widget | Notices for "new session for you", "you are approved", "waitlisted"; the widget becomes the "open for interest" strip |
| Sign-in pop-ups (`Nudges`) | A "Sessions open for you" nudge with the cutoff date |
| Scheduler (`training:remind`, daily jobs) | Closing announcements at the cutoff and "closing soon" reminders |

## 3. The model

### New tables (small and separate, so sessions stay as they are)

- **`session_announcements`**: one per announcement
  - `session_id` (required), `title_override`, `message` (optional note to readers, English and Bangla), `opens_at`, `closes_at` (the cutoff, date **and time**), `status` (draft, open, closed, cancelled), `capacity` (optional seat limit, informational), `created_by`, timestamps.
  - `audience_mode`: `everyone`, `selected`.
  - `allow_late_interest` (after cutoff, people can still join the **waiting pool**, default on).
- **`announcement_audiences`**: who it is shown to when `selected`: `announcement_id`, `target_type` (`company`, `department`, `designation`, `user`), `target_id`. Several rows per announcement, same shape as learning assignments.
- **`session_interests`**: one row per person per announcement
  - `announcement_id`, `session_id`, `user_id`, `status`: **interested**, **approved**, **waitlisted**, **declined** (by L&D), **withdrawn** (by the person), **not selected**.
  - `note_from_user` (optional "why", for example "need this for my new role"), `note_from_lnd` (shown to the person on decline or waitlist), `decided_by`, `decided_at`, `created_at` (the time of interest, used for first-come ordering).
  - Unique on (`announcement_id`, `user_id`).
- **`announcement_recipients`** (optional, M): a snapshot of who was notified, so reports can say "notified 420, interested 61, approved 30". Without it the audience is recalculated, which drifts as people move departments.

### Rules

- A person sees an announcement only if they are in its audience (`everyone` includes all active accounts) **and** it is open (now between `opens_at` and `closes_at`), or they already have an interest row.
- Interest can be **withdrawn** any time before approval; after approval, withdrawing asks L&D (removes the participant row via the existing remove flow, with a notice).
- **Approving** = create the participant row (source `announcement`), sync the learning record, send the session calendar invite and a notice. It never double-adds someone already on the session.
- After the cutoff the announcement **closes**: the button changes to "Interest closed". If `allow_late_interest` is on, a quieter "Join the waiting list" stays.
- Drafts are invisible to everyone but L&D. Cancelling the announcement does not cancel the session.

## 4. L&D: announce, review, approve

### 4.1 Announce (S–M)
On the session (new **Announce** tab beside Details / Participants / Attendance) and from the sessions list (bulk action):

1. **Audience**: radio "Whole organisation / Chosen people". For chosen: pick companies, departments, designations (multi-select with counts, "412 people") and add individuals (search by name, e-mail or employee ID). A live **"This reaches 438 people"** counter and a "see the list" link. People already on the session are excluded and counted separately.
2. **Cutoff**: date and time pickers (same flatpickr), default "7 days from now, 17:00", shown in the L&D's time zone with the clock zone named. Optional **opens at** (publish later). A reminder rule: "Remind people who have not responded 3 days and 1 day before the cutoff" (on by default).
3. **Message** (optional, EN and BN) and optional **seat count**.
4. **Preview** exactly what people will see (card + notice text), then **Publish announcement** (or Save as draft).
5. Publishing sends the in-portal notice (and e-mail if the e-mail channel is switched on, see 8) to the audience in a queued job, in chunks, so thousands of people do not block the request.

### 4.2 Review interest (M)
A new screen **Interest** (also reachable from Manage → Sessions, with a badge for "new interest"):

- Table: person, department, designation, company, manager, **time of interest**, note, **status**, and context that helps decide: past attendance and no-show count, how many sessions they did this year, whether their manager has been told, any clash with another session that week (reuse `ClashFinder`).
- Search, filter (department, status, company), sort (first-come, department), paging with in-place updates (the live tables built earlier).
- **Bulk actions**: Approve selected, Waitlist, Decline (with a reason template), Move to another session or batch (see 5), Export CSV.
- **Seat counter**: "30 of 40 seats approved". Approving beyond capacity asks for confirmation; it never blocks, because L&D owns the call.
- **Quick approve first N** (by interest time) and "Approve everyone from department X".
- Every decision is stamped with who and when; people receive a notice. Declining requires a one-line reason that the person sees (kind wording is the L&D's choice).

### 4.3 Come back later: waiting pool and later batches (M)
- Anyone not approved is **Waitlisted**, not lost. The interest row stays open after the session starts.
- On a **new batch** of the same training, L&D opens **"Fill from waiting pool"**: it lists everyone waitlisted or interested in any earlier batch of the same training, with how long they have waited. Approve into the new batch in one step.
- The pool is found through the training name (see 5). A person can also be invited: **"Re-announce to people from the waiting pool"** sends a fresh announcement only to them.
- Reminder to L&D: "12 people are still waiting for Negotiation Skills" on the L&D to-do list when a new batch is created or a session is under-filled.

### 4.4 After approval
Existing flows continue untouched: participants list, attendance PIN, surveys, certificates, transcript. In addition, the interest row links to the participant, so reports can tell "approved from interest" from "added manually".

## 5. Batches: how do we know it is "the same training"?

The code treats each session as one record with a **title and batch number** (and we now refuse the same title plus batch twice). For the waiting pool we need to recognise "Negotiation Skills, batch 1" and "batch 2" as the same training.

**Recommendation (S):** treat **title (case-insensitive, trimmed)** as the training identity, with a small admin tool to **merge titles** that were typed differently. No new table, and it matches how the form already suggests existing titles.
**Alternative (M):** a proper `trainings` catalogue table (name, category, default trainer, default outline) that sessions point to. Cleaner, also gives a "Training catalogue" for the Home page and for people to browse and register interest **before any batch exists** (see suggestions). Bigger change, and it touches imports and reports.

Decision needed (section 10).

## 6. People: seeing and responding

### 6.1 Home (S)
A new **"Open for interest"** strip above or beside the existing sessions section (the Home widget registry takes it as one more widget):

- Up to 4 latest **published and open** sessions the person is eligible for, newest announcement first. Each card: title, category, mode badge, dates, location, trainer, **seats** if set, and **"Closes in 3 days · 17 Dec, 17:00"**.
- Button states: **I'm interested** → (confirm with optional note) → **Interest registered ✓ · Withdraw** → **Approved ✓ · see session** → **On the waiting list** → **Closed**.
- Not eligible sessions are not shown. If nothing is open, the strip hides (nothing empty on Home).
- One click, no page reload (the interest button posts in place and updates the card).
- "See all open sessions" link to a full list.
- The existing "Upcoming sessions" section stays for sessions people are already on.

### 6.2 Everywhere else
- **Notice** in the bell and the sign-in pop-up: "A new session is open for you: Negotiation Skills. Closes 17 Dec."
- **My learning → Sessions tab**: a new group "Waiting for a decision" (interested and waitlisted) above upcoming.
- **Session page**: for an announced session the header shows the interest state and button.
- **E-mail** (optional, per announcement): invite and reminders, using the same mail style as the calendar mail.
- **Accessibility and language**: buttons have clear states for screen readers, the date and time are announced fully, English and Bangla text, right-to-left safe.

## 7. Notifications and the clock

| Event | Who | Channel |
|---|---|---|
| Announcement published | audience | notice (+ e-mail, optional) |
| Closing soon (3 days, 1 day) | audience members who have **not** responded | notice, sign-in pop-up |
| Cutoff reached | system closes it; L&D gets "Interest closed: 61 interested, 40 seats" | notice to the announcer |
| Approved / waitlisted / declined | the person | notice (+ calendar invite on approval) |
| New interest | announcer (digest, not one by one: "7 new people since yesterday") | daily digest notice |
| Approved person's manager | manager (optional setting) | notice: "Rima Khan was approved for Negotiation Skills" |

A scheduled command `training:announcements` (every 15 minutes) opens announcements at `opens_at`, sends the reminders, and closes announcements at the cutoff. Times are stored in UTC and shown in the portal time zone.

## 8. Permissions, privacy, abuse

- **Who can announce and decide:** the `sessions.manage` permission (L&D), the same as today's session screens. Trainers can see interest for their own sessions, read-only.
- **Managers:** a manager may see their team's interest (read-only), and optionally approve or veto their own team's interest (setting, default off): useful where manager sign-off is a company rule.
- **Visibility of others:** a person never sees who else is interested, only counts if L&D allows ("14 interested").
- **Fairness and audit:** the decision history (who approved, when, note) is kept; first-come order is shown to L&D and never changes silently.
- **Spam:** one interest per person per announcement; withdrawn and re-interest keeps the **original** time unless L&D resets it.
- **Data protection:** notes and decisions are visible to L&D and the person; deleted accounts keep an anonymised row for reports.

## 9. Reports (S–M)

- Per announcement: audience size, **reach** (notified), **response rate**, interest count, approved, waitlisted, declined, time to first response.
- By department and company: who responds, who never does (helps L&D target better).
- **Demand vs supply**: trainings with the largest waiting pools, so L&D knows which batches to run next.
- Export to CSV.

## 10. Decisions needed from you

1. **Training identity** (section 5): use the session title as the "same training" (recommended, quick) or build a training catalogue (cleaner, bigger)?
2. **Approval by managers:** should a manager approve or veto their team's interest (off by default), or only be told?
3. **Capacity:** just an informational seat count, or enforce a hard limit that moves extra interest to the waiting list automatically (first-come)?
4. **E-mail:** announcements and reminders by e-mail as well as in the portal? (Needs your mail settings; in-portal only is simplest.)
5. **Late interest:** after the cutoff, may people still join the waiting list (recommended), or is the cutoff final?
6. **Who is "organisation"?** all active accounts, or only people with a company set (for example not service accounts)?
7. **Time zone:** one portal time zone (Asia/Dhaka) for every cutoff, correct?

## 11. Suggested build order

1. **Foundation (M):** the three tables, models, audience resolver, rules, tests. Announce form with audience picker, cutoff, preview and publish (no e-mail).
2. **People side (M):** Home "Open for interest" strip, interest button with states and withdraw, notices, sign-in nudge, My learning group.
3. **Review and approve (M):** interest screen with live search, bulk approve / waitlist / decline, seat counter, approval creating the participant, notices and calendar invite.
4. **Clock (S):** the scheduler command, reminders, automatic closing, L&D digest.
5. **Waiting pool and later batches (M):** fill from pool, re-announce to the pool, to-do reminder.
6. **Reports (S–M)** and optional **e-mail** and **manager approval**.

Phases 1–3 deliver the whole request; 4–6 make it smooth over time.

## 12. Suggestions that go with this (pick what you like)

1. **Training catalogue ("Upcoming trainings")** (M): people browse planned trainings **before a date exists** and tap "I'd like this". It turns interest into a **demand signal** that tells L&D which sessions to schedule. Needs the catalogue table from section 5.
2. **Manager nominations** (S–M): managers nominate team members with a reason ("promoted to team lead"), which enters the same interest list tagged "nominated". Good for compulsory growth plans.
3. **Prerequisites and eligibility rules** (M): an announcement can require "completed Leadership 101" or "grade X and above". Ineligible people see why, not an empty gap.
4. **Auto-approve rules** (S): "approve first 30 automatically, waitlist the rest", or "auto-approve people with a manager nomination". Saves L&D hours on big audiences.
5. **Waitlist with automatic promotion** (S–M): when an approved person withdraws, the first waitlisted person is promoted and told, with L&D's approval setting (auto or one click).
6. **Calendar clash and workload check** (S): warn when someone approved has another session that week or too many hours this month (we already have `ClashFinder`).
7. **Add-to-calendar for the announcement itself** (S): a "Save the date" calendar file even before approval.
8. **Interest survey question** (S): one optional question at registration ("What do you hope to get from it?") that helps L&D choose people and shape content.
9. **Reminder to people on the waiting list when a new batch opens** (S): "A new batch of Negotiation Skills is open; you were waiting for it", with one tap to confirm interest.
10. **Link to Series and learning paths** (M, with the earlier plan): announce a whole series ("Leadership series, 4 sessions") and get interest once for all.
11. **Post-session feedback loop** (S): everyone who showed interest but was not selected gets an invitation to the **next** batch plus a related online course so the energy is not lost.

My recommendation for the first release: phases 1 to 4 plus suggestions **4, 5 and 6** (auto-approve rules, automatic waitlist promotion, clash check). They are small and remove most of L&D's manual work. Suggestion **1** (catalogue) is the next big step.
