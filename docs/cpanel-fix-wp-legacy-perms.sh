#!/bin/bash
# تشخیص و رفع دسترسی تصاویر منتقل‌شده‌ی wp-legacy — ۲۰۲۶-۱۱-۱۶.
#
# ── مسئله ───────────────────────────────────────────────────────────────────
# بعد از انتقال موفق ۴۶ آدرس به /storage/wp-legacy/…، خزش نشان داد این تصاویر
# هیچ width/height/srcset نمی‌گیرند، در حالی که تصویر دیگری در همان صفحه
# (/storage/logo-arta.png) می‌گیرد. تفاوت: تصاویر wp-legacy داخل پوشه‌هایی‌اند
# که `cp -R` با umask کرون ساخته. فایل از طریق آدرس ۲۰۰ می‌دهد چون LiteSpeed
# آن را **استاتیک** سرو می‌کند؛ ولی PHP (که ابعاد را با getimagesize می‌خواند)
# اگر پوشه اجازه‌ی عبور نداشته باشد شکست می‌خورد و بی‌صدا صفر برمی‌گرداند.
#
# ── روش استفاده ─────────────────────────────────────────────────────────────
#  ۱. این فایل را کنار artisan بگذارید.
#  ۲. Cron Jobs ‹ Once Per Minute:  /bin/bash /home2/artarasaneh/Arta-CMS/cpanel-fix-wp-legacy-perms.sh
#  ۳. یک دقیقه بعد fix-perms.log را بخوانید، بعد **کرون را حذف کنید**.
#
# فقط دسترسی را عوض می‌کند (پوشه ۷۵۵، فایل ۶۴۴). هیچ فایلی پاک/جابه‌جا نمی‌شود.

DIR=storage/app/public/wp-legacy
SAMPLE=2024/07/noindex-page-in-site-2.jpg   # نمونه‌ای که مطمئنیم هست

APP="$(cd "$(dirname "$0")" && pwd)"
cd "$APP" || exit 1
[ -f fix-perms.done ] && { echo "=== $(date) — قبلاً اجرا شده؛ برای تکرار fix-perms.done را پاک کنید." >> fix-perms.log; exit 0; }

PHP=""
for p in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php \
         /opt/cpanel/ea-php81/root/usr/bin/php /usr/local/bin/php /usr/bin/php; do
  [ -x "$p" ] && PHP="$p" && break
done

# 🐛 ۲۰۲۶-۱۱-۱۶: این بلوک اول جا افتاده بود و `optimize:clear` پایین با خطای
# SQLSTATE[HY000] [2002] شکست خورد — PHP خط‌فرمانِ کرون socket ِ MySQL را پیدا
# نمی‌کند. (در عمل روی هاست پیش آمد.)
SOCK=$(for s in /var/run/mysqld/mysqld.sock /run/mysqld/mysqld.sock /var/lib/mysql/mysql.sock /var/lib/mysql/mysqld.sock /tmp/mysql.sock; do [ -S "$s" ] && echo "$s" && break; done)
if [ -n "$SOCK" ]; then export DB_SOCKET="$SOCK"; else export DB_HOST=127.0.0.1; fi

{
echo "=============================================="
echo "=== $(date)"
echo "--- پوشه: $APP"
echo "--- کاربر کرون: $(id -un) ($(id -u))  umask=$(umask)"
echo ""
echo "── قبل از تغییر ────────────────────────────────"
# دسترسی هر سطح از مسیر، تا معلوم شود کدام پوشه عبور را می‌بندد
P="$DIR"
for seg in $(echo "$SAMPLE" | tr '/' ' '); do
  [ -e "$P" ] && echo "    $(stat -c '%A %U:%G  %n' "$P" 2>/dev/null)"
  P="$P/$seg"
done
[ -e "$P" ] && echo "    $(stat -c '%A %U:%G  %n' "$P" 2>/dev/null)" || echo "    !! نمونه پیدا نشد: $P"

echo ""
echo "── آزمون از دید PHP (قبل) ─────────────────────"
[ -n "$PHP" ] && $PHP -r '
  $f = $argv[1];
  printf("    is_readable=%s  filemtime=%s  getimagesize=%s\n",
    is_readable($f) ? "بله" : "خیر",
    @filemtime($f) ?: "ناموفق",
    (($i = @getimagesize($f)) ? $i[0]."x".$i[1] : "ناموفق"));
' "$APP/$DIR/$SAMPLE"

echo ""
echo "── اعمال دسترسی: پوشه ۷۵۵، فایل ۶۴۴ ───────────"
if [ -d "$DIR" ]; then
  find "$DIR" -type d -exec chmod 755 {} + 2>/dev/null
  find "$DIR" -type f -exec chmod 644 {} + 2>/dev/null
  # پوشه‌های والد هم باید قابل‌عبور باشند
  chmod 755 storage storage/app storage/app/public 2>/dev/null
  echo "    پوشه: $(find "$DIR" -type d | wc -l)   فایل: $(find "$DIR" -type f | wc -l)"
else
  echo "    !! پوشه‌ی $DIR نیست"
fi

echo ""
echo "── بعد از تغییر ───────────────────────────────"
P="$DIR"
for seg in $(echo "$SAMPLE" | tr '/' ' '); do
  [ -e "$P" ] && echo "    $(stat -c '%A %U:%G  %n' "$P" 2>/dev/null)"
  P="$P/$seg"
done
[ -e "$P" ] && echo "    $(stat -c '%A %U:%G  %n' "$P" 2>/dev/null)"

echo ""
echo "── آزمون از دید PHP (بعد) ─────────────────────"
[ -n "$PHP" ] && $PHP -r '
  $f = $argv[1];
  printf("    is_readable=%s  filemtime=%s  getimagesize=%s\n",
    is_readable($f) ? "بله" : "خیر",
    @filemtime($f) ?: "ناموفق",
    (($i = @getimagesize($f)) ? $i[0]."x".$i[1] : "ناموفق"));
' "$APP/$DIR/$SAMPLE"

echo ""
[ -n "$PHP" ] && $PHP artisan optimize:clear
echo ""
echo ">> تمام شد. حالا کرون را حذف کنید."
echo "DONE"
} >> fix-perms.log 2>&1
touch fix-perms.done
