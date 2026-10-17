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
- **Production (الفانتا شاپ):** cPanel/WHM روی Ubuntu 22.04، `ea-php83` (PHP-FPM) + MariaDB، کد در
  `/home/elephantashop/Arta-CMS` و `public_html` میان‌بُر به `public`؛ آپدیت از «به‌روزرسانی سیستم»، نصب
  تازه بدون SSH با cron یک‌باره (`docs/cpanel-deploy.sh` + `docs/UPDATER.md` ۸)

### ممنوعات مطلق
- React، Vue، Livewire، Inertia
- CDN برای فونت یا آیکون (همه self-hosted / از npm)

## قوانین کاری اجباری
- ⚠️ **`RULES.md` (ریشه پروژه) = مرجع اصلی قوانین ثابت UI/معماری/کدنویسی**
  (تک‌خطی، تراز، ثابت بودن ارتفاع دکمه‌ها، هرگز حدس نزن، `??` نه `?:`، پیش‌نمایش
  زنده اجباری، و غیره). قبل از هر تغییر UI یا تصمیم معماری، اگه هنوز نخوندیش
  توی همین session، اول بخونش — کاربر نباید این قوانین رو دوباره توضیح بده.
- **نقشه‌ی مستندات** (فقط `CLAUDE.md` خودکار لود می‌شه؛ بقیه رو وقتی لازمه بخون/grep کن):
  `RULES.md` = قوانین ثابت؛ `docs/ARCHITECTURE.md` = layoutها، فایل‌های کلیدی، CSS
  fixها، نکات فنی کامل، جدول BUGها؛ `docs/bootstrap-customizer-map.md` = فایل‌های
  قالب/کاستومایزر؛ `CHANGELOG-ARCHIVE.md` = روایت کامل هر فیچر/باگ (فقط grep). `docs/UPDATER.md` = نسخه‌گذاری/انتشار/آپدیت سایت مشتری.
  `docs/CUSTOMIZER-AUDIT-PROMPT.md` = روش کامل audit هر بخش کاستومایزر + فهرست کارهای باقی‌مانده (کاربر فقط «بخش هدف» را می‌گوید).
- **کار تیمی:** چند نفر با Claude Code روی این ریپو کار می‌کنن — اول `git pull`؛
  مستندسازی در همون commit فیچر (قاعده: `RULES.md` ۶). ورودی جدید در `CLAUDE.md`
  فقط یک خط؛ جزئیات هرگز اینجا.
- بعد از هر تغییر JS: `npm run build`
- بعد از هر تغییر Blade: `php artisan view:clear`
- روش کار: audit اول (read-only) قبل از هر تغییر → اگه وسط کار باگ واقعی دیدی رفعش کن
  (نه فقط گزارش)، در commit جدا از کار اصلی، با گزارش دقیق «چی بود/چی رفع شد» →
  hard limit خط دیف → out-of-scope صریح در هر prompt
- هر commit باید verify بشه با `git show --stat`؛ کار commit‌نشده = کار انجام‌نشده
- ⚠️ **هر عملیات روی گیت/تاریخچه/اتوماسیون مخزن — `commit`، `push`، `merge`،
  ساخت/تغییر hook یا `.claude/settings.json`، و مشابه — فقط با دستور صریح کاربر در
  همون لحظه، بعد از اینکه توضیح کامل رو خونده و تصمیم گرفته.** تغییرات/فیکس‌ها رو
  به‌صورت commitهای منطقی جدا (جداسازی جدا از هر باگ‌فیکس) آماده نگه دار، توضیح بده
  چی آماده‌ست و چرا، و فقط اجرا (commit/push/merge/فعال‌کردن hook) کن وقتی کاربر
  صریحاً گفته — نه خودکار، نه با فرض رضایت قبلی.

## UI / رنگ‌بندی
- accent اصلی: `#1967d2`
- outline: depth-0 (کانتینر مادر) = آبی `2px solid #3b82f6`
- outline: depth-n (داخلی) = `1px dashed #e0004f`
- outline: widget = `1px dashed #6e6e6e`
- UI کاملاً RTL، فونت Vazirmatn همه‌جا

### ⚠️ سه قانون دائمی UI — متن کامل و الگوی کد در `RULES.md`
- **قانون تک‌خطی** (`RULES.md` ۲.۱): هر فیلد تنظیمات = یک خط؛ لیبل راست،
  کنترل در امتداد همون خط چپ. هرگز لیبل بالا/کنترل پایین. فیلد ریسپانسیو ⇒
  `getResponsiveField`/`setResponsiveField`، نه `x-model` ساده.
- **ثابت بودن ارتفاع دکمه‌ها/کاشی‌ها** (`RULES.md` ۲.۲): متن بلند ⇒ ellipsis
  روی span متن + `title` کامل روی دکمه؛ هرگز دو خط. فقط با اعلام صریح کاربر
  قابل نقض.
- **پیش‌نمایش زنده‌ی اجباری** (`RULES.md` ۴.۱): هر فیلد با اثر واقعی روی سایت
  همون لحظه به `postMessage` وصل بشه (+ بلوک `iframe` load). استثنا فقط
  اسکریپت/HTML خام، با ذکر دلیل.

## تاریخچه‌ی فیچرها و باگ‌ها

روایت کامل هر فیچر/باگ در `CHANGELOG-ARCHIVE.md` است (خودکار لود نمی‌شه —
با `grep` روی عنوان پیداش کن). اینجا فقط **۸ عنوان آخر** نگه داشته می‌شه؛
بقیه‌ی عناوین (از جدید به قدیم) در `CHANGELOG-ARCHIVE.md` زیر «## فهرست
عناوین قدیمی (منتقل‌شده از CLAUDE.md)». قاعده‌ی اضافه/جابه‌جا کردن: `RULES.md` ۶.

- بوت‌استرپ کاستومایزر ‹ «پروژه‌ها ‹ استایل دهی آرشیو» — audit دوم (جداسازی از قبل کامل)؛ 🐛 هیچ‌کدوم از ۱۲ کاشی GSE `title` نداشتن و «آیکون ادامه مطلب» واقعاً ellipsis می‌خورد (همون کلاس باگ «وبلاگ ‹ استایل دهی به آرشیو») ⇒ title به هر ۱۲ کاشی اضافه شد؛ تأیید شد سلکتورهای GSE بعد از بازنویسی `projects/index.blade.php` (جلسه‌ی «تنظیمات بایگانی» همین روز) هنوز درست کار می‌کنن، صفر Honest Gap — ۲۰۲۶-۱۰-۱۷
- بوت‌استرپ کاستومایزر ‹ «پروژه‌ها ‹ تنظیمات بایگانی» — audit دوم (جداسازی از قبل کامل)؛ 🐛 ۸ فیلد متنی بدون `maxlength` ⇒ کل «انتشار» ۴۲۲ می‌کرد؛ 🐛 عنوان/ادامه‌مطلب/breadcrumb تک‌کلمه‌ی بلند اسکرول افقی می‌ساخت؛ 🐛 `data-full` برای همه رندر می‌شد + پیش‌نمایش گزیده ۳ حرف کوتاه‌تر (هر دو همون کلاس باگ وبلاگ)؛ (تصمیم کاربر) «نوع عنوان» ۶/۶ گزینه + «الگو» ۱۵کاشی + پیش‌نمایش عنوان/توضیحات همه واقعی شدن (پاریتی کامل با وبلاگ)؛ taxonomy دسته‌بندی/برچسب پروژه‌ها (فیچر جدا و بزرگ‌تر) queue شد — ۲۰۲۶-۱۰-۱۷
- بوت‌استرپ کاستومایزر ‹ «وبلاگ ‹ صفحه جستجو» — audit دوم (جداسازی از قبل کامل)؛ 🐛 «پیشوند عنوان»/«پست تایپ‌ها» بدون `maxlength` سمت کلاینت ⇒ کل «انتشار» را ۴۲۲ می‌کرد ⇒ `maxlength="200"`/`"500"`؛ 🐛 «پیشوند عنوان» تک‌کلمه‌ی بلند (یا `?q=` بلند در URL) بدون `word-break` اسکرول افقی می‌ساخت ⇒ `overflow-wrap`/`word-break` روی h1 و باکس «نتیجه‌ای یافت نشد»؛ (تصمیم کاربر) گزینه‌ی «ترتیب منو» در «مرتب با» (عیناً با «~ پیش‌فرض ~» یکسان بود) کامل حذف شد — ۲۰۲۶-۱۰-۱۷
- بوت‌استرپ کاستومایزر ‹ «وبلاگ ‹ طرح‌ها برای هر نوشته» — جداسازی کامل RULES.md ۴.۱۰ (الگوی «پروژه‌ها ‹ طرح‌ها برای هر نوشته»)؛ PHP/رندر نیازی به تغییر نداشت (از قبل عمومی)؛ 🐛 لینک «دسته‌بندی» در متای عنوان دو `class` attribute جدا داشت ⇒ مرورگر فقط اولی را می‌خواند، کلاس‌های بج بوت‌استرپ گم می‌شدن ⇒ ادغام در یک `class`؛ کامنت «نقشه» کهنه (۲۰ کاشی/۱۰ گروه مرتبط، در حالی که از ۲۰۲۶-۱۰-۱۵ «شکل عنوان ۱/۲» حذف شده و واقعی ۱۸/۸ است) اصلاح شد — ۲۰۲۶-۱۰-۱۷
- بوت‌استرپ کاستومایزر ‹ «وبلاگ ‹ تنظیمات برای هر نوشته» — audit دوم (جداسازی از قبل کامل)؛ 🐛 «عنوان نوشته های مرتبط» بدون `maxlength` سمت کلاینت ⇒ تایپ >۲۰۰ کاراکتر کل «انتشار» را ۴۲۲ می‌کرد ⇒ `maxlength="200"`؛ کامنت «نقشه» کهنه (می‌گفت عنوان/بلوک متا پست هنوز Honest Gap‌اند، در حالی که از ۲۰۲۶-۱۰-۱۰ پیاده‌سازی شده بودن) اصلاح شد؛ 🔍 Honest Gap واقعی جدید: چک‌باکس «منبع» صفر اثر روی سایت دارد (گزارش، منتظر تصمیم کاربر) — ۲۰۲۶-۱۰-۱۷
- رفع باگ ‹ «Alpine.js از CDN، نه self-hosted» — `frontend/layouts/app.blade.php` روی همه‌ی صفحاتی که زنجیره‌ی `frontend.layouts.app` رو extend می‌کنن (وبلاگ، پروژه‌ها، فروشگاه، اکانت/تسویه‌حساب، ۴۰۴، صفحات ArtMentor) `cdn.jsdelivr.net` لود می‌کرد که در محیط بدون اینترنت آزاد fail می‌شد؛ تحقیق نشون داد ۴ ویوی واقعی ماژول Shop (آدرس/تسویه‌حساب) واقعاً x-data دارن و فقط با تم‌های default-shop/demo-theme (بدون override) مستقیم رندر می‌شن ⇒ حذف ساده رگرسیون می‌ساخت؛ رفع: Alpine به `resources/js/frontend.js` (self-hosted از npm، مثل بسته‌ی ادمین) اضافه شد، خط CDN حذف شد — ۲۰۲۶-۱۰-۱۷
- بوت‌استرپ کاستومایزر ‹ «وبلاگ ‹ استایل دهی به آرشیو» — audit دوم (جداسازی از قبل کامل)؛ 🐛 کاشی «آیکون ادامه مطلب» تنها کاشی‌ایه که واقعاً ellipsis می‌خوره (اندازه‌گیری واقعی: ۹۰px > ۷۳px) و بدون title بود ⇒ title به هر ۱۴ کاشی اضافه شد — ۲۰۲۶-۱۰-۱۷
- بوت‌استرپ کاستومایزر ‹ «وبلاگ ‹ تنظیمات بایگانی» — audit دوم (جداسازی از قبل کامل)؛ 🐛 باکس خالی/بیرون از بازه‌ی «تعداد پست‌ها»/«چکیده» کل «انتشار» رو ۴۲۲ می‌کرد (+ همین باگ در ۱۰ کلید دیگه‌ی کاستومایزر، با fuzz)؛ 🐛 پیش‌نمایش «گزیده با حروف» ۳ حرف کوتاه‌تر از سایت؛ 🐛 پاسخ دیرِ پیش‌نمایش «محتوای برگه»؛ «تصویر دلخواه» وبلاگ و فروشگاه آپلود واقعی؛ (تصمیم کاربر) «نوع عنوان» جای نوار سراسری، ۱۵ «الگو» + «اندازه تصویر» + «ارتفاع تصاویر دوتایی» + «توضیحات بعدی» واقعی، متن کامل چکیده فقط برای مدیر، پیش‌نمایش «تعداد پست‌ها» با بارگذاری آیفریم، ✕ حذف آیکون — ۲۰۲۶-۱۰-۱۷
## درس‌های کلیدی (خلاصه‌ی بخش‌های منتقل‌شده)
- **`:style` و `style` جدا روی یک المان Alpine نذار**؛ همه را در یک `:style` ادغام کن (Alpine کل cssText را جایگزین می‌کند).
- **`x-show` کنار `:style`/`:class` جدا بعد از `undo()`/`redo()` stale می‌ماند**؛ شرط را داخل همان `:style` ببر (BUG-11).
- **`.pb-input` ارتفاع global ‏25px دارد**: هر `<textarea>` باید `min-height` صریح inline داشته باشد وگرنه `rows` بی‌اثر است.
- **`:placeholder` حتی با `:value` خالی عدد نشان می‌دهد**؛ اگر کاربر می‌گوید «عدد دیده می‌شود»، اول placeholder را چک کن.
- **کلاس CSS مشترک را قبل از تغییر رنگ/اندازه audit کن** (`.pb-state-tabs`، `.pb-btn-group`، `.pb-link-btn` در ده‌ها جا استفاده می‌شوند).
- **داده‌ی قدیمی ذخیره‌شده با تغییر `default` عوض نمی‌شود**؛ در نمایش/`isXxx()` هر دو را مدیریت کن.
- **رندر PHP و JS جدا پیاده‌سازی شده‌اند** (`_render_functions.blade.php` در برابر `pagebuilder.js`)؛ تغییر یکی بدون دیگری باگ ویرایشگر-در-برابر-سایت می‌سازد.
- **باگ بصری قابل بازتولید نیست؟** رنگ/شکل دقیق را بپرس؛ دنبال کلاس‌های transient DOM خام هم بگرد.

## قوانین حیاتی معماری — جزئیات کامل در `docs/ARCHITECTURE.md`
⚠️ قبل از دست زدن به layout، ویوهای فروشگاه/حساب، route ماژول‌ها یا CSS
تم، `docs/ARCHITECTURE.md` رو بخون (زنجیره‌ی layoutها، جدول فایل‌های کلیدی،
CSS fixهای تأییدشده، نکات فنی کامل).
- **تم فعال = `bootstrap-classic`** و ویوهاش override دارن: قبل از ادیت هر
  `shop::front.*` چک کن `resources/themes/bootstrap-classic/views/vendor/shop/front/...`
  وجود داره یا نه — اگه داره، ادیت نسخه‌ی ماژول هیچ اثری نداره.
- **مستر layout واقعی** `resources/themes/bootstrap-classic/views/layouts/app.blade.php`
  است، نه `resources/views/layouts/app.blade.php`. برای اثر مستقل از تم ⇒
  middleware (نمونه: `app/Http/Middleware/InjectAdminToolbar.php`).
- **هرگز** `<div class="site__body">` داخل `@section('content'|'page-content')`
  نذار؛ `frontend/layouts/theme.blade.php` فقط `@extends`؛ بعد از `_footer.blade.php` هیچ‌چیز.
- Route `shop.category` وجود نداره ⇒ `route('shop.index', ['category'=>$slug])`.
- `loadRoutesFrom` گروه `web` رو اضافه نمی‌کنه ⇒ داخل `Route::middleware('web')->group(...)` بپیچ.
- تصویر محصول: `Storage::disk('public')->url($product->image)`؛ تصویر پست:
  `asset('storage/'.$post->featured_image)`؛ asset تم: `theme_asset()`.

---

> وضعیت‌های سشن 2026-08-09/08-10 (Post Builder، Container Elementor-parity) → `CHANGELOG-ARCHIVE.md` زیر «[منتقل‌شده ۲۰۲۶-۱۰-۰۹] وضعیت‌های پروژه 2026-08-09 و 2026-08-10».

## کارهای باقی‌مانده (آینده)

- [x] Footer Builder پیاده‌سازی شد — `/admin/footer-builder` در ادمین sidebar
- [x] Post Builder پیاده‌سازی شد — دکمه «ویرایش با آرت‌منتور» در ویرایش نوشته و صفحه
- [ ] صفحه cart و checkout بررسی شوند
- [ ] صفحات account (dashboard, profile, orders) بررسی شوند
- [ ] home.blade.php داینامیک شود (محصولات و مقالات از DB)
- [ ] admin panel UI برای مدیریت منو
- [ ] تنظیمات شبکه‌های اجتماعی فوتر در admin: `footer_telegram`, `footer_instagram`, `footer_linkedin`, `footer_aparat`, `footer_youtube`
- [x] نوار ادمین سراسریِ فرانت‌اند ساخته شد — ۲۰۲۶-۱۰-۰۴

## Roadmap بعدی (Arta Builder — فیچرهای UI)

> روایت کامل آیتم‌های 1 تا 5g (همه انجام‌شده) → `CHANGELOG-ARCHIVE.md` زیر «[منتقل‌شده ۲۰۲۶-۱۰-۰۹] Roadmap بعدی Arta Builder».
> باز: Box Shadow عمداً دست‌نخورده (درخواست کاربر)؛ «Widget Style Tab» عمومی هنوز شروع نشده.

## باگ‌های باز (اولویت بالا)

1. **data-driven widgets در canvas placeholder نشان می‌دهند** — ویجت‌های post grid /
   post list / product categories در canvas builder به‌جای دیتای واقعی، placeholder
   نشان می‌دهند. Root cause: server-side data در canvas render pipeline inject
   نمی‌شود. audit prompt آماده است؛ fix هنوز اعمال نشده.
2. **آپلود تصویر: CORS بین `localhost:8000` و `127.0.0.1:8000`** — راه‌حل: همیشه
   `127.0.0.1:8000` استفاده شود (طبق قانون بالا در بخش Stack) یا `storage:link`
   بررسی شود.
3. **`public/themes/bootstrap-classic/vendor/` فاقد jQuery و بقیه‌ی پلاگین‌های
   jQuery-محور تم است** — پیدا شد حین ساخت ابزارک «جستجوی محصول» (۲۰۲۶-۱۰-۱۱).
   این پوشه فقط `bootstrap/` داره؛ `jquery/`، `owl-carousel/`، `nouislider/`،
   `photoswipe/`، `select2/` (که `resources/views/frontend/partials/_footer.blade.php`
   لودشون می‌کنه) فقط توی `public/themes/default-shop/vendor/` موجودن، نه
   `bootstrap-classic` (تم فعال). نتیجه: کنسول مرورگر روی **همه‌ی** صفحات سایت
   خطای «$ is not defined» می‌ده و تقریباً هیچ اسکریپت jQuery-محور تم (owl
   carousel، nouislider، photoswipe گالری، select2، `js/main.js`) کار نمی‌کنه.
   رفع نشد چون حجم فیکس (کپی/پابلیش چندین پوشه‌ی vendor باینری) فراتر از حد
   مجاز دیف یک prompt بود (RULES.md ۶) — نیاز به یک prompt مستقل داره.

4. **ذخیره‌ی صفحه‌ی آرت‌منتور با کانتینرِ عرض غیرعددی (`"auto"`) ⇒ خطای ۵۰۰ روی PHP 8.3** —
   `PageBuilderController::normalizeWidths()` مقدار رشته‌ای را به `array_sum` می‌دهد. پاورقی الفانتا همین
   داده را داشت (با عرض px در ویرایشگر دور زده شد، کد رفع نشده) — ۲۰۲۶-۱۰-۱۳
5. **کاروسل `products-pro` کارت‌های کناری را ۱۲۰px بیرون از کادر نشان می‌دهد** (`$shadowBleedBuffer` در
   `_render_functions.blade.php`)؛ دورزدن فعلی: «سرریز: مخفی» روی کانتینر بخش — ۲۰۲۶-۱۰-۱۳

## باگ‌های باز (اولویت متوسط)

- **(در مرحله‌ی «منوها»ی کاستومایزر رفع شود — تصمیم کاربر ۲۰۲۶-۱۰-۱۶)** navbar پیش‌فرض سربرگ فقط دو سطح منو رندر
  می‌کند (سطح سوم فقط در المان «منو»ی نوارها)؛ و سطح سوم المان «منو» در ناحیه‌ی چپ نوار از لبه‌ی صفحه بیرون می‌زند
  (جزئیات: `CHANGELOG-ARCHIVE.md` زیر «سربرگ (تنظیمات بیشتر)» — audit دوم) — ۲۰۲۶-۱۰-۱۶
- **`lang/fa/validation.php` وجود ندارد** ⇒ همه‌ی خطاهای اعتبارسنجی فرم‌ها انگلیسی‌اند (فقط پیام قیمت
  متغیر فارسی شده) — ۲۰۲۶-۱۰-۱۳
- **`Jodit is not defined`** در کنسول صفحه‌ی ویرایش محصول ادمین — ۲۰۲۶-۱۰-۱۳
- **`ProductService::syncVariations()` با هر ذخیره همه‌ی متغیرها را حذف و از نو می‌سازد** ⇒ id متغیرها
  عوض می‌شود (ریسک برای سبد/سفارشی که به `variation_id` ارجاع دارد) — ۲۰۲۶-۱۰-۱۳

- **TouchVitrine Phase 01 scope creep**: صفحه `/products` عمومی و visibility toggle
  خارج از scope ماژول ساخته شده‌اند، نیاز به review قبل از deploy.

### ✅ رفع شد (۲۰۲۶-۱۰-۰۹): تداخل `products`/`product_categories` ریشه با ماژول Shop
دو جدول ریشه‌ی قدیمی (`App\Models\Product`/`ProductCategory`) با جدول هم‌نامِ ماژول Shop تداخل
داشتن — `php artisan migrate` روی DB تازه fail می‌شد، نصب ماژول Shop هم fail می‌شد،
`PageSeeder` هم بدون نصب ArtMentor fail می‌شد. جدول‌های ریشه به `legacy_products`/
`legacy_product_categories` تغییر نام گرفتن (فقط نام، صفر تغییر رفتار/دیتا)؛ migration گم‌شده‌ی
`views_count` به `modules/Shop/Database/Migrations/` منتقل شد؛ `PageSeeder` با `Schema::hasColumn`
محافظت شد. جزئیات کامل: `CHANGELOG-ARCHIVE.md` زیر «پاورقی ‹ ابزارک‌ها — جداسازی کامل» (۲۰۲۶-۱۰-۰۹).
⚠️ باقی‌مانده (رفع نشد، خارج از scope): `App\Models\Product::scopeActive()`/`Front\ShopController`
(ریشه، نه ماژول) به ستون‌های `status`/`title` ارجاع می‌دن که در `legacy_products` وجود ندارن — این
کنترلر از قبل هم مرده بود (route واقعی `/shop` وقتی ماژول Shop فعاله همیشه کنترلر ماژول رو برمی‌گردونه،
تأیید شد با `route:list`)، پس این mismatch صرفاً در کد مرده‌ی قبلی باقی می‌مونه، نه یک رگرسیون جدید.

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
> جدول باگ‌های حل‌شده‌ی BUG-01 تا BUG-11 (با commit) → `docs/ARCHITECTURE.md`.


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

> جزئیات کامل BUG-11 و فیچر «جستجو در پنل تب المان‌ها» → `CHANGELOG-ARCHIVE.md` زیر «[منتقل‌شده ۲۰۲۶-۱۰-۰۹] جزئیات BUG-11 + فیچر جستجو».

### نکات فنی Alpine.js (باگ‌های تکراری) → `modules/ArtMentor/CLAUDE.md`
فقط مربوط به آرت‌منتوره؛ Claude Code خودکار وقتی روی فایل‌های `modules/ArtMentor/` کار کنه می‌خوندش (۲۰۲۶-۱۰-۱۶).
