#!/bin/bash
# انتقال تصاویر بازمانده‌ی وردپرس به دیسک storage — روی هاست cPanel **بدون ترمینال**،
# با یک Cron Job یک‌باره. الگو و نکته‌های محیط از docs/cpanel-deploy.sh گرفته شده.
#
# چرا روی هاست و نه لوکال: این کار دیتابیس **سایت زنده** را عوض می‌کند و فایل‌ها هم
# روی همان سرورند. دیتابیس لوکال داده‌ی دیگری دارد و اجرای آن‌جا هیچ اثری روی سایت ندارد.
#
# ── روش استفاده (هیچ دستوری در ترمینال لازم نیست) ───────────────────────────
#  ۱. این فایل را با نام  relocate.sh  در همان پوشه‌ای بگذارید که artisan هست.
#  ۲. cPanel ‹ Cron Jobs ‹ Once Per Minute، با دستور:
#        /bin/bash /home/<اکانت شما>/Arta-CMS/relocate.sh
#  ۳. یک دقیقه صبر کنید و relocate.log را در File Manager باز کنید.
#     این اجرا فقط گزارش است؛ هیچ تغییری در دیتابیس داده نمی‌شود.
#  ۴. اگر گزارش درست بود: پایین MODE را به write عوض کنید و یک دقیقه صبر کنید،
#     بعد لاگ را دوباره بخوانید. (قفل مخصوص هر حالت است، پس عوض‌کردن MODE
#     خودش باعث اجرای دوباره می‌شود — پاک‌کردن دستی لازم نیست.)
#  ۵. **کرون را حذف کنید.**
#
# اجرای دوباره در همان حالت: فایل relocate.done.<حالت> را پاک کنید.

MODE=report                       # report = فقط گزارش  |  write = اعمال واقعی

SRC=public/wp-content/uploads     # مبدأ
DEST=storage/app/public/wp-legacy # مقصد روی دیسک storage

# ── از این‌جا به پایین معمولاً نیازی به تغییر نیست ──────────────────────────
# پوشه‌ی پروژه = همان‌جا که این اسکریپت هست (پس مسیر دستی لازم نیست)
APP="$(cd "$(dirname "$0")" && pwd)"
cd "$APP" || exit 1

# 🐛 ۲۰۲۶-۱۱-۱۶: قفل باید **مخصوص هر حالت** باشد. قبلاً یک فایل `relocate.done`
# مشترک بود، پس بعد از اجرای گزارش، عوض‌کردن MODE به write هیچ اثری نداشت و
# اسکریپت همین‌جا بی‌صدا بیرون می‌آمد — بدون حتی یک خط در لاگ. (در عمل پیش آمد.)
LOCK="relocate.done.$MODE"
if [ -f "$LOCK" ]; then
  echo "=== $(date)   MODE=$MODE — قبلاً در همین حالت اجرا شده ($LOCK). برای اجرای دوباره این فایل را پاک کنید." >> relocate.log
  exit 0
fi

# PHP: اولین نسخه‌ی ۸.۱+ که پیدا شود (ea-php83/82/81 یا php سیستم)
PHP=""
for p in /opt/cpanel/ea-php83/root/usr/bin/php \
         /opt/cpanel/ea-php82/root/usr/bin/php \
         /opt/cpanel/ea-php81/root/usr/bin/php \
         /usr/local/bin/php /usr/bin/php; do
  [ -x "$p" ] && PHP="$p" && break
done

# PHP خط‌فرمانِ کرون socket ِ MySQL/MariaDB را پیدا نمی‌کند (محیط محدود) ⇒ اتصال TCP.
# فقط روی همین اسکریپت اثر دارد؛ سایت (PHP-FPM) همان .env را استفاده می‌کند.
SOCK=$(for s in /var/run/mysqld/mysqld.sock /run/mysqld/mysqld.sock /var/lib/mysql/mysql.sock /var/lib/mysql/mysqld.sock /tmp/mysql.sock; do [ -S "$s" ] && echo "$s" && break; done)
if [ -n "$SOCK" ]; then export DB_SOCKET="$SOCK"; else export DB_HOST=127.0.0.1; fi

{
echo "=============================================="
echo "=== $(date)   MODE=$MODE"
echo "--- پوشه‌ی پروژه: $APP"
echo "--- php: ${PHP:-پیدا نشد!}"
echo "--- db: socket=[$SOCK] host=[${DB_HOST:-from .env}]"

if [ -z "$PHP" ]; then
  echo "!! هیچ نسخه‌ی PHP اجرایی پیدا نشد. مسیر درست را دستی در متغیر PHP بگذارید."
  echo "DONE (بدون تغییر)"
  exit 0
fi
if [ ! -f artisan ]; then
  echo "!! فایل artisan این‌جا نیست — اسکریپت باید کنار artisan باشد."
  echo "DONE (بدون تغییر)"
  exit 0
fi

# کپی (نه انتقال): آدرس‌های فعلی تا لحظه‌ی آخر سالم می‌مانند.
# -n یعنی فایل موجود بازنویسی نمی‌شود، پس اگر قبلاً دستی کپی کرده‌اید بی‌اثر است.
if [ -d "$SRC" ]; then
  mkdir -p "$DEST"
  cp -Rn "$SRC"/. "$DEST"/ 2>/dev/null
  echo "--- فایل در مقصد: $(find "$DEST" -type f 2>/dev/null | wc -l)"
else
  echo "--- پوشه‌ی مبدأ نیست؛ از کپی رد شد (اگر قبلاً دستی منتقل کرده‌اید طبیعی است)"
fi

# بدون این سیملینک، آدرس‌های /storage/... اصلاً سرو نمی‌شوند
[ -e public/storage ] || $PHP artisan storage:link

echo "--- نسخه‌ی نصب‌شده: $(cat VERSION 2>/dev/null)"
echo ""

if [ "$MODE" = "write" ]; then
  $PHP artisan artacms:relocate-legacy-images --write
  $PHP artisan optimize:clear      # کش صفحه‌ی مهمان و ویوها تازه شوند
  echo ""
  echo ">> اعمال شد. حالا کرون را حذف کنید."
else
  $PHP artisan artacms:relocate-legacy-images
  echo ""
  echo ">> این فقط گزارش بود؛ دیتابیس دست‌نخورده است."
  echo ">> برای اعمال: فقط MODE=write کنید (قفل مخصوص هر حالت است؛ پاک‌کردن دستی لازم نیست)."
fi

echo "DONE"
} >> relocate.log 2>&1
touch "$LOCK"
