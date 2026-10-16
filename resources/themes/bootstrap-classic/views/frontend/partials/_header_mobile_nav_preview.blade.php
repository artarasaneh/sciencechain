{{-- «سربرگ ‹ ثابت (ناوبری موبایل)» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی layouts/app.blade.php، بدون
     <script> خودش). شاخه‌ی listener 'mobile_nav' فقط این تابع رو صدا می‌زنه؛ bscEscapeHtml مشترکه.
     آینه‌ی PHP: frontend/partials/_mobile_nav.blade.php — هر دو باید هم‌زمان تغییر کنند.
     فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/header-mobile-nav.blade.php --}}
function bscHeaderMobileNavPreview(value) {
        var nv = value || {}, nav = document.getElementById('bsMobNav'); if (!nav) return;
        nav.hidden = !nv.enabled; nav.classList.toggle('bs-mn-shape', !!nv.activeShape);
        var nE = function (t) { return bscEscapeHtml(t == null ? '' : t); };
        var nh = '', ni = nv.items || [], nPath = location.pathname.replace(/\/+$/, '');
        var expOn = !!nv.expand && (nv.inner || []).length > 0; // مثل سایت: بدون «منوی داخلی» دکمه‌ای نیست
        var expBtn = '<button type="button" class="bs-mn-link bs-mn-expand" data-bs-mn-expand aria-label="منو" aria-expanded="false" aria-controls="bsMobNavInner"><span class="bs-mn-icon bs-mn-expand-icon"><i class="' + nE((nv.expandIcon || '').trim() || 'fa-solid fa-bars') + '" style="font-size:' + (Math.max(8, parseInt(nv.expandSize, 10) || 28)) + 'px"></i></span></button>';
        var expPos = Math.max(1, parseInt(nv.expandPos, 10) || 1);
        ni.forEach(function (it, i) {
            if (expOn && i + 1 === expPos) nh += expBtn;
            var lk = (it.link || '').trim(), lp2 = '/' + String(lk.replace(/^[a-z]+:\/\/[^/]+/i, '').split(/[?#]/)[0]).replace(/^\/+/, '');
            var act = lk !== '' && lp2.replace(/\/+$/, '') === nPath;
            var ttl = (it.title || '').trim();
            nh += '<a' + (lk ? ' href="' + nE(lk) + '"' + (it.newTab ? ' target="_blank" rel="noopener"' : '') : '') + (nv.titleMode === 'disabled' && ttl ? ' aria-label="' + nE(ttl) + '"' : '') + ' class="bs-mn-link' + (act ? ' is-active' : '') + '"><span class="bs-mn-icon">' + ((it.type || 'icon') === 'image' && it.image ? '<img src="' + nE(it.image) + '" alt="" style="height:1.4em">' : '<i class="' + nE(it.icon || 'fa-solid fa-house') + '"></i>') + '</span>' + (nv.titleMode !== 'disabled' && (it.title || '').trim() ? '<span class="bs-mn-title bs-mn-' + nE(nv.titleMode) + '">' + nE(it.title) + '</span>' : '') + '</a>';
        });
        if (expOn && expPos > ni.length) nh += expBtn;
        nh += '<div class="bs-mn-inner" id="bsMobNavInner" hidden>' + (nv.inner || []).map(function (x) { return '<a' + ((x.link || '').trim() ? ' href="' + nE(x.link.trim()) + '"' : '') + '>' + nE(x.title) + '</a>'; }).join('') + '</div>';
        nav.innerHTML = nh;
}
