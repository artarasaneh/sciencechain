{{-- «سربرگ ‹ شبکه‌های اجتماعی» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی
     layouts/app.blade.php، بدون تگ <script> خودش). فهرست همه‌ی فایل‌های این
     بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-social.blade.php
     BSC_SOCIALS داده‌ی المان «شبکه‌های اجتماعی» نوار بالاست (bscRenderTopbarElement)؛
     bscHeaderSocialPreview() از listener پیام‌های کاستومایزر (فیلد
     header_social_networks) صدا زده می‌شه و هر دو مصرف‌کننده‌ی سایت رو بدون ذخیره
     بازسازی می‌کنه: المان نوار بالا + آیکون‌های پایین منوی موبایل (همون markup
     components/theme/header.blade.php). --}}
var BSC_SOCIALS = @json(\App\Support\HeaderSocial::networks() ?: []);
function bscHeaderSocialPreview(nets) {
    BSC_SOCIALS = Array.isArray(nets) ? nets : [];
    bscRerenderTopbarZones();
    var esc = function (v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
    var box = document.querySelector('.bs-mm-social');
    if (box) {
        box.innerHTML = BSC_SOCIALS.map(function (n) {
            var inner = ((n.type || 'icon') === 'image' && n.image)
                ? '<img src="' + esc(n.image) + '" alt="" style="height:1.2em">'
                : '<i class="' + esc(n.icon || 'fa-brands fa-facebook-f') + '"></i>';
            return '<a href="' + esc(n.link ? n.link : '#') + '" target="_blank" rel="noopener" class="bs-share-icon" title="' + esc(n.title || '') + '" style="--bs-share-brand:#6c757d">' + inner + '</a>';
        }).join('');
    }
}
