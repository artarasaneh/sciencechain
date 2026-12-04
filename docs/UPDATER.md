# سیستم نسخه‌گذاری و به‌روزرسانی ArtaCMS

این سند مرجع کامل سه چیز است: **نسخه‌گذاری**، **ساخت بسته‌ی آپدیت** (روی سیستم
توسعه‌دهنده) و **نصب آپدیت** (روی سایت مشتری، بدون ترمینال). قانون‌های دائمی
مرتبط: `RULES.md` ۴.۱۱.

---

## ۱. نسخه‌گذاری

- تک منبع نسخه: فایل `VERSION` در ریشه (فقط یک خط، مثل `0.9.0`).
  `config('artacms.version')` و `App\Support\AppVersion::current()` هر دو از همین فایل می‌خوانند.
- قالب [Semantic Versioning](https://semver.org): `MAJOR.MINOR.PATCH`
  - `PATCH` (0.9.0 → 0.9.1): فقط رفع باگ
  - `MINOR` (0.9.1 → 0.10.0): فیچر جدید، سازگار با قبل
  - `MAJOR` (0.x → 1.0.0): تغییر ناسازگار / اولین انتشار رسمی CodeCanyon
- هر نسخه یک بخش در `CHANGELOG.md` دارد (`## [0.9.1] - 2026-10-20` + خطوط `- ...`).
  همین خطوط داخل بسته می‌روند و در صفحه‌ی آپدیت به مدیر سایت نشان داده می‌شوند —
  و همان قالبی است که CodeCanyon در صفحه‌ی محصول می‌خواهد.

## ۲. یک‌بار برای همیشه: کلید امضا

```bash
php artisan artacms:keygen
```

- کلید خصوصی → `~/.artacms/update-signing.key` (خارج از ریپو، دسترسی 600).
- کلید عمومی → خودکار در `config/updater.php` (`public_key`) نوشته می‌شود → **commit کنید**.
- ⚠️ از کلید خصوصی یک نسخه‌ی پشتیبان امن خارج از کامپیوتر نگه دارید (مثلاً
  password manager). هرگز commit/ارسالش نکنید.
- **گم شدن کلید خصوصی** = دیگر نمی‌شود برای سایت‌های فعلی آپدیت معتبر ساخت (چون آن
  سایت‌ها فقط کلید عمومی قدیمی را می‌شناسند).
- **تعویض کلید** (`--force`): بسته‌ی بعدی باید هنوز با کلید **قدیمی** امضا شود ولی
  `config/updater.php`ی داخلش کلید عمومی **جدید** را داشته باشد؛ از آن به بعد با کلید
  جدید. بدون این پل، سایت‌ها بسته‌ی جدید را رد می‌کنند.
- تا `public_key` خالی است، هیچ سایتی هیچ بسته‌ای را نمی‌پذیرد (طراحی عمدی).

## ۳. انتشار یک نسخه (روی سیستم توسعه‌دهنده)

```bash
git pull
# 1) شماره‌ی نسخه
echo "0.9.1" > VERSION
# 2) یادداشت انتشار: بخش ## [0.9.1] - تاریخ در CHANGELOG.md
# 3) commit (بسته فقط از HEAD ساخته می‌شود)
git commit -am "release: 0.9.1"
# 4) ساخت بسته
php artisan artacms:release --from=v0.9.0
# 5) tag (برای --from انتشار بعدی)
git tag v0.9.1 && git push --tags
```

خروجی: `storage/app/releases/artacms-update-0.9.1.zip` — همین فایل را به مشتری بدهید.

### `artacms:release` دقیقاً چه می‌کند

1. `git archive HEAD` در یک پوشه‌ی موقت (فایل‌های commit‌نشده/محلی هرگز داخل بسته نمی‌روند)
2. `composer install --no-dev --optimize-autoloader --no-scripts` (بدون debugbar/telescope/pest)
3. `npm ci && npm run build` (یا با `--reuse-assets`، کپی `public/build` فعلی)
4. حذف مسیرهای توسعه (`release_exclude` در `config/updater.php`: tests، e2e، docs، prompt، ...)
   و مسیرهای محافظت‌شده (`protected`)
5. مانیفست `update.json` با sha256 و اندازه‌ی هر فایل + فهرست فایل‌های حذف‌شده از `--from` تا HEAD
6. امضای Ed25519 مانیفست + تأیید امضا با کلید عمومی config (کلید اشتباه = بسته ساخته نمی‌شود)
7. زیپ: `update.json` + `update.json.sig` + `files/...`

| گزینه | کاربرد |
|---|---|
| `--from=v0.9.0` | فایل‌هایی که از آن tag تا HEAD پاک شده‌اند روی سایت هم پاک شوند. بدون آن، فایل‌های حذفی (به‌جز `vendor` و `public/build`) روی سایت باقی می‌مانند. |
| `--min-version=0.9.0` | بسته روی نسخه‌های قدیمی‌تر نصب نشود (فقط برای آپدیت‌هایی که پیش‌نیاز دارند؛ بسته‌ها کامل‌اند و معمولاً لازم نیست). |
| `--reuse-assets` | به‌جای `npm ci/build` در کپی تمیز، `public/build` پوشه‌ی کاری کپی شود (سریع‌تر؛ مسئولیت به‌روز بودنش با شماست). |
| `--allow-dirty` | ساخت با تغییرات commit‌نشده (که داخل بسته نمی‌روند). |
| `--key=` / `--output=` / `--keep-build` | مسیر کلید خصوصی / پوشه‌ی خروجی / نگه داشتن پوشه‌ی موقت برای بررسی |

> ⚠️ `modules/Aggregator/` در `.gitignore` است (به درخواست کاربر روی گیت‌هاب نمی‌رود)،
> پس داخل هیچ بسته‌ای هم نیست.

## ۴. نصب آپدیت (مدیر سایت، بدون ترمینال)

پنل ادمین ‹ **به‌روزرسانی سیستم** (فقط نقش `super-admin`):

1. انتخاب فایل زیپ ‹ «بررسی بسته» — امضا، محصول، نسخه (باید جدیدتر باشد)، PHP،
   سلامت مسیرها و دسترسی نوشتن بررسی می‌شود. تا اینجا هیچ تغییری روی سایت نیست.
2. «شروع به‌روزرسانی» — مراحل خودکار، هرکدام در درخواست‌های کوتاه (برای
   `max_execution_time` هاست اشتراکی):

| مرحله | کار | اگر خطا داد |
|---|---|---|
| حالت تعمیر | سایت برای بازدیدکننده‌ها «در حال به‌روزرسانی» | — |
| استخراج | فایل‌ها در `storage/app/updates/{id}/staging` + چک sha256 هر فایل | شکست بدون تغییر؛ سایت از حالت تعمیر خارج می‌شود |
| پشتیبان دیتابیس | SQL کامل با PHP خالص (بدون mysqldump) | شکست بدون تغییر |
| جایگذاری | `rename` همه‌ی فایل‌ها در یک درخواست؛ نسخه‌ی قبلی هر فایل به `backup/files` و هر عمل در ژورنال | برگشت خودکار همه‌ی فایل‌ها از روی ژورنال (حتی اگر درخواست وسط کار مرده باشد) |
| دیتابیس | `migrate --force` با کد جدید | برگشت خودکار فایل‌ها |
| پایان | `optimize:clear`، `opcache_reset`، خروج از حالت تعمیر، حذف فایل‌های موقت | — |

3. اگر مرورگر وسط کار بسته شد: دوباره باز کردن همین صفحه، آپدیت را از همان نقطه ادامه می‌دهد.

### چه چیزهایی هرگز دست نمی‌خورند (`protected` در `config/updater.php`)

`.env`، `.htaccess`، کل `storage/` (آپلودها، لاگ‌ها، سشن‌ها)، `bootstrap/cache/`
(فقط پاک می‌شود تا از نو ساخته شود)، `public/storage`، `public/uploads/`،
`public/index.php` (روی هاست‌هایی که پوشه‌ی public جابه‌جا شده ویرایش شده است)،
`public/.htaccess`، `public/robots.txt`، `public/sitemap.xml`.

> ⚠️ از ۲۰۲۶-۱۱-۰۹ `robots.txt` پویاست (route + فیلد «تنظیمات ‹ سئو ‹ محتوای robots.txt» + خط Sitemap خودکار) و
> `public/robots.txt` از ریپو حذف شد. چون این فایل محافظت‌شده است، روی سایتی که از قبل نصب بوده فایل قدیمی باقی
> می‌ماند و وب‌سرور آن را به‌جای route سرو می‌کند — برای فعال شدن robots پویا، یک‌بار `public_html/robots.txt` را
> از File Manager حذف کنید (محتوای دلخواهش را قبلاً در همان فیلد تنظیمات بگذارید).
>
> ⚠️ از ۲۰۲۶-۱۱-۰۹ `public/.htaccess` بلوک فشرده‌سازی و کش مرورگر (mod_deflate/mod_expires/mod_headers، همه داخل
> IfModule) دارد. چون این فایل هم محافظت‌شده است، روی سایت موجود بلوک انتهای `public/.htaccess` ریپو را دستی به
> انتهای `public_html/.htaccess` اضافه کنید.

دیتابیس هرگز بازنویسی نمی‌شود؛ فقط migrationهایی که روی همان سایت اجرا نشده‌اند
اجرا می‌شوند — پس محصولات، سفارش‌ها، کاربران، تنظیمات کاستومایزر و صفحه‌های
آرت‌منتور دست‌نخورده می‌مانند.

### پوشه‌های هم‌شکل (`mirror`)

`vendor` و `public/build` روی سایت دقیقاً هم‌شکل بسته می‌شوند: فایلی که آنجا هست
ولی در بسته نیست (پکیج حذف‌شده، asset هش‌دار قدیمی Vite) حذف می‌شود (با پشتیبان و
قابل برگشت).

## ۵. محدودیت‌های آگاهانه (Honest Gap)

- **دیتابیس خودکار برنمی‌گردد.** اگر migration وسط کار شکست بخورد، فایل‌ها برمی‌گردند
  ولی دیتابیس نه — چون migrationها افزایشی‌اند (قانون ۴.۱۱) و کد قبلی با جدول/ستون
  اضافه کار می‌کند. فایل `database.sql` قبل از آپدیت از همان صفحه قابل دانلود است و با
  phpMyAdmin ‹ Import برمی‌گردد.
- **پشتیبان دیتابیس** فقط جدول‌ها (ساختار + داده) است؛ view/trigger ندارد (این پروژه نمی‌سازد).
- **اولین بار دستی:** سایتی که هنوز این قابلیت را ندارد (نسخه‌ی قبل از 0.9.0) باید یک
  بار به روش دستی (آپلود فایل‌ها + cron موقت `php artisan migrate --force`) به 0.9.0
  برسد؛ از آن به بعد همه‌ی آپدیت‌ها از پنل.
- **کد ویرایش‌شده‌ی مشتری** (اگر مستقیم فایل PHP/Blade را عوض کرده باشد) با آپدیت
  بازنویسی می‌شود — این باید در مستندات محصول CodeCanyon صریح نوشته شود. تنظیمات و
  دیزاین از پنل در دیتابیس‌اند و امن‌اند.
- **opcache با `validate_timestamps=0`** روی بعضی هاست‌ها: اگر `opcache_reset` توسط هاست
  غیرفعال شده باشد، کد جدید تا ری‌استارت PHP دیده نمی‌شود.

## ۶. بازیابی دستی (اگر همه‌چیز خراب شد)

- سایت در حالت تعمیر گیر کرده: از File Manager فایل‌های `storage/framework/down` و
  `storage/framework/maintenance.php` را حذف کنید.
- فایل‌ها: نسخه‌ی قبلی هر فایل جایگزین‌شده در `storage/app/updates/{id}/backup/files/`.
- دیتابیس: `storage/app/updates/{id}/backup/database.sql` (یا دکمه‌ی «دانلود» در تاریخچه).
- فقط پشتیبان آخرین آپدیت موفق نگه داشته می‌شود (`keep_backups` = 1). پشتیبان یک
  بسته‌ی کامل حدود ۲۵۰+ مگابایت است (نسخه‌ی قبلی vendor) — روی هاست با سهمیه‌ی دیسک
  کم، قبل از آپدیت کامل فضای آزاد را چک کنید.

## ۷. نقشه‌ی فایل‌ها

| فایل | نقش |
|---|---|
| `VERSION` | نسخه‌ی فعلی |
| `CHANGELOG.md` | یادداشت انتشار هر نسخه (برای مشتری و CodeCanyon) |
| `config/updater.php` | کلید عمومی، مسیرهای محافظت‌شده/حذفی، تنظیمات مرحله‌ها |
| `app/Support/AppVersion.php` | خواندن/مقایسه‌ی نسخه |
| `app/Updater/UpdateSignature.php` | امضا/تأیید Ed25519 |
| `app/Updater/UpdatePaths.php` | قواعد مسیر امن/محافظت‌شده (مشترک ساخت و نصب) |
| `app/Updater/UpdatePackage.php` | خواندن و اعتبارسنجی زیپ |
| `app/Updater/DatabaseBackup.php` | پشتیبان SQL مرحله‌ای |
| `app/Updater/Updater.php` | موتور مراحل + برگشت |
| `app/Models/SystemUpdate.php` + migration `system_updates` | وضعیت و تاریخچه |
| `app/Http/Controllers/Admin/SystemUpdateController.php` | صفحه و endpointها |
| `resources/views/admin/updates/index.blade.php` | صفحه‌ی پنل |
| `app/Console/Commands/UpdaterKeygen.php` / `UpdaterRelease.php` | `artacms:keygen` / `artacms:release` |
| `bootstrap/app.php` | استثنای `admin/system-update*` از حالت تعمیر |
| `tests/Feature/SystemUpdaterTest.php` | تست‌ها |

## ۸. نصب تازه روی cPanel بدون SSH (تجربه‌ی الفانتا شاپ — ۲۰۲۶-۱۰-۱۴)

وقتی سایت از صفر بالا می‌آید (نه آپدیت)، بسته‌ی آپدیت به کار نمی‌آید؛ کل پروژه + dump دیتابیس از
سیستم توسعه‌دهنده منتقل می‌شود.

**سرور الفانتا:** cPanel/WHM روی Ubuntu 22.04، `ea-php83` با PHP-FPM، **MariaDB**، کد در
`/home/elephantashop/Arta-CMS`، `public_html` = میان‌بُر به `Arta-CMS/public`.

### روی سیستم توسعه‌دهنده
```zsh
composer install --no-dev --optimize-autoloader
npm run build
php artisan optimize:clear
mysqldump -u root -p --single-transaction --no-tablespaces --default-character-set=utf8mb4 my_cms \
 | sed 's/utf8mb4_0900_ai_ci/utf8mb4_unicode_ci/g' > elephanta-db.sql   # collation ِ MySQL 8 در MariaDB نیست
cd .. && zip -r -q -y elephanta-site.zip Arta-CMS -x "Arta-CMS/.git/*" "Arta-CMS/node_modules/*" "Arta-CMS/.env" \
 "Arta-CMS/tests/*" "Arta-CMS/storage/logs/*" "Arta-CMS/storage/framework/sessions/*" "Arta-CMS/storage/framework/views/*" \
 "Arta-CMS/storage/framework/cache/data/*" "Arta-CMS/storage/app/releases/*" "Arta-CMS/storage/app/updates/*" \
 "Arta-CMS/public/storage" "Arta-CMS/public/hot"
cd Arta-CMS && composer install   # برگرداندن پکیج‌های توسعه
```

### روی هاست (فقط cPanel)
1. File Manager: zip را در `/home/<user>` باز کنید (پوشه‌ی `Arta-CMS`)؛ «Show Hidden Files» را روشن کنید.
2. MySQL Databases: دیتابیس + کاربر بسازید، کاربر را با **ALL PRIVILEGES** به دیتابیس اضافه کنید؛
   رمز **فقط حروف و عدد** (`$` داخل `"..."` در `.env` به‌صورت متغیر خوانده می‌شود). phpMyAdmin: import dump.
3. `Arta-CMS/.env` تولید: `APP_ENV=production`، `APP_DEBUG=false`، `APP_KEY=` **خالی** (کلید تازه ساخته
   می‌شود؛ کلید لوکال را منتقل نکنید)، `APP_URL=https://...`، `DB_HOST=localhost`، `QUEUE_CONNECTION=sync`
   (هاست اشتراکی worker صف ندارد)، `CACHE_STORE=file`، `SESSION_DRIVER=file`.
4. `docs/cpanel-deploy.sh` را با نام `Arta-CMS/deploy.sh` بگذارید و یک Cron «Once Per Minute» با دستور
   `/bin/bash /home/<user>/Arta-CMS/deploy.sh` بسازید؛ در `deploy.log` دنبال `DONE` بگردید و کرون را حذف کنید.

### خطاهایی که دیده شد
| خطا | علت | راه‌حل (در اسکریپت هست) |
|---|---|---|
| `Please provide a valid cache path` | `zip -x "dir/*"` خود پوشه‌های `storage/framework/*` را هم حذف کرد | `mkdir -p` قبل از artisan |
| همان خطا بعد از ساخت پوشه | `bootstrap/cache/*.php` ِ سیستم توسعه‌دهنده با مسیرهای همان سیستم | پاک‌کردن کش‌های `bootstrap/cache` |
| `[2002] No such file or directory` فقط در کرون | PHP خط‌فرمان کرون socket ِ MariaDB را نمی‌بیند (پیش‌فرضش `/var/lib/mysql/mysql.sock` است و آنجا نیست) | `DB_HOST=127.0.0.1` فقط برای اسکریپت |
| `[1045] Access denied` | کاربر به دیتابیس اضافه نشده/رمز نادرست | ALL PRIVILEGES + رمز بدون علامت |

### افزونه‌ی sodium (لازم برای «به‌روزرسانی سیستم»)
روی این سرور نصب نبود. نصب با WHM Terminal (root): `apt-get install --simulate` اول (هیچ «Remv» نباشد)،
سپس نصب هماهنگ کل بسته‌های `ea-php83-*` + `ea-php83-php-sodium` (نسخه‌ی قدیمی‌تر sodium در مخزن نبود) با
`-o Dpkg::Options::=--force-confold`، `php-fpm -t` و `/scripts/restartsrv_apache_php_fpm`. هشدار: یک
`apt-get update` ِ قفل‌شده‌ی ۴۶روزه (آینه‌ی `mirror.ir.cdn.mycache.org`) جلوی EasyApache را گرفته بود.

## ۹. اجرای یک دستور artisan روی هاست بدون SSH (۲۰۲۶-۱۲-۰۴)

بعضی کارها از پنل در دسترس نیستند و یک دستور خط‌فرمان می‌خواهند — نمونه‌ی اول:
`artacms:extract-inline-images` (تبدیل تصاویر base64 جامانده به فایل واقعی، بعد از
رفع باگ ویرایشگر در ۰.۱۰.۱). روی هاست اشتراکیِ بدون SSH، همان ترفند کرونِ بخش ۸
کار می‌کند.

`docs/cpanel-artisan.sh` نسخه‌ی عمومیِ همان الگوست (یک‌بار اجرا، لاگ، فایل نگهبان):

1. فایل را با File Manager **کنار `artisan`** در پوشه‌ی پروژه بگذارید.
2. فقط خط `CMD=` را عوض کنید. پیش‌فرض عمداً گزارش است (`--write` ندارد).
3. cPanel ‹ Cron Jobs ‹ «Once Per Minute» با دستور
   `/bin/bash /home/<USER>/Arta-CMS/cpanel-artisan.sh`
4. یک دقیقه بعد `artisan-run.log` را ببینید؛ با دیدن `=== DONE` **کرون را حذف کنید**.
5. اجرای بعدی (مثلاً همان دستور با `--write`): `artisan-run.done` را پاک کنید.

تفاوت‌ها با `cpanel-deploy.sh`:

- مسیر پروژه از محل خود اسکریپت خوانده می‌شود (`dirname $0`)، نه یک مسیر hardcode ⇒
  روی هر اکانت cPanel بدون ویرایش کار می‌کند.
- PHP خط‌فرمان از بین `ea-php84/83/82` و بعد `PATH` پیدا می‌شود.
- همان رفع «`[2002] No such file or directory` فقط در کرون»: socket واقعی جستجو و در
  `DB_SOCKET` گذاشته می‌شود (`config/database.php` آن را می‌خواند)، و اگر هیچ socketی
  نبود `DB_HOST=127.0.0.1` ⇒ اتصال TCP. فقط روی همین اجرا اثر دارد.
- فایل نگهبان `artisan-run.done` عمدی است: یک کرونِ فراموش‌شده نباید دستور را هر دقیقه
  تکرار کند.

> ⚠️ `docs/` در `release_exclude` است، پس این اسکریپت **داخل بسته‌ی آپدیت نیست**؛
> جداگانه از ریپو برش دارید و آپلود کنید.
