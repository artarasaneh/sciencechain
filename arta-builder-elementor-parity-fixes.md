# ARTA BUILDER — ELEMENTOR-PARITY CORRECTION PLAN (Master Prompt)

## HOW TO USE THIS FILE
Run this with Claude Code **one phase at a time**. Do NOT implement multiple phases in a single session. After each phase: run the Playwright suite, report results, STOP, and wait for confirmation before the next phase.

---

## CONTEXT

You are working on **Arta Builder** (internally sometimes labeled "آرت منتور"), an Elementor-inspired page builder for **ArtaCMS** (custom Laravel 11 CMS).

Stack (hard constraints):
- Laravel 11 + Blade
- Alpine.js 3.x (NO React, NO Vue, NO Livewire, NO Inertia)
- SortableJS 1.15, interact.js 1.10
- Tailwind CSS
- MySQL with JSON config columns
- Vite — **all JS/CSS changes go into Vite source files, never into `public/js/` or `public/css/` directly**

A field-test comparison against Elementor (WordPress) produced a list of UX/functional defects. This document specifies the corrections. Elementor's actual implementation details are cited where relevant so you replicate proven behavior, not guesses.

---

## GROUND RULES (READ BEFORE ANY CODE)

1. **AUDIT FIRST.** Phase 0 is read-only. Do not write a single line of code until the audit report is produced and the file map is confirmed.
2. **Scope discipline.** Implement ONLY the phase you were asked to run. Anything not listed in that phase is out of scope — including "obvious improvements" you notice along the way. If you believe something extra is necessary, STOP and ask; do not implement it.
3. **No core-file drift.** Changes stay inside the page-builder module's own files. Do not modify ArtaCMS core routes, core layouts, auth screens, or other modules. (Past incident: unauthorized edits to `routes/web.php` — do not repeat this pattern.)
4. **RTL first.** The builder UI is Persian/RTL. Every UI change must be verified in RTL. Directional icons must flip correctly (see Icon System section).
5. **i18n.** All user-visible strings go through the translation layer. No hardcoded Persian or English strings in templates/JS. Persian UI shows Persian values; English UI shows English values (this is currently violated — see Phase 6.3).
6. **Undo/redo safety.** Any operation that mutates the element tree (duplicate, paste, delete, paste-style, preset apply) must be routed through the existing history/command system if one exists. The audit must determine whether one exists; if it does not, flag it — do NOT silently build one.

---

## ICON SYSTEM — FONT AWESOME (applies to ALL phases)

Decision: the builder UI uses **Font Awesome 6 Free (solid + regular)**, replacing all text-buttons where an icon is the established convention in page builders.

Rules:
- **Self-host** FA6 Free via npm (`@fortawesome/fontawesome-free`) bundled through Vite. Do NOT use the FA Kit CDN or any external CDN (target users are in Iran; external CDNs are unreliable/blocked there).
- Load only the `solid` and `regular` styles; do not ship the brands stylesheet in the builder.
- Every icon-only button MUST have: a `title`/tooltip (translated) and an `aria-label`. Icon `<i>` elements get `aria-hidden="true"`. (Elementor does exactly this: icon + `data-tooltip` + screen-reader text.)
- RTL: directional icons (arrows, chevrons, indent) must be mirrored in RTL, either via `[dir=rtl] .icon-flip { transform: scaleX(-1); }` utility or by choosing the RTL-correct icon.

Icon mapping to implement (extend as needed, but stay in FA6 Free):

| Function | FA6 class |
|---|---|
| Edit / pencil | `fa-solid fa-pen` |
| Duplicate | `fa-regular fa-clone` |
| Copy | `fa-regular fa-copy` |
| Paste | `fa-regular fa-paste` |
| Paste style | `fa-solid fa-brush` |
| Reset style | `fa-solid fa-eraser` |
| Delete | `fa-regular fa-trash-can` |
| Container settings handle | `fa-solid fa-up-down-left-right` (or `fa-solid fa-gear`) |
| Link/lock dimensions | `fa-solid fa-link` |
| Unlink dimensions | `fa-solid fa-link-slash` |
| Desktop | `fa-solid fa-desktop` |
| Tablet | `fa-solid fa-tablet-screen-button` |
| Mobile | `fa-solid fa-mobile-screen-button` |
| Background: classic | `fa-solid fa-paint-roller` |
| Background: gradient | `fa-solid fa-barcode` (rotated) or custom SVG; if neither reads clearly, use `fa-solid fa-sliders` |
| Background: image | `fa-regular fa-image` |
| Background: video | `fa-solid fa-video` |
| Direction: row | `fa-solid fa-arrow-right` (mirrored in RTL) |
| Direction: column | `fa-solid fa-arrow-down` |
| Direction: row-reverse | `fa-solid fa-arrow-left` (mirrored in RTL) |
| Direction: column-reverse | `fa-solid fa-arrow-up` |
| Justify/align options | use FA align icons: `fa-solid fa-align-left/center/right`, `fa-objects-column` not available in Free — where Free has no suitable glyph, use a small inline SVG in the same visual style; do NOT pull FA Pro |
| Flip horizontal | `fa-solid fa-left-right` |
| Flip vertical | `fa-solid fa-up-down` |
| Dynamic tags menu | `fa-solid fa-database` or `fa-solid fa-bars` |
| Close (popups/menus) | `fa-solid fa-xmark` |
| Back | `fa-solid fa-chevron-right` in RTL / `fa-chevron-left` in LTR |

---

## PHASE 0 — READ-ONLY AUDIT (mandatory, no code changes)

Produce `BUILDER-AUDIT.md` at the builder module root answering:

1. File map: where do these live — canvas rendering, container element model, element settings panel (tabs: layout/style/advanced), context menu, preset/structure picker, responsive/device switcher, dimensions (padding/margin) control, copy/paste + clipboard storage, shape divider, background controls, particles feature, transform feature, custom attributes feature.
2. State architecture: how is the element tree stored (Alpine store? plain JS object? JSON column format)? How are settings per-device stored, if at all?
3. Is there an existing command/history (undo) system? Yes/no + where.
4. How are icons currently rendered (text? inline SVG? some icon font)?
5. How is the preview canvas rendered (iframe? same-document div)? This determines how Phase 5 (responsive resize) is implemented.
6. Current default values injected on container creation (confirm the reported hardcoded padding 40 / gap 20 and where they come from).
7. Confirm each defect in Phases 1–7 exists as described; mark any that do not reproduce.

STOP after the audit. Do not proceed without confirmation.

---

## PHASE 1 — CONTAINER CREATION FLOW & STRUCTURE PICKER

**Defect:** Clicking "Container" opens an inline chooser; multiple choosers can be open simultaneously; there is no close/back; abandoned "orphan" choosers accumulate on the canvas. The preset list is also too small (few box layouts).

**Required behavior (mirror Elementor's `tmpl-elementor-add-section` flow):**

1.1 The chooser is a **single-instance overlay panel** anchored to the insertion point. Opening a new one closes any existing one. It must be dismissible three ways: an explicit close button (`fa-xmark`, top corner), pressing `Escape`, and clicking anywhere outside it. A dismissed chooser leaves NO artifact in the element tree — nothing is created until a preset is chosen.
   - Note: Elementor implements this as an inline canvas area with Close and Back buttons and a single active instance — not a modal dialog that locks the whole editor. Replicate that: single instance + always dismissible. Do NOT hard-block the rest of the editor.

1.2 Two-step flow, same as Elementor:
   - Step A: a large [+] button → Step B: "کدام ساختار را می‌خواهید؟" preset grid. Include a Back button to return to Step A.

1.3 Preset set — implement exactly Elementor's 12 flexbox structures (these are the IDs from Elementor's `presetsFactory.getContainerPresets()`):
   `c100, r100, 50-50, 33-66, 25-25-25-25, 25-50-25, 50-50-50-50, 50-50-100, c100-c50-50, 33-33-33-33-33-33, 33-33-33-33-66, 66-33-33-66`
   Render each as a small SVG thumbnail (gray `#D5DADE` blocks on transparent, like Elementor's). Selecting a preset creates the parent container with child containers at those flex-basis percentages, **with `flex-grow: 1` on children** (this matters for Phase 3.6 delete behavior).

1.4 Each child container created from a preset must get width as a percentage of the parent per the preset ID (e.g. `33-66` → two children at 33%/66%).

**Out of scope for Phase 1:** grid presets (log as future work), template library button, drag-widget-here drop zone changes.

---

## PHASE 2 — CANVAS VISUALS: COLORS, LABELS, CURSOR, SETTINGS HANDLE

2.1 **Outline colors.** Current state: every container gets the same saturated blue border — visually aggressive and hierarchy-blind. New rule:
   - Top-level (mother) container outline: `#2084ff`, 1px, only on hover/selected (not permanently).
   - Nested containers / inner boxes: neutral gray (`#9DA5AE` dashed at rest for empty containers, solid on hover), exactly the Elementor pattern of a distinct parent color vs. gray children.
   - Non-selected, non-hovered containers show at most a faint dashed hint, not a solid colored border.

2.2 **Element name label.** The label currently rendered at the top-right of every box ("کانتینر") must not be permanently visible. Show the element-type label only on hover/selection, inside the handle chip (see 2.3). If custom naming is not supported yet, the label shows the localized element type; do not show raw internal keys.

2.3 **Settings handle (the "square").** Implement Elementor's container handle: a small chip at the top-center/top-corner of the container that appears on hover/selection. Clicking it selects the element and opens its settings panel; it is also the drag handle. Rules copied from the report + Elementor behavior:
   - NOT shown on the top-level (mother) container.
   - Shown on every container/element nested inside the mother container.
   - Icon: FA (`fa-solid fa-up-down-left-right` for drag area + the element opens settings on click). Tooltip: "ویرایش {element}".

2.4 **Cursor semantics.** `cursor: pointer` only on genuinely clickable affordances (handle, buttons). Hovering the empty area to the side of the label must NOT show a hand cursor. Draggable handle uses `cursor: move`.

---

## PHASE 3 — RIGHT-CLICK CONTEXT MENU (behavioral rewrite)

Reference: Elementor's context menu groups — `general` (Edit, Duplicate ⌘/Ctrl+D), `clipboard` (Copy ⌘/Ctrl+C, Paste ⌘/Ctrl+V, Paste Style ⌘/Ctrl+⇧+V, Reset Style), `delete`. Items expose `isEnabled()` predicates; disabled items are grayed, not hidden.

3.1 **Dismissal (critical).** The menu currently cannot be closed at all. It must close on: any left-click anywhere (canvas, panel, another element), `Escape`, opening another context menu, and scrolling the canvas. This is a hard requirement.

3.2 **Paste vs Duplicate.** Currently "چسباندن" (Paste) behaves identically to "تکثیر" (Duplicate). Fix:
   - Copy writes the serialized element to a builder clipboard (localStorage or Alpine store — match Elementor: `elementorCommon.storage.get('clipboard')` persisted in localStorage so it survives across pages).
   - Paste is **enabled only when clipboard content exists and is valid for the target** (Elementor: `isPasteEnabled(container)`); otherwise grayed out.
   - Paste inserts the clipboard element into the right-clicked container; Duplicate clones the right-clicked element in place. Two different code paths.

3.3 **Paste Style — new item.** After any style change on a container, Copy on it makes "چسباندن استایل" available on other elements. Implement Elementor's diff approach: transfer ONLY style-classified settings (background, border, padding/margin, shadow, etc.), never content/layout structure; skip values equal to the target's current value; route through the settings-update command so it is undoable.

3.4 **Duplicate must respect flex direction.** Currently duplication follows the layout chosen at creation time and ignores the container's current `جهت` (direction) setting. Fix: duplicating a child inside a container inserts the clone as the next flex item, so with `direction: row` three duplicates sit side-by-side horizontally; with `column` they stack. No special-case logic tied to the original preset.

3.5 **Duplicate alignment.** Duplicated containers currently render vertically misaligned relative to the source. The clone must inherit identical size/alignment settings and sit flush on the same axis. If misalignment comes from injected default margins on creation (see Phase 4), fix the root cause, not a visual patch.

3.6 **Delete → space redistribution.** Deleting one of N children must let the remaining children fill 100% of the parent. Implementation: children created from presets use percentage `flex-basis` + `flex-grow: 1` (Phase 1.3), so the browser redistributes automatically. If the audit finds children get fixed widths instead, migrate preset creation to flex-basis+grow. Do NOT write a manual "recalculate all percentages" engine unless flex cannot express the stored data model.

3.7 **"افزودن ستون" (Add Column).** Reported as incomprehensible and broken. Decision: REMOVE it from the context menu. Adding a child container is done via the in-canvas [+] / preset flow and drag-drop. If removal breaks a documented workflow found in the audit, stop and report instead of removing.

3.8 Menu item icons: use the FA mapping table. Show shortcut hints (Ctrl+D / Ctrl+C / Ctrl+V / Ctrl+Shift+V) right-aligned (left-aligned in RTL) like Elementor.

---

## PHASE 4 — DIMENSIONS CONTROL: DEFAULTS + LINKED VALUES

4.1 **No hardcoded numeric defaults.** Containers currently show padding 40 / gap 20 as real values. Correct model (Elementor's `Control_Dimensions`): stored value defaults to **empty** for top/right/bottom/left; sensible defaults live in CSS and appear as input **placeholders**, not values. The user sees empty fields with gray placeholder numbers; only explicit input writes a value.

4.2 **Link/unlink button.** Add Elementor's linked-values toggle to every 4-side dimensions control (padding, margin, border-radius, border-width):
   - Default `isLinked: true`.
   - Linked state icon `fa-link`, unlinked `fa-link-slash`, with tooltip "اتصال/جدا کردن مقادیر".
   - When linked, typing in any side mirrors to all four sides live.
   - Persist `isLinked` per control in the element's settings JSON (Elementor stores it alongside top/right/bottom/left).

4.3 Unit selector (px/%/em/rem) if present must sit above the four inputs; changing unit does not silently convert values.

---

## PHASE 5 — RESPONSIVE EDITING (currently non-functional)

Current state: desktop/tablet/mobile buttons exist but do nothing. Reference: Elementor's responsive bar (`tmpl-elementor-templates-responsive-bar`).

5.1 **Device switcher actually switches.** Selecting tablet/mobile resizes the preview canvas to that breakpoint's width (Elementor defaults: tablet ≤ 1024px, mobile ≤ 767px; make these constants configurable in one place). Desktop restores full width. Implementation depends on the Phase 0 finding (iframe vs div): iframe → set iframe width; div canvas → constrain a wrapper width and center it.

5.2 **Top responsive bar**, visible when in a non-desktop mode (or toggled): device icons (FA desktop/tablet/mobile) as a radio group, W/H numeric inputs reflecting current preview size, and a close button. Zoom % control is optional — skip unless trivial.

5.3 **Per-device controls.** Responsive-capable controls (dimensions, direction, alignment, typography sizes at minimum) get a small device indicator icon next to their label; clicking it cycles/edits per active device (Elementor's pattern: monitor icon next to the control opens the same device list). Storage: settings JSON gains per-device keys, e.g. `padding`, `padding_tablet`, `padding_mobile`. Cascade rule = Elementor's: desktop value applies to all breakpoints unless overridden downward.
   - If the audit shows the settings schema cannot hold per-device values without a migration, implement the schema change as its own confirmed sub-step BEFORE the UI.

5.4 Frontend rendering must output the media queries for tablet/mobile overrides. Verify with a Playwright test that sets a mobile-only padding and asserts the generated CSS contains it inside the correct `@media`.

---

## PHASE 6 — STYLE TAB FIXES (container → ویرایش → استایل)

6.1 **Background type buttons → icons.** Replace the text buttons کلاسیک / گرادیانت / تصویر / ویدئو with FA icon buttons (mapping table) + tooltip on hover showing the label. Same interaction as today, only presentation changes.

6.2 **Background overlay ("روکش پس زمینه") default.** The overlay/background color currently defaults to white, which destroys dark themes. New rule: default background and overlay are **transparent / unset** — the container inherits the page/theme background. A color is applied only when the designer explicitly picks one. Audit any place injecting `#fff` as a default and remove it.

6.3 **Border type i18n.** The نوع حاشیه dropdown shows raw English CSS values (solid, dashed, …) in the Persian UI. Localize option labels through the translation layer while keeping CSS values as the stored value. (solid → توپر, dashed → خط‌چین, dotted → نقطه‌چین, double → دوخطی, groove/ridge as appropriate.)

6.4 **Border rendering bug.** Applying a border to a container produces visually broken output (per screenshots: border painted incorrectly relative to the box). Audit-fix: the border must apply to the container element itself with correct `box-sizing: border-box`, all four sides per the dimensions control, radius applied consistently. Add a Playwright/DOM assertion: set border 3px solid red on a container → computed style on the container node matches.

6.5 **Shape divider ("جدا کننده") — three defects:**
   a. Top/bottom are swapped: enabling "بالا" renders the shape at the bottom. Fix the mapping.
   b. **Selection cannot be cleared** (flagged as the biggest problem): choosing a shape locks it forever. Every choice control here becomes toggleable — clicking the selected item deselects it — AND add an explicit "هیچکدام/None" option as the first choice. Apply this toggle-to-deselect rule to any other single-select graphical pickers found in the audit.
   c. Add more shape variants where cheap (SVG-based). Optional; do not let it delay a+b.

6.6 **"طرح کیت" section.** Reported incomplete/incoherent — a color control appears under "کشش پس زمینه کانتینر" (background stretch) where it doesn't belong. Audit this section, move the color control to where it semantically belongs (background), and remove or complete the orphaned kit options. If "kit" has no implemented backend, hide the section rather than shipping a dead UI.

6.7 **Duplicate spacing control.** "فضابندی" exists both in Style tab and as "طرح بندی پیشرفته" in Advanced. Keep ONE. Rule: gaps between children belong to the **Layout** tab (Elementor puts container gap in Layout); padding/margin belong to Advanced. Remove the redundant instance in Style. If removal orphans stored data keys, keep reading old keys for backward compatibility.

---

## PHASE 7 — ADVANCED TAB (container → ویرایش → پیشرفته)

7.1 **"طرح بندی پیشرفته" visual overhaul.** Current controls are oversized, misaligned, and clumsy vs. Elementor's compact panel. Apply a consistent compact scale: control labels ~12px, inputs ~28px height, consistent 8px vertical rhythm, dimensions controls using the Phase 4 component (4 inputs + link button in one row). No functional change — purely bringing the panel to Elementor's density and alignment.

7.2 **"تبدیل" (Transform) section.** Two fixes:
   a. Adopt Elementor's closed-by-default pattern: each transform property row (rotate, offset, scale, flip…) shows label + a pencil icon (`fa-pen`); controls expand only when the pencil is clicked. Nothing is permanently expanded.
   b. Flip horizontal / flip vertical currently have NO visible button at all. Add toggle buttons (`fa-left-right`, `fa-up-down`) that apply `scaleX(-1)` / `scaleY(-1)`, toggleable off.

7.3 **"ویژگی های دلخواه" (Custom Attributes).** Replace whatever exists with a proper textarea box accepting one `key|value` per line (Elementor's convention), rendered onto the container element. Add a dynamic-tags trigger icon at the field's top corner (FA icon per mapping) IF a dynamic-tags system exists per the audit; if none exists, add only the textarea and log dynamic tags as future work — do NOT build a dynamic tag engine inside this phase.

7.4 **"ذرات پس زمینه" (Background particles):**
   a. **Scope bug:** particles currently apply to the whole page. They must render inside, and be clipped to, the selected container only (`position:absolute; inset:0; overflow:hidden` layer inside that container).
   b. Add missing controls: color **opacity/transparency** and particle **size** (min–max or single slider), alongside the existing density/speed/color.
   c. Add a shape dropdown (circle default; bubble, star, …) as a select — implement whichever shapes the particles library in use already supports; do not swap the library.

---

## OUT OF SCOPE — DO NOT TOUCH (all phases)

- Login/registration screens and the password "eye" icon (that is an ArtaCMS auth issue, tracked separately — NOT a builder task).
- ArtaCMS core routes, middleware, auth, other modules (Shop, MultiVendor, Aggregator).
- Grid container presets (future work).
- Dynamic tags engine (unless it already exists — see 7.3).
- Any refactor of the element data model beyond what Phase 5.3 explicitly requires.
- Template library / kit import.
- Renaming elements by users (custom labels) — future work; Phase 2.2 only fixes visibility.

## VERIFICATION (every phase)

- Extend the existing flat, serial Playwright suite with DOM-structure assertions for each fix in the phase (not just HTTP 200s).
- Regression: full suite must stay green.
- Manual checklist per phase in the report: RTL check, keyboard `Escape` behavior where relevant, undo works for every mutating action touched.
- Update `PROGRESS.md` after each phase with: what changed, files touched, tests added, anything deferred.
