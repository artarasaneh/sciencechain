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

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-21، ادامه ۱۳) — ✅ حذف بخش‌های عمومی/کانتینری از تب استایل ویجت Heading

کاربر گفت باید همون موقع که تب Style اختصاصی heading رو می‌ساختم، بخش‌های
عمومی/مشترک با کانتینر رو هم حذف می‌کردم — درخواست داد ۵ آکاردئون «پس‌زمینه»،
«روکش پس‌زمینه»، «حاشیه» (شامل «سایه جعبه» تودرتوش)، «جدا کننده»، «رنگ
لینک‌ها» از تب استایل ویجت عنوان حذف بشن.

**پیاده‌سازی**: به‌جای حذف فیزیکی این ۵ بلوک بزرگ (که برای کانتینرها و بقیه‌ی
ویجت‌هایی که هنوز تب Style اختصاصی ندارن، هنوز لازمن)، کل ۵ بلوک (که در
Blade پشت‌سرهم/بدون محتوای نامرتبط بین‌شون بودن) داخل یک
`<template x-if="!(selected.type === 'widget' && selected.widget === 'heading')">`
واحد پیچیده شدن — یعنی فقط برای heading مخفی می‌شن، برای کانتینر و هر ویجت
دیگه (که فعلاً چیزی جز این محتوای مشترک نداره) دقیقاً مثل قبل نمایش داده
می‌شن.

**تست شد**: انتخاب یک ویجت heading → تب استایل فقط «تایپوگرافی»/«سایه متن»
(+ فیلد مستقل Blend Mode) رو نشون می‌ده، هیچ‌کدوم از ۵ تای حذف‌شده نیست؛
انتخاب کانتینر ریشه یا یک ویجت «متن» (که هنوز تب Style اختصاصی نداره) → هر
۵ تا دقیقاً مثل قبل (پس‌زمینه/روکش/حاشیه/جداکننده/رنگ لینک‌ها) نمایش داده
می‌شن، بدون هیچ تغییری.

#### فایل تغییریافته:
- `modules/ArtMentor/Resources/views/index.blade.php`

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-21، ادامه ۱۲) — ✅ تب «استایل» ویجت Heading — پیاده‌سازی Elementor-parity

### وضعیت: اولین ویجتی که تب Style مخصوص به خودش رو داره — کامل، تست‌شده end-to-end

کاربر خواست تب «استایل» واقعی المنتور برای ویجت «عنوان» بررسی و پیاده‌سازی
بشه — به‌جز رنگ (چون رنگ رو در تب «محتوا» نگه می‌داره). ساختار واقعی
المنتور برای Heading Style: رنگ، تایپوگرافی (فونت/سایز/وزن/Transform/
Style/Decoration/Line-Height/Letter-Spacing/Word-Spacing/Font-Family)،
سایه متن، Blend Mode. چون این پروژه فقط فونت Vazirmatn داره (بدون انتخاب
فونت دیگه — قانون سراسری پروژه)، فیلد Font Family از این پیاده‌سازی حذف شد
(irrelevant، نه فراموشی).

#### پیاده‌سازی (اولین بار که یک ویجت محتوای مخصوص به خودش رو در تب Style
   داره — قبلاً این تب فقط محتوای عمومی/مشترک کانتینر (پس‌زمینه/بردر/سایه)
   رو نشون می‌داد، فارغ از نوع انتخاب‌شده):
- **آکاردئون «تایپوگرافی»** (پیش‌فرض باز): اندازه فونت، وزن (۸ سطح:
  نازک(۱۰۰) تا سیاه(۹۰۰)، گسترش‌یافته از ۴ سطح قدیمی)، حالت متن
  (Transform)، سبک فونت (Italic/Oblique)، تزئین متن (Decoration)، ارتفاع
  خط، فاصله حروف، فاصله کلمات — هر ۹ فیلد طبق «قانون تک خطی»؛ ۶ تای اول
  (که واقعاً معنی ریسپانسیو دارن) با `getResponsiveField`/
  `setResponsiveField` سیم‌کشی شدن، ۲ تای باقی (سبک فونت، تزئین متن) ساده
  موندن چون این‌ها معمولاً responsive نمی‌شن
- **آکاردئون «سایه متن»** (پیش‌فرض بسته): توگل فعال + رنگ/تاری/افقی/عمودی
  (همون الگوی «افکت بلوک آشکار» موجود)
- **«حالت ترکیب» (Blend Mode)**: یک فیلد تک‌خطی مستقل (نه توی آکاردئون،
  چون فقط یک فیلده — دقیقاً مثل رفتار خودِ المنتور)، ۱۵ گزینه‌ی استاندارد
  CSS `mix-blend-mode`
- **«اندازه (px)»/«وزن» از تب محتوا حذف و به تب استایل منتقل شدن** — این
  یک جابجایی UI بود، نه تغییر دیتا: هر دو هنوز دقیقاً همون
  `content.fontSize`/`content.fontWeight` قدیمی رو می‌خونن/می‌نویسن، پس
  رندررهای PHP/JS نیازی به تغییر مسیر دیتا نداشتن
- دیتای جدید (`textTransform`, `fontStyle`, `textDecoration`, `lineHeight`,
  `letterSpacing`, `wordSpacing`, `textShadow`, `blendMode`) همه زیر
  `content` (نه یک namespace جدید `style`) — چون heading از قبل همه‌چیزش
  (`text`, `tag`, `color`, `align`, `fontSize`, `fontWeight`) رو زیر
  `content` نگه می‌داشت؛ یکدست نگه داشتن با namespace موجود، نه اختراع یکی
  جدید

#### تست end-to-end (کانواس + رندر واقعی منتشرشده — روش save/publish/fetch
   واقعی، بعد دیتای تست حذف و صفحه به حالت اصلی برگردونده شد):
- تب استایل: هر ۹ فیلد تایپوگرافی، آکاردئون سایه متن، فیلد Blend Mode —
  حاضر و هر کدوم تک‌خطی (ارتفاع ۲۵-۳۴px، لیبل و کنترل هم‌خط)
- `renderWidgetHTML()` (کانواس): با مقداردهی کامل هر ۹ فیلد + سایه فعال،
  خروجی CSS دقیقاً درست بود؛ سوییچ به تبلت با مقدار فونت‌سایز جدا (۲۸ در
  مقابل ۴۸ دسکتاپ) هم مستقل تأیید شد
- **صفحه‌ی واقعی منتشرشده (۱۱۴/`page/14`)**: بعد از save+publish واقعی،
  `fetch` مستقیم HTML نهایی رو گرفت — دقیقاً `<h2 style="...text-transform:
  uppercase;font-style:italic;text-decoration:underline;line-height:1.4;
  letter-spacing:2px;mix-blend-mode:multiply;text-shadow:2px 2px 5px
  #ff0000">` — همه‌چیز صحیح اعمال شده بود؛ `laravel.log` هیچ warning/error
  ای نداشت

#### فایل‌های تغییریافته:
- `modules/ArtMentor/Resources/js/pagebuilder.js`
- `modules/ArtMentor/Resources/views/index.blade.php`
- `modules/ArtMentor/Resources/views/partials/_render_functions.blade.php`

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-21، ادامه ۱۱) — ✅ شروع کار روی تب «محتوای المان» ویجت Heading

کاربر «قانون تک خطی» رو به‌عنوان قانون دائمی گذاشت (مستند شد در بخش «UI /
رنگ‌بندی» بالای همین فایل) و شروع به ادیت ویجت «عنوان» (heading) کرد.

#### تغییرات اعمال‌شده روی تب محتوا (`activeTab==='layout'`) ویجت heading:
1. **«متن عنوان»**: از `<input type="text">` به `<textarea rows="4"
   style="resize:none;min-height:100px">` — بزرگ‌تر مثل باکس‌های «ویژگی‌های
   دلخواه»/«CSS سفارشی» توی تب پیشرفته کانتینر، ولی **بدون قابلیت
   resize دستی** (طبق تأکید صریح کاربر — برخلاف اون دوتا که `resize:vertical`
   دارن)
2. **«تگ HTML»**: به قانون تک خطی تبدیل شد + واقعاً ریسپانسیو شد
   (`getResponsiveField`/`setResponsiveField` روی `content.tag` — همون
   الگوی رایگان کشف‌شده در کارهای قبلی)
3. **«رنگ متن»**: به قانون تک خطی تبدیل شد + همون‌طور ریسپانسیو شد
   (`content.color`)
4. لیبل اولین تب سایدبار برای ویجت‌ها از «محتوا» به «محتوای المان» تغییر
   کرد (`x-text` ternary در `pb-sidebar-tabs`) — طبق درخواست صریح کاربر

#### ⚠️ نکته‌ی معماری کشف‌شده (نه تغییر جدید — فقط audit، برای شفافیت گزارش شد):
زیرساخت «۳ تب برای ویجت‌ها» که کاربر خواست از قبل **وجود داشت** — همون
`activeTab`/`pb-sidebar-tabs` که برای کانتینر استفاده می‌شه (طرح‌بندی/
استایل/پیشرفته) عیناً برای ویجت‌ها هم reuse می‌شه (فقط لیبل تب اول عوض
می‌شه). یعنی سیم‌کشی تب‌زدن نیازی به کار جدید نداشت. **آنچه واقعاً خالی/
عمومی مونده**: تب‌های «استایل» و «پیشرفته» فعلاً محتوای یکسان و container-
محور (پس‌زمینه/بردر/سایه/موشن/CSS سفارشی و...) رو برای هر چیز انتخاب‌شده
نشون می‌دن — چه کانتینر چه ویجت — و هنوز هیچ محتوای مخصوص به «heading»
(یا هر ویجت دیگه) داخل این دو تب curate نشده. این دقیقاً همون آیتم روباپ
قدیمی «Widget Style Tab — هنوز شروع نشده» هست (مستند در بخش «کارهای
باقی‌مانده» / روبمپ این فایل) — کاربر الان رسماً این کار رو شروع کرد، فعلاً
فقط روی تب «محتوا»ی heading.

#### تست:
- تب اول با لیبل «محتوای المان» تأیید شد
- textarea: `resize:none`, `min-height:100px` تأیید شد
- «تگ HTML»/«رنگ متن»: هر دو تک‌خطی (لیبل و کنترل روی یک ردیف، ارتفاع
  ۲۵px/۳۲px) + آیکون ریسپانسیو کنارشون
- تست end-to-end ریسپانسیو: مقدار دسکتاپ (`h1`/`#ff0000`) و تبلت
  (`h3`/`#00ff00`) کاملاً مستقل ذخیره و بازخوانی شدن

#### فایل تغییریافته:
- `modules/ArtMentor/Resources/views/index.blade.php`

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-21، ادامه ۱۰) — ✅ استایل مربعی/بدون‌بردر روی هر ۴۵ آیتم پنل المان‌ها اعمال شد

کاربر صریح خواست: «border کل آیکون‌ها رو حذف کن، تمام استایل‌هایی که به
آیکون‌های ادیت‌شده دادیم رو برای تمام آیکون‌ها اعمال کن» — یعنی همون فرمت
مربعی/بدون‌بردر/بزرگ‌شده‌ی ۱۲ آیتم قبلی، این‌بار روی **هر ۴۵ آیتم** پنل.

#### پیاده‌سازی:
- دو `replace_all` سراسری روی الگوهای دقیق و یکتا: `class="pb-element-item"
  draggable="true"` → با `pb-element-item--tall` اضافه شد (۳۳ مورد باقی‌مونده)؛
  `class="pb-el-icon"><i class=` → با `pb-el-icon--2x` اضافه شد (۳۰ مورد).
  هیچ‌کدوم روی ۱۲ آیتم قبلاً-ادیت‌شده اثر نکرد چون رشته‌ی جستجو دقیقاً همون
  حالت «هنوز کلاس مودیفایر نگرفته» رو می‌گرفت.
- **۳ آیتم با markup غیراستاندارد پیدا و اصلاح شد** (کاروسل تصویر، تغییر
  وضعیت، بیشتر بخوانید) — این‌ها به‌جای الگوی معمول `<span class="pb-el-icon">
  <i>...</i></span>`، یک `<i style="font-size:20px;margin-bottom:4px">` خام
  بدون wrapper داشتن (باقی‌مونده از یک فاز قدیمی‌تر) — پس دو `replace_all`
  بالا اصلاً روشون اثر نمی‌کرد. دستی به همون الگوی استاندارد (wrapper
  `.pb-el-icon.pb-el-icon--2x`) تبدیل شدن تا از قانون یکسان پیروی کنن.
- کلاس‌های مودیفایر (`--tall`/`--2x`) عمداً حذف نشدن حتی با اینکه الان روی
  ۱۰۰٪ آیتم‌ها هستن — چون هنوز مفهوماً «فرمت جدید در برابر قدیم» رو نشون
  می‌دن و merge کردنشون تو کلاس پایه یک ریفکتور اضافه‌ی بدون‌نیاز بود.

#### تست:
- روی هر ۴۵ آیتم پنل (نه فقط چندتای دستی): `--tall`/`--2x` هر دو حاضر،
  `border:none`، باکس دقیقاً مربع (اختلاف عرض/ارتفاع ≤۱px)، بدون overflow —
  صفر استثنا در هر ۵ چک
  (`notTall`/`not2x`/`hasBorder`/`notSquare`/`overflowing` همه آرایه‌ی خالی)
- **یک false-positive تست پیدا شد و رفع شد در حین بررسی**: صدا زدن مستقیم
  `pbFilterElements('کانتینر')` از کنسول بدون ست‌کردن واقعی
  `#pb-element-search.value` هیچ فیلتری اعمال نمی‌کنه — چون
  `pbFilterElements(query)` پارامتر ورودیش رو نادیده می‌گیره و مقدار واقعی
  input رو از DOM می‌خونه (طراحی عمدی از قبل، برای type-as-you-go). با ست
  کردن واقعی `input.value` قبل از فراخوانی، جستجو دقیقاً درست کار کرد — این
  یک محدودیت تست بود، نه باگ واقعی.

#### فایل تغییریافته:
- `modules/ArtMentor/Resources/views/index.blade.php`

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-21، ادامه ۹) — ✅ ۷ آیکون دیگر با همون فرمت مربعی/۲۸px عوض شدن

کاربر ۷ آیکون دیگه رو دونه‌دونه داد تا با همون الگوی «مربعی، بزرگ‌شده» ۵ تای
قبلی (`.pb-el-icon--2x` + `.pb-element-item--tall`) تغییر کنن — بدون تغییر
جدید در CSS، فقط کلاس‌های از قبل تعریف‌شده روی این ۷ آیتم اعمال شدن:
- عنوان (heading) → `mdi-format-title`
- متن (text) → `mdi-text-box-edit`
- ویدیو (video) → `mdi-video-box`
- دکمه (button) → `mdi-button-cursor`
- جداکننده (divider) → `mdi-arrow-split-horizontal`
- فاصله‌گذار (spacer) → `mdi-format-paragraph-spacing`
- آیکون (widget `icon`، توی دسته‌ی «محتوا» نه «ابزارهای اصلی» — تنها آیتمی
  که واقعاً لیبلش «آیکون» بود) → `mdi-emoticon-happy-outline`

جمعاً الان ۱۲ آیکون از ۴۴ تای پنل به فرمت جدید (مربعی ۸۵×۸۵px، بدون بوردر،
۲۸px) تبدیل شدن. تست شد: هر ۷ تا دقیقاً `85×85px`/`28px`، بدون overflow؛
۳ همسایه‌ی دست‌نخورده‌ی همون ردیف‌ها (ویرایشگر متن/HTML/تصویر) هم فقط به
خاطر هم‌ردیفی با یک آیتم بزرگ کشیده‌تر شدن (رفتار طبیعی grid، نه تغییر
واقعی — کلاس آیکون‌شون دست‌نخورده موند). فایل: `index.blade.php`.

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-21، ادامه ۸) — ✅ باکس ۵ آیکون بزرگ‌شده مربعی شد (۸۵×۸۵px)

کاربر گزارش داد باکس این ۵ آیتم (کانتینر/شبکه‌ای/لوگو سایت/منوی ناوبری/نوار
جستجو) مستطیل عمودی به نظر می‌رسه، نه مربع. علتش: با هر بار بزرگ‌کردن آیکون،
فقط `.pb-el-icon--2x` (خودِ آیکون) عوض شده بود، ولی padding/gap عمودی
`.pb-element-item--tall` (باکس بیرونی) از همون مقادیر پایه (`padding:12px 6px
10px`, `gap:6px`) به ارث می‌رفت — با آیکون بزرگ‌تر، ارتفاع کل (آیکون+gap+
لیبل+padding) خیلی سریع‌تر از عرض ثابت گرید (۸۵px) رشد می‌کرد.

رفع: سایز آیکون به ۲۸px (باکس متناسب ۵۱px، همون نسبت ~۰.۵۵) + خودِ
`.pb-element-item--tall` هم `padding:7px 6px` (به‌جای ۱۲/۶/۱۰) و `gap:4px`
(به‌جای ۶px) گرفت — این بار بر خلاف تلاش‌های قبلی، مستقیم روی باکس بیرونی
هم دست برده شد، نه فقط خودِ آیکون. عدد نهایی حساب‌شده تا دقیقاً با عرض ستون
گرید (۸۵px) برابر بشه: `51(آیکون)+4(gap)+14(لیبل)+14(padding)=۸۳~۸۵px`.

تست شد: هر ۵ باکس دقیقاً `85×85px` (مربع کامل، برابر عرض ستون)، گلیف واقعاً
`28px`، بدون overflow؛ ۳۹ آیتم دست‌نخورده هنوز `85×64px` (بدون تغییر، چون
تغییرات فقط روی کلاس‌های modifier `--tall`/`--2x` بود، نه کلاس پایه). فایل:
`index.blade.php`.

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-21، ادامه ۷) — ✅ «المان‌ها» به «ابزارهای اصلی» تغییر نام و به ردیف دوم منتقل شد

دسته‌بندی «المان‌ها» (۹ آیتم: عنوان، متن، ویرایشگر متن، HTML، دکمه، تصویر،
ویدیو، جداکننده، فاصله‌گذار) کامل (لیبل + همه‌ی محتویاتش) از جایگاه سوم به
جایگاه دوم (بلافاصله بعد از «طرح‌بندی»، قبل از «هدر (Header Builder)») منتقل
شد و اسمش به «ابزارهای اصلی» تغییر کرد. ترتیب نهایی: طرح‌بندی → ابزارهای
اصلی → هدر (Header Builder) → رسانه → محتوا → تعاملی → ابزار → تعاملی و
بازاریابی → مطالب و محصولات. تست شد: هر ۹ آیتم همراه لیبل جدید منتقل شدن
(هیچ‌کدوم جا نموند)، دسته‌ی «هدر» (که بلافاصله بعدش بود) دست‌نخورده موند
(همون ۵ آیتم قبلی)، toggle آکاردئون روی لیبل جدید هم درست کار می‌کنه. فایل:
`index.blade.php`.

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-21، ادامه ۶) — ✅ سایز نهایی ۳۴px + ۲ آیکون جدید (منوی ناوبری، نوار جستجو)

- `.pb-el-icon--2x`: `font-size:38→34px`, باکس متناسب `70→62px`
  (همون نسبت ۰.۵۵). `.pb-element-item--tall`: `min-height:112→104px`
  (۶۲+۶+۱۴+۲۲=۱۰۴، دقیق).
- آیکون «منوی ناوبری»: `fa-solid fa-bars` → `mdi mdi-microsoft-xbox-controller-menu`
- آیکون «نوار جستجو»: `fa-solid fa-magnifying-glass` → `mdi mdi-card-search`
- هر دوی این ۲ ویجت هم به کلاس‌های `pb-element-item--tall`/`pb-el-icon--2x`
  ملحق شدن (همون سایز ۳۴px، مثل ۳ تای قبلی). الان ۵ آیکون از ۴۴ تای پنل
  بزرگ‌شده هستن.
- تست شد: هر ۵ آیکون دقیقاً `34px`/باکس `62px`، بدون overflow.
- فایل: `index.blade.php`

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-21، ادامه ۵) — ✅ تنظیم دقیق سایز نهایی ۳ آیکون به ۳۸px

کاربر بعد از رفع باگ گلیف mdi گفت ۴۴px الان زیادی بزرگه، دقیقاً ۳۸px بخواد.
`.pb-el-icon--2x`: `font-size:44px→38px`. باکس هم متناسب کوچیک شد
(`width/height:80px→70px`) تا همون نسبت فونت/باکس اصلی (~۰.۵۵، مثل ۲۲px/۴۰px
قدیمی) حفظ بشه و دور آیکون یک حلقه‌ی خالی بزرگ نمونه. `min-height:112px` روی
`.pb-element-item--tall` دست‌نخورده موند — با محاسبه (۷۰+۶+۱۴+۲۲=۱۱۲) دقیقاً
هنوز جواب می‌ده، تست شد هیچ overflow ای نیست. فایل: `index.blade.php`.

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-21، ادامه ۴) — 🐛 رفع باگ: خودِ گلیف mdi با وجود باکس ۸۰px هنوز کوچیک می‌موند

### مشکل (گزارش کاربر): بعد از رفع قبلی، آیکون‌های کانتینر/شبکه‌ای/لوگو سایت
به‌جای بزرگ‌تر شدن، از بقیه‌ی آیکون‌های پنل **کوچیک‌تر** به نظر می‌رسیدن.

### ریشه:
باکس بیرونی (`span.pb-el-icon.pb-el-icon--2x`) واقعاً `80×80px`/`font-size:44px`
بود (تأیید شده در رفع قبلی) — مشکل جای دیگه‌ای بود. فونت `@mdi/font` خودش یک
قانون سراسری `.mdi { font-size: 14px }` داره که مستقیم روی خودِ `<i>` ست
می‌شه. چون این یک مقدار *صریح* روی خودِ المانه (نه یک مقدار به‌ارث‌رسیده از
والد)، همیشه روی inheritance از `.pb-el-icon`/`.pb-el-icon--2x` غالب می‌شه —
صرف‌نظر از اینکه فونت‌سایز والد چقدر بزرگ باشه. نتیجه: گلیف mdi همیشه فقط
۱۴px رندر می‌شد (اندازه‌گیری شد: `container` glyph فقط `14px`/`14×16px`)، در
حالی که آیکون‌های fa-solid بقیه‌ی پنل (که هیچ font-size خاص خودشون رو ست
نمی‌کنن) عادی از والدشون به ارث می‌برن و درست ۲۲px بودن — پس این ۳ تا مدام
از بقیه کوچیک‌تر به نظر می‌رسیدن، حتی با باکس دو برابر.

### رفع:
یک قانون با specificity بالاتر از `.mdi` تنها (که فقط یک کلاسه) اضافه شد:
`.pb-el-icon i { font-size: inherit; }` — چون این `class + tag` هست
(specificity بالاتر)، روی `.mdi` غالب می‌شه و گلیف رو مجبور می‌کنه اندازه‌ی
واقعی باکس والدش (`.pb-el-icon`/`.pb-el-icon--2x`) رو بگیره، چه mdi باشه چه
fa. چون این قانون فقط داخل `.pb-el-icon` عمل می‌کنه، هیچ‌جای دیگه‌ی استفاده‌ی
mdi توی builder (که جای دیگه‌ای هم هست) تحت‌تأثیر قرار نمی‌گیره.

### تست:
- `getComputedStyle` روی خودِ `<i>` (نه فقط باکس والد) برای هر ۳ تا: حالا
  واقعاً `font-size:44px` و رندر واقعی `44×50px` — دقیقاً ۲ برابر آیکون
  fa-solid دست‌نخورده (`22px`/`28×22px`)
- چک شد هیچ overflow ای هم اتفاق نیفتاده (گلیف بزرگ‌تر هنوز کامل داخل باکس
  ۱۱۲px جا می‌شه)

### فایل تغییریافته:
- `modules/ArtMentor/Resources/views/index.blade.php`

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-21، ادامه ۳) — 🐛 رفع باگ: بزرگ‌کردن global آیکون‌ها کل پنل رو خراب کرده بود

### مشکل (گزارش کاربر با اسکرین‌شات):
در کاری قبل‌تر همین سشن، درخواست کاربر «اندازه آیکون رو حداقل ۲ برابر کن» (بعد
از درخواست تعویض آیکون کانتینر/شبکه‌ای) اشتباه روی کلاس **مشترک** `.pb-el-icon`
اعمال شده بود — یعنی هر ۴۴ آیتم پنل المان‌ها (نه فقط ۳ تایی که تازه کار کرده
بودیم) به ۸۰×۸۰px بزرگ شدن. چون `.pb-element-item` فقط `min-height:64px` داره
(نه بیشتر)، این باعث شد آیکون‌های ۸۰px از باکس ۶۴px‌شون overflow کنن و روی
لیبل/ردیف بعدی بیفتن — دقیقاً همون چیزی که در اسکرین‌شات کاربر دیده می‌شد
(چیدمان کاملاً بهم‌ریخته). کاربر توضیح داد منظورش فقط همون ۳ آیکونی بود که
«تازه کار کرده بودیم» (کانتینر/شبکه‌ای/لوگو سایت)، نه کل پنل — و گفت رفتن سراغ
بقیه‌ی آیکون‌ها یک کار جدا و بعدیه.

### رفع:
- `.pb-el-icon` به اندازه‌ی اصلی (۲۲px/۴۰px، با بوردر) برگشت
- کلاس modifier جدید `.pb-el-icon--2x` (فقط `font-size:44px`, `width/height:80px`,
  `border:none`) فقط روی همون ۳ اسپن آیکون (کانتینر/شبکه‌ای/لوگو سایت) اضافه شد
- **باگ ثانویه‌ی خودم پیدا و رفع شد قبل از commit** (با تست مستقیم
  `getBoundingClientRect`): حتی با اسکوپ‌کردن سایز به فقط ۳ آیتم، خودِ
  `.pb-element-item` (باکس بیرونی) هنوز `min-height:64px` داشت — یعنی
  آیکون ۸۰px هنوز از باکس ۶۴px بیرون می‌زد (`iconRect.height:80` در باکسی با
  `height:64` واقعی، تأیید شده با اندازه‌گیری مستقیم). ریشه: CSS Grid
  auto-row-sizing بر اساس `min-height` *مشخص‌شده‌ی* آیتم حساب می‌کنه، نه روی
  محتوای واقعی رندرشده‌ی یک flex-column فرزندش — پس بزرگ‌کردن فقط آیکون
  (بدون بزرگ‌کردن باکس بیرونی) ردیف grid رو بزرگ نمی‌کنه، فقط آیکون از باکسش
  overflow می‌کنه. رفع شد با کلاس دوم `.pb-element-item--tall { min-height:112px }`
  روی خودِ ۳ تا `<div class="pb-element-item">` (نه فقط اسپن آیکون داخلیش).

### تست:
- `getComputedStyle`/`getBoundingClientRect` روی هر ۳ آیتم: باکس بیرونی
  `112px`، آیکون `80px` کاملاً داخلش جا می‌شه (`iconTop/iconBottom` هر دو
  داخل محدوده‌ی `itemTop/itemBottom`)، لیبل متن هم overflow نداره
- یک آیتم دست‌نخورده (`heading`) چک شد: هنوز دقیقاً `40px`/بوردردار — یعنی
  بقیه‌ی ۴۱ آیکون پنل واقعاً دست‌نخورده موندن
- ردیف مشترک با آیتم بزرگ (مثلاً «لوگو سایت» و «منوی ناوبری» که تصادفاً
  توی یک ردیف grid قرار می‌گیرن): کل ردیف به اندازه‌ی تالیرین آیتم (۱۱۲px)
  بزرگ می‌شه — رفتار طبیعی/قابل‌قبول CSS Grid با آیتم‌های هم‌اندازه‌نشده در
  یک ردیف، نه یک باگ جدید

### فایل تغییریافته:
- `modules/ArtMentor/Resources/views/index.blade.php`

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-21، ادامه ۲) — ✅ آیکون‌های پنل المان‌ها + ویجت لوگو سایت Elementor-parity

### وضعیت: ۳ آیکون تغییر کرد، آیکون‌های پنل ۲ برابر و بی‌بوردر شدن، ویجت «لوگو سایت» بازسازی کامل شد

#### تغییرات آیکون (طبق درخواست مستقیم کاربر):
- کانتینر: `mdi-view-grid-plus-outline` → `mdi-view-grid-plus` (پر، نه outline)
- شبکه‌ای: `mdi-view-grid-outline` → `mdi-view-grid` (پر)
- لوگو سایت: `fa-solid fa-image` → `mdi-food-apple`
- `.pb-el-icon`: `border:1px solid #e2e8f0` حذف شد؛ سایز ۲ برابر
  (`font-size:22px→44px`, `width/height:40px→80px`)

#### بازسازی ویجت «لوگو سایت» — دقیقاً مثل المنتور اصلی:
Audit نشون داد ویجت فعلی این پروژه یک ادغام غلط از **دو ویجت جدای المنتور**
بود: «Site Logo» (فقط لوگو) + «Site Title» (فقط متن نام سایت، یک ویجت کاملاً
جدا در المنتور واقعی). با یک توگل `showSiteName` این دو رو قاطی کرده بود.
برای همسان‌سازی واقعی با رفتار المنتور، ۳ تفاوت رفتاری اصلی رفع شد:

1. **همگام‌سازی خودکار با لوگوی واقعی سایت** — دقیقاً مثل المنتور که کنترل
   تصویرش پیش‌فرض روی یک دیتای پویا («Site Logo» از Customizer) تنظیم شده:
   وقتی کاربر هیچ تصویری صریحاً انتخاب نکرده، ویجت خودکار لوگوی واقعی
   تنظیم‌شده‌ی سایت (`Setting::get('site_logo')`) رو نشون می‌ده — هم توی
   خودِ کانواس ویرایشگر (نه فقط سایت منتشرشده). چون رندرر PHP از قبل این
   fallback رو داشت ولی کانواس JS نداشت (خالی که بود یک باکس placeholder
   نشون می‌داد، نه لوگوی واقعی)، مقدار لوگو از طریق یک پارامتر جدید
   (`siteLogoUrl`) به `pageBuilder()` تزریق شد — از `index.blade.php`
   (`@php`/`try-catch` امن، دقیقاً مثل رندرر) به Alpine پاس داده می‌شه.
2. **Media picker واقعی به‌جای فیلد متنی URL** — همون کامپوننت
   `openMediaPicker()`/`pbUploadFile()` که ویجت «تصویر» ازش استفاده می‌کنه،
   الان برای لوگو سایت هم استفاده می‌شه (دکمه «انتخاب تصویر» + آپلود
   درگ‌اند‌دراپ + پیش‌نمایش)؛ `pbUploadFile()` یک شاخه‌ی جدید
   `type==='site-logo'` گرفت که `widget.content.logoUrl` رو (نه `.src`) ست
   می‌کنه. یک دکمه‌ی «بازگشت به لوگوی پیش‌فرض سایت» (فقط وقتی override صریح
   وجود داره) override رو پاک می‌کنه و برمی‌گردونه به auto-sync.
3. **کنترل لینک Home/Custom/None به‌جای فیلد متنی آزاد** — دقیقاً مثل
   دراپ‌داون لینک واقعی المنتور. سه دکمه (خانه/سفارشی/بدون لینک) روی
   `content.linkType`؛ فقط حالت «سفارشی» فیلد URL رو نشون می‌ده. رندرر PHP:
   `none`→بدون `<a>` (فقط `<img>` خام)، `custom`→`content.link`,
   پیش‌فرض/`home`→`url('/')` واقعی Laravel (نه رشته‌ی ثابت `/`).

**سازگاری عقب‌رو (backward-compat)**: دیتای قدیمی که `showSiteName`/
`siteNameColor` داره (از پیش از این تغییر) هنوز توسط رندرر PHP و تابع کانواس
JS به‌عنوان یک fallback آخر (بعد از auto-sync لوگوی واقعی) پشتیبانی می‌شه —
فقط از UI ویرایشگر (پنل تنظیمات) و از دیفالت ویجت‌های **جدید** حذف شد، دیتای
صفحات قدیمی دست‌نخورده و قابل‌رندر می‌مونه.

#### تست انجام‌شده:
- آیکون‌ها/سایز/بوردر: با `getComputedStyle` روی `.pb-el-icon` تأیید شد
  (`44px`/`80px`/`80px`/`border:0px`)
- پنل تنظیمات لوگو سایت: دکمه «انتخاب تصویر»، گروه دکمه‌ی لینک (سه‌تایی، با
  «خانه» پیش‌فرض فعال)، پیام «لوگویی برای سایت تنظیم نشده» (وقتی نه override
  نه لوگوی واقعی سایت وجود داره) — هر سه با DOM query تأیید شدن
- انتخاب یک تصویر از media picker → `logoUrl` درست ست شد، پیش‌نمایش و دکمه‌ی
  «بازگشت به پیش‌فرض» ظاهر شدن؛ کلیک روی بازگشت → `logoUrl` خالی شد، پیام
  placeholder برگشت
- `renderWidgetHTML()` (کانواس) با ۳ سناریو تست شد: نه override نه سایت‌لوگو
  → placeholder box؛ فقط سایت‌لوگو → `<img>` با اون src؛ override صریح →
  override برنده می‌شه
- **تست end-to-end واقعی روی صفحه ۱۱۴** (save+publish+fetch واقعی، بعد
  دیتای تست حذف و صفحه به حالت اصلی‌اش برگردونده شد — دقیقاً همون روش تست
  BUG-06 قبلی‌تر در همین فایل): هر سه حالت `linkType` روی صفحه‌ی منتشرشده‌ی
  واقعی تأیید شدن — `none`→`<img>` بدون `<a>`، `custom`→
  `<a href="/e2e-custom-link-test">`، `home`→`<a href="http://127.0.0.1:8000">`
  (یعنی `url('/')` واقعی Laravel، نه رشته‌ی ثابت)؛ `storage/logs/laravel.log`
  چک شد، هیچ warning/error ای از این رندر ثبت نشده بود

#### فایل‌های تغییریافته:
- `modules/ArtMentor/Resources/js/pagebuilder.js`
- `modules/ArtMentor/Resources/views/index.blade.php`
- `modules/ArtMentor/Resources/views/partials/_render_functions.blade.php`

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-21، ادامه) — ✅ آکاردئون‌شدن دسته‌های پنل المان‌ها

### وضعیت: هر ۹ دسته‌بندی پنل «لیست المان‌ها» (طرح‌بندی/هدر/المان‌ها/رسانه/محتوا/تعاملی/ابزار/تعاملی و بازاریابی/مطالب و محصولات) حالا باز/بسته‌شو هستن — دقیقاً مثل المنتور

#### تغییرات اعمال‌شده:
1. **آکاردئون‌شدن**: هر ۹ تا `.pb-el-section-label` حالا `onclick="pbToggleSection(this)"` دارن
   + یک آیکون فلش (`fa-solid fa-chevron-down`) کنار متن (با `<span>` دور متن برای
   جدا کردن از آیکون در `justify-content:space-between`). پیش‌فرض باز (فلش رو به
   پایین)؛ کلیک روی عنوان کلاس `pb-collapsed` رو روی خودِ لیبل toggle می‌کنه —
   با CSS، فلش با `transform:rotate(180deg)` (transition نرم ۰.۱۵s) می‌چرخه.
2. **رنگ/خوانایی عنوان‌ها**: `color:#9b9b9b→#475569`, `font-weight:600→700`,
   `font-size:10px→11px` — طبق درخواست مستقیم کاربر برای پررنگ‌تر/خواناتر شدن
3. **یکپارچه‌سازی با جستجوی از قبل موجود**: تابع قدیمی `pbFilterElements` به
   `pbApplyElementsPanel` (یک تابع مشترک) ریفکتور شد که هم فیلتر جستجو هم
   collapse رو با هم مدیریت می‌کنه — منطق: وقتی جستجو فعاله (کاربر چیزی تایپ
   کرده)، collapse نادیده گرفته می‌شه (آیتم‌های داخل یک دسته‌ی بسته هم اگه
   match بشن نشون داده می‌شن — چون بستن یک دسته فقط برای مرور راحت‌تره، نباید
   نتیجه‌ی جستجو رو قایم کنه)؛ وقتی جستجو خالی می‌شه، وضعیت باز/بسته‌ی هر دسته
   (که با کلاس `pb-collapsed` روی خودِ لیبل نگه داشته می‌شه) برمی‌گرده

#### نکته‌ی تست مهم (محدودیت محیط، نه باگ):
   تست اولیه‌ی چرخش فلش با `getComputedStyle(icon).transform` بعد از کلیک،
   حتی با ۵۰۰ میلی‌ثانیه صبر واقعی، همیشه `matrix(1,0,0,1,0,0)` (یعنی چرخش صفر
   درجه، نقطه‌ی شروع transition) نشون می‌داد — نه `matrix(-1,0,0,-1,0,0)`
   (چرخش ۱۸۰ درجه‌ی واقعی). با غیرفعال کردن موقت `transition` (تا مقدار نهایی
   بدون نیاز به پیشرفت انیمیشن فریم‌به‌فریم فوری اعمال بشه)، مقدار درست
   (`matrix(-1,0,0,-1,0,0)`) بلافاصله دیده شد — یعنی خودِ قانون CSS و منطق
   toggle کاملاً درسته. علتِ واقعی: این Browser pane وقتی به‌صورت فعال نمایش
   داده نمی‌شه، فریم‌های compositing/انیمیشن رو پیش نمی‌بره (دقیقاً همون
   محدودیتی که قبلاً برای `IntersectionObserver` مربوط به «انیمیشن ورود» در
   همین فایل مستند شده بود) — پس هر CSS transition ای که از طریق کنسول این
   محیط تست بشه، همیشه در فریم صفر (مقدار شروع) گیر می‌کنه، صرف‌نظر از مدت
   زمان واقعی صبر. **درس تکمیلی**: برای هر تست آینده‌ی یک CSS transition/
   animation در این محیط، یا `transition` رو موقتاً غیرفعال کن تا مقدار نهایی
   فوری قابل‌خوندن باشه، یا صرفاً از طریق code review (نه observation زنده)
   تأیید کن.

#### تست کامل انجام‌شده:
   - رنگ/وزن/سایز فونت لیبل با `getComputedStyle` تأیید شد (`#475569`, `700`,
     `11px`)
   - کلیک روی لیبل «طرح‌بندی» → `pb-collapsed` اضافه شد، هر دو آیتم داخلش
     (کانتینر/شبکه‌ای) `display:none` شدن؛ چرخش فلش با ترفند غیرفعال‌کردن
     transition تأیید شد
   - جستجوی «کانتینر» درحالی‌که دسته بسته بود: لیبل و آیتم «کانتینر» دوباره
     `flex` شدن (جستجو bypass کرد)، آیتم نامرتبط «شبکه‌ای» همچنان `none` موند
   - پاک کردن جستجو: هر دو آیتم به `none` برگشتن (وضعیت بسته‌ی دسته حفظ شد)،
     `pb-collapsed` هنوز روی لیبل بود
   - کلیک دوباره روی لیبل: `pb-collapsed` حذف شد، هر دو آیتم `flex` (باز) شدن

#### فایل تغییریافته:
- `modules/ArtMentor/Resources/views/index.blade.php`

---

## وضعیت فعلی پروژه (آخرین سشن: 2026-08-21) — ✅ ویجت Grid + پالیش پنل المان‌ها

### وضعیت: پنل «لیست المان‌ها» (Elements panel) — آیکون‌های بزرگ‌تر، رنگ هاور آبی برند، ویجت جدید «شبکه‌ای» (Grid)

#### تغییرات اعمال‌شده (این سشن — ۳ کار طبق درخواست کاربر):
1. **بزرگ‌تر شدن آیکون‌های پنل المان‌ها** (`.pb-el-icon` در `index.blade.php`):
   `font-size:18px→22px`, `width/height:36px→40px` — برای وضوح بیشتر
2. **رنگ هاور آیتم‌های پنل به آبی برند** (`.pb-element-item:hover`):
   از بنفش (`#ede9fe`/`#4f46e5`) به آبی برند پروژه — `background:#eaf2fc`,
   `color:#1967d2`, `border-color:#1967d2`, `box-shadow:rgba(25,103,210,0.15)`
   — دقیقاً همون accent اصلی مستند در بخش «UI / رنگ‌بندی» بالای همین فایل
3. **ویجت جدید «شبکه‌ای» (Grid) در پنل المان‌ها**: کشف شد که کل backend این ویجت
   (`defaultGrid()`, `addGrid()`, `gridChooser` state, `GRID_PRESETS` — ۶ پریست،
   `chooseGridPreset()`, و کل UI پاپ‌آپ «POPUP 2B» در `index.blade.php`) از قبل
   ساخته شده بود ولی **هیچ نقطه ورودی‌ای بهش وصل نبود** (`grep` روی
   `gridChooser.open = true` هیچ match ای نداشت) — یعنی این کار صرفاً «سیم‌کشی
   پایانی» بود، نه ساخت از صفر. ۳ تکه اضافه شد:
   - `openGridChooser(parentId=null)` در `pagebuilder.js` — دقیقاً آینه
     `openContainerChooser()`
   - آیتم جدید `<div class="pb-element-item" data-widget-type="grid">` در
     `index.blade.php` (بعد از «کانتینر»)، آیکون `mdi-view-grid-outline`
     (طبق تصمیم قبلی کاربر، `view-grid-plus-outline` برای Container رزرو شده بود)
   - ۳ شاخه جدید در drop handler کانواس (`pagebuilder.js`): `type==='grid'`
     روی کانتینر موجود (باز کردن `openGridChooser`)، `type==='grid'` روی
     کانواس کاملاً خالی (ساخت مستقیم `defaultGrid()` بدون پاپ‌آپ — مثل رفتار
     `container` روی کانواس خالی)، و آپدیت شرط `dragover` تا `'grid'` هم مثل
     `'container'` مستقیم روی `#pb-canvas` قابل drop باشه

#### تست انجام‌شده (از طریق Console، چون Browser pane این محیط قابلیت
   screenshot/click واقعی نداشت — تست‌ها روی دیتای واقعی صفحه ۱۱۴ بدون `save()`
   انجام شدن، بعد با reload صفحه دور ریخته شدن):
   - `openGridChooser(parentId)` → `gridChooser.open=true` با `insertion` درست
   - **نکته تست مهم**: چک کردن `display` واقعی پاپ‌آپ با `getComputedStyle`
     بلافاصله بعد از فراخوانی متد از کنسول، همیشه `none` نشون می‌داد — حتی برای
     پاپ‌آپ Flex (`openContainerChooser`) که از قبل در production تأیید شده بود
     کار می‌کنه. این ثابت کرد مشکل از `x-transition`/تایمینگ فراخوانی مستقیم از
     کنسول (خارج از چرخه event/nextTick طبیعی Alpine) بود، نه یک باگ واقعی —
     چون هر دو پاپ‌آپ (شناخته‌شده-سالم و جدید) دقیقاً همون رفتار رو نشون دادن
   - `chooseGridPreset(GRID_PRESETS[1])` (پریست «۲ ستون»): کانتینر جدید با
     `type:'container'`, `layout.containerType:'grid'`, `layout.gridCols:2`
     ساخته شد؛ به `children` والد push شد؛ `gridChooser.open` درست `false` شد؛
     `saveHistory`/`isDirty` اجرا شدن؛ بعد از یک تیک، `selected.id` واقعاً به
     کانتینر جدید اشاره می‌کرد
   - مسیر drop روی کانواس کاملاً خالی: تأیید شد در کد که شرط
     `containers.length===0 && type==='grid'` **قبل از** fallback عمومی
     `containers.length===0` (که همیشه پریست فلکس `c100` می‌سازه) چک می‌شه —
     پس drop یک شبکه‌ای روی کانواس خالی درست مسیر اختصاصی خودش رو می‌گیره
   - آیکون/لیبل پنل: `mdi mdi-view-grid-outline` + متن «شبکه‌ای» + `draggable=true`
     تأیید شد
   - سایز/رنگ: `getComputedStyle` روی `.pb-el-icon` → `22px`/`40px`/`40px`/
     بکگراند شفاف/بوردر `#e2e8f0`؛ قانون CSS واقعی `.pb-element-item:hover` از
     stylesheet خونده شد و مقادیر آبی برند تأیید شدن
   - `npm run build` (هش جدید) + `php artisan view:clear` قبل از تست انجام شد

#### فایل‌های تغییریافته:
- `modules/ArtMentor/Resources/js/pagebuilder.js`
- `modules/ArtMentor/Resources/views/index.blade.php`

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

1. ~~Border — restructure به سبک Elementor~~ — در دو راند در 2026-08-20 انجام شد؛
   فقط توگل «سایه جعبه» عمداً دست‌نخورده ماند (به‌درخواست صریح کاربر):

   **راند اول** (مقایسه تصویری با المنتور واقعی):
   - دراپ‌داون نوع حاشیه: لیبل گزینه اول به «پیش‌فرض» تغییر کرد
   - گرید انحنای حاشیه (radius): پیش‌فرض داده از `0` به `''` (خالی) تغییر کرد تا
     فیلد placeholder «0» نشون بده نه مقدار واقعی صفر — دقیقاً همون الگوی از قبل
     موجود برای padding/margin (`Phase 4.1`، کامنت در `pagebuilder.js`). رندرر
     frontend (`_render_functions.blade.php`) و رندر زنده canvas
     (`pagebuilder.js`) هر دو null/empty-safe شدند تا `''` را 0px حساب کنن بدون
     کرش (PHP 8 با `'' + int` مستقیم TypeError می‌ده، برای همین باید صریح چک بشه)

   **⚠️ اشتباه در راند اول (رفع شد در راند دوم):** رنگ تب فعال عادی/هاور
   (`.pb-state-tabs button.active`) و رنگ فعال آیکون زنجیر بدون اجازه از آبی برند
   به تیره خنثی (`#1a1a1a`) تغییر کرده بود — چون `.pb-state-tabs` یک کلاس مشترکه
   بین همه بخش‌ها (پس‌زمینه، روکش پس‌زمینه، حاشیه، سایه)، این باعث شد رنگ
   دکمه‌های بخش‌های دیگه هم بدون درخواست عوض بشه و مستقیماً با قانون «UI /
   رنگ‌بندی: accent اصلی #1967d2» که همین‌جا در CLAUDE.md مستند بود تناقض داشت.
   کاربر گزارش داد و هر دو به آبی (`#1967d2`) برگشت. **درس**: قبل از تغییر رنگ
   یک کلاس CSS مشترک، اول چک کن این کلاس کجاهای دیگه استفاده می‌شه و قوانین
   رنگ‌بندی مستند پروژه رو نگاه کن.

   **راند دوم** (درخواست‌های دقیق کاربر برای layout):
   - «نوع حاشیه»: لیبل و دراپ‌داون حالا توی یک خط، روبروی هم (به‌جای زیر هم)
   - «انحنای حاشیه»: آیکون ریسپانسیو (`.pb-bp-dropdown` — کامپوننت آماده‌ای که
     قبلاً برای فیلد «عرض» کانتینر ساخته شده بود، دوباره استفاده شد نه از صفر)
     کنار لیبل اضافه شد؛ دراپ‌داون واحد به px/%/em/rem گسترش یافت (قبلاً فقط
     px/% داشت) و به انتهای همون خط منتقل شد
   - دکمه زنجیر از ردیف بالا به کنار همون ۴ باکس اندازه منتقل شد (چسبیده،
     هم‌ردیف)؛ `.pb-4-grid-labels` هم به داخل همون wrapper منتقل شد تا زیر
     input‌ها درست align بمونه
   - **`.pb-link-btn` به‌صورت global** (نه فقط بخش حاشیه) به پس‌زمینه خاکستری
     (`#9ca3af`) + آیکون سفید تغییر کرد — کاربر صریح خواست همه‌جا (padding،
     margin، ضخامت حاشیه، انحنای حاشیه) یکدست باشه، نه رنگ جدا هرجا
   - نکته باز: آیکون ریسپانسیو روی «انحنای حاشیه» فعلاً همون `activeBreakpoint`
     سراسری (device preview toolbar بالای صفحه) رو سوییچ می‌کنه، ولی خودِ مقدار
     radius هنوز per-breakpoint ذخیره نمی‌شه (بر خلاف `layout.width` که واقعاً
     `_tablet`/`_mobile` داره). اگه کاربر واقعاً بخواد radius جدا برای هر
     breakpoint ذخیره بشه، این یک کار جداست (نیاز به تغییر data model)
   - فایل‌های دست‌خورده: `modules/ArtMentor/Resources/views/index.blade.php`

   **راند سوم** (کاهش ارتفاع — یک مشکل قدیمی سراسری کل ماژول، نه فقط حاشیه):
   - `.pb-input`/`.pb-select` (کلاس مشترک همه باکس‌های ورودی متن/عدد/select کل
     builder): ارتفاع از ۳۸px به ۲۵px (~دو سوم) — با `height:25px;padding:0 10px`
     به‌جای `padding:6px 10px` قدیمی (پروژه `*{box-sizing:border-box}` سراسری
     داره، پس height صریح قابل‌اعتماده)
   - `.pb-link-btn`: از ۲۲px به ۲۵px تا دقیقاً هم‌قد باکس‌های جدید بشه
   - `.pb-bp-dropdown-menu button` (منوی داخلی آیکون ریسپانسیو): از ۲۸px به ۲۰px
   - نکته فنی: دراپ‌داون‌های `<select>` استاندارد مرورگر — لیست بازشدنشون توسط
     OS/مرورگر رندر می‌شه و با CSS قابل کوچیک‌کردن نیست؛ فقط باکس بسته‌شون
     (closed state) با تغییر بالا کوچیک شد
1b. `.pb-btn-group button.active` (کلاس مشترک دیگه‌ای، جدا از `.pb-state-tabs` —
   استفاده‌شده در ده‌ها جا: تراز متن، چیدمان ردیفی/ستونی، نوع روکش، تب بالا/پایین
   جدا کننده و غیره): رنگ فعال از خاکستری (`#d4d4d4`) به آبی برند (`#1967d2` با
   متن سفید) تغییر کرد — این‌بار globally و با تأیید صریح کاربر («همه جا» — نه
   فقط جدا کننده)، hover هم از active جدا شد (`#e5e7eb` به‌جای همون خاکستری active)
1c. گرید شکل‌های جدا کننده (هم تب بالا هم پایین — یک بلوک کد مشترکه، پس یک
   تغییر هر دو رو پوشش داد): لیبل متنی monospace بالای هر آیکون حذف شد (فقط
   با `title` روی خود دکمه، به‌صورت hover tooltip باقی موند)؛ رنگ SVG آیکون‌ها
   (و placeholder «—» برای «هیچکدام») از خاکستری روشن `#94a3b8` به تیره‌تر
   `#64748b` تغییر کرد برای وضوح بیشتر
1d. ۵ شکل جدید به `SHAPE_DIVIDERS` (`pagebuilder.js`) اضافه شد: زیگزاگ، کمانی
   (arc)، کتابی (book)، نامتقارن (asymmetrical)، گنبدی (dome) — دستی طراحی
   شدن (مسیر SVG با L/C/Q، همون تکنیک شکل‌های قبلی؛ عمداً از دستور `A`
   استفاده نشد چون دست‌نویس کردنش پرخطرتره). جمعاً از ۱۱ به ۱۶ شکل رسید.
   یک `SHAPE_DIVIDER_NAMES` هم اضافه شد (اسم فارسی برای همه ۱۷ کلید، نه فقط
   جدیدها) + متد `getShapeDividerName(key)` — چون تولتیپ قبلی فقط کلید فنی
   انگلیسی (مثل `waves-pattern`) رو نشون می‌داد، نه اسم واقعی
1e. **حذف global کادر متنی هگز کنار باکس رنگ** (۵۴ جای مختلف کل builder، همه با
   الگوی یکسان `.pb-color-preview` + `.pb-input` پشت‌سرهم بودن — تأیید شد قبل از
   حذف با اسکریپت node که واقعاً ۱۰۰٪ یکدست بودن). دلیل: پاپ‌آپ `openColorPicker`
   از قبل خودش HEXA/RGBA/HSLA + eyedropper + ذخیره رنگ داره، پس این کادر تکراری
   بود. فقط باکس رنگ (که کلیک روش پاپ‌آپ کامل رو باز می‌کنه) موند. انجام‌شده با
   یک regex-replace روی کل فایل (نه ۵۴ ادیت دستی) — الگو: هر
   `<button class="pb-color-preview">...</button>` که بلافاصله (فقط whitespace
   بینشون) یک `<input class="pb-input">` داشت، اون input حذف شد
   - پنل جدا کننده هم به‌همون شکل ساده‌تر شد (چون دیگه فقط باکس رنگ مونده،
     نیازی به swap ترتیب نبود): لیبل «رنگ» + باکس رنگ یک خط؛ «عرض»/«ارتفاع»
     هرکدوم لیبل+ورودی‌شون کنار هم؛ «وارون افقی» → «وارونگی افقی»؛
     «نمایش روی محتوا» دست‌نخورده
1f. آکاردئون «رنگ لینک‌ها» (Global Colors/Kit، زیر جدا کننده): لیبل «رنگ» +
   باکس رنگ یک خط شدن (همون الگوی جدا کننده)؛ متن توضیح زیرش
   («این رنگ روی تمام تگ‌های &lt;a&gt;...») دست‌نخورده موند
1g. **یکسان‌سازی اندازه همه آیکون‌های تنظیمات (۲۵px) توی تب‌های طرح‌بندی/استایل/پیشرفته**
   (کانتینر): با audit کامل مشخص شد اکثر آیکون‌های کوچیک این ۳ تب فقط از ۳ خانواده
   کلاس CSS میان — نه ۱۱۰ مورد جدا:
   - `pb-link-btn` (زنجیر) — از قبل ۲۵px بود (راند قبلی)
   - `pb-btn-group` نسخه فقط‌آیکون (بدون متن) — نوع پس‌زمینه، نوع روکش، جهت
     چیدمان (direction)، justify، align، wrap، align-content، grid-justify،
     grid-align — کلاس مودیفایر جدید `pb-btn-group-icons` اضافه شد
     (`flex:none;width:25px;height:25px;padding:0`) و فقط به wrapper این ۹
     مورد اضافه شد؛ نسخه‌های متنی همون کلاس (راست/مرکز/چپ، خطی/دایره‌ای،
     بالا/پایین جدا کننده، ...) دست‌نخورده موندن (تأیید شد عرضشون هنوز auto/متغیره)
   - `pb-bp-dropdown-btn` (سوییچر ریسپانسیو دسکتاپ/تبلت/موبایل) — از ۲۲px به ۲۵px
   - **⚠️ بکگراند این دوتا (`pb-btn-group-icons` و `pb-bp-dropdown-btn`) عمداً
     دست‌نخورده موند** — کاربر گفت فقط اندازه یکسان بشه، تصمیم بکگراند رو
     می‌خواد جداگانه و مورد به مورد بگیره (چون کاربردشون فرق می‌کنه)
   - **یک ناهماهنگی جانبی هم پیدا و رفع شد**: دکمه «اتصال/جدا کردن» فاصله
     ردیف/ستون (`layout.gap`) از `pb-link-btn` استفاده نمی‌کرد — یک دکمه
     یک‌بارمصرف با inline style مشابه بود (نه دقیقاً یکسان). تبدیل شد به
     همون کلاس مشترک `pb-link-btn` + آیکون `fa-link`/`fa-link-slash` (به‌جای
     `mdi-vector-link` ثابت) تا کاملاً با بقیه دکمه‌های زنجیر (ضخامت/انحنای
     حاشیه، margin، padding) یکی باشه
1h. آیکون‌های «نوع پس‌زمینه» با انتخاب دستی کاربر از سایت MDI عوض شدن:
   `format-color-fill`→`palette`, `gradient-vertical`→`gradient-horizontal`,
   `image`→`panorama-variant` (ویدیو بدون تغییر ماند). همچنین
   `.pb-btn-group-icons button` یک `display:flex;align-items:center;
   justify-content:center` گرفت تا آیکون‌ها دقیقاً وسط باکس ۲۵px بمونن
   (قبلش فقط با padding/line-height پیش‌فرض مرکز نبودن)
1i. «نوع روکش» (روکش پس‌زمینه): همون ۲ آیکون که برای پس‌زمینه انتخاب شد دوباره
   استفاده شدن — `palette` و `gradient-horizontal` — برای یکدستی بین دو بخش مشابه
1j. گرید شکل‌های جدا کننده: ارتفاع (svg/placeholder از ۲۸px به ۴۰px)، فاصله بین
   آیتم‌ها (gap از ۶px به ۱۲px)، padding (۶px به ۱۰px)، و رنگ کادر غیرفعال
   (از `#e5e7eb` به `#cbd5e1`، پررنگ‌تر و قابل‌دیدن‌تر) — به‌جای اضافه‌کردن کادر
   جدید، کادر موجود پررنگ‌تر شد
   - **⚠️ باگ واقعی و قدیمی پیدا و رفع شد** (نه از این تغییر، از قبل بوده):
     دکمه‌های این گرید هم یک `:style` پویا (رنگ کادر/بکگراند) هم یک `style`
     ثابت جدا (padding/border/...) داشتن روی یک المان. Alpine روی `:style`
     رشته‌ای، کل `style.cssText` رو با مقدار جدید جایگزین می‌کنه، نه merge —
     یعنی اون `style` ثابت هیچ‌وقت واقعاً اعمال نمی‌شد (padding/border/
     border-radius همه صفر بودن، ارتفاع هر دکمه هم بسته به محتواش نامنظم
     بود). راه‌حل: هر دو تو یک template-literal `:style` واحد ادغام شدن؛
     همین الگو روی svg هم بود (`style` استاتیک width/height/display + `:style`
     پویا برای fill) و به همون شکل رفع شد. **قانون کلی برای آینده: هیچ‌وقت
     `:style` و `style` جدا رو با هم روی یک المان Alpine استفاده نکن — همه رو
     تو یک `:style` واحد بنویس.**
1k. **باگ واقعی پیدا و رفع شد — عرض جداکننده وسط‌چین نمی‌شد**: وقتی «عرض (%)»
   جداکننده کمتر از ۱۰۰٪ بود (مثلاً ۵۰٪)، svg هیچ قانون centering نداشت، پس به
   لبه شروع خط می‌چسبید (سمت راست، چون RTL). رفع شد با
   `display:block;margin:0 auto` روی svg — هم توی رندر زنده canvas
   (`pagebuilder.js`) هم توی رندر نهایی صفحه منتشرشده
   (`_render_functions.blade.php`)؛ هر دو باید همیشه هم‌زمان تغییر کنن چون
   منطق رندر جداکننده جدا جدا (یکی JS، یکی PHP) پیاده‌سازی شده
   - گرید انتخاب شکل هم دوباره کوچیک‌تر شد (padding از ۱۰px به ۷px، ارتفاع svg
     از ۴۰px به ۲۸px → ارتفاع کل دکمه از ۶۴px به ۴۶px، ~۲۸٪ کمتر)
1l. **تب پیشرفته → طرح‌بندی پیشرفته → «حاشیه خارجی (Margin)»**: چیدمانش دقیقاً
   مثل «انحنای حاشیه» بازسازی شد — لیبل+آیکون ریسپانسیو با هم روی یک خط با
   dropdown واحد در انتهای همون خط؛ دکمه زنجیر از کنار dropdown واحد جدا شد و
   رفت چسبید به ۴ باکس بالا/راست/پایین/چپ (خط دوم). این فقط layout بود،
   binding/handler ها (`getResponsiveField`/`setResponsiveField`) دست‌نخورده
   موندن. بعدی: «فاصله داخلی (Padding)» که کامنت خودِ کد می‌گه قبلاً «همون
   بازسازی مثل Margin» رو گرفته — باید چک بشه که همین الگوی نهایی رو هم داره
   یا نه
1m. «فاصله داخلی (Padding)» هم همون بازسازی چیدمان «حاشیه خارجی (Margin)» رو
   گرفت — کامنت قدیمی کد که می‌گفت این کار قبلاً انجام شده اشتباه بود
1n. **آیکون همه دکمه‌های زنجیر (`pb-link-btn`) به `mdi-vector-link` تغییر کرد** —
   قبلاً هرکدوم بین `fa-link`/`fa-link-slash` سوییچ می‌کردن (آیکون عوض می‌شد)،
   الان همه‌جا یک آیکون ثابت هست و فقط رنگ/بکگراند (از `.active` class) فعال/
   غیرفعال بودن رو نشون می‌ده. جاهایی که عوض شد: گپ ردیف/ستون، ضخامت حاشیه،
   انحنای حاشیه، margin، padding — هر ۵ تا با یک grep تأیید شد که چیزی جا
   نمونده
1o. **Align Self → «تنظیم موقعیت»**: (اصلاح شد بعد از یه سهل‌انگاری — بار اول
   لیبل و آیکون‌ها رو فراموش کردم توی یک خط بذارم، مثل بقیه فیلدها؛ کاربر
   گزارش داد، با `.pb-row` رفع شد) از dropdown به ۴ دکمه آیکونی تبدیل شد
   (`pb-btn-group-icons`، خودکار ۲۵px و بدون بکگراند دائمی می‌شه). عمداً از
   همون ۴ آیکون «تراز موارد» (align-items در تب طرح‌بندی) استفاده شد
   (`arrow-expand-down`/`format-vertical-align-center`/`arrow-expand-up`/
   `arrow-expand-horizontal`) چون مفهوماً همون چیزن، فقط per-item. گزینه
   auto (پیش‌فرض) آیکون جدا نداره — کلیک روی دکمه‌ای که همین الان فعاله
   برمی‌گردونه به `auto` (تست شد: کلیک روی «مرکز» → `center`، کلیک دوباره →
   `auto`)
1p. **Align Self و Order هر دو واقعاً ریسپانسیو شدن** (نه فقط ظاهری مثل
   انحنای حاشیه) — کشف مهم: `getResponsiveField`/`setResponsiveField` کاملاً
   عمومی‌ان و روی هر فیلد (حتی یک عدد ساده یا رشته، نه فقط آبجکت
   `{value,unit}`) کار می‌کنن، چون فقط با کانوانسیون پسوند `_tablet`/`_mobile`
   می‌خونن/می‌نویسن. پس تبدیل این دو فیلد از `x-model` ساده به
   `getResponsiveField`/`setResponsiveField` رایگان بود — **این الگو رو برای
   هر فیلد ساده دیگه‌ای هم که بعداً خواستیم ریسپانسیو کنیم استفاده کن، نیازی
   به تغییر data model نیست**
   - «تنظیم موقعیت (Align self)»: لیبل انگلیسی هم اضافه شد + آیکون ریسپانسیو؛
     تست شد همه روی یک خط جا می‌شه (لازم نشد به «موقعیت» کوتاه بشه)
   - «ترتیب (Order)»: از یک باکس عددی ساده به ۳ دکمه آیکونی تبدیل شد —
     آغاز(`arrow-collapse-right`)=مقدار `-9999`، پایان
     (`arrow-collapse-left`)=مقدار `9999`، سفارشی(`arrow-decision-outline`)=
     هر مقدار دیگه (پیش‌فرض `0` هم جزو «سفارشی» حساب می‌شه، این عمدیه). کلیک
     روی سفارشی وقتی از قبل غیرفعاله، مقدار رو `0` می‌کنه؛ وقتی از قبل فعاله
     هیچ کاری نمی‌کنه (مقدار تایپ‌شده کاربر پاک نمی‌شه). با فعال شدن سفارشی،
     یک ردیف کوچیک زیرش باز می‌شه: لیبل «ترتیب سفارشی» + آیکون ریسپانسیو
     (راست) + باکس عدد (چپ، همون خط) — تست شد مقدار توی breakpoint های
     مختلف کاملاً مستقل ذخیره می‌شه (`order` دسکتاپ vs `order_tablet`)
1q. دو اصلاح کوچیک بعد از گزارش کاربر:
   - «تنظیم موقعیت (Align self)» جا نمی‌شد → کوتاه شد به «موقعیت (Align self)»
   - «ترتیب (Order)»: پیش‌فرضش از `0` به `''` (خالی) تغییر کرد تا هیچ‌کدوم از
     ۳ دکمه (آغاز/پایان/سفارشی) به‌صورت پیش‌فرض فعال نباشن؛ هر دکمه الان واقعاً
     toggle می‌کنه (کلیک اول فعال، کلیک دوم روی همون دکمه برمی‌گردونه به
     `''`) به‌جای اینکه همیشه یکی از سه‌تا مجبور به فعال بودن باشه. متد جدید
     `isCustomOrder(container)` توی `pagebuilder.js` این منطق رو یک‌جا نگه
     می‌داره (هم برای active-state دکمه سفارشی هم برای نمایش/عدم‌نمایش پنل
     کوچیک زیرش استفاده می‌شه). رندرر JS هم برای `order === ''` امن شد
     (`_render_functions.blade.php` از قبل با `!empty()` امن بود، نیازی به
     تغییر نداشت)
1r. **«اندازه (Flex Size)»**: از ۵ دکمه متنی (پیش‌فرض/رشد/کوچک/ممنوع/دلخواه) به
   ۴ دکمه آیکونی با toggle واقعی تبدیل شد (دقیقاً همون الگوی Order):
   هیچ(`close-octagon-outline`)='none'، بزرگ(`arrow-expand-all`)='grow'،
   کوچک(`arrow-collapse-all`)='shrink'، سفارشی(`arrow-all`)='custom'؛
   پیش‌فرض `''` (هیچ‌کدوم فعال نیست)، کلیک روی دکمه فعال برمی‌گردونه به `''`.
   لیبل+آیکون ریسپانسیو یک خط با ۴ آیکون (مثل بقیه). فیلد Basis (که قبلاً
   بخشی از پنل «دلخواه» بود) با تأیید کاربر کلاً از UI حذف شد — مقدارش تو
   دیتا `flexCustom.basis='auto'` می‌مونه، فقط دیگه قابل ویرایش نیست. پنل
   «سفارشی» فقط ۲ ردیف داره: «بزرگ کردن (Flex Grow)» و «کوچک کردن
   (Flex Shrink)»، هرکدوم واقعاً ریسپانسیو (`flexCustom.grow`/`.shrink` هم
   از `getResponsiveField` رد می‌شن، حتی با nesting دو سطحی کار کرد چون تابع
   کاملاً generic روی مسیر dot-path عمل می‌کنه). رندرر JS/PHP هر دو از قبل
   برای `flexSize===''` امن بودن (هیچ‌کدوم از شرط‌های grow/shrink/none/custom
   مچ نمی‌شه، پس هیچ style ای ست نمی‌شه) — نیازی به تغییر رندرر نبود
1s. **باگ داده قدیمی در Order پیدا و رفع شد**: صفحات/کانتینرهایی که قبل از این
   تغییرات ساخته/ذخیره شده بودن، مقدار `order: 0` (پیش‌فرض قدیمی) رو توی
   دیتای ذخیره‌شده‌شون دارن — تغییر دیفالت جدید (`''`) توی `defaultContainer()`
   فقط روی کانتینرهای **جدید** اثر می‌ذاره، دیتای قدیمی رو retroactively عوض
   نمی‌کنه. چون از نظر CSS، `order:0` دقیقاً معادل تنظیم‌نشده‌ست (رندرر هم از
   قبل همینو رعایت می‌کرد: `adv.order !== 0 && ...`)، `isCustomOrder()` هم
   اصلاح شد که `0` رو مثل `''` «سفارشی نیست» حساب کنه — این یه‌جا داده‌های
   قدیمی و جدید رو هر دو درست می‌کنه، نیازی به migration نبود
1t. «جایگاه (Position)»، «ایندکس Z (Z-Index)»، «شناسه CSS (CSS ID)»: فقط
   layout یک‌خطی شدن (label+control با `.pb-row`) — **فقط ظاهر**، بدون
   getResponsiveField یا آیکون یا تغییر رفتار؛ کاربر گفت رفتار index/شناسه
   رو جدا (بعداً) کار می‌کنیم
1u. دراپ‌داون «جایگاه (Position)» به فارسی ترجمه شد: پیش‌فرض/مطلق/ثابت/چسبان
   (`value` انگلیسی — default/absolute/fixed/sticky — دست‌نخورده موند، فقط
   متن نمایشی عوض شد). «چسبان» عمداً انتخاب شد چون همون کلمه از قبل جای
   دیگه همین فایل برای Sticky استفاده می‌شه (مثلاً «فاصله چسبیدن»)
1v. «کلاس‌های CSS» هم به همون الگوی یک‌خطی (`.pb-row`) پیوست — با این ۵ تا
   (Position/Z-Index/CSS ID/CSS Classes + قبلی‌ها) کل بخش «طرح‌بندی پیشرفته»
   یکدست شد
1w. **اعداد داخل باکس‌های «حاشیه خارجی (Margin)» و «فاصله داخلی (Padding)» حذف شدند
   (فقط نمایش — رفتار دست‌نخورده)**: کاربر گزارش داد که این ۸ باکس عدد (۴ تا
   margin + ۴ تا padding) عدد نشون می‌دن (مثلاً `0`) و می‌خواست فقط placeholder
   دیده بشه، بدون تغییر رفتار. علتش دو تا بود: (۱) کانتینرهای قدیمیِ صفحه تست
   از قبل از Phase 4.1 دیتای واقعی عددی (`padding:{40,20,40,20}`, `margin:0`)
   ذخیره کرده بودن — همون کلاس باگ Order (1s بالا)، و (۲) `defaultWidget()`
   هنوز `style.padding`/`style.margin` رو با عدد واقعی (`8`/`0`) دیفالت می‌کرد،
   نه `''`. چون کاربر صریحاً گفت «اگه رفتارشون درسته نیازی به ویرایش نداره»،
   عمداً از تغییر دیفالت/رندرر پرهیز شد (تغییر دیفالت ویجت از `8`→`''` باعث می‌شد
   پدینگ واقعی ویجت‌های جدید از ۸px به ۰px عوض بشه — یه تغییر رفتار واقعی، نه
   فقط نمایشی). راه‌حل: تابع نمایش‌محور جدید `dimDisplayValue(selected, group,
   side)` توی `pagebuilder.js` (کنار `dimPlaceholder`) — اگه مقدار واقعیِ
   ذخیره‌شده برابر با دیفالت تاریخیِ همون context باشه (کانتینر: همون map
   `DIMENSION_PLACEHOLDERS`؛ ویجت: `8` برای padding و `0` برای margin)، در
   `:value` باکس عدد خالی نشون می‌ده — دقیقاً مثل `isCustomOrder`، اما این‌بار
   روی binding نمایشیِ input، نه روی state سفارشی/غیرسفارشی. `updateSpacingField`
   و همه‌ی رندررها (JS canvas + PHP `_render_functions.blade.php`) دست‌نخورده
   موندن و مستقیماً از دیتای واقعی می‌خونن — تایپ یه عدد واقعی هنوز دقیقاً مثل
   قبل ذخیره/رندر می‌شه. تست شد: کانتینر با دیتای legacy (`null`/`"0"`/`40`)
   → باکس خالی؛ تایپ `15` → باکس `15` نشون می‌ده و مستقیم توی `advanced.margin.top`
   ذخیره می‌شه؛ ویجت تازه‌ساز (`defaultWidget()`) → باکس خالی؛ ویجت با پدینگ
   سفارشیِ واقعی (مثلاً `30`) → همون `30` نشون داده می‌شه، بقیه‌ی سمت‌هایی که
   هنوز `8` (دیفالت) دارن خالی می‌مونن
1x. **تکمیل 1w + دو فیلد جدید (بعد از گزارش کاربر که 1w کافی نبود)**: کاربر گزارش
   داد بعد از 1w هنوز بعضی باکس‌های margin/padding عدد نشون می‌دن. علتش این بود که
   `dimDisplayValue` فقط مقدار را با یک عدد ثابتِ «پیش‌فرض تاریخی» (۴۰/۲۰ برای
   padding کانتینر، ۸ برای padding ویجت) مقایسه می‌کرد؛ اما `0`/`'0'` (پیش‌فرض
   واقعی margin و همچنین مقادیر واقعاً صفر padding از فازهای قدیمی‌تر که با
   ۴۰/۲۰/۸ مطابقت نداشتن) را جدا چک نمی‌کرد. یک شرط زودتر اضافه شد:
   `if (Number(v) === 0) return ''` — چون از نظر بصری `padding:0`/`margin:0`
   دقیقاً معادل تنظیم‌نشده‌ست (فرقی با حذف کامل property نداره)، این برای هر دو
   گروه امن بود و بدون تغییر render/دیتا، پوشش رو کامل کرد. علاوه بر این:
   - «ایندکس Z (Z-Index)»: از `x-model.number` (که همیشه `0` واقعی رو نشون
     می‌داد) به همون الگوی `:value`/`@input` تبدیل شد —
     `:value="selected.advanced.zIndex === 0 ? '' : selected.advanced.zIndex"`
     چون این یک فیلد اسکالر ساده‌ست (نه آبجکت ۴طرفه)، نیازی به `dimDisplayValue`
     نبود، یک شرط inline کافی بود
   - متن راهنمای زیر «شناسه CSS»: از «فقط حروف انگلیسی، اعداد، خط تیره و
     زیرخط — بدون فاصله.» به «فقط حروف لاتین، عدد، خط و زیرخط (بدون فاصله)»
     کوتاه شد تا در یک خط جا بشه (درخواست مستقیم کاربر)
   - تست شد (بعد از rebuild با هش جدید `pagebuilder-4ncu4wvf.js`، تأیید شد
     بروزر واقعاً همون فایل رو لود کرده): کانتینر تست با دیتای قدیمی
     (`margin:{null,null,"0","0"}`, `padding:{null,null,null,null}`) → هر ۸
     باکس خالی؛ Z-Index پیش‌فرض `0` → باکس خالی؛ تایپ `5` در Z-Index → درست
     ذخیره و نمایش داده شد
1y. **1x هم کافی نبود — ریشه واقعی این بود که مشکل اصلاً روی `:value` نبود، روی
   `:placeholder` بود**: کاربر باز گزارش داد اعداد هنوز دیده می‌شن («۰» در هر ۴
   باکس margin، «۴۰/۲۰/۴۰/۲۰» در باکس‌های padding) و صریح گفت «درسته که شاید
   اعداد غیرفعال باشند اما در حالت پیش فرض این اعداد در داخل باکس‌ها نشون داده
   میشه». این نشون داد کل مسیر 1w/1x اشتباه بوده: `dimDisplayValue` واقعاً مقدار
   `:value` رو درست خالی می‌کرد (تأیید شده با تست‌های قبلی)، اما این ۸ اینپوت
   همزمان یک `:placeholder="dimPlaceholder(...)"` هم داشتن — وقتی `:value` خالیه،
   مرورگر خودش placeholder رو به‌صورت متن خاکستری (ولی کاملاً قابل‌خوندن) نشون
   می‌ده، و همون عدد ۰/۴۰/۲۰ که از `DIMENSION_PLACEHOLDERS` میاد دقیقاً همینه.
   یعنی این‌که «Z-Index بعد از 1x درست شد ولی margin/padding نه» خودش سرنخ بود:
   Z-Index هیچ‌وقت `:placeholder` نداشت (فقط `:value` عوض شد)، اما margin/padding
   داشتن. راه‌حل نهایی: `:placeholder="dimPlaceholder(...)"` از هر ۸ اینپوت
   حذف شد (چه margin چه padding) — تابع `dimPlaceholder()` خودش حذف نشد چون
   `dimDisplayValue()` هنوز داخلی ازش برای محاسبه‌ی «پیش‌فرض تاریخی» استفاده
   می‌کنه. تست شد: بعد از rebuild، `input.value === ''` **و** `input.placeholder
   === ''` هر دو برای هر ۸ باکس — باکس‌ها الان واقعاً کاملاً خالی به نظر می‌رسن،
   نه فقط غیرفعال. **درس برای آینده**: وقتی کاربر می‌گه «عدد نشون داده نمی‌شه»،
   قبل از فرض کردن مشکل روی binding مقدار واقعیه، چک کن اون اینپوت `:placeholder`
   هم داره یا نه — مرورگر placeholder رو حتی وقتی value خالیه نشون می‌ده و از
   دید کاربر با یک مقدار واقعی غیرقابل‌تشخیصه (فقط رنگش کمی روشن‌تره)
2. Box Shadow — عمداً از این کار خارج ماند (کاربر گفت toggle فعلی دست‌نخورده بمونه)
3. ~~Advanced Tab (custom CSS/ID/class، responsive hide/show)~~ ✅ کامل شد —
   با کارهای 5a-5g پایین‌تر، **کل تب «پیشرفته» یک‌خطی شد**: طرح‌بندی پیشرفته،
   موشن افکت، تبدیل (الگوی pencil-icon خودش از قبل یک‌خطی بود)، واکنشگرا
   (از قبل یک‌خطی بود، نیازی به تغییر نداشت)، ویژگی‌های دلخواه، CSS سفارشی،
   ذرات پس‌زمینه — همه تأیید شدن
4. Widget Style Tab — **این جدا از تب «پیشرفته» است؛ تب استایل مخصوص ویجت‌ها،
   هنوز شروع نشده**
5. **«انیمیشن ورود» به accordion مستقل تبدیل شد و دومین گزینه‌ی تب پیشرفته شد** —
   کاربر تحلیل «Motion Effects» المنتور اصلی رو خواست (Entrance Animation +
   Scrolling Effects + Mouse Track + Sticky)، بعد گفت فقط «انیمیشن ورود» رو
   پیاده‌سازی کن و به‌عنوان دومین گزینه‌ی تب پیشرفته قرار بده. audit قبل از هر
   تغییری نشون داد **این فیچر از قبل کاملاً پیاده‌سازی شده بود** (نه یک کار جدید):
   - داده: `advanced.motionEffects.entrance.{animation,duration,delay}` در
     `defaultContainer()` (`pagebuilder.js`)
   - canvas (ویرایشگر): `initEntranceAnimations()` با `IntersectionObserver`
     کلاس `pb-anim-{type}` رو موقع ورود به دید اضافه می‌کنه؛ `index.blade.php`
     از قبل `public/css/builder-animations.css` (کیف‌فریم‌ها + کلاس‌های
     `.pb-anim-*`) رو لود می‌کرد
   - سایت منتشرشده: `_render_functions.blade.php` از قبل `data-entrance`/
     `data-entrance-duration`/`data-entrance-delay` رو روی هر container خروجی
     می‌داد؛ `render.blade.php` یک IntersectionObserver مشابه (نسخه سبک عمومی)
     برای بازدیدکننده واقعی داشت
   - تنها چیزی که واقعاً وجود نداشت: UI مستقلش — این ۴ فیلد قبلاً زیرمجموعه‌ی
     آیتم ۴ از ۵ داخل accordion «موشن افکت» (که خودش ردیف ششم/هفتم تب پیشرفته
     بود) دفن شده بودن
   - کار انجام‌شده: همون UI (بدون تغییر در نام فیلد/منطق) از داخل «موشن افکت»
     خارج شد و accordion مستقل «انیمیشن ورود» ساخته شد، بلافاصله بعد از
     «طرح‌بندی پیشرفته» (بین آن و «تبدیل (Transform)»)؛ کلید `entranceAnimation`
     به `activeSidebarSections` اضافه شد. بخش «موشن افکت» فقط ۴ آیتم باقی‌مونده
     (اسکرول/موس/چسبان میان‌بر/بلوک آشکار) رو نگه داشت، با یک کامنت ارجاع‌دهنده
     به‌جای آیتم حذف‌شده تا مشخص باشه عمداً منتقل شده نه پاک‌شده
   - تست شد: هدر accordion دقیقاً دومین آیتم لیست تب پیشرفته‌ست؛ دقیقاً یک
     `x-model` روی `motionEffects.entrance.animation` توی کل صفحه هست (بدون
     تکرار)؛ تغییر مقدار از UI جدید مستقیم روی همون فیلد قدیمی می‌نویسه؛ ۴ آیتم
     باقی‌مونده‌ی «موشن افکت» دست‌نخورده موندن
   - **⚠️ محدودیت محیط تست (نه باگ)**: `IntersectionObserver` توی Browser pane
     این محیط (sandbox) هیچ‌وقت callback رو صدا نمی‌زنه — حتی با `root:null`
     (کل viewport) و صبر ۲ ثانیه‌ی واقعی داخل یک `await new Promise`. این یعنی
     رفتار زنده‌ی «وارد دید شدن → پخش انیمیشن» از داخل این ابزار قابل تأیید
     بصری/رویدادی نیست؛ فقط از طریق code review (منطق + CSS keyframes + خروجی
     PHP) قابل تأیید بود. برای تست واقعی «آیا واقعاً روی اسکرول انیمیشن پخش
     می‌شه»، کاربر باید در مرورگر واقعی خودش چک کنه.
5b. **برداشت بالا (5) اشتباه بود — کاربر گزارش داد و برگردانده شد**: کاربر
   فکر کرد گزینه‌های دراپ‌داون «انیمیشن ورود» حذف شدن («چرا حذف کردی؟») — با
   دیف واقعی commit تأیید شد که هیچ گزینه‌ای حذف نشده بود (همون ۸ گزینه عیناً
   کپی شده بودن)، اما بعد از یک سوال دقیق‌کننده مشخص شد منظور کاربر چیز
   دیگه‌ای بود: نمی‌خواست «انیمیشن ورود» accordion **مستقل** بشه؛ می‌خواست کل
   «موشن افکت» (با هر ۵ زیربخشش، از جمله انیمیشن ورود، دقیقاً به همون شکل
   قبلی‌اش که «کاملاً مثل المنتور» بود) به‌عنوان **یک بلوک واحد** جابه‌جا بشه
   به جایگاه دوم — نه اینکه یک تکه‌اش جدا و مستقل بشه. راه‌حل: هر دو تغییر
   (accordion مستقل در `index.blade.php` + کلید `entranceAnimation` در
   `activeSidebarSections` در `pagebuilder.js`) کاملاً undo شد — با
   `git diff <commit-قبلی>^` تأیید شد `pagebuilder.js` بایت‌به‌بایت به حالت
   قبل برگشته و کل accordion «موشن افکت» (بدون هیچ تغییری در محتوای داخلیش)
   به‌عنوان یک واحد کامل جابه‌جا شده به بلافاصله بعد از «طرح‌بندی پیشرفته»
   (یعنی دومین گزینه‌ی تب پیشرفته الان خودِ «موشن افکت» است، نه یک زیرشاخه‌ی
   تنها ازش). **درس**: وقتی کاربر می‌گه «قرارش بده» درباره‌ی یک زیربخش از یک
   فیچر بزرگ‌تر که قبلاً با هم دیدن (مثل تحلیل کامل Motion Effects المنتور)،
   قبل از استخراج/تفکیک اون زیربخش باید صریحاً پرسید آیا منظور جابه‌جایی *کل
   گروه* است یا واقعاً *فقط همون زیربخش به‌تنهایی* — این ابهام دقیقاً یک بار
   دیگه هم توی همین session (تفاوت «همه فاصله‌ها» / کدوم کانتینر) پیش اومده بود.
5c. **یک‌خطی‌سازی هر ۵ زیربخش «موشن افکت»** (همون الگوی همیشگی این session —
   لیبل راست، کنترل چپ، هر دو روی یک خط):
   - «افکت‌های اسکرول» و «افکت‌های ماوس»: ردیف جدای «فعال» زیر عنوان حذف شد؛
     تاگل مستقیماً کنار خودِ عنوان (که bold شده) روی همون خط نشست
   - «چسبان»: گروه ۳ دکمه‌ای (`.pb-btn-group`: هیچ‌کدام/بالا/پایین) به یک
     `<select>` ساده تبدیل شد (کاربر صریح گفت «دراپ‌داون») — لیبل راست، select
     چپ، یک خط؛ متن راهنمای زیرش دست‌نخورده موند
   - «انیمیشن ورود»: لیبل «نوع انیمیشن» حذف شد؛ آیکون ریسپانسیو (همون
     `.pb-bp-dropdown` که برای margin/padding/radius/order/... استفاده شده)
     کنار «انیمیشن ورود» اضافه شد و select در انتهای همون خط نشست. چون این
     آیکون همه‌جای دیگه‌ی پروژه واقعاً کار می‌کنه (نه صرفاً تزئینی)، این فیلد هم
     با `getResponsiveField`/`setResponsiveField` واقعاً ریسپانسیو شد (رایگان،
     همون الگوی قبلاً کشف‌شده — نیازی به تغییر data model نبود). فیلدهای مدت/
     تاخیر عمداً غیر-ریسپانسیو موندن (کاربر فقط راجع به دراپ‌داون نوع گفته بود)
     - **⚠️ محدودیت شناخته‌شده**: سمت رندر واقعی (`render.blade.php` +
       `_render_functions.blade.php`) فقط از مقدار دسکتاپِ
       `motionEffects.entrance.animation` استفاده می‌کنه — تفاوت breakpoint
       فقط داخل ویرایشگر ذخیره/دیده می‌شه، هنوز به CSS/JS سمت سایت منتشرشده
       اعمال نمی‌شه. این محدودیت از قبل برای بقیه‌ی زیرفیلدهای motionEffects هم
       بود (اسکرول/موس هم breakpoint-aware نبودن)؛ این تغییر فقط دامنه‌ی همون
       محدودیت رو یک فیلد گسترش داد، رگرسیون جدید نیست. اگه کاربر واقعاً
       responsive واقعی (روی سایت زنده) بخواد، کار جداییه.
   - «افکت بلوک آشکار»: مثل بالا، ردیف «فعال» حذف و تاگل کنار عنوان اومد؛
     وقتی فعاله، فیلدهای «نوع» (select) و «رنگ» (باکس رنگ) که قبلاً دو ردیف
     جدا با لیبل بودن، به یک ردیف بدون لیبل تبدیل شدن — طبق ترتیب دقیق درخواست
     کاربر (از راست: باکس رنگ اول، select نوع بعدش)
   - هیچ تغییری در pagebuilder.js لازم نبود (فقط از توابع/کلاس‌های از قبل
     موجود استفاده شد) — فقط `index.blade.php` تغییر کرد
   - تست شد با `getBoundingClientRect`: هر ۵ تا لیبل+کنترل روی یک خطن؛
     select چسبان مقدار رو درست ذخیره می‌کنه؛ select انیمیشن ورود واقعاً
     per-breakpoint ذخیره می‌کنه (`animation_tablet` جدا از `animation`)؛
     باکس رنگ بلوک آشکار سمت راستِ select نوعشه
5d. **آیکون‌های ویرایش تب «تبدیل (Transform)»**: هر ۴ دکمه‌ی pencil (چرخش،
   انحراف، مقیاس، افست) که ردیف مقادیرشون رو باز/بسته می‌کنن، از
   `fa-regular fa-pen-to-square` به `mdi mdi-circle-edit-outline` تغییر
   کردن — انتخاب مستقیم کاربر از سایت MDI. این ۴ دکمه بین حالت «عادی» و
   «هاور» (state switcher بالای accordion) مشترک هستن (یک نمونه UI، دیتای
   نمایش‌داده‌شده بر اساس `stateTab.transform` عوض می‌شه، نه خودِ دکمه)، پس
   تغییر آیکون خودکار هر دو حالت رو پوشش داد — چیزی جدا برای حالت هاور لازم
   نبود. دکمه‌های «برگردان (Flip)» (آیکون‌های `fa-left-right`/`fa-up-down`)
   عمداً دست‌نخورده موندن، کاربر فقط راجع به ۴ تای بالا گفته بود. تست شد:
   هم توی state «عادی» هم «هاور» آیکون جدید نمایش داده می‌شه؛ کلیک روی دکمه
   هنوز `transformRowOpen` رو درست toggle می‌کنه (رفتار دست‌نخورده).
5e. **باگ واقعی پیدا و رفع شد — ارتفاع باکس «ویژگی‌های دلخواه» با `rows` تغییر
   نمی‌کرد**: کاربر خواست ارتفاعش ۳-۴ برابر بشه؛ اول فقط `rows="5"` رو به
   `rows="18"` تغییر دادم ولی هیچ اثری نداشت — با inspect مشخص شد کلاس مشترک
   `.pb-input` یک قانون global `height: 25px` داره (از «راند سوم» کاهش
   ارتفاع اینپوت‌ها، قبل از این session) که هر textarea با این کلاس رو هم به
   ۲۵px کلیپ می‌کنه، صرف‌نظر از `rows`. الگوی رفع این مشکل از قبل توی همین
   فایل برای textarea «CSS سفارشی» وجود داشت (`min-height:120px` inline) —
   همون الگو برای «ویژگی‌های دلخواه» هم اعمال شد: `rows="18"` برگردونده شد به
   `rows="6"` (چون دیگه ارتفاع واقعی از `min-height` میاد نه از rows) +
   `min-height:100px` اضافه شد (۴ برابر همون ۲۵px پایه که کاربر باهاش مقایسه
   می‌کرد). تست شد: `getBoundingClientRect().height === 100`. **درس**: هر
   textarea که از `.pb-input` استفاده می‌کنه، عملاً باید `min-height` صریح
   inline داشته باشه وگرنه `rows` بی‌اثره.
5f. **همون باگ برای بقیه‌ی textarea ها هم رفع شد** (کاربر بعد از 5e صریح
   خواست): با `grep "<textarea"` تمام ۱۷ مورد استفاده‌ی `.pb-input` روی
   textarea پیدا شد؛ ۲ تاش (CSS سفارشی، ویژگی‌های دلخواه) از قبل `min-height`
   داشتن، ۱۵ تای باقی‌مونده نداشتن. برای هر کدوم `min-height` متناسب با
   `rows`ش اضافه شد (تقریباً ۲۰px به ازای هر ردیف، همون نسبتی که دو مورد
   قبلی‌فیکس‌شده داشتن — rows=2→50px (کف حداقلی)، rows=3→60px، rows=4→80px،
   rows=5→100px، rows=10→200px): متن heading/text (سه‌تاشون کاملاً یکسان
   بودن، با `replace_all` یک‌جا رفع شدن)، HTML ویجت، آدرس embed نقشه، محتوای
   آیتم تب/آکاردئون (دو تا الگوی متفاوت placeholder، هرکدوم جدا یا
   `replace_all` برای نسخه‌های تکراری)، پیش‌نمایش/متن‌کامل «بیشتر بخوانید»،
   زیرنویس شمارش‌معکوس، متن آیتم لیست آیکون، و textarea شرط‌های نمایش در
   «طرح‌بندی پیشرفته». تست شد (بعد از `view:clear`): ویجت متن تازه‌ساز
   (rows=5) → ۱۰۰px؛ ویجت HTML تازه‌ساز (rows=10) → ۲۰۰px؛ textarea شرط‌های
   نمایش (rows=4) → ۸۰px — هر سه دقیقاً مطابق انتظار.
5g. **یک‌خطی‌سازی + تغییر ترتیب «ذرات پس‌زمینه»**: ترتیب قبلی (تراکم، رنگ،
   سرعت، شفافیت، اندازه، شکل) به ترتیب جدید کاربر تغییر کرد: رنگ ذرات →
   شکل ذرات → اندازه ذرات → تراکم → سرعت → شفافیت.
   - «رنگ ذرات» و «شکل ذرات»: لیبل راست، کنترل (باکس رنگ / دراپ‌داون) چپ،
     یک خط — همون الگوی همیشگی
   - «اندازه ذرات»: لیبل‌های ریز «حداقل»/«حداکثر» بالای هر باکس حذف شدن،
     به `placeholder` روی خودِ باکس‌ها منتقل شدن (طبق پیشنهاد خودِ کاربر —
     چون مقدار پیش‌فرض واقعی دارن نه خالی، این placeholder فقط وقتی باکس
     واقعاً خالی بشه دیده می‌شه، ولی چیزی که خواسته بود همینه)؛ هر دو باکس
     در یک ردیف با عرض ثابت (`flex:0 0 140px`) سمت چپ لیبل
   - «تراکم»/«سرعت»/«شفافیت» (هر سه دقیقاً یک الگو، طبق درخواست صریح
     کاربر): مقدار زنده‌ی داخل پرانتز لیبل (`تراکم (۱۲۳)`) حذف شد؛ به‌جاش
     یک باکس عدد قابل‌ویرایش کنار لیبل (سمت چپ، هم‌خط) اضافه شد که به همون
     فیلد داده متصله؛ زیرش (خط بعد) همون میله‌ی range قبلی بدون تغییر باقی
     موند. باکس عدد و میله دو-طرفه sync هستن (تایپ در باکس → میله آپدیت
     می‌شه و برعکس) — تست شد با `x-model.number` مشترک، بدون نیاز به کد
     جدید
   - «فعال» و backfill legacy fields (`x-init`) و هشدار پایینی دست‌نخورده
     موندن — فقط ترتیب/چیدمان ۶ فیلد داخلی عوض شد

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

#### جزئیات BUG-06/07/08 (audit نهایی کانتینر — درخواست کاربر، مقایسه با المنتور)

کاربر خواست تب‌های طرح‌بندی/استایل/پیشرفته‌ی **کانتینر** (نه ویجت‌ها) با المنتور
مقایسه بشه و باگ‌های خطرناک گزارش بشن. Audit با خوندن کامل این ۳ تب + تست زنده
در مرورگر انجام شد؛ سه باگ واقعی پیدا شد، هر سه با تأیید کاربر رفع شدن:

**BUG-06 (بحرانی‌ترین — mismatch کامل بین ویرایشگر و سایت زنده):**
`_render_functions.blade.php` برای `containerType==='grid'` فقط
`display:contents` می‌نوشت — هیچ `grid-template-columns`/`gap`/... تولید
نمی‌شد، چون فقط رندرر JS (`childrenAreaStyle()` در pagebuilder.js) این CSS رو
درست می‌ساخت. یعنی هر کانتینر Gridی توی ویرایشگر درست دیده می‌شد ولی روی سایت
واقعی کاملاً به‌هم می‌ریخت. رفع شد با اضافه کردن یک بلوک PHP که دقیقاً
`childrenAreaStyle()` رو mirror می‌کنه (همون فیلدها: gridCols/gridRowsCount/
gridRowGap/gridColGap/gridColTemplate/gridAutoFlow/gridJustifyItems/gridAlignItems).
- **باگ ثانویه‌ی خودم در همین رفع** (پیدا و رفع شد قبل از commit، با تست
  end-to-end واقعی): برای `gridRowGap`/`gridColGap`/`gridColTemplate` اول از
  عملگر Elvis (`?:`) استفاده کردم، نه `??` — چون این پروژه warning های PHP
  («Undefined array key») رو به exception تبدیل می‌کنه، این باعث خطای واقعی
  ۵۰۰ روی صفحه‌ی منتشرشده می‌شد (فقط برای کانتینرهایی که این فیلدهای اختیاری
  رو نداشتن). با یک تست end-to-end واقعی (ذخیره‌ی داده‌ی تست روی صفحه‌ی
  114/`page/14`، fetch مستقیم صفحه‌ی منتشرشده، چک کردن `storage/logs/laravel.log`)
  پیدا و با `?? '' ?:` رفع شد. **درس مهم**: برای این پروژه، همیشه `??` (نه
  `?:` یا دسترسی مستقیم آرایه) برای فیلدهای اختیاری در PHP استفاده کن — و
  برای باگ‌های رندر PHP، صرفاً خوندن کد کافی نیست؛ باید واقعاً save+fetch
  واقعی رو امتحان کرد و لاگ رو چک کرد (خودِ همین باگ اگه تست نمی‌شد، مستقیم
  می‌رفت production).

**BUG-07 (تله‌ی UI — کاربر گیر می‌افتاد):**
دراپ‌داون «چیدمان کانتینر» با انتخاب «شبکه‌ای» فقط `containerType` رو عوض
می‌کرد، بدون مقداردهی `gridCols`/`gridRowsCount`/و بقیه — و چون accordion
«موارد» شرطش `gridCols != null` بود، کامل از سایدبار محو می‌شد. بدتر: بعد از
اینکه `gridCols` (مثلاً از طریق پریست) واقعاً مقدار می‌گرفت، خودِ دراپ‌داون هم
با یک badge استاتیک «CSS Grid» جایگزین می‌شد — یعنی هیچ راهی برای برگشت به
Flex از UI وجود نداشت. رفع شد با: (۱) حذف کامل حالت badge — دراپ‌داون همیشه
واقعی و قابل‌تعویض می‌مونه، (۲) `@change` روی دراپ‌داون که با الگوی `??=`
(همون الگوی امن‌سازی particles) مقادیر گمشده‌ی grid رو پر می‌کنه، دقیقاً با
همون مقادیر `defaultGrid()`. تست شد: سوییچ Flex→Grid→Flex→Grid چندبار، «موارد»
همیشه در دسترس موند، هیچ دیتایی گم نشد.

**BUG-08 (mismatch ویرایشگر، نه سایت زنده):**
`generateOverlayStyle()` (JS) فقط `background`/`opacity` برمی‌گردوند؛
`position:absolute;inset:0;pointer-events:none;z-index:1` به‌صورت `style=""`
استاتیکِ جدا روی همون المان (در `container-node.blade.php`) بود — دقیقاً همون
الگوی باگ مستندشده در «نکات فنی Alpine.js» پایین‌تر (`:style` رشته‌ای کل
cssText رو جایگزین می‌کنه، نه merge). نتیجه: لایه‌ی overlay توی ویرایشگر
`position:static` می‌شد (تأیید شد با `getComputedStyle`) — یعنی به‌جای پوشوندن
پس‌زمینه، یک بلوک اضافه‌ی معمولی می‌شد که محتوا رو به پایین هل می‌داد. سمت PHP
(سایت منتشرشده) این باگ رو نداشت چون همه‌چیز یک‌جا concatenate می‌شه، نه دو
attribute جدا. رفع شد با انتقال positioning به داخل خودِ `generateOverlayStyle()`.

**تفاوت جزئی با المنتور (نه باگ) — رفع شد به‌عنوان یک فیچر جدید:**
«روکش پس‌زمینه» فقط رنگ/گرادیان داشت؛ المنتور واقعی گزینه‌ی «تصویر» هم داره.
اضافه شد: دکمه‌ی سوم (`mdi-panorama-variant`، همون آیکونی که برای «پس‌زمینه»
استفاده شده) در «نوع روکش»، + فیلد `image:{src,position,size,repeat,attachment}`
به `style.overlay`/`overlayHover` در `defaultContainer()`، + پنل تصویر (باکس
انتخاب تصویر با آیکون ریسپانسیو، بعدش ۴ فیلد موقعیت/اندازه/تکرار/پیوست هر کدوم
یک‌خطی — طبق دستور صریح کاربر، **نه** کپی از پنل مشابه در «پس‌زمینه» که
هنوز stacked/قدیمیه). رندرر JS و PHP هر دو برای نوع image آپدیت شدن.
- **باگ واقعی دیگه پیدا و رفع شد قبل از commit** (با تست زنده روی یک کانتینر
  قدیمیِ فاقد فیلد `image`): چون کانتینرهای ذخیره‌شده‌ی قبل از این تغییر
  اصلاً `style.overlay.image` ندارن، ۴ دراپ‌داون جدید (که مستقیم
  `selected.style.overlay.image.position` می‌خوندن، بدون `?.`) بلافاصله با
  کلیک روی دکمه‌ی «تصویر» کرش می‌کردن (`Cannot read properties of undefined`).
  رفع شد با: (۱) backfill کردن `cur.image ??= {...}` **قبل از** تغییر
  `cur.type` در دکمه‌ی نوع (نه بعدش — چون Alpine ری‌اکتیویتی روی تغییر `type`
  رو قبل از اجرای خط بعدی پردازش می‌کنه، اگه ترتیب برعکس باشه پنل با `image`
  هنوز undefined رندر می‌شه)، (۲) هر ۴ `:value` هم با `?.` و fallback پیش‌فرض
  امن شدن، (۳) هر ۴ `@change` هم قبل از نوشتن مقدار `??=` می‌زنن. تست شد روی
  یک کانتینر واقعاً قدیمی (بدون فیلد image) — دیگه هیچ خطای کنسولی نداشت.

#### جزئیات BUG-09 (گزارش مستقیم کاربر بعد از پاک‌سازی رنگ‌های تستی)

کاربر گزارش داد: «یک ویجت توی کانتینر می‌ندازم، بعد دکمه‌ی بازگشت رو می‌زنم —
ویجت حذف می‌شه اما کانتینر رنگ می‌گیره». اول با `addWidget()` + `undo()`
مستقیم (هم صدا زدن تابع، هم کلیک واقعی دکمه‌ی «واگرد») امتحان شد و **هیچ
رنگی دیده نشد** — یعنی مسیر کلیک-برای-افزودن مشکلی نداشت. با یک سوال دقیق‌کننده
(«رنگ دقیقاً چه شکلیه؟ خط دور کانتینر یا پرشدگی کامل داخلش؟») مشخص شد منظور
یک **پرشدگی کامل پس‌زمینه‌ست**، نه فقط outline — این سرنخ داد که دنبال کلاس
CSS بگردم، نه فیلد دیتا. با `grep` پیدا شد: `.pb-drop-active` (کلاس راهنمای
drag-and-drop، هنگام کشیدن یک المان از پنل روی یک کانتینر، `background:
rgba(124,58,237,0.08)` — یک بنفش کم‌رنگ — نشون می‌ده) از طریق DOM خام
(`classList.add`) روی زون drop اضافه می‌شه، نه از طریق binding واکنشی Alpine.
با شبیه‌سازی مستقیم («این کلاس رو دستی روی یک کانتینر بذار، بعد addWidget+undo
کن») تأیید شد: چون این drag واقعی (`draggable="true"` + eventهای native
`dragover`/`dragleave`/`drop`) هست نه SortableJS، ترتیب اجرای
`dragenter`/`dragleave` بین المان‌های تودرتو/هم‌پوشان یک مشکل شناخته‌شده و
غیرقابل‌اعتماد مرورگرهاست — یک drag سریع یا نیمه‌کاره می‌تونه این کلاس رو
روی یک زون جا بذاره؛ چون Alpine در `undo()`/`redo()` نودهای DOM رو **دوباره
می‌سازه نه حذف می‌کنه** (morph)، این کلاسِ خامِ اضافه‌شده با classList دستی از
undo/redo جون سالم به‌در می‌بره و روی هر کانتینری که حالا اون موقعیت DOM رو
داره باقی می‌مونه. رفع شد با دو لایه:
1. تابع جدید `clearDropActive()` — بعد از `undo()`/`redo()` (داخل
   `$nextTick`) صدا زده می‌شه تا هر کلاس جامونده رو پاک کنه
2. یک `document.addEventListener('dragend', ..., true)` سطح-سند (capture
   phase، دقیقاً همون الگوی BUG-01) به‌عنوان safety net — حتی اگه
   `dragend` روی خودِ آیتم کشیده‌شده fire نشه، این یکی هر جا `dragend` رخ
   بده کلاس رو پاک می‌کنه
تست شد: کلاس رو دستی شبیه‌سازی کردم (`rgba(124,58,237,0.08)` — دقیقاً همون
رنگی که کاربر توصیف کرد)، بعد `addWidget()`+`undo()` → کلاس پاک شد؛ جدا یک
`dragend` مصنوعی dispatch کردم → کلاس هم اونجا پاک شد. **درس**: وقتی کاربر
یک باگ بصری گزارش می‌ده که با تست مستقیم تابع/کلیک واقعی UI بازتولید نمی‌شه،
قبل از نتیجه‌گیری «قابل بازتولید نیست»، دقیقاً بپرس رنگ/شکل مشکل چه‌جوریه
(outline در مقابل fill پر یک سرنخ کلیدی بود) — و به‌جای دنبال کردن دیتا
(`style.background`)، دنبال کلاس‌های CSS transient/موقتی هم بگرد که با DOM
خام (نه binding واکنشی) اضافه/حذف می‌شن، چون این‌ها دقیقاً جایی هستن که از
چرخه‌ی state management عادی (و از history/undo) جا می‌مونن.

**⚠️ ادامه‌ی BUG-09 — اولین رفع کافی نبود، رفع کامل شد:** کاربر با اسکرین‌شات
واقعی (۳ مرحله) نشون داد رنگ همچنان هست — و مهم‌تر، رنگش **خاکستری/تیره**
بود نه بنفش کم‌رنگِ `.pb-drop-active`، و روی **هم کانتینر مادر هم کانتینرهای
داخلی** ظاهر می‌شد (داخلی‌ها تیره‌تر از مادر). این نشون داد رفع اولیه (فقط
`.pb-drop-active`) کافی نبوده. سعی شد دقیقاً همون صحنه (Header Builder، ویجت
«نوار جستجو») بازتولید بشه ولی چون اون صفحه نیاز به لاگین ادمین داره و از این
session در دسترس نبود، به‌جاش صفحه‌ی تست (۱۱۴) با انواع ویجت امتحان شد — بازم
رنگی دیده نشد با تست مستقیم، ولی یک نکته‌ی جانبی واقعی پیدا شد: بعد از
`undo()`، کلاس `pb-empty-self` (که فقط outline خط‌چین می‌ذاره، نه پرشدگی) گاهی
درست sync نمی‌شه — جدا از مشکل اصلی، هنوز audit نشده.
با بررسی کد Sortable، مشخص شد کلاس‌های **`ghostClass`/`chosenClass`/
`dragClass`** SortableJS (یعنی `.pb-ghost`/`.pb-chosen`/`.pb-dragging`) هم
دقیقاً از همون خانواده باگ رنج می‌برن: `.pb-ghost { opacity:0.4;
background:#e0e7ff !important; ... }` — یک بنفش/لاوندر کم‌رنگ با opacity ۴۰٪،
که وقتی روی **دو سطح تودرتو** (هم مادر هم فرزند) هم‌زمان بمونه، دو لایه‌ی
نیمه‌شفاف روی هم می‌شینن و بصری تیره‌تر/خاکستری‌تر به نظر می‌رسه — دقیقاً
مطابق توصیف کاربر («مادر خاکستری، داخلی‌ها تیره‌تر از مادر»). چون
`initElementPanelDrag()` روی هر native drag (از پنل المان‌ها) تمام نمونه‌های
SortableJS رو موقتاً `disabled` می‌کنه و بعد دوباره فعال، این handoff بین دو
سیستم drag (native HTML5 + SortableJS) دقیقاً همون شرایط race مشابه
`.pb-drop-active` رو برای این ۳ کلاس هم فراهم می‌کنه.
**رفع کامل**: تابع `clearDropActive()` به `clearDragArtifacts()` تغییر نام
پیدا کرد و حالا هر ۴ کلاس (`pb-drop-active`, `pb-ghost`, `pb-chosen`,
`pb-dragging`) رو پاک می‌کنه؛ صدا زده می‌شه از: (۱) بعد از `undo()`/`redo()`
(جای قبلی)، (۲) `document`-level `dragend` (جای قبلی)، (۳) **جدید**: داخل
`onEnd` خودِ SortableJS (لایه‌ی ایمنی اضافه، چون SortableJS معمولاً خودش این
کلاس‌ها رو پاک می‌کنه ولی نه همیشه در این حالت هم‌زیستی دو سیستم drag)، (۴)
**جدید**: ابتدای هر `dragstart` پنل المان‌ها (پاک‌سازی هر باقی‌مونده‌ی قبلی
قبل از شروع drag جدید). تست شد: هر دو کلاس (`pb-ghost` هم‌زمان روی مادر و
فرزند، دقیقاً با همون رنگ/opacity که کاربر توصیف کرد) رو دستی شبیه‌سازی کردم
و تأیید شد `addWidget()`+`undo()` پاکشون می‌کنه؛ یک `dragstart` مصنوعی هم
جدا تست شد و پاک‌سازی رو تأیید کرد. **درس تکمیلی**: وقتی گزارش کاربر با
اسکرین‌شات دقیق‌تر باشه، جزئیات بصری (رنگ خاص، اینکه چند سطح تودرتو درگیرن)
سرنخ حیاتی‌ان — رنگ «بنفش کم‌رنگ» با «خاکستری/تیره» فرق داره، و این تفاوت
دقیقاً به کلاس/مکانیزم متفاوتی اشاره داشت.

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

#### BUG-11 — ریشه‌ی واقعی BUG-09 اشتباه تشخیص داده شده بود، پیدا و رفع شد

بعد از این‌که کاربر گزارش داد رفع BUG-09 (کلاس‌های drag) کافی نبوده، با کمک
مستقیم کاربر (چون به Header Builder دسترسی نداشتم و کاربر با راهنمایی
قدم‌به‌قدم از DevTools مقادیر واقعی رو برام فرستاد) واقعاً پیدا شد: **مشکل
اصلاً به drag یا SortableJS ربطی نداشت.** با یک اسکریپت کنسول (`forEach` روی
تمام المان‌های canvas که `getComputedStyle` غیرشفاف داشتن) دقیقاً همین پیدا
شد: `DIV (بدون کلاس) | bg: rgba(0, 0, 0, 0.5)` — چهار بار، یکی برای هر
کانتینر. این دقیقاً همون لایه‌ی «روکش پس‌زمینه» (overlay) هست. اما وقتی دیتای
واقعی رو چک کردیم (`container.style.overlay` روی تمام کانتینرها، با یک تابع
recursive توی کنسول)، **همه‌شون `enabled: false` بودن** — یعنی دیتا درست
بود، ولی DOM هنوز لایه‌ی overlay رو نشون می‌داد!

**ریشه‌ی واقعی**: لایه‌ی overlay توی `container-node.blade.php` دو binding
جدا داشت: `x-show="container.style.overlay && container.style.overlay.enabled"`
+ `:style="generateOverlayStyle(container)"`. بعد از `undo()`/`redo()` که
`this.config` رو کامل جایگزین می‌کنه، `:style` درست re-evaluate می‌شد (تأیید
شده — رنگ/گرادیان درست آپدیت می‌شدن) ولی `x-show` گاهی **stale** می‌موند و
لایه رو visible نگه می‌داشت حتی وقتی `enabled` دوباره `false` شده بود. این
همون کلاس مشکلیه که BUG-10 (`pb-empty-self`) هم داره — یک binding واکنشیِ
**جداگانه** (نه همون `:style`ای که مستقیماً تأیید شده کار می‌کنه) که بعد از
جایگزینی کامل `config` سره reactive-tracking‌ش رو گم می‌کنه.

**رفع**: `x-show` کاملاً حذف شد؛ به‌جاش `generateOverlayStyle()` خودش چک
`if (!ov || !ov.enabled) return 'display:none';` رو داره — یعنی الان فقط
**یک** binding (`:style`، همونی که از قبل تأیید شده بود درست کار می‌کنه)
هم نمایش/عدم‌نمایش هم محتوای overlay رو کنترل می‌کنه. تست شد با چرخه‌ی کامل
enable→saveHistory→disable→saveHistory→undo→undo→redo (دقیقاً همون مسیر
`this.config` جایگزینی که باگ رو ایجاد می‌کرد) — `enabled` واقعی همیشه با
`display:none` بودن/نبودن DOM یکی بود.

**درس مهم برای آینده**: وقتی یک المان هم `x-show` (یا `x-if`) هم `:style`/
`:class` جدا داره، و بعد از `undo()`/`redo()` (یا هر عملیاتی که `config` رو
کامل جایگزین می‌کنه) رفتار عجیب/stale دیده شد — قبل از فرض کردن مشکل کجاست،
هر دو binding رو مستقل تست کن؛ اگه یکی (مثلاً `:style`) درست کار می‌کنه ولی
اون یکی (`x-show`) نه، **راه‌حل امن‌تر ادغام هر دو تو همون binding کارکننده
است**، نه دیباگ کردن این‌که چرا اون یکی stale می‌مونه. این دومین‌باره که این
الگو (دو binding جدا روی یک المان، یکی بعد از config-replace استیل می‌مونه)
پیدا می‌شه — اگه سومین‌بار هم تکرار شد، شاید ارزششو داشته باشه یک audit کلی
روی همه‌ی `x-show`های کنار `:style`/`:class` جدا انجام بشه.

**نکته‌ی روش‌شناسی**: چون به‌خاطر نیاز به لاگین ادمین نمی‌تونستم مستقیم
Header Builder رو تست کنم، کاربر با صبر زیاد از DevTools مرورگر خودش
(Elements → Computed، و بعد چند خط اسکریپت کنسول که براش نوشتم) اطلاعات
دقیق رو برام فرستاد. این روش (دادن اسکریپت‌های کوچیک copy-paste-Enter به
کاربر برای جمع‌آوری دیتای تشخیصی) وقتی صفحه‌ی مورد نظر در دسترس مستقیم
Claude نیست، جواب داد — بهتر از حدس زدن مکرر بود.

### فیچر جدید — جستجو در پنل «تب المان‌ها» (المنتور-پریتی)

کاربر خواست بالای پنل لیست المان‌ها (سمت راست، وقتی چیزی انتخاب نشده — دسته‌بندی‌های
هدر/طرح‌بندی/المان‌ها/رسانه/محتوا/تعاملی/ابزار) یک باکس جستجو مثل المنتور اضافه بشه که
با تایپ کردن، لیست فیلتر بشه. صریحاً گفت طراحی باید دقیقاً مثل بقیه‌ی جاهایی باشه که تا
الان با هم کار کردیم: یک‌خط، همون ارتفاع سراسری (۲۵px، کلاس `.pb-input`).

**تصمیم معماری**: این پنل یک HTML استاتیک دستی‌نویسه (نه `x-for` روی یک آرایه‌ی JS) —
عمداً همینطوری موند، چون کاربر گفت گاهی خودش می‌خواد ویجت‌های کم‌کاربرد رو دستی حذف
کنه یا تغییر بده؛ تبدیلش به یک آرایه‌ی دیتا-محور یک ریفکتور بزرگ و غیرضروری بود. برای
همین جستجو هم به‌جای فیلتر کردن یک data source، مستقیم روی DOM موجود کار می‌کنه — بدون
هیچ تغییری در ساختار ۴۴ آیتم `.pb-element-item` موجود.

**پیاده‌سازی**: یک تابع vanilla JS ساده (`pbFilterElements`) دقیقاً کنار `pbSwitchTab`
موجود اضافه شد (همون الگوی script سراسری خارج از Alpine که از قبل توی همین فایل برای
رفتار پنل استفاده می‌شد، نه یک متد جدید Alpine). روی هر تایپ (`oninput`)، فرزندهای مستقیم
`#pb-panel-elements` رو پیمایش می‌کنه: اگه `.pb-element-item` باشه، متن `<span>` آخرش
(اسم فارسی ویجت) رو با query مقایسه می‌کنه؛ اگه `.pb-el-section-label` باشه، بر اساس
اینکه آیتم‌های زیرش (تا لیبل بعدی) حداقل یک match داشتن یا نه، خودش هم مخفی/نمایان
می‌شه — تا دسته‌بندی‌های خالی از نتیجه (مثلاً جستجوی «دکمه» فقط ۲ تا از ۹ لیبل رو نشون
می‌ده) توی جستجو دیده نشن.

باکس جستجو با `grid-column:1 / -1` (چون `#pb-panel-elements` خودش `display:grid;
grid-template-columns:1fr 1fr` هست، دقیقاً همون تکنیکی که `.pb-el-section-label` برای
تمام-عرض‌بودن استفاده می‌کنه) بالای همه‌چیز، قبل از اولین لیبل («هدر») اضافه شد؛ یک
آیکون ذره‌بین (`fa-magnifying-glass`) داخلش، کلاس `.pb-input` استاندارد.

تست شد: جستجوی «دکمه» → فقط ۲ آیتم («دکمه هدر»، «دکمه») و فقط ۲ لیبل غیرخالی
(«هدر (Header Builder)»، «المان‌ها») نمایان موندن؛ جستجوی یک متن بی‌نتیجه → همه‌چیز
(۰ آیتم، ۰ لیبل) مخفی شد؛ پاک کردن جستجو → هر ۴۴ آیتم و ۹ لیبل برگشتن. ارتفاع باکس
هم مستقیم چک شد: `25px`، دقیقاً مطابق استاندارد پروژه.

**فالوآپ فوری**: کاربر گفت فضای خالی زیاده، خواست هر ردیف ۳ ستون باشه (بود ۲).
`#pb-panel-elements { grid-template-columns: 1fr 1fr }` → `repeat(3, 1fr)`. تست شد
حتی طولانی‌ترین لیبل‌ها («دسته‌بندی محصولات»، «شبکه‌های اجتماعی») بدون overflow به
دو خط می‌شکنن (`scrollWidth <= clientWidth`)، `min-height:64px` موجود جواب داد،
نیازی به کوچیک‌کردن آیکون/فونت نبود.

**فالوآپ دوم**: سه درخواست جدا روی همین پنل:
1. دسته‌بندی «طرح‌بندی» (فقط شامل «کانتینر») از جایگاه دوم به **اولین** دسته
   منتقل شد — قبل از «هدر (Header Builder)»
2. فاصله‌ی **بیرونیِ** باکس جستجو (نه padding داخلیش) از بالا (فاصله با
   تب‌های «المان‌ها/ویرایش») و پایین (فاصله با اولین لیبل دسته‌بندی) بیشتر
   شد: `margin-bottom:4px` تنها → `margin:12px 0 14px` (هم بالا هم پایین)
3. پس‌زمینه‌ی خودِ کارت‌های ویجت (`.pb-element-item { background:#f8fafc }`)
   کاملاً حذف شد (`transparent`)؛ پس‌زمینه‌ی خودِ آیکون‌ها هم
   (`.pb-el-icon { background:#e2e8f0 }`) به یک بوردر `1px solid #e2e8f0`
   تبدیل شد — همون رنگ قبلی، ولی به‌جای پرشدگی، فقط دورش خط کشیده شده.
   اندازه‌ی آیکون (۳۶×۳۶) دست‌نخورده موند (پروژه `box-sizing:border-box`
   سراسری داره، پس بوردر چیزی از فضای داخلی کم نکرد)
تست شد: ترتیب دسته‌ها، مقدار margin بالا/پایین باکس جستجو، رنگ‌های
transparent/border جدید، و اینکه جستجو (روی «کانتینر») بعد از جابه‌جایی
دسته‌ها هنوز درست کار می‌کنه — هر ۵ مورد تأیید شدن.

**فالوآپ سوم — شروع تعویض آیکون‌های پنل المان‌ها به MDI نازک**: کاربر گفت
می‌خواد آیکون‌های Font Awesome solid فعلی رو تدریجاً با آیکون‌های MDI
outline (نازک‌تر) عوض کنه. اولین مورد: آیکون «کانتینر»
(`fa-solid fa-border-all` → `mdi mdi-view-grid-plus-outline`، انتخاب خودِ
کاربر بعد از پیشنهادهای من). چون قراره بعداً یک ویجت/چیدمان «Grid» جدا هم
ساخته بشه، کاربر عمداً `view-grid-outline` (بدون +) رو برای اون نگه داشت —
یعنی این دو آیکون از قبل به‌عنوان یک جفت مرتبط (grid ساده / grid+افزودن)
تصمیم‌گیری شدن، برای وقتی که Grid ساخته بشه دوباره لازم نیست دنبال آیکون
جدید بگردیم. قبل از اعمال، وجود کلاس توی فایل نصب‌شده‌ی `@mdi/font` با grep
تأیید شد (چون این پروژه از self-hosted npm استفاده می‌کنه، نه CDN — هر
آیکونی که پیشنهاد می‌شه باید واقعاً توی نسخه‌ی نصب‌شده باشه، نه فقط توی سایت
pictogrammers.com پیدا بشه).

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
