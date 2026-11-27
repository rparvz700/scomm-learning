# Cut-over: retiring the training-survey application

The Training module (sessions, attendance, surveys, reports, manager e-mails) replaces the old training-survey application. This is the order of work, with a check after each step. Nothing here touches the old application's data: it is only read.

## 0. Before the day

- [ ] HR sync has run on the portal, so people have `department_id` and `manager_id` (the department report and the manager surveys / e-mails need them).
- [ ] L&D has reviewed the plan answers in `docs/design/TRAINING_MODULE_PLAN.md` section 12 (company code 3 = SComm Ezone, completion = every day, no self-enrolment, pending surveys kept as they are).
- [ ] Back up the portal database.
- [ ] Mail: decide the delivery mode. In `.env`: `TRAINING_MAIL_MODE=log` (default, nothing is sent), `redirect` with `TRAINING_MAIL_REDIRECT=<test address>`, or `live`. Start with `redirect`, switch to `live` after the first batch looks right.
- [ ] The scheduler runs every minute (`php artisan schedule:run`). Training adds: `training:remind` 08:00, `training:survey-notify` 11:30.

## 1. Load a copy of the old data

Restore the old application's dump (`learning_impact_live.sql` or a fresh export) into a scratch database on the same MySQL server, for example `training_old`. The old application keeps running until step 5.

## 2. Rehearse (as often as you like)

```powershell
php artisan migrate
php artisan training:import-legacy training_old --dry-run
```

Read the report: counts per table, and the lists of people without a portal account, sessions without a survey window, and rows skipped. Nothing is saved. Send L&D the unmatched e-mails (create the accounts, or accept that those rows are skipped).

## 3. Import

```powershell
php artisan training:import-legacy training_old
php artisan training:reconcile training_old
```

`training:reconcile` compares id by id. Sessions, days, trainers, KPIs and questions must all be present (otherwise it exits with an error). Participants, attendance and surveys can miss rows only for people with no portal account; the list is printed. It also recomputes every submitted survey index from its answers and must find no differences.

The import is repeatable: running it again changes nothing that is already there, so it can be run once more on cut-over day for what happened since (new sessions, attendance, answers).

## 4. Check in the portal

- [ ] `/sessions` as L&D: sessions and the calendar look right; a known person sees their own sessions.
- [ ] `/sessions/reports`: totals match the old reports for the same year (the old dashboard and the Completion / Survey / Impact reports).
- [ ] `/sessions/manager-mail`: compile next month, check the preview, send in `redirect` mode to yourself.
- [ ] A survey: open one as a participant and as a manager (use a test account), send, check Results.
- [ ] Sign in as a trainer assigned to a session: roster and PIN work.

## 5. Cut over

1. Put the old application in read-only mode (or stop it) so nothing new is written.
2. Run the import and reconcile once more (step 3) for the last changes.
3. Point the old address at the portal, or send people the new address. Old links keep working: `/surveys`, `/my-attendances`, `/trainings/{id}`, `/surveys/{id}/take`, `/report/*`, `/hod-notifications` and others redirect to the new pages (temporary redirects; the numbers in old links are the old training ids).
4. Anything that called the old `GET /api/trainings?email=&year=`: it now needs the same bearer token as the other integrations (`Authorization: Bearer <LMS_API_TOKEN>`, also at `/api/v1/trainings`). The answer has the same shape. Without the token it gets 401. Tell its owners.
5. Switch the manager e-mails to `live` when you are ready.

## 6. After

- [ ] Keep the old database dump and the old application's files archived (read-only) for the retention period you choose.
- [ ] Remove the temporary scratch database.
- [ ] After a month, replace the redirects with permanent ones or remove them (the block "Old training-survey URLs" in `routes/web.php`).
- [ ] Accounts: nothing from the old application's login is imported (no password hashes). People use their portal login or SSO. The old default-password accounts disappear with the old application.

## Rollback

The import only adds rows to the `training_*` tables, `learning_items` / `learning_records` of type `session`, and `training_mail_exclusions`. To undo it completely: restore the backup from step 0, or delete the rows with a `legacy_id`. The old application's data is never modified.

## Known gaps to decide on later

- Excel (`.xlsx`) upload of participants (CSV works).
- Survey notices are in-portal; the old application also e-mailed them.
- Bangla text for survey questions.
- A weekly e-mail digest of the reports.
