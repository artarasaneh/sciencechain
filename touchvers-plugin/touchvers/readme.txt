=== TouchVers ===
Contributors: artarasaneh
Requires at least: 6.0
Tested up to: 6.5
Requires PHP: 7.4
Requires plugins: woocommerce
Stable tag: 1.0.0
License: MIT

اتصال فروشگاه ووکامرس این سایت به تجمیع‌کننده TouchVitrine.

== توضیحات ==

این پلاگین محصولات، قیمت، موجودی و تنوع‌های ووکامرس این سایت را به‌صورت
خودکار با پلتفرم TouchVitrine همگام می‌کند.

== نصب ==

1. پوشه `touchvers` را در `wp-content/plugins/` قرار بده (یا زیپ کن و از
   بخش «افزونه‌ها > افزودن افزونه > بارگذاری افزونه» آپلود کن).
2. افزونه را فعال کن (ووکامرس باید از قبل فعال باشد).
3. از منوی ادمین وارد «TouchVers» شو.
4. آدرس سایت TouchVitrine، Site ID، و کلید مخفی (که در پنل فروشنده
   TouchVitrine یک‌بار نمایش داده می‌شود) را وارد کن و «ذخیره و اتصال» را بزن.
5. اگر handshake موفق شود، سایت در TouchVitrine وارد وضعیت
   «در انتظار بررسی ادمین» می‌شود و import اولیه کاتالوگ به‌صورت خودکار
   (queued) از سمت TouchVitrine آغاز می‌گردد.

از این پس، هر تغییر در محصول/قیمت/موجودی/تنوع به‌صورت خودکار push می‌شود.
اگر TouchVitrine موقتاً در دسترس نباشد، تغییرات در یک صف محلی ذخیره و هر
۵ دقیقه توسط WP-Cron دوباره ارسال می‌شوند.

== Changelog ==

= 1.0.0 =
* نسخه اولیه — handshake، push افزایشی، پشتیبانی از bulk pull، صف retry.
