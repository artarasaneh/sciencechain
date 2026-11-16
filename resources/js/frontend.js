// Alpine.js 3.x — self-hosted از npm (طبق قانون پروژه: بدون CDN). قبلاً فقط
// resources/views/frontend/layouts/app.blade.php از cdn.jsdelivr.net لود
// می‌شد (برای صفحات اکانت/تسویه‌حسابِ ماژول Shop که x-data دارند، وقتی تمی غیر
// از bootstrap-classic فعال باشد و override نداشته باشد) — در محیط بدون
// دسترسی آزاد به اینترنت کامل fail می‌شد. این import همون نسخه‌ی self-hosted
// که در resources/js/app.js (بسته‌ی ادمین) هم استفاده می‌شه رو به بسته‌ی
// فرانت‌اند اضافه می‌کنه.
import Alpine from 'alpinejs';
window.Alpine = Alpine;
Alpine.start();

// Font Awesome 7 Free — فرانت‌اند سایت
import '@fortawesome/fontawesome-free/css/fontawesome.css';
import '@fortawesome/fontawesome-free/css/solid.css';
import '@fortawesome/fontawesome-free/css/regular.css';
import '@fortawesome/fontawesome-free/css/brands.css';

// Tabler Icons — عمداً این‌جا import نمی‌شود (۲۰۲۶-۱۱-۱۴، بهینه‌سازی PageSpeed).
// اندازه‌گیری واقعی: tabler-icons.css = ۲۵۸KB خام و با Font Awesome در یک فایل
// CSS مسدودکننده‌ی رندر (۲۸۸KB / ۵۹KB gzip) باندل می‌شد، در حالی که پوشش CSS
// واقعی Chrome روی صفحه‌ی زنده ۹۹٪ بی‌استفاده را نشان داد: `ti ti-*` فقط در
// resources/views/admin/** و resources/js/bootstrap-customizer*.js به کار می‌رود
// (آیکون چرخ‌دنده‌ی مدادهای ویرایش ادمین)، هیچ‌جای فرانت‌اند. باندل ادمین
// (resources/js/app.js) همان import را دست‌نخورده دارد، پس ظاهر پنل عوض نمی‌شود.

// Vazirmatn — self-hosted. سایت زنده تا این خط این فونت رو فقط از یک لینک
// قدیمی Google Fonts CDN توی layouts/app.blade.php می‌گرفت (فراموش‌شده از
// قبل از مهاجرت self-host؛ خودِ لینک دست‌نخورده موند، حذفش یک کار جدا و
// جداگانه است) — این import اون رو با نسخه‌ی self-hosted واقعی جایگزین
// می‌کنه، دقیقاً هم‌راستا با resources/js/app.js.
import '@fontsource/vazirmatn/400.css';
import '@fontsource/vazirmatn/700.css';

// انتخاب فونت ویجت‌ها (Arta Builder، تب استایل) — از ۲۰۲۶-۱۱-۱۴ در این باندل
// نیست: ۱۴ فایل @fontsource (۷ خانواده × ۲ وزن) یک چانک CSS ۴۰KB می‌ساختند که
// پوشش واقعی Chrome روی صفحه‌ی زنده ۱۰۰٪ بی‌استفاده گزارش کرد و مسدودکننده‌ی
// رندر هم بود. همان ۱۴ import عیناً به resources/css/frontend-fonts.css منتقل
// شد و قالب آن را غیرمسدودکننده لود می‌کند (فقط @font-face است؛ فایل فونت تا
// وقتی ویجتی واقعاً آن خانواده را استفاده نکند دانلود نمی‌شود، و با
// font-display:swap دیر رسیدنش متن را پنهان نمی‌کند). لیست باید با
// FONT_FAMILIES در pagebuilder.js و CustomFonts::BUILT_IN هم‌خوان بماند.

// فرم عضویت خبرنامه فوتر (ویجت "خبرنامه" در /admin/widgets) — CSRF token
// همیشه لحظه‌ی ارسال از تگ <meta name="csrf-token"> صفحه خونده می‌شه، نه از
// مقداری که داخل content ذخیره‌شده‌ی ویجت hardcode بشه؛ چون اون مقدار یک
// رشته‌ی ثابت توی دیتابیسه و به‌محض تغییر session کاربر منقضی می‌شه.
window.newsletterSubscribe = function (event) {
    event.preventDefault();
    const form = event.target;
    const emailInput = form.querySelector('input[type="email"]');
    const button = form.querySelector('button[type="submit"]');
    const messageBox = form.parentElement.querySelector('.footer-newsletter__message');
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    const originalButtonText = button ? button.textContent : '';

    if (button) { button.disabled = true; button.textContent = '...'; }

    fetch('/newsletter/subscribe', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': token,
            'Accept': 'application/json',
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            email: emailInput ? emailInput.value : '',
            // ضد اسپم (App\Support\SpamGuard): مُهر زمان از متای صفحه، و honeypot
            // اگر مارک‌آپ ویجت داشته باشد. مارک‌آپ این فرم در دیتابیس ویجت ذخیره
            // شده، نه در Blade، پس نمی‌شد partial را داخلش include کرد.
            _ts: document.querySelector('meta[name="spam-ts"]')?.content || '',
            website: form.querySelector('input[name="website"]')?.value || '',
        }),
    })
        .then((response) => response.json().then((data) => ({ ok: response.ok, data })))
        .then(({ ok, data }) => {
            if (messageBox) {
                messageBox.style.display = 'block';
                messageBox.style.color = ok ? '#22c55e' : '#ef4444';
                messageBox.textContent = ok
                    ? data.message
                    : (data.errors?.email?.[0] || data.message || 'خطایی رخ داد. لطفاً دوباره تلاش کنید.');
            }
            if (ok) form.reset();
        })
        .catch(() => {
            if (messageBox) {
                messageBox.style.display = 'block';
                messageBox.style.color = '#ef4444';
                messageBox.textContent = 'خطا در ارتباط با سرور. لطفاً دوباره تلاش کنید.';
            }
        })
        .finally(() => {
            if (button) { button.disabled = false; button.textContent = originalButtonText; }
        });
};
