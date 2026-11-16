#!/bin/bash
# تشخیص اینکه چرا تصاویر منتقل‌شده‌ی wp-legacy صفت srcset/WebP نمی‌گیرند — ۲۰۲۶-۱۱-۱۶.
#
# ── چرا این اسکریپت ─────────────────────────────────────────────────────────
# آزمون قبلی (cpanel-fix-wp-legacy-perms.sh) `getimagesize` **خام** را صدا زد و
# جواب درست گرفت — ولی سایت از `ImageAttrs::size()` استفاده می‌کند که نتیجه را
# با `Cache::rememberForever` کش می‌کند، و از `ResponsiveImage::srcset()` که به
# پشتیبانی WebP در GD و وجود نسخه‌ها روی دیسک وابسته است. پس آزمون باید از
# **داخل خود اپ** باشد، نه PHP خالی.
#
# فقط می‌خواند و گزارش می‌دهد. هیچ فایلی و هیچ ردیفی تغییر نمی‌کند.
#
# ── روش استفاده ─────────────────────────────────────────────────────────────
#  ۱. کنار artisan بگذارید.
#  ۲. Cron Jobs ‹ Once Per Minute: /bin/bash /home2/artarasaneh/Arta-CMS/cpanel-diagnose-images.sh
#  ۳. یک دقیقه بعد diag-images.log را بخوانید، بعد **کرون را حذف کنید**.

SAMPLE=/storage/wp-legacy/2024/07/noindex-page-in-site-2.jpg
WORKS=/storage/logo-arta.png     # تصویری که روی سایت درست کار می‌کند (برای مقایسه)

APP="$(cd "$(dirname "$0")" && pwd)"
cd "$APP" || exit 1
[ -f diag-images.done ] && { echo "=== $(date) — قبلاً اجرا شده؛ برای تکرار diag-images.done را پاک کنید." >> diag-images.log; exit 0; }

PHP=""
for p in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php \
         /opt/cpanel/ea-php81/root/usr/bin/php /usr/local/bin/php /usr/bin/php; do
  [ -x "$p" ] && PHP="$p" && break
done

# ⚠️ این بلوک در cpanel-fix-wp-legacy-perms.sh جا افتاده بود و optimize:clear را
# با خطای [2002] انداخت: PHP خط‌فرمانِ کرون socket ِ MySQL را پیدا نمی‌کند.
SOCK=$(for s in /var/run/mysqld/mysqld.sock /run/mysqld/mysqld.sock /var/lib/mysql/mysql.sock /var/lib/mysql/mysqld.sock /tmp/mysql.sock; do [ -S "$s" ] && echo "$s" && break; done)
if [ -n "$SOCK" ]; then export DB_SOCKET="$SOCK"; else export DB_HOST=127.0.0.1; fi

{
echo "=============================================="
echo "=== $(date)"
echo "--- php: ${PHP:-پیدا نشد!}   db: socket=[$SOCK] host=[${DB_HOST:-from .env}]"
echo ""

[ -z "$PHP" ] && { echo "!! PHP پیدا نشد"; echo "DONE"; exit 0; }

$PHP -r '
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$sample = $argv[1];
$works  = $argv[2];

echo "── محیط ───────────────────────────────────────\n";
printf("    cache.default = %s\n", config("cache.default"));
printf("    storage_path  = %s\n", storage_path("app/public"));
printf("    GD WebP       = %s\n", (function_exists("gd_info") && !empty(gd_info()["WebP Support"])) ? "بله" : "خیر");
printf("    Intervention  = %s\n", class_exists(\Intervention\Image\Laravel\Facades\Image::class) ? "هست" : "نیست");

foreach ([[ "نمونه‌ی مشکل‌دار", $sample ], [ "نمونه‌ی سالم", $works ]] as [$label, $src]) {
    echo "\n── $label: $src\n";
    $rel = \App\Support\ImageAttrs::relativePath($src);
    printf("    relativePath  = %s\n", var_export($rel, true));
    $abs = storage_path("app/public/" . $rel);
    printf("    فایل روی دیسک = %s   mtime=%s\n", file_exists($abs) ? "هست" : "نیست", @filemtime($abs) ?: "-");
    printf("    getimagesize  = %s\n", ($i = @getimagesize($abs)) ? $i[0]."x".$i[1] : "ناموفق");
    [$w, $h] = \App\Support\ImageAttrs::size($src);
    printf("    ImageAttrs::size (با کش) = %dx%d  %s\n", $w, $h, ($w > 0 ? "" : "  ← اگر getimagesize درست بود، کش مسموم است"));
    $ss = \App\Support\ResponsiveImage::srcset($rel);
    printf("    srcset = %s\n", $ss === "" ? "(خالی)" : substr($ss, 0, 160));
    $tag = sprintf("<img src=\"%s\" alt=\"x\" width=\"%d\" height=\"%d\">", $src, $w ?: 100, $h ?: 100);
    printf("    ContentImages::optimize ⇒\n      %s\n", substr(\App\Support\ContentImages::optimize($tag), 0, 320));
}
' "$SAMPLE" "$WORKS" 2>&1

echo ""
echo ">> تمام شد. حالا کرون را حذف کنید."
echo "DONE"
} >> diag-images.log 2>&1
touch diag-images.done
