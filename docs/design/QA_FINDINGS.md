# QA findings

Pass run on a QA copy of the system (database `learning_mng_qa`, anonymised, site on 127.0.0.1:8001, mail off), through the in-app browser and through scripted page sweeps. Nothing was run against the real database. Severity: S1 blocks a main task or loses or leaks data; S2 a main task works badly or wrongly; S3 side feature or visible defect; S4 polish.

## Fixed (each with a regression test unless noted)

| ID | Sev | Finding | Fix |
|---|---|---|---|
| QA-01 | S2 | **Publishing an announcement asked no confirmation.** `onclick="return confirm(@js(...))"` sat inside a component tag, where `@js()` is not compiled; the browser got broken script and the publish went ahead and notified the whole audience without asking. | Uses `Js::from()`. Test: the page carries a working `confirm(`. |
| QA-02 | S2 | **Media manager "Edit" button broken** (same cause, `@js()` in `x-on:click`). | Same fix (found by the same sweep; no separate test). |
| QA-03 | S2 | **Quiz attempt review returned a 500 error** for attempts of learners who no longer exist (15 such attempts in the live data). The attempts list shows a blank name. | Shows "Deleted user". Test: review page and list. |
| QA-04 | S2 | **Publishing to the whole organisation took about 2 minutes inside the web request** (1,259 people, queue set to sync): a notice and a letter per person, and the letter's relations reloaded for every person. | The telling moved to a job (`NotifyAnnouncementAudience`); the letter is loaded once. With a real queue the button returns at once. Test: job is queued, nothing sent in the request, the job sends. **Needs `QUEUE_CONNECTION=database` and a running `php artisan queue:work` in production to be instant.** |
| QA-05 | S2 | **Every page was 29 px too wide on a phone (375 px) and the search box shrank to nothing**: the full logo left no room in the header. | The short logo mark shows on phones. Checked on 24 pages at 375 px. |
| QA-06 | S3 | **Five missing translation keys showed as raw text**: `ui.common.actions` (survey table), `ui.outline.select_all` (interest list), `ui.sessions.questions_none`, `ui.sessions.tr_status`, `ui.sessions.tr_institute_placeholder` (quick trainer form). | Added in English and Bangla. New test `TranslationKeysTest` checks every literal key used in views, components and app code. |
| QA-07 | S3 | Enrolment request buttons: "Approve and publish" (a course-review label) and a reject confirmation that said "Delete the selected items?". | New wording: "Approve", "Reject this enrolment request?". |
| QA-08 | S3 | Course page section header counted quizzes as lectures ("22 lectures" under a course of 11). | Counts lectures only. |
| QA-09 | S3 | The old page `/dashboard/courses/{id}/curriculum/new-section` still showed the old interface. | Redirects to the course studio. Test added. |
| QA-10 | S4 | "Enrollment approved" (US spelling) among "Enrolment" everywhere else. | Corrected. |
| QA-19 | S2 | **An assignment's own file limits were never enforced.** An assignment set to 1 file of 5 MB accepted 3 files, one of 6 MB. | The count and size limits now apply on upload and on submit. Test added. |
| QA-20 | S3 | A learner who attached too many files got no message on submit, and had no hint of the limits. | An error box on the form and a line "Up to N file(s), N MB each". |
| QA-21 | S3 | **An announcement could be published with a cutoff after the session starts**, even for a session already held (the sample session was in May; the cutoff was in December). | Publishing requires the cutoff to be before the session starts. Test added. |
| QA-22 | S3 | **Dark theme: selected tabs and pills were hard to read** (white text on the brand colour, which turns light in dark mode, contrast 2.7:1) on Sessions, calendar, Home leaderboard, My learning, survey and the manager to-do list. | `text-on-brand` instead of `text-white`. Re-checked: no failures on 12 pages in dark and light. |
| QA-26 | S3 | **The participant survey page was titled "Survey windows"**: the key `ui.sessions.survey_title` was written twice in the same list, so the later (form) text replaced "Session feedback". A second repeated key (`from_file_hint`) hid a studio hint. | Repeats removed in English and Bangla. New test fails if any language file repeats a key in the same group. |
| QA-27 | S3 | **The announcement e-mail embedded a cover picture of up to 3 MB** (a 1.4 MB picture made a 1.8 MB message; times 1,259 people), and the letter did not name the session in the body, only in the subject. | Pictures over 300 KB are not embedded; the session title heads the event details. Test added. |

## Open

| ID | Sev | Finding | Suggestion |
|---|---|---|---|
| QA-11 | S3 | Production needs a queue worker for announcements (see QA-04). | Set `QUEUE_CONNECTION=database`, run `php artisan queue:table` and `migrate` for the jobs table if missing, and add `queue:work` to the server's task list. |
| QA-12 | S3 | The "Waiting for you" pop-up always has the button "Open My learning", even when the only items are staff tasks (enrolment requests). The items themselves are links. | Link the button to the single item when there is only one. |
| QA-13 | S3 | Approving an enrolment creates the learning record but sends no portal notice to the learner (none found). | Confirm whether the learner should be told. |
| QA-14 | S4 | Quiz result shows scores as "1.0 / 2.0". | Show whole numbers when there is no decimal part. |
| QA-15 | S4 | One-off console error "Transition was aborted because of invalid state. Page already revealed" (browser page transitions), seen once, not repeatable on every load. | Watch it; guard the page-transition script if it returns. |
| QA-16 | S4 | After approving while a search is active, the empty state shows both "No results" and "No pending requests." | Show one message. |
| QA-17 | note | Two copies of the site sharing one file cache (QA and real) gave a false "no permission" for a role. Not a product defect, but after restoring a database or changing roles outside the app, run `php artisan permission:cache-reset`. | Document in the go-live notes. |
| QA-18 | note | The live data holds records whose person was deleted (15 attempts, 1 submission, 11 enrolments, 15 completions, 2 reviews, 2 discussions). Other pages may meet the same missing person. | Clean the data or add foreign keys with delete rules. |

| QA-23 | S4 | The announcement letter PDF is 879 KB for one page. | Embed fewer font files. |
| QA-24 | S4 | The marks field on an assignment submission is a plain text box; the limit is checked on the server only. | Use a number box with min and max. |
| QA-25 | S4 | A lesson note made only of markup (for example an image tag) is saved as an empty note. | Reject notes that are empty after cleaning. |
| QA-28 | S4 | Two categories with the same name are accepted (the second gets a numbered address). | Warn or refuse duplicates. |
| QA-29 | S4 | A page address is made from the raw title before tags are removed ("qa-page-scriptalert1script"). | Build the address from the cleaned title. |
| QA-30 | S4 | Uploads are checked by file extension only: a 200-byte text file named `fake.png` is stored as an image. | Check the content type on the server. |
| QA-31 | S4 | The e-mail drops links and bold from the announcement introduction (plain text). | Keep safe links in the e-mail version. |
| QA-32 | S4 | Sending a manager e-mail batch twice returns a bare 422 error for the second click. | Show a message and go back to the batch. |

## What was covered

- **Page sweeps:** all 90 parameter-free GET routes and 54 routes with ids, as eight roles (guest, learner, manager, instructor, L&D, admin, blocked, no company): no server errors; permissions behave as designed (learner cannot reach any staff page, blocked users are signed out, L&D and admin differ as expected).
- **Content checks:** raw translation keys, error text, wrong heading counts, broken images, duplicate ids, missing labels, old-interface markers, horizontal overflow at 1024 and 375 px.
- **Browser flows (real clicks):** sign in and sign out, language switch, wrong-password and blocked sign-in, course page, enrolment request and its approval by admin (live search, approval flash), save (heart) toggle, quiz builder settings saved, quiz taking with timer clock, feedback after every question, result page (time taken, answers, next lesson, retake count), career finder (6 steps, result, suggested paths), announcement form with publish.
- **Existing PHPUnit suite:** 408 tests, Larastan and Pint clean.

## Added in the second round

Lesson player (own file with error display, YouTube, Vimeo, embedded with script stripped, text only), the player endpoints (progress, notes, bookmark, with validation), assignment start, upload limits, submit, instructor view and grading, announcement letter page and PDF, dark theme contrast on 12 pages and light on 6, keyboard focus ring, Bangla on 13 pages at desktop and phone width (no raw keys, no overflow, language attribute correct), admin user creation validation and escaping of names.

## Added in the third round

Attendance with PIN check-in (wrong, malformed, correct and repeated PINs; completion follows), adding participants by e-mail with preview (unknown, duplicate, wrong case, repeated add), participant survey (incomplete, out of range, complete, repeated), all nine scheduled commands (no errors; the HR sync fails cleanly without an HR connection), discussion questions (clean text, access control), categories, CMS pages (scripts removed), media uploads (type rules), certificate issue, download, public verification and access by another learner, manager e-mail batch compile and send (log mode), the announcement e-mail text.

## Not covered in this pass

The manager side of the survey screens, API tokens, registration and SSO (both disabled), the SQuiz link, a live HR connection, and sending real e-mail with mail switched on.
