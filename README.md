# ScienceChain

سایت **ساینس‌چین**، روی ArtaCMS. ریپوی خصوصی.

```bash
composer install && npm install && npm run build
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS sciencechain_site CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8005     # DB: sciencechain_site
```

⚠️ پرکردن دیتابیس هنوز تصمیم گرفته نشده: یا `php artisan migrate` روی DB خالی، یا
ایمپورت یک دامپ تمیز (artarasaneh.com از `marzieh_fresh` ساخته شد). هیچ‌کدام هنوز برای این
سایت اجرا و تأیید نشده.

- قواعد کار و مرز «سایت در برابر محصول»: **[CLAUDE.md](CLAUDE.md)**
- کانفیگ، قالب و فایل‌های ریشه‌ی وب این سایت: `docs/site/`
- ابزار/داده‌ی محلی (خارج از گیت): `.site-work/`
- ارتقای هسته (نسخه‌ی پین‌شده، با تگ): `git fetch core --tags && git merge vX.Y.Z`

ماژول‌ها و تغییرات خودِ محصول → [artarasaneh/ArtaCMS](https://github.com/artarasaneh/ArtaCMS)، نه اینجا.
