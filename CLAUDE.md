# My CMS — Custom Content Management System

## معرفی پروژه
Arta Builder یک page builder بصری برای ArtaCMS است — CMS اختصاصی Laravel ساخته‌شده توسط
Arta Rasaneh (تهران). هدف: فروش در ThemeForest.

محصولات مرتبط:
- **ArtaCMS** — CMS اصلی (Laravel 11)
- **Arta Builder** — page builder بصری داخل ArtaCMS
- **TouchVitrine** — پلتفرم مقایسه قیمت (مدل Torob)
- **Arta Rasaneh** — آژانس دیجیتال مارکتینگ

## Project Info
- **Project Name:** My CMS - Custom Content Management System
- **Language:** PHP 8.2 / Laravel 11

## Architecture
- MVC + Repository Pattern + Service Layer

## Coding Standards
- PSR-12 coding style
- Persian (Farsi) comments for complex logic
- All methods must have PHPDoc blocks

## Stack (تغییرناپذیر)
- Laravel 11 + PHP 8.2
- Blade + Alpine.js 3.x + Tailwind CSS
- Vite build (`npm run build`)
- **Database:** MySQL 8.0
- **Cache:** Redis
- **Queue:** Redis
- **Testing:** PHPUnit + Pest
- Font Awesome 6 Free (self-hosted) + @mdi/font (Material Design Icons)
- فونت Vazirmatn (از npm، نه CDN)
- SortableJS، interact.js، tsParticles (drag-drop و افکت‌های builder)
- **Dev:** `php artisan serve` روی `127.0.0.1:8000` (نه `localhost` — به‌خاطر CORS آپلود تصویر)
- **Production:** DirectAdmin shared hosting بدون SSH — دیپلوی با File Manager + phpMyAdmin +
  cron موقت برای migrations

### ممنوعات مطلق
- React، Vue، Livewire، Inertia
- CDN برای فونت یا آیکون (همه self-hosted / از npm)

## قوانین کاری اجباری
- بعد از هر تغییر JS: `npm run build`
- بعد از هر تغییر Blade: `php artisan view:clear`
- روش کار: audit اول (read-only) قبل از هر تغییر → یک باگ = یک prompt = یک commit →
  hard limit خط دیف → out-of-scope صریح در هر prompt
- هر commit باید verify بشه با `git show --stat`؛ کار commit‌نشده = کار انجام‌نشده

## UI / رنگ‌بندی
- accent اصلی: `#1967d2`
- outline: depth-0 (کانتینر مادر) = آبی `2px solid #3b82f6`
- outline: depth-n (داخلی) = `1px dashed #e0004f`
- outline: widget = `1px dashed #6e6e6e`
- UI کاملاً RTL، فونت Vazirmatn همه‌جا

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-20) — ✅ ArtMentor به ماژول مستقل تبدیل شد

### وضعیت: کل ArtMentor (ویرایشگر + رندرر + ویجت‌ها + Header/Footer Builder) داخل `modules/ArtMentor/` — قابل فعال/غیرفعال‌سازی از `/admin/modules`

#### تصمیم معماری کلیدی — رفتار غیرفعال‌سازی:
دقیقاً مثل غیرفعال کردن Elementor در وردپرس (تصمیم کاربر): غیرفعال کردن ماژول هم
ویرایشگر (تمام route/کنترلرهای ادمین) و هم **رندر عمومی سایت** را قطع می‌کند —
صفحات/پست‌ها/هدر/فوتری که با ArtMentor ساخته شده‌اند به‌جای config JSON به محتوای
متنی/استاتیک fallback می‌کنند (نه 404 یا کرش). این با یک AND ساده در ۳ نقطه core
پیاده شده، نه با انتقال کامل مسئولیت رندر:
- `app/Http/Controllers/Front/PageController.php::show()` — `module_active('art-mentor')`
- `resources/views/frontend/partials/_header.blade.php` — `$hasBuilderHeader`
- `resources/views/frontend/partials/_footer.blade.php` — `$hasBuilderFooter`

هلپر `module_active(string $slug): bool` از قبل در `app/helpers.php` وجود داشت (فاز
۰۸، برای Shop/Aggregator) — فقط استفاده مجدد شد، چیز جدیدی اضافه نشد.

#### چیزهایی که منتقل شدند (به `modules/ArtMentor/`):
- کنترلرها: `PageBuilderController`, `PostBuilderController`,
  `Admin/HeaderBuilderController`, `Admin/FooterBuilderController`,
  `Front/FormSubmitController` (ویجت فرم تماس — حتی این هم داخل ماژول است چون فقط
  داخل صفحات ArtMentor-built ظاهر می‌شود؛ وقتی صفحه fallback کند، فرم هم دیگر دیده
  نمی‌شود، پس گیت کردن route آن بی‌خطر است)
- `Mail/FormSubmissionMail.php`, `Console/Commands/SeedHeaderBuilder.php`
- Migrations: `add_config_to_pages_table`, `add_builder_data_to_posts_table` (فقط
  جابجا شدند، اسم فایل عوض نشد — چون Laravel migration را با basename فایل در جدول
  `migrations` ردیابی می‌کند، نه مسیر)
- Views: `index.blade.php` (ویرایشگر)، `render.blade.php` (رندرر عمومی)،
  `partials/container-node.blade.php`، `partials/_render_functions.blade.php`،
  `emails/form-submission.blade.php` — همه با namespace جدید `artmentor::`
- JS: `pagebuilder.js` → `modules/ArtMentor/Resources/js/` + آپدیت `vite.config.js`
- Routes: بلوک کامل ArtMentor از `routes/web.php` به `modules/ArtMentor/Routes/web.php`
  (همان route names حفظ شد چون global هستند)

#### خارج از scope (عمداً دست‌نخورده ماند):
- `App\Http\Controllers\Api\Builder\*` (Page/Section/Element/PageRenderController) —
  یک سیستم DB-driven قدیمی و کاملاً بلااستفاده (هیچ JS/view صدایش نمی‌زند)، ربطی به
  ArtMentor واقعی ندارد
- `public/tinymce/*`, `lang/{locale}/builder.php`, `config/builder.php` — فقط asset/رشته
  استاتیک، بدون منطق، جابجایی بی‌فایده بود

#### تست انجام‌شده:
- `php -l` روی همه فایل‌های جابجا/ویرایش‌شده — بدون خطا
- `npm run build` موفق — `pagebuilder-*.js` از مسیر جدید کامپایل شد
- `php artisan route:list` — همه route های `builder.*`/`post-builder.*`/
  `admin.header-builder*`/`admin.footer-builder` با کنترلر `Modules\ArtMentor\...`
  فقط بعد از activate ظاهر شدند
- تست زنده در مرورگر (فعال → غیرفعال → فعال) روی صفحه `about-us-1` و هدر/فوتر واقعی
  سایت (که هر دو از قبل با ArtMentor ساخته شده بودند): در حالت فعال محتوای builder
  رندر شد؛ در حالت غیرفعال fallback متنی/استاتیک بدون کرش کار کرد و `/builder/{page}`
  404 داد؛ در فعال‌سازی مجدد همه‌چیز برگشت
#### باگ واقعی پیدا و رفع شد (بعد از گزارش کاربر — `/builder/{page}` با Internal Server Error):
- **علامت**: باز کردن `/builder/114` → `UrlGenerationException: Missing parameter: page`
  از داخل `route('builder.save', $page)` در `PageBuilderController::edit()`
- **ریشه واقعی**: `$page` در `edit(Page $page)` implicit-bind نشده بود — یک مدل
  Page **خالی** (id=null) inject می‌شد، نه رکورد واقعی. علتش این بود که
  `ArtMentorServiceProvider::boot()` مستقیم `$this->loadRoutesFrom(...)` صدا
  می‌زد بدون پوشاندن با گروه middleware `web` — پس `SubstituteBindings` (که
  implicit route model binding را انجام می‌دهد) و `StartSession`/CSRF هرگز روی
  route های ماژول اجرا نمی‌شدند. جزئیات کامل + هشدار برای بقیه ماژول‌ها در بخش
  «نکات فنی مهم» پایین‌تر ثبت شده.
- **راه‌حل**: در `ArtMentorServiceProvider::boot()`، `loadRoutesFrom` داخل
  `Route::middleware('web')->group(function () { ... })` پیچیده شد.
- **تست بعد از رفع**: `GET /builder/114` → 200 با `$page->id=114` واقعی و
  save-url درست؛ `POST /api/builder/114/save` → 200 موفق؛
  `GET /admin/header-builder` (با کاربر admin واقعی login‌شده) → 302 redirect
  صحیح؛ همه از طریق مرورگر واقعی و kernel-simulated request تأیید شد.

#### فایل جدید:
- `.claude/launch.json` — اضافه شد تا preview browser بتواند به `php artisan serve`
  روی `127.0.0.1:8000` وصل شود (طبق قانون CORS آپلود تصویر بالا)

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-16) — ✅ Before-canvas insert flow برای root containers

### وضعیت: افزودن کانتینر «قبل از» هر root container به‌صورت اینلاین (بدون popup/modal) — کامل و تست‌شده

#### تغییرات اعمال‌شده:
- **کامیت `545ee8e`** (feat: before-canvas insert flow for root containers):
  - دکمه + روی چیپ هر root container حالا یک canvas اینلاین (دقیقاً مثل `pb-between-containers` — با presetهای flex/grid کامل) درست بالای همان کانتینر باز می‌کند؛ دیگر popup/modal باز نمی‌شود
  - state جدید `beforeCanvas` در `pagebuilder.js` + متدهای `openBeforeCanvas`/`closeBeforeCanvas`/`beforeCanvasNext`/`beforeCanvasBack`/`beforeCanvasChooseFlex`/`beforeCanvasChooseGrid`
  - **باگ واقعی پیدا و رفع شد:** پیاده‌سازی اول این canvas را به‌عنوان sibling قبل از `<div class="pb-container-wrapper...">` داخل پارشیال recursive (`container-node.blade.php`) اضافه کرد — چون این پارشیال داخل `<template x-for="container in config.containers">` در `index.blade.php` رندر می‌شود و Alpine.js فقط یک root element در هر iteration `x-for` می‌پذیرد، کل canvas builder بلانک می‌شد (`x-for templates require a single root element`). راه‌حل: انتقال markup به داخل خودِ loop در `index.blade.php`، داخل یک wrapper `.pb-root-fragment` (یک `div` معمولی — **نه** `display:contents`، طبق قانون Alpine زیر همین فایل). چون `syncOrderFromDOM()` فرزندان مستقیم `#pb-canvas` را می‌خواند و انتظار `data-container-id` یا `display:contents` دارد، یک branch جدید برای عبور از `.pb-root-fragment` به آن اضافه شد تا drag-reorder نشکند
- **کامیت `3ae4c74`** (fix: close button + spacing for before-canvas):
  - دکمه × به state اولیه before-canvas اضافه شد — با `position:relative` روی `.pb-dropzone-state-initial` (چون هیچ ancestor تا `#pb-canvas-wrap` این context را نداشت) + `position:absolute;top:8px;left:8px` روی خود دکمه
  - فاصله بیشتر بین root containers و canvasها: `.pb-empty-canvas.pb-between-containers` از `margin:0 auto 12px` به `margin:20px auto`؛ `.pb-root-fragment { margin-bottom: 20px }` اضافه شد

#### تست:
- `e2e/before-canvas-verification.spec.mjs` (۵/۵ — spec جدید، چون افزونه Chrome در دسترس نبود و جایگزین چک‌لیست دستی شد)
- `structure-picker.spec.mjs` قبل و بعد از تغییرات مقایسه شد (با `git stash`) — دقیقاً همان ۹ fail از قبل (selectorهای قدیمی از یک UI redesign قبلی، غیرمرتبط با این کار)، بدون regression جدید
- `npm run build` موفق؛ `php artisan view:clear` + چک HTTP 200 مستقیم روی صفحه builder

#### فایل‌های تغییریافته:
- `resources/js/pagebuilder.js`
- `resources/views/builder/index.blade.php`
- `resources/views/builder/partials/container-node.blade.php`
- `e2e/before-canvas-verification.spec.mjs` (جدید)

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-13) — ✅ باگ margin/padding ویجت رفع شد

### وضعیت: Advanced tab spacing برای widgets و containers هر دو عملیاتی

#### تغییرات اعمال‌شده (سشن آخر — spacing fix):
- `resources/views/builder/index.blade.php`:
  - `'advanced.margin'` → `(selected.type==='widget'?'style.margin':'advanced.margin')` با replace_all
  - `'advanced.padding'` → `(selected.type==='widget'?'style.padding':'advanced.padding')` با replace_all
  - فیلدهای مخصوص کانتینر (AlignSelf, Order, FlexSize, Position, ZIndex) داخل `<template x-if="selected.type !== 'widget'">` قرار گرفتند
  - ConditionalDisplay, Overflow, Transform, Responsive accordions نیز فقط برای containers نشان داده می‌شوند
- `resources/views/builder/partials/_render_functions.blade.php`:
  - `pbRenderWidget()`: اعمال `widget.style.padding` و `widget.style.margin` به عنوان inline style روی `.pb-widget` div
  - از `pbSpacingLonghand()` برای تولید `margin-top:Xpx;padding-top:Ypx;...` استفاده می‌شود

#### ریشه مشکل (مستند برای آینده):
- Advanced tab همیشه از `selected.advanced.margin/padding` می‌خواند — این فیلدها فقط در containers وجود دارند
- Widgets فضابندی را در `selected.style.margin/padding` ذخیره می‌کنند
- `pbRenderWidget()` هیچ inline style برای spacing widget اعمال نمی‌کرد → در frontend هم کار نمی‌کرد
- راه‌حل: path بر اساس `selected.type === 'widget'` انتخاب می‌شود + fix frontend renderer

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-10) — ✅ 4 widget جدید پیاده‌سازی شد

### وضعیت: فرم تماس، CTA، جدول قیمت، کاروسل نظرات — کاملاً عملیاتی

#### تغییرات اعمال‌شده (سشن آخر — 4 widgets):
- `resources/js/pagebuilder.js`: `defaultWidget()` + `renderWidgetHTML()` + `widgetLabel()` برای 4 widget جدید
- `resources/views/builder/index.blade.php`: پنل المان‌ها (بخش "تعاملی و بازاریابی") + settings panel هر 4 widget
- `resources/views/builder/partials/container-node.blade.php`: Alpine x-if canvas templates برای 4 widget
- `resources/views/builder/partials/_render_functions.blade.php`: case‌های PHP frontend render برای 4 widget
- `app/Http/Controllers/Front/FormSubmitController.php`: کنترلر submit فرم با Mail support
- `app/Mail/FormSubmissionMail.php`: Mailable class
- `resources/views/emails/form-submission.blade.php`: قالب ایمیل RTL فارسی
- `routes/web.php`: `POST /form-submit` route + import
- `resources/views/builder/render.blade.php`: تابع JS `pbFormSubmit()` برای ارسال AJAX
- Vite rebuild انجام شد — `pagebuilder-*.js` آپدیت شد

#### نکات فنی 4 widget جدید:
- **form**: فیلدهای پویا (add/remove) — `_widget_id`, `_to_email`, `_subject` hidden inputs — AJAX POST به `/form-submit` — پیام موفقیت/خطا inline
- **cta**: bgType: color/image/gradient — overlay با opacity — responsive padding — btn style: filled
- **price-table**: plans پویا — هر plan فیچرهای پویا — featured plan با badge — check/cross رنگی
- **testimonial-carousel**: autoplay با interval — prev/next arrows — dots navigation — timer stop on hover (canvas) — timer با `setInterval` در frontend render

---

## وضعیت فعلی پروژه (سشن قبلی: 2026-08-10) — ✅ باگ TinyMCE iframe height=0 رفع شد

### وضعیت: ویرایشگر متن کاملاً عملیاتی — header=47px، iframe=374px، editable=true

#### تغییرات اعمال‌شده (سشن آخر — fix):
- `resources/views/builder/index.blade.php`: CSS override برای flex layout TinyMCE (`.tox-tinymce` → display:flex، `.tox-sidebar-wrap` → flex:1)
- `resources/js/pagebuilder.js` → `_pbInitTinyMCE()`: تغییرات config:
  - `height: 340` → `height: 450`
  - `resize: true` → `resize: false`
  - `menubar: 'edit view insert format table'` → `menubar: false` (حذف menubar که 40px اضافه می‌گرفت)
  - toolbar: دو آرایه → یک رشته با `toolbar_mode: 'sliding'` (جلوگیری از wrap چندردیفه)
  - plugins: کوچک‌تر (حذف ماژول‌های غیرضروری)
- Vite rebuild انجام شد

#### ریشه مشکل (مستند برای آینده):
- `.tox-tinymce` بدون `display:flex` رندر می‌شد (تعارض CSS با Tailwind) → toolbar تمام 340px را می‌گرفت → sidebar=0px
- menubar + دو ردیف toolbar با `toolbar_mode:wrap` = 244px toolbar در فضای 340px → فضای ویرایش صفر
- راه‌حل: CSS override اجباری + حذف menubar + toolbar یک‌ردیفه sliding

---

## وضعیت فعلی پروژه (سشن قبلی: 2026-08-10) — ✅ ویرایشگر متن پیشرفته (TinyMCE) پیاده‌سازی شد

### وضعیت: المان `richtext` با TinyMCE 8 اضافه شد — خود-میزبانی، فارسی RTL

#### تغییرات اعمال‌شده (سشن قبلی):
- `public/tinymce/tinymce.min.js` + assets: TinyMCE 8.8.2 self-hosted (بدون API key)
- `public/tinymce/langs/fa.js`: پک زبان فارسی برای TinyMCE
- `resources/js/pagebuilder.js`: المان `richtext` — `defaultWidget()`, `renderWidgetHTML()`, `widgetLabel()`, `_pbInitTinyMCE()`, `_pbDestroyTinyMCE()`
- `resources/views/builder/index.blade.php`: script load TinyMCE، آیتم پنل المان‌ها، پنل تنظیمات
- `resources/views/builder/partials/_render_functions.blade.php`: case `richtext` در `pbRenderWidget()`
- `app/Http/Controllers/PostBuilderController.php`: auto-convert از `html` به `richtext` widget

#### نکات فنی richtext widget:
- **ID textarea**: `pb-richtext-editor` (ثابت — تغییر نده)
- **lifecycle**: `$watch('selected', ...)` در pagebuilder.js → `setTimeout(initTinyMCE, 80)` / `_pbDestroyTinyMCE`
- **TinyMCE base_url**: `/tinymce` (از public/tinymce)
- **زبان**: `fa` با فایل `/tinymce/langs/fa.js`
- **ذخیره**: `selected.content.html` — همان ساختار المان `html`
- **رندر frontend**: `pb-richtext` div با RTL + Vazirmatn font

---

## وضعیت فعلی پروژه (سشن قبلی: 2026-08-10) — ✅ Post Builder پیاده‌سازی شد

### وضعیت: Post Builder پیاده‌سازی شد — نوشته‌ها با Arta Builder قابل ویرایش هستند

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
- **Active theme slug**: `default-shop` — مسیر assets: `public/themes/default-shop/`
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

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-10) — ✅ Post Builder پیاده‌سازی شد

### تغییرات اعمال‌شده:
- `database/migrations/2026_08_10_000001_add_builder_data_to_posts_table.php`: ستون `builder_data` JSON به جدول `posts` اضافه شد
- `app/Models/Post.php`: `builder_data` به `$fillable` و `casts()` اضافه شد
- `app/Http/Controllers/PostBuilderController.php`: کنترلر جدید — edit/save/publish برای نوشته‌ها
- `app/Http/Controllers/PageBuilderController.php`: `resolveBuilderConfig()` اضافه شد — محتوای موجود auto-convert به HTML widget
- `resources/js/pagebuilder.js`: signature تغییر کرد — `saveUrl`/`publishUrl` به‌جای `pageId`؛ Vite rebuild شد
- `resources/views/builder/index.blade.php`: پارامترهای `$builderConfig`, `$builderSaveUrl`, `$builderPublishUrl`, `$builderPreviewUrl` اضافه شد
- `resources/views/admin/pages/edit.blade.php`: دکمه «ویرایش با آرت‌منتور» اضافه شد
- `resources/views/admin/posts/edit.blade.php`: دکمه «ویرایش با آرت‌منتور» اضافه شد
- `routes/web.php`: route‌های `post-builder.edit`, `post-builder.save`, `post-builder.publish` اضافه شدند

### نکات فنی Post Builder:
- **ستون DB**: `posts.builder_data` (JSON, nullable)
- **Route‌ها**: `GET /builder-post/{post}` → `post-builder.edit` | `POST /api/builder-post/{post}/save` → `post-builder.save` | `POST /api/builder-post/{post}/publish` → `post-builder.publish`
- **Auto-convert**: اگر `builder_data` خالی ولی `content` متن داشته باشد → یک container با HTML widget ساخته می‌شود (مثل Elementor)

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-09) — ✅ Container Elementor-parity

### تغییرات اعمال‌شده (نیاز به `npm run build` دارد):
- `resources/js/pagebuilder.js`: فیلدهای جدید در `defaultContainer().layout` (htmlTag, heightType, alignContent, direction/justify/align/wrap/gap/alignContent _tablet/_mobile)؛ `childrenAreaStyle()` breakpoint-aware شد؛ `generateContainerStyle()` برای heightType=fit-to-screen آپدیت شد
- `resources/views/builder/index.blade.php`: HTML Tag selector، Height Type buttons، responsive switchers روی Direction/Justify/Align Items/Gap/Wrap، Align Content field (فقط وقتی wrap=true)
- `resources/views/builder/partials/_render_functions.blade.php`: htmlTag در renderContainer()، کلاس pb-ci روی inner wrapper، align-content، responsive flex در pbBuildResponsiveCss()

---

## کارهای باقی‌مانده (آینده)

- [x] Footer Builder پیاده‌سازی شد — `/admin/footer-builder` در ادمین sidebar
- [x] Post Builder پیاده‌سازی شد — دکمه «ویرایش با آرت‌منتور» در ویرایش نوشته و صفحه
- [ ] صفحه cart و checkout بررسی شوند
- [ ] صفحات account (dashboard, profile, orders) بررسی شوند
- [ ] home.blade.php داینامیک شود (محصولات و مقالات از DB)
- [ ] admin panel UI برای مدیریت منو
- [ ] تنظیمات شبکه‌های اجتماعی فوتر در admin: `footer_telegram`, `footer_instagram`, `footer_linkedin`, `footer_aparat`, `footer_youtube`

## Roadmap بعدی (Arta Builder — فیچرهای UI)

1. Border — restructure به سبک Elementor
2. Box Shadow
3. Advanced Tab (custom CSS/ID/class، responsive hide/show)
4. Widget Style Tab

---

## باگ‌های باز (اولویت بالا)

1. **data-driven widgets در canvas placeholder نشان می‌دهند** — ویجت‌های post grid /
   post list / product categories در canvas builder به‌جای دیتای واقعی، placeholder
   نشان می‌دهند. Root cause: server-side data در canvas render pipeline inject
   نمی‌شود. audit prompt آماده است؛ fix هنوز اعمال نشده.
2. **آپلود تصویر: CORS بین `localhost:8000` و `127.0.0.1:8000`** — راه‌حل: همیشه
   `127.0.0.1:8000` استفاده شود (طبق قانون بالا در بخش Stack) یا `storage:link`
   بررسی شود.

## باگ‌های باز (اولویت متوسط)

- **TouchVitrine Phase 01 scope creep**: صفحه `/products` عمومی و visibility toggle
  خارج از scope ماژول ساخته شده‌اند، نیاز به review قبل از deploy.

---
## Arta Builder (ArtMentor) — ساختار و محدودیت‌ها

### ✅ از 2026-08-20: ArtMentor یک ماژول مستقل و قابل فعال/غیرفعال‌سازی است
همه فایل‌های ArtMentor (ویرایشگر + رندرر + ویجت‌ها از جمله فرم تماس + Header/Footer
Builder) به `modules/ArtMentor/` منتقل شدند و از `/admin/modules` (سیستم ماژول عمومی
پروژه — همان که `Shop` را مدیریت می‌کند) قابل نصب/فعال/غیرفعال/حذف هستند. جزئیات کامل
در بخش «وضعیت فعلی پروژه (2026-08-20)» پایین‌تر.

### فایل‌های اصلی (مسیر جدید)
- **JS اصلی**: `modules/ArtMentor/Resources/js/pagebuilder.js` — همه منطق builder اینجاست
- **Controller ویرایشگر**: `modules/ArtMentor/Http/Controllers/PageBuilderController.php`
- **View ویرایشگر**: `modules/ArtMentor/Resources/views/index.blade.php` (namespace: `artmentor::index`)
- **Container node**: `modules/ArtMentor/Resources/views/partials/container-node.blade.php`
- **Render (frontend)**: `modules/ArtMentor/Resources/views/render.blade.php` (namespace: `artmentor::render`)
- **Provider**: `modules/ArtMentor/Providers/ArtMentorServiceProvider.php`
- **module.json slug**: `art-mentor` (⚠️ نه `artmentor` — به‌خاطر `Str::studly()` باید با
  خط تیره باشد تا پوشه/namespace درست `ArtMentor` تولید شود)

**قانون طلایی:** `public/js/builder.js` وجود ندارد؛ همه JS از Vite کامپایل می‌شود.
لغت‌نامه/config قدیمی (`lang/{locale}/builder.php`, `config/builder.php`) عمداً در core
باقی مانده‌اند (فقط رشته‌های استاتیک UI هستند، بدون منطق — جابجایی‌شان ضروری نبود).

### Stack محدودیت‌ها (هرگز تغییر نده)
- فقط Alpine.js 3.x — بدون React/Vue/Livewire/Inertia (ر.ک. «ممنوعات مطلق» بالا)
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

### باگ‌های حل‌شده (Arta Builder)

| باگ | کامیت | توضیح |
|-----|-------|-------|
| BUG-01 | `96b7254` | capture-phase listener برای context menu close |
| BUG-02 | `141f43b` | clipboard فقط session-only (بدون restore از localStorage) |
| BUG-03a | `d166a14` | Shape divider top orientation (`scaleY(-1)` برای موقعیت top) |
| BUG-04 | `e834f0c` | `fullScreen:false` تا particles به کانتینر محدود بمانند |

### باگ‌های باز (Arta Builder)
- [ ] BUG-03b: Shape divider deselect — نیاز به live repro برای تأیید اینکه هنوز
      باگ هست یا نه

### نکات فنی Alpine.js (باگ‌های تکراری — همیشه حواست باشه)
- **Context menu close**: از capture-phase document listener استفاده کن
  (`addEventListener('click', fn, true)`) — نه `@click.outside`. دلیل: `@click.stop`
  روی `.pb-container-wrapper` باعث می‌شه bubble phase هیچ‌وقت به document نرسه.
  (BUG-01 با همین الگو حل شد)
- `display:contents` wrapper نباید استفاده شود چون nested data در
  `syncOrderFromDOM()` را از بین می‌برد — به‌جاش از یک `div` معمولی با کلاس
  اختصاصی (مثل `.pb-root-fragment`) استفاده کن.
- `x-for` حتماً باید `:key` منحصربه‌فرد داشته باشد وگرنه DOM duplicate می‌شود.
- `getBoundingClientRect()` reactive نیست، نباید در `x-effect` استفاده شود.
- `x-effect` برای sync اگر مقداری را set کند که خودش را دوباره trigger کند،
  oscillation ایجاد می‌شود.
