# Future features plan

Five requested features plus suggestions. Nothing here is built yet. Each item says what it is, how it fits the code we already have, what it needs from you, and a rough size (S ≈ 1–2 days, M ≈ 3–5 days, L ≈ 1–2 weeks).

## Shared foundation: an AI service (needed by 1, 2, 3)

One `App\Services\Ai` layer so the three AI features share the same rules:

- **Provider:** the Claude API (Anthropic). One client class, model names in `config/ai.php`, API key in `.env`. A small, fast model for chat and Q&A, a stronger one for career advice.
- **Grounding, not guessing:** answers are built only from our own content (course lessons, outlines, FAQs, the path catalogue). The bot says "I don't know, ask the instructor" when the content does not cover it, and shows the lessons it used as sources.
- **Privacy:** only the question, the relevant content and the first name leave the portal. No e-mail, employee ID, manager or company data. Admins can switch AI off per company; a notice tells learners that answers are generated.
- **Cost and abuse control:** per-user daily message limit, per-company monthly budget, answer length cap, a kill switch in LMS settings, and a usage page (messages, cost, thumbs up/down).
- **Safety:** conversations are stored (so they can be reviewed and deleted on request), a "report this answer" button, and no personal advice outside learning (the bot is scoped by its instructions).
- **Tables:** `ai_conversations` (user, scope, course, created), `ai_messages` (role, text, sources, tokens, rating).
- **Content index:** lesson text, quiz explanations and course descriptions are split into passages and indexed (full-text first, embeddings later) when a course is published. A queued job re-indexes on edit.

Size: M for the foundation.

## 1. "Ask SComm" assistant (like Ask Coursera)

A floating button on every signed-in page opens a side chat.

- **Scope:** the whole catalogue and the learner's own learning ("What should I do next?", "Which courses cover Excel pivot tables?", "When is my next session?").
- **How it answers:** it can call a few safe tools on the learner's behalf: search the catalogue, list my assignments and due dates, show my upcoming sessions, open a course or path. It never changes anything except through a button the learner presses (enrol, join a path).
- **UI:** side panel, suggested questions, sources as links, copy and thumbs up/down, English and Bangla (it answers in the language of the question).
- **Where it plugs in:** a Livewire component in the layout, a `LearnerAssistant` service that wraps the AI layer and the tools (reuses `LearnerFeed`, `LearnerOverview`, `TrainingSession::forUser`).

Size: M after the foundation.

## 2. Course Q&A by AI

Inside a course, next to the lesson, an "Ask about this lesson" box.

- **Scope:** only that course (and the lesson being watched). Answers cite the lesson and time or page.
- **Hand-off:** if the bot is unsure, or the learner presses "Ask the instructor", the question becomes a normal discussion post (the existing discussions feature) with the bot's attempt attached, so instructors see what was already tried.
- **Instructor side:** a "common questions" view in Studio (what learners ask most, which answers got thumbs down) so instructors can fix the lesson. Instructors can mark an answer as "approved" and it is reused for the next learner (cheaper and consistent).
- **Quiz integrity:** the bot refuses to answer questions that are currently open in a graded quiz or assignment.

Size: M after the foundation (reuses the index and chat panel from 1).

## 3. Career goal finder → suggested learning paths

A short guided conversation, not a form.

- **Flow:** (1) current role and what the learner enjoys, (2) where they want to be in 1–3 years, (3) time per week. The bot proposes up to three of our learning paths with a one-line reason each and the gaps it sees, then "Enrol in this path" (existing path enrolment).
- **Better than guessing:** each path gets "skills / roles it prepares for" tags (set by L&D on the path page). Matching uses those tags, so suggestions are always real paths that exist, never invented ones. If nothing fits, the bot says so and records the need.
- **Where it lives:** a card on My learning ("Plan my career") and a step in the first-login welcome. The chosen goal is saved on the profile and shown on My learning, so progress can be shown against it ("Data analyst path: 40%").
- **L&D value:** a report of stated goals per department and where we have no path, which is useful for planning new courses.
- **Privacy:** the goal is visible to the learner and, if they allow it, their manager.

Size: M. Needs path tags (S) and the profile goal field (S).

## 4. Pending items pop-up and live check-in pop-up

A small, polite pop-up when someone signs in or returns to the portal.

- **What counts as pending:** overdue and due-this-week assignments, surveys waiting, enrolment decisions (for L&D), course reviews waiting (for L&D). Reuses `LearnerOverview` and the Manage counters, so no new queries to maintain.
- **Behaviour:**
  - Shown once per sign-in, not on every page. "Remind me later" snoozes it for the day; a "Don't show again today" option.
  - Never blocks the page: a dismissible dialog (focus trapped, Esc closes, screen-reader friendly, respects reduced motion).
  - Capped to the top three items with a "See all" link to My learning.
- **Check-in pop-up (priority):** if the person is registered for a session day happening today, has not checked in, and the PIN window is live (`AttendanceService::pinIsLive`), show a dedicated dialog with the session name, time and a PIN box. It appears at sign-in, and also while they are browsing (checked every 60 seconds with a light request, stops when the PIN expires or they check in). Entering the PIN calls the existing check-in action.
- **Admin controls:** switch each pop-up type on/off in LMS settings; learners can turn off the pending pop-up in their profile (the check-in pop-up stays on because attendance is mandatory).
- **Where it plugs in:** one Livewire component in the layout fed by a `Nudges` service (returns the list of nudges for a user), tested like the Home widgets.

Size: S–M.

## 5. Series (dropped)

Was planned as a flavour of learning paths with a catalogue page and a "Trending series" section on Home. It was built once and then **removed on request** (judged not impactful enough). Nothing of it remains in the code; learning paths are unchanged.

## 6. SQuiz (gamified quiz portal, like Kahoot)

SQuiz is a separate platform. This portal gets a door to it now (a placeholder) and, later, its learner data.

### Phase A: placeholder (S, can ship any time)

- **Where it shows:** a "SQuiz" tile on Home (the slot that was held back in the Home showcase), a link in the main menu or My learning, and an optional hero slide.
- **Behaviour:** one click opens SQuiz in a **new tab** (`target="_blank"` with `rel="noopener noreferrer"`), so people never lose their place here. The link goes to the SQuiz address from settings.
- **Settings (LMS settings → Integrations):** SQuiz on/off, SQuiz address, label and short description (English and Bangla). Off by default, so nothing appears until you switch it on.
- **Placeholder look:** until the API is connected the tile shows the name, a one-line promise and a "Play on SQuiz" button. No numbers, so there is nothing to look empty or wrong.
- **Single sign-on (optional later):** if SQuiz can accept our sign-in (the portal already has an SSO flow), the link carries a short-lived signed token so learners land signed in. Until then they sign in on SQuiz as usual.

### Phase B: learner data from SQuiz into this portal (M–L, needs SQuiz API)

The portal **pulls** from the SQuiz API on a schedule (nightly, plus a "sync now" button for L&D). SQuiz does not write into our database directly.

- **Connection:** an API token stored in `.env`, a `SquizClient` service with timeouts, retries and a clear error log. The same pattern as the training module's token-protected API, in reverse.
- **Matching people:** by e-mail first, then employee ID. People SQuiz knows but this portal does not are listed for L&D (never created automatically), like the unmatched trainees list today.
- **What we would fetch** (to confirm against what SQuiz exposes): games played, score, rank, accuracy, time, topic or category, date, and whether it was a scheduled team or company quiz.
- **Where it is stored:** new tables `squiz_games` (SQuiz game id, title, topic, date) and `squiz_results` (user, game, score, rank, accuracy, played_at), keyed by SQuiz ids so syncing is safe to repeat (idempotent, same as the legacy importer).
- **How it shows up:**
  - **Learner:** a "SQuiz" tab in My learning (streak of games, best scores, topics, recent results) and a count on the Home pulse band.
  - **Gamification:** feeds the existing points and badges (for example "Quiz regular": 5 games in a month, "Top of the board"), through the same derived, idempotent ledger. Point values to be decided with you.
  - **Transcript:** optional line for scheduled, assessed quizzes only (casual games stay out of it).
  - **Manager and L&D:** team participation and average score in the team view and a SQuiz report (who plays, which topics are weak). This is a quick read on knowledge gaps and it can point to courses ("low scores on Information Security → suggest that course").
  - **Leaderboard:** an optional SQuiz leaderboard, only for people who have opted in to leaderboards.
- **Module shape:** built as a Learning module (`SquizModule`) through the existing module registry, so it brings its own menu items, Home widget and reports, and can be switched off cleanly.
- **Privacy:** results are shown to the learner, their manager and L&D (same rule as the rest of My learning). Learners keep the existing "show my achievements" and "show on leaderboard" switches. A person who is blocked here is skipped on sync.
- **Reliability:** if SQuiz is down the portal keeps the last data and shows "last updated" instead of failing. The tile never depends on the API.

### Later ideas (not committed)

- Launch a quiz from a course or session ("Quiz time" button after a session, opens that quiz in SQuiz).
- Push course or session outcomes to SQuiz to pre-build review quizzes.

## Further suggestions (kept)

1. **Skills profile (high value).** Courses and paths carry skills; completion adds skills to a learner's profile; managers and L&D see a skills matrix per team. It is the base that makes career suggestions (3), SQuiz topic gaps (6) and reports meaningful. Size L.
2. **Impact reporting.** Pre/post session survey comparison and a 30-day "applied on the job" follow-up, rolled into one training-effectiveness page for L&D. SQuiz scores before and after a training can be one more signal. Size M.

## Suggested order

1. **Pop-ups (4)**: smallest, immediate value, no AI or data decisions needed.
2. **SQuiz placeholder (6, phase A)**: a few hours, switched off until you are ready.
3. **AI foundation, then Ask SComm (1), Course Q&A (2), Career finder (3)**: ship behind a switch, pilot with L&D first.
4. **SQuiz data (6, phase B)**: as soon as the SQuiz API is ready; independent of the AI work, so it can run in parallel.
5. Then the skills profile and impact reporting.

## Decisions needed from you

1. **AI provider and data policy:** is sending lesson text and learner questions to the Claude API acceptable for SComm/STL, or should there be a company-approved gateway? Which language(s) must it answer in?
2. **AI budget:** a monthly cap per company, and whether learners get a daily message limit.
4. **Check-in pop-up:** is checking every 60 seconds acceptable, or should it only appear at sign-in and page load?
5. **Career goals:** may managers see a learner's stated goal by default?
6. **SQuiz address and sign-in:** the SQuiz URL, and whether SQuiz can accept our sign-in so learners arrive signed in.
7. **SQuiz API:** who owns it, what it returns (game, score, rank, topic, date, user e-mail or employee ID), and whether it is read-only with a token. A sample response would let me design the tables exactly.
8. **SQuiz points:** should SQuiz games earn points and badges here, and how many per game?
