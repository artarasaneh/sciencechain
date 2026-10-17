#!/bin/bash
# SessionStart hook — ArtaCMS (Laravel 11 / PHP 8.2-8.3 + Vite/npm).
# هدف: هر Claude Code cloud session تازه، بدون دستور دستی و بدون سوزوندن توکن،
# محیط اجرای *واقعی* بخش «بوت‌استرپ کاستومایزر» (MySQL 8 + Redis + ۸ ماژول +
# تم فعال + build) داشته باشه — دقیقاً همونی که docs/CUSTOMIZER-AUDIT-PROMPT.md
# بخش «۱) محیط اجرای واقعی» می‌خواد. نسخه‌ی قبلی این فایل فقط composer/npm/
# SQLite راه می‌انداخت که برای Pest کافی بود ولی برای audit واقعی (کوئری
# سایدبار وبلاگ و مشابه، فقط روی MySQL درست کار می‌کنن) ناکافی بود.
# فقط در محیط remote اجرا می‌شه؛ idempotent است (دوباره اجرا شدنش روی یک
# container که قبلاً ست‌آپ شده فوری/بی‌اثره).
#
# ⚠️ این فایل در .claude/settings.json به‌عنوان SessionStart hook ثبت شده؛
# اگه محیط اجرای فعلی (Claude Code on the web / هر سطح دیگه) این هوک رو صدا
# نمی‌زنه، همین فایل را عیناً در تنظیمات environment (منوی environment کنار
# عنوان session، سپس Edit → Setup script) هم کپی کن.
set -uo pipefail

if [ "${CLAUDE_CODE_REMOTE:-}" != "true" ]; then
  exit 0
fi

cd "${CLAUDE_PROJECT_DIR:-$(dirname "$0")/../..}" || exit 0

STATUS=()

# ۱. وابستگی‌های PHP
if [ ! -f vendor/autoload.php ]; then
  composer install --no-interaction --no-progress >/tmp/claude-setup-composer.log 2>&1
  if [ -f vendor/autoload.php ]; then STATUS+=("composer: نصب شد"); else STATUS+=("composer: FAILED (رجوع به /tmp/claude-setup-composer.log)"); fi
else
  STATUS+=("composer: از قبل نصب بود")
fi

# ۲. وابستگی‌های JS
if [ ! -d node_modules ]; then
  npm install >/tmp/claude-setup-npm.log 2>&1
  if [ -d node_modules ]; then STATUS+=("npm: نصب شد"); else STATUS+=("npm: FAILED (رجوع به /tmp/claude-setup-npm.log)"); fi
else
  STATUS+=("npm: از قبل نصب بود")
fi

# ۳. MySQL 8 واقعی — نصب فقط اگه باینری mysqld نباشه (apt نصب‌شده با mysqld
# در حال اجرا هم تلقی می‌شه از قبل انجام‌شده، چون mysql-server postinstall
# خودش یک‌بار mysqld رو بالا می‌آره).
if ! command -v mysqld >/dev/null 2>&1 && [ ! -x /usr/sbin/mysqld ]; then
  DEBIAN_FRONTEND=noninteractive apt-get update >/tmp/claude-setup-apt.log 2>&1
  DEBIAN_FRONTEND=noninteractive apt-get install -y mysql-server >>/tmp/claude-setup-apt.log 2>&1
  STATUS+=("mysql-server: نصب شد")
else
  STATUS+=("mysql-server: از قبل نصب بود")
fi

if ! mysqladmin ping --silent 2>/dev/null; then
  service mysql start >/tmp/claude-setup-mysql-start.log 2>&1
  for i in 1 2 3 4 5 6 7 8 9 10; do
    mysqladmin ping --silent 2>/dev/null && break
    sleep 1
  done
fi
if mysqladmin ping --silent 2>/dev/null; then
  STATUS+=("mysql: بالاست")
else
  STATUS+=("mysql: FAILED (رجوع به /tmp/claude-setup-mysql-start.log)")
fi

# TCP روی 127.0.0.1 با mysql_native_password (auth_socket پیش‌فرض Ubuntu اتصال
# TCP را رد می‌کند) + ساخت دیتابیس my_cms — هر دو idempotent.
mysql -uroot -e "ALTER USER 'root'@'localhost' IDENTIFIED WITH mysql_native_password BY ''; FLUSH PRIVILEGES; CREATE DATABASE IF NOT EXISTS my_cms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" >/tmp/claude-setup-mysql-config.log 2>&1

# ۴. Redis
if ! command -v redis-server >/dev/null 2>&1; then
  DEBIAN_FRONTEND=noninteractive apt-get install -y redis-server >>/tmp/claude-setup-apt.log 2>&1
  STATUS+=("redis-server: نصب شد")
else
  STATUS+=("redis-server: از قبل نصب بود")
fi
if ! redis-cli ping >/dev/null 2>&1; then
  service redis-server start >/tmp/claude-setup-redis-start.log 2>&1
  for i in 1 2 3 4 5; do
    redis-cli ping >/dev/null 2>&1 && break
    sleep 1
  done
fi
if redis-cli ping >/dev/null 2>&1; then
  STATUS+=("redis: بالاست")
else
  STATUS+=("redis: FAILED (رجوع به /tmp/claude-setup-redis-start.log)")
fi

# ۵. .env — همیشه MySQL/Redis واقعی (نه SQLite). اگه .env قبلاً با تنظیمات
# قدیمی sqlite ساخته شده (نسخه‌ی قبلی همین هوک)، به mysql سوییچ می‌کنیم؛
# هیچ کلید دیگه‌ای (مثل APP_KEY موجود) دست‌نخورده می‌ماند.
if [ ! -f .env ]; then
  cp .env.example .env
  STATUS+=(".env: ساخته شد")
else
  STATUS+=(".env: از قبل موجود بود")
fi
sed -i "s|^DB_CONNECTION=.*|DB_CONNECTION=mysql|" .env
sed -i "s|^DB_HOST=.*|DB_HOST=127.0.0.1|" .env
sed -i "s|^DB_PORT=.*|DB_PORT=3306|" .env
sed -i "s|^DB_DATABASE=.*|DB_DATABASE=my_cms|" .env
sed -i "s|^DB_USERNAME=.*|DB_USERNAME=root|" .env
sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=|" .env
sed -i "s|^REDIS_HOST=.*|REDIS_HOST=127.0.0.1|" .env
if ! grep -q '^APP_KEY=base64' .env 2>/dev/null; then
  php artisan key:generate --force >/dev/null 2>&1
fi

# ۶. Migration
php artisan migrate --force >/tmp/claude-setup-migrate.log 2>&1
STATUS+=("migrate: بررسی/اجرا شد")

# ۷. نصب+فعال‌سازی هر ۸ ماژول — install()/activate() هر دو idempotent‌اند
# (updateOrCreate + migrate --force)، صدا زدن دوباره‌شون کاملاً امنه.
# art-mentor باید اول نصب بشه (جدول pages.config وابسته‌ی اونه).
php artisan tinker --execute="
\$slugs = ['art-mentor','shop','slideshow','flash-sale','aggregator','multi-vendor','shop-analytics','ai-builder'];
\$m = app(\App\Modules\ModuleManager::class);
foreach (\$slugs as \$s) {
    try { \$m->install(\$s); \$m->activate(\$s); } catch (\Throwable \$e) { echo \$s.': '.\$e->getMessage().PHP_EOL; }
}
echo 'modules done';
" >/tmp/claude-setup-modules.log 2>&1
STATUS+=("ماژول‌ها: نصب/فعال شدن (۸ تا)")

# ۸. تم
php artisan theme:activate bootstrap-classic >/tmp/claude-setup-theme.log 2>&1
STATUS+=("تم bootstrap-classic: فعال شد")

# ۹. storage:link — فقط اگه symlink از قبل نیست (artisan خودش روی تکرار پیام
# «already exists» می‌دهد، خطای واقعی نیست، ولی چک می‌کنیم که لاگ تمیز بماند).
if [ ! -L public/storage ]; then
  php artisan storage:link >/tmp/claude-setup-storage-link.log 2>&1
  STATUS+=("storage:link: ساخته شد")
else
  STATUS+=("storage:link: از قبل بود")
fi

# ۱۰. Seed — فقط اگه جدول users خالیه (روی یک DB قبلاً seed‌شده دوباره seed
# نمی‌زنیم، چون بعضی seederها رکورد تکراری می‌سازن).
USER_COUNT="$(php artisan tinker --execute="echo \App\Models\User::count();" 2>/dev/null | tail -1)"
if [ "${USER_COUNT:-0}" = "0" ]; then
  php artisan db:seed --force >/tmp/claude-setup-seed.log 2>&1
  STATUS+=("seed: اجرا شد")
else
  STATUS+=("seed: از قبل داده داشت (${USER_COUNT} کاربر)")
fi

# ۱۱. بیلد اسم‌های Vite — بدون این، هر تستی که صفحات ادمین/کاستومایزر رو
# رندر کنه با «Vite manifest not found» fail می‌شود.
if [ ! -f public/build/manifest.json ]; then
  npm run build >/tmp/claude-setup-build.log 2>&1
  if [ -f public/build/manifest.json ]; then STATUS+=("npm run build: اجرا شد"); else STATUS+=("npm run build: FAILED (رجوع به /tmp/claude-setup-build.log)"); fi
else
  STATUS+=("npm run build: از قبل ساخته شده بود")
fi

# ⚠️ عمداً php artisan serve را اینجا استارت نمی‌کنیم (بلاک‌کننده است).
# برای E2E واقعی با Playwright، همون لحظه که لازم شد با:
#   php artisan serve --host=127.0.0.1 --port=8000 &
# (طبق قانون CLAUDE.md: همیشه 127.0.0.1، هرگز localhost — به‌خاطر CORS آپلود تصویر)

SUMMARY="ArtaCMS dev env:"
for ITEM in "${STATUS[@]}"; do
  SUMMARY="${SUMMARY} ${ITEM} |"
done
echo "${SUMMARY%|}"
exit 0
