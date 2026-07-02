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
