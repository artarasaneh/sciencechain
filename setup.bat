@echo off
REM راه‌اندازی خودکار ArtaCMS روی ویندوز (XAMPP MySQL)
setlocal enabledelayedexpansion
cd /d "%~dp0"

echo === 1/7: خواندن تنظیمات دیتابیس از .env ===
if not exist .env (
  echo فایل .env پیدا نشد!
  exit /b 1
)

set DB_HOST=127.0.0.1
set DB_PORT=3306
set DB_DATABASE=my_cms
set DB_USERNAME=root
set DB_PASSWORD=

for /f "usebackq tokens=1,* delims==" %%a in (".env") do (
  if "%%a"=="DB_HOST" set DB_HOST=%%b
  if "%%a"=="DB_PORT" set DB_PORT=%%b
  if "%%a"=="DB_DATABASE" set DB_DATABASE=%%b
  if "%%a"=="DB_USERNAME" set DB_USERNAME=%%b
  if "%%a"=="DB_PASSWORD" set DB_PASSWORD=%%b
)

set MYSQL_PWD_ARG=
if not "%DB_PASSWORD%"=="" set MYSQL_PWD_ARG=-p%DB_PASSWORD%

echo === 2/7: ساخت دیتابیس '%DB_DATABASE%' (اگه وجود نداشت) ===
mysql -h %DB_HOST% -P %DB_PORT% -u %DB_USERNAME% %MYSQL_PWD_ARG% -e "CREATE DATABASE IF NOT EXISTS `%DB_DATABASE%` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if errorlevel 1 (
  echo خطا در اتصال به MySQL — مطمئن شو XAMPP MySQL روشنه و DB_PASSWORD در .env درسته.
  exit /b 1
)

echo === 3/7: ایمپورت دیتابیس واقعی handoff_database.sql ===
if exist handoff_database.sql (
  mysql -h %DB_HOST% -P %DB_PORT% -u %DB_USERNAME% %MYSQL_PWD_ARG% %DB_DATABASE% < handoff_database.sql
  echo دیتابیس با موفقیت ایمپورت شد.
) else (
  echo هشدار: handoff_database.sql پیدا نشد — این مرحله رد شد.
)

echo === 4/7: نصب پکیج‌های PHP composer install ===
call composer install --no-interaction
if errorlevel 1 goto :error

echo === 5/7: نصب و ساخت asset ها npm install / npm run build ===
call npm install
if errorlevel 1 goto :error
call npm run build
if errorlevel 1 goto :error

echo === 6/7: لینک استوریج + پاک‌سازی کش ===
call php artisan storage:link
call php artisan config:clear
call php artisan view:clear
call php artisan route:clear
call php artisan cache:clear

echo === 7/7: بالا آوردن سرور روی http://127.0.0.1:8000 ===
echo برای توقف سرور، Ctrl+C رو بزن.
call php artisan serve --host=127.0.0.1 --port=8000
goto :eof

:error
echo یک خطا رخ داد، لطفاً پیام بالا رو بررسی کن.
exit /b 1
