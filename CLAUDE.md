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
- فونت Vazirmatn (از npm، نه CDN) — پیش‌فرض/فونت اصلی سایت
- از ۲۰۲۶-۰۸-۲۱: فیلد «انتخاب فونت» ویجت‌ها (Arta Builder) هم از یک لیست
  کوتاه فونت گوگل self-hosted پشتیبانی می‌کنه (Roboto, Open Sans, Lato,
  Montserrat, Poppins, Inter, Playfair Display — همه `@fontsource/*`، بدون
  CDN). فونت جدید اضافه‌کردن به این لیست یعنی: `npm install @fontsource/X`
  + import در **هم** `resources/js/app.js` **هم** `resources/js/frontend.js`
  + اضافه‌کردن به `FONT_FAMILIES` در `pagebuilder.js`
- SortableJS، interact.js، tsParticles (drag-drop و افکت‌های builder)
- **Dev:** `php artisan serve` روی `127.0.0.1:8000` (نه `localhost` — به‌خاطر CORS آپلود تصویر)
- **Production:** DirectAdmin shared hosting بدون SSH — دیپلوی با File Manager + phpMyAdmin +
  cron موقت برای migrations

### ممنوعات مطلق
- React، Vue، Livewire، Inertia
- CDN برای فونت یا آیکون (همه self-hosted / از npm)

## قوانین کاری اجباری
- ⚠️ **`RULES.md` (ریشه پروژه) = مرجع اصلی قوانین ثابت UI/معماری/کدنویسی**
  (تک‌خطی، تراز، ثابت بودن ارتفاع دکمه‌ها، هرگز حدس نزن، `??` نه `?:`، پیش‌نمایش
  زنده اجباری، و غیره). قبل از هر تغییر UI یا تصمیم معماری، اگه هنوز نخوندیش
  توی همین session، اول بخونش — کاربر نباید این قوانین رو دوباره توضیح بده.
  `CLAUDE.md` (همین فایل) تاریخچه/changelog کامل پروژه‌ست، نه مرجع قوانین.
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

### ⚠️ «قانون تک خطی» (2026-08-21) — قانون دائمی، هرگز فراموش نشود
هر فیلد تنظیمات در کل Arta Builder باید **در یک خط** ساخته شود: لیبل سمت
راست، در امتداد همون خط (سمت چپ) یا یک باکس ورودی، یا دراپ‌داون، یا پالت
رنگی، یا btn-group و غیره. **هیچ‌وقت چیزی در دو خط ساخته نشود** (لیبل بالا،
کنترل پایین — پیش‌فرض stacked قدیمی `.pb-field`). الگوی پیاده‌سازی
(کپی از فیلد «انیمیشن ورود» یا «تگ HTML» ویجت heading):
```html
<div class="pb-field">
    <div style="display:flex;align-items:center;justify-content:space-between">
        <div style="display:flex;align-items:center;gap:4px">
            <label class="pb-label" style="margin:0">اسم فیلد</label>
            <!-- آیکون ریسپانسیو (اختیاری ولی معمولاً همراهشه) -->
            <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen">...</button>
                <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>...</div>
            </div>
        </div>
        <!-- کنترل: select/input/pb-color-row/pb-btn-group -->
    </div>
</div>
```
وقتی آیکون ریسپانسیو همراهه، از `getResponsiveField`/`setResponsiveField`
(دات-پث generic، رایگان روی هر فیلدی — نیازی به تغییر data model نیست)
استفاده کن، نه `x-model` ساده.

### ⚠️ «ثابت بودن ارتفاع دکمه‌ها» (2026-09-13) — قانون دائمی، هرگز فراموش
### نشود (پنل «سفارشی‌سازی زنده — بوت‌استرپ کلاسیک»، `.pbc-tile`/دکمه‌ها)
هیچ دکمه/کاشی‌ای (مثلاً `.pbc-tile` توی گرید «طرح») هرگز نباید با متن بلند
ارتفاعش زیاد بشه یا به دو خط بشکنه — ارتفاع همیشه ثابت می‌مونه. متن تا
جایی که جا می‌شه نشون داده می‌شه، بقیه‌ش به «…» (ellipsis) تبدیل می‌شه.
چون همه‌ی دکمه‌ها `title` دارن، با کمی مکث ماوس روی دکمه، متن کامل به‌شکل
تولتیپ مرورگر نمایان می‌شه — پس هیچ اطلاعاتی گم نمی‌شه، فقط نمایش تغییر
می‌کنه. پیاده‌سازی: `overflow:hidden;text-overflow:ellipsis;white-space:
nowrap;min-width:0` روی خودِ span متن (نه روی کل دکمه) + `title="..."`
روی خودِ دکمه با متن کامل. این قانون فقط با اعلام صریح کاربر («در موارد
خاص تغییر کن») قابل نقضه.

### ⚠️ «پیش‌نمایش زنده‌ی اجباری» (2026-09-13) — قانون دائمی، هرگز فراموش
### نشود (پنل «سفارشی‌سازی زنده — بوت‌استرپ کلاسیک»)
هر فیلدی که از این به بعد ساخته می‌شه و **اثر واقعی روی سایت داره**
(نه فقط UI+ذخیره)، باید همون لحظه که فیلد می‌سازی، به مکانیزم پیش‌نمایش
زنده‌ی `postMessage` هم وصل بشه — یعنی کاربر باید تغییرش رو **قبل از
زدن «انتشار»** توی آیفریم ببینه، نه فقط بعدش. الگو: سمت
`bootstrap-customizer.js` یک `sendPreview(field, value)` بفرست (برای
فیلدهای GSE، فقط `gseSet()` رو گسترش بده، نیازی به سیم‌کشی جدا برای هر
UI نیست)؛ سمت `layouts/app.blade.php` (یا هر لایوت دیگه‌ای که این
پیام‌ها رو گوش می‌ده) یک `else if` جدید توی listener اضافه کن که همون
اثر واقعی رو **بدون ذخیره** روی DOM شبیه‌سازی کنه؛ همیشه به بلوک
`iframe.addEventListener('load', ...)` هم اضافه‌ش کن تا با ناوبری داخل
آیفریم گم نشه. استثنای مجاز: اجرای زنده‌ی چیزی که با تکرار مکرر (هر
keystroke) اثر جانبی جمع‌شونده/غیرقابل‌برگشت داره (مثل اسکریپت دلخواه یا
تزریق HTML خام) — این‌ها عمداً از پیش‌نمایش زنده مستثنا می‌مونن، با ذکر
دلیل.

## تاریخچه‌ی فیچرها و باگ‌ها

⚠️ **تاریخچه‌ی کامل در `CHANGELOG-ARCHIVE.md` (ریشه پروژه) است و خودکار لود نمی‌شود.**
فقط با `grep` روی عنوان (مثلاً `grep -n "سربرگ ‹ نوار بالا" CHANGELOG-ARCHIVE.md`) یا خواندن صریح بخوانش.
فهرست عناوین قدیمی، Roadmap (آیتم‌های 1 تا 5g)، وضعیت‌های سشن‌های قبلی، و جزئیات BUG-06 تا BUG-11
همه در انتهای همان فایل زیر عنوان «[منتقل‌شده]» هستند.

## درس‌های کلیدی (خلاصه‌ی بخش‌های منتقل‌شده)
- **`:style` و `style` جدا روی یک المان Alpine نذار**؛ همه را در یک `:style` ادغام کن (Alpine کل cssText را جایگزین می‌کند).
- **`x-show` کنار `:style`/`:class` جدا بعد از `undo()`/`redo()` stale می‌ماند**؛ شرط را داخل همان `:style` ببر (BUG-11).
- **`.pb-input` ارتفاع global ‏25px دارد**: هر `<textarea>` باید `min-height` صریح inline داشته باشد وگرنه `rows` بی‌اثر است.
- **`:placeholder` حتی با `:value` خالی عدد نشان می‌دهد**؛ اگر کاربر می‌گوید «عدد دیده می‌شود»، اول placeholder را چک کن.
- **کلاس CSS مشترک را قبل از تغییر رنگ/اندازه audit کن** (`.pb-state-tabs`، `.pb-btn-group`، `.pb-link-btn` در ده‌ها جا استفاده می‌شوند).
- **داده‌ی قدیمی ذخیره‌شده با تغییر `default` عوض نمی‌شود**؛ در نمایش/`isXxx()` هر دو را مدیریت کن.
- **رندر PHP و JS جدا پیاده‌سازی شده‌اند** (`_render_functions.blade.php` در برابر `pagebuilder.js`)؛ تغییر یکی بدون دیگری باگ ویرایشگر-در-برابر-سایت می‌سازد.
- **باگ بصری قابل بازتولید نیست؟** رنگ/شکل دقیق را بپرس؛ دنبال کلاس‌های transient DOM خام هم بگرد.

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

## کارهای باقی‌مانده (آینده)

- [x] Footer Builder پیاده‌سازی شد — `/admin/footer-builder` در ادمین sidebar
- [x] Post Builder پیاده‌سازی شد — دکمه «ویرایش با آرت‌منتور» در ویرایش نوشته و صفحه
- [ ] صفحه cart و checkout بررسی شوند
- [ ] صفحات account (dashboard, profile, orders) بررسی شوند
- [ ] home.blade.php داینامیک شود (محصولات و مقالات از DB)
- [ ] admin panel UI برای مدیریت منو
- [ ] تنظیمات شبکه‌های اجتماعی فوتر در admin: `footer_telegram`, `footer_instagram`, `footer_linkedin`, `footer_aparat`, `footer_youtube`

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
| BUG-05 | `07989a2` | `.pb-container-wrapper.pb-depth-n{margin:4px}` با `align-items:stretch` تداخل داشت و فاصله بالا/پایین کانتینرهای تودرتو با کانتینر مادر رو نامتقارن می‌کرد (۱۵px بالا / ۷px پایین به‌جای ۱۱px/۱۱px) — قانون حذف شد |
| BUG-06 | `f187319` | کانتینرهای Grid روی سایت منتشرشده اصلاً رندر Grid نمی‌شدن (`display:contents` به‌جای `display:grid` در `_render_functions.blade.php`) — کاملاً رفع شد، جزئیات پایین |
| BUG-07 | `f187319` | سوییچ به Grid از دراپ‌داون «چیدمان کانتینر»، `gridCols` رو مقداردهی نمی‌کرد → accordion «موارد» کامل محو می‌شد، و بعد از فعال شدن هم دراپ‌داون به یک badge غیرقابل‌تغییر تبدیل می‌شد (راه برگشتی به Flex نبود) — کاملاً رفع شد |
| BUG-08 | `f187319` | لایه‌ی «روکش پس‌زمینه» (overlay) توی خودِ ویرایشگر واقعاً position:absolute نداشت (تداخل کلاسیک `:style`+`style` مثل BUG قبلی‌های مشابه) — کاملاً رفع شد |
| BUG-09 | `a80c181` | `.pb-drop-active`/`.pb-ghost`/`.pb-chosen`/`.pb-dragging` گاهی بعد از drop+Undo می‌موندن — رفع درست بود ولی **این ریشه‌ی واقعی گزارش کاربر نبود** (ریشه‌ی واقعی = BUG-11) |
| BUG-11 | `6e0d105` | ریشه‌ی واقعیِ «کانتینر رنگ می‌گیره»: `x-show` جدا روی لایه‌ی overlay بعد از `undo()`/`redo()` stale می‌موند و لایه رو حتی با `enabled:false` نشون می‌داد — با ادغام تو `:style` واحد کاملاً رفع شد |

### باگ‌های باز (Arta Builder)
- [ ] BUG-03b: Shape divider deselect — نیاز به live repro برای تأیید اینکه هنوز
      باگ هست یا نه
- [ ] BUG-10: کلاس `pb-empty-self` (outline خط‌چین کانتینر خالی) گاهی بعد از
      `undo()` با `children.length === 0` واقعی sync نیست — پیدا شد ضمن audit
      BUG-09/11، هنوز جدا رفع نشده (فقط outline، نه پرشدگی رنگ)؛ به احتمال
      زیاد همون خانواده‌ی ریشه‌ایِ BUG-11 (یک `x-show`/`:class` جدا که بعد از
      `undo()` reactivity گم می‌کنه) — راه‌حلش هم احتمالاً همون الگو: ادغام
      شرط داخل یک `:style`/`:class` واحدِ از قبل تأییدشده به‌جای نگه‌داشتن
      یک binding جداگانه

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
- **هیچ‌وقت `:style` و `style` جدا رو با هم روی یک المان نذار.** Alpine روی
  `:style` رشته‌ای، کل `style.cssText` المان رو با مقدار جدید جایگزین می‌کنه
  (نه merge) — یعنی هر چی توی `style=""` ثابت نوشته بودی (padding، border،
  border-radius، ...) پاک می‌شه و اصلاً اعمال نمی‌شه. همه‌چیز (بخش‌های ثابت +
  پویا) رو تو یک template-literal `:style` واحد بنویس. (پیدا و رفع شد در
  گرید شکل‌های جدا کننده، 2026-08-20)
