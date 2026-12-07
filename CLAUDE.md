# ScienceChain — سایت روی ArtaCMS

## این ریپو چیست و چه چیزی نیست
این **یک سایت** است، نه محصول. کد پایه‌اش ArtaCMS است و کار اینجا فقط یعنی:
کانفیگ، قالب/ظاهر همین سایت، فایل‌های ریشه‌ی وب، محتوا، سئو، ریدایرکت‌ها و دیپلوی.

⚠️ **ماژول‌های جدید ساینس‌چین اینجا ساخته نمی‌شوند.** هر چیزی که کد است — ماژول تازه،
ویجت آرت‌منتور، باگ‌فیکس هسته، فیچر Shop/Seo/Translation — در ریپوی هسته نوشته می‌شود:
`../Arta-CMS` (`github.com/artarasaneh/ArtaCMS`)، منتشر می‌شود، و این سایت با گرفتن نسخه‌ی
تازه‌ی هسته آن را می‌گیرد. اینجا بنویسی، در آپدیت بعدی هسته کانفلیکت می‌خوری و بقیه‌ی
سایت‌ها هم از آن بی‌بهره می‌مانند.

هسته: `Arta-CMS` · سایت‌های خواهر: `artarasaneh-com`، `marziehraziei-ir`، `elephantashop-com`،
`buysell-cms` · نقشه‌ی کل: `../PROJECTS.md`

## رابطه با هسته — نسخه‌ی پین‌شده
```
core   → git@github.com:artarasaneh/ArtaCMS.git   (فقط fetch؛ push عمداً غیرفعال است)
origin → github.com/artarasaneh/sciencechain       (هنوز ساخته نشده)
```
- سایت روی **یک نسخه‌ی مشخص از هسته** می‌ماند، نه روی نوک `main` آن. نسخه‌ی فعلی:
  `VERSION` (از هسته می‌آید) + آخرین کامیت هسته در تاریخچه‌ی این ریپو.
- نقطه‌ی شروع (۲۰۲۶-۱۲-۰۷): هسته‌ی `0.10.1` + دو کامیت بعدش، کامیت `a8599e84`.
- ارتقا = آگاهانه و با تگ انتشار، نه خودکار:
  ```bash
  git fetch core --tags
  git log --oneline HEAD..v0.10.2      # اول ببین چه چیزی می‌آید
  git merge v0.10.2
  ```
- فایل‌های «مالِ سایت» (`CLAUDE.md`، `README.md`، `.gitignore`، `.gitattributes`، `docs/site/**`)
  با درایور `ours` از کانفلیکت مصون‌اند (`.gitattributes`)؛ یک‌بار در هر کلون تازه لازم است:
  `git config merge.ours.driver true` (در همین کلون ست شده).
- `git push core` عمداً شکسته است (`remote.core.pushurl`) تا هیچ push‌ای از اینجا به
  هسته‌ی مشترک نرود — push هسته روی هر شش پروژه اثر می‌گذارد.

## کجا چه چیزی
| چیز | کجا |
|---|---|
| کانفیگ محیط (پورت، DB، کلیدها) | `.env` (خارج از گیت) — کلیدهای مخصوص این سایت در `docs/site/env.example.md` |
| قالب/ظاهر | تم فعال `bootstrap-classic` + کاستومایزر + آرت‌منتور (هر سه در DB). CSS سفارشی سایت در `docs/site/` نگه داشته و در «کاستومایزر ‹ CSS سفارشی» چسبانده می‌شود. اگر روزی تم فایلی جدا لازم شد: `resources/themes/sciencechain/` — هسته هیچ‌وقت این مسیر را ندارد پس کانفلیکت نمی‌دهد |
| فایل‌های ریشه‌ی وب (robots، llms.txt، بلوک `.htaccess`، ریدایرکت‌ها) | `docs/site/root-files/` — `README.md` همان پوشه را اول بخوان |
| گزارش سئو، مستندات خاص سایت | `docs/site/` |
| دامپ DB، تصاویر، ابزار مهاجرت/QA | `.site-work/` (خارج از گیت) |

## اجرای لوکال
- پورت **8005** · دیتابیس **`sciencechain_site`** · `.env` ساخته شده (کلید تازه)
- `php artisan serve --host=127.0.0.1 --port=8005` — یا کانفیگ `sciencechain` در `.claude/launch.json`
- بعد از تغییر JS: `npm run build` · بعد از تغییر Blade: `php artisan view:clear`

## قوانین ارثی از هسته (تغییرشان اینجا بی‌معناست)
- `RULES.md` — قوانین ثابت UI/معماری/کدنویسی. قبل از هر تغییر UI بخوانش.
- `docs/ARCHITECTURE.md` — زنجیره‌ی layoutها، جدول فایل‌های کلیدی، CSS فیکس‌ها.
- `docs/UPDATER.md` و `docs/cpanel-deploy.sh` — نصب/آپدیت روی هاست cPanel.
- `modules/ArtMentor/CLAUDE.md` — دام‌های تکراری Alpine.js.

## گیت
هر عملیات گیت (`commit`/`push`/`merge`) **فقط با دستور صریح کاربر در همان لحظه**.
کار commit‌نشده = کار انجام‌نشده؛ هر commit با `git show --stat` تأیید شود.
