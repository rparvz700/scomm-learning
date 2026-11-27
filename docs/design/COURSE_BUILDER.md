# Instructor course builder - spec (v0.1)

Goal: the instructor studio is where courses are made, so it must be **feature rich but easy**: an instructor with no
training should publish a good course in an afternoon, and an experienced one should be able to build a 60-lesson
compliance programme in minutes. Courses must be **exportable to JSON and importable again**. Everything repetitive
should be automated.

This document belongs to roadmap phase 4 (builder UI) with its data foundations in phase 2. See `REDESIGN_PLAN.md`.

---

## 1. UX principles ("rich but easy")

1. **One screen, one outline.** The course is an outline tree (sections -> items) on the left, the editor of the selected
   item on the right, a live "student preview" toggle on top. No page reloads, no separate pages for lecture/quiz/assignment forms
   (today they are modal forms fed by ajax).
2. **Autosave with visible state** ("Saved 10:42", "Saving...", "Offline - changes kept"), plus undo/redo (last 50 actions) and
   a draft/published split: edits happen on a draft; *Publish changes* updates what learners see.
3. **Drag and drop everywhere**: reorder sections/items, move items between sections, drop files onto the outline to create items,
   drop a video onto a lecture to attach it. Keyboard equivalents for every drag action (accessibility).
4. **Inline editing and quick add**: type a title and press Enter to add the next lesson; `/` command palette to insert item types
   ("/quiz", "/pdf", "/video"); multi-select with Shift/Ctrl for bulk actions.
5. **Progressive disclosure**: defaults are right for 80 % of courses; advanced settings (drip, prerequisites, completion rules,
   targeting) sit behind "More options". Each setting has a one-line help text and an example.
6. **Readiness checklist** instead of silent failures: a side panel lists what is missing before publishing
   ("2 lectures have no content", "Quiz 'Values' has no correct answer in question 4"). Each line jumps to the problem.
7. **Never lose work**: versions (see 4.3), soft delete with 30-day trash, confirmation only for destructive bulk actions.
8. **Learner-eyes preview**: preview as student (not enrolled / enrolled / mid-way), on desktop and phone width, in light and dark,
   in English and Bangla (if the course has translations).
9. **Same design system** as the rest of the portal (light/dark, EN/BN); every builder string translatable.
10. **Guided first run**: empty course shows three big choices - *Start from a template*, *Import* (JSON/Word/PowerPoint/CSV), *Start blank* -
    and an optional 60-second tour.

## 2. Feature set

### 2.1 Content types (items)
| Type | Notes |
|---|---|
| Video | upload, YouTube/Vimeo/external URL; auto duration, poster, captions (.vtt), transcript, speed/quality, resume point |
| Article / rich text | editor with headings, lists, tables, callouts, code, images, embeds from allowed hosts; autosaved; sanitised |
| Slides / PDF / document | upload PDF/PPTX/DOCX -> viewer (PPTX/DOCX converted to PDF); optional download allowed flag |
| Audio | upload, transcript |
| Quiz | single/multiple choice, true/false, short text, ordering, matching (later); question banks and random pools; points; time limit; attempts allowed; pass mark; explanations per answer; shuffle; show answers after submit |
| Assignment | instructions, attachments, text/file submission, rubric, due date, grading and feedback |
| External link / resource | with "opens in new tab" and link check |
| Acknowledgement | learner confirms they read a policy (replaces the hard-coded Acknowledgement quiz), generates the signed slip |
| Survey / live session | **placeholders in the outline now; real items arrive with the integration phase** (module contract) |

### 2.2 Course-level settings
Title, subtitle, description, **what you will learn**, requirements, target audience, level, language(s), category/topic and tags,
thumbnail and promo video, estimated hours (auto), instructors (several, with roles: owner/editor/reviewer/TA),
company/department/designation visibility, enrolment mode (open / approval / assigned only), mandatory flag with due date or
"N days after enrolment", certificate template and completion rule, prerequisites (other courses/paths), expiry/recertification
period, review owner, scheduled publish/unpublish.

### 2.3 Section/item-level settings
Drip (date or days after enrolment), preview (free for non-enrolled), required vs optional, completion rule
(viewed / watched >= N % / quiz passed / assignment graded), estimated minutes (auto), prerequisites inside the course,
downloadable resources, per-item translations.

### 2.4 Collaboration and governance
Co-instructors and reviewers with comments on items ("suggest edit"), approval workflow with reasons, change log (who/what/when),
version history with restore, duplicate course, move course to another owner, course "health" dashboard (see section 5).

---

## 3. Export and import (JSON)

### 3.1 Why
Backup and restore; copy a course between environments (staging to production) or between companies (SComm to STL);
**template library** for L&D; version control in Git; **bulk authoring outside the portal** (a spreadsheet or an AI-assisted draft
converted to JSON, reviewed, then imported); archiving old courses; future migrations. The same format is the payload of the
course-creation API (phase 6 integrations).

### 3.2 Formats
| Format | Contents | Use |
|---|---|---|
| `course.json` | everything except binary files; media referenced by **asset key** or external URL | small, diff-able, editable by hand |
| `course.summit.zip` | `course.json` + `assets/` (videos, PDFs, images, captions) + `manifest.json` (checksums, sizes) | full backup / move between servers |

Both carry `"format": "summit-course"` and `"schema_version"` (semantic: breaking change = major). Importers read all older
minor/major versions through registered upgraders (v1 -> v2 -> ...). Export always writes the latest.

### 3.3 Identity and merge rules
Every entity (course, section, item, question bank, question, option, asset) gets a stable **`uid`** (UUID) stored in the database.
- Import **as new** (default): all uids are regenerated, slugs made unique, nothing in the system is touched.
- Import **as update** of an existing course you own (matched by the course `uid`): sections/items are matched by `uid`;
  added in the file -> created; missing in the file -> reported (kept or removed, your choice); changed -> shown in the diff.
  Learner data (progress, attempts, answers) is never deleted by an import; items removed by an update are archived if they have learner data.
- Categories/topics map by **slug then name** (missing ones are listed, optionally created by an admin); people (instructors, reviewers)
  map by **e-mail** (unknown ones are dropped with a warning); company/department targeting maps by code.

### 3.4 Import pipeline (safe by construction)
1. **Upload** (JSON or zip, size limit, zip-bomb and path-traversal protection, only allowed file types, MIME sniffed, executables rejected).
2. **Validate** against the JSON Schema (`database/schemas/summit-course.v1.json`): every error has a path (`sections[2].items[1].question[3].options`) and a plain-language message, EN/BN.
3. **Dry run / preview**: counts, warnings, diff (for updates), media that will be created or are missing, cost in storage. Nothing is written.
4. **Sanitise** all HTML with the same purifier used by the editor; strip scripts, unsafe iframes, `javascript:` URLs.
5. **Commit in one transaction** (media copied first into a staging folder, moved after commit); the course lands as a **draft**, never auto-published.
6. **Report**: created/updated/skipped, warnings, link to the course; stored as an `import_job` (audit + retry); queued for big files with progress.
Permissions: instructors import into their own courses; admins can import for anyone; every import is audit-logged.

### 3.5 Round-trip guarantee
`export -> import as new -> export` must yield an identical document apart from uids, timestamps and slugs. This is covered by
automated tests (golden files, a property test over generated courses, and a test per item type) and by a "verify export" button.

### 3.6 Example (abridged, schema v1)

```json
{
  "format": "summit-course",
  "schema_version": "1.0.0",
  "exported_at": "2026-12-01T09:30:00+06:00",
  "exported_from": { "app": "summit-learning", "app_version": "2.0.0", "course_uid": "0b6f2c1e-6a3e-4b8e-9d7d-6c2f8f6f1a10" },
  "course": {
    "uid": "0b6f2c1e-6a3e-4b8e-9d7d-6c2f8f6f1a10",
    "slug": "code-of-conduct-essentials",
    "title": { "en": "Code of Conduct essentials", "bn": "আচরণবিধির মূল বিষয়" },
    "subtitle": { "en": "What we expect from everyone", "bn": null },
    "description_html": { "en": "<p>Plain-language introduction.</p>", "bn": null },
    "language": "en",
    "level": "all",
    "category": { "slug": "compliance", "name": "Compliance" },
    "topic": { "slug": "code-of-conduct", "name": "Code of Conduct" },
    "tags": ["compliance", "mandatory"],
    "learning_objectives": ["Our core values", "How to report a concern"],
    "requirements": ["A company e-mail account"],
    "audience": ["All employees"],
    "thumbnail": { "asset": "a-001" },
    "instructors": [{ "email": "ld@example.com", "role": "owner" }],
    "visibility": { "companies": ["scomm", "stl"], "departments": [], "designations": [] },
    "enrolment": { "mode": "assigned_or_open", "requires_approval": false, "mandatory": true, "due": { "type": "days_after_enrolment", "days": 30 } },
    "completion": { "rule": "all_required_items", "certificate_template": "default" },
    "estimated_minutes": 80
  },
  "sections": [
    {
      "uid": "5d3b0a7e-0a0e-4f5e-8c58-3c1a3a3b2b01",
      "title": { "en": "Getting started", "bn": null },
      "drip": null,
      "items": [
        {
          "uid": "f1b8d6f4-2b5c-4f2e-9d3a-0a4d7a9c1c11",
          "type": "video",
          "title": { "en": "Welcome", "bn": null },
          "required": true,
          "preview": true,
          "estimated_minutes": 2,
          "video": { "source": "youtube", "url": "https://www.youtube.com/watch?v=EXAMPLE" },
          "captions": [{ "lang": "en", "asset": "a-010" }],
          "resources": [{ "asset": "a-011", "downloadable": true }]
        },
        {
          "uid": "9a6c1e0d-7f1a-4d0e-bb43-5e6f2b7d8c22",
          "type": "quiz",
          "title": { "en": "Quiz: values", "bn": null },
          "settings": { "time_limit_minutes": 10, "attempts": 2, "pass_percent": 70, "shuffle_questions": true, "show_answers": "after_submit" },
          "question_banks": [
            {
              "uid": "c3e5f7a9-1b2d-4c6e-8f10-2a4b6c8d0e33",
              "title": "Values",
              "questions": [
                {
                  "uid": "d4f6a8b0-2c3e-4d7f-9a21-3b5c7d9e1f44",
                  "type": "single_choice",
                  "text": { "en": "Which action matches our values?", "bn": null },
                  "points": 1,
                  "explanation": { "en": "Speaking up protects everyone.", "bn": null },
                  "options": [
                    { "text": { "en": "Report the concern", "bn": null }, "correct": true },
                    { "text": { "en": "Ignore it", "bn": null }, "correct": false }
                  ]
                }
              ]
            }
          ]
        }
      ]
    }
  ],
  "assets": [
    { "key": "a-001", "kind": "image", "filename": "thumbnail.png", "mime": "image/png", "bytes": 48211, "sha256": "..." },
    { "key": "a-010", "kind": "captions", "filename": "welcome.en.vtt", "mime": "text/vtt", "bytes": 912, "sha256": "..." },
    { "key": "a-011", "kind": "document", "filename": "policy.pdf", "mime": "application/pdf", "bytes": 182044, "sha256": "..." }
  ]
}
```

Rules: strings that are translatable are objects keyed by language; `null` means "not translated yet"; unknown properties are
preserved in `extensions` so newer fields survive a round trip through an older version.

### 3.7 Also importable (same preview/validate pipeline)
- **Quiz questions** from CSV/Excel (template download with example rows; columns: type, question, option 1-6, correct, points, explanation).
- **Course outline** from CSV/Excel/Markdown/Word headings ("Heading 1 = section, Heading 2 = lesson").
- **Legacy courses** from the current production database (one-off command that reads the old tables and writes `course.json`; used to migrate and as the end-to-end test of the format).
- Later: SCORM/xAPI packages (only if L&D needs them).

---

## 4. Data and architecture prerequisites

1. `uid` (UUID) columns on courses, sections, contents, question banks, questions, options and media; backfill migration for existing rows.
2. `Modules/Courses/Services/CourseExporter` and `CourseImporter` (pure PHP classes, no HTTP), a `CourseSchema` validator and `SchemaUpgrader` chain;
   Artisan commands `course:export {id} {--zip}` and `course:import {file} {--dry-run}`; the studio UI and the API call the same services.
3. `import_jobs` table (who, file, status, report JSON), `course_versions` (snapshot = exported JSON + author + note) - the version history
   in 2.4 is the export format reused, so restore = import-as-update of a snapshot.
4. `course_templates` (a flagged course or a stored export; global, company, personal scopes).
5. Queue + scheduler for conversions (PPTX->PDF, thumbnails, captions), imports of large bundles and the rules in section 5.
6. Everything runs under policies (`CoursePolicy::manage`) and is audit-logged.

---

## 5. Automation scopes

Ranked by value for the instructor. **Tier A** = ships with the builder (phase 4), **B** = shortly after (phase 4b/5), **C** = after launch or needs an external service decision.

| # | Automation | What the instructor no longer does by hand | Tier |
|---|---|---|---|
| 1 | **Bulk upload to outline**: drop 20 videos/PDFs -> a lecture per file, titles cleaned from filenames, natural-sort order, grouped into sections by folder when a zip is dropped | creating lectures one by one | A |
| 2 | **Auto media metadata**: video duration (getID3, exists), page count, file size, poster frame and thumbnails (ffmpeg), estimated minutes per item, **course total hours, lecture counts** | typing durations, computing totals | A |
| 3 | **Outline from text**: paste a syllabus or upload Word/Markdown/CSV/PowerPoint; headings become sections and lessons | retyping a syllabus | A |
| 4 | **Slides to lessons**: PPTX/PDF -> converted to a PDF lesson or split one lesson per N slides / per section title; speaker notes become the lesson text | exporting images, uploading slide by slide | A |
| 5 | **Quiz import and templates**: CSV/Excel/Word questions with validation; quiz templates (e.g. 10 questions, 70 % pass, 2 attempts); random pools by bank | building questions in forms | A |
| 6 | **Course and section templates, duplicate, "copy from another course"**; templates for compliance course (intro, content, quiz, acknowledgement, certificate) | rebuilding the same shape every year | A |
| 7 | **Readiness checker / lint** before publish (missing description, thumbnail, empty lessons, quiz without correct answer, missing captions or alt text, broken links, oversized files, duplicate titles, translations incomplete) with one-click fixes where safe | proofreading the whole course | A |
| 8 | **Bulk edit**: set preview/required/drip/completion rule/downloadable on many items, rename with patterns ("Lesson {n}"), renumber, move, change visibility | clicking through each item | A |
| 9 | **Smart defaults**: remembers the instructor's last level, language, completion rule, drip, quiz settings; new items inherit from the section | repeated choices | A |
| 10 | **Publish scheduling**: publish at / unpublish at, "review due" reminders (content older than 12 months), auto-archive unused courses, **annual recertification** assignment | calendar chasing | A |
| 11 | **Assignment rules** (feeds the Core assignment engine): enrol by company/department/designation/joining date, due date presets, reminder schedule (14/7/1 days, weekly after due), manager copy | building enrolment lists, sending reminders | A |
| 12 | **Auto-announce**: when lessons are added or the course is updated, optionally notify enrolled learners and update "Updated on" | writing announcements | B |
| 13 | **Captions and transcripts**: speech-to-text on upload (internal or approved service), editable, translated draft to Bangla | typing subtitles | B/C |
| 14 | **Video processing**: transcode to HLS renditions, normalise audio, trim silence (optional), thumbnails sprite for scrubbing | encoding videos | B |
| 15 | **Link and file checks** on a schedule, with a weekly digest to the owner | finding broken links | B |
| 16 | **Auto-translate drafts** (EN <-> BN) of titles, descriptions and quiz text marked "machine translated, needs review" | duplicate typing | C |
| 17 | **AI-assisted drafting** (opt-in, only with an approved/internal model, human review required): learning objectives, short description, lesson summaries, quiz questions from a lesson transcript, distractor suggestions | blank-page work | C |
| 18 | **Analytics-driven suggestions**: "63 % leave at lesson 7 - consider splitting", "question 4 is answered correctly by 99 % - too easy/ambiguous" | guessing what to improve | B |
| 19 | **Authoring API and webhooks**: create/update courses from other systems with the JSON format; webhook on publish/complete | manual re-entry across systems | C (phase 6) |
| 20 | **Cohort/calendar drip**: schedule lessons relative to a cohort start date and auto-create calendar events (links to the sessions module later) | manual date setting | C |

### 5.1 Principles for automation
- **Preview before commit** for anything that creates or changes content, with undo.
- **Never publish automatically** unless the instructor scheduled it; automation produces drafts.
- **Explain what happened** (activity log in the studio) and make every rule switch-offable per course.
- **Privacy**: no course content leaves the company to an external AI/translation/transcription service without an explicit decision (see open questions).
- **Idempotent and resumable**: queue jobs can be retried; bulk uploads show per-file status.

---

## 6. Delivery plan

| Where | Work |
|---|---|
| Phase 2 (Core) | `uid` columns + backfill; `CourseExporter/Importer`, schema v1 (JSON Schema file), upgraders; `course:export` / `course:import --dry-run` commands; `import_jobs`; golden-file and round-trip tests; legacy-database exporter command; versions table |
| Phase 4 (studio) | the builder UI (outline, autosave, drag and drop, preview, readiness panel); import/export screens with preview and diff; templates; automations 1-11 (Tier A); version history UI |
| Phase 4b / 5 | Tier B (auto-announce, video processing, link checks, analytics suggestions, captions if a service is chosen) |
| After launch / phase 6 | Tier C (AI drafting, auto-translation, authoring API/webhooks, cohort drip) |

Acceptance tests for the builder (non-functional): create a 20-lesson course from a dropped folder in under 5 minutes;
export + import of a 100-lesson course under 30 seconds; every builder action reachable by keyboard; works in light/dark and EN/BN;
no data loss when the connection drops (autosave test).

## 7. Decisions (answered) and what they change

| Question | Answer | Consequence for the plan |
|---|---|---|
| Content types | **SCORM and xAPI too** | add a **SCORM 1.2/2004 player** and **xAPI** support: packages are uploaded as items, stored privately, run in a sandboxed iframe from a separate origin (SCORM content is untrusted code), runtime data (status, score, time, suspend data) is saved per learner and feeds `learning_records`; xAPI statements are accepted by a built-in endpoint (the portal acts as a simple LRS) and can be forwarded to an external LRS later. Scheduled as **Tier B** (phase 4b), after the native builder. |
| Video sources | mostly **YouTube / Vimeo links** | video upload/transcoding (automation 14) drops to Tier C; priority goes to **reliable progress tracking of embedded players** (YouTube IFrame API, Vimeo Player API: watched %, resume point, "mark complete at 90 %"), link validation (private/removed videos) and thumbnail/duration fetched from the video URL. Local uploads stay supported but are not optimised. |
| External cloud services (captions, translation, AI) | **No, internal only** | automations 13, 16, 17 become manual or self-hosted: caption upload (`.vtt`/`.srt`) and a built-in caption editor now; **optional self-hosted speech-to-text / translation / LLM** only as a later project with its own security review. Nothing leaves the company by default. |
| Who may publish | **Approval by L&D** | workflow *draft -> submitted -> in review (comments) -> approved/changes requested -> published*, with named reviewers, reasons, e-mail/in-app notifications and an audit trail; instructors cannot publish directly (admin override with a reason). Scheduled publish applies after approval. |
| Co-editing | **Several instructors, with item locking** | item-level locks with heartbeat and visible "being edited by ..." badge, automatic release on inactivity, merge-safe saves (version check on save), comment threads per item. |
| First templates | **Compliance and policy, New joiner onboarding, Soft skills** | three starter templates (compliance: intro, policy lessons, quiz, acknowledgement, certificate, yearly renewal; onboarding: a path of short courses plus final check; soft skills: short lessons, reflection assignment, rating) |
| Export use | **Backup and restore** | prioritise the **full zip bundle**, **automatic scheduled backups** of every published course (nightly snapshot, retention policy, one-click restore as a new draft or as an update), restore tested in CI; signed/encrypted external sharing is out of scope. Learner data is never in exports. |
| Quiz banks | **only in the old portal** | the one-off **legacy exporter** (already in the plan) is the importer for them and is tested against the production dump; a Word importer is not needed for v1 (CSV/Excel import stays). |

### Updated scope notes
- 2.1 content types gain **SCORM / xAPI package** (Tier B).
- Section 5 table: #13 *Captions* = manual + caption editor now, self-hosted STT later; #14 *Video processing* = Tier C; #16 *Auto-translate* and #17 *AI drafting* = Tier C and **internal/self-hosted only**; new #21 *Embedded-video progress tracking and link validation* = **Tier A**; new #22 *Scheduled course backups with restore* = **Tier A**; new #23 *Review/approval workflow with notifications* = **Tier A**; new #24 *Item locking and comments for co-editing* = **Tier A**.
- Delivery: phase 4 gains workflow, locking, embedded-video tracking and scheduled backups; phase 4b/5 gains the SCORM/xAPI player; the legacy exporter moves into phase 2 as the end-to-end test of the JSON format.
