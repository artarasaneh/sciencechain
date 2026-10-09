#!/bin/bash
# SessionStart hook — ArtaCMS (Laravel 11 / PHP 8.2-8.3 + Vite/npm).
# هدف: هر Claude Code cloud session تازه، بدون دستور دستی، محیط اجرای واقعی
# (composer/npm/.env/DB/build) داشته باشه تا بشه واقعاً Pest/Playwright اجرا کرد،
# نه فقط کد رو خواند. فقط در محیط remote اجرا می‌شه؛ idempotent است (دوباره اجرا
# شدنش روی یک container که قبلاً ست‌آپ شده تقریباً فوریه).
set -uo pipefail

if [ "${CLAUDE_CODE_REMOTE:-}" != "true" ]; then
  exit 0
fi

cd "${CLAUDE_PROJECT_DIR:-$(dirname "$0")/../..}" || exit 0

STATUS=()

# ۱. وابستگی‌های PHP
if [ ! -d vendor ]; then
  composer install --no-interaction --no-progress >/tmp/claude-setup-composer.log 2>&1
  if [ -d vendor ]; then STATUS+=("composer: نصب شد"); else STATUS+=("composer: FAILED (رجوع به /tmp/claude-setup-composer.log)"); fi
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

# ۳. .env — این container سرور MySQL/Redis واقعی ندارد؛ فقط SQLite خارج از جعبه
# کار می‌کند (دقیقاً همان موتوری که phpunit.xml برای تست استفاده می‌کند).
if [ ! -f .env ]; then
  cp .env.example .env
  SQLITE_PATH="$(pwd)/database/database.sqlite"
  if grep -q '^DB_CONNECTION=' .env; then
    sed -i "s|^DB_CONNECTION=.*|DB_CONNECTION=sqlite|" .env
  fi
  if grep -q '^DB_DATABASE=' .env; then
    sed -i "s|^DB_DATABASE=.*|DB_DATABASE=${SQLITE_PATH}|" .env
  fi
  php artisan key:generate --force >/dev/null 2>&1
  STATUS+=(".env: ساخته شد (sqlite محلی)")
else
  STATUS+=(".env: از قبل موجود بود")
fi

# ۴. دیتابیس SQLite + مایگریشن — php artisan migrate خودش idempotent است
# (جدول migrations را چک می‌کند)، پس همیشه صدا زدنش امن و سریع است.
mkdir -p database
touch database/database.sqlite
php artisan migrate --force >/tmp/claude-setup-migrate.log 2>&1
STATUS+=("migrate: بررسی/اجرا شد")

# ۵. بیلد اسم‌های Vite — بدون این، هر تستی که صفحات ادمین/کاستومایزر رو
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
