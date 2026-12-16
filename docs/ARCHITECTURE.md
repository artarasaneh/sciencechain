# معماری و نکات فنی ArtaCMS (منتقل‌شده از CLAUDE.md، ۲۰۲۶-۱۰-۰۹)

این فایل خودکار لود نمی‌شه. خلاصه‌ی «هرگز»ها در `CLAUDE.md` بخش «قوانین حیاتی معماری» هست؛
متن زیر عیناً همون بخش‌های قبلی `CLAUDE.md` است، بدون ویرایش.

## زنجیره لایه‌ها (نهایی — تغییر نده)

> ⚠️ **۲۰۲۶-۱۲-۰۸ — قالب RedParts از هسته حذف شد.** نسخه‌ی ریشه‌ی `layouts/app`، `frontend/home`،
> `frontend/partials/_footer`/`_header`، `components/theme/header(s)`، `frontend/posts/*`، `errors/404`
> و ۲۷ ویوی `shop::front.*` ماژول دیگر وجود ندارند؛ همه از `resources/themes/bootstrap-classic/views`
> (قالب پایه، `ThemeService::BASE_THEME`) خوانده می‌شوند. زنجیره‌ی جستجو: قالب فعال ← قالب پایه ←
> `resources/views`/ماژول. نام ویوها (`layouts.app`، `frontend.layouts.app`، …) و قوانین زیر همان است؛
> فقط فایل واقعی‌شان حالا داخل قالب پایه است. ردیف‌ها/CSS fixهای `default-shop` پایین‌تر تاریخی‌اند.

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
| `resources/views/frontend/partials/_footer.blade.php` | ✅ Footer Builder | اگر `__footer__` builder config دارد آن را رندر می‌کند؛ وگرنه فوتر استاتیک |
| `app/Http/Controllers/Admin/FooterBuilderController.php` | ✅ نهایی | صفحه `__footer__` را می‌سازد و به builder redirect می‌کند |
| `app/Http/Controllers/PostBuilderController.php` | ✅ نهایی | builder برای نوشته‌ها — save/publish روی `builder_data` |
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
- **ProductCategory**: جدول `product_categories` فقط `id, name, slug, description, parent_id` دارد — بدون `order_column` (آن مربوط به `categories` است)
- **Active theme slug (فعلاً)**: `bootstrap-classic` — تأیید شد با تست زنده (۲۰۲۶-۱۰-۰۴)؛
  یادداشت قبلی این خط («default-shop») مربوط به فاز قدیمی‌تر پروژه بود، قبل از
  ساخته‌شدن تم بوت‌استرپ (`قالب پیش‌فرض بوت‌استرپ`، ۲۰۲۶-۰۹-۰۹)
- **⚠️ Theme view override برای صفحات فروشگاه/حساب کاربری**: ماژول `Shop`
  یک نسخه‌ی پیش‌فرض از هر ویو دارد
  (`modules/Shop/Resources/views/front/account/*.blade.php`)، ولی تمِ فعال
  (`bootstrap-classic`) یک کپیِ کامل و موازی از همین ویوها را override کرده
  (`resources/themes/bootstrap-classic/views/vendor/shop/front/account/*.blade.php`
  — namespace یکسان `shop::front.account.*`، مسیر override طبق convention
  انتشار ویوی پکیج لاراول). **وقتی override وجود دارد، ویرایش نسخه‌ی پیش‌فرض
  ماژول هیچ اثری روی سایت واقعی ندارد** — قبل از هر ادیت روی یک ویوی
  `shop::front.*`، حتماً چک کن که آیا توی
  `resources/themes/{active-theme}/views/vendor/shop/front/...` هم یک کپی
  override‌شده وجود دارد یا نه؛ اگر دارد، همون فایل باید ادیت شود (کنترلر PHP
  override نمی‌شود، فقط ویوها — پس تغییر دیتای controller هنوز لازم و کافیه،
  فقط ویو باید توی مسیر درست پیدا/ادیت شود). این الگو حداقل برای
  `account/*`, `cart/*`, `checkout/*`, `compare/*`, `orders/*`, `payment/*`,
  `shop/*`, `track-order/*` تکرار شده — پیش از ادیت هر ویوی دیگری از این
  لیست هم اول چک کن.
- **⚠️ Theme override برای خودِ master layout**: `resources/views/layouts/app.blade.php`
  (فایل «رسمی»/مستند در همین CLAUDE.md به‌عنوان مستر layout) هم override
  داره — تمِ فعال (`bootstrap-classic`) یک کپیِ کامل و کاملاً مستقل
  (۲۰۰۰+ خط، نه یک extends ساده) داره:
  `resources/themes/bootstrap-classic/views/layouts/app.blade.php`. این
  فایل override، **نه** فایل مستند در `resources/views/`، چیزیه که
  واقعاً روی هر صفحه‌ی فرانت‌اند رندر می‌شه (تأیید شد با تست زنده،
  ۲۰۲۶-۱۰-۰۴ — یک `@include` که فقط به نسخه‌ی resources/views/ اضافه شده
  بود، هیچ اثری روی سایت واقعی نداشت تا وقتی که به این فایل override هم
  اضافه شد). **قبل از هر تغییری که قراره روی همه‌ی صفحات فرانت‌اند اثر
  بذاره (نه فقط هدر/فوتر که از قبل override داشتن)، حتماً این فایل رو
  هم چک/ادیت کن** — دقیقاً همون کلاس باگِ «Theme view override» بالا،
  این‌بار برای خودِ لایه‌ی بیرونی‌ترین HTML (`<body>`/`<html>`)، نه یک
  ویوی تو در تو. ⚠️ برای چیزی که واقعاً باید **مستقل از تم** روی همه‌ی
  صفحات اثر بذاره (نه فقط تمِ فعلاً فعال)، راه‌حل قابل‌اعتمادتر از
  ادیت/`@include`کردن تک‌تک فایل‌های layout هر تم، یک middleware توی
  گروه `web` است که مستقیم توی خروجی HTML نهایی تزریق می‌کنه — نمونه‌ی
  واقعی: `app/Http/Middleware/InjectAdminToolbar.php` (نوار ادمین
  سراسری).
- **Module Shop**: route `/shop` توسط `Modules\Shop\Http\Controllers\Front\ShopController` رندر می‌شود (نه App controller)
- **تصویر محصول**: `App\Models\Product` → ستون `image` (string path) — با `Storage::disk('public')->url($path)` نمایش بده
- **تصویر پست**: `App\Models\Post` → ستون `featured_image` — با `asset('storage/' . $path)` نمایش بده
- **⚠️ ماژول‌ها و route‌ها**: `ServiceProvider::loadRoutesFrom($path)` معادل یک `require`
  خام است — گروه middleware `web` را **خودکار اضافه نمی‌کند** (برخلاف
  `routes/web.php` که توسط `withRouting(web: ...)` در `bootstrap/app.php` با
  `Route::middleware('web')->group(...)` پوشانده می‌شود). بدون این گروه،
  `StartSession`/`SubstituteBindings`/CSRF اجرا نمی‌شوند — implicit route model
  binding (مثل `Page $page`) به یک مدل خالی (id=null) bind می‌شود، نه رکورد
  واقعی. هر ماژول جدیدی که از `loadRoutesFrom` استفاده می‌کند **باید** آن را
  داخل `Route::middleware('web')->group(function () { $this->loadRoutesFrom(...); })`
  بپیچد (نمونه: `modules/ArtMentor/Providers/ArtMentorServiceProvider.php`).
  **هشدار:** `modules/Shop/Providers/ShopServiceProvider.php` (و بقیه ماژول‌ها:
  Aggregator, MultiVendor, FlashSale, ShopAnalytics, Slideshow) همین الگوی
  بدون-wrap را دارند و ممکن است همین باگ نهفته را داشته باشند — هنوز audit
  نشده‌اند.
- **جداسازی Blade بدون تغییر HTML (RULES.md ۴.۱۰ ۷)** — دو دام واقعی (جداسازی «عمومی»، ۲۰۲۶-۱۰-۱۵):
  - `PhpEngine` خروجی **هر** view/partial را `ltrim` می‌کند ⇒ partialی که با `@if`/`@php`/فاصله شروع
    می‌شود تورفتگی خط اولِ خروجی را از دست می‌دهد. راه درست: شرط در خودِ layout بماند و partial مستقیم با
    اولین تگ شروع شود (و تورفتگی روی خطِ `@include`)؛ markup دوسه‌خطی را partial نکن.
  - متن `@php` حتی داخل `{{-- ... --}}` قبل از حذف کامنت‌ها با `@endphp` بعدی جفت می‌شود (`storePhpBlocks`)
    ⇒ ParseError. در کامنت‌های Blade «@php»/«@verbatim» ننویس.
  - شکل یک‌خطی `@php($x = …)` در فایلی که پایین‌ترش یک بلوک `@php … @endphp` دارد، با همان `@endphp` جفت
    می‌شود ⇒ متغیرهای وسط تعریف نمی‌شوند («Undefined variable $showBlogMenu» در `admin/layouts/app` = کل پنل
    مدیریت ۵۰۰). همیشه `@php $x = …; @endphp` بنویس (برچسب سفید، ۲۰۲۶-۱۰-۱۵ — تست Pest قبل از commit گرفت).

- **سلکتورهای GSE با `:is(...)`/`:not(...)`** (تایپوگرافی، ۲۰۲۶-۱۰-۱۶): کلاس‌های کمکی بوت‌استرپ (`.h3`، `display-5`) بر سلکتور
  تگ ساده (`h1`) غالب‌اند ⇒ برای هدفی که باید روی تگ واقعی اثر کند ویژگی را با `:is()` بالا ببر. pseudo (`:hover`) فقط روی کاماهای
  سطح بالا اضافه می‌شود: `bs_split_selector_list()` / `bscSplitSelectorList()` — هرگز `explode(',')`/`split(',')` روی سلکتور.

---

## آرت‌منتور ‹ ویجت‌های «جلوه‌های تعاملی» و قالب تک‌نوشته (۲۰۲۶-۱۱-۰۸)

| موضوع | فایل‌ها |
|---|---|
| ثبت ویجت‌ها (کانواس) | `EFFECT_WIDGETS` در `modules/ArtMentor/Resources/js/pagebuilder.js` ← `js/widgets/{type}.js` (defaultContent/backfillContent/renderHTML) |
| رندر سایت | `case`های `scroll-sequence`…`reading-progress` در `_render_functions.blade.php` ← `views/widgets/{type}.blade.php` (با `$loopRecord`) |
| پنل تنظیمات | `partials/widget-settings/{type}.blade.php` + ردیف تک‌خطی مشترک `_fx_row.blade.php` |
| runtime + CSS (سایت و کانواس) | `partials/widget-runtime/scripts.blade.php` و `effects-css.blade.php` (include در `_runtime_*` و `index.blade.php`) |
| runtime استاتیک (از ۲۰۲۶-۱۱-۱۰) | کد/CSS ثابت در `public/js/artmentor/{runtime-core,runtime-widgets,effects}.js` و `public/css/artmentor/{runtime,effects}.css`؛ partialهای بالا فقط `<script src>`/`<link>` با `BuilderRuntime::asset()` (`?v=filemtime`) + مقادیر پویا (`window.PB_*`). کد runtime را در همین فایل‌های public ویرایش کن، نه در Blade |
| جلوه‌های کانتینر | `pbContainerScrollFxAttrs()` (data-pb-mouse/scrollbg/progress/scrollvar/center) + `widget-settings/container-scroll-effects.blade.php` + `backfillContainerMotion()` |
| قالب تک‌نوشته | `BlogSingleSettings::templatePageId()` ← `PostController::show()` ← `artmentor::single-post`؛ «نوشته‌ی جاری» = `request()->attributes['pb_current_post']` |
| منوی «کشوی کناری» | `views/widgets/nav-menu-drawer.blade.php` (از `case 'nav-menu'`) |

⚠️ `html` و `body` قالب `bootstrap-classic` هر دو overflow-x دارند؛ CSS سفارشی که `body{overflow-x:hidden}` بگذارد همه‌ی `position:sticky`ها
(سکانس/گالری/کارت‌ها) را می‌شکند ⇒ همیشه `overflow-x:clip`.
⚠️ `.pb-ci` هر کانتینر `z-index:2` inline دارد (stacking context)؛ المان `position:fixed` داخل محتوای صفحه (مثل نوار پیشرفت مطالعه)
زیر سربرگ می‌ماند مگر `z-index:auto!important` روی `.pb-ci` والد.

## آرت‌منتور ‹ کانواس نسخه‌ی ۲: iframe از صفحه‌ی منتشرشده (۲۰۲۶-۱۲-۰۸، پیش‌فرض برگه‌ها)

قاعده‌ی کاربر: کانواس و صفحه‌ی منتشرشده هیچ فرقی جز ابزار ویرایشگر ندارند ⇒ کانواس نسخه‌ی ۲ **خودِ صفحه‌ی سایت**
است و هر بخش را **همان رندرر PHP** می‌سازد؛ رندرر JS (`renderWidgetHTML` + `container-node`) در این حالت اصلاً اجرا نمی‌شود.

| موضوع | فایل‌ها |
|---|---|
| رندر یک صفحه (مشترک سایت و کانواس) | `modules/ArtMentor/Support/PageRenderer.php` (`boot`/`css`/`section`) ← `render.blade.php`؛ کانواس داخل `PageRenderer::asVisitor()` (گارد پیش‌فرض موقتاً بی‌کاربر ⇒ `@auth`/ویجت «ورود» مثل مهمان) |
| صفحه‌ی iframe | `GET /builder/{page}/canvas-frame` (`builder.canvas-frame`) = `artmentor::render` با `$pbCanvasFrame=true`: بخش‌ها و CSS خالی، `<template id="pb-canvas-anchor">` + `_canvas_frame_head`/`_canvas_frame_scripts`؛ در `InjectAdminToolbar::EXCLUDED_ROUTE_NAMES` |
| رندر بخش‌ها از config ذخیره‌نشده | `POST /api/builder/{page}/canvas-render` (`builder.canvas-render`) ⇒ `{responsiveCss, customCss, sections:{id:html}, ms}`؛ CSS همیشه برای کل صفحه، HTML فقط برای idهای خواسته‌شده |
| عامل داخل iframe | `modules/ArtMentor/Resources/js/canvas-frame.js` (`window.pbCanvasAgent`): درج بخش بین دو کامنت (بدون wrapper)، اجرای دوباره‌ی `<script>`ها + `pbInitScope`، overlay در shadow DOM (`<pb-canvas-overlay>` روی `<html>`)، کلیک/راست‌کلیک/submit/کیبورد در capture |
| سمت ویرایشگر | `modules/ArtMentor/Resources/js/canvas-v2.js` (mixin داخل `pageBuilder`): diff بخش‌به‌بخش config، یک درخواست در پرواز، عرض iframe = breakpoint، `window.pbCanvasBridge` |
| سوییچ | از فاز د (۲۰۲۶-۱۲-۰۸) **پیش‌فرض برگه‌ها نسخه‌ی ۲**؛ برگشت پنهان فقط `?canvas=v1` در همان آدرس (دکمه‌ی «کانواس جدید» نوار بالا ۲۰۲۶-۱۲-۰۸ حذف شد چون کاربر آن را نخواسته بود؛ انتخاب دیگر در `localStorage` نمی‌ماند و `pbCanvasMode` قدیمی با باز شدن ویرایشگر پاک می‌شود). الگوی آیتم حلقه (`template_type='loop-item'`) هم نسخه‌ی ۲ است: iframe = بخش سایتی که شبکه‌ی میزبان الگو در آن است (`Support\LoopItemCanvas`، بی‌میزبان ⇒ شبکه‌ی سه‌ستونه‌ی پیش‌فرض)، نشانگر در خانه‌ی اول با قلاب `pb_loop_canvas` در `pbRenderLoopGridItems` و بقیه‌ی خانه‌ها `data-pb-loop-ghost` (`loopGhosts`، `PB_CANVAS_LOOP_ITEM`). نوشته (Post Builder) نسخه‌ی ۲ است: iframe = خودِ صفحه‌ی نوشته (`PostController::renderPost`، بدون شمارش بازدید) با نشانگر داخل `.ar-content` قالب یا ویجت «محتوای نوشته»ی «قالب تک‌نوشته»، و متن با `Support\PostContent` (همان قاعده‌ی `posts.content`؛ حالت «ساده» = «پوسته‌ی شفاف»، `PB_CANVAS_RERENDER_ON_COUNT`). پاورقی‌ساز (`__footer__`) و سربرگ‌ساز (`__header__`) نسخه‌ی ۲‌اند با نشانگر داخل `<footer class="site-footer">`/`<header class="site-header bsc-builder-header">` قالب (`pbCanvasFooter`/`pbCanvasHeader` ⇒ `frontend/partials/_footer.blade.php`، `components/theme/header.blade.php`). تست‌های e2e قدیمی که DOM `#pb-canvas` را می‌خوانند با `?canvas=v1` باز می‌شوند |
| تست برابری | `e2e/artmentor-canvas-parity.spec.mjs` (`PARITY_CANVAS=v1|v2`) + فهرست اختلاف شناخته‌شده‌ی هر کانواس `e2e/artmentor-canvas-parity.known.{v1,v2}.json`؛ Pest `tests/Feature/ArtMentorCanvasRenderParityTest.php` |
| کشیدن/جابه‌جایی (فاز ج) | `canvas-frame.js` بخش ۴ (`slotIn`/`computeMove`، دستگیره‌ها + بدنه‌ی ویجت، آستانه‌ی ۶px) ⇒ `pbCanvasBridge.moveNode` ⇒ `canvas-v2.js ‹ _canvasMoveNode` (قیدها: `_canvasCanMove`) |
| تغییر عرض (فاز ج) | `canvas-frame.js` بخش ۵ (`.resize` بین کانتینرهای کنار هم در ردیف flex) ⇒ `_canvasResize` با `setResponsiveField('layout.width')` |
| انتخاب‌گر ساختار (فاز ج) | `partials/_structure_picker.blade.php` (قفل‌شده؛ include در `container-node` و `#pb-canvas-picker` در `index.blade.php`)؛ جا: `_canvasPickerLoop` + `agent.rectOf`/`pickerHeight` |
| ناحیه‌های «افزودن کانتینر» (۲۰۲۶-۱۲-۰۸) | `#pb-canvas-addzone` (پایین صفحه/برگه‌ی خالی، `dropZoneStep`) و `#pb-canvas-before` («+» چیپ بخش، `beforeCanvas`) شناور روی iframe؛ مراحل در `partials/_add_zone_steps.blade.php` (همان که سه ناحیه‌ی کانواس قدیمی include می‌کنند)؛ جا: `_canvasPickerLoop` + `agent.zone(name, px, id)` که فاصله‌گذار `<pb-canvas-zone>` را بعد از کامنت `pb-canvas-end` یا قبل از بخش هدف می‌گذارد؛ رها کردن ویجت روی آن‌ها: `canvasZoneDrop` |

⚠️ هر چیزی که فقط در کانواس دیده شود باید در overlay (shadow DOM) باشد، نه در HTML بخش‌ها؛ تنها استثناها
`data-pb-canvas-empty` (min-height برای کانتینر خالی/ویجت بی‌ارتفاع)، `data-pb-canvas-picker` (جای انتخاب‌گر ساختار)،
فاصله‌گذار `<pb-canvas-zone>` (جای ناحیه‌های «افزودن کانتینر»؛ با `chrome(false)` برداشته می‌شود) و کلاس‌های `pb-canvas-dragging`/`pb-canvas-resizing` روی `<html>` (فقط وسط کشیدن) است.
⚠️ `document.elementFromPoint` روی هر دکمه‌ی لایه‌ی ابزار، خودِ `<pb-canvas-overlay>` را برمی‌گرداند ⇒ برای «محتوای زیر
موس» `contentAt()` (`elementsFromPoint` بدون میزبان لایه).
⚠️ فهرست ریشه (`config.containers`) فقط کانتینر می‌پذیرد؛ ویجتی که آنجا رها شود داخل `defaultContainer()` تازه می‌رود.
⚠️ CSS «مخفی در دستگاه» (`pbHideCssOnce`) در رندر per-section فقط یک‌بار در هر درخواست چاپ می‌شود ⇒ در iframe به‌صورت
ثابت در `_canvas_frame_head` آمده است.
⚠️ کلیک روی لینک/دکمه/فرم در کانواس انتخاب می‌کند، نه ناوبری/ارسال؛ دکمه‌های سبد خرید (`SIDE_EFFECTS` در
`canvas-frame.js`) کاملاً مسدودند تا ویرایش سبد واقعی را عوض نکند.

## باگ‌های حل‌شده (Arta Builder)


| باگ | کامیت | توضیح |
|-----|-------|-------|
| BUG-01 | `96b7254` | capture-phase listener برای context menu close |
| BUG-02 | `141f43b` | clipboard فقط session-only (بدون restore از localStorage) |
| BUG-03a | `d166a14` | Shape divider top orientation (`scaleY(-1)` برای موقعیت top) |
| BUG-04 | `e834f0c` | `fullScreen:false` تا particles به کانتینر محدود بمانند |
| BUG-05 | `07989a2` | `.pb-container-wrapper.pb-depth-n{margin:4px}` با `align-items:stretch` تداخل داشت و فاصله بالا/پایین کانتینرهای تودرتو با کانتینر مادر رو نامتقارن می‌کرد (۱۵px بالا / ۷px پایین به‌جای ۱۱px/۱۱px) — قانون حذف شد |
| BUG-06 | `f187319` | کانتینرهای Grid روی سایت منتشرشده اصلاً رندر Grid نمی‌شدن (`display:contents` به‌جای `display:grid` در `_render_functions.blade.php`) — کاملاً رفع شد، جزئیات پایین |
| BUG-07 | `f187319` | سوییچ به Grid از دراپ‌داون «چیدمان کانتینر»، `gridCols` رو مقداردهی نمی‌کرد → accordion «موارد» کامل محو می‌شد، و بعد از فعال شدن هم دراپ‌داون به یک badge غیرقابل‌تغییر تبدیل می‌شد (راه برگشتی به Flex نبود) — کاملاً رفع شد |
| BUG-08 | `f187319` | لایه‌ی «روکش پس‌زمینه» (overlay) توی خودِ ویرایشگر واقعاً position:absolute نداشت (تداخل کلاسیک `:style`+`style` مثل BUG قبلی‌های مشابه) — کاملاً رفع شد |
| BUG-09 | `a80c181` | `.pb-drop-active`/`.pb-ghost`/`.pb-chosen`/`.pb-dragging` گاهی بعد از drop+Undo می‌موندن — رفع درست بود ولی **این ریشه‌ی واقعی گزارش کاربر نبود** (ریشه‌ی واقعی = BUG-11) |
| BUG-11 | `6e0d105` | ریشه‌ی واقعیِ «کانتینر رنگ می‌گیره»: `x-show` جدا روی لایه‌ی overlay بعد از `undo()`/`redo()` stale می‌موند و لایه رو حتی با `enabled:false` نشون می‌داد — با ادغام تو `:style` واحد کاملاً رفع شد |

> جزئیات کامل BUG-06/07/08 و BUG-09 → `CHANGELOG-ARCHIVE.md` زیر «[منتقل‌شده ۲۰۲۶-۱۰-۰۹] جزئیات BUG-06/07/08 و BUG-09».
