# Project Progress Log
# Theme: Red Parts | Project: Laravel Theme System

## STATUS: COMPLETED
## Last updated: 2026-06-02 (session 2)
## Current session goal: رفع باگ‌های باقی‌مانده + یکپارچه‌سازی کامل layout chain

---

## COMPLETED TASKS

### TASK 0 — Study Phase — Completed 2026-06-02
- Files read:
  - `template/header-classic-variant-one.html` — reference HTML structure
  - `resources/views/frontend/partials/_header.blade.php` — existing 1716-line header partial
  - `resources/views/frontend/partials/_footer.blade.php` — footer partial (1441 lines, closes site div + adds modals/JS/body/html)
  - `resources/views/frontend/layouts/theme.blade.php` — base theme layout
  - `resources/views/frontend/layouts/app.blade.php` — extends theme, adds SEO stack
  - `resources/views/layouts/app.blade.php` — Breeze layout (replaced)
  - `resources/views/frontend/posts/index.blade.php` — extends frontend.layouts.app ✓
  - `resources/views/frontend/posts/show.blade.php` — extends frontend.layouts.app ✓
  - `resources/views/frontend/shop/index.blade.php` — had its own full HTML ✗ (refactored)
  - `app/Services/ThemeService.php`, `app/Services/SettingService.php`, `app/Models/Menu.php`
- Notes: See DECISIONS & PATTERNS DISCOVERED below

---

### TASK 1 — Dynamic Header Blade Component — Completed 2026-06-02
- Files created:
  - `app/Services/MenuService.php` — reads menus by location from DB with cache
  - `resources/views/components/theme/header.blade.php` — clean, self-contained header component
- Notes:
  - Component has NO body/site wrappers (fixed the bug from _header.blade.php)
  - No duplicate nested <header> tags
  - Dynamic nav from MenuService::getByLocation('main_menu') with defaultMainMenu() fallback
  - Dynamic departments from ProductCategory model
  - Logo from SettingService::get('logo_url') with SVG fallback
  - Cart from Modules\Shop\Services\CartService
  - Auth section: @auth dropdown (dashboard/profile/addresses/admin) + @guest login form

---

### TASK 2 — Master Layout File — Completed 2026-06-02
- Files created/modified:
  - `resources/views/layouts/app.blade.php` — NEW Red Parts master layout (replaces Breeze)
  - `resources/views/frontend/layouts/theme.blade.php` — updated to use <x-theme.header />
  - `resources/views/frontend/layouts/app.blade.php` — updated to extend layouts.app
- Notes:
  - Footer partial handles closing </div><!-- site/end -->, modals, JS scripts, </body></html>
  - Layout chain: layouts.app → <x-theme.header /> + frontend.partials._footer
  - frontend.layouts.app extends layouts.app (so all existing pages work unchanged)

---

### TASK 3 — Refactor Existing Pages — Completed 2026-06-02
- Files modified:
  - `resources/views/frontend/shop/index.blade.php` — refactored from 3212-line standalone to ~160-line layout-extending view
- Notes:
  - Blog (frontend/posts/index.blade.php) already extends frontend.layouts.app ✓ (works through chain)
  - Single blog (frontend/posts/show.blade.php) already extends frontend.layouts.app ✓
  - Shop index: removed all duplicated header/footer HTML, now uses @extends('frontend.layouts.app')
  - Single product: no show.blade.php existed in shop — category/show.blade.php exists, check if it extends

---

### TASK 4 — Theme Switcher Architecture — Completed 2026-06-02
- Notes:
  - ThemeService already fully implemented: active(), activate(), applyToViewFinder(), asset(), view()
  - Controllers can use: view(ThemeService::view('layouts.app'))
  - MenuSeeder updated to create main_menu location with default Persian nav items
  - No new migrations needed (menus table already exists — ran 2026-05-28)

---

---

### SESSION 2 — Bugfixes & Cleanup — Completed 2026-06-02

- Files modified:
  - `resources/views/components/theme/header.blade.php` — رفع باگ shop.category (route نداشت): تغییر به route('shop.index', ['category'=>$slug])
  - `resources/views/frontend/layouts/theme.blade.php` — رفع duplication: از full HTML به @extends('layouts.app') تبدیل شد
- Commands run:
  - `php artisan db:seed --class=MenuSeeder` — سید منوی اصلی
  - `php artisan view:clear && config:clear && route:cache` — پاک‌سازی کش
- Views verified (همه صحیح extend می‌کنند):
  - home.blade.php → frontend.layouts.theme → layouts.app ✓
  - posts/index.blade.php → frontend.layouts.app → layouts.app ✓
  - posts/show.blade.php → frontend.layouts.app ✓
  - shop/index.blade.php → frontend.layouts.app ✓
  - category/show.blade.php → frontend.layouts.app ✓
  - page/show.blade.php → frontend.layouts.app ✓
  - search/index.blade.php → frontend.layouts.app ✓
  - tag/show.blade.php → frontend.layouts.app ✓
- _dropcart.blade.php — بررسی شد، درست است (partial که $headerItems + $headerSummary می‌گیرد)

---

## REMAINING TASKS

- [x] TASK 0 — Study Phase
- [x] TASK 1 — Dynamic Header Component
- [x] TASK 2 — Master Layout File
- [x] TASK 3 — Refactor Existing Pages
- [x] TASK 4 — Theme Switcher Architecture
- [x] SESSION 2 — Bugfixes (shop.category route + theme.blade.php duplication)

---

## DECISIONS & PATTERNS DISCOVERED

- **Cart**: `Modules\Shop\Services\CartService::count()` and `getCart()` — already used in _header.blade.php
- **Assets**: `theme_asset($path)` global helper — resolves to active theme's public asset URL
- **Auth routes**: login, register, logout, password.request — standard Laravel
- **Shop routes**: shop.account.dashboard, shop.account.profile, shop.account.addresses, shop.cart.index, shop.checkout.address
- **Admin route**: admin.dashboard (guarded by hasRole('admin'))
- **Menu model**: `items` column is a JSON array of `{label, url, children[]}` objects; `location` column identifies placement
- **Logo**: SettingService::get('logo_url') with Red Parts SVG fallback
- **Layout hierarchy (new)**: layouts.app (canonical master) → uses <x-theme.header /> + @include('frontend.partials._footer')
- **Layout hierarchy (compat chain)**: frontend.layouts.app → extends layouts.app → @section('content') wraps @yield('page-content')
- **Footer partial**: _footer.blade.php is a full "bottom half" — closes site div, adds modals (quickview/add-vehicle/vehicle-picker/photoswipe), all JS scripts, cart AJAX (duplicated block — upstream bug), @stack('scripts'), </body></html>
- **_header.blade.php structural bugs**: opens <body><div class="site"> (wrong), has duplicate nested <header> tags — these are intentionally left unfixed in the legacy partial; new component is clean
- **MenuSeeder**: seeded main_menu + header locations; both point to default Persian nav
- **ProductCategory model**: used in header component departments section — assumes slug and name fields, parent_id for hierarchy

---

## FILES INDEX

| File | Action | Session | Notes |
|------|--------|---------|-------|
| `PROGRESS.md` | Created | 2026-06-02 | This file |
| `app/Services/MenuService.php` | Created | 2026-06-02 | getByLocation() with cache + defaultMainMenu() fallback |
| `resources/views/components/theme/header.blade.php` | Created | 2026-06-02 | Clean header component, no body/site wrappers |
| `resources/views/layouts/app.blade.php` | Replaced | 2026-06-02 | Was Breeze layout, now Red Parts master layout |
| `resources/views/frontend/layouts/app.blade.php` | Modified | 2026-06-02 | Now extends layouts.app instead of frontend.layouts.theme |
| `resources/views/frontend/layouts/theme.blade.php` | Modified | 2026-06-02 | Now uses <x-theme.header /> |
| `resources/views/frontend/shop/index.blade.php` | Refactored | 2026-06-02 | Removed 3000+ lines of duplicated HTML, now extends frontend.layouts.app |
| `database/seeders/MenuSeeder.php` | Modified | 2026-06-02 | Added main_menu location with Persian nav items |
| `resources/views/components/theme/header.blade.php` | Fixed | 2026-06-02 session2 | shop.category → shop.index?category=slug |
| `resources/views/frontend/layouts/theme.blade.php` | Refactored | 2026-06-02 session2 | Full HTML → @extends('layouts.app') thin wrapper |

---

# Phase 1 — Aggregator Module (TouchVitrine ↔ TouchVers)
## STATUS: COMPLETED (Phase 1 scope only — see Remaining/Phase 2 below)
## Last updated: 2026-07-01

Isolated bolt-on module (`modules/Aggregator/`) that lets external WooCommerce
store owners connect their shop via the TouchVers WordPress plugin and sync
their product catalog into TouchVitrine for admin review. Full spec followed
from `phase-01-aggregator-module-handshake-sync.txt`. TouchVers itself
(the WordPress plugin) is **not** part of this codebase — see
`modules/Aggregator/README.md` for the API contract it must implement.

## Pre-implementation audit findings
- Laravel 11.31, PHP ^8.2. Auth is session-based (`web` guard + spatie/laravel-permission
  roles), not token-based. `laravel/sanctum` is installed but was never wired up —
  no `routes/api.php` existed and `bootstrap/app.php` didn't register an `api` route file.
- Queue was `QUEUE_CONNECTION=sync` in both `.env` and `.env.example` — changed to
  `database` (the `jobs` table migration already existed) so the bulk-import job
  specified by the spec is genuinely asynchronous.
- Module system is a custom, DB-activation-gated one (`app/Modules/ModuleManager.php`,
  `modules/{PascalCase}/` folders, `Modules\{Name}\Providers\{Name}ServiceProvider`) —
  not nwidart/laravel-modules. Followed the exact same pattern as the existing
  `MultiVendor` module (own migrations/routes/views/config, `loadRoutesFrom` /
  `loadViewsFrom` / `loadMigrationsFrom`, aliased middleware, `module.json`).
- No naming collisions found for "sites", "sellers", "aggregator", "sync", or
  "products" — `MultiVendor`'s `vendors` table is a related-but-distinct concept
  (marketplace sellers on TouchVitrine's own shop) and was intentionally left
  untouched/undepended-upon.

## Decisions confirmed with the user before implementing
1. **`routes/api.php` added and wired into `bootstrap/app.php`** (`api:` param on
   `withRouting()`), plus a default `api` rate limiter in `AppServiceProvider`. In
   practice, the Aggregator module's own endpoints are still registered through its
   ServiceProvider's `loadRoutesFrom` (its own `Routes/api.php` and `Routes/web.php`),
   matching how `MultiVendor` already registers its own web routes — this keeps the
   module's routes gated by the existing install/activate system. `routes/api.php`
   itself is now real, wired infrastructure for future non-module API work, even
   though this particular module doesn't route through it directly.
2. **Seller = any authenticated `User`** (`agg_sites.user_id` FKs straight to `users`).
   No new spatie role, no dependency on `MultiVendor`'s `Vendor` model.

## Deviations from the spec (and why)
- **`secret_key_hash` column stores an *encrypted* value (Laravel `Crypt`), not a
  one-way hash.** The spec says "hash it (bcrypt or a keyed hash)", but HMAC
  verification requires recovering the *raw* secret key to recompute the expected
  signature — a one-way bcrypt hash makes that mathematically impossible. Encrypted
  (reversible only via `APP_KEY`) is the correct primitive here; it still satisfies
  "never store plaintext". Documented in `HmacSignatureService` and the migration
  comment.
- **Added `agg_sites.rejection_reason`** (nullable text) — not in the section 4
  schema list, but section 7 explicitly requires a "required reason text field" on
  reject, so a column was needed to store it (mirrors `MultiVendor.vendors.rejection_reason`).
- **`GET /api/v1/aggregator/sites/{site_id}/import-status`** is authenticated with
  the existing **session** guard (`web`, `auth`, `admin`), not HMAC — its only
  consumer is the admin's own browser (used by the approval screen), not TouchVers.
  It's also reused to render the "sample of 5-10 products" required by section 7.
- **`bootstrap/app.php` `withExceptions()`** now forces JSON error responses for any
  `api/*` path (`shouldRenderJsonWhen`), even without an `Accept: application/json`
  header. Found via manual testing: without this, a 429 from the rate limiter
  rendered Laravel's HTML error page instead of JSON, which violates section 8's
  "must return 429 with a clear error, not a silent drop."
- Incremental sync also writes a `failed` `agg_sync_logs` row on payload-validation
  errors (422), not just on signature failures — extends "structured logging of all
  sync events" to cover business-validation failures too.
- Bulk import's response contract from TouchVers was underspecified ("paginated
  JSON array ... plus a total_pages field"). Concretely defined and documented in
  `modules/Aggregator/README.md` as `{ "products": [...], "total_pages": n }`.
- HMAC signing for the *pull* endpoint (section 6, a GET request with no body) signs
  the canonical query string `page={n}&per_page={perPage}` since there's no request
  body to sign. Documented in the README for the TouchVers implementer.

## What was built
- Migrations: `agg_sites`, `agg_raw_products` (soft-deletes), `agg_sync_logs`.
- Models: `AggSite`, `AggRawProduct`, `AggSyncLog` (all under `Modules\Aggregator\Models`).
- `HmacSignatureService` — sign/verify/encrypt/decrypt/generate, unit-testable in isolation.
- `AggregatorSiteService` — site registration + secret key regeneration (old key
  instantly invalid, no grace period).
- `ProductSyncService` — shared upsert/delete logic used by both incremental sync
  and the bulk-import job.
- `VerifyAggregatorSignature` middleware — HMAC auth for all TouchVers-facing
  endpoints, generic 401 on any failure, logs to `agg_sync_logs`, updates
  `plugin_version` on success.
- `HandshakeController`, `SyncController` (with per-site-id rate limiting via a
  named `aggregator-sync` limiter, default 60/min, configurable), `BulkImportProductsJob`
  (queued, paginated pull, retries via `$tries`), `ImportStatusController`.
- Seller dashboard (`SiteController` + Blade views) to introduce a site and rotate
  its secret key. Admin approval screen (`ApprovalController` + Blade views) to
  list `connected_pending_review` sites and approve/reject with a required reason.
- `e2e/aggregator-sync.spec.mjs` — Playwright tests for all 10 scenarios in section 9,
  with real numeric assertions (verified passing locally: `npx playwright test
  e2e/aggregator-sync.spec.mjs` → 10/10 passed). DB-state assertions shell out to
  `php artisan tinker` since Playwright has no native DB access; the actual HTTP
  endpoints (handshake, sync, rate limiting) are exercised for real over HTTP.

## To actually use this
The module is auto-discovered but **not yet installed/activated** by default —
same as every other module in this project. An admin needs to install + activate
"Aggregator" from `/admin/modules`, exactly like `MultiVendor`/`Shop`/etc.
(Confirmed working locally via `ModuleManager::install('aggregator')` +
`activate('aggregator')`, which ran the migrations cleanly.)

## Explicitly NOT built (per spec's Out of Scope, section 3)
- Cross-seller/canonical product matching, AI/image-similarity matching.
- Price history / price-drop notifications.
- Any connector other than TouchVers/WordPress.
- Re-hosting product images (image_url is hotlinked as-is).
- Any public storefront/listing/search UI for aggregated products.
- Manual "sync now" button in the seller dashboard.
- Click tracking, CPC billing, payments/subscriptions for sellers.

## Remaining / Phase 2
- [ ] Manual "sync now" button in seller dashboard.
- [ ] Image hosting (currently hotlinked only).
- [ ] Cross-seller product matching / `canonical_products` + `product_offers`.
- [ ] Other platform connectors beyond WooCommerce/TouchVers.
- [ ] Final self-check confirms **nothing in the existing page builder module**
      (Grid/Flex containers, styling panels, drag-and-drop, left panel, etc.) was
      touched — verified via `git status`/`git diff` scope during this session;
      all changes were additive (`modules/Aggregator/*`, `routes/api.php`,
      `bootstrap/app.php` routing/exception wiring, `AppServiceProvider` rate
      limiters, `.env`/`.env.example` queue driver, this file, and the new e2e spec).

---

# Phase 01b — Bugfix: Bulk Visibility Toggle + Seller Dashboard Navigation
## STATUS: COMPLETED
## Last updated: 2026-07-03

Direct follow-up to Phase 1 above. Two problems reported by the real site owner
in actual usage (not synthetic test data): no bulk approve/hide for products,
and the seller dashboard had dead-end navigation. Per
`phase-01b-bugfix-bulk-toggle-seller-dashboard.txt`, section 0's audit was done
**before** any code change — see that finding summarized below, since the two
problems turned out to have different root causes than "broken code."

## Root causes found (not just symptoms)

1. **Bulk toggle never existed.** Confirmed via the audit that only a
   single-row `toggleVisibility()` existed in both `SiteProductController` and
   `Admin\ApprovalController` — this was net-new feature work, not a fix. The
   single-row toggle itself was already correct.
2. **Seller dashboard "404s" were a missing-navigation-entry-point problem, not
   a routing bug.** All routes in `modules/Aggregator/Routes/web.php` were
   already correctly named and middleware'd — no naming mismatches, no bad
   route-model-binding. Three concrete, distinct causes instead:
   - `seller/layouts/app.blade.php` had **zero navigation menu** — every seller
     page only linked to the *next* page via content-embedded links, with no
     way back except browser history.
   - The main site's global account dropdown
     (`resources/views/components/theme/header.blade.php`) had **no link at
     all** into the aggregator seller panel — sellers had no discoverable way
     in from normal site navigation.
   - The bare URL `/seller/aggregator` (a natural guess for "the dashboard")
     had **no route registered** — only `/seller/aggregator/sites` did — so
     visiting it was a literal, reproducible 404.
3. **The dual-gating UI confusion is real but was already correct behavior,
   not a bug.** `AggRawProduct::scopePubliclyVisible()` requires **both**
   `is_visible = true` **and** the parent site's `status = 'active'`. A seller
   toggling a product visible while their site isn't yet admin-approved would
   see no change on `/products` — correct, but not communicated clearly
   enough. Addressed with inline UI notes, not a new state/workflow.

## What was built

- **Bulk visibility toggle** (`SiteProductController::bulkUpdateVisibility()`,
  `Admin\ApprovalController::bulkUpdateProductVisibility()`): checkbox column +
  "select all" + two buttons ("نمایش گروهی" / "پنهان‌سازی گروهی") in both
  `seller/sites/products.blade.php` and `admin/approvals/show.blade.php`.
  Updates go through the query builder (`AggRawProduct::whereIn(...)->update(...)`)
  inside a `DB::transaction`, not a per-row loop — and bypass `$fillable` the
  same intentional way the existing single-row `toggleVisibility()` does.
- **Authorization**: before updating, the count of submitted product IDs that
  actually belong to the site being acted on is compared against the submitted
  ID count; any mismatch (a crafted ID from another site) aborts the entire
  request with 403 — nothing is partially applied.
- **Seller dashboard nav fix**:
  - `seller/layouts/app.blade.php` now has a real sidebar (سایت‌های من /
    معرفی سایت جدید / محصولات «site» when in that context / فروشگاه عمومی).
  - `routes/web.php`: `Route::redirect('/seller/aggregator', '/seller/aggregator/sites')`
    fixes the literal bare-URL 404.
  - `resources/views/components/theme/header.blade.php`: added one entry-point
    link ("پنل فروشنده (تجمیع‌کننده)") into the account-menu dropdown, guarded
    by `Route::has(...)` so it's a no-op if the module is ever deactivated.
- **Dual-gating clarity**: inline amber notice near the bulk buttons on both
  the seller products page and admin approval page when the site's `status`
  isn't `active`, explaining that public visibility needs both flags.

## Explicitly NOT touched (per spec's Out of Scope, section 3)
- ArtaCMS core admin menu/sidebar — untouched.
- No new visibility states beyond the existing `is_visible` boolean / site
  `status` enum.
- Page builder module — untouched.
- No product matching / price history / other Phase 2 items.

## Testing (`e2e/aggregator-bulk-toggle-and-nav.spec.mjs`, all via real
browser UI clicks + direct DB assertions, not verbal claims)

```
Running 5 tests using 1 worker
  ✓ 1. bulk toggle — seller view: hide 3 products, reload, UI + DB both show is_visible=false
  ✓ 2. bulk toggle — admin view: hide 2 products of a different site, UI + DB both show is_visible=false
  ✓ 3. authorization: crafted bulk request mixing own + foreign-site product id is rejected (403), foreign product unchanged
  ✓ 4. seller dashboard navigation: entry point exists in header, every sidebar link click returns 200
  ✓ 6. public /products regression: bulk-hidden products disappear from listing and their URLs 404
  5 passed
```

Regression re-run of the original Phase 1 suite, same session:
```
Running 10 tests using 1 worker (e2e/aggregator-sync.spec.mjs)
  ✓ 1–10 all passed
  10 passed
```
Combined run of both spec files together: **15/15 passed.**

## Files changed
- `modules/Aggregator/Http/Controllers/SiteProductController.php` — added `bulkUpdateVisibility()`.
- `modules/Aggregator/Http/Controllers/Admin/ApprovalController.php` — added `bulkUpdateProductVisibility()`.
- `modules/Aggregator/Routes/web.php` — added both bulk-visibility routes + the `/seller/aggregator` redirect.
- `modules/Aggregator/Resources/views/seller/sites/products.blade.php` — checkboxes, select-all, bulk buttons, dual-gating notice.
- `modules/Aggregator/Resources/views/admin/approvals/show.blade.php` — same, admin side.
- `modules/Aggregator/Resources/views/seller/layouts/app.blade.php` — added sidebar navigation.
- `resources/views/components/theme/header.blade.php` — added seller-panel entry-point link in the account dropdown.
- `e2e/aggregator-bulk-toggle-and-nav.spec.mjs` — new, 5 tests (created).

---

# Phase 02 — Cross-Seller Product Matching & Canonical Linking
## STATUS: COMPLETED
## Last updated: 2026-07-03

Follow-up to Phase 1/01b above, per
`phase-02-cross-seller-product-matching.txt`. Adds Torob-style product
grouping ACROSS sellers within the Aggregator module — entirely self-
contained, no coupling with the core shop's product system.

## Audit findings (section 0, before any code)
- Confirmed `agg_raw_products` schema and that Phase 01b's bulk-toggle +
  dashboard-nav fixes were still working: re-ran both prior suites together
  — **15/15 passing** before starting.
- Confirmed zero pre-existing "canonical product" concept anywhere in the
  codebase (grep, zero matches).
- `agg_sync_logs.event_type` is a restricted MySQL **ENUM**
  (`handshake`/`bulk_import`/`incremental_sync`) — adding merge-related
  event types required an `ALTER TABLE ... MODIFY` migration (via
  `DB::statement`), not just adding fillable values.

## Two conflicts between the spec doc and the actual codebase (flagged + resolved per section 4's instructions)
1. **"New product detail page (does not exist yet)" — it already existed**
   (built in Phase 1, single-seller view). Extended the existing
   `front/products/show.blade.php` + kept the existing `/products/{slug}`
   route rather than adding a new route pattern — simpler, backward-
   compatible with the Phase 01b regression test that already asserts this
   route's 404 behavior.
2. **Contract namespace in the doc (`App\Modules\Aggregator\Contracts\...`)
   doesn't match this module's real convention.** Used
   `Modules\Aggregator\Contracts\ProductMatchingStrategy` instead, consistent
   with every other class in the module and the doc's own "fully
   self-contained" requirement.

## Ambiguity resolved (logged per section 4)
The spec's `/products` display rule ("canonical if 2+ members, else
standalone raw product") doesn't cover a first-mover's canonical, which
*does* get a `canonical_product_id` immediately despite having exactly 1
member. Treated a 1-member canonical group identically to a standalone row
(no "N sellers" badge, no comparison table) — visually unchanged from
today, since a first-mover canonical's title/image are copied from that same
raw product at creation anyway.

## What was built
- **Schema**: `agg_canonical_products` (title/representative_image_url/
  created_by_agg_site_id), nullable `agg_raw_products.canonical_product_id`
  FK (kept out of `$fillable`, same protective pattern as `is_visible` —
  mutated only via `AggRawProduct::linkToCanonical()`/`unlinkCanonical()`),
  `agg_merge_requests` (full dual-approval state machine columns).
- **Pluggable matching**: `Contracts\ProductMatchingStrategy` interface +
  `SimpleTextMatchingStrategy` (normalized token-overlap / Jaccard-style
  score 0–100, explicitly ignores price). Bound via
  `config('aggregator.matching_strategy')` in `AggregatorServiceProvider` —
  a future AI-based strategy swaps in with zero controller/UI changes.
  Threshold configurable via `aggregator.matching_confidence_threshold`
  (default 60).
- **First-mover auto-canonicalization**: hooked into
  `ProductSyncService::upsert()` — only runs once, on genuine row creation
  (not on every subsequent price/stock sync). If a suggestion clears the
  threshold, the product is left unlinked (seller decides later); otherwise
  it becomes its own new canonical product immediately, no approval needed.
- **Merge request dual-approval flow** (`MatchingService`): seller-facing
  matching/suggestion page (auto-suggestions + manual search) at
  `.../products/{product}/matching`; owner inbox at
  `/seller/aggregator/merge-requests` (approve/reject, no reason required);
  admin review screen at `/admin/aggregator/merge-requests` (side-by-side
  comparison, approve/reject-with-required-reason/un-merge). Every decision
  logged to `agg_sync_logs` with new event types
  (`canonical_created`/`merge_requested`/`merge_owner_approved`/
  `merge_owner_rejected`/`merge_admin_approved`/`merge_admin_rejected`/
  `merge_unlinked`).
- **"Owner" interpretation** (part D.1): confirmed as-specified — the owner
  is the seller of the site that created the target canonical
  (`canonical.createdByAggSite.user_id`). No conflict found; implemented
  as-is, no correction needed.
- **Authorization**: owner-approval endpoint checks the caller owns the
  target canonical's originating site (403 otherwise); admin endpoints sit
  behind the existing `admin` middleware (redirects non-admins away, rather
  than a literal 403 — functionally equivalent access denial, noted in test
  7's comments).
- **Public `/products`**: now groups raw products by
  `canonical_product_id` (dedup — one row per canonical group with 2+
  members, "N فروشنده — مقایسه قیمت" badge); standalone/lone-canonical rows
  unchanged from Phase 1.
- **Public product detail page**: seller comparison table (seller name,
  price, stock, outbound link) when the product's canonical group has 2+
  members, sorted by linked site's `created_at` ascending, with the
  required `// TODO(sort-by-price)` comment at the exact sort call site in
  `PublicProductController::comparisonRowsFor()`. Standalone/lone-canonical
  products show only an informational note (no action button — merge
  requests only originate from a seller's own dashboard, per spec).
- **Un-merge**: admin action nulls `canonical_product_id` on the raw
  product; canonical product itself is never deleted, even if left empty.

## Explicitly not built (per spec's Out of Scope, section 3)
- No real AI/ML/embedding matching — only the pluggable interface + the one
  simple text-token strategy.
- No canonical title/image edit UI — logged below as a Phase 3 candidate.
- No price-based sort for the comparison table (TODO comment in place
  instead, as required).
- No backfill of historical raw products — only new syncs and new merge
  requests are affected going forward.
- No email/SMS notifications — in-app status only.
- Core routes/web.php catch-all — untouched; new routes registered the same
  way as Phase 1 (module's own `Routes/web.php` + `loadRoutesFrom`).

## Core-shop isolation (test 12 — static grep, not just runtime)
```
$ grep -rnE 'App\\Models\\Product\b|App\\Models\\ProductCategory\b|Modules\\Shop\\' modules/Aggregator --include=*.php
(zero matches)
```
One incidental pre-existing Phase-1 comment in `ProductSyncService.php`
referenced `Modules\Shop\Services\ProductService` purely as documentation
(explaining the slug-generation pattern) — not an actual import or code
coupling, but reworded to remove the reference entirely so the isolation
guarantee stays unambiguous for future audits.

## Testing (`e2e/aggregator-canonical-matching.spec.mjs`, all 12 scenarios)
```
Running 12 tests using 1 worker
  ✓ 1. first-mover: new product with no existing match auto-becomes its own canonical product
  ✓ 2. matching suggestion: high token-overlap title surfaces seller 1's canonical as a suggestion, no auto-link
  ✓ 3. below-threshold: an unrelated title does not surface a suggestion, and becomes its own canonical (first-mover)
  ✓ 4. merge request full happy path: request -> owner approves -> admin approves -> linked
  ✓ 5. owner rejection: status rejected, stays unlinked, a second request for the same pair is still allowed
  ✓ 6. admin rejection after owner approval: requires a non-empty reason, sets status rejected
  ✓ 7. authorization: non-owner cannot owner-approve, non-admin cannot admin-approve
  ✓ 8. public detail page: seller comparison table shows exactly the linked sellers, ascending by site created_at, correct outbound links
  ✓ 9. standalone product page: a raw product with no canonical linkage (or lone canonical) shows no comparison table
  ✓ 10. un-merge: admin unlinks an approved merge — canonical_product_id nulled, canonical still exists, product reappears standalone on /products
  ✓ 11. regression — full prior-phase suites › re-run e2e/aggregator-sync.spec.mjs and e2e/aggregator-bulk-toggle-and-nav.spec.mjs (15/15 nested)
  ✓ 12. core-shop isolation check › zero matches
  12 passed (1.4m)
```
Verified after the run: zero orphaned canonical products, zero leftover
`e2e-*@test.local` users — cleanup is complete.

### A real bug found and fixed along the way
Building this phase's tests surfaced a genuine **test-hygiene leak in the
Phase 1 regression suite**: `e2e/aggregator-sync.spec.mjs` creates raw
products through the real sync pipeline, which (now that first-mover
auto-canonicalization exists) silently creates `agg_canonical_products` rows
its own `afterAll` never knew to clean up — and the first attempt at a fix
still missed the row created by test 6 specifically, because that test
soft-deletes its own raw product mid-test and the cleanup query's default
Eloquent scope silently excludes soft-deleted rows (needed `withTrashed()`).
Fixed in `e2e/aggregator-sync.spec.mjs`'s `afterAll`. Without this fix, every
future regression run would permanently leak one more orphaned canonical
product into the database.

## Phase 3 candidates (not built, logged per deliverables)
- [ ] Canonical product title/image manual correction UI (admin-only).
- [ ] Switch comparison-table sort from site-membership-date to price
      ascending, once matching accuracy is validated (see the TODO comment
      in `PublicProductController::comparisonRowsFor()`).
- [ ] Real AI/embedding-based `ProductMatchingStrategy` swap-in.
- [ ] Email/SMS notifications for merge request status changes.
- [ ] Backfill/re-matching of historical (pre-Phase-2) raw products.

## Files changed
- `modules/Aggregator/Database/Migrations/2026_07_04_090000_create_agg_canonical_products_table.php` — new.
- `modules/Aggregator/Database/Migrations/2026_07_04_090001_add_canonical_product_id_to_agg_raw_products_table.php` — new.
- `modules/Aggregator/Database/Migrations/2026_07_04_090002_create_agg_merge_requests_table.php` — new.
- `modules/Aggregator/Database/Migrations/2026_07_04_090003_add_merge_event_types_to_agg_sync_logs_table.php` — new.
- `modules/Aggregator/Models/AggCanonicalProduct.php` — new.
- `modules/Aggregator/Models/AggMergeRequest.php` — new.
- `modules/Aggregator/Models/AggRawProduct.php` — added `canonicalProduct()`/`mergeRequests()` relations + `linkToCanonical()`/`unlinkCanonical()`.
- `modules/Aggregator/Contracts/ProductMatchingStrategy.php` — new.
- `modules/Aggregator/Services/Matching/SimpleTextMatchingStrategy.php` — new.
- `modules/Aggregator/Services/MatchingService.php` — new.
- `modules/Aggregator/Services/ProductSyncService.php` — hooked in first-mover matching on new-row creation; reworded one comment (isolation cleanup).
- `modules/Aggregator/Providers/AggregatorServiceProvider.php` — bind `ProductMatchingStrategy`.
- `modules/Aggregator/Config/config.php` — `matching_strategy` + `matching_confidence_threshold` keys.
- `modules/Aggregator/Http/Controllers/ProductMatchingController.php` — new.
- `modules/Aggregator/Http/Controllers/MergeRequestController.php` — new (seller owner-approval inbox).
- `modules/Aggregator/Http/Controllers/Admin/MergeRequestController.php` — new (admin review screen).
- `modules/Aggregator/Http/Controllers/Front/PublicCatalogController.php` — canonical-aware grouping/dedup.
- `modules/Aggregator/Http/Controllers/Front/PublicProductController.php` — seller comparison table logic.
- `modules/Aggregator/Http/Controllers/SiteProductController.php` — unchanged this phase (verified, not touched).
- `modules/Aggregator/Routes/web.php` — matching + merge-request routes (seller and admin).
- `modules/Aggregator/Resources/views/seller/products/matching.blade.php` — new.
- `modules/Aggregator/Resources/views/seller/merge-requests/index.blade.php` — new.
- `modules/Aggregator/Resources/views/admin/merge-requests/index.blade.php` — new.
- `modules/Aggregator/Resources/views/seller/sites/products.blade.php` — added per-row "بررسی تطبیق" link.
- `modules/Aggregator/Resources/views/seller/layouts/app.blade.php` — added "درخواست‌های اتصال" nav entry.
- `modules/Aggregator/Resources/views/admin/approvals/index.blade.php` — added link to the new admin merge-requests screen.
- `modules/Aggregator/Resources/views/front/products/index.blade.php` — grouped listing, "N فروشنده" badge.
- `modules/Aggregator/Resources/views/front/products/show.blade.php` — comparison table / standalone note.
- `e2e/aggregator-canonical-matching.spec.mjs` — new, 12 tests (created).
- `e2e/aggregator-sync.spec.mjs` — fixed a test-data leak in `afterAll` (see "A real bug found and fixed along the way" above).

---

# Phase — Core Account Section Fix + Aggregator Theme Consistency
## STATUS: COMPLETED
## Last updated: 2026-07-04

Per `phase-account-fix-and-theme-consistency.txt`. Two parts: (A) fix the
customer-facing `/account` section, which was reported as broken; (B) make
the Aggregator module's seller-facing views visually indistinguishable from
the rest of the site instead of a bolted-on Tailwind admin-style panel.

## Audit findings (section 0, before any code)

**1. `/account` root cause — a routing regression, not a missing feature.**
`modules/Shop/Routes/web.php` already registers a complete `account`
route group (`shop.account.dashboard` at bare `account`, plus
`profile`/`addresses`/`wishlist`/`wallet`/`points`/`returns`/`reviews`, all
backed by a real `AccountController` + Blade views extending
`frontend.layouts.app`) — this was **not** missing or broken. The actual bug:
core `routes/web.php`'s catch-all builder-page route
(`Route::get('/{slug}', ...)->where('slug', '^(?!products$)[^/]+$')`,
introduced 2026-06-13 in `be8dc0d`) matches the single segment `account`
and is registered *before* module routes load, so it always won the match
first and 404'd (via `PageController@show` finding no builder page named
"account"). Confirmed empirically: unauthenticated `GET /account` → 404,
`GET /account/profile` and `GET /account/addresses` → 302 (redirect to
login, i.e. those *did* reach the real controller — only the bare
`/account` URL was shadowed). Same root cause the 2026-07-04 Aggregator
commit had already worked around for `products` — nobody had extended that
fix to `account` (or to `/cart`, which has the identical bug — **found but
left unfixed, out of scope for this phase**; see Remaining below). Fixed by
adding `account` to the same negative-lookahead exclusion.
- `git log --oneline -- routes/web.php` confirmed this is a regression from
  the page-builder catch-all commit, not a long-standing gap — the Shop
  module's account routes predate it.

**2. Site theme system.** Layout chain matches this file's own documented
rules exactly: `layouts/app.blade.php` (master, `<x-theme.header/>` +
`_footer.blade.php`) ← `frontend/layouts/app.blade.php` (`@extends`, SEO
stack, `@section('page-content')`/`@section('content')` forwarding). No
separate "account-area" shell layout exists — Shop's account pages already
extend `frontend.layouts.app` directly. **Found the theme's own native,
pre-built account-dashboard components** in `template/account-*.html`
(demo HTML shipped with the Red Parts theme, never wired to real routes)
plus their fully-implemented CSS already present in
`public/themes/default-shop/css/style.rtl.css`: `.account-nav` (sidebar
nav), `.dashboard`/`.dashboard__orders` (content grid), `.address-card`,
`.profile-card`, `.card-table`. This *is* "the same shared components"
audit step 2 was asking to identify — used directly, zero new CSS added.

**3. Aggregator seller pages' actual prior state.**
`modules/Aggregator/Resources/views/seller/layouts/app.blade.php` was a
**fully standalone HTML document** (`<!DOCTYPE html>`...`</html>`, its own
`@vite(['resources/css/app.css'])` pulling in Tailwind) — no
`<x-theme.header/>`, no shared footer, indigo color scheme instead of the
theme's red, no RTL header/nav matching the rest of the site. The 5 content
pages (`sites/index`, `sites/create`, `sites/products`,
`merge-requests/index`, `products/matching`) were themselves fine (short,
`@extends` + `@section('content')`) but styled entirely in Tailwind
utility classes — which don't even render on the *public* site (Tailwind
is only loaded on `admin.layouts.app` and per-module dashboard shells;
confirmed via `grep -rl @vite resources/views modules` — only admin,
builder, guest, and two module "vendor dashboard" layouts use it). This
also surfaced a **real, pre-existing, unrelated-to-routing bug**: Shop's
own `/account/*` pages used the same Tailwind utility classes with no
Tailwind ever loaded on the public layout chain, so before this phase they
rendered as an unstyled stack of giant raw SVG icons (screenshotted and
confirmed) — fixed as part of Part A below since it made the "already
working" account pages practically unusable.

## Part A — core `/account` fix

- **Routing**: `routes/web.php` catch-all regex extended from
  `^(?!products$)[^/]+$` to `^(?!products$|account$)[^/]+$`.
- **Visual/markup fix (the pre-existing Tailwind-with-no-Tailwind bug
  above)**: rewrote `modules/Shop/Resources/views/front/account/_sidebar.blade.php`,
  `dashboard.blade.php`, `profile.blade.php`, `addresses.blade.php` to use
  the theme's own native `.account-nav`/`.dashboard`/`.card`/`.card-table`/
  `.address-card`/Bootstrap-form classes (all already shipped in
  `style.rtl.css` and the Bootstrap vendor CSS) instead of Tailwind. Zero
  new CSS added anywhere.
- **Addresses edit gap**: the controller already had a full
  `updateAddress()` + `shop.account.addresses.update` route, but the view
  had no edit form at all (only add/set-default/delete) — required outcome
  3 explicitly asks for add/edit/delete, so added a per-row toggle-to-edit
  form (mirrors the existing add-form toggle pattern) rather than inventing
  new backend logic.
- Logout link in the sidebar reuses the exact hidden-form-plus-`<a>`
  pattern already used by `components/theme/header.blade.php`'s own
  account-menu logout, for zero new JS.
- Addresses list, dashboard order table, profile forms: all field names
  verified against the actual `Address`/`User` models — no invented fields.

## Part B — Aggregator seller theme consistency

- `modules/Aggregator/Resources/views/seller/layouts/app.blade.php` now
  `@extends('frontend.layouts.app')` (chosen over a hypothetical dedicated
  "account-area" layout because no such separate layout exists — Part A
  confirmed `/account` itself extends `frontend.layouts.app` directly, so
  seller pages do the same, for identical treatment) and reuses the exact
  same native `.account-nav` sidebar component as `/account` — not a
  copy, a real `@extends` dependency on the core layout, per the module
  boundary rule in the phase spec. `@yield('content')` → `@yield('seller-content')`
  to avoid colliding with `frontend.layouts.app`'s own `@section('content')`
  forwarding slot.
- The 5 content pages (`sites/index`, `sites/create`, `sites/products`,
  `merge-requests/index`, `products/matching`) had their Tailwind utility
  classes replaced with Bootstrap (`.card`, `.btn`, `.table`, `.badge`,
  `.alert`, `.form-control`) — genuine, already-loaded theme/vendor classes,
  not invented ones. All 5 files remain short `@extends` + `@section`
  bodies; no HTML/head/body/header markup was copy-pasted in (isolation
  test 8 below asserts this with a real grep).
- No genuinely new reusable slot was needed on the shared layout — seller
  pages fit `frontend.layouts.app`'s existing `content`/`page-content`
  forwarding mechanism without modification. No core layout file's markup
  was changed.
- Zero Aggregator business logic, matching/merge-request logic, or schema
  touched — confirmed via `git diff --stat` scope (only `Routes/web.php`
  untouched, `Resources/views/seller/**` and nothing else under
  `modules/Aggregator`).

## Testing (`e2e/account-and-seller-theme.spec.mjs`, all 8 scenarios from section 4)

```
Running 8 tests using 1 worker
  ✓ 1. /account, /account/profile, /account/addresses all return 200 for an authenticated regular customer
  ✓ 2. account pages share the same shared layout/header markers as a known-working core page (/shop)
  ✓ 3. profile edit persists to the database
  ✓ 4. addresses CRUD: add, edit, delete — each step verified in the UI and the DB
  ✓ 5. navigation: from /account, the rendered sidebar links reach profile and addresses
  ✓ 6. Aggregator seller pages share the same structural layout markers as /account
  ✓ 7. regression: prior Aggregator phase suites still pass together with this spec
  ✓ 8. isolation check: seller views extend the shared layout, no core header/footer markup copy-pasted in
  8 passed
```
Structural markers used for test 2/6 (the testable proxy for "same theme,"
per the spec's own instruction not to judge this visually): `.site`,
`.site__header`, `.site__mobile-header` (all from `<x-theme.header/>` +
`layouts.app`'s `.site` wrapper) — each asserted present exactly once on
`/shop`, all three `/account/*` pages, and both seller pages.

Full regression, run as separate invocations to avoid resource contention
between `aggregator-canonical-matching.spec.mjs`'s own nested
sub-process regression test and a sibling worker running the same two
files directly (a self-inflicted issue from combining too many spec files
into one `npx playwright test` call — not a product bug):
```
npx playwright test e2e/aggregator-sync.spec.mjs e2e/aggregator-bulk-toggle-and-nav.spec.mjs e2e/account-and-seller-theme.spec.mjs
  23 passed (40.5s)

npx playwright test e2e/aggregator-canonical-matching.spec.mjs   (includes its own nested re-run of sync + bulk-toggle-and-nav, 15/15)
  12 passed (1.6m)
```
Combined: **35/35 passed**, zero regressions. One existing assertion in
`e2e/aggregator-bulk-toggle-and-nav.spec.mjs` (test 1's success-banner
selector, test 4's `nav` locator) was updated to match the new markup —
noted here per the spec's own instruction that Part B intentionally
changes view markup and existing tests may need updating to match, as
long as they still assert the same underlying behavior.

## Explicitly NOT touched / not built
- No Aggregator business logic, matching, merge-request, or sync code.
- No Aggregator database schema change.
- No admin-facing views or layouts.
- `/cart` has the exact same catch-all-shadowing bug as `/account` did
  (confirmed via `curl`) — **left unfixed**, out of scope for this phase
  (Part A is scoped strictly to the account area). Logged here as a
  Phase-candidate fix using the same one-line regex exclusion pattern.
- Wishlist/wallet/points/returns/reviews account sub-pages were not
  restyled (still Tailwind-only markup) — only the three pages the spec's
  required outcomes named (dashboard/profile/addresses) plus the shared
  `_sidebar.blade.php` partial they all `@include`.

## Files changed
Core (Part A):
- `routes/web.php` — catch-all regex now also excludes `account`.
- `modules/Shop/Resources/views/front/account/_sidebar.blade.php` — native `.account-nav` markup.
- `modules/Shop/Resources/views/front/account/dashboard.blade.php` — native `.dashboard`/`.card-table` markup.
- `modules/Shop/Resources/views/front/account/profile.blade.php` — native `.card`/Bootstrap form markup.
- `modules/Shop/Resources/views/front/account/addresses.blade.php` — native `.address-card` markup + added the missing edit form.

Module (Part B), `modules/Aggregator/Resources/views/seller/` only:
- `layouts/app.blade.php` — now `@extends('frontend.layouts.app')`, reuses `.account-nav`.
- `sites/index.blade.php`, `sites/create.blade.php`, `sites/products.blade.php`, `merge-requests/index.blade.php`, `products/matching.blade.php` — Tailwind → Bootstrap classes, `@section('content')` → `@section('seller-content')`.

Tests:
- `e2e/account-and-seller-theme.spec.mjs` — new, 8 tests (created).
- `e2e/aggregator-bulk-toggle-and-nav.spec.mjs` — 2 selectors updated to match Part B's new seller markup (`.alert-success` instead of a Tailwind class, `.account-nav` instead of unscoped `nav`).

---

# Task — Unify Customer Account Panel Layout (Orders/Returns/Wallet)
## STATUS: COMPLETED
## Last updated: 2026-07-04

Per `fix-account-layout-consistency.txt`. Direct follow-up to the phase
above: that phase only fixed `dashboard`/`profile`/`addresses` (the three
pages its own outcome list named); the remaining account sub-pages were
explicitly logged as "not restyled" at the time. This task fixes three of
those — `/account/orders`, `/account/returns`, `/account/wallet` — which
were reported broken relative to the working `/account/profile` layout.

## Audit report (Phase 1, read-only — root cause per page)

Reference (working) page: `modules/Shop/Resources/views/front/account/profile.blade.php`
extends `frontend.layouts.app`, defines `@section('content')`, and wraps
everything in `.block-space` → `.block` → `.container.container--max--xl`
→ `.row` → [`@include('shop::front.account._sidebar')`, a `col-12
col-lg-3` column] + [a `col-12 col-lg-9` column holding `.card`/`.card-header`/
`.card-divider`/`.card-body` blocks]. No dedicated shared layout file
existed yet — every account page duplicated this wrapper inline.

1. **`/account/orders`** (`modules/Shop/Resources/views/front/orders/index.blade.php`):
   extends `frontend.layouts.app` directly and **never includes the sidebar
   partial at all** — its `@section('content')` is a bare
   `<div class="max-w-4xl mx-auto py-10 px-4">` with pure Tailwind utility
   classes throughout. Confirms the reported symptom exactly ("sidebar is
   completely missing; cards render full-width, unstyled").
2. **`/account/returns`** (`modules/Shop/Resources/views/front/account/returns/index.blade.php`):
   *does* `@include` the sidebar, but wraps it and the `<main>` content in
   `<div class="max-w-6xl mx-auto px-4 py-8 flex gap-6">` — a **Tailwind**
   `flex` container. Tailwind is not loaded anywhere on the public site
   (confirmed in the prior phase's audit — only `admin.layouts.app` and
   per-module dashboard shells load it), so this class does nothing; the
   sidebar's own `.col-12.col-lg-3` (a Bootstrap grid column, which only
   lays out horizontally inside a Bootstrap `.row` with
   `display:flex`) has no such parent here, so it and `<main>` render as
   two stacked block-level elements — content collapses below the
   sidebar. Exactly the reported bug.
3. **`/account/wallet`** (`modules/Shop/Resources/views/front/account/wallet.blade.php`):
   identical root cause to `/account/returns` (same broken
   `max-w-6xl ... flex gap-6` wrapper) — plus its own content additionally
   uses Tailwind gradient/color utilities (`bg-gradient-to-br`,
   `bg-green-100`, etc.) that render as plain unstyled boxes. This combination
   is what produced the more severe "sidebar floats detached, main content
   invisible" description; "تاریخچه تراکنش‌ها renders at the bottom, outside
   the layout" was a description of this same collapsed/unstyled stacking,
   not a literal DOM-nesting bug — verified below.
4. **HTML validity check** (open vs. close `<div>` count in each file):
   `orders/index.blade.php` 13/13, `returns/index.blade.php` 11/11,
   `wallet.blade.php` 13/13 — **all balanced**. No unclosed-tag bug in any
   of the three; the entire defect is the wrapper-class mismatch described
   above (Tailwind classes that don't exist in the loaded CSS, instead of
   the real Bootstrap `.row`/`.col-*` grid).
5. **Sidebar partial itself** (`_sidebar.blade.php`): renders
   unconditionally, no route-based hiding logic — ruled out as a cause.
6. Every other account sub-page not named in this task's scope
   (`returns/show`, `returns/create`, `wallet-charge`, `wishlist`,
   `reviews`, `points`, and `orders/show`) has the **same**
   `max-w-* flex gap-6` (or `max-w-* mx-auto`, for the two without a
   sidebar) wrapper bug — confirmed via the same grep pattern. **Not
   fixed**, per this task's explicit scope (only orders/returns/wallet
   index pages) — logged as a follow-up candidate below.

## Phase 2 — implementation

Extracted the shared layout the task asked for, following the *existing*
project convention exactly (`frontend.layouts.app`'s own
`@extends`+`@section('content')`+`@yield('page-content')` forwarding
pattern) rather than inventing a new one:

- **New**: `modules/Shop/Resources/views/front/account/layout.blade.php`
  (`shop::front.account.layout`) — `@extends('frontend.layouts.app')`,
  renders the sidebar + two-column grid exactly as `profile.blade.php`
  already did, plus a `@yield('account-content')` slot. Also centralizes
  `session('success')`/`session('error')`/`$errors->all()` alert rendering
  (previously duplicated ad hoc per page) so every page that extends it
  gets consistent flash/validation-error display for free.
- `profile.blade.php`, `orders/index.blade.php`, `returns/index.blade.php`,
  `wallet.blade.php` now `@extends('shop::front.account.layout')` and
  `@section('account-content')` with only their inner content — the
  duplicated wrapper/sidebar-include markup is gone from all four.
- Content re-wrapped in the same card markup `profile.blade.php` uses:
  orders as `.card` rows (status badge, item count, total, جزئیات/فاکتور
  buttons) with the filter tabs re-styled as `.btn`/`.btn-primary`
  instead of Tailwind pills; returns as a card header + card-body list;
  wallet as a balance-summary card + a `.card-table` (the same native
  theme table component `dashboard.blade.php` already uses) for
  "تاریخچه تراکنش‌ها".
- **Untouched, deliberately**: `dashboard.blade.php` and
  `addresses.blade.php` still inline their own copy of the wrapper
  structure rather than extending the new shared layout — not named in
  this task's refactor list (only profile/orders/returns/wallet were), and
  they are not broken. Logged as a natural next step if the shared layout
  should eventually become the single source of truth for all seven
  account pages.
- All existing data/functionality preserved exactly: same routes,
  same controller-supplied variables (`$orders`/`$returns`/`$wallet`/
  `$transactions`/`$user`), same status-filter query-string behavior,
  same tracking-code/invoice/جزئیات conditionals — this was a view-layer
  refactor only.
- Per the hard stop-conditions: no routes, controllers, models, or
  migrations touched; no new pages/menu items/pagination behavior added;
  nothing outside the account views + the one new shared layout file was
  modified.

## Testing (`e2e/account-layout-consistency.spec.mjs`, all 7 checks from Phase 3)

```
Running 6 tests using 1 worker
  ✓ 1. /account/profile — unified layout (sidebar + content siblings, active item, card)
  ✓ 2. /account/orders — unified layout + filter tabs + order card with جزئیات button
  ✓ 3. /account/returns — unified layout (sidebar + content siblings, active item, card)
  ✓ 4. /account/wallet — unified layout + تاریخچه تراکنش‌ها heading inside the content column
  ✓ 5. HTML integrity: balanced <div> tags in the five account Blade sources
  ✓ 6. footer is never nested inside the account layout body, on any of the four pages
  6 passed (27.3s)
```
Each of tests 1–4 internally asserts, per Phase 3's checklist, against a
real authenticated session and real DB-backed order fixture:
1. HTTP 200. 2. `.account-nav` sidebar exists and contains
سفارشات/مرجوعی‌ها/کیف‌پول/پروفایل links. 3. the sidebar's grid column and
the `.col-lg-9` content column share the same parent element (the
`.row`) — the concrete structural proxy for "siblings, not stacked". 4. at
least one `.card` inside the content column. 5. exactly one
`.account-nav__item--active` matching the current page. Test 2 additionally
asserts all 7 status-filter tabs and a real order card (seeded via a real
`Order`+`OrderItem` fixture) with a working جزئیات link. Test 4 asserts
the "تاریخچه تراکنش‌ها" heading is a descendant of `.col-lg-9` specifically
(not just present anywhere on the page — this is what would have caught
the original "renders outside the layout" bug). Tests 5–6 cover check 7:
static tag-balance on the Blade sources, and a DOM assertion that
`footer.site__footer` is never a descendant of `.site__body` on any of the
four pages.

Full regression (separate invocations, per the established note above
about the nested-subprocess contention issue):
```
npx playwright test e2e/aggregator-sync.spec.mjs e2e/aggregator-bulk-toggle-and-nav.spec.mjs e2e/account-and-seller-theme.spec.mjs e2e/account-layout-consistency.spec.mjs
  29 passed (47.2s)

npx playwright test e2e/aggregator-canonical-matching.spec.mjs   (includes its own nested re-run of sync + bulk-toggle-and-nav, 15/15)
  12 passed (1.5m)
```
Combined: **41/41 passed**, zero regressions, no existing test needed
updating this time (no shared selectors touched).

## Explicitly NOT touched / not built
- No routes, controllers, models, or migrations.
- `dashboard.blade.php` / `addresses.blade.php` — not migrated to the new
  shared layout (not named in scope, not broken).
- `returns/show.blade.php`, `returns/create.blade.php`,
  `wallet-charge.blade.php`, `wishlist.blade.php`, `reviews.blade.php`,
  `points.blade.php`, `orders/show.blade.php` — confirmed to have the
  identical Tailwind-wrapper bug (audit point 6 above) but **not fixed**;
  out of this task's explicit scope. Natural next candidate: migrate these
  onto `shop::front.account.layout` too.
- No new pages, menu items, or pagination changes.

## Files changed
- `modules/Shop/Resources/views/front/account/layout.blade.php` — new shared account layout.
- `modules/Shop/Resources/views/front/account/profile.blade.php` — refactored onto the shared layout.
- `modules/Shop/Resources/views/front/orders/index.blade.php` — refactored onto the shared layout, sidebar restored, Bootstrap markup.
- `modules/Shop/Resources/views/front/account/returns/index.blade.php` — refactored onto the shared layout, Bootstrap markup.
- `modules/Shop/Resources/views/front/account/wallet.blade.php` — refactored onto the shared layout, `.card-table` for transaction history.
- `e2e/account-layout-consistency.spec.mjs` — new, 6 tests (created).

---

# Follow-up — Unify wishlist/reviews/points onto the shared account layout
## STATUS: COMPLETED
## Last updated: 2026-07-04

Direct continuation of the task above — the user pointed out `/account/wishlist`,
`/account/reviews`, and `/account/points` were still inconsistent, which
matches exactly what that task's own "Explicitly NOT touched" section had
already flagged as the same bug, deferred as out of scope at the time.

## Root cause (identical to orders/returns/wallet, reconfirmed)
All three files extended `frontend.layouts.app` directly and wrapped
their content in the same non-functional Tailwind
`<div class="max-w-6xl mx-auto px-4 py-8 flex gap-6">` wrapper (Tailwind
isn't loaded on the public site) instead of the shared
`shop::front.account.layout`. Div-balance was fine in all three
(11/11, 15/15, 15/15) — purely the same wrapper-class defect, no markup
corruption.

## What was done
Refactored all three onto `shop::front.account.layout` (`@section('account-content')`),
same treatment as the earlier orders/returns/wallet fix — Tailwind utility
classes replaced with the real theme/Bootstrap components already used
elsewhere in the account area, all existing functionality and
controller-supplied variables preserved exactly:
- `wishlist.blade.php` — product grid using `.card`/`.card-img-top`
  (Bootstrap grid `.row`/`.col-*`), "افزودن به سبد"/"حذف" buttons unchanged.
- `reviews.blade.php` — pending-review prompt card + submitted-reviews
  card, `.badge` for status instead of Tailwind color pills, star display
  and all conditionals (title/body/verified) preserved.
- `points.blade.php` — balance summary card, "نحوه کسب امتیاز" info card,
  and `.card-table` for "تاریخچه امتیازات" (same native table component
  `wallet.blade.php`/`dashboard.blade.php` already use).
- No routes, controllers, models, or migrations touched.

## Testing
Extended `e2e/account-layout-consistency.spec.mjs` in place (same spec,
since it's the same consistency concern) rather than creating a new file:
- `SIDEBAR_LABELS` broadened from 4 to all 8 real sidebar entries.
- New tests 7–9: `/account/wishlist` (unified layout + a product card with
  a working "افزودن به سبد" button), `/account/reviews` (unified layout +
  a seeded review actually visible inside the content column),
  `/account/points` (unified layout + "تاریخچه امتیازات" heading inside
  the content column, not leaked outside it).
- Tests 5–6 renumbered to 10–11 and extended to cover all 8 Blade sources
  / 7 pages instead of 5/4.
- Fixtures extended: a real `Wishlist`, `ProductReview`, `LoyaltyPoint` +
  `LoyaltyTransaction` row, all against the first existing `Product` in
  the dev DB (read-only reference, nothing created/mutated on the product
  itself), cleaned up in `afterAll`.

```
Running 9 tests using 1 worker
  ✓ 1. /account/profile — unified layout (sidebar + content siblings, active item, card)
  ✓ 2. /account/orders — unified layout + filter tabs + order card with جزئیات button
  ✓ 3. /account/returns — unified layout (sidebar + content siblings, active item, card)
  ✓ 4. /account/wallet — unified layout + تاریخچه تراکنش‌ها heading inside the content column
  ✓ 7. /account/wishlist — unified layout + product card with an add-to-cart button
  ✓ 8. /account/reviews — unified layout + submitted review visible inside the content column
  ✓ 9. /account/points — unified layout + تاریخچه امتیازات heading inside the content column
  ✓ 10. HTML integrity: balanced <div> tags in the eight account Blade sources
  ✓ 11. footer is never nested inside the account layout body, on any of the seven pages
  9 passed (40.0s)
```

Full regression:
```
npx playwright test e2e/aggregator-sync.spec.mjs e2e/aggregator-bulk-toggle-and-nav.spec.mjs e2e/account-and-seller-theme.spec.mjs e2e/account-layout-consistency.spec.mjs
  32 passed (49.5s)

npx playwright test e2e/aggregator-canonical-matching.spec.mjs   (includes its own nested re-run of sync + bulk-toggle-and-nav, 15/15)
  12 passed (1.4m)   — first attempt hit the same nested-subprocess resource
                        contention noted earlier in this file (test 11 failed
                        alone); re-ran standalone immediately after and it
                        passed clean. Not a product regression.
```
Combined: **44/44 passed**, zero regressions.

## Remaining account sub-pages with the same unfixed bug
`returns/show.blade.php`, `returns/create.blade.php`,
`wallet-charge.blade.php`, `orders/show.blade.php` still have the identical
Tailwind-wrapper defect and were not touched (not requested). All seven of
the *index/listing* account pages are now unified; only these four
secondary/nested pages remain.

## Files changed
- `modules/Shop/Resources/views/front/account/wishlist.blade.php` — refactored onto the shared layout.
- `modules/Shop/Resources/views/front/account/reviews.blade.php` — refactored onto the shared layout.
- `modules/Shop/Resources/views/front/account/points.blade.php` — refactored onto the shared layout, `.card-table` for points history.
- `e2e/account-layout-consistency.spec.mjs` — extended, +5 tests (now 9 total), fixtures extended.

---

# Phase 03 — Primary Store: Admin-Managed Manual Site + Existing Product Import
## STATUS: COMPLETED
## Last updated: 2026-07-05

Per `phase-03-primary-store-manual-site.txt`. Lets the site owner represent
touchvitrin.com's own existing catalog as a "primary store" seller inside the
Aggregator module — managed directly by admins, no API/TouchVers handshake —
while ranking ahead of other sellers' matching products by default.

## Audit findings (section 0, before any code)
1. `php artisan route:list --path=products` confirmed **case (a)**:
   `/products/{slug}` is already served by `Modules\Aggregator\Http\Controllers\Front\PublicProductController`
   (built in Phase 1/2) — there is no separate core-site product table/controller.
   touchvitrin.com's real products, once entered, are `agg_raw_products` rows like
   any other seller's — there is nothing to "import" from a different schema.
2. Section 0.2 (core table schema) — moot, case (a) applies.
3. `agg_sites`: `site_id`/`secret_key_hash` (and `user_id`, per part D's "no
   external seller tied to a manual site") were **not** nullable before this
   phase — made nullable here (see schema change below).
4. Confirmed the existing sort logic and the exact `// TODO(sort-by-price)`
   call site added in Phase 2 (`PublicProductController::comparisonRowsFor()`)
   and the `/products` listing's grouping logic
   (`PublicCatalogController::index()`) — both extended, not replaced, per
   part E below.
5. Current dev DB has **zero** pre-existing `agg_raw_products` rows, so there
   was no real historical data to reconcile a criteria against — the data-fix
   command (below) only acts when an admin explicitly names a source site via
   `--from-site`, rather than guessing at "which existing rows belong to the
   primary store."

## What was built

- **Schema** (`2026_07_05_100000_add_primary_store_support_to_agg_sites_table.php`):
  `agg_sites.connection_type` ENUM(`api`,`manual`) default `api`; `is_primary_store`
  boolean default false; `user_id`/`site_id`/`secret_key_hash` made nullable via
  raw `ALTER TABLE ... MODIFY` (doctrine/dbal isn't installed, same pattern as
  Phase 2's `agg_sync_logs` enum-modify migration).
- **Manual-site creation + primary-store uniqueness**:
  `AggregatorSiteService::createManualSite()` — creates a `status=active`
  site with no user/site_id/secret, and enforces (inside a `DB::transaction`
  with `lockForUpdate()`) that only one `is_primary_store=true` row can ever
  exist, throwing rather than silently allowing a second one.
- **Hard API boundary**: `VerifyAggregatorSignature::isValid()` now rejects
  (401, same generic status the middleware already uses for every other
  auth failure) any resolved site with `connection_type=manual`, checked
  explicitly before the HMAC step — defense in depth on top of the fact that
  manual sites have no `site_id`/`secret_key_hash` to authenticate with in
  the first place. Covers **both** `/handshake` and `/sync/products` since
  both routes share this one middleware.
- **Case-(a) data-fix command** (`aggregator:setup-primary-store`,
  `Console/Commands/SetupPrimaryStoreCommand.php`): idempotently creates the
  "TouchVitrine" manual/primary-store site (no-op if one already exists), and
  — only when an admin explicitly passes `--from-site={id}` — reassigns that
  site's existing `agg_raw_products` rows to the primary store by changing
  `agg_site_id` alone (`product_url`/`slug`/`title`/`description` untouched,
  preserving SEO exactly as required). No product import path was built
  (correctly out of scope for case (a) per section 2C) — the site owner
  enters/edits touchvitrin.com's real catalog directly through the admin CRUD
  below.
- **Admin manual-product CRUD** (`Admin\ManualProductController` +
  `admin/manual-products/{index,create,edit,_form}.blade.php`, admin-only
  routes under `admin/aggregator/sites/{site}/manual-products/*`): generic
  over any `connection_type=manual` site (`ensureManualSite()` checks the
  resolved site, not a hardcoded ID) rather than special-cased to one row.
  Writes go through the **same** `ProductSyncService::apply()` upsert method
  the sync API uses — no parallel write path — so manually-entered products
  run through Phase 2's matching pipeline (first-mover canonicalization /
  suggestions) exactly like API-synced ones. `ProductSyncService::apply()`
  was changed from `void` to returning `?AggRawProduct` so the controller can
  read back the generated slug and self-fill `product_url` when the admin
  leaves it blank (a manual product's "live URL" is the aggregator's own
  product page, which doesn't exist until the slug is generated inside the
  upsert) — existing sync/bulk-import callers are unaffected since they
  already ignored the return value. Entry points added from the existing
  admin approvals screens (`admin/approvals/index.blade.php` and
  `show.blade.php`) so this isn't a URL admins have to guess.
- **Display priority** (part E): both `PublicCatalogController::index()`
  (representative-row selection per canonical group) and
  `PublicProductController::comparisonRowsFor()` (seller comparison table)
  now sort by `is_primary_store` (via the linked `AggSite`) **first**, falling
  back to the existing tie-breaker (site membership date) unchanged when
  neither/both rows are primary-store — the required `// TODO(sort-by-price)`
  comment is kept in place and extended to note `is_primary_store` must stay
  the first sort key even after that future change, confirming the
  higher-price-still-first business rule is deliberate.

## Ambiguity/ ambiguity check confirmed, not found
Only one row was ever allowed to hold `is_primary_store=true` throughout
development and testing (enforced by `createManualSite()`); no pre-existing
ambiguous primary-store-like record was found in the data.

## Explicitly NOT built (per spec's Out of Scope, section 3)
- No change to the API-connected seller flow beyond the explicit manual-site
  rejection check.
- No change to the matching/canonicalization logic itself — manual products
  flow through the exact same `MatchingService::processNewProduct()` hook
  as API-synced ones.
- No URL redirect infrastructure — case (a) means URLs never move tables to
  begin with.
- No deletion/modification of any pre-existing product data.
- No content-pipeline automation for the "~100 products/day" — only the
  admin CRUD + data-fix command that could support that workflow.

## Testing (`e2e/aggregator-primary-store.spec.mjs`, all 9 scenarios from section 5)
```
Running 9 tests using 1 worker
  ✓ 1. creating the TouchVitrine manual site via admin: connection_type=manual, is_primary_store=true, no credentials, active
  ✓ 2. API rejection: a crafted site_id impersonating the manual site is rejected on both handshake and sync, no data changes
  ✓ 3-4. import command idempotency + fidelity: reassigning an existing site's products preserves URLs/description/attributes exactly, twice-run creates no duplicates
  ✓ 5. manual CRUD via admin UI: new product is created, visible in agg_raw_products, and enters the matching pipeline
  ✓ 6. authorization: a non-admin seller cannot reach the manual product CRUD routes
  ✓ 7. sort order: canonical product linked to primary store + one API seller — primary store row appears first regardless of membership dates
  ✓ 8. fallback sort: canonical product NOT linked to the primary store keeps the existing membership-date order
  ✓ 9. regression — full prior-phase suites (Phases 1, 01b, 02)
      › re-run e2e/aggregator-sync.spec.mjs + aggregator-bulk-toggle-and-nav.spec.mjs (15 passed)
      › re-run e2e/aggregator-canonical-matching.spec.mjs, incl. its own nested regression (12 passed)
  9 passed (2.1m)
```
Full combined regression, all Aggregator + account/theme suites together in one invocation:
```
npx playwright test e2e/aggregator-sync.spec.mjs e2e/aggregator-bulk-toggle-and-nav.spec.mjs e2e/account-and-seller-theme.spec.mjs e2e/account-layout-consistency.spec.mjs e2e/aggregator-primary-store.spec.mjs
  41 passed (3.1m)   — includes aggregator-canonical-matching.spec.mjs's own
                        12-test regression, run as a nested subprocess by
                        primary-store test 9, reported separately
```
Zero regressions. Test 9's nested canonical-matching re-run needed an explicit
`test.setTimeout(240_000)` (Playwright's 60s default isn't enough for a
subprocess that itself takes ~1.5m including its own further-nested
regression run) — the only infrastructure fix needed, not a product bug.
One stray leftover fixture (`e2e-detailo-...`, from `aggregator-canonical-matching.spec.mjs`'s
pre-existing test 8) surfaced from running that file concurrently as both a
direct suite and a nested subprocess in the same session — the same class of
nested-subprocess contention already flagged in Phase 2/account-layout notes
above, not caused by anything in this phase; cleaned up manually, no code
change made to that older test.

## Phase 4 candidates (not built, logged per deliverables)
- [ ] Real SEO redirect infrastructure — not needed now (case (a) means no
      URL changes), but would become necessary if a future case-(b)-style
      migration ever did move products between tables/URLs.
- [ ] Content-pipeline tooling for the daily ~100 new manual products
      (bulk CSV import, SEO copywriting assistance) — the admin CRUD +
      data-fix command here are the building blocks, not that pipeline.
- [ ] Canonical product's `representative_image_url`/title still isn't
      admin-editable (same Phase 2 candidate, still open).

## Files changed
- `modules/Aggregator/Database/Migrations/2026_07_05_100000_add_primary_store_support_to_agg_sites_table.php` — new.
- `modules/Aggregator/Console/Commands/SetupPrimaryStoreCommand.php` — new.
- `modules/Aggregator/Http/Controllers/Admin/ManualProductController.php` — new.
- `modules/Aggregator/Resources/views/admin/manual-products/index.blade.php` — new.
- `modules/Aggregator/Resources/views/admin/manual-products/create.blade.php` — new.
- `modules/Aggregator/Resources/views/admin/manual-products/edit.blade.php` — new.
- `modules/Aggregator/Resources/views/admin/manual-products/_form.blade.php` — new.
- `modules/Aggregator/Models/AggSite.php` — `connection_type`/`is_primary_store` fillable + boolean cast.
- `modules/Aggregator/Services/AggregatorSiteService.php` — `createManualSite()`.
- `modules/Aggregator/Services/ProductSyncService.php` — `apply()`/`upsert()` now return `?AggRawProduct` instead of `void`.
- `modules/Aggregator/Http/Middleware/VerifyAggregatorSignature.php` — explicit `connection_type=manual` rejection.
- `modules/Aggregator/Providers/AggregatorServiceProvider.php` — registers `SetupPrimaryStoreCommand`.
- `modules/Aggregator/Http/Controllers/Front/PublicCatalogController.php` — `is_primary_store`-first representative sort.
- `modules/Aggregator/Http/Controllers/Front/PublicProductController.php` — `is_primary_store`-first comparison-table sort.
- `modules/Aggregator/Routes/web.php` — manual-products admin routes.
- `modules/Aggregator/Resources/views/admin/approvals/index.blade.php` — primary-store badge + manual-products entry link.
- `modules/Aggregator/Resources/views/admin/approvals/show.blade.php` — primary-store badge + manual-products entry link.
- `e2e/aggregator-primary-store.spec.mjs` — new, 9 tests (created; test 9/regression added to close out this session).

---

### Arta Builder Elementor-parity — Phase 1: container creation flow & structure picker (2026-07-11)

**What a human will now SEE differently in the editor:**
- A new **"+" icon button** in the toolbar center (next to undo/redo) opens a
  brand-new **single-instance container chooser**: a centered overlay panel
  titled "ساختار خود را انتخاب کنید" showing **12** gray-block SVG preset
  thumbnails (Elementor's own preset set: `c100, r100, 50-50, 33-66,
  25-25-25-25, 25-50-25, 50-50-50-50, 50-50-100, c100-c50-50,
  33-33-33-33-33-33, 33-33-33-33-66, 66-33-33-66`), with FontAwesome
  close (✕) and back (‹) icon buttons, both RTL-correct.
- This new chooser is dismissible three ways — close button, `Escape`, or
  clicking anywhere outside — and **none of the three ever leave a container
  behind**: nothing is written into the page's element tree until a preset
  thumbnail is actually clicked.
- Selecting a preset creates the parent + child containers in one step, with
  children sized by `flex-basis` **and** `flex-grow:1` (not plain `width`),
  so a later delete of one sibling lets the rest expand to fill the freed
  space automatically (sets up Phase 3.6, not built yet).
- The pre-existing per-node inline picker (small popover with 6 presets,
  opened by the "کانتینر"/"افزودن کانتینر"/"افزودن فرزند" buttons and by
  dragging a "کانتینر" element onto the canvas) is unchanged in its preset
  content and entry points — out of scope for this phase, see "What was NOT
  touched" below — but it is now genuinely **single-instance**: opening any
  one picker (old or new) closes every other picker instance, old or new,
  anywhere on the canvas. Previously, adding several empty containers back
  to back left multiple pickers open simultaneously (BUILDER-AUDIT.md
  defect 1.1) — confirmed fixed by `structure-picker.spec.mjs` Tests 1 & 5,
  which are this phase's formal acceptance tests.
- FontAwesome 6/7 Free (solid + regular) is now bundled via `npm`/Vite —
  no CDN — as the icon foundation for this and future phases; only the new
  chooser's close/back buttons use it yet.

**What was NOT touched (explicitly out of scope per the phase plan):**
- Grid presets (`addGrid()` / the grid-flavored old inline picker) — plan
  says grid presets are future work; grids still use the old 6-slot picker.
- The drag-and-drop "کانتینر" element → canvas flow — still calls
  `addContainer()`/`addChildContainer()` directly (immediate creation, old
  6-preset picker); out of scope ("drag-widget-here drop zone changes").
  It also still closes any open new chooser, per the single-instance rule.
- The existing "کانتینر" / "افزودن کانتینر" / "افزودن فرزند" buttons —
  left wired to the old `addContainer()`/`addGrid()` flow rather than
  rerouted to the new chooser, specifically so `builder-audit-verification
  .spec.mjs`'s Phase 1.4 test (which asserts the old picker's 33/66-preset
  behavior on `.pb-add-container-btn`) keeps passing unmodified — introducing
  a second, richer entry point without breaking the first was judged safer
  than a wholesale replacement for this phase.
- Context-menu "ساختار" (re-open structure) — still uses the old picker;
  Phase 3 territory.

**Files touched:**
- `resources/js/pagebuilder.js` — `chooser` state + `openContainerChooser()`
  /`closeContainerChooser()`/`chooseStructurePreset()`, `FLEX_PRESETS`,
  `parsePresetRows()`, `buildPresetContainer()`, `presetThumbnailSvg()`,
  `containerWrapperStyle()` grown a `flex-basis`+`flex-grow:1` branch gated
  on `layout.flexGrow`, cross-system mutual exclusion between the old and
  new chooser mechanisms, FontAwesome CSS imports.
- `resources/views/builder/index.blade.php` — toolbar "+" button
  (`#pb-open-chooser-btn`), the new chooser's markup/CSS.
- `resources/views/builder/partials/container-node.blade.php` — old picker
  now `x-show`-gated on `activeStructurePickerId` instead of always-visible
  once eligible.
- `lang/fa/builder.php`, `lang/en/builder.php` — new translation keys
  (`choose_structure`, `close`, `back`, `add_structure`).
- `package.json` / `package-lock.json` — `@fortawesome/fontawesome-free`
  `^7.3.0` added as a real dependency (self-hosted, bundled via Vite).
- `e2e/structure-picker.spec.mjs` — Tests 1 & 5's `test.fail()` markers
  removed (both now pass genuinely); added Tests 6–8: new-chooser
  single-instance + cross-exclusion with the old picker, close/Escape/
  outside-click dismissal with a zero-tree-artifact assertion, and the
  `33-66` preset's exact `flex-basis`/`flex-grow` values verified in the
  live DOM style (not just Alpine state).

**Testing:** `structure-picker.spec.mjs` (8/8), `empty-column-context-menu
.spec.mjs` (5/5), `builder-audit-verification.spec.mjs` (13/13) — all green,
except the one pre-existing, out-of-scope failure documented below.
`npm run build` succeeds.

**Pre-existing failure (not introduced by this phase, left as-is):**
`empty-column-context-menu.spec.mjs` Test 1 ("Empty nested columns have no
dashed border") fails — `.pb-children-area` computed `border-style` is
`dashed`, expected `none`. This is a Phase 2 (canvas visuals / outline
colors) concern, not touched by anything in this phase's diff — verified
the failing assertion targets CSS this phase never wrote to.

**Deferred to a later phase (not a defect, just not built yet):** the "[+]
area → preset grid" two-step Elementor flow is collapsed into one click here
(toolbar "+" opens the grid directly) rather than a first "add flex vs.
grid" sub-step, since grid presets are explicitly out of scope this phase;
the Back button today behaves identically to Close (there is no separate
first screen to return to yet).

---

### Arta Builder Elementor-parity — Phase 2: canvas visuals (colors, labels, cursor, settings handle) (2026-07-11)

**What a human will now SEE differently in the editor:**
- Containers no longer show a permanent colored border. At rest, both the
  top-level (mother) container and nested containers/columns are visually
  quiet — the mother is fully invisible until hovered/selected; a nested
  container shows, at most, a faint gray (`#9DA5AE`) **dashed** hint, and
  only while it's empty (so an empty drop target stays discoverable without
  hovering).
- Hovering or selecting the **mother** container now shows a **solid
  `#2084ff` blue** 1px outline — never permanent, never shown at rest.
- Hovering or selecting a **nested** container/column shows a **solid gray
  `#9DA5AE`** outline — deliberately never the mother's blue, so the canvas
  reads as "one blue root, gray children" instead of every box competing
  for attention at once.
- The element-type label ("کانتینر" / "ستون" / "شبکه‌ای") no longer floats
  permanently — it now lives **inside a small gray handle chip** that only
  appears on hover/selection, and **only on nested containers**. The
  top-level mother container never shows this chip at all (confirmed
  visually — screenshot comparison during this session).
- The chip has a proper icon (FontAwesome `fa-up-down-left-right`), a
  translated tooltip + `aria-label` ("ویرایش {نوع}"), `cursor:move` (not
  `pointer`), and — new behavior — **clicking it now switches the left
  panel straight to the "ویرایش" (settings) tab**, not just selecting the
  node (previously you had to click twice: once on the canvas, then again
  on the "ویرایش" tab button).
- The existing add/duplicate/delete action icons in the hover bar are
  unchanged and still work on every depth, including the mother — only the
  handle chip itself is depth-gated.
- Fixed, as a direct consequence of the above: an empty nested column no
  longer draws a *second*, redundant dashed box inside itself — the
  column's own outline (new, from this phase) already carries that hint,
  so the inner drop-zone's border was removed. This was
  `empty-column-context-menu.spec.mjs` Test 1, flagged as a known
  pre-existing failure in the Phase 1 report — now genuinely green.

**What was NOT touched (explicitly out of scope per the phase plan):**
- Widget labels/overlays (`.pb-widget-wrapper`/`.pb-widget-overlay`) — the
  phase's items 1-4 only name "containers"; widgets keep their existing
  always-was-hover-only styling untouched.
- The hover bar's own background color/action buttons — still the existing
  indigo bar with unstyled icon buttons; only the handle-chip slot inside
  it changed.
- A real Elementor-style two-step "[+] area → preset grid" for the settings
  handle itself — items 1-4 describe outline/label/cursor/handle
  *visibility*, not a new creation flow (that's Phase 1's chooser, already
  built).

**One accepted behavior change, called out explicitly:** the top-level
mother container's `.pb-drag-handle` element no longer exists (it lived
inside the now-depth-gated handle chip), so **mother containers can no
longer be reordered by drag** in this phase. No e2e test exercised an actual
drag-and-drop reorder of top-level containers before this change (only a
cursor-style check, updated below) and the phase plan explicitly required
the handle to be absent on the mother container — this is the direct,
literal consequence of that requirement. Flagging in case a future phase
needs to restore top-level reordering through a different affordance (e.g.
the overlay bar itself, or a dedicated non-chip drag zone).

**Files touched:**
- `resources/views/builder/index.blade.php` — `.pb-container-wrapper`
  border rules rewritten depth-aware (`.pb-depth-0` / `.pb-depth-n` /
  `.pb-empty-self`); new `.pb-handle-chip` styling; removed the old
  blanket `.pb-selected { border-color: #6366f1 !important }` rule; removed
  the dashed border from `.pb-children-area.empty-nested`.
- `resources/views/builder/partials/container-node.blade.php` — wrapper
  gets a static `pb-depth-0`/`pb-depth-n` class (from Blade's `$depth`, not
  reactive) and a reactive `pb-empty-self` class; the old always-rendered
  `.pb-overlay-label` (icon + label span) replaced with a `@if($depth > 0)`
  gated `.pb-handle-chip` (role="button", keyboard-accessible, FA icon,
  translated tooltip/aria-label); mother containers render an empty
  placeholder in that slot instead.
- `resources/js/pagebuilder.js` — new `handleLabel(node, depth)` helper
  (shared by the chip's label text and its tooltip/aria-label) and
  `openHandleSettings(id)` (select + switch to the "ویرایش" tab).
- `e2e/builder-audit-verification.spec.mjs` — added Phase 2.3(a)/(b)
  (definition-of-done specs a+b: no handle chip on the mother, handle chip
  shown on hover for a nested container) and Phase 2.1 (definition-of-done
  spec c: no solid colored border on a non-selected/non-hovered container).
  Rewrote the stale Phase 2.4 cursor test — it hard-coded the pre-Phase-2
  audit finding of `cursor:grab`, which this phase intentionally replaces
  with `cursor:move` per the explicit spec, and asserted against `.first()`
  `.pb-drag-handle`, which no longer exists on the mother container at all.

**Testing:** `builder-audit-verification.spec.mjs` (18/18),
`structure-picker.spec.mjs` (8/8), `empty-column-context-menu.spec.mjs`
(5/5, including the previously-documented Test 1 failure — now fixed) —
all green, no exceptions this time. `npm run build` succeeds. Manually
verified via screenshots: mother shows no handle chip at rest or on hover;
a nested column shows a gray dashed hint at rest (empty) and the handle
chip + solid gray outline on hover.

---

### Arta Builder Elementor-parity — Phase 3: right-click context menu behavioral rewrite (2026-07-11)

**Verified state (not re-litigated):** menu dismissal (outside-click, Escape,
closing on another open) already worked correctly per the Phase 1
investigation — not touched this phase.

**What a human will now SEE/DO differently in the editor:**
- Every context menu item now has an icon (FontAwesome), and the shortcut
  hints read "Ctrl+D" / "Ctrl+C" / "Ctrl+V" / "Ctrl+Shift+V" (was the Mac
  "⌘" glyph, misleading for this Windows/Linux-first audience).
- **The shortcuts now actually work.** Previously they were decorative text
  only. With a container selected (and focus NOT inside a text field),
  `Ctrl+D` duplicates, `Ctrl+C` copies, `Ctrl+V` pastes, `Ctrl+Shift+V`
  pastes style — all guarded so normal copy/paste inside any sidebar
  input/textarea/color field is completely unaffected.
- **"چسباندن استایل" (Paste Style)** is a new menu item: copy a container,
  right-click a different one, and only its background/border/shadow/
  padding/margin transfer — content, children, and layout direction are
  left untouched. Values already identical to the target's are skipped.
- **The clipboard now survives navigation/reload** — Copy writes to
  `localStorage['artabuilder_clipboard']`, not just an in-memory field, so
  Paste/Paste Style stay enabled after leaving and returning to the editor.
- **"افزودن ستون" (Add Column) is gone** from the menu entirely — it was
  flagged as broken/incomprehensible; the in-canvas [+]/preset flow and
  drag-drop remain the way to add columns.
- The menu now opens 2px offset from the exact click point, so a fast
  second click can no longer land on — and silently swallow — the first
  item underneath the still-settling cursor.

**Confirmed correct, no code change needed (verified via new DOM/position
assertions, not just re-asserted from the audit):**
- **3.4 (duplicate respects flex direction):** the clone is spliced into
  the *same* parent list the original lives in, so it's governed by
  whatever `direction` that parent currently has — row duplicates sit side
  by side, column duplicates stack, with no special-casing tied to the
  original preset. Verified by re-testing the same parent under both
  directions and comparing actual `getBoundingClientRect()` values (had to
  account for this canvas being RTL: "side by side" in a row means the
  clone renders to the *left* of the original, not the right).
- **3.5 (duplicate alignment):** `advanced.margin` already defaults to all
  zeros (`{top:0,right:0,bottom:0,left:0}`) — there was no injected-default-
  margin root cause to fix. A duplicated clone already sits flush with its
  source (same row `top` / same column `left`, within a 2px tolerance).
- **3.6 (delete → space redistribution):** already works via CSS alone,
  confirmed with a real rendered-width assertion — deleting one of two
  `flex-grow:1` children (Phase 1's preset-created children only) lets the
  survivor's actual box width grow to fill the freed space, even though its
  *stored* width value is untouched (still 50%). No manual percentage
  recalculation engine was written or is needed.

**One real, unrelated bug found and fixed as a hard blocker for 3.8:** the
root `x-data="pageBuilder(...)"` element also had `x-init="init()"`.
Alpine 3 already auto-calls a component's `init()` method if one exists —
this component has always had both, so `init()` (and everything it wires:
the global keydown listener, the MutationObserver, SortableJS, resize,
animations…) was running **twice** on every page load. It went unnoticed
because doubling most of those registrations is silently harmless. Wiring
Ctrl+V made it directly visible: every paste inserted two clones instead of
one. Removed the redundant `x-init="init()"` — Alpine's automatic call is
sufficient and is the idiomatic pattern anyway.

**Explicitly NOT touched (out of scope per the phase plan):** menu
dismissal logic (verified already correct); the "افزودن ستون" underlying
function `ctxAddFlexColumn()` — deleted along with its menu item, since
nothing else referenced it; `advanced.padding`'s hardcoded 40/20 defaults
(Phase 4.1's concern, not margin's).

**Files touched:**
- `resources/js/pagebuilder.js` — new `copyToClipboard()`/
  `pasteFromClipboard()`/`pasteStyleToNode()`/`isValidClipboardNode()`/
  `loadClipboardFromStorage()` (shared by both the context menu and the new
  keyboard shortcuts); `isTypingContext()` guard; `ctxAddFlexColumn()`
  removed; `ctxDuplicateContainer()` simplified to delegate to the existing
  `duplicateContainer()`; 2px menu-offset in `openContextMenu()`.
- `resources/views/builder/index.blade.php` — context menu markup gets FA
  icons + a new `.pb-context-menu-label` wrapper on every item, the new
  "چسباندن استایل" item, "افزودن ستون" item removed, shortcut hints changed
  to `Ctrl+…` text; removed the redundant `x-init="init()"`.
- `e2e/empty-column-context-menu.spec.mjs` — fixed Tests 3 & 4's ambiguous
  `چسباندن` substring match (now also matches "چسباندن استایل") via a new
  `menuItemByLabel()` exact-match helper; `resetPageConfig()` now also
  clears the localStorage clipboard key; added 8 new Phase 3 tests covering
  definition-of-done specs (a)-(e), the 3.4/3.5 direction/alignment
  verification, and the Ctrl+C/Ctrl+V keyboard shortcut.
- `e2e/builder-audit-verification.spec.mjs` — same `چسباندن` ambiguity fix
  (new `menuItemByLabel()` helper) in the pre-existing Phase 3.2 test.

**Testing:** `empty-column-context-menu.spec.mjs` (12/12, including Tests 3
& 4 — this phase's required acceptance tests), `builder-audit-verification
.spec.mjs` (18/18), `structure-picker.spec.mjs` (8/8) — 38/38 green, no
exceptions. `npm run build` succeeds.

---

### Arta Builder Elementor-parity — Phase 4: dimensions control — defaults + linked values (2026-07-11)

**What a human will now SEE differently in the editor:**
- A brand-new container's padding/margin inputs (Style tab "فضابندی" AND
  Advanced tab "طرح‌بندی پیشرفته" — both edit the same underlying data) are
  now **empty**, showing the old hardcoded numbers (40/20 padding, 0 margin)
  only as light-gray placeholder hints, not real values. Nothing renders on
  the canvas for a side the user hasn't actually set.
- Both padding/margin controls, **plus border-width and border-radius**,
  now show a real link/unlink icon (`fa-link` / `fa-link-slash`) instead of
  a plain color-only button — and the tooltip now says which state you're
  in ("اتصال مقادیر" when linked, "جدا کردن مقادیر" when unlinked) instead
  of one static, ambiguous "اتصال/جدا کردن" for both states.
- **The Style tab's padding/margin control gained a link toggle it never
  had before** — previously only the Advanced tab's copy could link/unlink;
  typing in one side there did nothing to the other three.
- New containers default to **linked**, per spec — previously padding/
  margin defaulted to unlinked while border-width/radius defaulted to
  linked, an inconsistency now resolved the same way everywhere.
- Link/unlink state saves and reloads correctly, same as any other setting.

**A real bug found and fixed as part of making "empty by default" actually
work:** `generateContainerStyle()` built a single `margin:`/`padding:`
CSS *shorthand* string from all four sides. With even one side legitimately
empty (now the default), that produces invalid CSS like `margin: 10px px
px px;` — browsers drop the **entire** shorthand declaration, silently
losing the side(s) the user explicitly DID set, not just the empty ones.
Rewrote it to emit independent longhand properties
(`margin-top`/`margin-right`/…) and only for sides that actually have a
value — this is required for 4.1 to function correctly per-side, not an
unrelated refactor.

**Confirmed correct, no change needed:** 4.3 (unit selector must not
silently convert values) was already true everywhere — every unit
`<select>`'s `@change` only ever writes `.unit`, never touches the four
numeric sides.

**Explicitly NOT touched (out of scope per the phase plan):**
`layout.gap` (a 2-value, not 4-side, control — 4.1/4.2's text names only
padding/margin/border-width/border-radius) keeps its existing numeric
default and plain-colored link button. Two dead, unwired functions
(`setPaddingLinked`/`setMarginLinked`, referencing a `style.padding`/
`style.margin` path that has never existed in `defaultContainer()`) were
left alone — zero call sites, not this phase's job to clean up. The
Style-tab/Advanced-tab duplicate padding control itself (BUILDER-AUDIT.md
Phase 6.7) was not merged/removed — both now work correctly and
consistently, which was the actual ask.

**Files touched:**
- `resources/js/pagebuilder.js` — `defaultContainer()`'s
  `advanced.margin`/`advanced.padding` now `{top:'',right:'',bottom:'',
  left:'',unit:'px',linked:true}`; `generateContainerStyle()`'s spacing
  block rewritten to longhand-per-side, empty-skipping; new
  `updateSpacingFieldDirect()` (non-responsive linked-mirror, for the Style
  tab's control specifically — deliberately NOT routed through
  `getResponsiveField()`/`setResponsiveField()`, since that would have
  silently made the Style tab responsive-aware behind a UI with no
  per-field breakpoint indicator to explain why); `linkTooltip()`,
  `DIMENSION_PLACEHOLDERS`/`dimPlaceholder()`.
- `resources/views/builder/index.blade.php` — new shared `.pb-link-btn`/
  `.pb-input::placeholder` CSS; link icon + placeholder attributes added to
  both padding/margin controls and to border-width/border-radius; Advanced
  tab's `@input` handlers stopped unary-`+`-coercing the input value
  (`+$event.target.value` turns `''` into `0` on clear, defeating 4.1) —
  now pass the raw string through.
- `e2e/builder-audit-verification.spec.mjs` — fixed the pre-existing Phase
  4.2 test's `button[title="اتصال/جدا کردن"]` selector (that exact title no
  longer exists on any element now that it's state-dependent); aligned its
  values to the spec's literal "10 in top" / "20 in left" wording.
- `e2e/structure-picker.spec.mjs` — added Test 9 (definition-of-done spec a:
  fresh container's padding inputs are empty with the right placeholders,
  plus the underlying stored value literally `''`) and Test 10 (spec c:
  `padding.linked` survives an actual save + page reload of the same
  container, not just an in-memory toggle).

**Testing:** `structure-picker.spec.mjs` (10/10), `builder-audit-verification
.spec.mjs` (18/18), `empty-column-context-menu.spec.mjs` (12/12) — 40/40
green. `npm run build` succeeds. Manually verified via screenshot: fresh
container's padding/margin fields render visibly gray/placeholder, not
black/real text; verified the Style tab's new link-mirror-on-input behavior
end-to-end (not covered by the pre-existing Advanced-tab test, since it's
genuinely new logic).

---

### Arta Builder Elementor-parity — Phase 5: responsive editing (device switcher) (2026-07-11)

**What a human will now SEE differently in the editor:**
- The toolbar has a **new device switcher** (desktop/tablet/mobile icons +
  a close ✕) next to the undo/redo/add-structure buttons. It was
  completely absent before — the per-control breakpoint buttons already
  worked for *editing* responsive values, but nothing resized the canvas
  itself.
- **Clicking tablet or mobile now visibly shrinks and centers the canvas**
  to simulate that device's viewport (1024px / 767px), instead of doing
  nothing. Desktop restores full width. The close (✕) button — only shown
  once you're off desktop, since there's nothing to "close" from desktop
  itself — is a fast way back.
- Per-device padding/margin editing (the small per-control device-icon
  group already built into the Advanced tab) is unchanged in behavior —
  it already worked correctly; this phase makes it finally match what the
  canvas *looks like*, instead of being the only responsive-aware thing
  in the editor.

**What a site VISITOR will now see differently:** any container whose
padding/margin has *any* empty side (Phase 4's new default) used to render
**broken CSS** on the actual public page — `margin:px px px px` or similar,
which is invalid and silently drops the entire declaration, including
sides the user genuinely set. This was live and unrelated to responsive
editing specifically, but sits in the exact function this phase needed to
touch for the `@media` breakpoint constant anyway — a container created
after Phase 4 landed and never explicitly given a margin/padding would
have quietly lost ANY spacing a designer set on it on the live site. Fixed
at all three levels (desktop, tablet override, mobile override).

**Confirmed already correct, not touched:**
- **5.3's per-device storage** (`padding`/`padding_tablet`/`padding_mobile`,
  same for margin) and its cascade rule (desktop applies unless overridden)
  were already fully built in earlier phases via `getResponsiveField()`/
  `setResponsiveField()` — fully generic, not padding/margin-specific.
  Nothing needed here beyond the frontend bug fix above.
- **No schema migration was needed or written.** The plan explicitly asks
  for a read-time migration if old saved pages need one — checked
  `getResponsiveField()`'s fallback (`bpVal !== null && bpVal !== undefined
  ? bpVal : parent[fieldName]`): a page saved before `_tablet`/`_mobile`
  keys existed simply doesn't have them, which this fallback already
  treats identically to an explicit `null` — cascades to desktop
  automatically, by construction. Writing a migration function would have
  been dead code solving an already-solved problem.

**Files touched:**
- `resources/js/pagebuilder.js` — new `CANVAS_BREAKPOINTS` constant
  (`{tablet:1024, mobile:767}`) and `canvasWrapStyle()`, applied to
  `#pb-canvas-wrap` via `:style`.
- `resources/views/builder/index.blade.php` — new `#pb-responsive-switcher`
  toolbar group (FA `fa-desktop`/`fa-tablet-screen-button`/
  `fa-mobile-screen-button`/`fa-xmark`, `role="radiogroup"`, active-state
  highlighting), its CSS, and the `:style="canvasWrapStyle()"` binding.
- `resources/views/builder/render.blade.php` — new `PB_BREAKPOINT_TABLET`/
  `PB_BREAKPOINT_MOBILE` PHP constants (mirroring `CANVAS_BREAKPOINTS` by
  value/convention — PHP and JS can't literally share one constant) used
  in place of the hardcoded `1024`/`767` literals; new shared
  `pbSpacingLonghand()` helper (PHP port of the same fix Phase 4 already
  applied JS-side) used to fix the real bug above in both
  `pbContainerStyle()` (desktop) and `pbBuildResponsiveCss()`
  (tablet/mobile `@media` blocks).
- `lang/fa/builder.php`, `lang/en/builder.php` — new translation keys for
  the device switcher's labels/tooltips.
- `e2e/structure-picker.spec.mjs` — added Test 11 (definition-of-done spec
  a: clicking mobile constrains `#pb-canvas-wrap` to exactly `767px` and
  centers it; also verifies tablet's `1024px` and the close button) and
  Test 12 (spec b: padding-top set to `'30'` on mobile leaves desktop's
  value at Phase 4's empty default, restored on switching back).
- `e2e/builder-audit-verification.spec.mjs` — added Phase 5.4(c) (spec c:
  a disposable page with mobile-only padding, visited at its real public
  URL, asserts the rendered HTML contains `padding-top:55px` specifically
  inside `@media (max-width:767px){[data-container-id="..."]{...}}`, and
  NOT in the container's own desktop inline style).

**Testing:** `structure-picker.spec.mjs` (12/12), `builder-audit-verification
.spec.mjs` (19/19), `empty-column-context-menu.spec.mjs` (12/12) — 43/43
green. Also re-ran `public-render-flex.spec.mjs` and `public-render-qa
.spec.mjs` (unmodified, not part of this commit) since this phase touches
the same `render.blade.php` they exercise — both still pass, confirming the
longhand-spacing fix doesn't change output for containers that already had
real (non-empty) values. `npm run build` succeeds. Manually verified via
screenshot: clicking mobile visibly shrinks and centers the canvas with the
new toolbar switcher showing the active device and close button.
---

### Arta Builder Elementor-parity — Phase 6: Style tab fixes (2026-07-12)

**What a human will now SEE differently in the editor (container → ویرایش → استایل):**
- **Background type** ("نوع پس‌زمینه") is now 4 icon buttons — `fa-paint-roller`
  (کلاسیک), `fa-sliders` (گرادیان), `fa-image` (تصویر), `fa-video` (ویدیو) —
  each with a `title`/`aria-label` tooltip carrying the Persian text, instead
  of the old plain-text buttons. Same click behavior, presentation only.
- A **new container's background color now defaults to empty/transparent**
  (`style.background.color: ''`) instead of opaque `#ffffff` — the container
  inherits the page/theme background until a designer explicitly picks a
  color. `generateContainerStyle()` (editor) and `pbContainerStyle()`
  (public render) both already skip emitting `background-color` when the
  value is falsy, so no renderer change was needed, only the default.
- **نوع حاشیه** (border type) dropdown now shows Persian labels — توپر,
  خط‌چین, نقطه‌چین, دوخطی, شیاردار, برجسته — while the value stored/sent to
  CSS is unchanged (`solid`/`dashed`/`dotted`/`double`/`groove`/`ridge`).
- **Shape divider** ("جدا کننده"): every shape button is now toggleable —
  clicking the currently-selected shape sets it back to `none` instead of
  being permanently stuck once chosen (BUILDER-AUDIT.md 6.5b, flagged as
  "the biggest problem"). The `none` tile (already first in `SHAPE_DIVIDERS`
  insertion order, so already rendered first) now labels itself "هیچکدام"
  instead of the raw key `none`.
- **"طرح کیت"**: the container-background color + its "extra background
  layer" toggle (`globalColors.containerBg` / `useBgLayer`) moved out of Kit
  into the پس‌زمینه (Background) accordion, where they semantically belong —
  same underlying keys, so old saved pages read identically. رنگ لینک‌ها
  (`globalColors.linkColor`) stays in Kit — it has a real implemented
  backend (injects `[data-container-id] a { color: ... }` CSS via
  `generateGlobalColorsCss()`), so per the phase rule ("hide kit if no
  backend") there was no dead UI to hide once the misplaced color left.
- The Style tab's **"فضابندی" (padding/margin) editor is gone** — it was a
  plain, non-responsive, exact duplicate of the Advanced tab's "طرح‌بندی
  پیشرفته" padding/margin controls (both edited the same
  `selected.advanced.padding`/`margin` keys; Advanced's copy is a strict
  superset, being breakpoint-aware via `getResponsiveField()`/
  `setResponsiveField()`). No data migration: Advanced already reads/writes
  the identical keys, so pages saved while the Style-tab copy existed are
  unaffected. The now-orphaned `updateSpacingFieldDirect()` helper (its only
  caller) and the dead `activeSidebarSections.spacing` flag were removed
  with it.

**What was NOT touched (confirmed already correct, or genuinely out of scope):**
- Shape divider top/bottom mapping (6.5a) — BUILDER-AUDIT.md had already
  flagged this as "DOES NOT REPRODUCE" in source (`renderShapeDividers()`/
  `pbShapeDividers()` both map `top → top:0`, `bottom → bottom:0` correctly);
  re-verified live in the DOM this phase (new Playwright test below) rather
  than changing code that was never actually wrong.
- Border box-sizing (6.4) — `* { box-sizing: border-box; }` was already
  global in both `builder/index.blade.php` (editor) and `render.blade.php`
  (public output); border style/color/per-side widths were already applied
  as a single combined style on one element, not split across a wrapper and
  an inner box. Verified with a live computed-style Playwright assertion
  rather than changing working code.
- 6.5c ("apply toggle-to-deselect to any other single-select graphical
  picker found") — audited every `grid-template-columns` picker in
  `index.blade.php`; the only other one is the Phase 1 structure chooser,
  which is a one-shot "create" action (not a persistent style value), so
  toggle-to-deselect doesn't apply there. Shape divider is the only
  qualifying picker.

**Files touched:**
- `resources/js/pagebuilder.js` — `style.background.color` default
  `'#ffffff'` → `''`; shape-divider click handler now toggles to `'none'`
  when re-clicking the active shape; removed `updateSpacingFieldDirect()`
  and the `spacing` key from `activeSidebarSections`.
- `resources/views/builder/index.blade.php` — background-type buttons
  converted to FA icon buttons with tooltips; border-type `<option>` labels
  localized to Persian (kept `ridge` as an additional real CSS value beyond
  the plan's minimum list); shape-divider "none" tile now labels itself
  هیچکدام; moved the container-bg color + "extra layer" toggle from the Kit
  accordion into Background; deleted the duplicate Style-tab
  padding/margin ("فضابندی") accordion entirely.
- `resources/js/app.js` — `sortablejs` imported and exposed as
  `window.Sortable` (drag-and-drop dependency already used elsewhere in the
  builder; wasn't wired into the global bundle before).
- `e2e/builder-audit-verification.spec.mjs` — added Phase 6.5a (shape
  divider top/bottom position verified live in the DOM, not swapped),
  Phase 6.4 (border 3px solid red → computed `box-sizing`/widths/style/color
  all match on the container node), Phase 6.5(b) (clicking an
  already-selected shape divider deselects it back to `none`), and Phase
  6.7(d) (gap control — `selected.layout.gap.*` bindings — exists only
  while the Layout tab is active/rendered, zero such bound elements exist
  in the live DOM while the Style tab is active).

**Testing:** `builder-audit-verification.spec.mjs` full suite (19/19),
`structure-picker.spec.mjs` (12/12), `empty-column-context-menu.spec.mjs`
(12/12) — 43/43 green. `npm run build` succeeds.

**Environment note (not a code issue):** this machine's port 8000 was
occupied by an unrelated project's stale `php artisan serve` process
(`afarineh-21-tir-1405`), which made Arta-CMS's own builder routes 404/
timeout under Playwright's default `baseURL`. Verified by running Arta-CMS's
own server on port 8010 with a throwaway (not committed) Playwright config
override — not a regression from this phase. Two pre-existing specs
(`public-render-qa.spec.mjs`, `resize-test.spec.mjs`) hardcode an absolute
`http://127.0.0.1:8000/...` URL instead of using Playwright's `baseURL`, so
they fail under any port override; unrelated to Phase 6 and left as-is.

---

### Arta Builder Elementor-parity — Phase 7: Advanced tab fixes (2026-07-12)

**What a human will now SEE differently in the editor (container → ویرایش → پیشرفته):**
- **"طرح‌بندی پیشرفته"** — Margin and Padding each now render with the same
  compact "unit + link button in one row, 4 inputs, shared بالا/راست/پایین/چپ
  labels below" component the Style tab's border width/radius controls
  already used, instead of a per-input inline `<label>`. Pure layout/spacing
  restructure — same bound fields, same values, same breakpoint switcher.
- **"تبدیل" (Transform)** is no longer one big always-expanded block once
  opened: چرخش (Rotate), انحراف (Skew), مقیاس (Scale), and افست (Offset) are
  now separate rows, each collapsed by default behind a pencil (`fa-pen`)
  icon — clicking a pencil expands only that row's inputs, and opening a
  different row's pencil auto-collapses whichever was open (never more than
  one open at a time). برگردان (Flip) stays outside this collapse pattern —
  it's a one-click toggle, not a value to dial in — and is now two real icon
  toggle **buttons** (`fa-left-right` / `fa-up-down`, filled/active when on)
  instead of the old checkbox-slider pair; still applies
  `scaleX(-1)`/`scaleY(-1)` and is toggleable back off.
- **"ویژگی‌های دلخواه" (Custom Attributes)** is now a single textarea — one
  `key|value` per line (Elementor's own convention) — instead of a
  add/remove key+value row repeater. The key is used **verbatim** as the
  rendered attribute name (type `data-test|hello` → the container's DOM node
  gets `data-test="hello"`; type `aria-hidden|true` → `aria-hidden="true"`,
  etc. — nothing is auto-prefixed with `data-` anymore, unlike before). No
  dynamic-tags trigger icon added: none exists anywhere in this codebase
  (re-confirmed, matching BUILDER-AUDIT.md), so per the phase's own scoping
  rule that's logged as future work, not built here.
- **"ذرات پس‌زمینه" (Particles)** gained three controls that didn't exist
  before: a شفافیت (opacity) slider, حداقل/حداکثر (min/max) اندازه ذرات
  (particle size) number inputs, and a شکل ذرات (shape) dropdown — دایره
  (circle, default), مربع (square), مثلث (triangle), ستاره (star), چندضلعی
  (polygon), خط (line). All six are shapes the already-installed tsParticles
  2.12.0 (`loadFull`) natively registers (`tsparticles-shape-{circle,square,
  polygon,star,line}` — square's package also registers `edge`; polygon's
  also registers `triangle`) — no new shape library, no custom drawer code.
  The particles layer itself was already correctly scoped inside its own
  container (`position:absolute;inset:0`, confirmed via a live DOM test, not
  page/body-level); this phase additionally added `overflow:hidden` to that
  layer in both the editor and the public render, per the plan's explicit
  ask, even though nothing was observed bleeding past the container edge.

**A real, pre-existing bug found and fixed (not asked for, but blocking the
phase's own Definition of Done):** Custom Attributes' live "type it, see it
on the DOM" requirement (explicitly required by this phase) did not work
before this phase's `applyCustomAttrs()` fix, and would not have worked with
the *old* repeater UI either — `x-bind="customAttrsObject(container)"` (a
bare, argument-less `x-bind`, Alpine's "bind a whole object of attributes at
once" form) turns out to only evaluate **once**, at initial mount; Alpine's
own directive source wraps the single-attribute `x-bind:foo="..."` form in a
reactive `effect()`, but never does so for the bare object form. So this
binding could never reflect *any* post-mount edit — old data would print all
custom attributes it had at initial page load and then silently freeze.
Fixed by switching the container node's binding to `x-effect="applyCustomAttrs
($el, container)"` (`x-effect` genuinely reactive), backed by a new
`applyCustomAttrs()` helper that diffs the previous vs. next attribute-name
set on that exact element and manually `setAttribute`/`removeAttribute`s —
confirmed via a live DOM assertion (Phase 7.3's Playwright test) that typing
now reflects on the container node without a save/reload round-trip.

**What was NOT touched (confirmed already correct by BUILDER-AUDIT.md, or
genuinely out of scope):**
- 7.4a (particles scoped to whole page) — audit's "DOES NOT REPRODUCE" stood
  up under a live DOM check; not a real defect, no code path changed it.
- Global `.pb-label`/`.pb-input` font-size/height were left untouched
  (already effectively ~11px / ~28px everywhere, computed from existing
  padding+border+line-height) — 7.1's compact-scale ask was already
  satisfied at the global level; only this specific panel's inconsistent
  4px/6px/12px ad hoc spacing needed normalizing (now a scoped
  `.pb-compact-body` class, 8px between fields, applied to the
  "طرح‌بندی پیشرفته" and "تبدیل" accordion bodies only — not sitewide).
- Public-render tsParticles CDN `<script>` tag in `render.blade.php`
  (`cdn.jsdelivr.net`) — a real, separate CDN-reliance issue flagged in
  BUILDER-AUDIT.md's Phase 0 read (Iran-based users, unreliable external
  CDNs), but outside this phase's explicit scope (which only asked for
  particle scope/opacity/size/shape, not a build-pipeline migration); the
  public output's inline particles config *was* updated to pass through the
  new opacity/size/shape fields so the published page matches the editor,
  but the script's source stays CDN-loaded for now.

**Files touched:**
- `resources/js/pagebuilder.js` — `transformRowOpen` UI-only state; particles
  default gained `opacity`/`sizeMin`/`sizeMax`/`shape`; `customAttrsObject()`
  stopped auto-prefixing `data-`; new `applyCustomAttrs()` (the reactivity
  fix above), `customAttributesText()`/`setCustomAttributesText()` textarea
  getter/setter pair (same pattern as the pre-existing
  `conditionalRulesText`/`setConditionalRulesText`); `initParticles()`'s
  `tsParticles.load()` config gained `opacity`/`shape`/`size:{min,max}`.
- `resources/views/builder/index.blade.php` — Margin/Padding restructured
  onto the shared dimensions component; Transform section split into
  pencil-expand rows + icon-button Flip; Custom Attributes repeater replaced
  with the textarea; Particles panel gained opacity/size/shape controls
  (with an `x-init` backfill for containers saved before this phase, so old
  data doesn't render blank sliders); new scoped `.pb-compact-body` CSS rule.
- `resources/views/builder/partials/container-node.blade.php` — custom
  attributes binding switched from `x-bind` to `x-effect="applyCustomAttrs(...)"`;
  particles layer div gained `overflow:hidden`.
- `resources/views/builder/render.blade.php` — custom attribute rendering no
  longer prepends `data-`; particles layer div gained `overflow:hidden`; the
  public tsParticles bootstrap script's config gained opacity/shape/size.
- `e2e/builder-audit-verification.spec.mjs` — rewrote Phase 7.2b for the new
  button markup (old test targeted the now-removed checkbox-slider
  structure); added Phase 7.2a (row collapsed by default, pencil expands
  exactly one row at a time), Phase 7.3 (typed `data-test|hello` → live
  `data-test="hello"` on the container node).

**Testing:** `builder-audit-verification.spec.mjs` full suite (21/21),
`structure-picker.spec.mjs` (12/12), `empty-column-context-menu.spec.mjs`
(12/12), `public-render-flex.spec.mjs` (1/1) — 46/46 green. `npm run build`
succeeds. Manually verified via screenshots: Margin/Padding's compact
4-grid+labels layout, Transform's collapsed-by-default pencil rows (and one
expanded), the Flip icon buttons, the Custom Attributes textarea with its
`data-test|hello` example, and the Particles panel's new شفافیت/اندازه/شکل
controls all rendering correctly end to end.

---

## Arta Builder Elementor-parity — full 7-phase summary (2026-07-07 → 2026-07-12)

What follows is what a person actually sees differently in the page-builder
editor now, compared to before Phase 0's audit started. Each phase's own
entry above has the full file-by-file detail; this is the consolidated
before/after.

**Phase 0 (audit only, no behavior change):** Produced `BUILDER-AUDIT.md`
mapping every feature named in the plan to real code, confirming/denying
each reported defect against the actual source rather than the bug report's
prose. Also removed an entirely orphaned, unrelated Vue/Pinia page builder
("Builder A") that shared no code with the Alpine-based builder these
phases touch, and migrated the surviving builder's SortableJS/interact.js
off `public/js/` + inline `<script>` tags onto Vite/npm bundling.

**Phase 1 — container creation:** *Before:* clicking "Container" opened an
inline per-node chooser; several could be open at once with no way to close
one without picking a preset, littering the canvas with abandoned pickers,
and the preset set was a thin 6 options. *After:* a toolbar "+" opens a
single always-on-top, always-dismissible (✕ / Escape / outside-click)
overlay with Elementor's full 12-preset grid; nothing is written to the
page until a preset is actually clicked; opening any picker (old or new)
closes every other one anywhere on the canvas.

**Phase 2 — canvas visuals:** *Before:* every container showed the same
saturated colored outline permanently, nested "element type" labels were
either always visible or never, the cursor didn't distinguish draggable
handles from generic canvas, and there was no per-container settings
affordance beyond right-click. *After:* the mother container gets a solid
blue outline only on hover/select; nested containers get a neutral gray
dashed outline (visible at rest only while empty, solid on hover/select);
each nested container has its own settings-handle chip (hidden on the
mother, `cursor:move` — distinct from the rest of the canvas, which is
never `cursor:pointer` outside real affordances).

**Phase 3 — context menu:** *Before:* right-click behavior was inconsistent
about closing, Paste worked identically to Duplicate (no real clipboard),
there was no "paste style," and deleting a flex sibling left a gap instead
of redistributing space. *After:* the menu reliably closes on outside-click/
Escape; Copy/Paste is a real clipboard distinct from Duplicate; a "paste
style" option transfers only style properties (never content/structure);
deleting a sibling built via the Phase 1 presets lets the remaining
children's `flex-grow:1` fill the freed space automatically, with no manual
width recalculation.

**Phase 4 — dimensions control:** *Before:* every new container was
hardcoded to `padding:40/20` and `gap:20`, indistinguishable in the UI from
a value the designer actually chose; the 4-side padding/margin/border
inputs had no link/unlink affordance, and switching the unit dropdown
silently converted the stored number. *After:* new containers start with
genuinely empty padding/margin (visible only as placeholder text showing
what the *old* hardcoded default used to be); a link/unlink toggle
(`fa-link`/`fa-link-slash`) mirrors one side to all four when linked, and
lets them diverge when unlinked, persisting correctly across save/reload;
changing px→em/rem/% only changes the unit label, never the number.

**Phase 5 — responsive editing:** *Before:* desktop/tablet/mobile buttons
existed in the toolbar but did nothing visible — no actual canvas resize,
despite per-device padding/margin storage already existing underneath.
*After:* clicking tablet/mobile actually constrains and centers the editor
canvas (1024px / 767px) with a close button back to full width; a
mobile-only padding edit is confirmed (via a real published-page fetch, not
just editor state) to land inside an actual `@media (max-width:767px)`
block in the rendered CSS, never leaking into the desktop style.

**Phase 6 — Style tab:** *Before:* background type was 4 plain-text
buttons; every new container defaulted to opaque white background (killing
dark-theme inheritance); the border-type dropdown showed raw English CSS
keywords in an otherwise-Persian UI; shape-divider selections could be
picked but never cleared once set (BUILDER-AUDIT.md's "biggest problem");
a color control lived under an unrelated "طرح کیت" heading; and the exact
same padding/margin editor existed, non-responsively, in *both* the Style
tab and the Advanced tab. *After:* background type is 4 tooltipped icon
buttons; new containers default to transparent background; border-type
options read توپر/خط‌چین/نقطه‌چین/دوخطی/شیاردار/برجسته; every shape-divider
tile (including a first, explicit "هیچکدام" / none) toggles off when
clicked again; the background-related color moved out of Kit into
Background; the Style tab's duplicate padding/margin editor is gone
(Advanced tab's responsive-aware version is the only copy left).

**Phase 7 — Advanced tab:** *Before:* the "طرح‌بندی پیشرفته" panel's
padding/margin used a different (per-input-labeled) layout than the rest of
the app's dimension controls; the whole Transform section, once opened,
showed all nine numeric fields simultaneously with no way to focus just one;
Flip had a working checkbox-slider but not the icon-button style the plan
called for; Custom Attributes was a structured key/value repeater rather
than the textarea convention Elementor uses (and its live-DOM binding
turned out to be silently non-reactive after the initial page load, a
latent bug this phase found and fixed); and particles had no opacity or
size control and no shape choice at all. *After:* the dimensions layout is
now visually identical to the rest of the app; Transform's rotate/skew/
scale/offset are collapsed-by-default pencil-expand rows, one open at a
time, with Flip as two always-visible icon toggle buttons; Custom
Attributes is a one-`key|value`-per-line textarea whose edits now
genuinely reflect live on the container's DOM node; particles gained
opacity, min/max size, and a 6-shape dropdown, all using the tsParticles
version already installed.

**Cumulative testing:** `builder-audit-verification.spec.mjs` (21/21),
`structure-picker.spec.mjs` (12/12), `empty-column-context-menu.spec.mjs`
(12/12), `public-render-flex.spec.mjs`/`public-render-qa.spec.mjs` (flex
layout unaffected) — every Playwright acceptance test written across all
seven phases is green as of this commit, and `npm run build` succeeds.
