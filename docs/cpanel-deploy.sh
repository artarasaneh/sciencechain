#!/bin/bash
# نصب تازه‌ی ArtaCMS روی هاست cPanel بدون SSH/ترمینال — با یک Cron Job یک‌باره اجرا می‌شود.
# راهنمای کامل: docs/UPDATER.md بخش ۸.
#
# پیش‌نیاز: کد در /home/<USER>/Arta-CMS باز شده، دیتابیس import شده، .env تولید ساخته شده (APP_KEY خالی).
# استفاده: این فایل را در پوشه‌ی پروژه با نام deploy.sh بگذارید، USER پایین را عوض کنید، و یک
# Cron «Once Per Minute» با دستور `/bin/bash /home/<USER>/Arta-CMS/deploy.sh` بسازید. بعد از دیدن
# DONE در deploy.log کرون را حذف کنید. اجرای دوباره: deploy.done را پاک کنید.

USER_HOME=/home/elephantashop            # ← اکانت cPanel
APP=$USER_HOME/Arta-CMS
PHP=/opt/cpanel/ea-php83/root/usr/bin/php

cd "$APP" || exit 1
[ -f deploy.done ] && exit 0

# PHP خط‌فرمانِ کرون socket ِ MySQL/MariaDB را پیدا نمی‌کند (محیط محدود)؛ بدون socket ⇒ اتصال TCP.
# فقط روی همین اسکریپت اثر دارد؛ سایت (PHP-FPM) همان .env را استفاده می‌کند.
SOCK=$(for s in /var/run/mysqld/mysqld.sock /run/mysqld/mysqld.sock /var/lib/mysql/mysql.sock /var/lib/mysql/mysqld.sock /tmp/mysql.sock; do [ -S "$s" ] && echo "$s" && break; done)
if [ -n "$SOCK" ]; then export DB_SOCKET="$SOCK"; else export DB_HOST=127.0.0.1; fi

{
echo "=== $(date)"
echo "--- db: socket=[$SOCK] host=[${DB_HOST:-from .env}]"

# پوشه‌های کش Laravel — zip با الگوی «پوشه/*» خود پوشه‌ها را هم حذف می‌کند (خطای «valid cache path»)
mkdir -p storage/framework/views storage/framework/sessions storage/framework/cache/data storage/logs bootstrap/cache
# کش‌های ساخته‌شده روی سیستم توسعه‌دهنده مسیرهای همان سیستم را دارند
rm -f bootstrap/cache/config.php bootstrap/cache/routes-*.php bootstrap/cache/events.php bootstrap/cache/packages.php bootstrap/cache/services.php

grep -q '^APP_KEY=base64:' .env || $PHP artisan key:generate --force

# public_html ⇒ میان‌بُر به public پروژه (تا آپدیت‌های «به‌روزرسانی سیستم» فایل‌های public را هم به‌روز کنند)
if [ ! -L "$USER_HOME/public_html" ]; then
  mv "$USER_HOME/public_html" "$USER_HOME/public_html_old"
  ln -s "$APP/public" "$USER_HOME/public_html"
fi
echo "--- public_html:"; ls -ld "$USER_HOME/public_html"

$PHP artisan storage:link
$PHP artisan migrate --force
$PHP artisan optimize:clear
chmod -R 775 storage bootstrap/cache
echo "DONE"
} >> deploy.log 2>&1
touch deploy.done
