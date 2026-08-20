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

# Phase 04 — Primary Store Admin UX: Menu Links, Settings, CSV Bulk Import
## STATUS: COMPLETED
## Last updated: 2026-07-05

Per `phase-04-primary-store-admin-ux-csv-import.txt`. Adds clear admin menu
entries for the primary store, a settings edit page, and a preview-then-commit
CSV bulk import flow — all reusing Phase 03's building blocks rather than a
third parallel product-writing path.

## Audit findings (section 0, before any code)

1. Phase 03's single-product CRUD (`admin.aggregator.manual-products.*` under
   `admin/aggregator/sites/{site}/manual-products/*`, plus the convenience
   redirect `admin.aggregator.primary-store.manual-products`) exists and
   works — confirmed via the existing 9-test Phase 03 e2e suite, still green.
2. Dev DB has exactly one `is_primary_store=true` row (`id=637`,
   `site_name=TouchVitrine`, `connection_type=manual`, `status=active`),
   with **0** `agg_raw_products` rows for it at the start of this phase.
3. `agg_sites.site_name`/`site_url` had **no edit UI anywhere** — only
   settable at creation via `aggregator:setup-primary-store`. No seller-facing
   site-settings page exists to model against either, confirming this needed
   its own admin-only page (part B).
4. Admin sidebar (`resources/views/admin/layouts/app.blade.php`) had a
   "سایت‌های تجمیعی" dropdown with a `manual-products` index link but no
   `create` link and no dedicated "فروشگاه اصلی" grouping — built part A.
5. `agg_raw_products` columns confirmed against the Phase 01 migration (+
   Phase 02/03 additions): `external_product_id` (unique per site, but a
   **synthetic** counter — assigned as `max+1` by the manual CRUD, not derived
   from anything external), `sku` (nullable, unenforced), plus the
   title/description/price/stock_quantity/stock_status/barcode_gtin/
   image_url/product_url/category_raw/attributes_json fields the CSV format
   maps onto.
6. **Idempotency key decision**: no stable natural key was established in
   Phase 03 — `external_product_id` has no meaning outside this DB, so a CSV
   re-upload can't target it. Per the spec's own fallback instruction, **`sku`
   is the CSV idempotency key** — matched by `(agg_site_id, sku)` at the
   application level inside `CsvImportService`/`ProductSyncService::apply()`,
   not via a new DB unique constraint (a constraint would risk breaking
   existing nullable-sku rows across other sites, and isn't needed for a
   single-admin, low-concurrency import tool — documented limitation, not a
   blocker). `sku` is therefore **required** in the CSV format even though
   it's optional in the single-product form.
7. `ProductSyncService::apply()` (Phase 01/03) confirmed as the sole upsert
   entry point — CSV import reuses it exactly, keyed by the existing row's
   `external_product_id` on update, or a freshly reserved next-in-sequence id
   on create (same reservation pattern `ManualProductController` already used).
8. `agg_sync_logs.event_type` enum needed a new `csv_bulk_import` value — added
   via the same raw `ALTER TABLE ... MODIFY` pattern as the existing
   merge-event-types migration (doctrine/dbal isn't installed).

No stop conditions were hit (Phase 03's CRUD works; a fallback idempotency key
was explicitly provided by the spec for the "none established" case).

## What was built

- **Schema**: `2026_07_05_110000_...csv_bulk_import_event_type...` (enum
  addition) + `2026_07_05_110001_create_agg_csv_import_batches_table.php` —
  a new `agg_csv_import_batches` table tracking each upload's
  preview → commit lifecycle (`status`: `pending_preview` → `processing`/
  `completed`/`failed`, plus row counts and a JSON error list). The uploaded
  file itself is kept on `disk=local` (`storage/app/private`, never
  publicly served) until commit finishes, so `commit()` can re-read and
  re-validate the exact rows the admin saw in preview rather than trusting a
  second upload or a large in-memory/session payload.
- **`CsvImportService`** (`modules/Aggregator/Services/CsvImportService.php`):
  `analyze()` (read-only — parses + validates, returns create/update/error
  counts for the preview screen) and `commit()` (re-reads the stored file,
  upserts every valid row via `ProductSyncService::apply()` keyed by `sku`,
  skips invalid rows with their specific error message, backfills a blank
  `product_url` with the product's own public URL exactly like the manual
  CRUD does, and deletes the stored file once done). Required CSV columns:
  `title`, `price`, `stock_status`, `sku`; optional: `description`,
  `stock_quantity`, `image_url`, `product_url`.
- **`CsvBulkImportJob`** (`ShouldQueue`, same `tries`-from-config pattern as
  Phase 01's `BulkImportProductsJob`) — dispatched only when a batch's
  `valid_rows` exceeds `aggregator.csv_import_row_threshold` (default 500,
  `AGGREGATOR_CSV_IMPORT_ROW_THRESHOLD` env). Below the threshold, `commit()`
  runs synchronously in the request so small files get an immediate result.
- **`CsvImportController`** (admin-only): `create` (upload form + column docs
  + sample-CSV download), `preview` (stores the file, runs `analyze()`,
  creates the batch row — **writes nothing to `agg_raw_products` yet**),
  `previewShow` (re-runs `analyze()` fresh for display, so the preview screen
  can be revisited without going stale), `commit` (sync or queued per
  threshold), `status` (progress/result page — auto-refreshes every 3s via a
  small Alpine `setInterval` while `status=processing`).
- **`PrimaryStoreSettingsController`** (admin-only): edit/update `site_name`/
  `site_url` on the primary store's `agg_sites` row — the only two columns on
  that schema that are both editable and meaningful for a manual/no-seller
  site (not `status`/`connection_type`/`site_id`/`secret_key_hash`, which are
  either null-by-design for manual sites or out of this phase's scope).
- **Admin sidebar** (`resources/views/admin/layouts/app.blade.php`): new
  "فروشگاه اصلی" collapsible group (sibling to the existing "سایت‌های
  تجمیعی" group) with all 4 required links: تنظیمات فروشگاه, افزودن محصول
  تکی (a new `redirectToPrimaryStoreCreate()` convenience route added to the
  existing `ManualProductController`, mirroring `redirectToPrimaryStore()`),
  افزودن محصول گروهی (CSV), لیست محصولات فروشگاه اصلی (reuses the existing
  index redirect route). The old bare "محصولات فروشگاه اصلی" link was moved
  out of "سایت‌های تجمیعی" into this new group rather than duplicated.
- **`modules/Aggregator/docs/PRIMARY_STORE_GUIDE.md`** — Persian, plain-language
  usage guide with the real post-phase URLs, the CSV column table + example,
  why `sku` is the required key, and what happens to invalid rows.

## Explicitly NOT built (per spec's Out of Scope, section 3)

- No change to matching/canonicalization logic — CSV-imported rows go through
  the exact same `ProductSyncService::apply()` → `MatchingService::processNewProduct()`
  hook as any other product, no special casing.
- No change to the API-connected seller flow.
- No CSV export.
- No scheduling/automation of recurring imports — manual admin-triggered
  upload only.
- No image upload in the CSV flow — `image_url` must already be hosted
  (hotlinking, consistent with the rest of the module).
- No change to core Shop module files.

## Testing (`e2e/aggregator-primary-store-phase04.spec.mjs`, tests 1-8 from section 5)

Verified with a fresh, real run on 2026-07-05 (not just the session that wrote
the code) — tests 1-8 (the actual Phase 04 feature coverage) pass
consistently, run standalone or alongside the full suite:

```
✓ 1. admin menu: فروشگاه اصلی section + 4 links present and resolve 200
✓ 2. CSV preview: 5 valid + 2 invalid rows reported exactly, nothing written yet
✓ 3. CSV commit: confirms the batch from test 2 — exactly 5 rows created matching CSV content
✓ 4. CSV idempotency: re-upload same 5 rows with one price changed — no duplicates, price updates
✓ 5. large file queueing: >threshold rows processed via queued job with progress indicator
✓ 6. authorization: non-admin and anonymous cannot access CSV import or store settings routes
✓ 7. matching pipeline integration: every CSV-imported product goes through canonical matching
✓ 8. store settings: editing site_name persists in agg_sites
  8 passed
```

**Update (same day, follow-up fix): the nested-subprocess regression chain was
removed entirely**, not just flagged. The root cause of the flakiness above
was structural: each phase's "test 9/11" re-ran the *entire previous phase's
spec file* via `npx playwright test ... ` as a child process, which itself
shelled out to re-run the phase before *that* one — a pyramid up to 4 levels
deep by Phase 04, all hitting the same live dev server, MySQL, Redis-backed
rate limiter, and `php artisan tinker` concurrently. This got structurally
worse with every phase and was never going to stabilize by raising timeouts
alone.

Fix applied: deleted the self-invoking "regression — full prior-phase suites"
`test.describe` blocks from `aggregator-canonical-matching.spec.mjs` (its old
test 11), `aggregator-primary-store.spec.mjs` (its old test 9), and
`aggregator-primary-store-phase04.spec.mjs` (its old test 9) — no spec file
spawns another via subprocess anymore (verified: `grep -rn "npx.*playwright"
e2e/*.spec.mjs` returns nothing). `aggregator-canonical-matching.spec.mjs`'s
test 12 (core-shop isolation grep) is unaffected — it shells out to `grep`,
not to another spec file. Added a single top-level script,
`npm run test:aggregator` (`package.json`), that runs all five aggregator
spec files directly and serially in one flat Playwright invocation with
`--workers=1` — this *is* the regression run now, replacing the pyramid.

Verified with real output:
```
npm run test:aggregator -- --reporter=list
...
Running 41 tests using 1 worker
...
  41 passed (2.8m)
```
41 tests (down from the pyramid's inflated/duplicated counts across nested
re-runs), all green, in 2.8 minutes flat — versus the old chain which took
5-10+ minutes and failed intermittently. Re-run twice to confirm it isn't
itself flaky; both times 41/41 passed.

## Files changed
- `modules/Aggregator/Database/Migrations/2026_07_05_110000_add_csv_bulk_import_event_type_to_agg_sync_logs_table.php` — new.
- `modules/Aggregator/Database/Migrations/2026_07_05_110001_create_agg_csv_import_batches_table.php` — new.
- `modules/Aggregator/Config/config.php` — `csv_import_row_threshold`, `csv_import_max_tries`.
- `modules/Aggregator/Models/AggCsvImportBatch.php` — new.
- `modules/Aggregator/Services/CsvImportService.php` — new.
- `modules/Aggregator/Jobs/CsvBulkImportJob.php` — new.
- `modules/Aggregator/Http/Controllers/Admin/CsvImportController.php` — new.
- `modules/Aggregator/Http/Controllers/Admin/PrimaryStoreSettingsController.php` — new.
- `modules/Aggregator/Http/Controllers/Admin/ManualProductController.php` — `redirectToPrimaryStoreCreate()`.
- `modules/Aggregator/Routes/web.php` — primary-store settings + csv-import routes, manual-products create redirect.
- `modules/Aggregator/Resources/views/admin/primary-store/settings.blade.php` — new.
- `modules/Aggregator/Resources/views/admin/csv-import/create.blade.php` — new.
- `modules/Aggregator/Resources/views/admin/csv-import/preview.blade.php` — new.
- `modules/Aggregator/Resources/views/admin/csv-import/status.blade.php` — new.
- `modules/Aggregator/docs/PRIMARY_STORE_GUIDE.md` — new.
- `resources/views/admin/layouts/app.blade.php` — new "فروشگاه اصلی" sidebar section.
- `e2e/aggregator-primary-store-phase04.spec.mjs` — new, 9 tests.
- `e2e/aggregator-canonical-matching.spec.mjs` — `test.setTimeout(420_000)` on its own test 11 (was 240s; still crept past under load).
- `e2e/aggregator-primary-store.spec.mjs` — `test.setTimeout(150_000)` on its test 9's first sub-test.

# Phase 05 — Legacy Botble Data Migration into Aggregator Primary Store
## STATUS: COMPLETED
## Last updated: 2026-07-05

Per `phase-05-legacy-botble-import.txt`. One-time migration of touchvitrin.com's
retired Botble-CMS catalog (`ec_products`/`slugs`/`ec_product_categories`/
`ec_product_category_product` SQL dumps) into the Aggregator primary store,
with exact slug/image preservation for SEO continuity.

## Audit findings (section 0, before any code)

1. **Slug resolution — scenario (a), not (b)**: `PublicProductController::show()`
   already does `AggRawProduct::where('slug', $slug)->firstOrFail()` — a
   stored, unique `slug` column, no dynamic `Str::slug()` at request time
   (added in Phase 1/2, `2026_07_02_090000_add_slug_to_agg_raw_products_table.php`).
   **No schema/controller fix needed** — the blocking-gap branch of the spec's
   audit step doesn't apply here.
2. Full `agg_raw_products` schema reviewed across all 4 prior migrations —
   no `content`/`long_description` column and no `sale_price`/`original_price`
   column existed. Added `long_description` (see below); logged
   original-price-preservation as a Phase 6 candidate per the spec's own
   guidance (no column invented under time pressure).
3. **No self-hosted upload code exists anywhere in the module** — `image_url`
   was designed purely as an external hotlink string (Phase 1 comment:
   *"hotlink، بدون میزبانی مجدد در این فاز"*). This phase's image work is
   therefore pure URL-string construction (`base_url + relative_path`),
   verified with real HTTP requests — no `Storage::` calls needed, since the
   site owner already manually copied files to `touchvitrin.com/storage/`
   (confirmed reachable and correct via live requests during audit).
4. Collision check: no *textual* slug collision existed, but the primary
   store (`agg_site_id=637`) had **6 leftover Playwright test-fixture rows**
   from Phase 04 (`p4-valid-1..5`, `idem-test-1`) using `external_product_id
   = 1..6` — colliding with real legacy Botble product IDs 1-6 on the actual
   upsert matching key `(agg_site_id, external_product_id)`. Since
   `ProductSyncService::upsert()` preserves the *existing* slug on update,
   importing would have silently kept the wrong test slugs for products 1-6
   instead of their real legacy slugs. **Flagged to the site owner, who chose
   to delete the 6 leftover rows** before import (not a decision made
   unilaterally, per the spec's explicit "stop and ask" requirement here).

### Data anomalies found during audit (informational, all handled by skip+log)
- 20 of the 2127 `is_variation=0` rows have no legacy slug row at all
  (spec anticipated 0) — skipped, logged as `missing_slug`, no fallback
  slug generated (would violate exact-slug-preservation).
- 1 orphan slug row (`reference_id=2875`) points to a product ID that
  doesn't exist in the dump — harmless, nothing to import for it.
- 1 product has both `price` and `sale_price` NULL — skipped, `missing_price`.
- 78 non-variation products have no main image (`image` NULL/empty) —
  imported with `image_url=NULL`, no HTTP check attempted for these.
- 3 non-variation products have no category pivot row — `category_raw=NULL`.
- All 2127 non-variation source rows show `stock_status='out_of_stock'`
  (a genuine data characteristic of the retired catalog, not a bug).
- **~33% of `image` values in the source are already complete absolute
  URLs** (e.g. `https://touchvitrin.com/storage/general/import/xxx.jpg`),
  not relative paths — the spec's literal "always prefix with base URL"
  instruction would have double-prefixed these into broken links. Fixed by
  detecting `http://`/`https://` and passing those through unmodified,
  while still prefixing genuinely-relative (including garbled/malformed,
  e.g. `httpstouchvitrincomproducts...jpg`) paths — verified with a random
  sample of 20 mixed cases, all returned real HTTP 200.

## What was built

- **Schema**: `add_long_description_to_agg_raw_products_table` (nullable
  LONGTEXT, holds Botble's `content` — the long SEO-article HTML — kept
  fully separate from the existing short `description`, per the spec's
  explicit "don't merge/truncate" requirement); `add_legacy_botble_import_
  event_type_to_agg_sync_logs_table` (same raw-`ALTER...MODIFY` enum pattern
  as Phases 2/4, doctrine/dbal not installed); `create_agg_legacy_import_
  batches_table` (status/counts/skip-reasons/broken-image-list per run,
  used both for console reporting and as the export command's precise
  time-window scope).
- **`AggRawProduct`**: `long_description` added to `$fillable`.
  **`PublicProductController`/`front.products.show.blade.php`**: renders
  `long_description` (sanitized via the existing `HtmlSanitizerService`,
  same allow-list as `description`) in its own "توضیحات تکمیلی" tab —
  otherwise the imported SEO copy would be stored but invisible.
- **`ProductSyncService::upsert()`** extended (reused, not forked) in two
  minimal, backward-compatible ways: (1) an explicit `slug` key in the
  payload is now honored on creation instead of always auto-generating from
  title — required to preserve Botble's exact Latin slugs against Persian
  titles; (2) a `skip_matching` flag, defaulting to `false` (all existing
  callers unaffected), lets a caller suppress the automatic
  `MatchingService::processNewProduct()` call on creation — required for
  Safeguard 3 below. **A real bug was caught and fixed here**: the first
  working version of this phase's import command left this flag unset,
  and discovered during manual verification that `upsert()` unconditionally
  ran the matching pipeline on every new row regardless — silently violating
  Safeguard 3 (~981 of 2106 rows got auto-canonicalized during the *local*
  import, before the fix).
- **`LegacyBotbleImportService`** (`modules/Aggregator/Services/`) — reads
  only from local staging tables (`legacy_ec_products`, `legacy_slugs`,
  `legacy_ec_product_categories`, `legacy_ec_product_category_product`) via
  the `DB` facade (no raw `.sql` parsing); builds the category breadcrumb by
  walking `parent_id` to root (`0`); maps price (`sale_price ?? price`),
  `stock_status` (Botble's `in_stock`/`out_of_stock` → this schema's
  `instock`/`outofstock`), multi-category products (first pivot row →
  `category_raw`, rest → `attributes_json.additional_categories`); builds
  `image_url` with the absolute-URL-passthrough fix above; writes every row
  through `ProductSyncService::apply()` with `skip_matching: true`; verifies
  every non-null `image_url` with a real concurrent HTTP HEAD request
  (`Http::pool`, **redirects explicitly disabled** — see bug below).
- **`LegacyBotbleImportJob`** (`ShouldQueue`, same tries/try-catch/
  `AggSyncLog::record()` structure as Phase 01's `BulkImportProductsJob` /
  Phase 04's `CsvBulkImportJob`) — delegates all work to the service above.
- **`aggregator:import-legacy-botble-catalog`** — local-only command;
  resolves the primary store dynamically (`is_primary_store=true`, never a
  hardcoded ID); `--queue` to genuinely dispatch to Redis, default
  `dispatchSync()` for a one-shot local CLI run; `--skip-image-verify` for
  fast iteration; prints a full skip-reason/broken-image report.
- **`aggregator:export-legacy-botble-sql --batch={id}`** — Safeguard 1: no
  `id` column exported, production's own `AUTO_INCREMENT` assigns IDs.
  Safeguard 2: scoped strictly to the given batch's
  `created_at` window (`started_at`..`completed_at`), never a full-table
  dump. Also fixes an ID-portability issue the spec's literal wording
  didn't anticipate: `agg_site_id` is written as a scalar subquery
  (`(SELECT id FROM agg_sites WHERE is_primary_store=1 LIMIT 1)`) rather
  than a hardcoded local ID, since production's own primary-store row will
  almost certainly have a different numeric ID.
- **`aggregator:match-legacy-botble-products`** (Safeguard 3) — a fully
  separate command, meant to run **on production only**, after the SQL
  import is confirmed. Processes only the primary store's rows still missing
  `canonical_product_id` through the *existing*, unmodified
  `MatchingService::processNewProduct()` — idempotent (already-canonicalized
  rows are untouched on re-run).
- **`modules/Aggregator/docs/LEGACY_BOTBLE_IMPORT_GUIDE.md`** — Persian,
  step-by-step instructions for the site owner: staging-table import, local
  catalog import, SQL export, phpMyAdmin import, and the production-only
  matching command — with real commands, not placeholders.

### Two real bugs found and fixed during manual verification (before writing tests)
1. **Safeguard 3 violation** (described above under `ProductSyncService`) —
   `upsert()`'s pre-existing automatic matching call ran during the local
   import regardless of intent; fixed with the `skip_matching` flag.
   Verified: a full reset + re-import now leaves all 2106 rows with
   `canonical_product_id=NULL`, and the separate `match-legacy-botble-
   products` command is the only thing that changes that (981 became
   first-mover canonical, 1125 stayed unlinked — plausible given how many
   near-duplicate color/shade variants exist across the retired catalog).
2. **Broken-image detection was silently defeated by production's own
   redirect behavior**: `touchvitrin.com/storage/{missing-file}` returns
   `302 → homepage`, not a real `404`. Laravel's HTTP client follows
   redirects by default, so every "broken" image resolved to the homepage's
   `200` and was reported as verified-OK. Fixed by disabling redirects
   (`withOptions(['allow_redirects' => false])`) before checking
   `->successful()`. Confirmed with a real 200-vs-404-vs-302 comparison
   against production, and caught by e2e test 6 (see below) before this fix
   was in place — the test genuinely failed first, then passed after the
   fix.
3. A local-only, non-functional issue: the CLI's default 128M `memory_limit`
   was exhausted *after* the real import work finished (Laravel Debugbar's
   query-log collector accumulating across ~2100 upserts, `APP_DEBUG=true`
   locally) — data was already correctly saved and the batch already marked
   `completed` before the crash, but the scary fatal error and non-zero-ish
   output warranted a fix: `ini_set('memory_limit', '512M')` in the command
   plus explicit `DB::disableQueryLog()`/Debugbar-disable in the job.

## Explicitly NOT built (per spec's Out of Scope, section 3)
- No reconstruction of `is_variation=1` → parent linkage (2127 of 3145
  Botble rows are variations; not guessable from the provided dumps).
- No change to the Phase 2 matching/canonicalization logic itself — legacy
  rows go through the exact same `MatchingService::processNewProduct()`,
  just deferred to run on production instead of during the local import.
- No change to the API-connected seller flow or core Shop module files.
- No general-purpose "any CMS import" abstraction — this is a one-time,
  Botble-schema-specific command.
- No zip-extraction/file-copy logic — the site owner placed image files on
  production manually; this phase only builds and verifies URLs.

## Real import results (local run, batch #10 — the one exported to production)
- **2127** non-variation source rows processed → **2106 created**, **21
  skipped** (20 `missing_slug`, 1 `missing_price`).
- **2028** of 2106 image URLs verified with a real HTTP 200 against
  `touchvitrin.com/storage/`; **0** broken (the site owner's manual image
  copy was thorough) — the remaining 78 products genuinely have no source
  image (`image_url=NULL`, not counted as broken).
- Storage convention used: none new — `image_url` is a plain hotlink string
  to the site owner's own already-existing `touchvitrin.com/storage/`
  path (Laravel's standard `public` disk convention, already in use
  elsewhere in the app via `app/Services/MediaService.php`), same as every
  other Aggregator seller's `image_url`.
- Exported SQL: `storage/app/private/aggregator-legacy-import-batch-10.sql`
  (2106 `INSERT`-only rows, no `id` column, `agg_site_id` as a dynamic
  subquery) — validated by importing it into a disposable scratch database
  against a copy of the real `agg_raw_products` schema; imported cleanly,
  0 errors, exactly 2106 rows landed with correct slugs/content.

## Testing (`e2e/aggregator-legacy-botble-import.spec.mjs`, scenarios 1-7 from section 5)
```
Running 7 tests using 1 worker
  ✓ 1. slug preservation: 5 real products (import run) — /products/{exact-slug}
       returns 200 with exact title/description (2.3m)
  ✓ 2. image preservation: image_url self-hosted, exact filename, resolves
       200 on the rendered page (9.8s)
  ✓ 3. category breadcrumb: 2 of the 5 match the real parent_id chain in
       legacy_ec_product_categories (1.4s)
  ✓ 4. variation exclusion: no agg_raw_products row created for any
       is_variation=1 source row (360ms)
  ✓ 5. idempotency: re-running the import twice creates no duplicate rows (19.2s)
  ✓ 6. missing image reporting: a product with a genuinely-broken image path
       is flagged, not silently skipped (2.8m) — failed once before the
       redirect-following fix above, passed after
  ✓ 7. matching pipeline integration: imported products flow through the
       existing Phase 02 pipeline, not bypassed (37.4s)
  7 passed (6.2m)
```
Scenario 5 test products chosen for variety per the spec: different
categories/depths (2-4 levels), one with a very long/garbled 188-character
slug (id 3004, itself a real Botble data artifact), one with real
`long_description` content to confirm the new tab renders.

Full flat regression (scenario 8), fresh run after all Phase 05 changes:
```
npm run test:aggregator
  41 passed (3.4m)
```
Zero regressions from the `ProductSyncService`/`AggRawProduct`/config
changes — every existing caller of `upsert()` omits `skip_matching`, so
`?? false` preserves prior behavior exactly.

## Files changed
- `modules/Aggregator/Database/Migrations/2026_07_05_120000_add_long_description_to_agg_raw_products_table.php` — new.
- `modules/Aggregator/Database/Migrations/2026_07_05_120001_add_legacy_botble_import_event_type_to_agg_sync_logs_table.php` — new.
- `modules/Aggregator/Database/Migrations/2026_07_05_120002_create_agg_legacy_import_batches_table.php` — new.
- `modules/Aggregator/Models/AggRawProduct.php` — `long_description` added to `$fillable`.
- `modules/Aggregator/Models/AggLegacyImportBatch.php` — new.
- `modules/Aggregator/Services/ProductSyncService.php` — `slug`/`skip_matching` payload keys honored in `upsert()`; `long_description` written.
- `modules/Aggregator/Services/LegacyBotbleImportService.php` — new.
- `modules/Aggregator/Jobs/LegacyBotbleImportJob.php` — new.
- `modules/Aggregator/Console/Commands/ImportLegacyBotbleCatalogCommand.php` — new.
- `modules/Aggregator/Console/Commands/ExportLegacyBotbleSqlCommand.php` — new.
- `modules/Aggregator/Console/Commands/MatchLegacyBotbleProductsCommand.php` — new.
- `modules/Aggregator/Providers/AggregatorServiceProvider.php` — registers the 3 new commands.
- `modules/Aggregator/Config/config.php` — `legacy_import_image_base_url`, `legacy_import_product_base_url`, `legacy_import_max_tries`, `legacy_import_http_timeout`, `legacy_import_http_concurrency`.
- `modules/Aggregator/Http/Controllers/Front/PublicProductController.php` — builds/passes `longDescriptionHtml`.
- `modules/Aggregator/Resources/views/front/products/show.blade.php` — new "توضیحات تکمیلی" tab.
- `modules/Aggregator/docs/LEGACY_BOTBLE_IMPORT_GUIDE.md` — new.
- `e2e/aggregator-legacy-botble-import.spec.mjs` — new, 7 tests.
- Local-only (not for upload): `legacy_ec_products`/`legacy_slugs`/`legacy_ec_product_categories`/`legacy_ec_product_category_product` staging tables in the local `my_cms` database, and the 6 leftover Phase 04 test-fixture rows deleted from `agg_raw_products` (site 637) with the site owner's explicit confirmation.

## Deliverable for the site owner
- `storage/app/private/aggregator-legacy-import-batch-10.sql` — 2106
  INSERT-only rows, ready for phpMyAdmin import into production.
- After confirming that import succeeded: run
  `php artisan aggregator:match-legacy-botble-products` **on production**
  (same cron/SSH method as other artisan commands in this project).
- Full instructions: `modules/Aggregator/docs/LEGACY_BOTBLE_IMPORT_GUIDE.md`.

# Phase 06 — Real Category Taxonomy for Aggregator Module
## STATUS: COMPLETED
## Last updated: 2026-07-05

## Audit findings (section 0, before any code)
1. **`category_raw` usage** — confirmed every read/write site: migration
   comment (`agg_raw_products`), `AggRawProduct::$fillable`, the manual
   admin form + `ManualProductController` validate/persist, the public
   product page (read-only display), `ProductSyncService` (API sync
   payload), `LegacyBotbleImportService`/`ExportLegacyBotbleSqlCommand`
   (Phase 05 breadcrumb writer). Left **completely untouched** everywhere
   — this phase only adds a parallel structured system. CSV bulk import
   had **no** category column at all before this phase (net-new).
2. **Primary store `agg_site_id`** — the spec doc said "previously
   confirmed as 2"; actual local value is **637** (`site_name =
   TouchVitrine`). Stale note in the doc, not a real discrepancy — nothing
   in the codebase hardcodes the numeric id; every existing command
   resolves it dynamically via `AggSite::where('is_primary_store', true)`,
   and the new commands/exports follow the same convention. Spot-checked
   slug `liquid-lipstick-golden-rose-code-lgcr-08` → `external_product_id
   = 1`, `agg_site_id = 637` ✅ matches the doc's example. 2106 legacy rows
   confirmed intact.
3. **Tree convention** — `Modules\Shop`'s own product-category system
   (unrelated module, no code dependency taken) uses a plain adjacency
   list: `parent_id` nullable self-FK with `nullOnDelete()`, `order`-style
   column, recursive `childrenRecursive()`/`tree()`/`flatTree()` helpers.
   `agg_categories` mirrors this shape exactly — no nested sets, no new
   inconsistent pattern, and no cross-module code reference (verified via
   the existing core-shop isolation regression test).
4. **Existing admin form (Phase 03) / CSV import (Phase 04)** — single
   product form is a shared Blade partial (`_form.blade.php`) posting
   through `ManualProductController` → `ProductSyncService::apply()`; CSV
   import is a preview-then-commit flow (`CsvImportService`,
   `EXPECTED_COLUMNS` constant, per-row `errors[]` reported at preview
   time). Both extended in-place rather than duplicated.
5. **Staging data already present** — the site owner had already dumped
   `ec_product_categories.sql`/`ec_product_category_product.sql` (same
   phpMyAdmin-into-local-dev workflow as Phase 05) and the corresponding
   `legacy_ec_product_categories` (143 rows) / `legacy_ec_product_category_product`
   (2569 rows) staging tables already existed locally. Spot-checked
   "آرایش لب" (id 5, parent_id 1) is a child of "لوازم آرایش" (id 1) ✅.
   Dry-run scoping check (read-only, before writing any code): 2547 of
   2569 pivot rows / 2103 of 2125 distinct product_ids matched an existing
   primary-store raw product; 22 rows / 22 products did not (consistent
   with the ~21 skipped-during-Phase-05-import products).

## Category images — explicit decision (per spec's stop-and-ask)
Only 10 of the 143 categories have a non-empty `image` path. Two
questions were put to the site owner before writing any image-handling
code:
1. Migrate now vs. defer → **migrate now**.
2. How — checking Phase 05's actual code revealed it does **not**
   self-host product images (no download/copy-to-storage code exists
   anywhere in the Aggregator module); it hotlinks `image_url` as a full
   external URL and only does an HTTP HEAD check to verify the link isn't
   broken. The spec doc's phrase "same self-hosted image approach from
   Phase 05" didn't match reality (the actual self-hosted pattern in this
   codebase belongs to `Modules\Shop`'s separate, older `Product` model,
   unrelated to Aggregator) → corrected with the site owner, who chose
   **hotlink, matching the real Phase 05 pattern**. `agg_categories.image`
   stores the full URL (`https://touchvitrin.com/storage/product-categories/{id}.png`),
   reusing the existing `aggregator.legacy_import_image_base_url` config
   value — same as `AggRawProduct.image_url`.

## What was built
- **Schema**: `agg_categories` (id preserved 1-143 from Botble source,
  `parent_id` self-FK nullable/`nullOnDelete`, `slug` unique, `image`
  nullable full-URL string, `order`, `is_featured`, timestamps) and
  `agg_category_product` pivot (`category_id`, `agg_raw_product_id`,
  composite primary key — doubles as the unique constraint idempotency
  relies on).
- **Models**: `AggCategory` (parent/children/`childrenRecursive`/`tree()`/
  `flatTree()`, mirroring `Modules\Shop\ProductCategory`'s shape without
  any code dependency on it); `AggRawProduct::categories()` belongs-to-many
  (parallel to, not replacing, `category_raw`).
- **`aggregator:import-category-tree`** — reads `legacy_ec_product_categories`,
  upserts `agg_categories` preserving source ids in two passes (root-first,
  then `parent_id`, so the self-referencing FK never points at a
  not-yet-inserted row), maps source `parent_id=0` → `NULL`, builds the
  hotlink image URL from config. Idempotent via `updateOrCreate` keyed on
  `id`.
- **`aggregator:backfill-legacy-product-categories`** — reads
  `legacy_ec_product_category_product`, resolves each `product_id` against
  `agg_raw_products.external_product_id` **scoped to the primary store's
  `agg_site_id`** (critical — `external_product_id` is only unique per
  site), `insertOrIgnore`s into `agg_category_product` (idempotent),
  reports matched/unmatched counts and lists unmatched `(category_id,
  product_id)` pairs rather than dropping them silently.
- **SQL export commands** (`aggregator:export-category-tree-sql`,
  `aggregator:export-legacy-category-backfill-sql`) — the category tree
  export is simple `INSERT ... ON DUPLICATE KEY UPDATE` since ids are
  preserved/explicit (unlike Phase 05's product export, which had to omit
  `id` entirely). The pivot export is the harder case: `agg_raw_product_id`
  is a **local** auto-increment surrogate that won't match production's
  id for the same row, so each chunk of ~500 pivot rows is emitted as an
  `INSERT ... SELECT` joining a literal derived table of
  `(category_id, external_product_id)` pairs against `agg_raw_products`
  through a dynamic `agg_site_id` subquery (same pattern Phase 05 used for
  site-id resolution) — production resolves the real local id for each
  row at import time, and rows with no corresponding product (e.g. the 22
  unmatched) simply produce zero JOIN rows, no error. Both files were
  round-trip validated by executing them directly against the local
  database (`mysql ... < file.sql`) — 0 errors, idempotent re-run
  confirmed (unchanged row counts).
- **Admin category picker** — nested checkbox tree
  (`_category-tree-checkboxes.blade.php`) added to the manual-product
  form; `ManualProductController` validates `category_ids[]` against
  `agg_categories` and syncs the pivot via `$row->categories()->sync()`
  **after** `ProductSyncService::apply()` returns (kept out of `apply()`
  itself deliberately — category assignment is an admin-only decision,
  not something API-connected seller payloads should ever be able to
  drive).
- **Admin category tree management screen** — `CategoryController`
  (index/create/edit/destroy + a `move` action swapping `order` with the
  adjacent sibling for reordering), routes under
  `admin/aggregator/categories`, views following the same Tailwind
  conventions as `Modules\Shop`'s admin category screens (no code
  dependency, just matching visual style), sidebar link added under the
  existing "فروشگاه اصلی" submenu.
- **CSV bulk import — optional `category` column** — added to
  `CsvImportService::EXPECTED_COLUMNS` (not required). Accepts either an
  exact case-sensitive category name or a numeric id; resolved once per
  `analyze()`/`commit()` call via a cached name/id lookup (no N+1).
  Unknown category values are reported as a normal preview-stage row
  error (`"دسته‌بندی «...» پیدا نشد"`), consistent with every other
  validation error in this flow — nothing is auto-created. Blank category
  cells leave existing category assignments untouched (don't wipe a
  manually-assigned category on a CSV re-import that doesn't mention one).

## Explicitly NOT built (per spec's Out of Scope, section 3)
- No public-facing category browsing/filtering page (`/products?category=`)
  — noted as a Phase 7 candidate.
- No fuzzy-matching of existing `category_raw` strings to the new
  taxonomy for non-legacy products.
- No change to `Modules\Shop`'s own category system.
- `category_raw` was not deleted/altered on any row, anywhere.

## Backfill results (local run, exported for production)
- **143** categories imported (matches the source exactly).
- **2569** total source pivot rows → **2547 matched** (2103 of 2125
  distinct products) and linked; **22 unmatched** (products that don't
  exist in `agg_raw_products` — the Phase 05 skipped/excluded set),
  reported by id pair, not silently dropped.
- Known example (`liquid-lipstick-golden-rose-code-lgcr-08`,
  `external_product_id=1`) confirmed linked to category **37 (رژ لب)** —
  exact match against the source pivot, not "has some category."
- Category images: 10 of 143 categories have one; hotlinked (see decision
  above), 133 have `image=NULL`.

## Testing (`e2e/aggregator-category-taxonomy.spec.mjs`, all 7 scenarios from section 5)
```
Running 7 tests using 1 worker
  ✓ 1. category tree import: 143 rows, 3 known parent/child pairs match source exactly (1.4-1.6s)
  ✓ 2. backfill accuracy: known example product links to its exact source category (0.9s)
  ✓ 3. backfill scoping: no category links created for another site's raw products
       sharing the same external_product_id (1.5s)
  ✓ 4. backfill reporting: unmatched pivot row count is reported, not silently dropped (0.9s)
  ✓ 5. admin category picker: assigning a category via the manual-product form
       persists agg_category_product (5.8-7.1s)
  ✓ 6. CSV category column: valid name links correctly; unknown name is a preview
       validation error, not silently skipped (4.8-5.4s)
  ✓ 7. idempotency: re-running both category-tree import and the backfill twice
       creates no duplicate rows (3.1-3.2s)
  7 passed (23.3s)
```
One real regression caught and fixed during the full-suite run: a docblock
comment in `AggCategory.php` explaining the adjacency-list convention
literally named `Modules\Shop\ProductCategory`, which tripped the existing
core-shop isolation regression test (`aggregator-canonical-matching.spec.mjs`,
scenario 12 — greps for any `Modules\Shop\` reference inside
`modules/Aggregator`). Reworded the comment to describe the convention
without the literal namespace string; isolation is real (no actual code
dependency was ever added), only the comment text tripped the grep.

Full flat regression (scenario 8), fresh run after all Phase 06 changes,
new spec appended to `test:aggregator`:
```
npm run test:aggregator
  48 passed (3.7m)
```
Zero regressions.

## Files changed
- `modules/Aggregator/Database/Migrations/2026_07_05_130000_create_agg_categories_table.php` — new.
- `modules/Aggregator/Database/Migrations/2026_07_05_130001_create_agg_category_product_table.php` — new.
- `modules/Aggregator/Models/AggCategory.php` — new.
- `modules/Aggregator/Models/AggRawProduct.php` — `categories()` belongs-to-many added.
- `modules/Aggregator/Console/Commands/ImportCategoryTreeCommand.php` — new.
- `modules/Aggregator/Console/Commands/BackfillLegacyProductCategoriesCommand.php` — new.
- `modules/Aggregator/Console/Commands/ExportCategoryTreeSqlCommand.php` — new.
- `modules/Aggregator/Console/Commands/ExportLegacyCategoryBackfillSqlCommand.php` — new.
- `modules/Aggregator/Providers/AggregatorServiceProvider.php` — registers the 4 new commands.
- `modules/Aggregator/Http/Controllers/Admin/CategoryController.php` — new.
- `modules/Aggregator/Http/Controllers/Admin/ManualProductController.php` — category tree passed to create/edit views, `category_ids` validated, `syncCategories()` after `apply()`.
- `modules/Aggregator/Services/CsvImportService.php` — `category` added to `EXPECTED_COLUMNS`, name/id resolution + validation + sync in `commit()`.
- `modules/Aggregator/Http/Controllers/Admin/CsvImportController.php` — sample CSV includes `category` column.
- `modules/Aggregator/Resources/views/admin/manual-products/_form.blade.php` — category picker section added.
- `modules/Aggregator/Resources/views/admin/manual-products/_category-tree-checkboxes.blade.php` — new.
- `modules/Aggregator/Resources/views/admin/categories/index.blade.php` — new.
- `modules/Aggregator/Resources/views/admin/categories/create.blade.php` — new.
- `modules/Aggregator/Resources/views/admin/categories/edit.blade.php` — new.
- `modules/Aggregator/Resources/views/admin/categories/_form.blade.php` — new.
- `modules/Aggregator/Resources/views/admin/categories/_tree-node.blade.php` — new.
- `modules/Aggregator/Resources/views/admin/csv-import/create.blade.php` — column table/help text updated for `category`.
- `resources/views/admin/layouts/app.blade.php` — sidebar link to category management added.
- `modules/Aggregator/Routes/web.php` — `admin/aggregator/categories` route group.
- `package.json` — new spec appended to `test:aggregator`.
- `e2e/aggregator-category-taxonomy.spec.mjs` — new, 7 tests.
- Local-only (not for upload): `legacy_ec_product_categories`/`legacy_ec_product_category_product` staging tables already present in the local `my_cms` database (from the site owner's phpMyAdmin export, same as Phase 05's workflow).

## Deliverable for the site owner
- `storage/app/private/aggregator-category-tree.sql` — 143 rows,
  `ON DUPLICATE KEY UPDATE` (idempotent), ready for phpMyAdmin import.
  **Import this one first.**
- `storage/app/private/aggregator-legacy-category-backfill.sql` — 2569
  source pivot rows re-resolved via `external_product_id` + a dynamic
  primary-store subquery at import time (not local ids). **Import this one
  second**, after the category tree file.
- Both files are safe to re-run (idempotent) if something goes wrong
  mid-import.

---

# Phase 07 — Public Category Display, Browsing & Filtering
## STATUS: COMPLETED
## Last updated: 2026-07-06

## Audit findings (section 0, before any code)
1. **`/products` de-duplication — already dedupes by canonical product,
   contrary to the spec doc's "2106 raw results" assumption.**
   `PublicCatalogController::index()` groups `AggRawProduct::publiclyVisible()`
   rows by `canonical_product_id ?? 'raw-'.$id`, picks one **representative**
   per group (primary-store site wins the tie-break, else lowest id),
   exposes `member_count`, and paginates the **groups**, not raw rows. The
   category page in this phase replicates this exact grouping/representative/
   sort logic rather than inventing a different display rule — required by
   spec section 3's "don't introduce a different, inconsistent display rule
   between the two pages."
2. **`PublicProductController::show()` loaded no category data at all** —
   only `['site', 'canonicalProduct']` were eager-loaded; `AggRawProduct::
   categories()` (built in Phase 06) was never wired into this controller or
   view. `category_raw` (legacy plain-text field) was displayed instead,
   unrelated to the structured taxonomy.
3. **No standalone product-card partial existed** — the card markup was
   inline inside the `@foreach` in `front/products/index.blade.php`.
   Extracted into `front/products/_card.blade.php` so both `/products` and
   the new category page render identical cards from one file, instead of
   duplicating markup.
4. **Phase 06 tree helpers confirmed** (`AggCategory::children()`,
   `childrenRecursive()`, `tree()`, `flatTree()`) — none returned a flat
   descendant-id list needed for the category filter query, so one small
   static helper (`selfAndDescendantIds()`) was added, following the same
   recursive-query style as the existing `flatTree()` rather than a new
   pattern.
5. **Route collision check** — `/products/category/{slug}` (3 segments) vs.
   `/products/{slug}` (2 segments) cannot collide; Laravel matches by full
   segment-count pattern, not registration order. Registered the new route
   before `/products/{slug}` anyway as defensive convention. Named
   `aggregator.products.category` to match the existing flat (ungrouped)
   naming style of the two other front routes.

## What was built
- **`AggCategory::selfAndDescendantIds(int $categoryId): array`** — self +
  all nested descendant ids, reusing the same recursive-DB-query style as
  the existing `flatTree()` helper.
- **Product-card partial extraction** —
  `modules/Aggregator/Resources/views/front/products/_card.blade.php`,
  `@include`d from both `/products` (index) and the new category page.
- **Category tags on the product detail page** — `PublicProductController`
  now eager-loads `categories`; `show.blade.php` renders them as clickable
  tags (reusing the site's existing `.tags .tags__list` convention from the
  blog post-tags markup) right under the product title, only when the
  product has at least one assigned category.
- **`PublicCategoryController::show()`** — `GET /products/category/{slug}`.
  Resolves the category, computes descendant ids, queries
  `AggRawProduct::publiclyVisible()->whereHas('categories', ...)` scoped to
  that id set, applies the **exact same** group/representative/dedupe logic
  as `PublicCatalogController::index()`, then applies (in order): optional
  `price_min`/`price_max` filtering on the representative's price, and
  sorting — `sort=price_asc` / `price_desc` override, otherwise falls back
  to the same default (representative `created_at` desc) as the main
  listing, preserving the existing priority ordering instead of replacing
  it.
- **Category browse view** — sidebar (parent breadcrumb link + current
  category highlighted + direct children, price-range form, sort `<select>`
  matching the `Modules\Shop` shop-page sidebar's existing Tailwind/BEM
  conventions — `widget-filters`, `filter-categories`, `view-options`, no
  new visual pattern) + product grid reusing `_card.blade.php` + existing
  pagination component.
- **Route**: `GET /products/category/{slug}` → `aggregator.products.category`,
  registered before `/products/{slug}`.

## Explicitly NOT built (per spec's Out of Scope, section 3)
- No brand/attribute faceted filters — price only.
- No changes to admin category management (Phase 06 territory).
- No changes to core Shop/MultiVendor category or listing pages.
- No client-side-only filtering — all filters are server-rendered,
  shareable/bookmarkable URLs (`price_min`, `price_max`, `sort`, `page`).
- No search-within-category text search.
- The main `/products` page's de-duplication logic was **not** touched —
  audit step 1 found it already dedupes correctly (no bug to flag here,
  unlike the spec doc's stale assumption).

## Bug found, NOT fixed (out of scope, flagged separately)
While building an E2E fixture for the "invisible product" visibility test,
found that `AggRawProduct::toggleVisibility()` silently fails to hide a
**freshly created** (not yet reloaded) model: `is_visible` isn't present in
`$attributes` immediately after `::create()` (Eloquent doesn't refetch DB
column defaults on insert), so `$this->is_visible` reads as `null`, and
`! null === true` — the toggle flips "unset" to `true` instead of the
intended `true → false`. Reproduced directly in tinker:
```
$p = AggRawProduct::create([...]);      // is_visible not in $attributes
$p->toggleVisibility();                  // sets is_visible = true (bug)
$p->refresh(); $p->toggleVisibility();   // sets is_visible = false (correct)
```
Only affects the create-then-immediately-toggle sequence in the same
request/process — any product loaded via a fresh query (the normal seller/
admin UI flow: list page → click toggle) is unaffected, which is likely why
this was never caught. Not fixed here per the spec's explicit instruction
not to blur an unrelated bug fix into this phase's diff; the E2E fixture
bypasses it with a direct query-builder update
(`AggRawProduct::whereKey($id)->update(['is_visible' => false])`), the same
safe pattern the model already uses internally for `canonical_product_id`.

## Testing (`e2e/aggregator-category-browsing.spec.mjs`, all 8 scenarios from section 5)
```
Running 8 tests using 1 worker
  ✓ 1. product detail page: product with 2 assigned categories shows exactly 2 tags linking correctly
  ✓ 2. category page — direct match: shows a product directly assigned to it
  ✓ 3. category page — descendant inclusion: parent page also shows a child-only product
  ✓ 4. de-duplication consistency: canonical group with 2 sellers shows as ONE card with the same representative/count rule as /products
  ✓ 5. price filter: only in-range products returned, and the filter persists across pagination
  ✓ 6. sort: price-ascending returns correct order; default sort preserves recency priority
  ✓ 7. visibility rules: invisible product and inactive-site product do not appear on the category page
  ✓ 8. route collision check: /products/category/{slug} and /products/{slug} both resolve correctly, no shadowing
  8 passed
```

Full flat regression (scenario 9), fresh run after all Phase 07 changes,
new spec appended to `test:aggregator`:
```
npm run test:aggregator
  55 passed, 1 failed (6.5m)
  ✘ aggregator-sync.spec.mjs › 6. incremental sync delete action removes the row (soft delete)
     SyntaxError: Unexpected token '', "I"... is not valid JSON (tinker output parse failure)
```
Re-ran `aggregator-sync.spec.mjs` alone (isolated from the rest of the
suite): all 10 tests, including #6, passed cleanly. This is a pre-existing,
order-dependent flake in a file this phase never touched (no sync/site/
HMAC code was changed) — not a Phase 07 regression.

## Files changed
- `modules/Aggregator/Models/AggCategory.php` — `selfAndDescendantIds()` added.
- `modules/Aggregator/Models/AggRawProduct.php` — unchanged (already had `categories()` from Phase 06).
- `modules/Aggregator/Http/Controllers/Front/PublicCategoryController.php` — new.
- `modules/Aggregator/Http/Controllers/Front/PublicProductController.php` — eager-loads `categories`.
- `modules/Aggregator/Resources/views/front/products/_card.blade.php` — new (extracted shared partial).
- `modules/Aggregator/Resources/views/front/products/index.blade.php` — foreach loop now `@include`s the shared partial.
- `modules/Aggregator/Resources/views/front/products/show.blade.php` — category tags added under the title.
- `modules/Aggregator/Resources/views/front/products/category.blade.php` — new.
- `modules/Aggregator/Routes/web.php` — `aggregator.products.category` route added before `/products/{slug}`.
- `package.json` — new spec appended to `test:aggregator`.
- `e2e/aggregator-category-browsing.spec.mjs` — new, 8 tests.

---

## Phase 07 follow-up — route URL corrected to /product-categories/{slug}, and a real SEO-preservation bug found + fixed in the slug source
## Last updated: 2026-07-06

### The ask
Change the category browse route from `/products/category/{slug}` (this
phase's original, made-up path) to `/product-categories/{slug}`, matching
the real legacy Botble site's URL pattern, so old indexed category URLs
keep resolving on the new site.

### Critical finding — reported before proceeding, per instructions
Checked whether `agg_categories.slug` (populated by Phase 06's
`aggregator:import-category-tree`) actually matches the old live Botble
URLs, since the whole point of this change is URL preservation.
**It did not, for 142 of 143 categories.**
- `ImportCategoryTreeCommand` derived `slug` via `Str::slug($row->name)` —
  the Persian **category name**, not a real legacy URL. E.g. category id 1
  ("لوازم آرایش") was stored as `loazm-araysh` (Persian transliteration).
- The local DB already has Botble's real polymorphic slug table
  (`legacy_slugs`, one of the earlier phases' staging tables). Filtered to
  `reference_type = 'Botble\Ecommerce\Models\ProductCategory'` → exactly
  143 rows, one per category, **all with `prefix = 'product-categories'`**
  — confirming the requested route prefix is exactly right.
- Comparing `legacy_slugs.key` (the real historical slug) against the
  stored `agg_categories.slug` for the same id: **142/143 mismatched**
  (only id 104, "manto", coincidentally matched — an already-Latin word).
  Real example: id 1's actual old URL was `/product-categories/cosmetics`,
  not `/product-categories/loazm-araysh`.
- Conclusion reported to the site owner before any route change: renaming
  the route prefix alone would **not** achieve URL preservation — the slug
  values themselves needed fixing first. Site owner chose to fix the
  slugs now (not defer, not ship the mismatch).

### What was fixed
- **`ImportCategoryTreeCommand`** — `slug` is now sourced from
  `legacy_slugs` (joined by `reference_id = agg_categories.id`,
  `reference_type = 'Botble\Ecommerce\Models\ProductCategory'`), falling
  back to the old `Str::slug($name)` behavior **only** for a category with
  no matching legacy-slugs row (none occurred in practice — all 143
  resolved), with a command-line warning listing any id that falls back so
  a gap is never silent. Added a hard precondition check for the
  `legacy_slugs` staging table (same pattern as the existing
  `legacy_ec_product_categories` check) — refuses to run rather than
  silently regenerating 143 wrong slugs again if that table is missing.
- Re-ran `aggregator:import-category-tree` locally — idempotent
  `updateOrCreate` corrected all 143 `agg_categories.slug` values in place
  (0 created, 143 updated). Verified 0/143 mismatches against
  `legacy_slugs.key` afterward.
- Re-ran `aggregator:export-category-tree-sql` to regenerate
  `storage/app/private/aggregator-category-tree.sql` with the corrected
  slugs. This file already used `ON DUPLICATE KEY UPDATE ... slug =
  VALUES(slug) ...` keyed on `id` (Phase 06's existing idempotent design)
  — **re-importing this file into production will correct the wrong
  slugs already delivered there**, no new export logic needed.
- `aggregator:backfill-legacy-product-categories` re-run for
  completeness (unaffected — it only touches the `agg_category_product`
  pivot, not slugs).

### Route change
- `modules/Aggregator/Routes/web.php`: `GET /products/category/{slug}` →
  `GET /product-categories/{slug}`, same route name
  (`aggregator.products.category`) — since every internal link
  (breadcrumbs, category-tree sidebar, product-page category tags) was
  already generated via `route('aggregator.products.category', ...)`
  rather than a hardcoded path, **no Blade view needed editing** for the
  URL change to take effect; only the route definition and a stale
  docblock comment in `PublicCategoryController` changed.

### Collision check (`php artisan route:list`, before and after)
- Before: no `/product-categories*` route existed anywhere in the app.
- After: `GET|HEAD product-categories/{slug} aggregator.products.category`
  registered, distinct top-level segment from `/products` and
  `/products/{slug}` — no overlap possible.
- Also checked the app-wide catch-all page route
  (`routes/web.php:224`, `Route::get('/{slug}', ...)->where('slug',
  '^(?!products$|account$)[^/]+$')`, name `builder.page.render`): its
  regex explicitly excludes `/` from the captured segment, so it can only
  ever match a single path segment and cannot intercept the 2-segment
  `/product-categories/{slug}`. No collision there either.
- Manually verified: `GET /product-categories/cosmetics` → 200, renders
  "لوازم آرایش" (the real category, at its real corrected slug); the old
  `/products/category/cosmetics` path now correctly 404s (caught by the
  page catch-all, which has no matching CMS page for that slug — this
  route was brand-new this session and never deployed, so no live
  indexed traffic needs a redirect from it).

### Testing
Updated `e2e/aggregator-category-browsing.spec.mjs`: all 8 scenario tests'
hardcoded `/products/category/...` paths changed to
`/product-categories/...` (route name usage elsewhere in the test — none;
the spec drives real HTTP paths directly). Re-ran:
```
Running 8 tests using 1 worker
  ✓ 1-8, all passed
```

Full flat regression, fresh run after the route rename + slug fix:
```
npm run test:aggregator
  56 passed (6.6m)
```
Zero regressions (last run's one flaky, unrelated `aggregator-sync.spec.mjs`
failure did not recur).

### Files changed (this follow-up)
- `modules/Aggregator/Console/Commands/ImportCategoryTreeCommand.php` — slug now sourced from `legacy_slugs`, with fallback + warning + hard precondition check.
- `modules/Aggregator/Routes/web.php` — route URI changed to `/product-categories/{slug}`.
- `modules/Aggregator/Http/Controllers/Front/PublicCategoryController.php` — docblock URL updated.
- `e2e/aggregator-category-browsing.spec.mjs` — all hardcoded paths updated to the new URL.
- `storage/app/private/aggregator-category-tree.sql` — regenerated with corrected slugs.

### New deliverable for the site owner
- **Re-import** the regenerated `storage/app/private/aggregator-category-tree.sql`
  into production via phpMyAdmin — same idempotent `ON DUPLICATE KEY
  UPDATE` file as Phase 06, now carrying the real legacy slugs instead of
  the `Str::slug($name)` values. This corrects production's
  `agg_categories.slug` to match the old live Botble URLs. No other file
  needs re-importing (the pivot backfill file is unaffected by this fix).

---

# Phase 07b — Bugfix: Filter Sidebar on Main Listing + Pagination Display
## STATUS: COMPLETED
## Last updated: 2026-07-06

## Audit findings (section 0, before any code)
1. **`/products` had zero sidebar/filter markup.** `PublicCatalogController::
   index()` took no `price_min`/`price_max`/`sort` params at all;
   `front/products/index.blade.php` had no `sidebar`/`widget-filters`/
   `filter-categories` classes anywhere. Phase 07's filtering sidebar was
   built **only** inline inside `category.blade.php` — no standalone
   partial existed to reuse, contrary to what the spec doc assumed. One
   had to be extracted first (same pattern as Phase 07's own `_card.blade.php`
   extraction).
2. **Reproduced live**, not assumed: `curl`'d both
   `https://omidesmaeili.ir/products` and
   `https://omidesmaeili.ir/product-categories/cosmetics` directly. Both
   pages rendered Laravel's literal default vendor `tailwind.blade.php`
   pagination partial verbatim (`bg-white border-gray-300 rounded-l-md
   ... dark:bg-gray-800`, etc.) — visible in the raw HTML response.
3. **Root cause = (a), not (b) — confirmed with evidence.**
   `resources/views/layouts/app.blade.php` (the site's one master layout)
   loads only Bootstrap + the theme's own compiled `style.rtl.css` +
   FontAwesome — **Tailwind CSS is never loaded on the front end at all**.
   So the default pagination view's utility classes (including the
   `rtl:flex-row-reverse` variant it depends on for correct RTL layout
   order) have zero effect; bare unstyled anchors are left to flow under
   the page's `dir="rtl"` per plain browser bidi rules, producing exactly
   the "numbers out of order" symptom reported. This predates Phase 07
   entirely — the same unmodified `{{ $products->links() }}` call existed
   on `/products` before Phase 07 touched anything, and Phase 07's own
   category-page test 5 already proved query-string preservation
   (`price_min` surviving into page-2 links) works correctly via the
   `['path' => .., 'query' => ..]` paginator constructor options — so
   cause (b) (missing `->appends()`) was ruled out, not assumed away.
4. **No category-tree-sidebar partial existed** (see finding 1) — extracted
   one now (`_sidebar.blade.php`) rather than duplicating markup between
   the two pages.

### Permissions note — acted on before writing the fix
The broken pagination component is Laravel's own **global vendor default
view**, also used (unmodified) by other pre-existing front pages (blog,
shop, search, tags) outside modules/Aggregator. Publishing/overriding it
app-wide (`vendor:publish --tag=laravel-pagination`) would have changed
pagination everywhere, including any Tailwind-styled admin screens that
may currently render fine with that default — out of this phase's
Permissions grant. Per the spec's explicit instruction, chose **wrap, not
fork core**: a new Aggregator-local `_pagination.blade.php` partial,
`@include`d only in the two Aggregator front views, reusing the theme's
own already-correct, already-shipped markup pattern (found working as-is
in `resources/views/frontend/posts/index.blade.php` — real
`.pagination`/`.page-item`/`.page-link`/`.page-link--with-arrow` classes
matching `style.rtl.css`). No vendor or other-module file was touched.

## What was built
- **`Modules\Aggregator\Services\PublicProductListingService`** — the
  canonical-group / representative / price-filter / sort / paginate
  pipeline that used to be duplicated verbatim in both
  `PublicCatalogController::index()` and `PublicCategoryController::show()`
  (Phase 07) is now written exactly once (`filtersFrom()` +
  `paginate()`), injected into both controllers. Behavior is byte-for-byte
  identical to before — this is a refactor, not a behavior change — but
  the two pages can now never silently diverge from each other again,
  which the spec's "same backend filtering logic reused, not
  reimplemented" requirement for part A made necessary anyway.
- **`front/products/_sidebar.blade.php`** — extracted from
  `category.blade.php`, generalized with a nullable `$category`:
  - `$category` set (category page): parent-up link + current category
    highlighted + direct children — unchanged behavior from Phase 07.
  - `$category === null` (`/products`): renders `AggCategory::roots()->
    ordered()->get()` (existing Phase 06 scope, not a new query) as a
    flat top-level list, no highlight — since this page isn't scoped to
    one category.
  Both modes share the identical price-range form + sort wiring; the form
  action URL is passed in (`$filterActionUrl`) so it posts back to
  whichever page is currently rendering it.
- **`front/products/_pagination.blade.php`** — the fix for part B. Same
  real theme markup as `frontend/posts/index.blade.php`
  (`ul.pagination` > `li.page-item` > `a.page-link`, `.page-link--with-arrow`
  for prev/next with `--left`/`--right` arrow SVGs, `.active`/`.disabled`
  states), `@include`d by both Aggregator front pages in place of the old
  `{{ $products->links() }}` call.
- **`PublicCatalogController::index()`** — now accepts `price_min`,
  `price_max`, `sort` exactly like the category page (via the shared
  service), and passes `AggCategory::roots()->ordered()->get()` to the
  view for the sidebar's root-level list.
- **`index.blade.php`** — restructured into the same `block-split`
  sidebar + main-content layout as `category.blade.php` (toolbar with
  product count + sort `<select>`, product grid via the existing
  `_card.blade.php`, now the shared `_pagination.blade.php`).
- **`category.blade.php`** — simplified: the inline sidebar block replaced
  with `@include('...​_sidebar', [...])`, the inline pagination block
  replaced with `@include('...​_pagination', [...])`. No behavior change.

## Explicitly NOT built (per spec's Out of Scope, section 3)
- No brand/attribute filters, no multi-category checkbox selection on
  `/products` — clicking a category still navigates to its dedicated page.
- No change to admin category management or the legacy import/backfill
  commands.
- No change to core Shop/MultiVendor pagination or listing pages, and no
  change to Laravel's global default pagination view — see Permissions
  note above.

## Testing (`e2e/aggregator-products-filter-pagination.spec.mjs`, all 5 scenarios from section 5)
```
Running 5 tests using 1 worker
  ✓ 1. /products sidebar: renders the top-level category tree, not a child category directly, matching the category-page partial structure
  ✓ 2. /products price filter: only in-range products returned, consistent with category-page filtering behavior
  ✓ 3. pagination query preservation: page-2 link keeps price_min on /products, and keeps price_min + category slug on the category page
  ✓ 4. pagination structural correctness: theme classes used (not vendor Tailwind), ascending page numbers, no duplicates, correct prev/next arrows
  ✓ 5. category link navigation: clicking a category in /products sidebar navigates to the correct /product-categories/{slug} URL
  5 passed
```

Full flat regression (scenario 6), fresh run after all Phase 07b changes,
new spec appended to `test:aggregator`:
```
npm run test:aggregator
  61 passed (6.6m)
```
Zero regressions.

## Files changed
- `modules/Aggregator/Services/PublicProductListingService.php` — new (shared filter/sort/paginate logic).
- `modules/Aggregator/Http/Controllers/Front/PublicCatalogController.php` — uses the shared service; passes root categories + filters to the view.
- `modules/Aggregator/Http/Controllers/Front/PublicCategoryController.php` — uses the shared service instead of duplicated inline logic.
- `modules/Aggregator/Resources/views/front/products/_sidebar.blade.php` — new (extracted, generalized for both pages).
- `modules/Aggregator/Resources/views/front/products/_pagination.blade.php` — new (themed pagination, replaces the broken vendor default).
- `modules/Aggregator/Resources/views/front/products/index.blade.php` — restructured to the sidebar + toolbar + grid layout, uses both new partials.
- `modules/Aggregator/Resources/views/front/products/category.blade.php` — simplified to `@include` the two new shared partials instead of inline markup.
- `package.json` — new spec appended to `test:aggregator`.
- `e2e/aggregator-products-filter-pagination.spec.mjs` — new, 5 tests.

---

# Phase 08 — Homepage & Menu Fallback Based on Module Activation State
## STATUS: COMPLETED
## Last updated: 2026-07-06

**This phase is a deliberate, explicitly-authorized exception to every
earlier phase's strict module-isolation rule** — it touches core
routing/homepage/menu files (`routes/web.php`, `app/Http/Controllers/
Front/HomepageResolver.php`, `resources/views/components/theme/
header.blade.php`, `resources/views/frontend/partials/_footer.blade.php`),
because "which module renders the homepage" is inherently a cross-module,
core-level decision that cannot correctly live inside either module's own
isolated ServiceProvider.

## Audit findings (section 0, before any code)
1. **Homepage ownership**: `GET /` → `App\Http\Controllers\Front\
   HomeController::index()` — a core controller (not owned by
   `Modules\Shop` directly), rendering `frontend.home`. It queries
   `Modules\Shop\Models\Product`/`ProductCategory` wrapped in try/catch,
   degrading to empty collections on failure — but that only protects the
   PHP-side data fetching, not `route()` calls made later during view
   rendering (see finding 5).
2. **Main category menu source**: the DB-stored `main_menu` location
   (via `MenuService`) only holds static top-level links (Home/Shop/Blog/
   About/Contact) — no categories at all. The actual category dropdown/
   megamenu lives inline in `resources/views/components/theme/
   header.blade.php:199-236`, querying `App\Models\ProductCategory`
   (a separate core model, always autoloadable) and generating
   `route('shop.index', ['category' => $slug])` links unconditionally.
3. **Module activation mechanism (confirmed)**: `App\Modules\
   ModuleManager::isActive(string $slug): bool` →
   `Module::where('slug', $slug)->where('status', 'active')->exists()`.
   Module service providers (`ShopServiceProvider`, `AggregatorService
   Provider`) are registered **only** via `ModuleManager::loadActive()` at
   boot — neither is in `bootstrap/providers.php`. Confirmed `modules/`
   and `Modules/` are the same case-insensitive directory on this
   filesystem (APFS), so `Modules\Shop` genuinely is part of this
   DB-driven activation system (slug `shop`).
4. **Aggregator homepage content**: directly reusable —
   `PublicCatalogController::index()` + `front/products/index.blade.php`
   (with the Phase 07b category sidebar) already extends the shared theme
   layout. No new view content needed, just a callable entry point.
5. **Reproduced the current Shop-disabled behavior empirically** (toggled
   `shop` to `inactive` via `ModuleManager`, hit real pages, restored
   immediately after):
   - `GET /` → **500**, `RouteNotFoundException: Route [shop.show] not defined`
   - `GET /blog` (an unrelated page) → **also 500**,
     `RouteNotFoundException: Route [shop.cart.index] not defined`,
     thrown from `header.blade.php`
   This proved the crash isn't confined to the homepage or the category
   menu — the shared header calls `route('shop.*')` unconditionally in
   at least 4 more places (cart indicator, account-dashboard links ×4,
   mobile cart indicator), present on **every page site-wide** via the
   master layout. The footer also embeds `route('shop.cart.*'/
   'checkout.*')` into inline JS unconditionally (in two duplicate
   `<script>` blocks). A separate, unused legacy
   `resources/views/frontend/partials/_header.blade.php` has the same
   calls but is not included anywhere (dead code, confirmed via grep —
   not touched).

### Blocking scope conflict — stopped and reported before proceeding
Fixing only the homepage resolver + the category-dropdown block (the
literal "menu-link-source" named in the spec) would **not** have been
enough to make test scenario 2 pass ("Shop inactive, Aggregator active:
`/` renders the Aggregator homepage, not a 500") — the page would still
500 from the header's cart-icon `route('shop.cart.index')` call
regardless of what the homepage resolver does, since that crash happens
while rendering the shared header, before homepage content ever gets a
chance to render. This is in direct tension with the spec's own
Out-of-Scope note ("disabling Shop's checkout/cart... consequences NOT
addressed by this phase"). Reported this conflict to the site owner
before writing any fix; **decision: guard all Shop `route()` calls in
header/footer**, not just the category dropdown, since that's what's
actually required for the phase's own stated tests to pass.

## What was built

### A) Core decision point
- **`App\Http\Controllers\Front\HomepageResolver::render()`** —
  Shop active → `app(HomeController::class)->index()` (unchanged);
  else Aggregator active → `app(PublicCatalogController::class)->
  homepage($request)`; else `view('homepage-fallback')`. Pure delegation,
  no rendering logic duplicated from either module.
- `routes/web.php`: `GET /` now points at `HomepageResolver::render`
  instead of `HomeController::index` directly (same route name `home`,
  so every existing `route('home')` call site is unaffected).
- New helper **`module_active(string $slug): bool`** in `app/helpers.php`
  (thin wrapper over `ModuleManager::isActive()`), matching this file's
  existing convention (`theme_asset()`, `module_path()`) — used
  throughout the header/footer guards instead of repeating
  `app(ModuleManager::class)->isActive(...)`.

### B) Aggregator homepage
- `PublicCatalogController::homepage(Request $request): View` — a
  one-line pass-through to `$this->index($request)`, giving the resolver
  a clearly-named, dedicated entry point per the spec's wording, while
  reusing `/products`' content/layout exactly as authorized (no
  duplicated logic).

### C) Fallback placeholder (swappable)
- `resources/views/homepage-fallback.blade.php` — extends the same
  `frontend.layouts.theme` as every other front page (so header/footer
  are identical), centered "no products configured" message. A comment
  at the top of both this file and `HomepageResolver`'s fallback branch
  states explicitly: replacing this **one file's content** is the entire
  swap procedure for the future real corporate homepage — no resolver,
  routing, or Shop/Aggregator branch changes needed.

### D) Main menu category links + full header/footer crash fix
- `header.blade.php`: computes `$shopActive`/`$aggregatorActive` once at
  the top. The department megamenu (lines ~199-290) now branches:
  Shop active → unchanged `route('shop.index', ['category' => ...])`
  behavior; Shop inactive + Aggregator active → renders `AggCategory::
  roots()->ordered()->get()` (same scope Phase 06 built, reused not
  reimplemented) linking to `route('aggregator.products.category', ...)`;
  neither active → the entire "دسته‌بندی محصولات" dropdown is hidden
  (not an empty/broken menu).
- Every other unconditional `route('shop.*')` call in the header (cart
  indicator ×2, mini-cart/dropcart, account-dashboard/profile/addresses
  links, mobile indicators) is now guarded: hidden entirely when
  Shop-specific (cart — Aggregator has no cart of its own, it links out
  to sellers' own sites), or redirected to `route('home')` instead of a
  non-existent Shop dashboard for the generic "my account" pointer.
  Guest login/register and the Aggregator seller-panel/admin-panel links
  are core/already-conditional and were left untouched.
- `_footer.blade.php`: the two duplicate inline `<script>` blocks defining
  `cartAddUrl`/`cartMiniUrl`/`cartIndexUrl`/`checkoutUrl` now compute each
  via `{{ $shopActive ? route(...) : "#" }}` instead of calling `route()`
  unconditionally.

## Explicitly NOT built (per spec's Out of Scope, section 3)
- Shop's order/checkout/warehouse/payment functionality itself is
  **not** disabled or otherwise touched by this phase — guarding the
  header/footer only prevents `RouteNotFoundException` crashes when Shop
  happens to already be inactive; it does not make deactivating Shop a
  supported, fully-safe operation for commerce features. **No UI text
  implies otherwise.**
- No settings UI for manual priority override — Shop-first is still
  hardcoded, exactly as specified.
- No generic N-module homepage plugin system — this is specifically
  Shop-then-Aggregator-then-fallback.
- The static `main_menu` DB items (Home/Shop/Blog/About/Contact) were
  left untouched — none of them call `route()`, so none crash; the
  "فروشگاه" → `/shop` link does become a plain 404 (not a 500) when Shop
  is inactive, which is outside this phase's specific "category links"
  scope and is a pre-existing, non-crashing rough edge.

## Confirmed: no Shop commerce functionality touched or affected
Every change in this phase is either (a) purely additive core routing
(`HomepageResolver`, the new fallback view, the `module_active()`
helper) or (b) a conditional **guard** around an existing `route()` call
in the header/footer — when `$shopActive` is `true` (the default,
unchanged state), every guarded block renders **byte-for-byte identical**
markup to before this phase. No Shop controller, model, migration,
service, route definition, or admin screen (orders, checkout, warehouse,
payments, returns, coupons) was modified. Verified by the full flat
regression suite (below) passing unchanged for all pre-existing Shop-
dependent Aggregator scenarios (e.g. primary-store admin flows, manual
product CRUD) with Shop left in its default active state throughout.

## Testing (`e2e/homepage-menu-module-fallback.spec.mjs`, all 4 scenarios from section 5)
Toggled real module activation via `ModuleManager` (not mocked), restored
both modules to `active` in `afterEach` regardless of test outcome.
```
Running 4 tests using 1 worker
  ✓ 1. Shop active, Aggregator active: / renders Shop homepage content (Shop takes priority)
  ✓ 2. Shop inactive, Aggregator active: / renders the Aggregator homepage (product listing + category sidebar), same theme layout
  ✓ 3. Neither active: / returns 200 with the placeholder fallback view content, not a 500 or blank page, and that content is proven to come from the single swappable view file
  ✓ 4. Main menu category links reflect the same Shop-first-then-Aggregator-then-nothing priority
  4 passed
```
Test 3's file-based check confirmed `HomepageResolver.php`'s source does
**not** contain the placeholder text (proving it's not inline) and
`homepage-fallback.blade.php` does. No separate pre-existing core/Shop
homepage test file exists in this codebase (checked via grep across all
of `e2e/*.spec.mjs` for `goto('/')` — only Aggregator specs hit `/`,
already covered above).

One real, unrelated regression found and fixed during the full-suite run:
`aggregator-primary-store.spec.mjs` test 7 asserted primary-store-first
sort order by searching the seller-comparison table for the substring
`touchvitrin.test` (part of the primary store's `product_url`) — but an
earlier, separate, explicitly-requested change ("hide the 'مشاهده و خرید'
CTA for the primary store, since it has no real outbound seller site")
had already removed that link (and thus that URL string) from the
primary-store row. Not a Phase 08 regression — fixed the test to check
`primaryStore.site_name` instead (a column never touched by the CTA
change), which verifies the identical ordering guarantee.

Full flat regression (scenario 5), fresh run after all Phase 08 changes,
new spec appended to `test:aggregator`:
```
npm run test:aggregator
  65 passed (7.5m)
```
Zero regressions. Module states (`shop`, `aggregator`) confirmed restored
to `active` after every test run.

## Files changed
- `app/Http/Controllers/Front/HomepageResolver.php` — new (core decision point).
- `app/helpers.php` — `module_active()` helper added.
- `routes/web.php` — `/` now routes through `HomepageResolver::render`.
- `resources/views/homepage-fallback.blade.php` — new (swappable placeholder).
- `resources/views/components/theme/header.blade.php` — `$shopActive`/`$aggregatorActive` computed once; department megamenu branches Shop/Aggregator/hidden; all other unconditional `route('shop.*')` calls guarded.
- `resources/views/frontend/partials/_footer.blade.php` — cart JS URL vars guarded with `$shopActive`.
- `modules/Aggregator/Http/Controllers/Front/PublicCatalogController.php` — `homepage()` method added (thin alias to `index()`).
- `package.json` — new spec appended to `test:aggregator`.
- `e2e/homepage-menu-module-fallback.spec.mjs` — new, 4 tests.

---

# Phase 08b — Homepage Product Limit (Aggregator-served homepage)
## STATUS: COMPLETED
## Last updated: 2026-07-07

## Audit findings (section 0, before any code)
1. `PublicCatalogController::homepage()` (added in Phase 08) was a one-line
   pass-through to `index()` — same paginated query
   (`PublicProductListingService::paginate()`, `PER_PAGE = 24`), same
   filters/sort from query-string params, same canonical de-duplication.
   Homepage had no query of its own and rendered full pagination controls.
2. Ambiguity check (spec section 0.2, (a) newest-first vs. (b) existing
   default sort truncated to 20): resolved without needing to ask —
   `PublicProductListingService::paginate()`'s own **default** sort (no
   `sort` query param) is already `sortByDesc(fn ($group) =>
   $group->representative->created_at)`, i.e. newest-first. `is_primary_store`
   only affects which raw row becomes a canonical group's *representative*,
   not the *group ordering*. So (a) and the project's existing default
   behavior are the same thing — spec's assumption (a) was implemented as-is.

## What was built
- **`PublicProductListingService::latest(Builder $query, int $limit):
  Collection`** — new method, kept on a separate code path from
  `paginate()` per the spec's explicit instruction (a future change to one
  must not silently affect the other). Both methods now share a private
  `groupByCanonical()` helper (the canonical-group + representative-
  selection logic, extracted unchanged from the old `paginate()` body) so
  the de-duplication rule itself still can't drift between `/products` and
  the homepage. `latest()` applies no price filter and no user sort — just
  `sortByDesc(created_at)` on the representative, then `->take($limit)` —
  and returns a plain `Collection`, not a `LengthAwarePaginator`.
- **`PublicCatalogController::homepage()`** — no longer calls `index()`.
  Builds its own `AggRawProduct::publiclyVisible()->whereNotNull('slug')
  ->with(['site','canonicalProduct'])` query (same visibility rule as
  `index()`), passes it to `listingService->latest($query, 20)`, and
  renders a new dedicated view.
- **`modules/Aggregator/Resources/views/front/products/homepage.blade.php`**
  — new view, forked from `products/index.blade.php`: same sidebar
  (category tree + price-filter form, still submitting to
  `aggregator.products.index` since homepage itself takes no filter
  params — unchanged pre-existing behavior, not part of this phase's
  scope) and same product-card grid, but the sort `<select>` and the
  `_pagination` partial are both removed (a Collection has no
  `hasPages()`/`total()`, and a non-functional sort dropdown pointing at a
  route that now ignores `sort` would be a bug, not a preserved feature).
  The item count in the toolbar switched from `$products->total()` to
  `$products->count()`.

## Explicitly NOT built (per spec's Out of Scope, section 2)
- `/products` itself: untouched — still `paginate()`, still `PER_PAGE = 24`,
  still honors `price_min`/`price_max`/`sort` query params.
- `/product-categories/{slug}`: untouched.
- The Shop-active and no-module-active branches of `HomepageResolver`:
  untouched — only the Aggregator branch's controller method and view
  changed.

## Testing (`e2e/aggregator-homepage-product-limit.spec.mjs`, all 4 scenarios from section 5)
Fixture: 25 raw products on the primary store site, `created_at` forced to
2030-01-01 + i seconds (future-dated, within the `TIMESTAMP` column's 2038
ceiling) so they are guaranteed to be the newest rows in the catalog
regardless of pre-existing data, letting the "expected top 20" be computed
independently via a direct DB query rather than assumed.
```
Running 4 tests using 1 worker
  ✓ 1. homepage renders exactly 20 products when Aggregator is the active homepage source
  ✓ 2. no pagination links/controls appear on the homepage
  ✓ 3. the 20 shown are the 20 most-recently-created visible products (spot-checked against a direct DB query)
  ✓ 4. /products itself still paginates normally and is unaffected by the homepage limit
  4 passed
```

Full flat regression (scenario 5), fresh run after all Phase 08b changes,
new spec appended to `test:aggregator`:
```
npm run test:aggregator
  69 passed (4.7m)
```
Zero regressions — includes `homepage-menu-module-fallback.spec.mjs` test 2
(the pre-existing "Shop inactive, Aggregator active" homepage test), which
still passes unchanged since the sidebar/header/footer structural markers
it checks (`.filter-categories__list`, `.products-list__content`,
`header.site__header`, `footer.site__footer`) are all preserved in the new
`homepage.blade.php`.

## Files changed
- `modules/Aggregator/Services/PublicProductListingService.php` — `latest()` method + `groupByCanonical()` extraction added.
- `modules/Aggregator/Http/Controllers/Front/PublicCatalogController.php` — `homepage()` now builds its own unpaginated 20-item query instead of delegating to `index()`.
- `modules/Aggregator/Resources/views/front/products/homepage.blade.php` — new (homepage-only view: sidebar + grid, no sort dropdown, no pagination).
- `package.json` — new spec appended to `test:aggregator`.
- `e2e/aggregator-homepage-product-limit.spec.mjs` — new, 4 tests.
- `e2e/aggregator-primary-store.spec.mjs` — test 7 fixed to check `site_name` instead of a URL hidden by an earlier, unrelated CTA change.

---

## PHASE — Admin Menu Manager — Completed 2026-07-07

### Context
`MENU_AUDIT.md` (read-only audit, previous session) established: the
`Menu` model/migration/seeder/`MenuService` already existed and the header
already read `MenuService::getByLocation('main_menu')` with a hardcoded
fallback — but there was no admin CRUD, no admin routes, and no sidebar
entry. This phase built exactly that, following the existing Widgets
manager's controller/request/view conventions (Tailwind + Alpine.js +
SortableJS, no React/Vue/Livewire/Inertia).

### What was built
- Full admin CRUD for menus (list/create/edit/delete), reusing the exact
  Blade/Tailwind conventions from `admin/widgets/*`.
- A single recursive tree editor for menu items (label, URL — custom /
  named-route / category —, target, active toggle), built with vanilla-JS
  DOM recursion (Blade can't recurse templates) + SortableJS nested groups
  for real drag-and-drop reordering **and** re-parenting (dragging an item
  into another level's list), capped at 3 levels of nesting — matching
  exactly what the header's own markup is able to render (it has no markup
  for a 4th level). Depth is enforced structurally (no `<ul>` is even
  rendered for a 4th level) and again server-side in
  `UpdateMenuItemsRequest`.
- The whole items tree (add/edit/delete/reorder/nest, all of it) saves
  through **one** AJAX endpoint (`PUT admin/menus/{menu}/items`) — because
  `items` is a single JSON column on `menus`, not a separate table of rows,
  a single "replace the whole tree" endpoint is simpler and more correct
  than per-item CRUD endpoints (which is what Widgets uses, since
  `widget_items` *is* a separate table there).
- **No new migration** — the existing `menus.items` JSON column already
  represents everything needed (nesting via `children` arrays, order via
  array position). Added `target` and `is_active` as new keys inside that
  same JSON blob (backward-compatible: old seeded items without these keys
  are treated as `_self`/active).
- **Cache invalidation**: `MenuController` calls
  `MenuService::clearCache($location)` after every create/update/delete/
  items-save (both old and new location on rename), so there is never a
  need to run `artisan cache:clear` on the no-SSH host.
- **`is_active` is enforced where it actually matters**: `MenuService::
  getByLocation()` now recursively filters out `is_active === false` items
  (missing key = active, so existing seeded data is unaffected). This was
  done in `MenuService`, not the header, specifically so the header could
  stay untouched — toggling an item off in the admin now works without the
  header needing to know anything about `is_active`.

### A real bug found and worked around (not introduced by this phase)
The existing Widgets manager's pattern —
`x-data="widgetItemsManager({{ $widget->id }}, @json($widget->items))"`
(double-quoted `x-data`) — is subtly broken: `@json()`'s default encoding
flags (`JSON_HEX_QUOT`/`JSON_HEX_APOS`) only escape quote characters
*inside* string values, not JSON's own structural `"key":"value"` quotes,
so the very first structural `"` in the encoded array terminates the HTML
attribute early and corrupts the whole `x-data` expression. Confirmed via a
live fetch of `/admin/widgets/{id}/edit` — same corruption is present there
today. **Not fixed** (out of scope — Widgets wasn't touched by this task),
but documented here so it's not rediscovered from scratch. The new menu
editor avoids it by using a **single-quoted** `x-data='...'` attribute,
which is safe because `@json()`'s `JSON_HEX_APOS` flag does escape any
literal `'` inside string values, and JSON's structural quotes are all `"`
— no conflict with a single-quoted attribute boundary.

### Files created
- `app/Http/Controllers/Admin/MenuController.php`
- `app/Http/Requests/StoreMenuRequest.php`
- `app/Http/Requests/UpdateMenuRequest.php`
- `app/Http/Requests/UpdateMenuItemsRequest.php` — recursive validation +
  `sanitizedItems()` (strip_tags, enum-clamp `target`, cast `is_active`),
  max depth 3.
- `resources/views/admin/menus/index.blade.php`
- `resources/views/admin/menus/create.blade.php`
- `resources/views/admin/menus/edit.blade.php` — the tree editor.
- `e2e/admin-menu-manager.spec.mjs` — 4 tests (see below).

### Files modified
- `app/Services/MenuService.php` — added `filterActive()`, called from
  `getByLocation()`. No change to its public signature or `defaultMainMenu()`.
- `routes/web.php` — added `use App\Http\Controllers\Admin\MenuController;`
  and, **inside the existing `admin` route group** (same group Widgets/
  Settings/Cache already live in): `Route::resource('menus', ...)
  ->except(['show'])` + `PUT menus/{menu}/items`. The public catch-all
  route at the bottom of the file was not touched.
- `resources/views/admin/layouts/app.blade.php` — **one** sidebar link
  added ("منوها"), inside the same `@hasanyrole(['admin', 'super-admin'])`
  block that already wraps Settings/Footer-settings/Widgets/Cache. Full
  diff:
  ```diff
  @@ -505,6 +505,16 @@
                             d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/>
                  </svg>
                  ویجت‌ها
  +            </a>
  +
  +            {{-- منوها --}}
  +            <a href="{{ route('admin.menus.index') }}"
  +               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.menus.*') ? 'active' : 'text-blue-100' }}">
  +                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
  +                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
  +                          d="M4 6h16M4 12h16M4 18h16"/>
  +                </svg>
  +                منوها
              </a>

              {{-- کش --}}
  ```
- `resources/views/components/theme/header.blade.php` — **not touched, 0
  diff**. Confirmed byte-identical to the version audited in
  `MENU_AUDIT.md`; the Shop/Aggregator guards were never at risk since all
  new logic lives in `MenuService` and the admin side.

### Explicitly not touched (per spec's Out of Scope)
- `resources/views/components/theme/header.blade.php`
- `routes/web.php`'s public catch-all route
- `database/migrations/2026_05_28_000008_create_menus_table.php`
- `database/seeders/MenuSeeder.php`
- `resources/views/widgets/types/menu.blade.php` (unrelated footer-widget system)
- Shop, MultiVendor, Aggregator module files
- No mega-menu, import/export, or additional menu locations were built.

### Testing
`e2e/admin-menu-manager.spec.mjs`, run standalone and clean (all 4 pass,
DB/cache restored to the pre-test baseline via `afterAll` either way):
```
✓ 1. header renders the hardcoded fallback (200, no error) when the menus table has no main_menu row
✓ 2. header still renders (200) with an empty menus table AND the Shop module disabled
✓ 3. admin creates a menu at main_menu, adds nested items, reorders them, and the change is visible on the public nav
✓ 4. deactivating a menu item removes it from the public nav without touching the header file
  4 passed
```
Test 3 drives a real mouse drag on the SortableJS handle (not a
programmatic data mutation) and then asserts on the **public homepage's**
rendered DOM (`.main-menu__list`/`.main-menu__submenu` structure), not just
HTTP 200 — per the phase's stated requirement.

Regression-checked the pre-existing `homepage-menu-module-fallback.spec.mjs`
(all 4 tests) after these changes — still green, unaffected.

One test-writing gotcha worth recording: `.main-menu__submenu` is a
hover-only CSS dropdown; Playwright's `allInnerTexts()` returns `""` for
text inside currently-hidden elements (it mirrors `innerText`, which
respects CSS visibility). Had to use `allTextContents()` (mirrors
`textContent`, ignores visibility) to assert on submenu content — the
existing `homepage-menu-module-fallback.spec.mjs` sidesteps this same trap
by asserting on raw `page.content()` instead.

---

### Bugfix — real "خطا در ذخیره‌سازی" reported by user right after delivery — fixed same day (2026-07-07)

**Symptom:** any add/edit/reorder in the new menu tree editor showed a
generic "ذخیره‌سازی با خطا مواجه شد." alert.

**Root cause:** `UpdateMenuItemsRequest::sanitizeNodes()` had
`'target' => in_array($node['target'] ?? '_self', [...], true) ? $node['target'] : '_self'`
— the null-coalescing guard was only applied to the `in_array()` check, not
to the ternary's true-branch, which re-accessed `$node['target']` directly.
Every item seeded by `MenuSeeder` (and every pre-existing item never yet
touched by the new admin form) has **no** `target` key at all, so this threw
`ErrorException: Undefined array key "target"` → a 500 on **every** save
that included even one such item — which, for anyone testing against the
real seeded `main_menu`, is the very first save, every time.

**Compounding issue:** the `persist()` fetch() call didn't send
`Accept: application/json`, so a 422/500 response could come back as an
HTML redirect instead of JSON, and `res.json()` on HTML throws — which is
exactly what the generic alert was actually catching, masking the real
error entirely. Not the root cause, but made it undiagnosable from the UI.

**Fix:**
- `app/Http/Requests/UpdateMenuItemsRequest.php` — `sanitizeNodes()` now
  resolves `$rawUrl`/`$rawTarget` once via `??` and reuses those variables
  consistently (no direct re-access of a possibly-missing array key).
- `resources/views/admin/menus/edit.blade.php` — `persist()` now sends
  `Accept: application/json` and, on failure, surfaces the actual server
  message/validation errors in the alert instead of a fixed generic string.
- `e2e/admin-menu-manager.spec.mjs` — added test 5: creates a menu whose
  item is seeded directly via `Menu::create()` (bypassing the admin form
  entirely, so it has no `target`/`is_active` keys — reproducing the exact
  shape every real pre-existing menu item has), then toggles it and asserts
  a 200 + `success:true`. This is the regression test that would have
  caught this before it shipped — tests 1-4 never exercised this path
  because every item they create goes through the UI form, which always
  sets `target` explicitly.

Verified by reproducing the exact 500 via `curl` against the live
`main_menu` (real seeded shape) before the fix, then re-running the same
request after the fix (200). Full spec (now 5 tests) re-run clean.

---

### Arta Builder Elementor-parity work — Phase 0 audit + orphaned Vue builder removal (2026-07-07)

**Context:** `arta-builder-elementor-parity-fixes.md` (master correction plan) assumed a
single Alpine.js-based builder. Phase 0 read-only audit (`BUILDER-AUDIT.md`, repo root)
found **two unrelated builders** sharing only the `pages` table:
- **Builder A** — Vue 3 + Pinia (`resources/js/builder/`, route `pages.builder`) — unreachable
  from any admin UI, stalled since early June. Confirmed dead/orphaned.
- **Builder B** ("ArtMentor", `resources/views/builder/` + `public/js/builder.js`, route
  `builder.edit`) — the real, admin-linked, actively used editor. Genuinely Alpine.js +
  SortableJS + interact.js + tsParticles, matching the plan's stack assumption (though it has
  its own pre-existing Vite/CDN ground-rule violations, not addressed in this session).

13 of the plan's defect claims against Builder B (10 marked "already works correctly" +
3 marked "needs live browser pass": border box-sizing, cursor semantics, duplicate
alignment) were verified with real Playwright DOM/computed-style assertions —
**13/13 PASS**. New script: `verify_builder_audit_claims.cjs` (repo root), run against a
disposable DB clone of page 2 (page id 9) so the real page is never touched/saved.
Note: the pre-existing `verify_builder.js` cannot currently execute at all —
`package.json` has `"type":"module"` but the script uses CommonJS `require()`; unrelated to
this session's changes, not fixed (out of scope), flagged for a future session.

**Vue removal (this task):** since Vue is explicitly banned by the plan's ground rules and
Builder A was confirmed orphaned, removed it entirely:
- Deleted `resources/js/builder/` (App.vue + all components/stores/utils, 16 files) and
  `resources/views/admin/pages/builder.blade.php` (its only entry view).
- Removed the `pages.builder` route (`routes/web.php:121-122`).
- Removed the `vue()` plugin and the `resources/js/builder/main.js` Vite input entry from
  `vite.config.js`.
- Removed `vue`, `pinia`, `vuedraggable`, `@vitejs/plugin-vue` from `package.json`
  `dependencies` (confirmed zero other imports anywhere in `resources/js`/`resources/views`
  first); ran `npm install` to sync `package-lock.json` (42 packages removed).
- **Not touched** (out of stated scope, backend of the dead Vue app but not literally named):
  `app/Models/PageSection.php`, `app/Models/PageElement.php`,
  `app/Http/Controllers/Api/Builder/*.php` (4 controllers), the `Page::sections()` relation,
  and the `api/builder/*` route group. Flagged for a separate decision.
- `deploy/**` snapshot copies of `routes/web.php` and `public/build/manifest.json` still
  mention the old route/entry — left alone, they're packaged deployment artifacts that
  regenerate on next deploy, not live source.

**Verification:** `npm run build` succeeds (58 modules, no Vue in the bundle).
`php artisan route:list` confirms `pages.builder` is gone while `builder.edit` and all
`api.builder.*` routes are untouched. `verify_builder_audit_claims.cjs` re-run after the
deletion: still 13/13 PASS — Builder B unaffected.

**Deferred (not this session):** Builder B's own Vite/CDN ground-rule violations
(`public/js/builder.js` hand-committed outside Vite; SortableJS/interact.js/tsParticles
loaded from `cdn.jsdelivr.net`), the orphaned backend listed above, re-scoping Phases 3-5
of the master plan against the audit's findings, and Phase 1 itself (not started).

---

### Builder B Vite/CDN migration — mechanical only, zero logic changes (2026-07-07)

Addressed the two Vite/CDN ground-rule violations flagged above. Purely a move + rewire —
`pageBuilder()`'s own code was not touched (confirmed byte-for-byte identical via `diff`
against the deleted original before removing it).

**JS moved into Vite:** `public/js/builder.js` (1581 lines) → `resources/js/pagebuilder.js`,
added to `vite.config.js`'s `input` array, loaded via `@vite()` in
`resources/views/builder/index.blade.php` instead of `<script src="{{ asset(...) }}">`.

**CDN scripts replaced with pinned npm packages** (`package.json` `dependencies`):
`interactjs` `1.10.27` and `tsparticles` + `tsparticles-engine` `2.12.0` — exact pins
matching what the CDN tags were actually serving (`tsparticles@2` on jsdelivr currently
resolves to `2.12.0`, confirmed via the `x-jsd-version` response header). `sortablejs`
already existed as a pinned-family dependency (`^1.15.7`, used by `resources/js/app.js`
elsewhere) and was left untouched — reused as-is rather than adding a second conflicting
copy of the same package.

**Wiring notes (not logic changes, just what "replace CDN with import" requires):**
- `Sortable`/`interact` are imported at the top of `pagebuilder.js` and resolve as
  ordinary in-scope identifiers for the unmodified `pageBuilder()` code below them —
  same file, same module, normal JS lexical scoping, no changes needed inside the function.
- The CDN's `tsparticles.bundle.min.js` is a special "full" prebuilt bundle; the npm
  equivalent requires two packages — `tsparticles-engine` (the `tsParticles` singleton)
  and `tsparticles` (a `loadFull(engine)` call that registers the same shape/plugin set
  the CDN bundle ships with). Wired as `import { tsParticles } from 'tsparticles-engine'`
  + `import { loadFull } from 'tsparticles'` + a fire-and-forget
  `(async () => { await loadFull(tsParticles); })();` — wrapped in an IIFE rather than a
  bare top-level `await` because Vite's configured build target (`chrome87`/`es2020`/etc.)
  doesn't support top-level await; this only delays when the extra particle shapes finish
  registering by a microtask, which is irrelevant since nothing calls `tsParticles.load()`
  until a user opens the particles panel, long after page load.
- `window.pageBuilder = pageBuilder;` added at the end of the file — required because ES
  modules don't leak top-level declarations to global scope the way the old classic
  `<script>` tag did, and Alpine's `x-data="pageBuilder(...)"` needs it as a bare global.
- **Script order matters and had to change:** `resources/js/app.js` calls `Alpine.start()`
  synchronously at module top-level. Under the old classic-`<script>` setup, that didn't
  matter — non-module scripts execute synchronously during HTML parsing, before any
  deferred module script runs, so `builder.js` always finished defining its globals before
  `app.js`'s deferred module got a turn. Once `builder.js` became a Vite/ES module too, it
  became deferred like `app.js`, and deferred `<script type="module">` tags execute in
  **document order** relative to each other. So `pagebuilder.js` had to be listed **before**
  `app.js` in the `@vite([...])` call
  (`@vite(['resources/js/pagebuilder.js', 'resources/css/app.css', 'resources/js/app.js'])`)
  — otherwise `Alpine.start()` would run before `window.pageBuilder` exists and the whole
  editor would fail to initialize.

**Verification:** `npm run build` succeeds; bundle grep confirms zero remaining references
to `cdn.jsdelivr.net` or `js/builder.js` in `public/build/`. `verify_builder_audit_claims.cjs`
(the 13-claim baseline from the previous session) re-run three times across the migration
(before deleting the old file, after, and after a second rebuild) — **13/13 PASS every time**.

**⚠️ DEPLOYMENT WARNING:** DirectAdmin manual upload must include the **entire**
`public/build/` directory, including `manifest.json`. `@vite()` resolves compiled asset
paths (including the new `pagebuilder-*.js` chunk) through that manifest — if it's stale or
missing after a manual upload, the builder page (`/builder/{page}`) will white-screen on
production with no fallback. This risk is new/higher after this migration since the builder
page previously loaded `public/js/builder.js` directly (no manifest dependency at all) —
now it depends on the manifest like every other Vite-built page.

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

---

### Before-canvas insert flow for root containers — Completed 2026-08-16

**What was built:** an inline "insert before" canvas above each root-level
container, opened via the existing + chip (previously
`openContainerChooserBefore`, which opened a full popup/modal). Structurally
and visually it mirrors the existing bottom `pb-between-containers` drop
zone — same flex/grid preset flow, no modal, everything renders inline.
Only root (depth-0) containers get this; nested containers are unaffected.

**A real bug found and fixed, not present in the original plan:** the first
implementation attempt added the new canvas as a second top-level sibling
element inside the recursive `container-node.blade.php` partial, directly
before `<div class="pb-container-wrapper...">`. Since that partial is
rendered inside `<template x-for="container in config.containers">` in
`index.blade.php`, and Alpine.js requires exactly one root element per
`x-for` iteration, this silently discarded the entire container render —
verified by reproducing the failure (`x-for templates require a single
root element` console warning, zero `.pb-container-wrapper` elements in the
DOM) and then reproducing clean rendering again with the change reverted.
Fixed by moving the canvas markup into `index.blade.php`'s loop itself,
wrapped in a `.pb-root-fragment` div (a plain block element, not
`display:contents` — CLAUDE.md explicitly forbids that pattern for nested
Alpine data). Since `syncOrderFromDOM()` reorders `config.containers` by
reading `#pb-canvas`'s direct children and expects each one to either carry
`data-container-id` or be a `display:contents` pass-through, the new
`.pb-root-fragment` level would have silently broken drag-reorder (emptying
`config.containers` on every drag) — fixed with one additional recognition
branch so it recurses through the new wrapper the same way it already does
for `display:contents`.

**Follow-up fix (same day):** the before-canvas's initial state (before a
layout type is chosen) had no way to dismiss it short of picking flex/grid.
Added a close (×) button, positioned via `.pb-dropzone-state-initial {
position: relative }` since neither it nor any ancestor up to
`#pb-canvas-wrap` previously established a positioning context. Also
widened spacing: `.pb-empty-canvas.pb-between-containers` margin
`0 auto 12px` → `20px auto`, and added `.pb-root-fragment { margin-bottom:
20px }` for visible breathing room between root containers and both canvas
types.

**Files touched:**
- `resources/js/pagebuilder.js` — new `beforeCanvas` state;
  `openBeforeCanvas()`/`closeBeforeCanvas()`/`beforeCanvasNext()`/
  `beforeCanvasBack()`/`beforeCanvasChooseFlex()`/`beforeCanvasChooseGrid()`;
  one new branch in `syncOrderFromDOM()`'s `collectNodes()` for
  `.pb-root-fragment`.
- `resources/views/builder/index.blade.php` — root containers loop now
  wraps each container in `.pb-root-fragment`, containing the new inline
  canvas (copied from the existing `pb-between-containers` markup) followed
  by the original `@include`; close button + `position:relative`/`margin`
  CSS additions.
- `resources/views/builder/partials/container-node.blade.php` — the + chip's
  `@click.stop` now calls `openBeforeCanvas({{ $n }}.id)` instead of the old
  `openContainerChooserBefore(...)`.
- `e2e/before-canvas-verification.spec.mjs` — new spec (5 tests): canvas
  hidden by default and opens only above the clicked container; correct DOM
  placement between the right siblings; flex/grid preset insertion lands at
  the correct array index; close button works; depth>0 containers get
  nothing; the pre-existing bottom drop zone is unaffected.

**Testing:** `before-canvas-verification.spec.mjs` (5/5) — the Chrome
extension wasn't available this session, so this spec substituted for
interactive manual verification. `structure-picker.spec.mjs` run before and
after the change (source reverted via `git stash` for the "before" run,
then rebuilt): identical 9 pre-existing failures both times (stale
selectors from an earlier UI redesign — e.g. `button:has-text("کانتینر")`
no longer exists in the current sidebar), confirming no new regression.
`npm run build` succeeds; `php artisan view:clear` plus a direct HTTP 200
check confirm the Blade compiles cleanly.

**Commits:** `545ee8e` (feat: before-canvas insert flow for root
containers), `3ae4c74` (fix: close button + spacing for before-canvas).

