# Motion plan: an immersive feel across the portal

Status: plan only, nothing built. Sizes: S ≈ 1 day, M ≈ 2–3 days.

## Where we are

- Motion exists only on **Home** (`hm-*` keyframes in `resources/css/summit.css`, `x-reveal` and count-up in `resources/js/summit/home.js`).
- Elsewhere: about 18 ad-hoc `transition-colors` uses. No shared timing, no page transitions, no scroll effects on other pages.
- `prefers-reduced-motion` is already honoured globally (one rule near line 110). Every new effect keeps that guarantee.

## Principles (so it feels immersive, not busy)

1. **One motion language.** Three durations (fast 150 ms, base 250 ms, slow 500 ms) and two easings (standard, and the "decelerate" curve Home already uses). Defined once as CSS variables, so the whole feel can be tuned in one place.
2. **Only animate `transform` and `opacity`** (plus colours). Never width, height, top or left. This keeps it smooth on the older office PCs.
3. **Motion means something**: hover says "clickable", press says "got it", reveal says "new content", route change says "moved here".
4. **Reduced motion and low-power**: respect the OS setting, add a Profile switch "Reduce animations", and skip the heavy effects on small screens.
5. **Dark and light, English and Bangla (RTL-safe)**: slide directions use logical values so nothing breaks in either language.

## Decisions so far

- **Intensity: the middle.** Professional layout and timing with a little personality: lifts of about 4 px (not 10), a gentle spring on press and pop-ins (one soft overshoot, no bouncing), confetti kept short (about 1.5 s) and only for real milestones. Default durations: 150 / 250 / 500 ms.
- **Page loader (new):** see phase 4a.
- **Blurred pop-up backdrops (new):** see phase 4b.

## Phases

### 1. Foundation (S)
- Motion tokens in the Tailwind theme (`--dur-*`, `--ease-*`) and a small set of utility classes: `motion-lift`, `motion-press`, `motion-fade-in`, `motion-pop`.
- A single `data-motion="off"` switch on `<html>` that the profile setting and the OS preference both drive.
- A short "motion rules" page in the UI kit (`/ui`) showing each effect, used as the visual test.

### 2. Hover and press: the whole UI (M)
- **Buttons:** slight lift and glow on hover, press-down (scale .97) on click, a soft ripple from the click point on primary buttons.
- **Cards** (courses, paths, sessions, news): lift with a deeper shadow, image zoom inside the frame (clipped), title underline slides in.
- **Links and menu items:** underline grows from the start edge; header items get a sliding active indicator.
- **Icons:** small nudges (arrows slide, bell rings once, star pops) on hover or focus.
- **Form fields:** label floats or highlights, focus ring animates in, validation shake (once) on error.
- **Tables and lists:** row highlight eases in; row actions fade in.
- Touch devices: no hover effects, only the press feedback.

### 3. Scroll (M)
- Extend `x-reveal` from Home to every list and grid with a **stagger** (items appear 60 ms apart, capped at 8).
- Sticky header: gentle shrink and shadow after scrolling a few pixels; hides on scroll down and returns on scroll up on mobile.
- A thin **reading and course progress bar** at the top of long pages and lessons.
- Gentle **parallax** on hero and banner imagery (transform only, off on mobile).
- "Back to top" button that fades in after one screen.
- Count-up numbers and progress rings (already on Home) reused on My learning, team and report pages.

### 4. Page and component transitions (M)
- **Page transitions** with the browser's View Transitions API (cross-fade, and shared-element morph for a course card into the course page where supported). Browsers without support simply navigate as today, so nothing breaks.
- Livewire/Alpine pieces: `x-transition` on dropdowns, menus, tabs, accordions and modals (scale and fade, origin at the trigger), toasts slide in and out, skeleton placeholders shimmer while data loads (replaces blank gaps).
- Tabs: content cross-fades and the active underline slides between tabs.
- Dialogs, including the new sign-in pop-ups: backdrop fades, panel rises.

### 4a. Page-change loader (S, new)
- **Top progress bar** (thin, brand blue) that starts the moment a link or form is used, creeps forward while the next page loads, and completes on arrival. It is the default and covers every navigation, including Livewire updates.
- **Full-screen loader only when the wait is long:** if a page takes more than about 400 ms, the content dims slightly and a small branded loader (the logo mark with a soft pulsing ring, plus an accessible "Loading" label) fades in. Fast pages never flash a loader.
- **Arrival:** the new page fades in and rises a few pixels, so the change feels continuous. With View Transitions support this is the cross-fade; without it, the same fade runs on load.
- **Buttons:** a submit button shows an inline spinner and is disabled while its form is sent, which also stops double clicks.
- **Rules:** never shown for downloads, links opening in a new tab, in-page anchors or the SQuiz link; a 10 s safety timeout removes it if the navigation fails; screen readers get a polite "Loading page" and focus moves to the main heading on arrival; with reduced motion it becomes a static bar with no movement.
- **Where:** one small script in the layout (listens to link clicks, form submits and `pageshow`), one loader partial, and a back/forward-cache fix so the loader never stays stuck when someone returns with the Back button.

### 4b. Blurred backdrops for pop-ups and modals (S, new)
- All dialogs share one backdrop style: dark navy tint plus `backdrop-filter: blur(6px)` (about 3 px on small screens for speed), fading in over 250 ms while the panel scales up from 96% to 100%.
- Covers the shared modal component, the new sign-in pop-ups (check-in and pending), confirmation dialogs, the profile and media pickers, and the mobile menu.
- The page behind is also slightly dimmed and cannot scroll (already done by the focus trap).
- **Fallbacks:** browsers or low-power modes without `backdrop-filter` get a slightly darker plain tint, so text is always readable; reduced motion shows the blur instantly without the scale.
- **Accessibility:** contrast of the panel is unchanged (blur applies only behind it); focus stays trapped and Esc still closes.

### 5. Delight moments (S)
Used sparingly, each at most once per event:
- Course or path completion: confetti burst and a badge pop (extends the achievements module).
- New badge or level: ring fill and shine.
- Check-in success: a check mark draws itself.
- Streak and points counters tick up.
- Enrol button: morphs to "Enrolled ✓".

### 6. Quality gate (S)
- Performance budget: no layout shift from motion (CLS 0), animations at 60 fps in the browser performance panel on a throttled CPU, JS added under 5 KB.
- Tests: assert the reduced-motion rule and the profile switch exist; a smoke test that pages still render with `data-motion="off"`.
- Accessibility: nothing flashes more than 3 times a second, focus is never lost during transitions, motion never hides content from screen readers.
- Manual browser pass in light and dark, English and Bangla, desktop and mobile.

## Suggested order

1 → 4b (blurred backdrops) → 4a (page loader) → 2 → rest of 4 → 3 → 5 → 6. The backdrops and loader are small and change how the whole system feels straight away. The first two phases give most of the "alive" feeling for the least risk, and can ship on their own.

## Cost and risk

- Mostly CSS plus a few small Alpine directives; no new libraries needed. Optional: a ~10 KB confetti helper for phase 5.
- Risk: motion fatigue and slow devices. Mitigation: the three-duration rule, the Profile switch, and the 60 fps check.
- Every change needs `npm run build`, which is not available in the Claude shell, so builds are run on your side.

## Decisions needed from you

Answered: intensity (middle), page loader (yes), blurred backdrops (yes). Still open, with the plan's default if you do not mind:

1. **Page transitions:** cross-fade between pages in current Chrome and Edge, plain fade-in elsewhere (default: yes).
2. **Confetti and badge celebrations:** short and only for milestones (default: yes).
3. **Parallax and a header that hides on scroll down:** default skip parallax, keep the shrinking header, hide-on-scroll on mobile only.
4. **Profile "Reduce animations" switch:** default yes.
5. **Loader look:** the logo mark with a pulsing ring (default), or a plain spinner.
