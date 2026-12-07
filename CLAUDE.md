# My CMS — Custom Content Management System

## معرفی پروژه
Arta Builder یک page builder بصری برای ArtaCMS است — CMS اختصاصی Laravel ساخته‌شده توسط
Arta Rasaneh (تهران). هدف: فروش در ThemeForest.

## ⚠️ این ریپو = محصول. سایت‌ها جای دیگرند (از ۲۰۲۶-۱۲-۰۶)
این ریپو فقط **ArtaCMS و ماژول‌هایش** است. هر سایت مشتری یک ریپوی مستقل دارد که
این ریپو را به‌عنوان remote `core` دارد. نقشه‌ی کامل: **`../PROJECTS.md`**.

| پروژه | پوشه | پورت لوکال | چیست |
|---|---|---|---|
| **ArtaCMS** (همین) | `../Arta-CMS` | ۸۰۰۰ | محصول/هسته + ماژول‌ها |
| **ArtMentor** | `../artmentor` | — | ماژول پیج‌بیلدر، subtree از `modules/ArtMentor` |
| artarasaneh.com | `../artarasaneh-com` | ۸۰۰۲ | سایت آژانس آرتا رسانه |
| marziehraziei.ir | `../marziehraziei-ir` | ۸۰۰۱ | استودیو Orange Squre |
| buy-sell.shop | `../buysell-cms` | ۸۰۰۳ | بازارگاه محصولات دیجیتال |
| elephantashop.com | `../elephantashop-com` | ۸۰۰۴ | فروشگاه آلبوم الفانتا شاپ |
| sitesazplus.ir | `../sitesazplus` | ۸۱۰۰ | Control Plane سایت‌ساز (اپ مستقل، نه fork) |

**قاعده:** کار محتوا/قالب/سئو/دیپلویِ یک سایت در ریپوی خودش انجام می‌شود، نه اینجا.
فیچر یا باگ‌فیکسی که به همه‌ی سایت‌ها نفع می‌رساند اینجا نوشته می‌شود و سایت‌ها با
`git fetch core && git merge core/main` می‌گیرندش. ⚠️ هر `git push` اینجا روی هر شش
پروژه اثر می‌گذارد.

محصولات مرتبط (بیرون از این خانواده):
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
- **Dev:** `php artisan serve` روی `127.0.0.1:8000` — فقط برای یکدستی با `playwright.config.mjs`/e2eها/این مستندات؛
  از ۲۰۲۶-۱۰-۱۸ دیگر صرفاً قرارداد است، نه الزام CORS (رفع شد، پایین‌تر)
- **Production (هدف نصب معمولِ مشتری):** cPanel/WHM روی Ubuntu 22.04، `ea-php83` (PHP-FPM) +
  MariaDB، کد در `/home/<user>/Arta-CMS` و `public_html` میان‌بُر به `public`؛ آپدیت از
  «به‌روزرسانی سیستم»، نصب تازه بدون SSH با cron یک‌باره (`docs/cpanel-deploy.sh` +
  `docs/UPDATER.md` ۸).
  ⚠️ قواعد و دام‌های **یک هاست مشخص** در ریپوی همان سایت است، نه اینجا — مثال کامل‌ترش:
  `../elephantashop-com/CLAUDE.md` (نقشه‌ی split مسیرها، دسترسی ۷۵۵ پوشه‌ها، بلوک `.htaccess`،
  سیستم «پکیج قالب» که روت‌ها را سایه می‌اندازد).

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

- ماژول آموزش ‹ ورود داده از Rocket LMS و ووکامرس (`academy:import-rocket`، `academy:import-woocommerce`): دوره‌ها، کاربران (هش وردپرسی پیچیده، حساب هم‌ایمیل فقط جاهای خالیش پر می‌شود، کنارگذاشته‌ها بدون هش رمز در `academy_legacy_records`)، سفارش‌های تاریخی بی‌صدا، یک ثبت‌نام برای هر کاربر و دوره از همه‌ی منبع‌ها، پیشرفت فقط از جلسه‌ی منتشرشده، گواهی با کد چاپی قدیم؛ تکرارپذیر، `--dry-run` و خروجی فقط-شمارش. دنباله: وبلاگ با نامک عین و ذکر منبع (`--source-credits`)، ویرایش سایت تازه در اجرای دوباره دست نمی‌خورد. دنباله: `academy:legacy-restore` حساب کنارگذاشته را با سفارش، فروش و گواهیِ «منتظر صاحب» (`no_owner`) برمی‌گرداند. ۴۵ تست، Pest ۱۴۵۷ سبز — ۲۰۲۶-۱۲-۰۷
- 🐛 زرین‌پال یک‌دهم قیمت را می‌گرفت: عدد تومانی فروشگاه با `currency: IRR` می‌رفت (زرین‌پال پیش‌فرض روشن است). حالا `initiate()` و `verify()` ریال را از `Currency::toRials()` می‌سازند و واحد ناشناخته بی‌تماس با درگاه رد می‌شود. آیدی‌پی همین ایراد را دارد و به تصمیم کاربر دست‌نخورده ماند (پیش‌فرض خاموش). آدرس API سنجیده نشد ⇒ پیش از روشن‌کردن، خرید sandbox. ۴ تست — ۲۰۲۶-۱۲-۰۷
- 🐛 حساب غیرفعال هنوز وارد می‌شد: هیچ مسیری `is_active` را نمی‌سنجید. `LoginRequest` حالا `attemptWhen()` با `User::isActive()` است (پیام «غیرفعال» فقط بعد از رمز درست؛ رمز غلط همان پیام عمومی) و میدل‌ور `EnsureUserIsActive` روی کل گروه web نشست باز و کوکی remember حساب غیرفعال‌شده را می‌بندد (JSON ⇐ 401). ⚠️ هر ردیف `is_active = 0` امروز بعد از آپدیت بیرون می‌رود (بای‌سل آن را از وضعیت مشتری Botble ساخته). دنباله (🐛 فرم ادمین نمی‌توانست غیرفعال کند): چک‌باکس تیک‌نخورده چیزی نمی‌فرستد و `boolean('is_active', true)` آن را «فعال» می‌خواند ⇒ فیلد پنهان `0` در فرم ایجاد/ویرایش، نبودِ فیلد وضعیت فعلی را نگه می‌دارد، و غیرفعال‌کردن خود یا super-admin رد می‌شود (همان دو استثنای حذف). ۱۳ تست — ۲۰۲۶-۱۲-۰۷
- ماژول «پرداخت با بله» (`bale-pay`) از بای‌سل به هسته آمد تا ساینس‌چین هم داشته باشدش: پرداخت با کیف پول بله از راه بازو (`sendInvoice` ⇐ `pre_checkout_query` ⇐ `successful_payment` در وب‌هوک)، بدون قرارداد PSP، و قلاب `PaymentService::extend()` که درگاه ماژولی را بدون ویرایش فروشگاه ثبت می‌کند. کد عیناً همان کامیت‌های `3218a9d` و `d460f05` بای‌سل است تا ادغام بعدی هسته آن‌جا فقط «نسخه‌ی هسته را بردار» باشد. دنباله (🐛 تومان/ریال): واحد مبلغ فروشگاه یک منبع دارد، `shop.currency` با پیش‌فرض `IRT` (عددها تومان بودند ولی `IRR` اعلام می‌شد) و `Shop\Support\Currency`؛ بله ریالش را از آن می‌سازد نه با ضریب ثابت ۱۰، و با واحد ناشناخته پرداخت را شروع نمی‌کند. دنباله (🐛 سفارش ساخته نمی‌شد): وب‌هوک بله پرداخت را «تکمیل» می‌کرد ولی `PaymentSucceeded` نمی‌فرستاد ⇒ خرید از سبد نه سفارش می‌ساخت، نه ایمیل، نه دسترسی دوره (بای‌سل هم دارد؛ fixture تستش سفارش را از قبل می‌ساخت). حالا رویداد را می‌فرستد، تأیید تکراری سفارش دوم نمی‌سازد و سبدِ تبدیل‌شده خالی می‌شود. دنباله (🐛 برچسب «ریال»): ایمیل سفارش و پرداخت، فاکتور PDF و صفحه‌های سفارش پنل کنار مبلغ تومانی «ریال» می‌نوشتند ⇒ همه `Currency::label()`. دنباله: دستور `bale-pay:webhook` وب‌هوک را ثبت/بررسی/حذف می‌کند (فقط HTTPS روی ۴۴۳/۸۸، بی‌راز رد، توکن هرگز چاپ نمی‌شود)؛ تنظیمات بله فرم پنل ندارد و فقط از `.env` می‌آید. ۳۶ تست — ۲۰۲۶-۱۲-۰۷
- 🐛 ورود کاربرِ منتقل‌شده از وردپرس ۵۰۰ می‌داد (هَشر bcrypt لاراول ۱۱ روی هش غیر bcrypt استثنا می‌دهد): `App\Support\LegacyPasswords` هش `$P$` و `$wp$` را مثل `wp_check_password()` می‌سنجد (trim، سقف ۴۰۹۶ بایت) و `App\Auth\LegacyAwareUserProvider` (جای درایور `eloquent`، بدون تغییر config) در اولین ورود موفق آن را bcrypt می‌کند. دام: cast `hashed` هش `$P$` را دوباره هش می‌کند ⇒ واردکننده فقط خام بنویسد. دنباله: واردکننده هش `$P$` را با `LegacyPasswords::wrap()` داخل bcrypt می‌پیچد (`$wpb$`) تا چکیده‌ی MD5 در دیتابیس نماند. ۱۷ تست، Pest ۱۳۵۹ سبز — ۲۰۲۶-۱۲-۰۷
- ماژول آموزش (`academy`) ۰.۱، پایه‌ی فروش و برگزاری دوره‌ی آنلاین: ۸ جدول، ثبت‌نام/تمدید/لغو و پیشرفت، قیمت روی محصول مجازی فروشگاه (پرداخت یا تأیید کارت‌به‌کارت ⇐ دسترسی، لغو یا استرداد کامل ⇐ لغو دسترسی؛ بعد از commit و بی‌خطر برای سفارش)، و لینک امضاشده‌ی موقت برای فایل‌های هاست دیگر با دروازه‌ی PHP (آزموده روی Apache واقعی، پیش‌فرض خاموش). صفحه‌های سایت، پنل و واردکننده هنوز نیامده. ۲۹ تست، Pest ۱۳۴۲ سبز — ۲۰۲۶-۱۲-۰۷
- 🐛 تصویر داخل متن به base64 تبدیل می‌شد: هر شش فرم Jodit با `insertImageAsBase64URI: true` ساخته می‌شدند ⇒ `<img src="data:…">` داخل ستون محتوا (بدون آدرس قابل‌ایندکس، بدون کش، و بدون `width/height/srcset` چون `ContentImages` به `data:` دست نمی‌زند). حالا پارشال `admin.partials._jodit-media` آپلود واقعی روی `admin.media.store` می‌کند و دکمه‌ی `artaImage` پیکر مشترک رسانه را باز می‌کند؛ تگ درج‌شده مینیمال و ریشه‌نسبی است. دو نکته: مودال پیکر فوکوس را می‌گیرد ⇒ `s.save()`/`restore()` لازم است، و Jodit همه‌ی فایل‌های یک drop را در یک درخواست `files[]` می‌فرستد ⇒ شاخه‌ی افزودنی `MediaController::storeMany()`. دنباله (۲۰۲۶-۱۲-۰۴): دستور `artacms:extract-inline-images` داده‌ی base64 جامانده را به فایل تبدیل می‌کند (dry-run پیش‌فرض؛ روی DB محلی ۳ ردیف/۳۱۳KB) — دام: alternation داخل تکرار در regex، روی payload ۲۵۹KB «JIT stack limit exhausted» می‌دهد و `preg_match_all` بی‌صدا `false` برمی‌گرداند. ۱۴ تست، Pest ۱۲۶۹ سبز — ۲۰۲۶-۱۲-۰۳
- جدول‌های داخل متن نوشته/برگه بی‌کادر و ناخوانا بودند (بوت‌استرپ ۵ بدون کلاس `.table` هیچ خطی نمی‌دهد و ویرایشگر `<table>` بدون کلاس می‌گذارد): `App\Support\ContentTables::mark()` از داخل `ContentImages::optimize()` کلاس `ar-table` می‌گذارد (لحظه‌ی رندر، داده دست‌نخورده)، با دو استثنای تصمیم‌شده‌ی کاربر — جدولی که از قبل کلاس دارد (`pricing-table`) و جدول چیدمانیِ فقط-تصویر. استایل در `resources/css/frontend.css` (خط `#dee2e6`، سرستون `#f8f9fa`) + آینه در `EditorContentCss` با `table:not([class])` تا ویرایشگر همان را نشان دهد. روی ۲۳۶ جدول واقعی: ۲۰۳ علامت‌خورده، ۳۳ استثنا؛ تأیید computed-style در مرورگر. ۴ تست، Pest ۱۲۵۵ سبز — ۲۰۲۶-۱۲-۰۱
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
- [x] admin panel UI برای مدیریت منو — از قبل موجود است (`/admin/menus` + پنل اختصاصی؛ تأیید ۲۰۲۶-۱۱-۲۶)
- [x] شبکه‌های اجتماعی در admin — به‌شکل دیگری انجام شد (۲۰۲۶-۱۱-۲۶): فرم «تنظیمات ‹ شبکه‌های اجتماعی» (`social_*`) که از قبل وجود داشت ولی بی‌اثر بود، حالا وقتی فهرست کاستومایزر خالی است در نوارهای سربرگ/پاورقی و `sameAs` رندر می‌شود. ⚠️ کلیدهای `footer_telegram`/`footer_instagram`/… هنوز مرده‌اند (در `AppServiceProvider` share می‌شوند، هیچ ویویی `footerSettings` را نمی‌خواند) — پاک‌سازی‌شان جدا
- [x] نوار ادمین سراسریِ فرانت‌اند ساخته شد — ۲۰۲۶-۱۰-۰۴

## Roadmap بعدی (Arta Builder — فیچرهای UI)

> روایت کامل آیتم‌های 1 تا 5g (همه انجام‌شده) → `CHANGELOG-ARCHIVE.md` زیر «[منتقل‌شده ۲۰۲۶-۱۰-۰۹] Roadmap بعدی Arta Builder».
> باز: Box Shadow عمداً دست‌نخورده (درخواست کاربر)؛ «Widget Style Tab» عمومی هنوز شروع نشده.

## باگ‌های باز (اولویت بالا)

1. ⚠️ **کهنه/غیرقابل‌بازتولید (بازبینی ۲۰۲۶-۱۰-۱۸، جزئیات در `CHANGELOG-ARCHIVE.md`)** — این
   مورد (ثبت‌شده ۲۰۲۶-۱۰-۱۱: «`public/themes/bootstrap-classic/vendor/` فاقد jQuery…
   همه‌ی صفحات سایت $ is not defined می‌دن») دیگر با بازتولید واقعی (Playwright روی
   `/`، `/shop`، `/shop/{product}`، `/cart`) تأیید نشد: صفر jQuery/‎$‎ global، صفر
   خطای کنسول. علت: از آن تاریخ، `bootstrap-classic` برای تمام صفحاتی که این
   کتابخونه‌ها لازم داشتن (`home`، `shop::front.cart.index`، `shop::front.shop.show`)
   override کامل و بدون jQuery گرفته؛ ویجت «فیلتر ویژگی محصول» هم عمداً select بومی
   به‌جای select2 دارد. تنها مسیر نظری باقی‌مانده: تنظیم ادمین `theme_home_variant`
   اگر دستی روی `home-2` گذاشته شود (پیش‌فرض/مقدار فعلی DB: `home-1`؛ بدون override
   تم، صفحه‌ی ریشه‌ی `frontend/home-2.blade.php` با owl-carousel واقعی رندر می‌شود) —
   یک edge-case نادر و فعلاً لمس‌نشده، نه یک باگ سراسری.

## باگ‌های باز (اولویت متوسط)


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
