# نقشه‌ی فایل‌های «قالب پیش‌فرض بوت‌استرپ» + سفارشی‌سازی قالب‌ها

این فایل برای این ساخته شده که وقتی روی بخش «قالب/کاستومایزر» کار می‌کنیم،
لازم نباشه کل پروژه Grep/Explore بشه — دقیقاً همین فایل‌ها کافیه.

⚠️ این ماژول **نیست** (بر خلاف `modules/ArtMentor/`) — پخش شده روی چند
مسیر از پروژه‌ی اصلی. اگه یک روز جداسازی فیزیکی (مثل ArtMentor) لازم شد،
این لیست دقیقاً همون چیزیه که باید منتقل بشه.

## وضعیت فعلی (طبق CLAUDE.md)
- «قالب پیش‌فرض بوت‌استرپ» (bootstrap-classic): فاز ۱-۵ کامل — هدر/فوتر/
  صفحه‌اول/فروشگاه/محصول/سبد/تسویه‌حساب/حساب‌کاربری/وبلاگ/صفحات ثابت/۴۰۴
- بخش «ابزارک‌ها»ی پنل سفارشی‌سازی این قالب: **ناقص** — چند نوع ویجت هنوز
  رندر واقعی روی سایت ندارن (فقط UI+ذخیره)
- بخش «شاپ» (فروشگاه) در پنل سفارشی‌سازی بوت‌استرپ: **هنوز کار نشده**

## کنترلرها
- `app/Http/Controllers/Admin/BootstrapCustomizerController.php` — پنل کامل
  سفارشی‌سازی قالب bootstrap-classic (رنگ‌ها، تایپوگرافی، سربرگ، پاورقی،
  فهرست‌ها، ابزارک‌ها، ...)
- `app/Http/Controllers/Admin/BootstrapThemeCustomizerController.php` —
  نسخه‌ی جداگانه/اولیه (بررسی کن هنوز استفاده می‌شه یا legacy مونده)
- `app/Http/Controllers/Admin/ThemeCustomizerController.php` — کاستومایزر
  قالب RedShop (پیش‌فرض سایت)، جدا از بوت‌استرپ

## Frontend / JS
- `resources/js/bootstrap-customizer.js` — کل منطق پنل بوت‌استرپ کاستومایزر
  (فایل بزرگ، وانیلا JS، بدون Alpine — تصمیم معماری عمدی)
- `resources/js/redshop-customizer.js` — منطق پنل کاستومایزر RedShop
- `resources/js/app.js` — شامل Tabler + Material Design Icons (self-hosted،
  برای هر دو پنل کاستومایزر و ArtMentor)

## Views
- `resources/views/admin/themes/bootstrap-customizer.blade.php` — شِل کامل
  پنل بوت‌استرپ کاستومایزر (صفحه‌ی مستقل، بدون لایوت ادمین)
- `resources/views/admin/themes/customize-bootstrap.blade.php` — صفحه‌ی
  سفارشی‌سازی BootstrapThemeCustomizerController
- `resources/views/admin/themes/customize.blade.php` — صفحه‌ی سفارشی‌سازی
  RedShop
- `resources/views/admin/themes/index.blade.php` — لیست قالب‌های سراسری سایت

## پشتیبانی/زیرساخت
- `app/Support/ThemeColor.php` — الگوریتم darken/lighten HSL برای رنگ اصلی/
  دوم (هم PHP هم پورت JS در `redshop-customizer.js`/`_footer.blade.php`)
- `app/Services/ThemeService.php` — resolver قالب فعال + override ویوهای
  namespaced ماژول‌ها (`resources/themes/{slug}/views/vendor/{namespace}`)
- `app/helpers.php` — `bs_global_style_css()`, `bs_normalize_style_data()`,
  `bs_render_topbar_element()` و بقیه‌ی هلپرهای رندر GSE بوت‌استرپ

## قالب bootstrap-classic (فایل‌های خودِ تم)
- `resources/themes/bootstrap-classic/` — کل ویوهای override قالب
- `public/themes/bootstrap-classic/` — asset های self-hosted (Bootstrap 5، CSS)
- `public/themes/default-shop/css/theme-color-overrides*.css` — override
  رنگ برای قالب RedShop (پیش‌فرض)، تولیدشده برای پشتیبانی از رنگ‌های دلخواه

## دیتابیس
- `database/seeders/ThemeSeeder.php`
- `database/migrations/2026_09_09_000001_seed_bootstrap_classic_theme.php`

## Routes
داخل `routes/web.php`، زیر گروه `admin.themes.*` و
`admin.themes.bootstrap.*` — دنبال `BootstrapCustomizerController`/
`BootstrapThemeCustomizerController` بگرد.

## باقی‌مونده (طبق آخرین وضعیت مستندشده)
- رندر واقعی روی سایت برای چند نوع ویجت هنوز پیاده نشده (فقط UI+ذخیره)
- بخش «شاپ» پنل سفارشی‌سازی بوت‌استرپ کاستومایزر اصلاً شروع نشده
