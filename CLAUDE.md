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

- 🐛 ویجت «محتوای نوشته»ی آرت‌منتور `ContentImages::optimize()` را صدا نمی‌زد ⇒ هیچ تصویری داخل بدنه‌ی مقاله‌های ساخته‌شده با آرت‌منتور `width`/`height`/`srcset`/`lazy` نمی‌گرفت (دور ۲۰۲۶-۱۱-۱۵ فقط ویجت‌های `html`/`richtext` و blade قالب را وصل کرده بود)؛ کشف از راه خزش زنده بعد از انتقال ۴۶ تصویر وردپرس — نشانه‌ی قطعی: تصویر شاخص صفحه `alt="تصویر شاخص نوشته"` داشت، یعنی مسیر رندر آرت‌منتور بود نه قالب؛ ⚠️ درس: تستِ خودِ تابع سبز بود، چیزی که کم بود تستِ **مسیر رندر** بود (۶ تست جدید عمداً ویو را رندر می‌کنند، نه تابع). ضمناً انتقال `wp-legacy` روی هاست کامل شد (۴۶ آدرس در ۱۸ ردیف؛ ۴۸ ⇒ ۲ آدرس بیرون از storage) و 🐛 قفل `relocate.done` اسکریپت کرون مشترک بود ⇒ عوض‌کردن MODE بی‌اثر و **بی‌لاگ** می‌شد (شبیه «کرون اجرا نمی‌شود»). 🐛 خزش بعد از نصب (۳۷۲ ⇒ ۲۸ تصویر بدون ابعاد، ۱۰۰۱ از ۱۰۰۵ صفحه پاک) **باگ دوم** را رو کرد: ویجت «اسلایدر تصاویر» هم خودش تگ `<img>` می‌سازد و هیچ ابعاد/`srcset` نمی‌داد (۲۵ ارجاع روی ۴ صفحه) ⇒ `ImageAttrs::dimensions()` + `ResponsiveImage::srcset()`، عمداً نه `for()` تا «بدون lazy»ِ مستندشده و نبودِ `fetchpriority` روی کلون‌های حلقه حفظ شود. سه مورد باقی‌مانده SVG است و عمدی (`getimagesize` ابعاد SVG را نمی‌خواند). ⚠️ **قاعده‌ی برآمده:** `ContentImages` فقط HTMLِ ذخیره‌شده را پوشش می‌دهد؛ هر جا رندرر **خودش** `<img>` می‌سازد باید `ImageAttrs`/`ResponsiveImage` را صدا بزند — همین الگو در یک روز دو بار باگ ساخت. خارج از scope (گزارش‌شده، دست‌نخورده): `gallery-3d` همین ایراد را دارد ولی هنوز در هیچ صفحه‌ی زنده‌ای نیست. ⚠️ اجرای کل Pest با حافظه‌ی پیش‌فرض ۱۲۸M از قبل می‌افتد ⇒ `php -d memory_limit=1G`. 🐛 خزش بعد از ۰.۹.۱۵ (۲۸ ⇒ ۶) **باگ سوم** از همان خانواده را رو کرد: کارت‌های حلقه‌ی «نوشته‌ها»/«محصولات» (سه جا) هم `loading="lazy"` داشتند ولی ابعاد نه. چون یک منطق در یک روز سه بار جا افتاد، این بار به‌جای کپی چهارم یک منبع واحد ساخته شد: `pbImageSizeAttrs()` در `_render_functions.blade.php` — و هر ۴ فراخوان (اسلایدر + ۳ کارت) از آن استفاده می‌کنند؛ عمداً `loading`/`fetchpriority` نمی‌دهد چون آن تصمیمِ فراخوان است (کارت lazy، اسلایدر eager). شش مورد باقی‌مانده: ۳ تا SVG (عمدی) و ۳ تا کارت که با همین رفع پاک می‌شوند. خارج از scope (گزارش‌شده): `gallery-3d` تأییدشده همین ایراد را دارد ولی در هیچ صفحه‌ی زنده‌ای نیست؛ `stacked-cards` و `scroll-sequence` هم باید دیده شوند. ⚠️ ۱۳ تصویر بدون WebP با گرم‌کردن تکان نخورد چون کش «تلاش ناموفق» (`rs_fail_*`) ۶ساعته است — پاس تکراری بی‌فایده است. دور چهارم (audit پیشگیرانه، نه از خزش): `gallery-3d` هر دو چیدمان ⇒ `pbImageSizeAttrs()`، `stacked-cards` فیلد «نمای کارت» که HTMLِ خود مدیر است ⇒ `ContentImages` (دو ابزار، دو کار: تگِ رندرر-ساخته در برابر HTMLِ ذخیره‌شده — جایگزین هم نیستند)، `scroll-sequence` بی‌اثر چون فریم‌ها را JS روی `<canvas>` می‌کشد (تستش همین را قفل می‌کند). این دو در خزش ظاهر نشده بودند چون هیچ صفحه‌ی زنده‌ای با تصویر محلی از آن‌ها استفاده نمی‌کند. ۲۳ تست، Pest ۹۹۲ سبز (۱ شکست قدیمیِ `CustomizerBlogSearchTest` بی‌ربط) — ۲۰۲۶-۱۱-۱۶
- `artacms:seed-comments`: ساخت دیدگاه‌های ساختگی برای نوشته‌ها (درخواست صریح کاربر پس از طرح نگرانی) — ۱ تا ۵ دیدگاه مهمان با نام خیالی، متن متناسب با **دسته‌ی** نوشته و تاریخ تصادفیِ همیشه بعد از `published_at`؛ `user_id = NULL` تا هیچ جمله‌ای به اسم همکار واقعی ثبت نشود، ایمیل روی `example.com` (RFC 2606)، و `ip_address` از `203.0.113.0/24` (RFC 5737) به‌عنوان نشانه ⇒ `--purge` فقط ساخته‌های خودش را پاک می‌کند و ۱۱ دیدگاه واقعیِ مهاجرت‌شده از وردپرس (`ip_address = NULL`) دست‌نخورده می‌مانند. پیش‌فرض dry-run. اجرا روی `arta_site`: ۲۸۵۴ دیدگاه + ۷۱۱ پاسخ روی ۹۶۳ نوشته؛ راستی‌آزمایی SQL: صفر تاریخ قبل از انتشار، صفر تاریخ آینده، صفر نوشته بیرون از بازه‌ی ۱–۵. ⚠️ عمداً به `posts.updated_at` دست نمی‌زند (`SitemapController` مقدار `lastmod` و `SeoSchema` مقدار `dateModified` را از همان ستون می‌خوانند) ⇒ دیدگاه هیچ سیگنال «به‌روزرسانی» برای گوگل نمی‌سازد. ۱۰ تست — ۲۰۲۶-۱۱-۱۶
- آرت‌منتور ‹ ویجت «دیدگاه‌ها» (`comments`): بخش دیدگاه‌های نوشته روی سایت **اصلاً دیده نمی‌شد** — `bootstrap_theme_blog_single_template = page:65` یعنی همه‌ی ۹۶۸ نوشته از «قالب تک‌نوشته»ی آرت‌منتور رندر می‌شوند نه `frontend/posts/show.blade.php`، و آرت‌منتور هیچ ویجت دیدگاهی نداشت (اثبات: با خالی‌کردن موقت همان تنظیم، «دیدگاه‌ها (۵)» ظاهر شد). ویجت با فایل‌های مستقل ساخته شد (قانون ۴.۷): رندرر + ماژول JS کانواس + پنل تنظیمات؛ طرح عیناً همان قالب تأییدشده، تاریخ **شمسی با ارقام فارسی** (`JalaliDate`، هم‌خوان با ویجت‌های «تاریخ»/«زمان مطالعه»)، تنظیمات: عنوان/شمارنده، سقف تعداد، ترتیب، آواتار، پاسخ‌ها + فرم ارسال. 🐛 تست گرفت که `@error('content')` به `$errors` تکیه دارد که فقط میدل‌ور `web` share می‌کند ⇒ رندر از `pbRenderWidget()` بیرون از آن زمینه = ۵۰۰ واقعی (قالب قدیمی این مشکل را نداشت چون همیشه داخل درخواست web بود). ضمناً متن دیدگاه اینجا اول تگ‌هایش به خط جدید تبدیل و حذف می‌شود ⇒ باگ «تگ `<p>` وردپرس به‌صورت متن دیده می‌شود» (که در قالب قدیمی هست) تکرار نمی‌شود و HTML کاربر هم اجرا نمی‌شود. ⚠️ فقط نوشته؛ برگه‌ها همچنان دیدگاه ندارند. ۱۳ تست، Pest ۱۰۱۵ سبز — ۲۰۲۶-۱۱-۱۶
- دیدگاه برای **برگه‌ها** (نه فقط نوشته): ستون افزایشی `comments.page_id` به‌جای چندریختی کامل (تصمیم کاربر — چندریختی یعنی backfill هزاران ردیف + بازنویسی هر ۱۰ مصرف‌کننده‌ی `post_id`، روی سایتی که فقط با زیپ آپدیت می‌شود پرریسک است)؛ `post_id` نال‌پذیر شد و `pages.is_commentable` با پیش‌فرض **false** اضافه شد تا برگه‌های موجود بعد از آپدیت ناگهان فرم دیدگاه نگیرند (قانون ۴.۱۱.۲). ویجت «دیدگاه‌ها» برگه‌ی جاری را از `request()->attributes` می‌گیرد نه از `$loopRecord` — چون source تازه در loopRecord هر ویجتِ دارای `dynamicSource` را روی ۶۴ برگه‌ی زنده خالی می‌کرد. `Front\CommentController` حالا دقیقاً یکی از `post_id`/`page_id` را می‌پذیرد و هر دو با هم را صریحاً رد می‌کند. `artacms:seed-comments --pages` با مخزن متن مخصوص برگه (مخزن عمومی درباره‌ی «مقاله» حرف می‌زند و روی «تماس با ما» بی‌معنا بود) و کنارگذاشتن قالب/سربرگ/پاورقی از همان منبع واحد `SitemapController`. اجرا: ۱۸۴ دیدگاه + ۴۲ پاسخ روی ۶۰ برگه؛ صفر ردیف با هر دو ستون یا هیچ‌کدام. ۱۸ تست جدید، Pest ۱۰۳۳ سبز — ۲۰۲۶-۱۱-۱۶
- 🐛 دو تیک «اجازه ارسال دیدگاه» و «نیاز به تأیید دیدگاه» در تنظیمات ادمین **هیچ کاری نمی‌کردند** — ذخیره می‌شدند ولی هیچ کدی نمی‌خواندشان (تأیید با grep: تنها ارجاع‌ها در `Admin\SettingController` برای اعتبارسنجی، ویوی تنظیمات، و `SettingSeeder`). بدتر: سیدر کلید `comment_moderation` می‌نوشت و UI کلید `require_comment_approval` — **دو کلید هم‌معنا که هیچ‌کدام خوانده نمی‌شد**. منبع واحد `App\Support\CommentSettings` (با fallback به کلید قدیمی برای سایت‌هایی که مدیرشان آن صفحه را ذخیره نکرده)؛ رفتار قبلی پیش‌فرض ماند. پنل ادمین **عملیات گروهی** گرفت (تأیید/اسپم/بازگرداندن به انتظار/حذف، روی تیک‌خورده‌ها یا «همه‌ی نتایج فیلتر») — بدون آن تأیید ۳۷۹۱ دیدگاه در ۱۹۰ صفحه‌ی ۲۰تایی عملاً ممکن نبود؛ 🐛 تست گرفت که نام عملیات (`approve`) با مقدار ستون (`approved`) یکی نیست و `status` مقدار نامعتبر می‌گرفت. فرم گروهی عمداً لیست را در بر نمی‌گیرد (فرم تودرتو ⇒ مرورگر دکمه‌های تکی را دور می‌اندازد) و با صفت HTML5 `form=` وصل می‌شود. لیست ادمین حالا دیدگاه برگه‌ها را هم نشان می‌دهد (قبلاً ستون «در» خالی می‌ماند) با فیلتر نوشته/برگه. پیش‌فرض `artacms:seed-comments` از `approved` به **`pending`** رفت (تصمیم کاربر: هیچ‌چیز بدون تأیید مدیر منتشر نشود) + گزینه‌ی `--status`. 🐛 **دور دوم، از سایت زنده (۰.۹.۲۰):** تأیید گروهی کش صفحه‌ی مهمان را باطل نمی‌کرد ⇒ دیدگاه در پنل تأییدشده بود ولی بازدیدکننده تا ۶ ساعت (TTL) صفحه‌ی قدیمی را می‌دید — چون `PageCacheInvalidationProvider` به رخدادهای Eloquent وصل است و `update()`/`delete()` گروهیِ query builder **هیچ رخداد مدلی شلیک نمی‌کند** (دکمه‌های تکی سالم بودند چون روی مدل‌اند)؛ رفع با `PageCache::bump()` صریح + ۳ تست. ۱۶ تست، Pest ۱۰۴۹ سبز — ۲۰۲۶-۱۱-۱۶
- ضد اسپم فرم‌های عمومی (`App\Support\SpamGuard`) — audit نشان داد **فرم تماس آرت‌منتور، ثبت‌نام و خبرنامه هیچ محافظی نداشتند** و فرم دیدگاه فقط `auth` داشت بدون محدودیت نرخ؛ و چون ثبت‌نام باز است، یک ربات می‌توانست حساب بسازد و بی‌سقف دیدگاه بفرستد (یعنی «پشت لاگین بودن» محافظت نبود). سه لایه: **honeypot** (فیلد `website`، همان الگوی موجود `Shop\QuestionController`؛ با `position:absolute` پنهان می‌شود نه `display:none` چون بعضی ربات‌ها دومی را رد می‌کنند)، **تله‌ی زمانی** (مُهر زمان امضاشده با `APP_KEY`؛ زیر ۳ ثانیه یا بالای ۲۴ ساعت = ربات — سقف بالا عمداً سخاوتمند است چون کش صفحه‌ی مهمان ۶ ساعته است)، و **کپچای ریاضی self-hosted** با کلید در تنظیمات (پیش‌فرض خاموش). کپچای خارجی (reCAPTCHA/Turnstile) عمداً رد شد: پروژه CDN ممنوع دارد و اگر اسکریپتشان از ایران باز نشود فرم کاملاً می‌میرد. + `throttle` روی هر چهار مسیر. پاسخ خبرنامه و فرم تماس عمداً شبیه موفقیت است تا ربات دوباره تلاش نکند؛ نبودِ مُهر زمان عمداً «ربات» حساب نمی‌شود تا فرم‌های کش‌شده‌ی قدیمی نشکنند. ۱۵ تست، Pest ۱۰۶۳ سبز — ۲۰۲۶-۱۱-۱۶ (ایرادِ `Undefined array key` ویجت «فرم» که اینجا خارج از scope گزارش شد، در ورودی بعدی رفع شد)
- 🐛 **خانواده‌ی `?:` روی کلید ناموجود در رندرر آرت‌منتور (قانون ۴.۳) — ۱۸ مورد**: `$content['x'] ?: $fallback` نبودِ کلید را نمی‌گیرد (آن کار `??` است) و چون پروژه warning را به exception تبدیل می‌کند، روی سایت زنده ۵۰۰ می‌شود. دیده شد از رندر ویجت «فرم» با محتوای کمینه (`nextBtnBgColor`/`nextBtnTextColor`)؛ audit کل فایل ۱۷ مورد داد (ویدیو، جدول قیمت، نوشته‌ها، دسته‌ها، دکمه‌ها…) و همه به `($x['k'] ?? '') ?:` رفتند — رفتارِ «خالی ⇒ پیش‌فرض» عیناً حفظ شد، فقط حالت «کلید نیست» دیگر پرت نمی‌کند. مورد هجدهم واریانت زیرکانه‌تری بود: `price-table` در **شرطِ** ternary `??` داشت ولی در **شاخه‌ی درستش** نه (`in_array($h['titleTag'] ?? 'h3', …) ? $h['titleTag'] : 'h3'`) ⇒ با نبودِ کلید شرط درست می‌شد و بعد شاخه پرت می‌کرد. ⚠️ **چرا مهم است:** داده‌ی ذخیره‌شده‌ی هر ویجتی که با نسخه‌ی قبلی ساخته شده، فیلدهای تازه را **ندارد** — یعنی این سناریوی مصنوعی نیست. تست رگرسیون هر ۸۱ نوع ویجت را با `content` خالی رندر می‌کند و فهرست نوع‌ها را از خودِ رندرر می‌خواند تا ویجت آینده هم خودکار پوشش بگیرد (ویجت‌های وابسته به Shop کنار می‌روند چون بی‌جدول خطای SQL می‌دهند، نه این باگ). ۴ تست، Pest ۱۰۶۷ سبز — ۲۰۲۶-۱۱-۱۶
- تاریخ انتشار/به‌روزرسانی نوشته و برگه + میان‌برهای ادمین: دو فیلد پویای تازه `jupdated`/`updated` (تاریخ به‌روزرسانی، شمسی و میلادی) برای نوشته/محصول، و **منبع پویای تازه‌ی `pages`** تا همان فیلدها روی برگه هم کار کنند (تاریخ انتشار برگه = `created_at`، تصمیم کاربر: `pages` ستون `published_at` ندارد و اضافه نشد؛ قانون ۴.۵: نویسنده/دسته/قیمت برای برگه خالی برمی‌گردند نه ساختگی). ⚠️ دور اول عمداً loopRecord برای برگه پاس نشد چون ترس از خالی‌شدن متن ثابتِ ویجت‌های دارای `dynamicSource`؛ این بار **شمرده شد**: روی ۶۱ برگه‌ی غیرقالب صفر مورد، و بعد از تغییر، اثر انگشت رندر ۱۲ برگه‌ی زنده هم‌اندازه و هم‌ساختار ماند (۱۱ تا بایت‌به‌بایت؛ دوازدهمی `buy-site` خودش بین دو رندرِ یکسان هم طول متفاوت دارد — مستقل از این تغییر). `published_at` در فرم ویرایش نوشته **قابل ویرایش** شد، عمداً بدون `after:now` (برخلاف `scheduled_at`) چون مقاله‌های مهاجرت‌شده از وردپرس باید تاریخ گذشته بگیرند؛ خالی گذاشتن = دست‌نخورده (نه `null`، وگرنه `jdate` و نقشه‌ی سایت خالی می‌شدند). تاریخ‌های پنل ادمین نوشته/برگه شمسی شدند. نوار ادمین فرانت تا امروز فقط «ویرایش برگه» داشت ⇒ «ویرایش نوشته» + «ویرایش با آرت‌منتور» + «دیدگاه‌های این نوشته» اضافه شد (ترتیب برگه-قبل-از-نوشته عیناً اولویت `PermalinkController`). 🐛 تست گرفت که `module_active()` تنها کافی نیست: ماژول می‌تواند در DB فعال باشد ولی روت‌هایش ثبت نشده ⇒ `route()` پرت می‌کند و چون میدل‌ور نوار همه‌ی Throwable را می‌گیرد **کل نوار بی‌صدا ناپدید می‌شود**؛ بدتر: همین الگو در سایدبار پنل ادمین (`admin.header-builder`/`footer-builder`) **کل پنل را ۵۰۰** می‌کرد ⇒ محافظ `Route::has` در هر ۴ جا. ۱۰ تست، Pest ۱۰۷۷ سبز — ۲۰۲۶-۱۱-۱۶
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
