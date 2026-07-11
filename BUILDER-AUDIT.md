# Audit: Arta Builder ("آرت منتور" / ArtMentor") — Phase 0 Read-Only Audit

**Date:** 2026-07-07
**Scope:** Read-only audit against `arta-builder-elementor-parity-fixes.md`. No application files were modified — only this report was created.

---

## 0. BLOCKING — There are TWO parallel, unrelated builders. Only one matches the plan's stack, and it is NOT the one first flagged.

The orchestrating session's initial finding was correct as far as it went, but incomplete: it looked at `resources/views/admin/pages/builder.blade.php` and concluded the builder is Vue 3 + Pinia. That view exists and is exactly what was described — but **it is dead-end code that no part of the admin UI links to.** There is a second, completely separate builder that **is** the one Elementor-parity plan assumes, and it **is** the one admins actually reach.

### Builder A — Vue 3 + Pinia (`admin.pages.builder`) — orphaned, unlinked

- Route: `routes/web.php:121-122` — `Route::get('pages/{page}/builder', fn ($page) => view('admin.pages.builder', ...))->name('pages.builder')`.
- View: `resources/views/admin/pages/builder.blade.php:8` — `@vite(['resources/css/app.css', 'resources/js/builder/main.js'])`.
- `resources/js/builder/main.js:1-12` — `createApp(App, ...)` from `vue`, `createPinia()` from `pinia`. Confirmed 100% Vue/Pinia — grepped the whole `resources/js/builder/` tree for `Alpine`, `x-data`, `interact` and got zero hits.
- Data model: `page → hasMany sections (PageSection) → hasMany elements (PageElement)` (flat, non-nested; only `text/image/button/grid` element types — `resources/js/builder/components/BuilderSidebar.vue:32-37`). No container/flex tree, no context menu, no copy/paste, no undo, no shape dividers, no particles, no transform, no custom-attributes UI anywhere in this app.
- **Critically: no admin view links to `route('pages.builder', ...)`.** Grepped every Blade file for `pages.builder` / `builder.edit` — only `resources/views/admin/pages/index.blade.php:80` has an edit-icon link, and it points to `route('builder.edit', $page)` (Builder B, below), **not** `route('pages.builder', $page)`. The Vue route is only reachable by typing the URL manually.
- Git history confirms it's older, stalled work: last touch is `4f44fda feat(page-builder): Step 11 — App.vue entry point + Vite config` (early June); no commits since.

### Builder B — Alpine.js + SortableJS + interact.js + tsParticles ("ArtMentor") — the real, actively-developed, admin-linked editor

- Route: `routes/web.php:185-186` — `Route::prefix('builder')->name('builder.')->get('/{page}', [PageBuilderController::class, 'edit'])->name('edit')` → `app/Http/Controllers/PageBuilderController.php:15-18` → `view('builder.index', ...)`.
- **This is the link admins actually click.** `resources/views/admin/pages/index.blade.php:80-86`, tooltip literally says `title="ArtMentor"`.
- View: `resources/views/builder/index.blade.php` (2436 lines). Line 358: `<div x-data="pageBuilder(...)" x-init="init()">` — genuine Alpine.js component.
- Scripts loaded (lines 7-12): `resources/js/app.js` via Vite (registers `window.Alpine`, `window.Sortable` — `resources/js/app.js:1-9`), then **three raw `<script src="https://cdn.jsdelivr.net/...">` CDN tags**: SortableJS 1.15.2, interact.js 1.10.27, tsParticles 2 — plus `public/js/builder.js` and `public/css/builder-animations.css` loaded via plain `asset()`, not `@vite()`.
- `public/js/builder.js` (1581 lines) contains the entire `pageBuilder()` Alpine factory function — hand-authored, non-minified, plain-text JS. It is **not a Vite build artifact**: it is not in `vite.config.js`'s `input` array (`vite.config.js:9-14` only lists `app.css`, `frontend.css`, `app.js`, `builder/main.js`), and no source file elsewhere in `resources/js/` defines `function pageBuilder`. It is committed directly under `public/js/`.
- Data model: `Page::config` (JSON column, `casts()` in `app/Models/Page.php:38`) holding a recursive `containers[]` tree — exactly the container/flex model the plan assumes. Saved via `POST /api/builder/{page}/save` → `PageBuilderController::save()` (`app/Http/Controllers/PageBuilderController.php:39-49`).
- Public render path: `resources/views/builder/render.blade.php` (705 lines) + `resources/views/builder/partials/container-node.blade.php` (239 lines, recursive `@include`) render the same `containers[]` JSON server-side for the live page — this is confirmed to be a **separate, purely server-side rendering path** consumed only by `PageBuilderController::render()` (`app/Http/Controllers/PageBuilderController.php:23-34`), not something the Vue editor touches. There is no connection between Builder A's `sections`/`elements` tables and Builder B's `containers` JSON — they are two independent data models sharing only the `pages` table.

### What this means for the plan

1. **The plan's stack assumption (Alpine.js 3.x + SortableJS + interact.js, "NO React/Vue/Livewire/Inertia") is correct for the builder that matters (Builder B / "ArtMentor").** The Vue/Pinia app (Builder A) is orphaned dead code that isn't part of the user-facing product today. Recommend confirming with the user whether Builder A should be deleted/archived — as it stands it's unreachable, half-finished (no container model, no phases 1-7 features at all), and will keep confusing future audits if left in place.
2. **But Builder B itself already violates two of the plan's own Ground Rules**, independent of the Alpine-vs-Vue question:
   - *"Vite — all JS/CSS changes go into Vite source files, never into `public/js/` or `public/css/` directly."* `public/js/builder.js` (1581 lines, the entire editor logic) and `public/css/builder-animations.css` are committed straight into `public/` and loaded with plain `<script src="{{ asset(...) }}">`, completely outside the Vite pipeline.
   - *"Self-host FA6 Free via npm... Do NOT use the FA Kit CDN or any external CDN (target users are in Iran; external CDNs are unreliable/blocked there)."* SortableJS, interact.js, and tsParticles are all loaded from `cdn.jsdelivr.net` in `resources/views/builder/index.blade.php:8,9,12` today — the exact CDN-reliability problem the plan explicitly warns about for the icon system already exists for three other libraries.
   - `package.json` does list `sortablejs: ^1.15.7` as an npm dependency, but it is **not** what Builder B actually uses at runtime (it loads the CDN copy instead) — `window.Sortable` from `resources/js/app.js` is a second, npm-based copy used elsewhere in the admin panel, not by the builder page.
3. Recommend Phase 1+ work also includes: (a) migrating `public/js/builder.js` + `public/css/builder-animations.css` into a proper Vite entry (e.g. `resources/js/builder-legacy/` or similar) and (b) replacing the three CDN `<script>` tags with npm-installed, Vite-bundled equivalents (`sortablejs` already in `package.json`; `interactjs` and `tsparticles` are not yet dependencies and would need adding). This is implied by the plan's own ground rules but not explicitly called out as a phase — **this is the orchestrating session's call**, not mine, but it blocks "no core-file drift" / Vite-only compliance for any phase that touches these files.

**Everything below (Phase 0 answers and Phase 1-7 defect confirmation) is checked against Builder B (`resources/views/builder/index.blade.php` + `public/js/builder.js` + `resources/views/builder/partials/container-node.blade.php`), since that is the actual "ArtMentor" editor.**

---

## 1. Phase 0 — the 7 required answers

### Q1. File map

| Feature | File(s) | Notes |
|---|---|---|
| Canvas rendering | `resources/views/builder/index.blade.php:380-418` (`#pb-canvas-wrap` / `#pb-canvas`), recursion via `resources/views/builder/partials/container-node.blade.php` | Same-document `<div>`, not an iframe (see Q5) |
| Container element model | `public/js/builder.js:427-556` (`defaultContainer()`), tree stored in `config.containers[]` | Recursive `children[]`; grid variant via `defaultGrid()` at `:558` |
| Element settings panel (tabs) | `resources/views/builder/index.blade.php:484-489` (`layout` / `style` / `advanced` tab buttons), bodies at `:494` (layout, widgets), `:855` (layout, containers), `:1184` (style), `:1819` (advanced) | Exactly 3 tabs, matching the plan's expectation |
| Context menu | `resources/views/builder/index.blade.php:2363-2411` (markup), `public/js/builder.js:288-420` (`openContextMenu`, `ctx*` handlers) | See Phase 3 findings — mostly already correct |
| Preset/structure picker | `resources/views/builder/partials/container-node.blade.php:98-124` (markup), `public/js/builder.js:1478-1512` (`applyStructurePreset`) | Only 6 presets, not 12 — see Phase 1 |
| Responsive/device switcher | Per-control: `resources/views/builder/index.blade.php:914-916` (repeated ~5x) bound to `activeBreakpoint`; global canvas-resize switcher: **NOT FOUND** | See Phase 5 — per-field switching exists, canvas visual resize does not |
| Dimensions (padding/margin) control | `resources/views/builder/index.blade.php:1779-1795` (Style tab, padding) and `:1821+` (Advanced tab, `layoutAdvanced`, margin/padding with link-toggle) | Duplicated across two tabs — see 6.7 |
| Copy/paste + clipboard | `public/js/builder.js:41` (`_clipboard: null`), `:381-395` (`ctxCopyContainer`/`ctxPasteContainer`) | In-memory only (component property), **not** persisted to `localStorage` |
| Shape divider | Data: `public/js/builder.js:500-503`; render: `:1293-1308` (`renderShapeDividers`); UI: `resources/views/builder/index.blade.php:1653-1736` | See Phase 6.5 |
| Background controls | Data: `public/js/builder.js:448-470`; UI: `resources/views/builder/index.blade.php:~1190-1350` | Classic/gradient/image/video types; buttons are text, not icons |
| Particles feature | Data: `public/js/builder.js:531`; render layer: `resources/views/builder/partials/container-node.blade.php:75-79`; init: `public/js/builder.js:1453-1475`; UI: `resources/views/builder/index.blade.php:~2300-2347` | Already per-container scoped (`position:absolute;inset:0` inside the container's own div) — see Phase 7.4 |
| Transform feature | Data: `public/js/builder.js:532-546`; UI: `resources/views/builder/index.blade.php:2002-2110` | Section-level accordion, not per-row pencil-expand; flip toggles already exist |
| Custom attributes feature | Data: `public/js/builder.js:551`; UI: `resources/views/builder/index.blade.php:2141-2157` | Structured key/value repeater already exists, not a textarea — see Phase 7.3 |

Also mapped (not in the plan's list but relevant): API/DB layer for the *other, orphaned* Vue builder — `app/Http/Controllers/Api/Builder/{PageController,SectionController,ElementController,PageRenderController}.php`, `app/Models/{PageSection,PageElement}.php`, migrations `database/migrations/2026_06_13_073726_create_page_sections_table.php` and `..._073727_create_page_elements_table.php`.

### Q2. State architecture

- **Not an Alpine store** (no `Alpine.store(...)` registration found anywhere). State lives as plain reactive properties on the single root Alpine component returned by `pageBuilder()` in `public/js/builder.js` (`config`, `selected`, `history`, `historyIndex`, `_clipboard`, `activeBreakpoint`, `contextMenu`, etc. — see object literal starting `public/js/builder.js:~20`).
- Tree shape: `config = { version, containers: [container, ...] }`; each container/grid node has `layout`, `style`, `advanced`, `children[]` (recursive), persisted whole as one `config` JSON blob to `pages.config` (`app/Http/Controllers/PageBuilderController.php:39-49`).
- **Per-device settings storage exists and is more built-out than the plan assumes.** Fields carry explicit sibling keys: `width` / `width_tablet` / `width_mobile`, `minHeight_tablet/_mobile`, `margin_tablet/_mobile`, `padding_tablet/_mobile` (`public/js/builder.js:439-443, 507-512`). Generic getter/setter helpers `getResponsiveField()` / `setResponsiveField()` (`public/js/builder.js:787, 798-801`) implement the desktop-cascades-down rule the plan asks for in 5.3. UI: a small per-control device-icon group (`resources/views/builder/index.blade.php:914-916` and 4 more occurrences) lets the user pick which breakpoint's value they're editing for that specific control — this is very close to the Elementor pattern the plan describes in 5.3, and it already exists for at least width, min-height, margin, and padding.

### Q3. Undo/history system

**Yes, it exists.** `public/js/builder.js:23-24` (`history: []`, `historyIndex: -1`), `:900-903` (`saveHistory()` — full JSON snapshot of `config`, capped at 50 entries), `:906-919` (`undo()`/`redo()` — restore from snapshot). Wired to Ctrl+Z / Ctrl+Y keyboard shortcuts (`:70-71`) and toolbar buttons (`resources/views/builder/index.blade.php:366-367`). It is a whole-tree snapshot stack, not a command/patch system, but it is real and most mutating operations (`addContainer`, `duplicateContainer`, `deleteContainer`, all `ctx*` handlers, structure preset apply) call `this.saveHistory()` after mutating — I did not find any mutating path that skips it, though this wasn't exhaustively traced for every single settings field (e.g. some direct `x-model` bindings on style/advanced fields may not call `saveHistory()` on every keystroke — worth a live check before Phase 3/4/6 work, since the plan's Ground Rule 6 requires all such mutations be undoable).

### Q4. Icon rendering

No icon font, no Font Awesome, no consistent inline-SVG system. It's a mix:
- Numeric HTML/Unicode character entities for almost everything (`&#9064;` duplicate, `&#10005;` delete/close, `&#9776;` container, `&#8617;`/`&#8618;` undo/redo, `&#65291;` plus, etc.) — dozens of occurrences throughout `resources/views/builder/index.blade.php` and `public/js/builder.js` (widget picker labels).
- A handful of genuine inline `<svg>` icons only for the toolbar back-arrow and the three device-preview buttons (`resources/js/builder/components/BuilderToolbar.vue` — but that's Builder A; within Builder B itself, device icons in the responsive-bar area also use numeric entities `&#128421;` 🖥 `&#128241;` 📱 `&#128242;` 📱, i.e. emoji-as-entity, not SVG).
- Shape-divider picker (`resources/views/builder/index.blade.php:1677`) does use real inline `<svg><path>` for shape thumbnails, driven by the `SHAPE_DIVIDERS` path data in `public/js/builder.js`.
- **No Font Awesome anywhere** (`grep -r fontawesome` / `fa-solid` / `fa-regular` across the whole builder tree: zero hits), and `@fortawesome/fontawesome-free` is not a `package.json` dependency. The plan's entire Icon System section is greenfield work, not a replacement of an existing FA setup.

### Q5. Preview canvas

**Same-document `<div>`, not an iframe.** `#pb-canvas-wrap` / `#pb-canvas` (`resources/views/builder/index.blade.php:383-417`) render containers directly in the editor page's own DOM via `x-for`/`@include` recursion. This confirms Phase 5's implementation must go the "constrain a wrapper width and center it" route, not iframe `width` — and today **no such width-constraining wrapper reacts to `activeBreakpoint` at all** (see Phase 5 below).

### Q6. Default container creation values

**Confirmed, hardcoded, exactly as reported:**
- `public/js/builder.js:437` — `gap: { row: 20, col: 20, unit: 'px', linked: true }`
- `public/js/builder.js:510` — `padding: { top: 40, right: 20, bottom: 40, left: 20, unit: 'px', linked: false }`

These are literal starting **values** written straight into the new container's `advanced.padding` / `layout.gap`, not CSS-only placeholders — the input fields in the sidebar (`resources/views/builder/index.blade.php:1787-1791` etc.) show `40`/`20` as real, saved values from the moment a container is created, and they get serialized into `pages.config` on first save even if the user never touches them.

### Q7. Defect confirmation — see table below.

---

## 2. Phase 1-7 defect confirmation table

Legend: **REPRODUCES** = confirmed by static code read. **DOES NOT REPRODUCE** = code already implements the desired behavior (plan's premise appears stale relative to current code). **PARTIALLY** = some sub-parts confirmed, others not, or implementation differs from what's described. All citations are against Builder B unless noted. Nothing here was exercised in a running browser — see the caveat under §4.

### Phase 1 — Container creation flow & structure picker

| # | Defect | Verdict | Evidence |
|---|---|---|---|
| 1.1 | Chooser not single-instance / not dismissible / leaves orphan | **REPRODUCES** | `addContainer()` (`public/js/builder.js:220-231`) pushes the container into `config.containers` **immediately**, before any preset is chosen — so canceling ("رد کردن", `container-node.blade.php:122`) always leaves an empty container node behind; nothing removes it. No `@keydown.escape.window` or `@click.outside` handler exists for the structure-picker element (unlike the context menu, which has both — `resources/views/builder/index.blade.php:2373-2374`). Because `structurePickerDismissed` is a per-node flag with no global "only one open" coordination, rapidly adding several containers/children can show multiple pickers at once. |
| 1.2 | Two-step flow (button → preset grid, with Back) | **DOES NOT REPRODUCE as described** | Current flow is one-step: an already-created empty container immediately shows the preset grid (`container-node.blade.php:98-124`); there's no separate "+ button first" step and no Back button (only "رد کردن"/skip). Not a 1:1 match to Elementor's two-step model either way — needs a product decision, not just a bug fix. |
| 1.3 | Preset set too small (should be Elementor's 12) | **REPRODUCES** | Only 6 presets hardcoded in `applyStructurePreset()` (`public/js/builder.js:1482-1489`): `[50,50]`, `[33.33,33.33,33.34]`, `[33.33,66.67]`, `[25,25,25,25]`, `[100]`, `[66.67,33.33]`. None of the plan's 12 preset IDs (`c100, r100, 50-50-50-50, 25-50-25, c100-c50-50, 33x6, 33-33-33-33-66, 66-33-33-66`, etc.) exist. |
| 1.4 | Children get percentage width per preset | **DOES NOT REPRODUCE** | `applyStructurePreset()` already assigns `child.layout.width = { value: w, unit: '%' }` per the (small) preset list — this part already works correctly for the presets that do exist. |

### Phase 2 — Canvas visuals

| # | Defect | Verdict | Evidence |
|---|---|---|---|
| 2.1 | All containers same saturated blue outline regardless of nesting | **REPRODUCES** | `resources/views/builder/index.blade.php:78-79`: `.pb-container-wrapper:hover { border-color: #818cf8; }` / `.pb-container-wrapper.pb-selected { border-color: #6366f1 !important; }` — one rule, applied identically at every depth. No depth-based color differentiation exists. |
| 2.2 | Element label permanently visible | **DOES NOT REPRODUCE** | `.pb-container-overlay` (which holds the label) is `display:none` by default and only `display:flex` `:hover`/`.pb-selected` (`index.blade.php:81-87`) — already hover/selection-only, matching the plan's desired behavior. |
| 2.3 | Settings handle shown on mother container (should be hidden there) | **REPRODUCES** | The overlay bar (drag handle + actions) is rendered identically for every depth including `depth === 0` (`container-node.blade.php:10-38` is included the same way regardless of depth; only the *label text* differs by depth via `container-node.blade.php:22`). No depth check hides the handle on the top-level container. |
| 2.4 | Cursor semantics (hand cursor on non-clickable areas) | **PARTIALLY / needs live check** | `.pb-drag-handle { cursor: grab }` (`index.blade.php:97`) is scoped correctly, but the whole `.pb-container-wrapper` doesn't set `cursor: pointer` broadly in the CSS I could find — this needs a live DOM/computed-style check (can't fully verify hover-cursor behavior from static markup alone). |

### Phase 3 — Context menu

| # | Defect | Verdict | Evidence |
|---|---|---|---|
| 3.1 | Menu cannot be closed | **DOES NOT REPRODUCE** | `resources/views/builder/index.blade.php:2373-2374`: `@click.outside="contextMenu.show = false"` and `@keydown.escape.window="contextMenu.show = false"` are both already wired. (Scroll-to-close and "opening another menu closes this one" were not separately verified — `openContextMenu()` does overwrite `this.contextMenu` object wholesale each time, which should self-close a previous one.) |
| 3.2 | Paste behaves identically to Duplicate | **DOES NOT REPRODUCE** | Two distinct code paths: `ctxDuplicateContainer()` clones the right-clicked container itself (`public/js/builder.js:344-355`); `ctxPasteContainer()` clones `this._clipboard`, set only by a prior `ctxCopyContainer()` (`:376-395`). The Paste menu item is `:class="{ 'disabled': !_clipboard }"` (`index.blade.php:2398`) — gated exactly as the plan wants. **Gap that does exist:** clipboard is in-memory only, not persisted to `localStorage`, so it does not "survive across pages" as the plan requires. |
| 3.3 | Paste Style — missing | **REPRODUCES (feature absent)** | No `ctxPasteStyle`/"چسباندن استایل" found anywhere in `public/js/builder.js` or the context-menu markup. Not built. |
| 3.4 | Duplicate ignores current flex direction | **NOT CONFIRMED / likely DOES NOT REPRODUCE** | `duplicateContainer()`/`ctxDuplicateContainer()` clone the node and `list.splice(idx+1, 0, clone)` into the *same parent's children array* (`public/js/builder.js:250-259`, `:344-355`) — since the parent's `layout.direction` governs all children via CSS flex, a same-list splice should already render according to current direction, not a stale creation-time layout. Could not fully confirm without rendering; flagged for live check. |
| 3.5 | Duplicate misaligned vs source | **NOT CONFIRMED** | Same clone/splice code as 3.4; clone is a deep copy of the original node including all `layout`/`style`/`advanced`, so it should inherit identical settings. If misalignment exists it's more likely a rendering/CSS side-effect than a data-model bug — needs live check. |
| 3.6 | Delete doesn't redistribute remaining children's space | **PARTIALLY** | Children created via `applyStructurePreset()` get `width: { value: w, unit: '%' }` but **no `flex-grow` is set** in `defaultContainer()`'s layout object at all (`public/js/builder.js:427-447` — there's no `flexGrow`/`grow` field in `layout`, only `advanced.flexCustom.grow` under `flexSize: 'default'`, i.e., grow is not applied unless the user manually switches `flexSize` off default). Without `flex-grow:1` on children by default, deleting a sibling will **not** auto-redistribute space — this matches the defect. Needs `generateContainerStyle()` (`public/js/builder.js:649`) reviewed for whether it force-emits `flex-grow` regardless of stored data; not fully traced. |
| 3.7 | "افزودن ستون" (Add Column) reported broken/incomprehensible | **STILL PRESENT** | `ctxAddFlexColumn()` (`public/js/builder.js:326-345`) and its menu item (`index.blade.php:2387-2392`, label "افزودن ستون") both still exist exactly as described. The plan's decision is to remove it — unresolved, present in current code. |
| 3.8 | Menu items need FA icons + right/left-aligned shortcut hints | **REPRODUCES (no icons)** | Context menu items are plain text with a `.pb-context-menu-shortcut` span already showing `⌘D`/`⌘C`/`⌘V` (`index.blade.php:2380-2400`) — shortcut hints exist and are positioned via the existing RTL-aware CSS, but no icons at all are present on any item. |

### Phase 4 — Dimensions control

| # | Defect | Verdict | Evidence |
|---|---|---|---|
| 4.1 | Hardcoded numeric defaults instead of empty+placeholder | **REPRODUCES** | See Q6 above — `padding: {top:40,...}` and `gap: {row:20,col:20}` are real stored values from creation, not CSS placeholders. |
| 4.2 | Missing link/unlink toggle | **DOES NOT REPRODUCE** | Link/unlink toggles already exist and are wired for: gap (`index.blade.php:1139-1140`), border width (`:1519-1520`), border radius (`:1554-1555`), margin (`:1845-1846`, via `getResponsiveField`/`setResponsiveField`), and padding (`:1878-1879`). Each toggles a `.linked` boolean and mirrors the changed side to all four on input. Visual treatment is a plain colored button (`background:#6366f1` when active), not an FA `fa-link`/`fa-link-slash` icon — icon-only gap remains, but the underlying link/unlink *behavior* the plan describes is already fully implemented. |
| 4.3 | Unit selector position / no silent conversion | **PARTIALLY** | Unit selectors exist (e.g. `index.blade.php:1787` padding unit `px/em/rem`) positioned above the 4-input grid, matching the plan. Whether changing the unit silently converts stored values wasn't traced — the `<select x-model="...padding.unit">` binding only changes the label, not the numbers, so no conversion happens (matches "does not silently convert" — **DOES NOT REPRODUCE** for that specific sub-point). |

### Phase 5 — Responsive editing

| # | Defect | Verdict | Evidence |
|---|---|---|---|
| 5.1 | Device switcher does nothing | **PARTIALLY** | No global canvas-resize switcher exists in the toolbar (`index.blade.php:363-377`) or anywhere that changes `#pb-canvas`/`#pb-canvas-wrap` width — confirmed via grep for `canvasWidth`/width-binding tied to breakpoint, none found. **But** the per-control breakpoint buttons (`activeBreakpoint`, e.g. `index.blade.php:914-916`) are fully functional for *editing* responsive field values (confirmed via `getResponsiveField`/`setResponsiveField`, `public/js/builder.js:787-801`, and independently corroborated by `verify_builder.js:63-81` which already exercises exactly this: switch to mobile, set padding, switch back to desktop, assert the desktop value is unchanged). So "buttons exist but do nothing" is true only for a *canvas-preview-resize* switcher (which doesn't exist at all), not for the responsive-value-editing switcher (which works). |
| 5.2 | Top responsive bar (device radio group + W/H inputs + close) | **REPRODUCES (absent)** | No such bar exists — only the small per-control breakpoint icon-groups described above, and a small legend (`index.blade.php:2134-2136`). No W/H numeric inputs, no top bar, no close button. |
| 5.3 | Per-device controls with device indicator + cascade rule | **DOES NOT REPRODUCE — already substantially built** | `width/_tablet/_mobile`, `minHeight/_tablet/_mobile`, `margin/_tablet/_mobile`, `padding/_tablet/_mobile` all exist as sibling keys (`public/js/builder.js:439-443, 507-512`) with cascade-down already implemented in `getResponsiveField()` (`:787` — `if (activeBreakpoint === 'desktop') return parent[fieldName]`, else falls back per key). This is very close to what the plan asks for; the plan's premise that "settings schema cannot hold per-device values without a migration" is **incorrect** for this codebase — no schema change needed, it's JSON already. |
| 5.4 | Frontend must emit `@media` queries for tablet/mobile overrides | **NOT CONFIRMED** | Would require reading `resources/views/builder/render.blade.php`'s CSS-generation logic in full (705 lines, only partially read) to confirm whether `@media` blocks are actually emitted for `_tablet`/`_mobile` keys server-side. Flagged as needing a follow-up read before Phase 5 work — the editor-side data model supports it, but I did not confirm the public render path consumes it. |

### Phase 6 — Style tab

| # | Defect | Verdict | Evidence |
|---|---|---|---|
| 6.1 | Background type buttons should be icons, not text | **REPRODUCES** | `index.blade.php:1204-1207`: buttons literally render `کلاسیک` / `گرادیان` as text labels inside `.pb-btn-group`, no icons. |
| 6.2 | Background/overlay defaults to white, breaks dark themes | **PARTIALLY** | Overlay itself defaults to **disabled** (`overlay.enabled: false`, `public/js/builder.js:472`) with `color: 'rgba(0,0,0,0.5)'` when enabled (not white). But the container's own base background color defaults to `#ffffff` (`:451`, `style.background.color: '#ffffff'`) — every new container is opaque white by default, which is the practical version of this defect (kills dark-theme inheritance) even though the literal "overlay" sub-object isn't white. |
| 6.3 | Border type dropdown shows raw English values | **REPRODUCES** | `index.blade.php:1493-1497`: `<option value="solid">Solid</option>`, `Dashed`, `Dotted`, `Double`, `Groove` — untranslated English labels in a Persian RTL UI. |
| 6.4 | Border rendering bug (box-sizing) | **NOT CONFIRMED** | Would need to trace `generateContainerStyle()` (`public/js/builder.js:649`, ~150+ lines not fully read) for whether `box-sizing: border-box` is emitted and whether border sides map correctly to the container's own box vs. an inner element. Not verified either way. |
| 6.5a | Shape divider top/bottom swapped | **DOES NOT REPRODUCE** | `renderShapeDividers()` (`public/js/builder.js:1293-1305`): `position === 'top' ? 'top:0' : 'bottom:0'` — mapping reads correct in the source. If it visually appears swapped, the bug is elsewhere (e.g. flex ordering) — not in this mapping function. |
| 6.5b | Selection cannot be cleared / no "None" option | **PARTIALLY** | `SHAPE_DIVIDERS` object already has `none: null` as its first key (`public/js/builder.js`, near top) and it *is* rendered as a selectable grid button (`index.blade.php:1671-1679`, skips the SVG preview for `shapeKey === 'none'`) — so an explicit "None" choice already exists, satisfying half the requirement. But clicking an already-selected shape does **not** toggle it back to `none` — `@click="selected.style.shapeDividers[dividerTab].type=shapeKey"` (`:1673`) always sets, never toggles. The "click selected item to deselect" behavior the plan wants is genuinely missing. |
| 6.6 | "طرح کیت" section incoherent, color control misplaced | **NOT FULLY CONFIRMED** | Confirmed the section exists (`index.blade.php:1743-1747`, accordion `toggleSection('kit')`) but did not read its full body to verify the specific complaint (color control appearing under "کشش پس‌زمینه کانتینر"). Flagged for follow-up read. |
| 6.7 | Duplicate spacing/padding control (Style tab vs Advanced tab) | **REPRODUCES** | Confirmed via tab boundaries: `activeTab === 'style'` block spans `index.blade.php:1184-1818`, and contains a "فضابندی" accordion (`:1779-1795`) editing `selected.advanced.padding.*` directly. `activeTab === 'advanced'` block starts at `:1819` and its own "طرح بندی پیشرفته" (`layoutAdvanced`, `:1821`) also edits `advanced.padding` (responsive-aware, via `getResponsiveField`, `:1878-1879`). Same underlying data (`advanced.padding`) is editable from two different tabs. |

### Phase 7 — Advanced tab

| # | Defect | Verdict | Evidence |
|---|---|---|---|
| 7.1 | Visual density/alignment overhaul (compact scale) | **N/A — visual/CSS judgment call, not a functional defect to "confirm."** Current controls use `.pb-label` (11px), `.pb-input` (no fixed height specified in the excerpts read, likely default ~28-32px based on `.pb-color-preview { height: 32px }` neighboring styles) — plausibly already close to the target density, but this is inherently a subjective/visual call best made by looking at the running UI, not grep. |
| 7.2a | Transform: closed-by-default, pencil-icon per-row expand | **PARTIALLY** | The whole "تبدیل (Transform)" section is one accordion, closed by default (`toggleSection('transform')`, `index.blade.php:2002-2006`) — matches "nothing permanently expanded" at the section level. But once opened, **all** properties (rotate, rotateX/Y, skewX/Y, scaleX/Y, offsetX/Y, flip) render simultaneously (`:2016-2102`) — there is no per-row pencil icon / individual expand-on-demand as Elementor does and as the plan specifically asks for. |
| 7.2b | Flip H/V has no visible button | **DOES NOT REPRODUCE** | Toggle switches for "برگردان افقی" / "برگردان عمودی" already exist and are wired to `flipH`/`flipV` (`index.blade.php:2083-2102`) — visible, functional (as toggle switches, not FA `fa-left-right`/`fa-up-down` icon buttons specifically, but the plan's stated defect — "NO visible button at all" — is false for current code). |
| 7.3 | Custom attributes needs textarea (`key\|value` per line) | **PARTIALLY / product decision, not a clear-cut bug** | A structured repeater already exists: `advanced.customAttributes` array of `{key, value}` objects with add/remove UI (`index.blade.php:2141-2157`, `public/js/builder.js:551`) — arguably better UX than a raw textarea, but does not match what the plan explicitly asks to build. No dynamic-tags trigger icon exists (consistent with the plan's "only add if dynamic tags system exists" — none found, so that's correctly out of scope, not a defect). |
| 7.4a | Particles apply to whole page, should be clipped to container | **DOES NOT REPRODUCE (as currently coded)** | Particles layer div is already rendered inside the container's own node with `position:absolute;inset:0;z-index:0;pointer-events:none` (`container-node.blade.php:75-79`), and `initParticles()`'s `tsParticles.load(elId, ...)` targets that per-container element id (`public/js/builder.js:1453-1472`), not a page-level target. This looks already scoped correctly at the code level — I could not fully rule out an `overflow:hidden` gap on the parent `.pb-container-inner` causing visual bleed, which would need a live render to confirm, but the architecture itself does not match "applies to the whole page." |
| 7.4b | Missing opacity/size controls | **REPRODUCES** | `advanced.particles` data shape is only `{ enabled, density, color, speed }` (`public/js/builder.js:531`) — no opacity or size field exists, and `initParticles()`'s tsParticles config hardcodes `size: { value: 3 }` (`:1469`), not user-configurable. |
| 7.4c | Missing shape dropdown | **REPRODUCES** | Same data shape as above has no `shape` field; tsParticles config passed in `initParticles()` doesn't set a `shape` option at all (defaults to tsParticles' own default, circle) — no UI select exists for it. |

---

## 3. `verify_builder.js` / existing test coverage

`verify_builder.js` (repo root, 102 lines) is a single **raw Playwright script**, not a test-runner suite:
- Launches `chromium`, navigates directly to `http://localhost:8000/builder/2` (i.e., it targets Builder B / ArtMentor — correctly).
- No `@playwright/test`, no `describe`/`test`/`expect()` blocks — it's a linear sequence of `page.locator(...)` actions with `console.log('STEPn ...', value)` output for a human to eyeball. There is no pass/fail assertion machinery and no exit-code signal on logical failure (only a `.catch()` on hard errors/timeouts).
- It already covers, end-to-end against the live app: Advanced-tab accordion presence/label, presence of the 11 named advanced controls, link/unlink toggle click, setting padding value and reading back computed style, switching to mobile breakpoint and back via the **per-control** breakpoint switcher (independently corroborating the Phase 5.3 finding above that this already works), setting position to `sticky` and checking for a "فاصله چسبیدن" field, and setting a custom CSS ID and confirming it lands on the DOM node.
- It requires a running dev server at `localhost:8000` and a page with id `2` to already exist; it is not wired into any CI/npm script that I found (`package.json` has no `test` script referencing it).
- **Implication for the plan's "extend the existing flat, serial Playwright suite" instruction:** this literally is that suite (flat, serial, one file) — "extending" it means appending more `STEPn` console.log blocks in the same style, or upgrading it to real `expect()` assertions (which it currently lacks entirely — nothing here can actually fail a CI run today, it can only fail on a thrown exception/timeout).

---

## 4. Caveats

- This was a static code-reading audit only — no dev server was started and no browser was driven, per the read-only constraint. Several rows above are marked **PARTIALLY** or **NOT CONFIRMED** specifically because they depend on rendered/computed behavior (visual alignment, cursor states, box-sizing edge cases, whether `@media` queries are actually emitted) that static reading cannot fully settle. Recommend a live pass (`verify_builder.js`-style) before/alongside implementing any phase that touches these specific rows.
- `resources/views/builder/render.blade.php` (705 lines) and `public/js/builder.js` (1581 lines) were read in large targeted chunks, not word-for-word cover-to-cover; it's possible some additional relevant logic (e.g., the full `generateContainerStyle()` body, the full `کیت`/kit section body) contains details that would refine a few "PARTIALLY"/"NOT CONFIRMED" rows above.

---

## 5. Recommendation (orchestrating session's call, not mine)

Given the findings, three real decisions are needed before Phase 1 can start, none of which are mine to make:

1. **What happens to Builder A (Vue/Pinia)?** It's unreachable from the admin UI today. If it's truly abandoned, the plan should say so explicitly (e.g., "out of scope, do not touch, may be deleted in a future cleanup") so future sessions don't get confused by it again the way this session's first pass did. If it's *not* abandoned and there's a reason it's being kept around, that changes how "the builder" should be scoped in every phase.
2. **How to handle Builder B's existing Vite/CDN violations.** The plan's own ground rules (Vite-only, no CDN for Iran-reliability reasons) are already broken by the current, real, in-production ArtMentor editor (`public/js/builder.js` hand-committed outside Vite; SortableJS/interact.js/tsParticles loaded from `cdn.jsdelivr.net`). Phase 1 as written doesn't mention fixing this. My read: this should probably be its own small "Phase 0.5" migration (move `public/js/builder.js` into a Vite entry, swap the three CDN tags for npm-installed equivalents) done *before* Phase 1, since every subsequent phase's diffs will be easier to review against a proper Vite source file than against a 1581-line file living in `public/`. But that's a scope/sequencing call for the user to make, not something I should decide by fiat.
3. **Given how much of Phases 3-5 already works** (context-menu dismissal, paste-vs-duplicate, per-device responsive editing with cascade, link/unlink toggles, particles already container-scoped), the plan itself may be somewhat stale relative to the current codebase — possibly written against an earlier snapshot, or based on manual testing that didn't surface these already-fixed areas. Recommend re-scoping Phases 3-5 to only the sub-items that this audit actually confirmed as reproducing (3.3, 3.7, 3.8, 5.1's canvas-resize half, 5.2), rather than implementing the full phase as originally scoped, to avoid redoing work that's already done or accidentally regressing working code.
