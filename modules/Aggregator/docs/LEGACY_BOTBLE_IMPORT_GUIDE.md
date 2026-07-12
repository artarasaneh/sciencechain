# راهنمای Import کاتالوگ قدیمی Botble (فاز ۵)

این راهنما فقط برای **صاحب سایت** است — همه‌ی مراحل زیر روی **محیط local**
(همین جایی که Claude Code اجرا می‌شود) انجام می‌شود، نه روی production.

## مرحله ۰ — پیش‌نیاز: import کردن ۴ فایل SQL به جداول staging محلی

۴ فایل dump که در ریشه‌ی پروژه گذاشته شده‌اند (`ec_products.sql`,
`slugs.sql`, `ec_product_categories.sql`, `ec_product_category_product.sql`)
باید یک‌بار در دیتابیس **local** (`my_cms`) با نام‌های `legacy_` وارد شوند.
این کار را می‌توانید از طریق phpMyAdmin (تغییر نام هر جدول موقع import) یا
با دستور زیر در ترمینال انجام دهید:

```bash
sed 's/`ec_products`/`legacy_ec_products`/g' ec_products.sql > /tmp/legacy_ec_products.sql
sed 's/`slugs`/`legacy_slugs`/g' slugs.sql > /tmp/legacy_slugs.sql
sed 's/`ec_product_categories`/`legacy_ec_product_categories`/g' ec_product_categories.sql > /tmp/legacy_ec_product_categories.sql
sed 's/`ec_product_category_product`/`legacy_ec_product_category_product`/g' ec_product_category_product.sql > /tmp/legacy_ec_product_category_product.sql

mysql -h127.0.0.1 -P3306 -uroot -proot my_cms < /tmp/legacy_ec_products.sql
mysql -h127.0.0.1 -P3306 -uroot -proot my_cms < /tmp/legacy_slugs.sql
mysql -h127.0.0.1 -P3306 -uroot -proot my_cms < /tmp/legacy_ec_product_categories.sql
mysql -h127.0.0.1 -P3306 -uroot -proot my_cms < /tmp/legacy_ec_product_category_product.sql
```

(نام دیتابیس/رمز عبور را با مقادیر واقعی `.env` جایگزین کنید.)

تصاویر خودتان از قبل به‌صورت دستی روی **production** (`touchvitrin.com/storage/...`)
قرار داده شده‌اند — این دستور فقط لینک تصویر می‌سازد و با HTTP واقعی روی
production چک می‌کند، فایلی را جابه‌جا نمی‌کند.

## مرحله ۱ — اجرای import (محلی)

```bash
php artisan aggregator:import-legacy-botble-catalog
```

خروجی شامل تعداد ساخته‌شده/به‌روزشده/رد‌شده و نتیجه‌ی verify کردن هر
image_url (200 یا شکسته) است. اگر تعداد قابل‌توجهی تصویر شکسته گزارش شد،
قبل از رفتن به مرحله بعد آن‌ها را بررسی کنید (شاید هنوز همه فایل‌ها را
آپلود نکرده‌اید).

می‌توانید بدون HTTP verify (سریع‌تر، برای تست) اجرا کنید:

```bash
php artisan aggregator:import-legacy-botble-catalog --skip-image-verify
```

این دستور **idempotent** است — اجرای دوباره فقط ردیف‌های موجود را
به‌روزرسانی می‌کند، ردیف تکراری نمی‌سازد.

## مرحله ۲ — ساخت فایل SQL برای production

```bash
php artisan aggregator:export-legacy-botble-sql --batch={شماره batch از خروجی مرحله ۱}
```

فایل نهایی در `storage/app/private/aggregator-legacy-import-batch-{id}.sql`
ساخته می‌شود. این فایل:
- ستون `id` ندارد (production خودش شماره می‌دهد).
- فقط شامل همین batch است (نه کل جدول).
- `agg_site_id` را با یک subquery پویا مشخص می‌کند، پس مهم نیست که «فروشگاه
  اصلی» روی production چه id عددی دارد.

## مرحله ۳ — وارد کردن فایل SQL روی production (شما این کار را می‌کنید)

از طریق phpMyAdmin پنل هاست، فایل ساخته‌شده در مرحله ۲ را روی دیتابیس
production وارد کنید (Import → انتخاب فایل → Go).

## مرحله ۴ — تطبیق محصولات (روی production، بعد از تأیید مرحله ۳)

بعد از اینکه مطمئن شدید SQL با موفقیت وارد شد، این دستور را **روی
production** (نه محلی) اجرا کنید — دقیقاً مثل بقیه دستورات artisan این
پروژه (از طریق همان روش cron/SSH که تا الان استفاده می‌کردید):

```bash
php artisan aggregator:match-legacy-botble-products
```

این مرحله محصولات تازه‌وارد را وارد پایپ‌لاین تطبیق فروشندگان (فاز ۲)
می‌کند — قبل از این مرحله، همه محصولات import‌شده بدون canonical (بدون
لینک به سایر فروشندگان) هستند و در سایت دیده می‌شوند، فقط جدول مقایسه
قیمت با سایر فروشندگان هنوز شکل نگرفته.

## نکات

- محصولاتی که Botble برایشان اسلاگ ثبت نکرده بود (طبق بررسی، ۲۰ محصول)
  import نشدند تا اسلاگ ساختگی جایگزین اسلاگ واقعی نشود — این‌ها در
  خروجی مرحله ۱ با دلیل `missing_slug` گزارش می‌شوند.
- محصولات variation (`is_variation=1`) عمداً import نشدند (خارج از scope
  این فاز).
- `content` (توضیح بلند/HTML) در ستون جدید `long_description` ذخیره و در
  تب «توضیحات تکمیلی» صفحه محصول نمایش داده می‌شود — جدا از `description`
  کوتاه.
