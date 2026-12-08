# مجوزها و انتشار در مارکت‌پلیس (ThemeForest/CodeCanyon)

ممیزی: ۲۰۲۶-۱۲-۰۸. قبل از ساختن هر بسته‌ای که فروخته یا بیرون از سایت‌های خودمان توزیع می‌شود،
این فایل را بخوان. فهرست اجزای شخص ثالث و مجوزشان: `CREDITS.md` (ریشه) + متن کامل در `licenses/`.
مجوز خود محصول: `LICENSE.txt` (proprietary؛ `composer.json` دیگر MIT نیست).

## قانون ثابت
هر وابستگی/فونت/آیکون/تصویر تازه ⇒ در **همان commit** یک ردیف در `CREDITS.md` + متن مجوز در
`licenses/`. تست `tests/Feature/ThirdPartyCreditsTest.php` اگر پکیج `dependencies` در `package.json`
یا `require` در `composer.json` در `CREDITS.md` نیامده باشد شکست می‌خورد.
فقط مجوزهای MIT / ISC / BSD / Apache-2.0 / OFL-1.1 / CC0 / CC BY. هرگز: CC BY-NC، «رایگان برای
استفاده‌ی شخصی»، Font Awesome Pro، آیتم خریداری‌شده از Envato/جای دیگر، کد کپی‌شده از Elementor یا هر
افزونه‌ی GPL وردپرس.

## مسدودکننده‌های انتشار (تا رفع نشده‌اند بسته‌ی فروش ساخته نشود)

1. **حساب فروشنده.** Envato ایران را در فهرست کشورهای محدود دارد: حساب کسی که «به‌طور معقول» ساکن
   آن تشخیص داده شود غیرفعال و موجودی‌اش مسدود می‌شود
   (https://help.author.envato.com/hc/en-us/articles/360000471303). ثبت حساب با هویت/اقامت غیرواقعی
   نقض شرایط Envato است. پیش از هر کاری باید با مشاور حقوقی روشن شود چه شخص/شرکتی، با اقامت واقعی
   کجا، صاحب حساب می‌شود. (یک CMS لاراولی مستقل معمولاً در CodeCanyon ‹ PHP Scripts عرضه می‌شود، نه
   ThemeForest.)
2. **RedParts (اثر Kos، ThemeForest item 24735474).** Envato اجازه‌ی گذاشتن آیتم نویسنده‌ی دیگر در
   فایل دانلودی را فقط با لایسنس Extended + اجازه‌ی کتبی صاحب اثر + داخل یک آیتم بزرگ‌تر اصیل می‌دهد.
   این‌ها باید از بسته‌ی فروش بیرون بمانند یا بازنویسی شوند:
   - `template/` (کل HTML مرجع؛ در `release_exclude` هست)
   - `public/themes/default-shop/`، `resources/themes/default-shop/` (قالب «RedShop»)
   - `public/themes/demo-theme/`، `resources/themes/demo-theme/` (از assets همان قالب استفاده می‌کند)
   - `resources/views/layouts/app.blade.php` (CSS ردپارتس را با `theme_asset()` لود می‌کند) و
     `resources/js/redshop-customizer.js`
   - ویوهای Blade با مارک‌آپ ردپارتس که هنوز override بوت‌استرپ ندارند: `frontend/faq`،
     `auth/login`، `frontend/shop/index` (ریشه، کد مرده)، `frontend/home-2`،
     `components/theme/featured-product-card*`، `widgets/types/search`/`product_search`،
     `modules/FlashSale/.../deal-zone`، ویوهای `modules/Aggregator/.../front/products/*`.
     (فهرست با اسکن کلاس‌های BEM مشترک با `template/css/style.css` به‌دست آمد: ۳۷ فایل با ≥۵ کلاس
     مشترک، که بیشترشان در `bootstrap-classic` override شده‌اند.)
   - مسیر درست: قالب RedShop به ریپوی همان سایت‌هایی برود که لایسنس RedParts دارند (هر لایسنس = یک
     سایت)، و هسته فقط با `bootstrap-classic` منتشر شود.
3. **کد GPLv3 المنتور پرو در ویجت «نمونه کار».** `modules/ArtMentor/Resources/views/widgets/portfolio.blade.php`
   (CSS پایه عیناً از `widget-posts.min.css` 3.32 + کلاس‌های `elementor-*`) و
   `public/js/artmentor/portfolio.js` (هندلرهای Posts/Portfolio منتقل‌شده). Envato «100% GPL» را فقط برای
   قالب/افزونه‌ی وردپرس می‌پذیرد؛ کد مشتق از GPLv3 داخل یک آیتم غیروردپرسی با لایسنس Envato تناقض
   دارد. باید clean-room بازنویسی شود (کلاس‌های `pb-portfolio__*`، CSS و JS نوشته‌شده از روی رفتار، نه
   از روی سورس).
4. ~~**انیمیشن‌های هاور.**~~ ✅ **رفع شد ۲۰۲۶-۱۲-۰۸**: بخش افکت‌های هاور
   `public/css/builder-animations.css` از صفر با کد خودمان نوشته شد (اندازه، زمان‌بندی، منحنی و
   keyframeهای مستقل، فعال با `:focus-visible` به‌جای `:focus`، و احترام به «کاهش حرکت»). فقط کلید
   ۲۷ گزینه (`grow`، `pulse`، …) برای سازگاری با داده‌ی ذخیره‌شده ماند — نام یک افکت ایده است، نه کد.

## ریسک متوسط (تصمیم صاحب محصول)
- **TinyMCE 8 = GPL-2.0-or-later.** توزیعش مجاز است و اعلان/منبعش اضافه شد
  (`public/tinymce/SOURCE-AND-LICENSE.txt`)، ولی اینکه اسکریپت بیلدر مشتق آن حساب شود محل بحث است.
  امن‌ترین: ویجت متن بیلدر هم به Jodit (MIT، از قبل در پروژه) منتقل شود.
- نام‌های `codevz_*` (برند سازنده‌ی قالب Xtra) به‌عنوان برچسب در کشوی «اندازه تصویر» کاستومایزر دیده
  می‌شوند؛ برچسب‌ها خنثی شوند (کلید ذخیره‌شده بماند).
- کامنت‌های «عیناً از المنتور» در کد ارسالی قبل از انتشار پاک شوند؛ در تبلیغ/عنوان آیتم از
  «Elementor» استفاده نشود (راهنمای علامت تجاری المنتور استفاده‌ی تجاری را منوط به اجازه کرده).

## پاک (بررسی‌شده)
وابستگی‌های composer (MIT/BSD/Apache؛ dompdf با LGPL به‌صورت سورس)، npm (MIT/OFL/Apache)، فونت‌ها
(همه OFL)، آیکون‌ها (Tabler MIT، Font Awesome Free، MDI)، قالب `bootstrap-classic` (CSS خودمان +
Bootstrap MIT)، شکل‌های جداکننده (مسیرهای SVG ساده‌ی خودمان).
