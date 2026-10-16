# ArtMentor (Arta Builder) — دستورالعمل مخصوص ماژول

این فایل از `CLAUDE.md` ریشه منتقل شده (۲۰۲۶-۱۰-۱۶، تصمیم کاربر) تا فقط وقتی روی آرت‌منتور کار
می‌شه خونده بشه: Claude Code یک `CLAUDE.md` زیرپوشه رو موقع خوندن/نوشتن/ویرایش هر فایلی در همون
زیرپوشه خودکار لود می‌کنه (https://code.claude.com/docs/en/memory). قالب و کاستومایزر باید بدون
ماژول آرت‌منتور کار کنن؛ پس دانسته‌های آرت‌منتور در `CLAUDE.md` ریشه (که هر جلسه لود می‌شه) نمی‌مونن.
بقیه‌ی قوانین (RULES.md، CLAUDE.md ریشه) همچنان معتبرن.

### نکات فنی Alpine.js (باگ‌های تکراری — همیشه حواست باشه)
- **Context menu close**: از capture-phase document listener استفاده کن
  (`addEventListener('click', fn, true)`) — نه `@click.outside`. دلیل: `@click.stop`
  روی `.pb-container-wrapper` باعث می‌شه bubble phase هیچ‌وقت به document نرسه.
  (BUG-01 با همین الگو حل شد)
- `display:contents` wrapper نباید استفاده شود چون nested data در
  `syncOrderFromDOM()` را از بین می‌برد — به‌جاش از یک `div` معمولی با کلاس
  اختصاصی (مثل `.pb-root-fragment`) استفاده کن.
- `x-for` حتماً باید `:key` منحصربه‌فرد داشته باشد وگرنه DOM duplicate می‌شود.
- `getBoundingClientRect()` reactive نیست، نباید در `x-effect` استفاده شود.
- `x-effect` برای sync اگر مقداری را set کند که خودش را دوباره trigger کند،
  oscillation ایجاد می‌شود.
- **هیچ‌وقت `:style` و `style` جدا رو با هم روی یک المان نذار.** Alpine روی
  `:style` رشته‌ای، کل `style.cssText` المان رو با مقدار جدید جایگزین می‌کنه
  (نه merge) — یعنی هر چی توی `style=""` ثابت نوشته بودی (padding، border،
  border-radius، ...) پاک می‌شه و اصلاً اعمال نمی‌شه. همه‌چیز (بخش‌های ثابت +
  پویا) رو تو یک template-literal `:style` واحد بنویس. (پیدا و رفع شد در
  گرید شکل‌های جدا کننده، 2026-08-20)
