{{-- «سربرگ ‹ لوگو» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی
     layouts/app.blade.php، بدون تگ <script> خودش). فهرست همه‌ی فایل‌های این
     بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-logo.blade.php
     مقادیر اولیه از App\Support\HeaderLogo (همون منبع رندر واقعی هدر)؛ دو
     تابع پایین از listener پیام‌های کاستومایزر (فیلدهای header_logo_override و
     header_logo_alt_image) صدا زده می‌شن. --}}
var BSC_LOGO_URL = @json(\App\Support\HeaderLogo::url());
var BSC_LOGO_FALLBACK_URL = @json(\App\Support\HeaderLogo::fallbackUrl());
var BSC_LOGO_ALT_URL = @json(\App\Support\HeaderLogo::altUrl());
var BSC_LOGO_ALT_HINT = @json(\App\Support\HeaderLogo::showAltHint() ? \App\Support\HeaderLogo::ALT_HINT : '');
function bscHeaderLogoPreview(value) {
    // 🐛 قبلاً با مقدار خالی location.reload() می‌کرد؛ چون بلوک iframe load
    // (bootstrap-customizer.js) همین پیام رو بعد از هر لود دوباره می‌فرسته،
    // وقتی override خالی بود پیش‌نمایش در حلقه‌ی reload بی‌پایان می‌افتاد.
    // حالا fallback واقعی (لوگوی سراسری، وگرنه نام سایت) سمت کلاینت ساخته
    // می‌شه — دقیقاً همون منطق components/theme/header.blade.php.
    var logoUrl = value || BSC_LOGO_FALLBACK_URL;
    var brand = document.querySelector('.navbar-brand');
    if (brand) {
        brand.innerHTML = '';
        if (logoUrl) {
            var img = document.createElement('img');
            img.src = logoUrl;
            img.alt = BSC_SITE_NAME;
            img.style.maxHeight = '44px';
            brand.appendChild(img);
        } else {
            brand.textContent = BSC_SITE_NAME;
        }
    }
    BSC_LOGO_URL = logoUrl || null;
    bscRerenderTopbarZones(['logo', 'logo-alt']);
}
function bscHeaderLogoAltPreview(value) {
    BSC_LOGO_ALT_URL = value || null;
    bscRerenderTopbarZones(['logo', 'logo-alt']);
}
