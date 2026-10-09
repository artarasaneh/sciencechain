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

## تاریخچه‌ی کامل فیچرها و باگ‌ها

⚠️ **این فایل (`CLAUDE.md`) در ابتدای هر session خودکار لود می‌شه — برای
همین روایت کامل/تصمیم‌های معماری/جزئیات تست هر فیچر از اینجا به
`CHANGELOG-ARCHIVE.md` (ریشه پروژه) منتقل شد.** اون فایل برخلاف این یکی
خودکار لود نمی‌شه، فقط با `grep`/جستجوی متنی یا خوندن صریح در دسترسه.

اگه به جزئیات دقیق یک فیچر قدیمی نیاز داری (چرا یک تصمیم گرفته شد، چه
باگی پیدا و چطور رفع شد، چطور تست شد)، اسمش رو از فهرست زیر پیدا کن و
`CHANGELOG-ARCHIVE.md` رو برای همون عنوان جستجو کن.

فهرست زیر فقط **عنوان** ورودی‌های **از ۲۰۲۶-۱۰-۰۴ به بعد** است (بدون هیچ
جزئیاتی)، از جدیدترین به قدیمی‌ترین. ⚠️ عناوین قدیمی‌تر (۲۰۲۶-۰۶ تا ۲۰۲۶-۱۰-۰۳،
196 عنوان) به `CHANGELOG-ARCHIVE.md` زیر «## فهرست عناوین قدیمی (منتقل‌شده از
CLAUDE.md)» منتقل شدن — برای پیدا کردن کاری قدیمی، اول همون‌جا grep کن:

- 🐛 تب «دستیار» (ماژول ai-builder) در پنل آرت‌منتور در ادغام تاریخچه‌ها گم شده بود (ماژول فعال ولی بدون UI) — کد `cdb625a`/`061a106` بازگردانی شد — ۲۰۲۶-۱۰-۰۹
- المان «جستجو» نوارها: «فقط محصولات»، «انتخاب دسته‌بندی» (دسته‌های محصول)، «جستجو ایجکس» (نتایج زنده، تعداد/بدون تصویر/نگهدارنده = کاشی «آیکون پست‌ها»)، پرطرفدارها و نوع «تمام صفحه» (مودال) واقعی شدن — قبلاً فقط UI+ذخیره — ۲۰۲۶-۱۰-۰۹
- منوی نوارها: «جداکننده منو» و متن/آیکون دلخواه «شاخص»/«شاخص داخلی» (پاپ‌آپ ID، قبلاً بی‌اثر) + «شکل» پشت آیتم هاور/صفحه‌ی فعلی (aria-current) — سایت + پیش‌نمایش زنده، هر ۶ نوار — ۲۰۲۶-۱۰-۰۹
- «آیکون» و «زیرنویس» برای آیتم‌های منو (هر دو ویرایشگر منو، رندر مشترک `bs_menu_label_html()` در نوارها/منوی اصلی/موبایل/مگامنو + آینه‌ی پیش‌نمایش؛ کاشی‌های «آیکون‌ها»/«زیرنویس» واقعی شدن) + 🐛 پیش‌نمایش «فهرست‌ها» با ذخیره تازه نمی‌شد — ۲۰۲۶-۱۰-۰۹
- بوت‌استرپ کاستومایزر ‹ «پاورقی ‹ پاورقی (تنظیمات بیشتر)» — جداسازی کامل طبق RULES.md ۴.۱۰ (پنل/JS/PHP/`app/Support/FooterExtra.php`/۲ partial سایت؛ بخش مستقل با رندر واقعی، نه موتور مشترک نوارها؛ ۴ از ۱۰ خروجی بایت‌به‌بایت یکسان + HTML سایت فقط در کد جابه‌جاشده‌ی پیش‌نمایش (مثل header-logo) + hash باندل JS) — ۲۰۲۶-۱۰-۰۸
- بوت‌استرپ کاستومایزر ‹ «پاورقی ‹ پاورقی (نوار پائین)» — جداسازی کامل طبق RULES.md ۴.۱۰ (پنل/JS/PHP؛ نمونه‌ی 'footbtm' موتور مشترک نوارها؛ ۹ از ۱۰ خروجی بایت‌به‌بایت یکسان + HTML کامل کاستومایزر یکسان جز hash باندل JS و یک خط فقط-فاصله) — ۲۰۲۶-۱۰-۰۸
- بوت‌استرپ کاستومایزر ‹ «پاورقی ‹ پاورقی (جداکننده)» — جداسازی کامل طبق RULES.md ۴.۱۰ (پنل/JS/PHP؛ ۳۴/۳۴ بایت‌به‌بایت یکسان + HTML کامل کاستومایزر یکسان جز hash باندل JS؛ رندر/پیش‌نمایش سایت = موتور مشترک جداکننده، فقط در نقشه) + 🐛 کاشی GSE «جداکننده» پاورقی selector نداشت (فقط UI+ذخیره) ⇒ `#bsFooterDivider` در bs_bar_gse_selectors() اضافه شد، سایت + پیش‌نمایش زنده — ۲۰۲۶-۱۰-۰۸
- 🐛 ویجت‌های تعاملی آرت‌منتور (تب/آکاردئون/اسلایدر/شمارنده/ذرات/سبد منو/...) بیرون از صفحه‌ی کامل آرت‌منتور کار نمی‌کردن (الگوهای دلخواه + پاورقی آرت‌منتوری؛ «pbSwitchTab is not defined») ⇒ runtime مشترک (`partials/_runtime_head|_runtime_scripts` آرت‌منتور، منبع واحد با render.blade.php) + `App\Support\BuilderRuntime` (یک‌بار در صفحه، MutationObserver برای <template>های تأخیری، endpoint پیش‌نمایش زنده) — هر دو قالب — ۲۰۲۶-۱۰-۰۸
- المان‌های «فروشگاه (علاقمندی‌ها)/(مقایسه)» نوارها: «نمایش: کشویی» روی همون موتور `BarMiniCart` (مهمان ⇒ دعوت به ورود) + 🐛 شمارنده‌ی «مقایسه» همیشه ۰ بود — ۲۰۲۶-۱۰-۰۸
- 🐛 ویجت «سبد خرید منو» آرت‌منتور: قیمت ردیف «تعداد × جمع ردیف» بود (دوبار ضرب) ⇒ «تعداد × قیمت واحد» — ۲۰۲۶-۱۰-۰۸
- المان «فروشگاه (سبد خرید)» نوارها: گزینه‌ی «نمایش: کشویی» (مینی‌سبد، `App\Support\BarMiniCart` + `/_bsc/mini-cart`، تازه‌سازی با هر باز شدن، پیش‌نمایش زنده) — ویجت آرت‌منتور دست‌نخورده + یافته: قیمت ردیف ویجت «سبد خرید منو» آرت‌منتور دوبار در تعداد ضرب می‌شه (گزارش شد) — ۲۰۲۶-۱۰-۰۸
- موتور مشترک نوارها ‹ المان «منو»: «سطح سوم» (منوی کناری، قبلاً روی سایت گم می‌شد) + «شاخص داخلی» ساخته شدن، با آینه‌ی پیش‌نمایش زنده و کاشی‌های GSE واقعی در هر ۶ نوار — ۲۰۲۶-۱۰-۰۸
- بوت‌استرپ کاستومایزر ‹ «پاورقی ‹ پاورقی (نوار بالا)» — جداسازی کامل طبق RULES.md ۴.۱۰ (پنل/JS/PHP؛ ۲۶/۲۶ بایت‌به‌بایت یکسان، از جمله حالت تأخیر رندر؛ نمونه‌ی 'foottop' موتور مشترک نوارها) + 🐛 یافته: کاشی‌های «طرح منو» بی‌اثر — «مگامنو»/«عنوان»/«شاخص» در هر ۶ نوار به عنصر واقعی وصل شدن (سایت + پیش‌نمایش زنده)؛ ۶ کاشی منو + ۵ کاشی المان بدون عنصر واقعی گزارش شدن — ۲۰۲۶-۱۰-۰۸
- بوت‌استرپ کاستومایزر ‹ «پاورقی ‹ پاورقی (الگوی دلخواه)» — جداسازی کامل طبق RULES.md ۴.۱۰ (پنل/JS/PHP؛ ۲۸/۲۸ بایت‌به‌بایت یکسان + HTML کامل کاستومایزر یکسان جز hash باندل JS؛ رندر/پیش‌نمایش سایت مشترک با «سربرگ ‹ الگوی دلخواه»، فقط در نقشه) + 🐛 resend پیش‌نمایش با ناوبری آیفریم رفع شد + 🐛 برگه‌های «کتابخانه المنتور» در همه‌ی دراپ‌داون‌های الگو هیچی نشون نمی‌دادن (فقط `content` خونده می‌شد) ⇒ موتور مشترک `App\Support\PatternPage` (۷ نقطه + endpoint پیش‌نمایش) — ۲۰۲۶-۱۰-۰۸
- بوت‌استرپ کاستومایزر ‹ پنل (Capture346) — ناحیه‌ی اسکرول هم‌رنگ پنل (قبلاً سفید و شبیه نقص منو) با میله/فلش روشن‌تر (`scrollbar-color` روی `.pbc-panel`) + نوار انتخاب دسکتاپ/تبلت/موبایل ⅔ ارتفاع (۶۲ ← ۴۲px) — ۲۰۲۶-۱۰-۰۸
- بوت‌استرپ کاستومایزر ‹ «سربرگ ‹ عنوان و راهنمای مسیر (جداکننده)» — جداسازی کامل طبق RULES.md ۴.۱۰ (پنل/JS/PHP؛ ۳۴/۳۴ بایت‌به‌بایت یکسان؛ بدون رندر سایت اختصاصی — موتور مشترک جداکننده) + هر ۲ یافته رفع شد، روی پاورقی هم (resend پیش‌نمایش هر دو جداکننده؛ ارتفاع تبلت/موبایل واقعی با @media ۱۰۲۴/۷۶۷، «رنگ ۲/۳» = لایه‌های پشتیِ همون شکل) — ۲۰۲۶-۱۰-۰۸
- بوت‌استرپ کاستومایزر ‹ «سربرگ ‹ عنوان و راهنمای مسیر» — جداسازی کامل طبق RULES.md ۴.۱۰ (پنل/JS/PHP/Support/۲ partial سایت؛ پنل/payload/DB/E2E بایت‌به‌بایت یکسان، HTML سایت فقط در کد جابه‌جاشده‌ی پیش‌نمایش) + هر ۶ یافته رفع شد (resend پیش‌نمایش، پیش‌نمایش فوری انتخاب آیکون، ✕ حذف آیکون‌ها، پیش‌فرض نمایشی جداکننده، «مکان: راهنمای مسیر + عنوان مطالب در بالا» واقعی شد، دراپ‌داون‌های متن‌محور مشترک طبق قانون ۲.۲ تک‌خط با «…») — ۲۰۲۶-۱۰-۰۸
- بوت‌استرپ کاستومایزر ‹ «سربرگ ‹ ثابت (سمت چسبان)» — جداسازی کامل طبق RULES.md ۴.۱۰ (پنل/JS/PHP؛ ۳۶/۳۶ بایت‌به‌بایت یکسان؛ بدون رندر سایت — Honest Gap تأییدشده با تست، با تصمیم کاربر همین‌طور می‌مونه) — ۲۰۲۶-۱۰-۰۸
- 🐛 «سربرگ ‹ ثابت (ناوبری موبایل)» — انتخاب آیکون «باز شدن» و آیکون «موارد» پیش‌نمایش رو فوراً به‌روز نمی‌کرد — هر دو رفع شد — ۲۰۲۶-۱۰-۰۸
- بوت‌استرپ کاستومایزر ‹ «سربرگ ‹ ثابت (ناوبری موبایل)» — جداسازی کامل طبق RULES.md ۴.۱۰ (پنل/JS/PHP/Support/۳ partial سایت؛ پنل/payload/DB/E2E بایت‌به‌بایت یکسان، HTML سایت فقط در کد جابه‌جاشده‌ی پیش‌نمایش) + هر ۲ یافته رفع شد (resend پیش‌نمایش با ناوبری آیفریم، ✕ حذف آیکون «باز شدن») + یافته‌ی جدید گزارش شد (انتخاب آیکون از پیکر پیش‌نمایش رو تا تعامل بعدی به‌روز نمی‌کنه) — ۲۰۲۶-۱۰-۰۸
- 🐛 sync.bat بعد از تغییر package.json گیر می‌کرد (npm ویندوز package-lock.json رو بازنویسی می‌کرد) — `npm ci` + برگردوندن خودکار lock وقتی تنها تغییره — ۲۰۲۶-۱۰-۰۷
- بوت‌استرپ کاستومایزر ‹ «سربرگ ‹ سربرگ (تنظیمات بیشتر)» — جداسازی کامل طبق RULES.md ۴.۱۰ (پنل/JS/PHP/Support/۴ partial سایت؛ پنل/payload/DB/E2E بایت‌به‌بایت یکسان، HTML سایت فقط در کد جابه‌جاشده‌ی پیش‌نمایش) + هر ۵ یافته رفع/ساخته شد (resend پیش‌نمایش، بنر چندخطی مثل سایت، «پیشخوان اضافی» پنل کشویی با زبانه، مداد بنر ← آرت‌منتور، ✕ حذف آیکون بنر، پوشش منو فقط نوارهای سربرگ) — ۲۰۲۶-۱۰-۰۷
- بوت‌استرپ کاستومایزر ‹ «سربرگ ‹ سربرگ (موبایل)» — جداسازی کامل طبق RULES.md ۴.۱۰ (پنل/JS/PHP/Support/۳ partial سایت؛ پنل/payload/DB/E2E بایت‌به‌بایت یکسان، HTML سایت فقط در کد جابه‌جاشده‌ی پیش‌نمایش) + هر ۲ یافته رفع/ساخته شد (resend پیش‌نمایش قبل/بعد و منوی کشویی، دکمه‌ی «آیکون جستجو» واقعی در فرم منوی کشویی) — ۲۰۲۶-۱۰-۰۷
- بوت‌استرپ کاستومایزر ‹ «سربرگ ‹ سربرگ (چسبان)» — جداسازی کامل طبق RULES.md ۴.۱۰ (پنل/JS/PHP/Support/۳ partial سایت؛ پنل/payload/DB/E2E بایت‌به‌بایت یکسان، HTML سایت فقط در کد جابه‌جاشده) + هر ۶ یافته رفع/ساخته شد (resend پیش‌نمایش، نوار بالا فقط خودش، «نوار پائین چسبان» + چیدن چسبان‌ها روی هم، «دلخواه» = موتور الگوی دلخواه، گزینه‌ی «سربرگ اصلی چسبان»، «موبایل چسبان» + ۵ کاشی «طرح» در حالت چسبیده) — ۲۰۲۶-۱۰-۰۷
- 🐛 نمودار داشبورد ادمین به CDN وابسته بود (بدون CDN نمی‌اومد، «Chart is not defined») — Chart.js 4.4.0 از npm با ورودی Vite `admin-dashboard.js` + گزارش بقیه‌ی وابستگی‌های CDN — ۲۰۲۶-۱۰-۰۷
- بوت‌استرپ کاستومایزر ‹ «سربرگ ‹ سربرگ (نوار پائین)» — جداسازی کامل طبق RULES.md ۴.۱۰ (۲۴/۲۴ بایت‌به‌بایت یکسان؛ نمونه‌ی 'bottombar' موتور مشترک نوارها، موتور دست‌نخورده) + 🐛 جای ساخت نوار پائین در پیش‌نمایش (قبل از #bsMobAfter به‌جای بعدش، مثل سایت) رفع شد — ۲۰۲۶-۱۰-۰۷
- بوت‌استرپ کاستومایزر ‹ «سربرگ ‹ سربرگ (اصلی)» — جداسازی کامل طبق RULES.md ۴.۱۰ (۲۴/۲۴ بایت‌به‌بایت یکسان؛ نمونه‌ی 'main' موتور مشترک نوارها، موتور دست‌نخورده) + 🐛 دو باگ موتور مشترک نوارها رفع شد: پیش‌نمایش ناحیه‌های همه‌ی نوارها با ناوبری آیفریم گم می‌شد، نام سایت bs_render_bar با پیش‌نمایش فرق داشت — ۲۰۲۶-۱۰-۰۷
- بوت‌استرپ کاستومایزر ‹ «سربرگ ‹ سربرگ (الگوی دلخواه)» — جداسازی کامل طبق RULES.md ۴.۱۰ (۲۴/۲۴ بایت‌به‌بایت یکسان؛ کد مشترک چندبخشی دست‌نخورده) + 🐛 پیش‌نمایش الگو که با ناوبری آیفریم گم می‌شد رفع شد + «سربرگ چسبان» (قبلاً بی‌اثر) با تصمیم کاربر به سربرگ چسبان دلخواه جدا تبدیل شد — ۲۰۲۶-۱۰-۰۶
- بوت‌استرپ کاستومایزر ‹ «سربرگ ‹ شبکه‌های اجتماعی» — جداسازی کامل طبق RULES.md ۴.۱۰ (۲۴/۲۴ فایل اثبات بایت‌به‌بایت یکسان؛ ۳ دراپ‌داون + ۲ کاشی GSE که بی‌اثر بودن، با تصمیم کاربر واقعی شدن (نوار بالا + منوی موبایل، با پیش‌نمایش زنده)؛ 🐛 پیش‌نمایش زنده‌ی لیست که نبود اضافه شد (commit جدا)؛ درس جدید ۴.۱۰: spread نه Object.assign برای حفظ ترتیب payload) — ۲۰۲۶-۱۰-۰۶
- بوت‌استرپ کاستومایزر ‹ «سربرگ ‹ لوگو» — audit کامل + تست end-to-end واقعی هر ۵ فیلد + ۲ کاشی GSE + ۲ باگ واقعی رفع شد (۱: حذف لوگو/لوگوی جایگزین از DB پاک نمی‌شد — `isset`/`ConvertEmptyStringsToNull`؛ ۲: اندازه/وزن فونت GSE «لوگوی جایگزین» زیر `fw-bold fs-4` با !important خنثی بود) + Honest Gap «افکت شیب» + اولین «جداسازی کامل» طبق قانون جدید RULES.md ۴.۱۰ (پنل/JS/PHP/رندر/پیش‌نمایش هر کدوم فایل خودش + نقشه‌ی فایل‌ها بالای partial پنل؛ اثبات بایت‌به‌بایت بدون تغییر) — ۲۰۲۶-۱۰-۰۶
- ⚡ Setting::get() حافظه‌ی درخواست‌محور (scoped) گرفت — صفحه‌ی اصلی ۶۴۲ ← ۹ کوئری (۶۳۴ کوئری تنظیمات ← ۱)؛ مشکل قدیمی (قبل از جداسازی‌ها هم ۶۲۲ بود) — ۲۰۲۶-۱۰-۰۶
- «Cache Widgets» واقعی شد — کش HTML ابزارک‌ها با کلید اثرانگشت + باطل‌شدن با نوشته/برگه/منو/دسته، ابزارک‌های پویا مستثنا؛ هر ۱۴ فیلد «سرعت و عملکرد» حالا واقعی + یافته‌ی خارج از scope: ۶۴۱ کوئری Setting::get در هر صفحه (گزارش شد) — ۲۰۲۶-۱۰-۰۶
- 🐛 سوییچ‌های «مخفی در دسکتاپ/تبلت/موبایل» آرت‌منتور روی سایت بی‌اثر بودن (رندرر `advanced.hide*` می‌خوند، UI در `advanced.responsive.*` می‌نوشت + CSS بیرون render.blade.php نبود) — رفع شد — ۲۰۲۶-۱۰-۰۶
- «عناصر سازنده صفحه بدون سئو» واقعی شد — سوییچ دستی «رندر با تأخیر (بدون سئو)» روی هر کانتینر آرت‌منتور + runtime ویجت‌های تعاملی با pbOnScope/pbInitScope قابل راه‌اندازی دوباره شد + ۱ باگ خودِ کار (عرض کاروسل) در E2E رفع شد + یافته‌ی خارج از scope (سوییچ‌های مخفی‌سازی واکنشگرا روی سایت بی‌اثرن) — ۲۰۲۶-۱۰-۰۶
- «تب‌های مخفی محصولات» واقعی شد (سرعت و عملکرد ‹ اجزای تأخیر رندر) — محتوای زبانه‌های غیرفعال صفحه‌ی محصول تا اولین تعامل/show.bs.tab، کاملاً جداسازی‌شده — ۲۰۲۶-۱۰-۰۶
- «بخش پست‌های مرتبط» واقعی شد (سرعت و عملکرد ‹ اجزای تأخیر رندر) — ساخت نزدیک دید، بدون CLS (فقط نوشته‌های وبلاگ)، کاملاً جداسازی‌شده — ۲۰۲۶-۱۰-۰۶
- «بخش نظرات پست‌ها» واقعی شد (سرعت و عملکرد ‹ اجزای تأخیر رندر) — ساخت نزدیک دید، بدون CLS، جز وقتی فرم با خطای اعتبارسنجی برگشته، کاملاً جداسازی‌شده — ۲۰۲۶-۱۰-۰۶
- «ناوبری ثابت موبایل» واقعی شد (سرعت و عملکرد ‹ اجزای تأخیر رندر) — صفحه‌ی موبایل فوراً، دسکتاپ (d-lg-none) هرگز، منوی داخلی تا اولین تعامل، کاملاً جداسازی‌شده — ۲۰۲۶-۱۰-۰۶
- 🐛 حلقه‌ی reload بی‌پایان پیش‌نمایش کاستومایزر رفع شد (override خالی «سربرگ ‹ لوگو» + resend بلوک iframe load ⇒ ۵۹ reload در ۲۰ ثانیه؛ حالا fallback سمت کلاینت با `BSC_LOGO_FALLBACK_URL`) — ۲۰۲۶-۱۰-۰۶
- «جعبه تماس سریع» واقعی شد — خودِ جعبه («پاورقی ‹ تنظیمات بیشتر ‹ تماس سریع»، قبلاً فقط UI+ذخیره) ساخته شد + تأخیر رندرش، کاملاً جداسازی‌شده + یافته‌ی خارج از scope: حلقه‌ی reload بی‌پایان پیش‌نمایش کاستومایزر (گزارش شد) — ۲۰۲۶-۱۰-۰۶
- «نوارهای بالا و پایین پاورقی» واقعی شد (سرعت و عملکرد ‹ اجزای تأخیر رندر) — ساخت نزدیک دید، بدون CLS، کاملاً جداسازی‌شده + هسته‌ی مشترک: `bsOnNearViewport` و `bsDelayRefresh` (جزء‌های تأخیری تودرتو) — ۲۰۲۶-۱۰-۰۶
- «ابزارک‌های پاورقی» واقعی شد (سرعت و عملکرد ‹ اجزای تأخیر رندر) — ساخت نزدیک دید (IntersectionObserver)، بدون CLS، کاملاً جداسازی‌شده — ۲۰۲۶-۱۰-۰۶
- «پنل مخفی سربرگ» واقعی شد (سرعت و عملکرد ‹ اجزای تأخیر رندر) — پنل کشویی المان «محتوای کشویی»، کاملاً جداسازی‌شده — ۲۰۲۶-۱۰-۰۶
- «فرم جستجوی سربرگ» واقعی شد (سرعت و عملکرد ‹ اجزای تأخیر رندر) — فقط فرم‌های مخفی، کاملاً جداسازی‌شده — ۲۰۲۶-۱۰-۰۶
- اسکریپت یک‌دستوری همگام‌سازی لوکال (`sync.bat` / `sync.ps1`) — ۲۰۲۶-۱۰-۰۶
- «ابزارک‌های بوم خاموش» واقعی شد — ناحیه‌ی ابزارک جدید `offcanvas` داخل پنل المان «نوار کناری بوم خاموش» + تأخیر رندرش (سرعت و عملکرد)، کاملاً جداسازی‌شده — ۲۰۲۶-۱۰-۰۶
- «متن راهنمای لوگو» واقعی شد (سرعت و عملکرد ‹ اجزای تأخیر رندر) — تأخیر ساخت «شعار لوگو» بدون جابه‌جایی صفحه (CLS صفر)، کاملاً جداسازی‌شده + هسته‌ی مشترک تأخیر رندر (مگامنو هم روش منتقل شد) + ۱ باگ واقعی در خودِ «شعار لوگو» رفع شد — ۲۰۲۶-۱۰-۰۶
- «مگامنو»ی واقعی برای قالب bootstrap-classic + اولین جزء واقعیِ «سرعت و عملکرد ‹ اجزای تأخیر رندر» (مگامنو) — داده + رندر PHP منبع‌واحد (`App\Support\MegaMenu`) + آینه‌ی JS + فیلدهای ویرایشگر منو + تأخیر ساخت تا اولین تعامل، کاملاً جداسازی‌شده + ۲ باگ واقعی خودِ همین کار در تست end-to-end پیدا و رفع شد — ۲۰۲۶-۱۰-۰۶
- بوت‌استرپ کاستومایزر ‹ «سرعت و عملکرد» (عمومی ‹ سرعت و عملکرد) — audit کامل + تست end-to-end واقعی هر ۱۴ فیلد در هر دو جهت، بدون باگ کد (فقط Honest Gap مستند شد: هیچ‌کدوم اثر واقعی روی سایت ندارن) + جداسازی طبق RULES.md ۴.۸ (Blade partial + ۳ متد خصوصی PHP، بدون JS جدا چون GSE_TARGETS نداشت) — ۲۰۲۶-۱۰-۰۶
- بوت‌استرپ کاستومایزر ‹ «آیکون‌های اشتراک‌گذاری» (عمومی ‹ آیکون‌های اشتراک‌گذاری) — audit کامل + تست end-to-end واقعی هر ۵ فیلد + هر ۴ کاشی GSE، بدون باگ کد واقعی (چند یافته‌ی اولیه همه false positive بودن) + ۲ تغییر ظاهری درخواستی (فونت کوچیک‌تر، فاصله کمتر — scoped) + جداسازی طبق RULES.md ۴.۸/۴.۹ (Blade partial + ماژول JS جدا برای GSE_TARGETS + ۳ متد خصوصی PHP) — ۲۰۲۶-۱۰-۰۶
- بوت‌استرپ کاستومایزر ‹ «بارگذاری صفحه» (عمومی ‹ بارگذاری صفحه) — audit کامل + تست end-to-end واقعی هر ۴ فیلد + هر ۲ کاشی GSE، بدون باگ کد (فقط یک Honest Gap مستند شد) + جداسازی طبق RULES.md ۴.۸/۴.۹ (Blade partial + ماژول JS جدا برای GSE_TARGETS + ۳ متد خصوصی PHP) — ۲۰۲۶-۱۰-۰۶
- بوت‌استرپ کاستومایزر ‹ «برچسب‌های سئو و عنوان» (عمومی ‹ برچسب‌های سئو و عنوان) — audit کامل + تست end-to-end واقعی هر ۶ فیلد + ۱ باگ واقعی رفع شد (خالی‌کردن «توضیحات کوتاه»/«کلید واژه‌ها» مقدار قدیمی رو از DB پاک نمی‌کرد — همون کلاس باگِ `isset`/`ConvertEmptyStringsToNull`؛ رفع با `array_key_exists`) + کشف و مستندسازی Honest Gap (۳ دراپ‌داون تگ HTML فقط UI+ذخیره‌ن، در مقابل سوییچ/توضیحات/کلیدواژه که واقعاً meta description/keywords رو کنترل می‌کنن) + جداسازی طبق RULES.md ۴.۸ (Blade partial + ۳ متد خصوصی PHP، بدون JS جدا چون GSE_TARGETS نداشت) — ۲۰۲۶-۱۰-۰۶
- بوت‌استرپ کاستومایزر ‹ «پیغام کوکی» (عمومی ‹ پیغام کوکی) — audit کامل + تست end-to-end واقعی + ۱ باگ واقعی رفع شد (پیش‌نمایش زنده با ناوبری داخل آیفریم گم می‌شد — همون کلاس باگِ «طرح‌بندی»، RULES.md ۴.۱؛ در همین audit یک `change` listener تکراری هم پیدا و در یکی ادغام شد) + جداسازی طبق RULES.md ۴.۸ (Blade partial + ۳ متد خصوصی PHP، بدون JS جدا چون GSE_TARGETS نداشت) — ۲۰۲۶-۱۰-۰۶
- بوت‌استرپ کاستومایزر ‹ «ماوس جادویی» (عمومی ‹ ماوس جادویی) — audit کامل + تست end-to-end واقعی هر ۲۵ فیلد + ۲ باگ واقعی رفع شد (۱: رفت‌وبرگشت گرد-شده‌ی HEX→HSV→HEX در موتور مشترک `color-picker.js` مقدار دقیق رنگ رو جابه‌جا می‌کرد — رفع با `state.exactRgb`، با اثر مثبت جانبی روی بقیه‌ی مصرف‌کننده‌های همون فایل مشترک؛ ۲: دکمه‌ی «حذف کل رنگ» مقدار رو از DB پاک نمی‌کرد — همون کلاس باگِ `isset`/`ConvertEmptyStringsToNull` که در «برچسب سفید» پیدا شده بود، رفع با `array_key_exists`) + جداسازی طبق RULES.md ۴.۸ (Blade partial + ۳ متد خصوصی PHP، بدون JS جدا چون GSE_TARGETS نداشت) — ۲۰۲۶-۱۰-۰۶
- بوت‌استرپ کاستومایزر ‹ «برچسب سفید» (عمومی ‹ برچسب سفید) — audit کامل + تست end-to-end واقعی هر ۲۲ فیلد + ۱ باگ واقعی رفع شد (خالی‌کردن فیلد متنی/تصویری و ذخیره، مقدار قدیمی رو از DB پاک نمی‌کرد — میدلور `ConvertEmptyStringsToNull` + `isset(null)===false`؛ رفع با `array_key_exists`) + یافته‌ی خارج از scope گزارش شد (همین الگوی باگ در ۲۱۷ جای دیگه‌ی کنترلر) + جداسازی طبق RULES.md ۴.۸ (Blade partial + ۳ متد خصوصی PHP، بدون JS جدا چون GSE_TARGETS نداشت) — ۲۰۲۶-۱۰-۰۶
- بوت‌استرپ کاستومایزر ‹ «صفحه خطا ۴۰۴» (عمومی ‹ صفحه خطا ۴۰۴) — audit کامل + تست end-to-end واقعی هر ۲ فیلد + ۱ باگ واقعی پیش‌نمایش زنده رفع شد + جداسازی طبق RULES.md ۴.۸ (Blade partial + ۳ متد خصوصی PHP، بدون JS جدا چون GSE_TARGETS نداشت) — ۲۰۲۶-۱۰-۰۶
- بوت‌استرپ کاستومایزر ‹ «رنگ‌ها و طرح‌ها» (عمومی ‹ رنگ‌ها و طرح‌ها) — audit کامل + تست end-to-end واقعی هر ۱۴ فیلد + ۱ باگ واقعی رفع شد («نوار کناری» selector تهی بود، پیش‌نمایش زنده و رندر واقعی هیچ‌کدوم کار نمی‌کردن) + جداسازی طبق RULES.md ۴.۸/۴.۹ (Blade partial + ماژول JS جدا برای GSE_TARGETS + ۳ متد خصوصی PHP) — ۲۰۲۶-۱۰-۰۴
- بوت‌استرپ کاستومایزر ‹ «طرح‌بندی» (عمومی ‹ طرح‌بندی) — audit کامل + تست end-to-end واقعی هر ۷ فیلد + ۱ باگ واقعی رفع شد (پیش‌نمایش زنده‌ی سه فیلد با ناوبری داخل آیفریم گم می‌شد) + جداسازی طبق RULES.md ۴.۸ (Blade partial + ۳ متد خصوصی PHP، بدون JS جدا چون GSE_TARGETS نداشت) — ۲۰۲۶-۱۰-۰۴
- بوت‌استرپ کاستومایزر ‹ «تایپوگرافی» — audit کامل + تست end-to-end واقعی، بدون باگ کد در خودِ فیچر + یک تغییر ظاهری (اندازه فونت متن راهنما) + جداسازی طبق RULES.md ۴.۸ (Blade partial + ۲ متد خصوصی PHP + ماژول JS جدا برای GSE_TARGETS) — ۲۰۲۶-۱۰-۰۴
- نوار ادمین سراسری ‹ 🐛 باگ واقعیِ گزارش‌شده از یک چت دیگه رفع شد: `InjectAdminToolbar`'s فراخوانیِ دومِ `setContent()` رفرنس `$response->original` (View اصلی) رو overwrite می‌کرد و `assertViewIs()` تست‌ها رو می‌شکست — بدون اثر روی کاربر واقعی — ۲۰۲۶-۱۰-۰۴
- بوت‌استرپ کاستومایزر ‹ «تنظیمات برگه خانه» — audit کامل + تست end-to-end واقعی، بدون باگ کد در خودِ فیچر (۱ یافته‌ی خارج از scope در میدلور نوار ادمین گزارش شد) + جداسازی طبق RULES.md ۴.۸ (Blade partial + ۳ متد خصوصی PHP، بدون JS جدا چون GSE_TARGETS نداشت) — ۲۰۲۶-۱۰-۰۴
- بوت‌استرپ کاستومایزر ‹ «هویت سایت» — audit کامل + تست end-to-end + ۴ باگ واقعی در پیش‌نمایش زنده رفع شد + جداسازی طبق RULES.md ۴.۸ (Blade partial + ۳ متد خصوصی PHP، بدون JS جدا چون GSE_TARGETS نداشت) — ۲۰۲۶-۱۰-۰۴
- بوت‌استرپ کاستومایزر ‹ «CSS اضافی» — audit کامل + تست end-to-end، بدون باگ کد + جداسازی طبق RULES.md ۴.۸ (Blade partial + ۳ متد خصوصی PHP، بدون JS جدا چون GSE_TARGETS نداشت) — ۲۰۲۶-۱۰-۰۴
- نوار ادمین سراسریِ فرانت‌اند ‹ معماری از `@include` توی layout به middleware (`InjectAdminToolbar`) تغییر کرد تا واقعاً مستقل از هر تمی کار کنه + 🐛 رفع باگ تزریق در جای غلط (regex کامنت JS رو با تگ واقعی `<body>` اشتباه می‌گرفت) — ۲۰۲۶-۱۰-۰۴ (ادامه فوری)
- آرت‌منتور ‹ 🐛 باگ واقعی رفع شد: undo/redo/تاریخچه دیتا رو درست عوض می‌کردن ولی کانواس remount نمی‌شد (ریشه: pbMountNode/pbNodeScope رفرنس یک‌باره؛ رفع با renderGen توی :key سطح ریشه) — ۲۰۲۶-۱۰-۰۴ (ادامه فوری)
- آرت‌منتور ‹ پنل «تاریخچه» (Capture342/Elementor-parity) جایگزین دکمه‌های واگرد/تکرار — هر اکشن یک ردیف برچسب‌دار، کلیک چند مرحله یک‌جا برمی‌گردونه — ۲۰۲۶-۱۰-۰۴ (ادامه فوری)
- آرت‌منتور ‹ حذف کامل autoSave خودکار به DB (۳ راند — راند اول/دوم دو مسیر رو از قلم انداختن/اشتباه رفع کردن، راند سوم منبع واقعی `saveHistory()`'s `this.save()` روی هر اکشن ساختاری رو کاملاً حذف کرد) + localStorage draft + ۳ آیتم جدید تولبار — ۲۰۲۶-۱۰-۰۴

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

> جزئیات کامل BUG-06/07/08 و BUG-09 → `CHANGELOG-ARCHIVE.md` زیر «[منتقل‌شده ۲۰۲۶-۱۰-۰۹] جزئیات BUG-06/07/08 و BUG-09».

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
