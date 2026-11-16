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
- **Dev:** `php artisan serve` روی `127.0.0.1:8000` — فقط برای یکدستی با `playwright.config.mjs`/e2eها/این مستندات؛
  از ۲۰۲۶-۱۰-۱۸ دیگر صرفاً قرارداد است، نه الزام CORS (رفع شد، پایین‌تر)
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

- سئو ‹ «وضعیت ایندکس» (ماژول سئو ۱.۲.۰، `/admin/seo/index-status`): گزارش اینکه کدام آدرس در گوگل ایندکس نشده و **چرا** (URL Inspection API سرچ کنسول با حساب سرویس — JWT با `openssl_sign`، بدون پکیج جدید؛ scope فقط readonly)، تفکیک «کراول‌شده-ایندکس‌نشده/کشف‌شده-کراول‌نشده/تکراری»، اسکن تدریجی ۱۰تایی بدون صف + `php artisan seo:index-scan` برای cron، سهمیه‌ی ۲۰۰۰/روز، خروجی CSV، پیوند ابزار بازرسی گوگل. **عمداً بدون «ایندکس فوری»**: Indexing API رسماً فقط JobPosting/BroadcastEvent است. 🐛 ضمن کار: جدولِ نبودهٔ یک مدل ۵۰۰ می‌داد و برگه‌های داخلی آرت‌منتور (`__header__`) در فهرست می‌آمدند. سئو ‹ `/llms.txt` پویا (۱.۴.۰، `Support/LlmsTxt`): معرفی سایت به موتورهای هوش مصنوعی با قالب llmstxt.org — بخش‌ها از **منوی اصلی** (سرگروهِ `url=#` فقط سرتیتر است)، دسته‌های مقاله با تعداد، نقشه‌های سایت، بدون آدرس تکراری، کش با باطل‌سازی خودکار، متن خلاصه از تنظیمات؛ 🐛 `preg_split('/\R+/')` بدون `u` متن فارسی را وسط حرف می‌شکست (بایت `0x85` = نیمه‌ی «م»). 🐛 فیلد «معرفی برای هوش مصنوعی» اصلاً ذخیره نمی‌شد: کلیدش در قانون‌های `validate()` کنترلر نبود و `validate()` فقط کلیدهای دارای قانون را برمی‌گرداند (درس: تست باید از راه HTTP برود، نه صدازدن مستقیم `save()`). ضمناً همان کادر `maxlength` داشت و پیست را بی‌صدا می‌بُرید ⇒ سقف کاملاً برداشته شد (کادر ۱۲ سطریِ قابل‌کشیدن + شمارنده)؛ سقف واقعی ستون `settings.value` بود (TEXT = ۶۵KB و MySQL در حالت STRICT ⇒ خطای `1406 Data too long`) که با migration به **LONGTEXT** عریض شد — روی همان دیتابیس با ۱٫۹MB تأیید شد و `SeoSettings::save()` بدون کلید `separator` کرش می‌کرد. سئو ‹ خطاهای ۴۰۴ (۱.۳.۰): تفکیک «اسکن ربات/هکر» از «لینک شکسته‌ی واقعی» (`RedirectService::isProbe` + ستون `is_probe`؛ داده‌ی واقعی: ۵۶۴ ردیف در یک روز که دوسومش اسکن بک‌دور بود)، دو تب با شمارش، دکمه‌ی «پاک‌کردن اسکن‌های ربات»؛ 🐛 نویز حمله سقف ۲۰۰۰ ردیفی را پر می‌کرد و ۴۰۴های واقعی را بیرون می‌انداخت (`PROBE_LIMIT=300` + هرس اول ربات‌ها). ماژول از ۱.۲.۱ **خودکفا**: `SeoSelfMigrate` (migrationهای عقب‌مانده‌ی خودش را موقع باز شدن صفحه‌ی `admin.seo.*` اجرا و در `migrations` ثبت می‌کند) + میدل‌ور `SeoAdminMenu` (تزریق آیتم منو در سایدبار، الگوی `InjectAdminToolbar`) ⇒ به‌روزرسانی روی هاستِ بدون SSH فقط با جایگزینی `modules/Seo`، بدون فایل هسته و بدون cron. راهنما: `docs/seo-index-status.md`؛ ۴۱ تست، Pest ۹۲۳ سبز (۱ شکست قدیمیِ `CustomizerBlogSearchTest` بی‌ربط) — ۲۰۲۶-۱۱-۱۵
- بهینه‌سازی PageSpeed دور دوم (`/seo-site`): 🔴 ویجت «ویدیو» بدون صفت `preload` کل فایل را لحظه‌ی باز شدن صفحه دانلود می‌کرد (۵ ویدیو = ۷۹MB = بیش از ۹۸٪ حجم صفحه) ⇒ `preload="none"` بدون autoplay؛ `App\Support\ContentImages` برای `<img>`های داخل HTML محتوا (۱۳ از ۱۴ تصویر بدون width/height)؛ 🐛 `ResponsiveImage::$spentMs` از `static` به `request()->attributes` (در پردازه‌ی ماندگار بودجه‌ی WebP تمام‌شده می‌ماند)؛ پوستر ویدیو ⇒ WebP هم‌اندازه (`ResponsiveImage::webpUrl`، بدون downscale چون پوستر از کادرش کوچک‌تر است؛ فقط وقتی واقعاً کوچک‌تر شد نگه داشته می‌شود) ⇒ ۱۹۱٬۶۸۰ ⇒ ۸۴٬۶۶۴ بایت؛ حجم کل آن صفحه ~۷۹٫۷MB ⇒ ۹۶۸KB؛ ۱۶ تست، Pest ۹۴۰ سبز — ۲۰۲۶-۱۱-۱۵
- دسترس‌پذیری ‹ پیوندهای آیکونی بدون نام (امتیاز Accessibility ۸۸): آیکون‌های اجتماعی فقط یک `<i>` بودند ⇒ صفحه‌خوان «پیوند» می‌گفت (قاعده‌ی `link-name`، شدت serious؛ روی هر ۵ صفحه‌ی اسکن‌شده). منبع واحد `App\Support\SocialLabels` (نام فارسی + `forIcon()` از کلاس FA، سازگار با `ShareIcons`) و اصلاح در ۵ جا: ویجت `social-icons`، المان نوارها (`helpers.php` — با «متن راهنما»ی خالی بی‌نام می‌ماند)، دکمه‌ی آبشاری، آیکون‌های اشتراک‌گذاری، و 🐛 ویجت «جعبه آیکون» که **فقط با رندر محلی** پیدا شد (اسکن زنده نشانش نداد چون آن صفحه‌ها این ویجت را نداشتند) — نام از آیکون، وگرنه دامنه‌ی مقصد. صفر تغییر بصری؛ کنتراست رنگ‌ها و هدف لمسی عمداً دست‌نخورده (تصمیم رنگی ادمین). ۹ تست، Pest ۹۴۹ سبز — ۲۰۲۶-۱۱-۱۵
- خزش هر ۱۰۰۶ آدرس سایت ⇒ دو باگ واقعی: 🐛 **۵٬۶۲۳ از ۱۹٬۶۳۲ تصویر (۲۹٪) `srcset` می‌گرفتند ولی `width/height` نه** — `ImageAttrs::size()` و `ResponsiveImage::normalize()` دو پیاده‌سازی واگرا از عادی‌سازی مسیر داشتند (`/storage/...` و URL کامل فقط در دومی فهمیده می‌شد) ⇒ منبع واحد `ImageAttrs::relativePath()` + `dimensions()` برای لوگو (بدون lazy، چون بالای صفحه است)؛ 🐛 **نقشه‌ی سایت هر ۱۰۰۷ آدرس را `http://` می‌داد و `http://` اصلاً ریدایرکت نمی‌شد (۲۰۰) و canonicalش هم http بود** ⇒ محتوای تکراری روی دو پروتکل؛ `AppServiceProvider::forceHttpsUrls()` (فقط وقتی درخواست امن یا APP_URL https است — بدون حلقه‌ی ریدایرکت). ⚠️ ریدایرکت http→https و `APP_URL` کار میزبان است (`public/.htaccess` محافظت‌شده). خزش دوم بعد از نصب: ۲۹٪ ⇒ ۷٪، و دو منبع باقی‌مانده هم رفع شد — لوگوی کشوی منو (`nav-menu-drawer.blade.php`، مسیر رندر دومی که دور اول دیده نشد، ۱۰۰۶ مورد) و 🐛 مقایسه‌ی آدرس که به طرح http/https حساس بود (۱۱۸ تصویر؛ حالا فقط میزبان مقایسه می‌شود). خزش سوم: ۲٪ و ۸۸۵ صفحه‌ی کاملاً پاک — چون `ContentImages::publicPath()` **نسخه‌ی سوم** همان منطق بود و جا مانده بود. ⚠️ درس: سه کپی از یک منطق ساده، سه بار باگ یکسان ساخت و سه دور خزش لازم شد. ۱۵ تست، Pest ۹۶۳ سبز — ۲۰۲۶-۱۱-۱۵
- `artacms:relocate-legacy-images`: انتقال آدرس تصاویر بازمانده‌ی وردپرس (`/wp-content/uploads/…`) به دیسک `storage` — خزش ۱۰۰۶ آدرس ۵۰ تصویر بیرون از storage روی ۲۱ صفحه پیدا کرد (~۴٫۸MB، بدون ابعاد و بدون WebP؛ ۳ تای hotlink هم ۴۰۴ و تصویر شکسته). پیش‌فرض dry-run؛ آدرس **فقط وقتی** بازنویسی می‌شود که فایل مقصد روی دیسک باشد، و خروجی نسبی است نه مطلق. 🐛 تست گرفت که کوئری ردیف‌ها شکل فرار‌دادهٔ JSON (`wp-content\/uploads`) را پیدا نمی‌کرد. ⚠️ `pages.config` در هیچ migration‌ای نیست (واگرایی اسکیما، گزارش‌شده). ۶ تست، Pest ۹۶۹ سبز — ۲۰۲۶-۱۱-۱۵
- 🐛 ویجت «محتوای نوشته»ی آرت‌منتور `ContentImages::optimize()` را صدا نمی‌زد ⇒ هیچ تصویری داخل بدنه‌ی مقاله‌های ساخته‌شده با آرت‌منتور `width`/`height`/`srcset`/`lazy` نمی‌گرفت (دور ۲۰۲۶-۱۱-۱۵ فقط ویجت‌های `html`/`richtext` و blade قالب را وصل کرده بود)؛ کشف از راه خزش زنده بعد از انتقال ۴۶ تصویر وردپرس — نشانه‌ی قطعی: تصویر شاخص صفحه `alt="تصویر شاخص نوشته"` داشت، یعنی مسیر رندر آرت‌منتور بود نه قالب؛ ⚠️ درس: تستِ خودِ تابع سبز بود، چیزی که کم بود تستِ **مسیر رندر** بود (۶ تست جدید عمداً ویو را رندر می‌کنند، نه تابع). ضمناً انتقال `wp-legacy` روی هاست کامل شد (۴۶ آدرس در ۱۸ ردیف؛ ۴۸ ⇒ ۲ آدرس بیرون از storage) و 🐛 قفل `relocate.done` اسکریپت کرون مشترک بود ⇒ عوض‌کردن MODE بی‌اثر و **بی‌لاگ** می‌شد (شبیه «کرون اجرا نمی‌شود»). 🐛 خزش بعد از نصب (۳۷۲ ⇒ ۲۸ تصویر بدون ابعاد، ۱۰۰۱ از ۱۰۰۵ صفحه پاک) **باگ دوم** را رو کرد: ویجت «اسلایدر تصاویر» هم خودش تگ `<img>` می‌سازد و هیچ ابعاد/`srcset` نمی‌داد (۲۵ ارجاع روی ۴ صفحه) ⇒ `ImageAttrs::dimensions()` + `ResponsiveImage::srcset()`، عمداً نه `for()` تا «بدون lazy»ِ مستندشده و نبودِ `fetchpriority` روی کلون‌های حلقه حفظ شود. سه مورد باقی‌مانده SVG است و عمدی (`getimagesize` ابعاد SVG را نمی‌خواند). ⚠️ **قاعده‌ی برآمده:** `ContentImages` فقط HTMLِ ذخیره‌شده را پوشش می‌دهد؛ هر جا رندرر **خودش** `<img>` می‌سازد باید `ImageAttrs`/`ResponsiveImage` را صدا بزند — همین الگو در یک روز دو بار باگ ساخت. خارج از scope (گزارش‌شده، دست‌نخورده): `gallery-3d` همین ایراد را دارد ولی هنوز در هیچ صفحه‌ی زنده‌ای نیست. ⚠️ اجرای کل Pest با حافظه‌ی پیش‌فرض ۱۲۸M از قبل می‌افتد ⇒ `php -d memory_limit=1G`. 🐛 خزش بعد از ۰.۹.۱۵ (۲۸ ⇒ ۶) **باگ سوم** از همان خانواده را رو کرد: کارت‌های حلقه‌ی «نوشته‌ها»/«محصولات» (سه جا) هم `loading="lazy"` داشتند ولی ابعاد نه. چون یک منطق در یک روز سه بار جا افتاد، این بار به‌جای کپی چهارم یک منبع واحد ساخته شد: `pbImageSizeAttrs()` در `_render_functions.blade.php` — و هر ۴ فراخوان (اسلایدر + ۳ کارت) از آن استفاده می‌کنند؛ عمداً `loading`/`fetchpriority` نمی‌دهد چون آن تصمیمِ فراخوان است (کارت lazy، اسلایدر eager). شش مورد باقی‌مانده: ۳ تا SVG (عمدی) و ۳ تا کارت که با همین رفع پاک می‌شوند. خارج از scope (گزارش‌شده): `gallery-3d` تأییدشده همین ایراد را دارد ولی در هیچ صفحه‌ی زنده‌ای نیست؛ `stacked-cards` و `scroll-sequence` هم باید دیده شوند. ⚠️ ۱۳ تصویر بدون WebP با گرم‌کردن تکان نخورد چون کش «تلاش ناموفق» (`rs_fail_*`) ۶ساعته است — پاس تکراری بی‌فایده است. دور چهارم (audit پیشگیرانه، نه از خزش): `gallery-3d` هر دو چیدمان ⇒ `pbImageSizeAttrs()`، `stacked-cards` فیلد «نمای کارت» که HTMLِ خود مدیر است ⇒ `ContentImages` (دو ابزار، دو کار: تگِ رندرر-ساخته در برابر HTMLِ ذخیره‌شده — جایگزین هم نیستند)، `scroll-sequence` بی‌اثر چون فریم‌ها را JS روی `<canvas>` می‌کشد (تستش همین را قفل می‌کند). این دو در خزش ظاهر نشده بودند چون هیچ صفحه‌ی زنده‌ای با تصویر محلی از آن‌ها استفاده نمی‌کند. ۲۳ تست، Pest ۹۹۲ سبز (۱ شکست قدیمیِ `CustomizerBlogSearchTest` بی‌ربط) — ۲۰۲۶-۱۱-۱۶
- `artacms:seed-comments`: ساخت دیدگاه‌های ساختگی برای نوشته‌ها (درخواست صریح کاربر پس از طرح نگرانی) — ۱ تا ۵ دیدگاه مهمان با نام خیالی، متن متناسب با **دسته‌ی** نوشته و تاریخ تصادفیِ همیشه بعد از `published_at`؛ `user_id = NULL` تا هیچ جمله‌ای به اسم همکار واقعی ثبت نشود، ایمیل روی `example.com` (RFC 2606)، و `ip_address` از `203.0.113.0/24` (RFC 5737) به‌عنوان نشانه ⇒ `--purge` فقط ساخته‌های خودش را پاک می‌کند و ۱۱ دیدگاه واقعیِ مهاجرت‌شده از وردپرس (`ip_address = NULL`) دست‌نخورده می‌مانند. پیش‌فرض dry-run. اجرا روی `arta_site`: ۲۸۵۴ دیدگاه + ۷۱۱ پاسخ روی ۹۶۳ نوشته؛ راستی‌آزمایی SQL: صفر تاریخ قبل از انتشار، صفر تاریخ آینده، صفر نوشته بیرون از بازه‌ی ۱–۵. ⚠️ عمداً به `posts.updated_at` دست نمی‌زند (`SitemapController` مقدار `lastmod` و `SeoSchema` مقدار `dateModified` را از همان ستون می‌خوانند) ⇒ دیدگاه هیچ سیگنال «به‌روزرسانی» برای گوگل نمی‌سازد. ۱۰ تست — ۲۰۲۶-۱۱-۱۶
- آرت‌منتور ‹ ویجت «دیدگاه‌ها» (`comments`): بخش دیدگاه‌های نوشته روی سایت **اصلاً دیده نمی‌شد** — `bootstrap_theme_blog_single_template = page:65` یعنی همه‌ی ۹۶۸ نوشته از «قالب تک‌نوشته»ی آرت‌منتور رندر می‌شوند نه `frontend/posts/show.blade.php`، و آرت‌منتور هیچ ویجت دیدگاهی نداشت (اثبات: با خالی‌کردن موقت همان تنظیم، «دیدگاه‌ها (۵)» ظاهر شد). ویجت با فایل‌های مستقل ساخته شد (قانون ۴.۷): رندرر + ماژول JS کانواس + پنل تنظیمات؛ طرح عیناً همان قالب تأییدشده، تاریخ **شمسی با ارقام فارسی** (`JalaliDate`، هم‌خوان با ویجت‌های «تاریخ»/«زمان مطالعه»)، تنظیمات: عنوان/شمارنده، سقف تعداد، ترتیب، آواتار، پاسخ‌ها + فرم ارسال. 🐛 تست گرفت که `@error('content')` به `$errors` تکیه دارد که فقط میدل‌ور `web` share می‌کند ⇒ رندر از `pbRenderWidget()` بیرون از آن زمینه = ۵۰۰ واقعی (قالب قدیمی این مشکل را نداشت چون همیشه داخل درخواست web بود). ضمناً متن دیدگاه اینجا اول تگ‌هایش به خط جدید تبدیل و حذف می‌شود ⇒ باگ «تگ `<p>` وردپرس به‌صورت متن دیده می‌شود» (که در قالب قدیمی هست) تکرار نمی‌شود و HTML کاربر هم اجرا نمی‌شود. ⚠️ فقط نوشته؛ برگه‌ها همچنان دیدگاه ندارند. ۱۳ تست، Pest ۱۰۱۵ سبز — ۲۰۲۶-۱۱-۱۶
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
