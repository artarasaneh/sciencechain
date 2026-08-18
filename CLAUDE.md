# My CMS — Custom Content Management System

## Project Info
- **Project Name:** My CMS - Custom Content Management System
- **Language:** PHP 8.2 / Laravel 11

## Architecture
- MVC + Repository Pattern + Service Layer

## Coding Standards
- PSR-12 coding style
- Persian (Farsi) comments for complex logic
- All methods must have PHPDoc blocks

## Stack
- **Database:** MySQL 8.0
- **Cache:** Redis
- **Queue:** Redis
- **Testing:** PHPUnit + Pest

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-06-02) — ✅ تمام‌شده و تأییدشده

### وضعیت: یکپارچه‌سازی کامل قالب Red Parts انجام شد — همه صفحات تست و تأیید شدند

---

## زنجیره لایه‌ها (نهایی — تغییر نده)

```
layouts.app  (master — full HTML, header, footer)
    ├── frontend.layouts.app  (extends layouts.app — SEO stack + Alpine.js + @yield('page-content'))
    │       └── صفحات: posts/index, posts/show, shop/index (app), category/show, page/show, search/index, tag/show
    │           section name: @section('page-content')
    │
    └── frontend.layouts.theme  (extends layouts.app — thin wrapper)
            └── صفحات: home, Modules/Shop/front/shop/index, Modules/Shop/front/shop/show
                section name: @section('content')
```

**قوانین layout — هرگز تغییر نده:**
- `layouts/app.blade.php` — مستر layout است؛ `<x-theme.header />` و `@include('frontend.partials._footer')` دارد
- `frontend/layouts/theme.blade.php` — فقط `@extends('layouts.app')` است؛ HTML اضافه نگذار
- `_footer.blade.php` — خودش `</div></body></html>` دارد؛ بعدش هیچ‌چیز نگذار
- **هرگز** `<div class="site__body">` داخل `@section('content')` یا `@section('page-content')` نگذار — layout خودش این wrapper را دارد

---

## فایل‌های کلیدی (نهایی)

| فایل | وضعیت | توضیح |
|------|--------|-------|
| `resources/views/layouts/app.blade.php` | ✅ نهایی | مستر layout — تغییر نده |
| `resources/views/frontend/layouts/app.blade.php` | ✅ نهایی | extends layouts.app + SEO |
| `resources/views/frontend/layouts/theme.blade.php` | ✅ نهایی | فقط @extends('layouts.app') |
| `resources/views/components/theme/header.blade.php` | ✅ نهایی | هدر داینامیک |
| `resources/views/frontend/partials/_footer.blade.php` | ✅ دست‌نخورده | footer + JS + </body></html> |
| `resources/views/frontend/posts/index.blade.php` | ✅ نهایی | blog listing |
| `resources/views/frontend/posts/show.blade.php` | ✅ نهایی | single post |
| `resources/views/frontend/shop/index.blade.php` | ✅ نهایی | app shop listing |
| `Modules/Shop/Resources/views/front/shop/index.blade.php` | ✅ نهایی | module shop listing |
| `Modules/Shop/Resources/views/front/shop/show.blade.php` | ✅ نهایی | product detail |
| `app/Services/MenuService.php` | ✅ نهایی | منوی داینامیک از DB |
| `app/Services/ThemeService.php` | ✅ موجود | theme resolver |
| `public/themes/default-shop/css/style.rtl.css` | ✅ override اضافه شد | image fixes در انتهای فایل |

---

## CSS Fixes تأییدشده — دست‌نخورده بماند

### انتهای `public/themes/default-shop/css/style.rtl.css` (override با !important):
- `.image--type--product .image__body` → `padding-bottom:100%; overflow:hidden` — مربعی اجباری
- `.image--type--product .image__tag` → `object-fit:cover` — crop بدون کشیدگی
- `.product-gallery__thumbnails-item img` → `80×80` مربعی

### `@push('styles')` در `posts/index.blade.php` و `posts/show.blade.php`:
- `.widget-posts__image` → `70×70` مربعی + `object-fit:cover` (sidebar آخرین مقالات)
- `.post-card__image a` → `padding-bottom:66.67%` (نسبت ۳:۲)
- `.post-card__image img` → absolute + `object-fit:cover`

### `@push('styles')` در `posts/show.blade.php` (اضافی):
- `.post-header--has-image` → `min-height:300px`
- `.post-header__image` → `opacity:0.55` (تم پیش‌فرض 0.22 بود — تقریباً نامرئی)
- `.post__author-avatar` → `70×70` مربعی
- `.post-navigation__item-image` → `80×80` مربعی
- `.comment__avatar` → `38×38` مربعی

---

## نکات فنی مهم (هرگز تغییر نده)

- **Route فروشگاه**: `shop.category` وجود ندارد — همیشه از `route('shop.index', ['category'=>$slug])` استفاده کن
- **Cart**: `Modules\Shop\Services\CartService` — متدها: `count()` و `getCart()`
- **Asset**: `theme_asset($path)` در همه view‌ها
- **منو DB**: location=`main_menu` (seeded)
- **ProductCategory**: ستون مرتب‌سازی `order_column` است، نه `order`
- **Active theme slug**: `default-shop` — مسیر assets: `public/themes/default-shop/`
- **Module Shop**: route `/shop` توسط `Modules\Shop\Http\Controllers\Front\ShopController` رندر می‌شود (نه App controller)
- **تصویر محصول**: `App\Models\Product` → ستون `image` (string path) — با `Storage::disk('public')->url($path)` نمایش بده
- **تصویر پست**: `App\Models\Post` → ستون `featured_image` — با `asset('storage/' . $path)` نمایش بده

---

## کارهای باقی‌مانده (آینده)

- [ ] صفحه cart و checkout بررسی شوند
- [ ] صفحات account (dashboard, profile, orders) بررسی شوند
- [ ] home.blade.php داینامیک شود (محصولات و مقالات از DB)
- [ ] admin panel UI برای مدیریت منو

---
## Arta Builder — ساختار و محدودیت‌ها

### فایل‌های اصلی
- **JS اصلی**: `resources/js/pagebuilder.js` — همه منطق builder اینجاست
- **Controller**: `app/Http/Controllers/PageBuilderController.php`
- **View اصلی**: `resources/views/builder/index.blade.php`
- **Container node**: `resources/views/builder/partials/container-node.blade.php`
- **Render (frontend)**: `resources/views/frontend/page-builder/render.blade.php`

### Stack محدودیت‌ها (هرگز تغییر نده)
- فقط Alpine.js 3.x — بدون React/Vue/Livewire
- فقط SortableJS و interact.js برای drag-drop
- فقط Tailwind CSS — بدون CSS framework دیگه
- tsParticles برای particles (import شده در pagebuilder.js)
- Font Awesome 6 Free (self-hosted، بدون CDN)
- @mdi/font (Material Design Icons) — approved for additional icon coverage alongside FA6 Free

### قوانین کدنویسی Builder
- هر تغییر در pagebuilder.js باید با `npm run build` کامپایل بشه
- بعد از build، فایل `public/build/assets/pagebuilder-*.js` آپدیت می‌شه
- هیچ وقت فایل compiled در public/build رو مستقیم ویرایش نکن
- Alpine.js v3: هیچ‌وقت از `display:contents` wrapper برای nested data استفاده نکن

### باگ‌های شناخته‌شده (در صف fix)
- [x] BUG-01: Fixed in 96b7254 — capture-phase listener for context menu close
- [x] BUG-02: Fixed in 141f43b — clipboard session-only (not restored from localStorage)
- [x] BUG-03a: Shape divider top orientation fixed in d166a14 (scaleY(-1) for top position)
- [ ] BUG-03b: Shape divider deselect — needs live repro to confirm if still broken
- [x] BUG-04: Fixed in e834f0c — fullScreen:false scopes particles to container

### الگوهای فنی تأیید شده
- **Context menu close**: از capture-phase document listener استفاده کن
  (`addEventListener('click', fn, true)`) — نه @click.outside.
  دلیل: @click.stop روی .pb-container-wrapper باعث می‌شه bubble phase
  هیچ‌وقت به document نرسه.
- **BUG-01**: ✅ Fixed in 96b7254
---
