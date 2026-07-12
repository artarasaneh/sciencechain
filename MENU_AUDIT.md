# Audit: Main Navigation Menu System (ArtaCMS)

**Date:** 2026-07-07
**Scope:** Read-only audit. No files were modified.

## Verdict: **(B) EXISTS but not exposed in admin**

A complete data-driven menu system (model + migration + seeder + service +
cache + frontend rendering, including multi-level submenus) already exists
and is actively used by the header. **There is no admin UI, controller, or
route to edit it.** Editing a menu today requires a raw DB update or reseeding.

---

## 1. Frontend menu source

**File:** `resources/views/components/theme/header.blade.php`

- Lines 30–39: menu is fetched dynamically, not hardcoded:
  ```php
  try {
      $menuSvc  = app(MenuService::class);
      $mainMenu = $menuSvc->getByLocation('main_menu');
      if (empty($mainMenu)) {
          $mainMenu = $menuSvc->defaultMainMenu();
      }
  } catch (\Throwable $e) {
      $mainMenu = [];
  }
  ```
- Rendered at lines 292–347 (`header__navbar-menu` → `main-menu__list`), looping
  `$mainMenu` and supporting up to 3 levels (`item → children → grandchildren`),
  each with `label`, `url`, `children[]`.
- **Verdict for this section: DATABASE-DRIVEN**, with a hardcoded PHP-array
  fallback (`MenuService::defaultMainMenu()`) used only if the DB table is
  empty or the query throws.

### Shop/Aggregator conditional guards (do not break these)

Computed once at the top of the header (lines 8–9), because the header
renders on every page (master layout):
```php
$shopActive       = module_active('shop');
$aggregatorActive = module_active('aggregator');
```

Guarded blocks depending on these flags:
| Lines | Block | Guard |
|---|---|---|
| 12–28 | Mini-cart data fetch (`CartService`) | `if ($shopActive)` |
| 143–158 | Mobile cart indicator | `@if($shopActive)` |
| 205–289 | Desktop "departments" mega-menu (product categories) | `@if($shopActive \|\| $aggregatorActive)`, then branches `@if($shopActive) ... @else` (Aggregator categories) |
| 470–474 | Account dropdown: dashboard/profile/addresses links | `@if($shopActive)` |
| 475–477 | Aggregator seller panel link | `@if(Route::has('aggregator.sites.index'))` |
| 527–592 | Desktop cart indicator + dropcart | `@if($shopActive)` |

The comment at lines 198–204 explicitly documents *why*: without the guard,
`route('shop.index', ...)` throws `RouteNotFoundException` → 500 on **every**
page when the Shop module is disabled, since the header is in the master
layout. **Any menu-manager change must not touch this logic** — the new menu
manager only needs to affect the `$mainMenu` loop (lines 292–347), which is
already fully decoupled from these guards.

---

## 2. Existing menu infrastructure

| Component | File | Status |
|---|---|---|
| Model | `app/Models/Menu.php` | ✅ exists — fillable `name`, `location`, `items` (cast to `array`, stored as JSON) |
| Migration | `database/migrations/2026_05_28_000008_create_menus_table.php` | ✅ exists — `menus` table: `id`, `name`, `location`, `items` (json, nullable), timestamps |
| Seeder | `database/seeders/MenuSeeder.php` | ✅ exists — seeds 3 locations: `main_menu`, `header`, `footer` |
| Service | `app/Services/MenuService.php` | ✅ exists — `getByLocation()` (cached 1h via `Cache::remember`), `clearCache()`, `defaultMainMenu()` fallback |
| Controller | — | ❌ **does not exist** (`grep -ril "Menu" app/Http/Controllers` → no hits) |
| Admin routes | — | ❌ **does not exist** (no `menu` string anywhere in `routes/web.php` or any module route file) |
| Admin views | — | ❌ **does not exist** (`resources/views/admin/` has no `menus/` directory) |
| Sidebar entry | — | ❌ **does not exist at all** — not hidden, not commented out, simply never added |

**No inherited Botble menu module** was found — the `Menu` model/migration/
service are original to this codebase (migration dated `2026_05_28`, matching
this project's own migration numbering, not a Botble package import).

### A different, unrelated "menu" concept exists — don't confuse it

`resources/views/widgets/types/menu.blade.php` renders a **footer widget**
of type "links list" (iterates `$widget->items`, a Widget/WidgetItem relation
from the Widget system in `app/Services/WidgetManager.php`). This is a
footer-links widget, **not** connected to the `Menu` model/table/service at
all. It's a naming collision only — do not merge these systems.

---

## 3. Admin panel structure

**Sidebar:** hardcoded Blade in `resources/views/admin/layouts/app.blade.php`
(lines 40–519). Every nav entry is a plain `<a>`/`<div x-data>` block, gated by:
- `@hasanyrole([...])` — Spatie `laravel-permission` Blade directive (role check)
- `@canany([...])` — Spatie permission-based check (used only for "پست‌ها")
- `@if(Route::has('admin.X.index'))` — used for **all optional-module**
  sidebar sections (Shop, MultiVendor, Aggregator, ShopAnalytics, Slideshow,
  FlashSale), so the link only renders if that module's provider registered
  the route.

There is **no database-backed or config-array-driven sidebar** — it is 100%
literal Blade markup in this one file. Confirmed: no "Menus" entry exists in
any form (checked for hidden/commented/permission-gated occurrences — none).

**Admin routes:** two patterns coexist in this codebase:
1. **Core resources** (posts, categories, tags, comments, pages, media,
   users, settings, footer-settings, profile, themes, modules, widgets,
   widget-zones, widget-assignments, cache) are registered directly inline
   in `routes/web.php` lines 85–175, inside:
   ```php
   Route::prefix('admin')->middleware(['auth', 'admin'])->name('admin.')->group(...)
   ```
2. **Optional modules** (`modules/Shop`, `modules/Aggregator`,
   `modules/MultiVendor`, `modules/ShopAnalytics`, `modules/Slideshow`,
   `modules/FlashSale`) each ship their own `Providers/*ServiceProvider.php`
   that calls `loadRoutesFrom(module_path(..., 'Routes/admin.php'))`,
   `loadViewsFrom(...)`, `loadMigrationsFrom(...)` — fully self-contained,
   **no edits to `routes/web.php` needed** for a module-based feature.

**Permission/role enforcement:**
- `app/Http/Middleware/AdminMiddleware.php` — checks `Auth::check()` +
  `$request->user()->hasAnyRole(['admin', 'super-admin'])` (Spatie). Applied
  to the whole `admin` route group via the `admin` middleware alias
  (`bootstrap/app.php`).
- `app/Http/Middleware/CheckPermissionMiddleware.php` — additional
  permission-level middleware (used selectively, e.g. `@canany` on posts).
- Package: `spatie/laravel-permission: ^6.0` (from `composer.json`).

---

## 4. Module boundaries

**Existing module list** (`modules/`): `Shop`, `Aggregator`, `MultiVendor`,
`ShopAnalytics`, `Slideshow`, `FlashSale`. Each follows the same shape:
```
modules/<Name>/
  Providers/<Name>ServiceProvider.php   (register/boot: config, routes, views, migrations)
  Routes/web.php, Routes/admin.php
  Resources/views/...
  Database/Migrations/...
```
Module providers are **not** manually added to `bootstrap/providers.php`.
Instead, `App\Providers\ModuleServiceProvider::boot()` calls
`ModuleManager::loadActive()`, which dynamically discovers and boots active
modules at runtime (`app/Providers/ModuleServiceProvider.php`). So a new
module can register its own routes/views/migrations **without touching any
core file for provider registration.**

**Where should a menu manager live?**

The `Menu` model, migration, and `MenuService` already live in **core**
(`app/Models`, `app/Services`, `database/migrations`) — not inside
`modules/`. This mirrors how Widgets, Settings, Categories, Pages etc. are
also core (not modules), even though Shop/Aggregator/etc. are modules. Given
the existing data layer is already core, the consistent choice is to treat
menu management as a **core admin feature** (like Widgets), not a new module.

**Would touching core files be required? Yes, unavoidably, for one thing:**

- 🚩 **`resources/views/admin/layouts/app.blade.php` must be edited** to add
  a "Menus" sidebar link — this file has no dynamic/pluggable sidebar
  registry; every module (including Slideshow/FlashSale) had to add its own
  entry directly into this same core file. This is normal/expected, not a
  red flag specific to this feature — it's how every prior admin section was
  added.
- Whether `routes/web.php` also needs editing depends on the implementation
  choice:
  - **Option A (core, like Widgets):** add `Route::resource('menus', ...)`
    inside the existing `admin` group in `routes/web.php` (lines 85–175).
    Requires editing this core file.
  - **Option B (self-contained module, like Slideshow):** create
    `modules/Menu/` with its own provider + `Routes/admin.php`. Avoids
    touching `routes/web.php`, but is architecturally inconsistent with the
    fact that `Menu`/`MenuService` already live in core, and would need those
    core classes moved or duplicated into the module namespace.

No changes to `resources/views/components/theme/header.blade.php` are
required — it already reads from `MenuService::getByLocation()`, so a
CRUD admin UI over the existing `menus` table "just works" for the frontend
once cache is invalidated (`MenuService::clearCache()` already exists for
this purpose).

---

## Recommended implementation plan (next phase — not yet approved)

- Follow **Option A** (core feature, consistent with Widgets/Settings):
  - Add `AdminMenuController` (`app/Http/Controllers/Admin/`) with
    index/edit/update actions operating on the `Menu` model directly (no new
    migration needed — table and JSON `items` shape already fit a
    drag-and-drop nested list editor).
  - Add `StoreMenuRequest`/`UpdateMenuRequest` (or reuse a single
    `MenuItemsRequest`) validating the `items` JSON structure
    (`label`, `url`, `children[]`, recursively).
  - Register routes inside the existing `admin` group in `routes/web.php`
    (e.g. `Route::resource('menus', AdminMenuController::class)`), following
    the same pattern as `widgets`/`widget-zones`.
  - Add admin views under `resources/views/admin/menus/` (index + edit form
    with a nested/sortable item builder — likely Alpine.js, consistent with
    the rest of the admin panel).
  - Add a "منوها" sidebar entry to
    `resources/views/admin/layouts/app.blade.php`, gated by
    `@hasanyrole(['admin', 'super-admin'])` like Settings/Widgets (not
    `@if(Route::has(...))`, since this is core, not an optional module).
  - On save, call `MenuService::clearCache($location)` so the header picks up
    changes immediately (cache TTL is currently 1 hour otherwise).
  - Do **not** touch `header.blade.php`'s `$shopActive`/`$aggregatorActive`
    guards or the `$mainMenu` fetch/fallback logic (lines 8–39) — the new
    controller only needs to manage rows in the `menus` table that this
    logic already reads.
  - Consider exposing `header`/`footer` locations too (already seeded by
    `MenuSeeder`), since the footer partial may have its own hardcoded links
    worth auditing separately before wiring it to `MenuService`.
