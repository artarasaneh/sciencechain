# کلیدهای `.env` ساینس‌چین

پایه: `.env.example` هسته. فقط این‌ها برای این سایت فرق دارند (مقدار محرمانه اینجا نوشته نمی‌شود):

| کلید | لوکال | تولید |
|---|---|---|
| `APP_NAME` | `ScienceChain` | `ScienceChain` |
| `APP_URL` | `http://127.0.0.1:8005` | دامنه‌ی سایت (هنوز مشخص نشده) |
| `APP_KEY` | تولیدشده‌ی محلی | `php artisan key:generate` روی هاست — هرگز همان کلید لوکال |
| `DB_DATABASE` | `sciencechain_site` | نام DB روی هاست |
| `APP_ENV` / `APP_DEBUG` | `local` / `true` | `production` / `false` |
