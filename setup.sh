#!/usr/bin/env bash
# راه‌اندازی خودکار ArtaCMS روی سیستم جدید (macOS/Linux + XAMPP MySQL)
set -e

cd "$(dirname "$0")"

echo "=== 1/7: خواندن تنظیمات دیتابیس از .env ==="
if [ ! -f .env ]; then
  echo "فایل .env پیدا نشد!"
  exit 1
fi
DB_HOST=$(grep -E "^DB_HOST=" .env | cut -d '=' -f2-)
DB_PORT=$(grep -E "^DB_PORT=" .env | cut -d '=' -f2-)
DB_DATABASE=$(grep -E "^DB_DATABASE=" .env | cut -d '=' -f2-)
DB_USERNAME=$(grep -E "^DB_USERNAME=" .env | cut -d '=' -f2-)
DB_PASSWORD=$(grep -E "^DB_PASSWORD=" .env | cut -d '=' -f2-)
DB_HOST=${DB_HOST:-127.0.0.1}
DB_PORT=${DB_PORT:-3306}

MYSQL_ARGS=(-h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME")
if [ -n "$DB_PASSWORD" ]; then
  MYSQL_ARGS+=(-p"$DB_PASSWORD")
fi

echo "=== 2/7: ساخت دیتابیس '$DB_DATABASE' (اگه وجود نداشت) ==="
mysql "${MYSQL_ARGS[@]}" -e "CREATE DATABASE IF NOT EXISTS \`$DB_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

echo "=== 3/7: ایمپورت دیتابیس واقعی (handoff_database.sql) ==="
if [ -f handoff_database.sql ]; then
  mysql "${MYSQL_ARGS[@]}" "$DB_DATABASE" < handoff_database.sql
  echo "دیتابیس با موفقیت ایمپورت شد."
else
  echo "هشدار: handoff_database.sql پیدا نشد — این مرحله رد شد."
fi

echo "=== 4/7: نصب پکیج‌های PHP (composer install) ==="
composer install --no-interaction

echo "=== 5/7: نصب و ساخت asset ها (npm install && npm run build) ==="
npm install
npm run build

echo "=== 6/7: لینک استوریج + پاک‌سازی کش ==="
php artisan storage:link || true
php artisan config:clear
php artisan view:clear
php artisan route:clear
php artisan cache:clear

echo "=== 7/7: بالا آوردن سرور روی http://127.0.0.1:8000 ==="
echo "برای توقف سرور، Ctrl+C رو بزن."
php artisan serve --host=127.0.0.1 --port=8000
