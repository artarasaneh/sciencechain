#!/bin/bash
# تصاویری که آدرسشان کار می‌کند ولی PHP ابعادشان را نمی‌خواند — ۲۰۲۶-۱۱-۱۶.
#
# ── مسئله‌ی اندازه‌گیری‌شده ──────────────────────────────────────────────────
# خزش بعد از نصب ۰.۹.۱۴: از ۱۹٬۵۹۹ تصویر سایت، ۲۸ ارجاع (۱۱ فایل یکتا) هنوز
# هیچ width/height/lazy/srcset نمی‌گیرند. سه تای‌شان SVG است و **عمدی** است
# (getimagesize ابعاد SVG را نمی‌خواند). هشت تای دیگر JPEG کاملاً سالم‌اند و
# آدرسشان ۲۰۰ می‌دهد، ولی در همان پوشه `logo-arta.png` ابعاد می‌گیرد و این‌ها نه.
#
# ── فرضیه ───────────────────────────────────────────────────────────────────
# `App\Support\ImageAttrs::size()` فقط `storage/app/public/<مسیر>` را می‌خواند و
# اگر `filemtime` شکست بخورد **بدون کش** صفر برمی‌گرداند. پس صفر یعنی فایل آن‌جا
# نیست. در عین حال آدرس `/storage/<نام>` سرو می‌شود ⇒ فایل جای دیگری است،
# به احتمال زیاد مستقیماً داخل `public/storage/` (اگر آن یک پوشه‌ی واقعی باشد
# نه سیملینک، `php artisan storage:link` هم بی‌صدا ردش می‌کند).
#
# این اسکریپت فرضیه را **قطعی** می‌کند و در حالت write فایل‌ها را به جای درست
# کپی می‌کند. هیچ فایلی پاک یا جابه‌جا نمی‌شود (کپی، نه انتقال) و دیتابیس
# دست‌نخورده می‌ماند — آدرس‌ها از قبل `/storage/...` هستند و عوض نمی‌شوند.
#
# ── روش استفاده ─────────────────────────────────────────────────────────────
#  ۱. کنار artisan بگذارید.
#  ۲. Cron Jobs ‹ Once Per Minute:
#       /bin/bash /home2/artarasaneh/Arta-CMS/cpanel-fix-orphan-images.sh
#  ۳. یک دقیقه بعد orphan-images.log را بخوانید.
#  ۴. اگر گزارش درست بود: MODE را write کنید (قفل مخصوص هر حالت است، پس
#     پاک‌کردن دستی لازم نیست) و یک دقیقه صبر کنید.
#  ۵. **کرون را حذف کنید.**

MODE=report                       # report = فقط گزارش  |  write = کپی واقعی

# فایل‌هایی که خزش پیدا کرد (مسیر نسبی، بدون /storage/)
FILES="39-2.jpg 11-1.jpg 33-1.jpg 22-1.jpg 38-1.jpg 28.jpg 27.jpg 26.jpg
uploads/buy-site/building-company-office-real-estate-svgrepo-com.svg
uploads/buy-site/shop-store-svgrepo-com.svg
uploads/buy-site/education-graduation-mouse-svgrepo-com.svg
logo-arta.png"                    # آخری شاهد است: این یکی درست کار می‌کند

APP="$(cd "$(dirname "$0")" && pwd)"
cd "$APP" || exit 1

LOCK="orphan-images.done.$MODE"
if [ -f "$LOCK" ]; then
  echo "=== $(date)   MODE=$MODE — قبلاً در همین حالت اجرا شده ($LOCK)." >> orphan-images.log
  exit 0
fi

PHP=""
for p in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php \
         /opt/cpanel/ea-php81/root/usr/bin/php /usr/local/bin/php /usr/bin/php; do
  [ -x "$p" ] && PHP="$p" && break
done

SOCK=$(for s in /var/run/mysqld/mysqld.sock /run/mysqld/mysqld.sock /var/lib/mysql/mysql.sock /var/lib/mysql/mysqld.sock /tmp/mysql.sock; do [ -S "$s" ] && echo "$s" && break; done)
if [ -n "$SOCK" ]; then export DB_SOCKET="$SOCK"; else export DB_HOST=127.0.0.1; fi

DISK=storage/app/public
WEB=public/storage

{
echo "=============================================="
echo "=== $(date)   MODE=$MODE"
echo "--- پوشه: $APP   php: ${PHP:-پیدا نشد!}"
echo ""

echo "── public/storage چیست؟ ───────────────────────"
if [ -L "$WEB" ]; then
  echo "    سیملینک ⇒ $(readlink "$WEB")"
elif [ -d "$WEB" ]; then
  echo "    ⚠️ پوشه‌ی واقعی (نه سیملینک) — همین می‌تواند علت باشد"
  echo "    تعداد فایل مستقیم داخلش: $(find "$WEB" -maxdepth 1 -type f 2>/dev/null | wc -l)"
else
  echo "    !! وجود ندارد"
fi
echo ""

echo "── هر فایل کجاست؟ ────────────────────────────"
# ⚠️ مک به بزرگی/کوچکی حرف حساس نیست ولی لینوکس هست، پس یک تفاوت حرف بزرگ/کوچک
# (مثل ma.JPG) روی سیستم توسعه هرگز دیده نمی‌شود و فقط روی هاست باگ می‌سازد.
printf '    %-62s %-8s %-8s %s\n' "فایل" "دیسک" "وب" "یادداشت"
MISSING=""
for f in $FILES; do
  d="-"; w="-"; note=""
  [ -f "$DISK/$f" ] && d="هست"
  [ -f "$WEB/$f" ] && w="هست"
  if [ "$d" = "-" ]; then
    # همان نام با حرف بزرگ/کوچک متفاوت روی دیسک هست؟
    alt=$(find "$DISK/$(dirname "$f")" -maxdepth 1 -iname "$(basename "$f")" 2>/dev/null | head -1)
    [ -n "$alt" ] && note="⚠️ با حرف متفاوت: ${alt#$DISK/}"
  fi
  printf '    %-62s %-8s %-8s %s\n' "$f" "$d" "$w" "$note"
  if [ ! -f "$DISK/$f" ] && [ -f "$WEB/$f" ]; then MISSING="$MISSING $f"; fi
done
echo ""
echo "    فایل‌هایی که فقط در وب هستند و روی دیسک نیستند:${MISSING:- (هیچ)}"
echo ""

if [ "$MODE" = "write" ] && [ -n "$MISSING" ]; then
  echo "── کپی به $DISK (کپی، نه انتقال) ──────────────"
  for f in $MISSING; do
    mkdir -p "$DISK/$(dirname "$f")"
    if cp -n "$WEB/$f" "$DISK/$f" 2>/dev/null; then
      echo "    ✓ $f"
    else
      echo "    ✗ $f (کپی نشد)"
    fi
  done
  echo ""
fi

echo "── آزمون از داخل خود اپ ──────────────────────"
if [ -n "$PHP" ]; then
  $PHP -r '
  require __DIR__ . "/vendor/autoload.php";
  $app = require_once __DIR__ . "/bootstrap/app.php";
  $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
  foreach (array_slice($argv, 1) as $f) {
      [$w, $h] = \App\Support\ImageAttrs::size("/storage/" . $f);
      $tag = \App\Support\ContentImages::optimize("<img src=\"/storage/{$f}\" alt=\"x\">");
      printf("    %-62s size=%dx%d  %s\n", $f, $w, $h,
          str_contains($tag, "width=") ? "صفت گرفت ✓" : "دست‌نخورده");
  }
  ' $FILES 2>&1
else
  echo "    PHP پیدا نشد"
fi

if [ "$MODE" = "write" ]; then
  echo ""
  [ -n "$PHP" ] && $PHP artisan optimize:clear
  echo ""
  echo ">> اعمال شد. حالا کرون را حذف کنید."
else
  echo ""
  echo ">> این فقط گزارش بود؛ هیچ فایلی کپی نشد."
  echo ">> برای اعمال: MODE=write کنید."
fi
echo "DONE"
} >> orphan-images.log 2>&1
touch "$LOCK"
