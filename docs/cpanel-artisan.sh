#!/bin/bash
# اجرای یک دستور artisan روی هاست cPanel **بدون SSH** — با یک Cron Job یک‌باره.
# خویشاوند `docs/cpanel-deploy.sh` (نصب تازه)؛ این یکی برای دستورهای تک‌باره‌ی
# نگهداری روی سایتی است که از قبل بالا آمده. راهنما: docs/UPDATER.md بخش ۹.
#
# ── استفاده ─────────────────────────────────────────────────────────────────
# ۱) این فایل را با File Manager در پوشه‌ی پروژه (کنار `artisan`) بگذارید.
# ۲) فقط خط CMD پایین را به دستور دلخواه عوض کنید.
# ۳) cPanel ‹ Cron Jobs ‹ «Once Per Minute» با دستور:
#       /bin/bash /home/<USER>/Arta-CMS/cpanel-artisan.sh
# ۴) یک دقیقه صبر کنید، `artisan-run.log` را در همان پوشه باز کنید و دنبال
#    `=== DONE` بگردید، بعد **کرون را حذف کنید**.
# ۵) برای اجرای بعدی: فایل `artisan-run.done` را پاک کنید (وگرنه اسکریپت هر
#    دقیقه بی‌صدا رد می‌شود و دستور دوباره اجرا نمی‌شود — عمدی، تا یک کرون
#    فراموش‌شده دستور را صدها بار تکرار نکند).

# ⚠️ فقط همین خط را عوض کنید. پیش‌فرض عمداً **گزارش** است، نه نوشتن:
# اول همین را بزنید، خروجی را در لاگ ببینید، بعد `--write` را اضافه کنید.
CMD="artacms:extract-inline-images"
# برای اعمال واقعی:  CMD="artacms:extract-inline-images --write"

# ── از این‌جا به بعد چیزی برای ویرایش نیست ───────────────────────────────────

# مسیر پروژه از محل خود اسکریپت خوانده می‌شود، نه یک مسیر hardcode —
# پس روی هر اکانت cPanel بدون ویرایش کار می‌کند.
APP="$(cd "$(dirname "$0")" && pwd)"
cd "$APP" || exit 1
[ -f artisan ] || { echo "artisan در $APP نیست — اسکریپت را کنار فایل artisan بگذارید." >> artisan-run.log; exit 1; }
[ -f artisan-run.done ] && exit 0

# PHP خط‌فرمان: اول PHPهای cPanel (جدید به قدیم)، بعد هرچه در PATH است.
PHP=""
for p in /opt/cpanel/ea-php84/root/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php \
         /opt/cpanel/ea-php82/root/usr/bin/php /usr/local/bin/php /usr/bin/php; do
  [ -x "$p" ] && PHP="$p" && break
done
[ -z "$PHP" ] && PHP=$(command -v php)
[ -z "$PHP" ] && { echo "هیچ PHP خط‌فرمانی پیدا نشد." >> artisan-run.log; exit 1; }

# PHP خط‌فرمانِ کرون socket ِ MySQL/MariaDB را پیدا نمی‌کند (محیط محدود) ⇒ بدون
# socket، اتصال TCP. فقط روی همین اجرا اثر دارد؛ سایت (PHP-FPM) همان .env را دارد.
# همان درسِ `cpanel-deploy.sh` («[2002] No such file or directory فقط در کرون»).
SOCK=$(for s in /var/run/mysqld/mysqld.sock /run/mysqld/mysqld.sock /var/lib/mysql/mysql.sock /var/lib/mysql/mysqld.sock /tmp/mysql.sock; do [ -S "$s" ] && echo "$s" && break; done)
if [ -n "$SOCK" ]; then export DB_SOCKET="$SOCK"; else export DB_HOST=127.0.0.1; fi

{
echo "=== $(date)"
echo "--- app:  $APP"
echo "--- php:  $PHP ($("$PHP" -r 'echo PHP_VERSION;' 2>/dev/null))"
echo "--- db:   socket=[$SOCK] host=[${DB_HOST:-from .env}]"
echo "--- cmd:  php artisan $CMD"
echo "---"
# shellcheck disable=SC2086
"$PHP" artisan $CMD
STATUS=$?
echo "---"
echo "=== DONE (exit=$STATUS)"
} >> artisan-run.log 2>&1

touch artisan-run.done
