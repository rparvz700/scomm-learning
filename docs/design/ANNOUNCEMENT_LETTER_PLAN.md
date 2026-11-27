# Announcement letter: field-level plan

Status: plan only, nothing built. Sizes: S ≈ 1 day, M ≈ 2–4 days.

## 1. The problem

The announcement page and the e-mail should read like a finished letter (greeting, introduction, event details, key discussion areas, important notes, call to action, closing). Today the letter is **assembled from fields that were made for something else**:

| Letter part | Where it comes from today | Weakness |
|---|---|---|
| "Dear All," | fixed text | cannot be changed per announcement or audience |
| Introduction | announcement `message`, then session `description` | two fields fighting for one paragraph; session description is shared by every batch |
| Speaker | trainer name + institute | no designation or bio line, only one speaker, trainer record is also a staff tool |
| Venue | session `location` | one text box for room, address and online link |
| Date and time | session days | fine, but there is no "Time zone / doors open / duration" wording |
| Key discussion areas | session `outline`, one point per line | free text parsed line by line; easy to get wrong; no reordering |
| Important notes | session `summary`, one point per line | the field is the session's "summary" (used after the session too), not a notes list |
| Nomination link | not available | the sample letter points people to an external form |
| Call to action / closing | fixed sentence with the cutoff | cannot be edited; no contact person or signature |
| Cover picture | first attached image | no way to choose which image is the cover |

Rule for the new design: **content that belongs to one announcement lives on the announcement; facts about the session (who, where, when) stay on the session**, so a second batch can be announced with a different letter without touching the first.

## 2. Target letter (what the page and the e-mail show)

1. **Title band**: session title, category and mode badges, cutoff, seats left, cover picture.
2. **Greeting**: "Dear All," (editable).
3. **Introduction**: one rich paragraph or two.
4. **Event details** (labelled list): Speaker(s) with designation, Venue, Date, Time, Mode, Seats, Nomination link, Contact.
5. **Key discussion areas**: bullet list.
6. **Important notes**: bullet list.
7. **Call to action**: highlighted line with the cutoff and the button.
8. **Closing and signature**: "Kindly submit your nominations by …", then "Regards, Learning & Development".
9. **Attachments**: images in the letter, documents as downloads.

## 3. Field changes

### 3.1 On the announcement (`session_announcements`): new

| Field | Type | Purpose |
|---|---|---|
| `greeting` | string(120), default "Dear All," | opening line |
| `intro` | text | the introduction (replaces using `message` + `description` together) |
| `key_areas` | JSON list of strings | bullets for "Key discussion areas" |
| `notes` | JSON list of strings | bullets for "Important notes" |
| `nomination_url` | string(500), nullable | external nomination or registration link; when set, the page shows it as a button next to "I'm interested" or instead of it (see decision 2) |
| `nomination_label` | string(80), nullable | button text, default "Nominate yourself" |
| `closing` | text, nullable | closing paragraph; default built from the cutoff when empty |
| `signature` | string(255), nullable | for example "Learning & Development, SComm"; defaults to the L&D department name |
| `contact_name`, `contact_email`, `contact_phone` | strings, nullable | who to ask |
| `cover_file_id` | foreign key to the announcement's files, nullable | chosen cover picture; default is the first image |
| `venue_note` | string(255), nullable | extra venue line (floor, entrance, parking) shown under the venue |
| `lang_bn` | JSON, nullable | Bangla versions of `greeting`, `intro`, `key_areas`, `notes`, `closing`, `signature` (see 3.4) |

`message` stays for backward compatibility and becomes the fallback for `intro`.

### 3.2 On the session (`training_sessions`): small, optional

| Field | Purpose |
|---|---|
| `join_link` (string, nullable) | online or hybrid joining link, kept apart from the physical `location`; shown as "Join link" only to people who are approved |
| `venue` rename or alias of `location` | no change needed; `location` is already the venue |

Everything else (title, focus, mode, days, trainer, seats) is already there.

### 3.3 On the trainer (`training_trainers`): small

| Field | Purpose |
|---|---|
| `designation` (string, nullable) | "Assistant Professor, Specialist, Cardiology" |
| `bio` (text, nullable) | two lines about the speaker, shown under the name on the letter |
| `photo` (media reference, nullable) | speaker photo on the letter |

The letter shows `name, designation, institute`. **Several speakers:** a pivot table `session_trainers` (session, trainer, order) replaces the single `trainer_id` for the letter only; the existing `trainer_id` stays as the main trainer for attendance and surveys. (M; see decision 3.)

### 3.4 Languages
Each text field gets an English and a Bangla version in `lang_bn`. The page and e-mail show the reader's language and fall back to English. In the form, a tab switch EN | বাংলা on the letter section.

## 4. The form (Announce tab), reorganised

Sections, top to bottom, each collapsible and with a live preview on the right on wide screens (stacked on small ones):

1. **Audience and timing** (as today): who, cutoff, opens at, seats.
2. **Letter**
   - Greeting (prefilled "Dear All,").
   - Introduction (multi-line, light formatting: bold, italics, links).
   - **Key discussion areas**: a list editor, one row per bullet, add, remove, drag to reorder, paste several lines at once to split them.
   - **Important notes**: the same list editor.
   - Nomination link and button label.
   - Closing paragraph (placeholder shows the default) and signature.
   - Contact person.
3. **Pictures and files**: upload; tick one picture as the **cover**; documents listed separately.
4. **Preview and publish**: "Preview as a reader", "Send me a test e-mail" (only when mail is on), Publish.

Prefill to save L&D time: when announcing a session for the first time, the form fills the introduction from the session description, the key areas from the session outline lines and the notes from the summary lines. L&D edit and save; from then on the announcement owns its text.

## 5. Where the letter is used

- **Announcement page** (people): rendered from the fields above; no line parsing, no guessing.
- **Card** (Home and Open sessions): intro excerpt (first 110 characters), cover, date, time, venue, speaker.
- **E-mail**: the same letter as plain, responsive HTML, with the cover picture inline and the attachments attached; button "Show my interest".
- **Portal notice**: one line with the title and the cutoff.
- **Interest list (L&D)**: unchanged.
- **Print / PDF** (later, S): "Download as PDF" of the letter.

## 6. Reuse and consistency

- **Copy from a previous announcement** (S): a dropdown "Start from the letter of …" for a later batch of the same training; copies every letter field, not the audience, dates or files.
- **Templates** (M, optional): named letter templates ("Health awareness", "Leadership workshop") with sensible default notes and closing.
- **Preview parity**: the preview, the page and the e-mail use one Blade partial, so they can never drift apart.

## 7. Data migration

1. Add the new columns (nullable, so nothing breaks).
2. For each existing announcement, fill `intro` from `message` (or the session description), `key_areas` from the session outline lines, `notes` from the summary lines. Leave `greeting`, `closing`, `signature` empty so defaults apply.
3. The page keeps reading the old fields as a fallback when a new field is empty, until L&D have edited the announcement.
4. No existing text is deleted; the session's own description, outline and summary stay as they are (they are still used on the session page).

## 8. Validation and safety

- Text fields are plain text with a small allow-list of formatting (bold, italic, link, line break) that is cleaned on save; links open in a new tab with `rel="noopener noreferrer"` and must be `http` or `https`.
- Lists: at most 20 items, 300 characters each; empty rows are dropped.
- `nomination_url` must be a valid web address; shown with the host name so people see where it leads.
- E-mail uses the same cleaned content; attachments limits as today.

## 9. Build order

1. **Fields and migration (S)**: the announcement columns, the backfill, model casts, fallbacks.
2. **Letter rendering (S)**: one shared partial for page, e-mail and preview using the new fields with the old ones as fallback.
3. **Form (M)**: the sections, list editors, cover choice, prefill from the session, validation.
4. **Trainer details (S)**: designation, bio and photo on the trainer form; the letter shows them.
5. **Bangla versions (S)**: the EN | বাংলা switch and fallbacks.
6. **Extras (M, optional)**: several speakers, copy from a previous letter, templates, PDF, join link.

Phases 1–3 give the full letter; 4–5 polish it; 6 is optional.

## 10. Decisions needed

1. **Where does letter text live?** On the announcement (recommended, so each batch has its own letter) or keep using the session's description, outline and summary?
2. **Nomination link:** should "I'm interested" stay as the main action and the link be a second button, or does the external link replace it (people nominate on the other form and L&D add them)?
3. **Several speakers:** needed now (adds the pivot table), or one speaker per session is enough?
4. **Rich text:** plain text with line breaks only, or light formatting (bold, links) in the introduction?
5. **Bangla letters:** write both languages for every announcement, or English only with Bangla optional?
6. **Signature and contact:** one fixed L&D signature for everyone, or editable per announcement?
7. **Join link for online sessions:** show it on the public announcement, or only to approved people (recommended)?
