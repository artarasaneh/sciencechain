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
- **نقشه‌ی مستندات** (فقط `CLAUDE.md` خودکار لود می‌شه؛ بقیه رو وقتی لازمه بخون/grep کن):
  `RULES.md` = قوانین ثابت؛ `docs/ARCHITECTURE.md` = layoutها، فایل‌های کلیدی، CSS
  fixها، نکات فنی کامل، جدول BUGها؛ `docs/bootstrap-customizer-map.md` = فایل‌های
  قالب/کاستومایزر؛ `CHANGELOG-ARCHIVE.md` = روایت کامل هر فیچر/باگ (فقط grep).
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

- بوت‌استرپ کاستومایزر ‹ «ابزارک‌ها ‹ فیلتر محصولات بر اساس قیمت» — بیست‌ویکمین نوع ظاهری واقعی شد: فرم کمینه/بیشینه‌ی واقعی (نه اسلایدر — تم فعال bootstrap-classic فاقد کتابخانه‌ی اسلایدره، باگ‌های باز #۳؛ تفسیر گزارش‌شده: دقیقاً همون fallback واقعیِ ووکامرس بدون JS، و عیناً همون نام‌پارامترها/الگوی فرم `price_min`/`price_max`ی ماژول Aggregator این پروژه برای همین مفهوم) که به `shop.index?price_min=&price_max=` سابمیت می‌شه ‹ عیناً تکرار همون الگوی «فیلتر محصولات بر اساس امتیاز»: یک query param جدید (`price_min`/`price_max`) مستقیم به `ShopController::index()` اضافه شد (روی ستون معمولیِ `price`، نه آلیاس `withAvg`، پس اینجا `having()` اصلاً لازم نبود و مشکلی هم نداشت) ‹ placeholder فیلدهای کمینه/بیشینه از `min(price)`/`max(price)` **واقعیِ** محصولات منتشرشده پر می‌شن (نه بازه‌ی حدسی)؛ Honest Gap: اگه هیچ محصول منتشرشده‌ای نباشه، کل ابزارک رندر نمی‌شه ‹ hidden-inputهای تودرتو برای حفظ بقیه‌ی فیلترهای فعال عیناً از همون الگوی موجودِ فرم «مرتب‌سازی» صفحه‌ی فروشگاه reuse شد ‹ طبق عکس ۱۵۸ (همون مرجع «فیلتر محصولات بر اساس امتیاز»): فقط «عنوان» تک‌خطی + ۴ سوییچ مشترک، عیناً الگوی «اطلاعات» ‹ طبق RULES.md ۴.۱۰ از اول در `sections/widgets/product-price-filter.js` جدا ساخته شد — ۴۰۷/۴۰۷ Pest (۷ تست جدید WidgetProductPriceFilter + ۵ تست جدید فیلتر واقعی ShopController) + E2E واقعی (Playwright: سه محصول واقعی با قیمت ۵هزار/۵۰هزار/۵۰۰هزار seedشدن، placeholder فیلدها دقیقاً همون کمینه/بیشینه‌ی واقعی رو نشون داد، سابمیت واقعی فرم با بازه‌ی ۱۰هزار-۱۰۰هزار صفحه‌ی فروشگاه واقعی رو فیلتر کرد و فقط محصول میانی رو نشون داد) — ۲۰۲۶-۱۰-۱۲
- بوت‌استرپ کاستومایزر ‹ «ابزارک‌ها ‹ فیلتر محصولات بر اساس امتیاز» — بیستمین نوع ظاهری واقعی شد: دقیقاً مثل ویجت Filter Products by Rating خودِ ووکامرس — لینک‌های واقعی «۵ ستاره و بالاتر» تا «۱ ستاره و بالاتر»، هرکدوم به `shop.index?min_rating=N` ‹ برای اولین‌بار در این خانواده‌ی ابزارک‌ها، فیلتر واقعی سمت `ShopController::index()` قبلاً اصلاً وجود نداشت — یک query param جدید (`min_rating`) عمداً به کنترلر اضافه شد (مکانیکی/مستقیم، نه یک تصمیم دیزاینی، عیناً همون الگوی اضافه‌کردن `published_month`/`published_day` برای «بایگانی‌ها»/«تقویم») ‹ 🐛 پیدا و رفع شد (در همون commit): اولین پیاده‌سازی از `having('rating_avg', ...)` روی ستون آلیاس `withAvg` استفاده کرد که روی SQLite با خطای «HAVING clause on a non-aggregate query» می‌شکست (چون `paginate()` کوئری رو توی یک subquery بدون بقیه‌ی ستون‌ها می‌پیچه) — دقیقاً همون کلاس باگِ قبلاً‌پیداشده‌ی `having()`/`withCount` در این پروژه؛ با یک `whereRaw` subquery همبسته (عیناً همون تکنیک واقعیِ `sort=top-rated` چند خط پایین‌تر در همون فایل) رفع شد، پرتابل بین SQLite/MySQL ‹ طبق عکس ۱۵۸: ساده‌ترین ابزارک این خانواده — فقط «عنوان» تک‌خطی + ۴ سوییچ مشترک، بدون هیچ فیلد تنظیماتی دیگه (عیناً الگوی «اطلاعات») ‹ Honest Gap گزارش‌شده: هیچ seederای توی این پروژه نظر تأییدشده‌ی واقعی نمی‌سازه، پس روی یک نصب تازه این ابزارک کاملاً خالی رندر می‌شه تا اولین نظر واقعی تأیید بشه — نه یک باگ، رفتار صادقانه‌ی مورد انتظار ‹ طبق RULES.md ۴.۱۰ از اول در `sections/widgets/product-rating-filter.js` جدا ساخته شد — ۳۹۵/۳۹۵ Pest (۷ تست جدید WidgetProductRatingFilter + ۳ تست جدید فیلتر واقعی ShopController) + E2E واقعی (Playwright: دو محصول واقعی با نظر تأییدشده‌ی ۵ و ۲ ستاره seedشدن، ویجت لینک‌های درست با شمارش درست نشون داد، کلیک واقعی روی لینک «۵ و بالاتر» صفحه‌ی فروشگاه واقعی رو با `min_rating=5` بارگذاری کرد و فقط محصول ۵ستاره رو نشون داد، محصول ۲ستاره صحیح حذف شد) — ۲۰۲۶-۱۰-۱۲
- بوت‌استرپ کاستومایزر ‹ «ابزارک‌ها ‹ فهرست محصولات اخیراً مشاهده شده» — نوزدهمین نوع ظاهری واقعی شد: به‌جای ساخت یک ردیاب موازی، عیناً همون سازوکار واقعیِ از‌قبل‌موجودِ «اخیراً مشاهده‌شده»ی صفحه‌ی تک‌محصول reuse شد — کلید سشن `bs_recent_products` (آرایه‌ی شناسه‌ی محصول، جدیدترین اول، سقف ۱۲ تا) که `ShopController::show()` برای هر بازدیدکننده‌ای (مهمان یا وارد‌شده، بدون DB) از قبل پر می‌کنه؛ `App\Support\WidgetRecentlyViewed` فقط همون داده‌ی واقعی رو برای یک widget-zone دلخواه می‌خونه و مرتب‌سازی اصلی رو با همون ترفند `array_search`ی خودِ پروژه (در `ShopController::show()`/`BarMiniCart::compare()`) حفظ می‌کنه ‹ مارک‌آپ ردیف محصول عیناً از «فهرست محصولات»/«سبد خرید کشویی» (`.bsc-mc-*`) reuse شد، بدون CSS جدید ‹ طبق عکس ۱۵۷: پنل بسیار ساده‌تر از «فهرست محصولات»ه، فقط «عنوان»/«تعداد محصولات برای نمایش» هر دو تک‌خطی (بدون دراپ‌داون/چک‌باکس) + ۴ سوییچ مشترک ‹ طبق RULES.md ۴.۱۰ از اول در `sections/widgets/recently-viewed.js` جدا ساخته شد — ۳۸۵/۳۸۵ Pest (۶ تست جدید WidgetRecentlyViewed) + E2E واقعی (Playwright: بازدید واقعی و پیاپی از ۳ محصول واقعی → افزودن واقعی ابزارک → رندر واقعی هوم‌پیج دقیقاً همون ۳ محصول رو به ترتیب جدیدترین‌اول نشون داد؛ یک context کاملاً تازه‌ی مهمان بدون هیچ بازدیدی، طبق RULES.md ۴.۵ ویجت رو با فهرست خالی/بدون placeholder جعلی نشون داد) — ۲۰۲۶-۱۰-۱۲
- بوت‌استرپ کاستومایزر ‹ «ابزارک‌ها ‹ فهرست محصولات» — هجدهمین نوع ظاهری واقعی شد: فهرست واقعی `App\Support\WidgetProductsList` روی `Modules\Shop\Models\Product` (ردیف‌های تصویر+عنوان+قیمت با کلاس‌های `.bsc-mc-*` عیناً «سبد خرید کشویی»، بدون CSS جدید) ‹ همه‌ی فیلترها/مرتب‌سازی‌ها از روی ستون/اسکوپ‌های واقعیِ همون مدلی که `ShopController::index` خودش استفاده می‌کنه (RULES.md ۴.۵، بدون معیار جعلی): «محصولات برجسته»=`is_featured`، «محصولات در فروش ویژه»=`scopeOnSale` (`compare_price`>`price`)، «فروش ویژه» در مرتب‌سازی=عیناً فرمول درصد تخفیفِ `ShopController::index`؛ تفسیر گزارش‌شده برای «نمایش محصولات مخفی»: این پروژه ستون/وضعیت «مخفی» جدا نداره، تنها گیت واقعیِ «قابل‌مشاهده» `status=published`+`published_at` است، پس این چک‌باکس دقیقاً همین گیت رو کنترل می‌کنه ‹ 🐛 در حین ساخت پیدا و رفع شد (در همون commit، چون کد خودِ همین ابزارک بود): فرمول درصد تخفیف روی SQLite (محیط تست) به‌خاطر تقسیم عدد صحیح/عدد صحیح همیشه ۰ می‌شد (ترتیب واقعی گم می‌شد) — روی MySQL/production این باگ بی‌اثره (تقسیم آنجا خودش float برمی‌گردونه)؛ با ضرب در `1.0` در فرمول SQL رفع شد ‹ طبق عکس ۱۵۶: «عنوان»/«تعداد محصولات برای نمایش» هر دو تک‌خطی (عیناً متن دقیق کاربر)، «نمایش»/«مرتب‌سازی بر اساس»/«ترتیب» هر سه دراپ‌داون استک‌شده، ۲ چک‌باکس هرکدوم روی خط خودش، ۴ سوییچ مشترک ‹ طبق RULES.md ۴.۱۰ از اول در `sections/widgets/product-list.js` جدا ساخته شد — ۳۷۹/۳۷۹ Pest (۱۲ تست جدید WidgetProductsList، شامل تست فرمول تخفیف پساز رفع باگ) + E2E واقعی (Playwright: جریان «+ اضافه کردن ابزارک»، اسکرین‌شات پنل منطبق با عکس مرجع، فیلتر «همه محصولات» محصول پیش‌نویس رو صحیح مستثنا کرد، فیلتر «محصولات برجسته» فقط محصول برجسته‌ی واقعی رو نشون داد، همه روی هوم‌پیج واقعی با ۵ محصول seedشده) — ۲۰۲۶-۱۰-۱۲
- بوت‌استرپ کاستومایزر ‹ «ابزارک‌ها ‹ فهرست راهبردی» — هفدهمین نوع ظاهری واقعی شد: دراپ‌داون «انتخاب فهرست» با گزینه‌های واقعیِ جدول `menus` (`window.pbcCustomMenus`، همون منبع «منوی دلخواه»)؛ رندر سایت و منطق درخت عیناً از «منوی دلخواه» (`App\Models\Menu` + همون تابع بازگشتی رندر، کلاس‌های `.pbc-cm-*` بدون CSS جدید) — بدون رندرر موازی ‹ طبق عکس ۱۵۵: پنل خیلی ساده‌تر از «منوی دلخواه»ه، فقط «عنوان» تک‌خطی + «انتخاب فهرست» + ۴ سوییچ مشترک (بدون «طرح»/«غیرفعال‌کردن استایل پیش‌فرض»/آیکون‌ها‌ی «منوی دلخواه» — همیشه چیدمان عمودی با استایل پیش‌فرض) ‹ تفسیر گزارش‌شده (نه حدس): «منوی موبایل/منوی اول/منوی دوم» در عکس مرجع نام واقعیِ فهرست‌های از‌قبل‌ساخته‌شده‌ی کاربرن (دقیقاً همون تصمیم تثبیت‌شده‌ی «منوی دلخواه» با AskUserQuestion: لیست پویای واقعی، نه گزینه‌ی هاردکد)؛ placeholder «— گزینش —» عیناً متن عکس مرجع ‹ طبق RULES.md ۴.۱۰ از اول در `sections/widgets/nav-menu.js` جدا ساخته شد — ۳۶۷/۳۶۷ Pest سبز (بدون تست جدید، منطق رندر کاملاً روی `Menu`/الگوی «منوی دلخواه»ی از قبل تست‌شده سوار شد) + E2E واقعی (Playwright: جریان «+ اضافه کردن ابزارک»، دراپ‌داون با فهرست‌های واقعی seedشده (منوی اصلی سایت/هدر/فوتر)، انتخاب و ذخیره‌ی واقعی، و رندر واقعی لینک‌های منو روی هوم‌پیج منتشرشده) — ۲۰۲۶-۱۰-۱۲
- بوت‌استرپ کاستومایزر ‹ «ابزارک‌ها ‹ فیلم» — شانزدهمین نوع ظاهری واقعی شد: دکمه‌ی «افزودن فیلم» (عیناً الگوی «تصویر»/«صوت»، عکس ۱۵۱) که فایل ویدیویی انتخاب‌شده **بالای همین دکمه** به‌صورت `<video controls>` نمایش داده می‌شه ‹ تکرار همون تصمیم معماری additive «صوت» (دیگه فورک جدیدی نبود): پیکر مشترک `window.openMediaPicker` با `type: 'video'` گسترش یافت — `MediaService::uploadVideo()` جدید عمداً فقط mp4/webm/ogg قبول می‌کنه (تفسیر گزارش‌شده، نه حدس: فقط فرمت‌هایی که واقعاً توی `<video>` بومی مرورگرهای اصلی پخش می‌شن؛ قبول avi/wmv/flv یعنی فایل آپلود می‌شه ولی پخش نمی‌شه، یک Honest Gap پنهان طبق RULES.md ۴.۵)، حداکثر ۱۰۰ مگابایت، بدون thumbnail ‹ طبق RULES.md ۴.۱۰ از اول در `sections/widgets/video.js` جدا ساخته شد؛ CSS جدید `.pbc-video-upload-btn`/`.pbc-video-widget-preview` — ۳۶۷/۳۶۷ Pest سبز (بدون تست جدید، عیناً صوت/سبد خرید/تصویر) + E2E واقعی (Playwright: جریان «+ اضافه کردن ابزارک»، اسکرین‌شات پنل منطبق با الگوی «تصویر»/«صوت»، مودال با عنوان «انتخاب فیلم» تأیید مسیر `type=video`، آپلود واقعی mp4 + پیش‌نمایش `<video>` با src واقعی، ذخیره‌ی واقعی DB، و رندر واقعی `<video>` روی هوم‌پیج منتشرشده) — ۲۰۲۶-۱۰-۱۲
- بوت‌استرپ کاستومایزر ‹ «ابزارک‌ها ‹ صوت» — پانزدهمین نوع ظاهری واقعی شد: دکمه‌ی «افزودن صوت» (عیناً الگوی «تصویر»، عکس ۱۵۱) که فایل صوتی انتخاب‌شده **بالای همین دکمه** به‌صورت `<audio controls>` نمایش داده می‌شه ‹ چون `window.openMediaPicker` (پیکر مشترک رسانه) قبلاً کاملاً مخصوص تصویر بود (UI + بک‌اند، فقط jpg/png/gif/webp/svg)، طبق RULES.md ۱.۱ از کاربر پرسیده شد پیکر مشترک additive گسترش پیدا کنه یا پیکر جدا ساخته بشه — کاربر گسترش additive رو انتخاب کرد: `MediaController::picker()`/`store()` و `_media-picker.blade.php` حالا پارامتر `type` می‌گیرن (پیش‌فرض `'image'`، رفتار قبلی کاملاً دست‌نخورده)، `MediaService::uploadAudio()` جدید (mp3/wav/ogg/m4a/flac/aac، حداکثر ۲۰ مگابایت، بدون thumbnail) ‹ طبق RULES.md ۴.۱۰ از اول در `sections/widgets/audio.js` جدا ساخته شد؛ CSS جدید `.pbc-audio-upload-btn`/`.pbc-audio-widget-preview` — ۳۶۷/۳۶۷ Pest سبز (بدون تست جدید، عیناً سبد خرید/تصویر) + E2E واقعی (Playwright: جریان «+ اضافه کردن ابزارک»، اسکرین‌شات پنل منطبق با الگوی «تصویر»، مودال با عنوان «انتخاب صوت» تأیید مسیر `type=audio`، آپلود واقعی mp3 + پیش‌نمایش `<audio>` با src واقعی، ذخیره‌ی واقعی DB، و رندر واقعی `<audio>` روی هوم‌پیج منتشرشده) — ۲۰۲۶-۱۰-۱۲
- بوت‌استرپ کاستومایزر ‹ «ابزارک‌ها ‹ سبد خرید» — چهاردهمین نوع ظاهری واقعی شد: محتوای کاملاً واقعی از همون منبع تست‌شده‌ی «سبد خرید کشویی» نوار سربرگ/پاورقی (`App\Support\BarMiniCart::inner()`، بدون رندرر موازی) — آیتم‌های واقعی سبد با تصویر/نام/تعداد×قیمت، جمع کل، دکمه‌های «مشاهده سبد خرید»/«تسویه حساب»، یا پیام صادقانه‌ی «سبد خرید شما خالی است» ‹ طبق عکس ۱۵۴: «عنوان» تک‌خطی + یک چک‌باکس («اگر سبد خرید خالی بود مخفی شود») + ۴ سوییچ مشترک؛ وقتی فعاله و سبد واقعاً خالیه، کل ویجت (نه فقط محتوا) حذف می‌شه ‹ طبق RULES.md ۴.۱۰ از اول در `sections/widgets/cart.js` جدا ساخته شد — ۳۶۷/۳۶۷ Pest سبز (بدون تست جدید، چون منطق کاملاً روی `BarMiniCart`ی از قبل تست‌شده سوار شد) + E2E واقعی (Playwright: جریان «+ اضافه کردن ابزارک»، اسکرین‌شات پنل منطبق با عکس مرجع، سبد خالی با پیام صادقانه، افزودن واقعی محصول به سبد از طریق endpoint واقعی و نمایش صحیح آیتم/قیمت/جمع، و حذف کامل ویجت برای یک کاربر مهمانِ با سبد واقعاً خالی وقتی چک‌باکس فعاله) — ۲۰۲۶-۱۰-۱۲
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
