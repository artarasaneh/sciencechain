{{-- «وبلاگ ‹ تنظیمات بایگانی» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی
     layouts/app.blade.php، بدون تگ <script> خودش). شاخه‌ی listener 'blog_archive'
     فقط این تابع رو صدا می‌زنه؛ آینه‌ی JS منطق posts/index.blade.php.
     فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/blog-archive-settings.blade.php --}}
var bscBlogArchiveTitleSeq = 0;
// «الگو»/«اندازه تصویر» — همون منبع واحد PHP (App\Support\BlogArchiveSettings)
var BSC_BLOG_PATTERNS = @json(\App\Support\BlogArchiveSettings::PATTERNS), BSC_BLOG_SIZE_RATIOS = @json(\App\Support\BlogArchiveSettings::IMAGE_SIZE_RATIOS);
/** آینه‌ی BlogArchiveSettings::layout()/itemClasses() روی #bsBlogGrid. */
function bscBlogArchiveLayout(bGrid, bv) {
    var pat = BSC_BLOG_PATTERNS[bv.pattern || ''] || BSC_BLOG_PATTERNS[''];
    var ratio = (bv.imageSize && bv.imageSize !== 'default' && BSC_BLOG_SIZE_RATIOS[bv.imageSize]) || pat.ratio || '16/9';
    var gc = 'row g-4';
    String(pat.grid || '').split(' ').filter(Boolean).forEach(function (g) { gc += ' bs-blog-grid-' + g; });
    bGrid.className = gc + (bv.dual ? ' bs-blog-dual' : '');
    bGrid.style.setProperty('--bs-blog-ratio', ratio);
    bGrid.style.setProperty('--bs-blog-ph-ratio', ratio === 'auto' ? '16/9' : ratio);
    Array.prototype.forEach.call(bGrid.children, function (it, i) {
        var p = i === 0 && pat.first ? pat.first : pat;
        it.className = ('bs-blog-item ' + p.cols).trim();
        var c = it.querySelector('.bs-blog-post');
        if (c) c.className = c.className.replace(/\bbs-blog-card-\S+/g, '').replace(/\s+/g, ' ').trim() + ' bs-blog-card-' + p.card;
    });
}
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
        // آینه‌ی BlogArchiveSettings::titleBarOverride — فقط روی صفحه‌ی بایگانی وبلاگ؛ نوار سراسری با آخرین پیش‌نمایش خودش دوباره
        if (!document.getElementById('bsBlogContainer')) return;
        var ov = html !== '' ? 'disabled' : ((bv.titleType === 'disabled' || bv.titleType === 'title-breadcrumb') ? bv.titleType : null);
        if (window.bscTbTypeOverride === ov) return;
        window.bscTbTypeOverride = ov;
        if (window.bscTbLast) bscTitleBarPreview(window.bscTbLast);
    };
    // 🐛 فقط آخرین پیش‌نمایش اعمال می‌شه — پاسخ دیرِ برگه‌ی قبلی (یا بعد از عوض کردن «نوع عنوان») روی محتوای تازه‌تر ننشینه
    var bSeq = ++bscBlogArchiveTitleSeq;
    if (bv.titleType === 'custom-page-content' && bv.titlePage) {
        fetch('?bs_preview_title_page=' + encodeURIComponent(bv.titlePage), { credentials: 'same-origin' })
            .then(function (r) { return r.text(); })
            .then(function (t) {
                if (bSeq !== bscBlogArchiveTitleSeq) return;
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
    if (bGrid) bscBlogArchiveLayout(bGrid, bv);
    // «توضیحات بعدی»: توضیح دسته بالای نوشته‌ها یا بعد از صفحه‌بندی
    var bDesc = document.getElementById('bsBlogCatDesc');
    if (bDesc) {
        if (bv.descAfter) { document.getElementById('bsBlogDescBottom').before(bDesc); bDesc.className = 'bs-mutedtxt mt-4 mb-0 bs-blog-cat-desc'; }
        else { document.getElementById('bsBlogDescTop').after(bDesc); bDesc.className = 'bs-mutedtxt mb-4 bs-blog-cat-desc'; }
    }
    var bPer = parseInt(bv.perPage, 10);
    if (bGrid && bPer > 0) {
        Array.prototype.forEach.call(bGrid.children, function (it, i) { it.style.display = i >= bPer ? 'none' : ''; });
    }
    Array.prototype.forEach.call(document.querySelectorAll('.bs-blog-placeholder'), function (e) { e.style.display = bv.placeholder ? '' : 'none'; });
    var bLen = Math.max(0, parseInt(bv.excerptLen, 10) || 0);
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-blog-excerpt]'), function (p) {
        if (!p.hasAttribute('data-full')) return;
        var full = p.getAttribute('data-full'), txt;
        // آینه‌ی Str::limit سمت سرور: خودِ n حرف + «...» (🐛 قبلاً n-3 حرف ⇒ پیش‌نمایش ۳ حرف کوتاه‌تر از سایت)
        var ch = Array.from(full);
        if (bv.excerptBy === 'chars') txt = ch.length > bLen ? ch.slice(0, bLen).join('').replace(/\s+$/, '') + '...' : full;
        else { var w = full.split(/\s+/).filter(Boolean); txt = w.length > bLen ? w.slice(0, bLen).join(' ') + '...' : full; }
        p.textContent = txt;
        p.style.display = (bLen === 0 || txt === '') ? 'none' : '';
    });
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-blog-readmore]'), function (e) { e.textContent = (bv.readmoreText || '').trim() || 'ادامه مطلب'; });
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-blog-readmore-icon]'), function (e) { e.className = (bv.readmoreIcon || 'fa-solid fa-arrow-left') + ' ms-1 bs-blog-readmore-icon'; });
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-blog-hover-icon]'), function (e) { e.className = bv.hoverIcon || 'fa-solid fa-link'; });
}
