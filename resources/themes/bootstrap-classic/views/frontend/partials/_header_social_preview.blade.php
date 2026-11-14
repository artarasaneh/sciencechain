{{-- «سربرگ ‹ شبکه‌های اجتماعی» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی
     layouts/app.blade.php، بدون تگ <script> خودش). فهرست همه‌ی فایل‌های این
     بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-social.blade.php
     BSC_SOCIALS داده‌ی المان «شبکه‌های اجتماعی» نوار بالاست (bscRenderTopbarElement)؛
     bscHeaderSocialPreview() از listener پیام‌های کاستومایزر (فیلد
     header_social_networks) صدا زده می‌شه و هر دو مصرف‌کننده‌ی سایت رو بدون ذخیره
     بازسازی می‌کنه: المان نوار بالا + آیکون‌های پایین منوی موبایل (همون markup
     components/theme/header.blade.php). bscHeaderSocialStylePreview() (فیلد header_social_style)
     سه دراپ‌داون رو زنده اعمال می‌کنه: کلاس‌های <body> (CSS در _header_social_styles.blade.php)،
     حالت رنگ منوی موبایل و موقعیت تولتیپ «متن راهنما» (تولتیپ Bootstrap با delegation روی body). --}}
var BSC_SOCIALS = @json(\App\Support\HeaderSocial::networks() ?: []);
function bscHeaderSocialPreview(nets) {
    BSC_SOCIALS = Array.isArray(nets) ? nets : [];
    bscRerenderTopbarZones(['social']);
    var esc = function (v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
    var box = document.querySelector('.bs-mm-social');
    if (box) {
        box.innerHTML = BSC_SOCIALS.map(function (n) {
            var inner = ((n.type || 'icon') === 'image' && n.image)
                ? '<img src="' + esc(n.image) + '" alt="" style="height:1.2em">'
                : '<i class="' + esc(n.icon || 'fa-brands fa-facebook-f') + '"></i>';
            return '<a' + (n.link ? ' href="' + esc(n.link) + '" target="_blank" rel="noopener"' : '') + ' class="bs-share-icon" title="' + esc(n.title || '') + '"' + (n.title ? ' aria-label="' + esc(n.title) + '"' : '') + ' style="--bs-share-brand:#6c757d">' + inner + '</a>';
        }).join('');
    }
}
var BSC_SOCIAL_COLOR_MODE = @json(\App\Support\HeaderSocial::colorMode());
var BSC_SOCIAL_HINT = @json(\App\Support\HeaderSocial::hintPosition());
var BSC_MM_COLOR_MODE = @json((string) \App\Models\Setting::get('bootstrap_theme_mobile_below_color_mode', 'default'));
// آینه‌ی App\Support\HeaderSocial::mobileModeClass() — «حالت رنگ» موبایل اولویت داره
function bscSocialMobileMode(mm) {
    if (mm && mm !== 'default' && mm !== 'disabled') return mm;
    return mm === 'default' && BSC_SOCIAL_COLOR_MODE && BSC_SOCIAL_COLOR_MODE !== 'default' ? BSC_SOCIAL_COLOR_MODE : 'primary-bg';
}
function bscHeaderSocialStylePreview(v) {
    v = v || {};
    BSC_SOCIAL_COLOR_MODE = v.colorMode || 'default';
    BSC_SOCIAL_HINT = v.hintPosition || 'default';
    var cls = document.body.className.replace(/(^|\s)bs-s[hc]-\S+/g, '').trim();
    if (v.hoverEffect && v.hoverEffect !== 'disabled') cls += ' bs-sh-' + v.hoverEffect;
    if (BSC_SOCIAL_COLOR_MODE !== 'default') cls += ' bs-sc-' + BSC_SOCIAL_COLOR_MODE;
    document.body.className = cls;
    var box = document.querySelector('.bs-mm-social');
    if (box) box.className = box.className.replace(/\bbs-share-mode-\S+/, 'bs-share-mode-' + bscSocialMobileMode(BSC_MM_COLOR_MODE));
    document.querySelectorAll('.bsc-el-social-link, .bs-mm-social .bs-share-icon').forEach(function (el) {
        var t = window.bootstrap && bootstrap.Tooltip.getInstance(el); if (t) t.dispose();
    });
}
// «متن راهنما» — تولتیپ نام شبکه با هاور؛ «پیش‌فرض» = پائین. در RTL، Bootstrap
// left/right رو برعکس می‌کنه، پس برای جهت فیزیکی واقعی همین‌جا جابه‌جا می‌شن.
//
// ⚠️ ۲۰۲۶-۱۱-۱۴: از وقتی bootstrap.bundle.min.js در قالب `defer` شد (بهینه‌سازی
// PageSpeed)، این بلوک لحظه‌ی پارس شدن اجرا می‌شود ولی `window.bootstrap` هنوز
// وجود ندارد ⇒ شرط زیر خاموش رد می‌شد و تولتیپ‌ها بی‌صدا از بین می‌رفتند. اسکریپت
// `defer` تضمیناً قبل از DOMContentLoaded اجرا می‌شود، پس راه‌اندازی به آن رویداد
// موکول شد (و اگر رویداد از قبل گذشته بود، همان لحظه اجرا می‌شود).
function bscInitSocialTooltips() {
    if (!window.bootstrap || !bootstrap.Tooltip) return;
    new bootstrap.Tooltip(document.body, {
        selector: '.bsc-el-social-link[title], .bs-mm-social .bs-share-icon[title]',
        placement: function () {
            var p = BSC_SOCIAL_HINT === 'default' || !BSC_SOCIAL_HINT ? 'bottom' : BSC_SOCIAL_HINT;
            if (document.documentElement.dir === 'rtl' && (p === 'left' || p === 'right')) p = p === 'left' ? 'right' : 'left';
            return p;
        },
        // «بالا» وقتی جا نیست (مثلاً آیکون‌های نوار بالای صفحه) ⇒ پائین، نه جهت پیش‌فرض بعدی Bootstrap
        // (که راست بود) — تصمیم صریح کاربر، ۲۰۲۶-۱۰-۱۶. بقیه‌ی جهت‌ها همون رفتار پیش‌فرض Bootstrap.
        popperConfig: function (cfg) {
            if (cfg.placement === 'top') {
                cfg.modifiers.forEach(function (m) { if (m.name === 'flip') m.options = Object.assign({}, m.options, { fallbackPlacements: ['bottom'] }); });
            }
            return cfg;
        },
    });
}
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bscInitSocialTooltips);
} else {
    bscInitSocialTooltips();
}
