# Go-live checklist (phase 5, switch-over)

The redesigned **summit** theme is now the default (`LMS_THEME=summit`). If the front-end bundle is missing the application logs a warning
and keeps running on the classic theme, so a forgotten build never produces an unstyled site.

## What is on the new theme

Login, forgot/reset password, register, home, My learning, catalogue, course page, lecture player, quiz (start, attempt, result, my attempts),
learning paths, transcript, certificates and verification, profile settings, change password, CMS pages and blog, error pages, notifications,
language and dark/light switch, studio (hub, outline, import/export, templates, versions), approvals, assign learning, compliance, team,
organisation, people.

Old links keep working: every URL is unchanged. `/topics` and `/topics/{slug}` land on the catalogue filter, `/dashboard/wishlist` on the
Saved tab of My learning.

## Still on the classic theme (kept on purpose)

These screens work but look like the old portal; they are the last users of the classic theme, which is why it cannot be deleted yet:
assignment pages with file attachments, the instructor's lecture/quiz/question editors (`dashboard.courses.*`), assignment grading, quiz
attempt review, discussions inbox, my courses / enrolments, public profile and single review pages, and the legacy admin screens.
Rebuilding them is the work that remains before the classic theme and its libraries (Bootstrap 4, jQuery, CKEditor) can be removed.

## Before the switch

1. `composer install --no-dev --optimize-autoloader` and `npm ci && npm run build` (the build goes to `public/build`, which is not in git).
2. `php artisan migrate --force` (phases 1-5 are additive), then once: `php artisan lms:sync-learning` and `php artisan lms:seed-templates`.
3. `php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache`.
4. `.env`: `APP_DEBUG=false`, `APP_ENV=production`, real `MAIL_*`, `QUEUE_CONNECTION=database` with a running `php artisan queue:work --tries=3`,
   `LMS_THEME=summit`, `LMS_ALLOW_REGISTRATION` as decided, `LMS_API_TOKEN` rotated.
5. Scheduler: one cron / Task Scheduler entry for `php artisan schedule:run` every minute (reminders, lifecycle, assignment reminders).
6. Web server: serve `public/build` and `public/themes` with long cache headers (file names are hashed), gzip/brotli on, and keep the private-media rule
   from `UPGRADE_NOTES.md` section 7 (nginx: deny `/uploads/` for non-image paths).
7. Take a database backup, then run `php artisan test` on the staging copy of production data (`LMS_LEGACY_SMOKE=1` enables the legacy-data smoke test).
8. Pick the **fonts and logo**: the working logo is in `design/brand/`; replace the SVGs in `public/themes/summit/brand/` when official artwork exists.

## Verified in this phase

| Check | Result |
|---|---|
| Query budget (`QueryBudgetTest`) | home 19, My learning 11, catalogue 9, course 17, lecture 17 queries, unchanged when the catalogue grows 6 -> 30 courses (no N+1) |
| Accessibility (axe-core, WCAG 2.1 A/AA + best practice, light and dark, 10 learner screens) | no violations after fixes: dropdown `aria-expanded` moved to the real button, progress bars have names, heading order fixed (card headings are configurable) |
| Security | the classic quiz page printed every option including `is_correct` in a hidden field (answer leak): removed; the new quiz page never sends it (test) |
| Images | cards use the 280 px and 480 px variants with `srcset`, lazy loading and fixed dimensions |

To repeat the accessibility check: `npm install` (axe-core is a dev dependency), copy `node_modules/axe-core/axe.min.js` to `public/_axe.js` temporarily,
load it in the page and run `axe.run()` per screen (remove the file afterwards). Use a tall viewport: axe misreads backgrounds of elements below the fold.

## After the switch

- Watch `storage/logs/laravel.log` and the queue for a week; the first mandatory-course day is the load test.
- Collect usability feedback (5 employees per company) before deciding which classic screens to rebuild first.

## Update after the rebuild of the classic screens

Rebuilt on the summit theme since the first version of this checklist: assignments (with file upload), grading, quiz attempt review, discussions inbox and replies,
enrolment requests, course reviews, public profile and review pages, course create/information/enrolment/drip/publish forms, the quiz and assignment editors (in the studio) and
course reviews with instructor replies plus the learning tools (announcements, study reminders, bookmarks, notes overview).

Still on the classic theme: the media manager, CMS (posts/pages), categories, settings and the other legacy admin screens, and the instructor's lecture file attachments editor.
Run `php artisan migrate` again (adds `course_announcements`, `learning_reminders`, `lecture_bookmarks`); the scheduler also needs `lms:learning-reminders` hourly (already scheduled).

## Admin screens (rebuilt)

Dashboard (with an enrolments chart), courses (filters and bulk actions), categories (add, edit, tree, delete), posts and pages (CKEditor), general and learning settings,
people (search, filters, block/unblock, CSV) with add-person and change-password, organisation, and the media manager (upload, edit title and alt text, delete) are now
on the summit theme. `admin_view()` picks the new screen when the summit theme is active and the old one otherwise.

**Security fix found on the way:** the old admin lists ran their *bulk actions through GET*, so a link sent to a signed-in admin (`...?bulk_action_btn=delete&bulk_ids[]=1`) could
delete courses, posts or users. Bulk actions now only run on POST (CSRF-protected) on all four lists; a test proves a GET link changes nothing. Category forms now validate
parent, icon class and status (a category can no longer be its own parent), and unknown post/page ids give 404 instead of an error.
Also fixed: the category list showed two top-level categories per page.

Still classic: nothing in the admin area except the *user bulk status/delete* actions (people screen offers per-person block/unblock) and the logo upload in general settings (the logo is unchanged unless you edit it in the classic page).
With this, the classic theme is only used for a few instructor attachment screens and as the fallback when the front-end build is missing.
