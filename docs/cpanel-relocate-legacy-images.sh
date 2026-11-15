#!/bin/bash
# انتقال تصاویر بازمانده‌ی وردپرس به دیسک storage — روی هاست cPanel بدون SSH/ترمینال،
# با یک Cron Job یک‌باره. الگو و نکته‌های محیط از docs/cpanel-deploy.sh گرفته شده.
#
# چرا روی هاست و نه لوکال: این کار دیتابیس **سایت زنده** را عوض می‌کند و فایل‌ها هم
# روی همان سرورند. دیتابیس لوکال داده‌ی دیگری دارد و اجرای آن‌جا هیچ اثری روی سایت ندارد.
#
# ── روش استفاده ──────────────────────────────────────────────────────────────
#  ۱. این فایل را با نام relocate.sh در پوشه‌ی پروژه بگذارید و USER_HOME را عوض کنید.
#  ۲. یک Cron «Once Per Minute» بسازید:  /bin/bash /home/<USER>/Arta-CMS/relocate.sh
#  ۳. در relocate.log گزارش را بخوانید (هیچ تغییری در دیتابیس داده نشده).
#  ۴. اگر گزارش درست بود: MODE را به write عوض کنید، relocate.done را پاک کنید،
#     صبر کنید دوباره اجرا شود، و بعد **کرون را حذف کنید**.
#
# اجرای دوباره در هر حالت: فقط relocate.done را پاک کنید.

USER_HOME=/home/artarasaneh               # ← اکانت cPanel خودتان
APP=$USER_HOME/Arta-CMS
PHP=/opt/cpanel/ea-php83/root/usr/bin/php

MODE=report                               # report = فقط گزارش  |  write = اعمال واقعی

SRC=public/wp-content/uploads             # مبدأ (همان‌جا که الان هست)
DEST=storage/app/public/wp-legacy         # مقصد روی دیسک storage

cd "$APP" || exit 1
[ -f relocate.done ] && exit 0

# PHP خط‌فرمانِ کرون socket ِ MySQL/MariaDB را پیدا نمی‌کند (محیط محدود) ⇒ اتصال TCP.
# فقط روی همین اسکریپت اثر دارد؛ سایت (PHP-FPM) همان .env را استفاده می‌کند.
SOCK=$(for s in /var/run/mysqld/mysqld.sock /run/mysqld/mysqld.sock /var/lib/mysql/mysql.sock /var/lib/mysql/mysqld.sock /tmp/mysql.sock; do [ -S "$s" ] && echo "$s" && break; done)
if [ -n "$SOCK" ]; then export DB_SOCKET="$SOCK"; else export DB_HOST=127.0.0.1; fi

{
echo "=== $(date)   MODE=$MODE"

if [ ! -d "$SRC" ]; then
  echo "!! پوشه‌ی مبدأ پیدا نشد: $APP/$SRC"
  echo "DONE (بدون تغییر)"
  exit 0
fi

# کپی (نه انتقال): آدرس‌های فعلی تا لحظه‌ی آخر سالم می‌مانند.
# -n یعنی فایل موجود در مقصد بازنویسی نمی‌شود، پس اجرای دوباره امن است.
mkdir -p "$DEST"
cp -Rn "$SRC"/. "$DEST"/ 2>/dev/null
echo "--- کپی‌شده: $(find "$DEST" -type f | wc -l) فایل در $DEST"

# سلامت storage:link — بدون آن /storage/... سرو نمی‌شود
[ -e public/storage ] || $PHP artisan storage:link

if [ "$MODE" = "write" ]; then
  $PHP artisan artacms:relocate-legacy-images --write
  $PHP artisan optimize:clear          # کش صفحه‌ی مهمان و ویوها تازه شوند
else
  $PHP artisan artacms:relocate-legacy-images
  echo ""
  echo ">> این فقط گزارش بود. برای اعمال: MODE=write و حذف relocate.done"
fi

echo "DONE"
} >> relocate.log 2>&1
touch relocate.done
