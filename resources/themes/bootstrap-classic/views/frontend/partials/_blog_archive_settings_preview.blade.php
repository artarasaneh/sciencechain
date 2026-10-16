{{-- «وبلاگ ‹ تنظیمات بایگانی» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی
     layouts/app.blade.php، بدون تگ <script> خودش). شاخه‌ی listener 'blog_archive'
     فقط این تابع رو صدا می‌زنه؛ آینه‌ی JS منطق posts/index.blade.php.
     فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/blog-archive-settings.blade.php --}}
function bscBlogArchiveSettingsPreview(bv) {
    bv = bscSbResolve(bv, bscBlogArchiveSettingsPreview); // «~ پیش‌فرض ~» ⇒ «عمومی ‹ طرح‌بندی ‹ نوار کناری»
    var bBc = document.getElementById('bsBlogBreadcrumb'), bTt = document.getElementById('bsBlogTitle');
    var bBlock = document.getElementById('bsBlogTitleBlock');
    var bCustom = '';
    if (bv.titleType === 'custom-image' && bv.titleImage) {
        bCustom = '<img src="' + String(bv.titleImage).replace(/"/g, '&quot;') + '" alt="" class="img-fluid w-100 rounded">';
    } else if (bv.titleType === 'custom-shortcode' && bv.titleShortcode) {
        bCustom = bv.titleShortcode;
    }
    var bApplyTitle = function (html) {
        var off = bv.titleType === 'disabled' || html !== '';
        if (bBlock) { bBlock.innerHTML = html; bBlock.style.display = html ? '' : 'none'; }
        if (bBc) bBc.style.display = off ? 'none' : '';
        if (bTt) bTt.style.display = off ? 'none' : '';
    };
    if (bv.titleType === 'custom-page-content' && bv.titlePage) {
        fetch('?bs_preview_title_page=' + encodeURIComponent(bv.titlePage), { credentials: 'same-origin' })
            .then(function (r) { return r.text(); })
            .then(function (t) {
                var d = new DOMParser().parseFromString(t, 'text/html');
                var b = d.getElementById('bsBlogTitleBlock');
                bApplyTitle(b ? b.innerHTML.trim() : '');
            });
    } else {
        bApplyTitle(bCustom);
    }
    var bCt = document.getElementById('bsBlogContainer');
    if (bCt && bv.sidebar) {
        bCt.className = (bv.sidebar === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4') + ' bs-blog-container';
        bscApplyBlogSidebar(bv.sidebar);
        bCt.style.maxWidth = bv.sidebar === 'centered' ? '960px' : '';
    }
    var bGrid = document.getElementById('bsBlogGrid');
    var bPer = parseInt(bv.perPage, 10);
    if (bGrid && bPer > 0) {
        Array.prototype.forEach.call(bGrid.children, function (it, i) { it.style.display = i >= bPer ? 'none' : ''; });
    }
    Array.prototype.forEach.call(document.querySelectorAll('.bs-blog-placeholder'), function (e) { e.style.display = bv.placeholder ? '' : 'none'; });
    var bLen = Math.max(0, parseInt(bv.excerptLen, 10) || 0);
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-blog-excerpt]'), function (p) {
        var full = p.getAttribute('data-full') || '', txt;
        if (bv.excerptBy === 'chars') txt = full.length > bLen ? full.slice(0, Math.max(0, bLen - 3)).replace(/\s+$/, '') + '...' : full;
        else { var w = full.split(/\s+/).filter(Boolean); txt = w.length > bLen ? w.slice(0, bLen).join(' ') + '...' : full; }
        p.textContent = txt;
        p.style.display = (bLen === 0 || txt === '') ? 'none' : '';
    });
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-blog-readmore]'), function (e) { e.textContent = (bv.readmoreText || '').trim() || 'ادامه مطلب'; });
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-blog-readmore-icon]'), function (e) { e.className = (bv.readmoreIcon || 'fa-solid fa-arrow-left') + ' ms-1 bs-blog-readmore-icon'; });
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-blog-hover-icon]'), function (e) { e.className = bv.hoverIcon || 'fa-solid fa-link'; });
}
