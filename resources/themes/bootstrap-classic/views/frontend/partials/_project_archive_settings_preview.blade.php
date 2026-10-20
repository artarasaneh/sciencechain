{{-- «پروژه‌ها ‹ تنظیمات بایگانی» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی
     layouts/app.blade.php، بدون تگ <script> خودش). شاخه‌ی listener 'project_archive'
     فقط این تابع رو صدا می‌زنه؛ آینه‌ی JS منطق projects/index.blade.php.
     فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/project-archive-settings.blade.php --}}
var bscProjectArchiveTitleSeq = 0;
// «الگو» — همون منبع واحد PHP (App\Support\BlogArchiveSettings، reuse شده طبق RULES.md ۴.۱۰.۶)
var BSC_PROJ_PATTERNS = @json(\App\Support\BlogArchiveSettings::PATTERNS);
/** آینه‌ی ProjectArchiveSettings::layout()/itemClasses() روی #bsProjGrid. */
function bscProjectArchiveLayout(pGrid, pj) {
    var pat = BSC_PROJ_PATTERNS[pj.pattern || ''] || BSC_PROJ_PATTERNS[''];
    var ratio = pat.ratio || '16/9';
    var gc = 'row g-4';
    String(pat.grid || '').split(' ').filter(Boolean).forEach(function (g) { gc += ' bs-blog-grid-' + g; });
    pGrid.className = gc + (pj.dual ? ' bs-blog-dual' : '');
    pGrid.style.setProperty('--bs-blog-ratio', ratio);
    pGrid.style.setProperty('--bs-blog-ph-ratio', ratio === 'auto' ? '16/9' : ratio);
    Array.prototype.forEach.call(pGrid.children, function (it, i) {
        var p = i === 0 && pat.first ? pat.first : pat;
        it.className = ('bs-proj-item ' + p.cols).trim();
        var c = it.querySelector('.bs-proj-post');
        if (c) c.className = c.className.replace(/\bbs-proj-card-\S+/g, '').replace(/\s+/g, ' ').trim() + ' bs-proj-card-' + p.card;
    });
}
function bscProjectArchiveSettingsPreview(pj) {
    pj = bscSbResolve(pj, bscProjectArchiveSettingsPreview); // «~ پیش‌فرض ~» ⇒ «عمومی ‹ طرح‌بندی ‹ نوار کناری»
    var pb = document.getElementById('bsProjBreadcrumb'), pt = document.getElementById('bsProjTitle');
    var pBlock = document.getElementById('bsProjTitleBlock');
    var pCustom = '';
    if (pj.titleType === 'custom-image' && pj.titleImage) {
        pCustom = '<img src="' + String(pj.titleImage).replace(/"/g, '&quot;') + '" alt="" class="img-fluid w-100 rounded">';
    } else if (pj.titleType === 'custom-shortcode' && pj.titleShortcode) {
        pCustom = pj.titleShortcode;
    }
    var pApplyTitle = function (html) {
        var off = pj.titleType === 'disabled' || html !== '';
        if (pBlock) { pBlock.innerHTML = html; pBlock.style.display = html ? '' : 'none'; }
        if (pb) pb.style.display = off ? 'none' : '';
        if (pt) pt.style.display = off ? 'none' : '';
        // آینه‌ی ProjectArchiveSettings::titleBarOverride — فقط روی صفحه‌ی بایگانی پروژه‌ها
        if (!document.getElementById('bsProjContainer')) return;
        var ov = html !== '' ? 'disabled' : ((pj.titleType === 'disabled' || pj.titleType === 'title-breadcrumb') ? pj.titleType : null);
        if (window.bscTbTypeOverride === ov) return;
        window.bscTbTypeOverride = ov;
        if (window.bscTbLast) bscTitleBarPreview(window.bscTbLast);
    };
    // 🐛-کلاس: فقط آخرین پیش‌نمایش اعمال می‌شه — پاسخ دیرِ برگه‌ی قبلی روی محتوای تازه‌تر ننشینه
    var pSeq = ++bscProjectArchiveTitleSeq;
    if (pj.titleType === 'custom-page-content' && pj.titlePage) {
        fetch('?bs_preview_title_page=' + encodeURIComponent(pj.titlePage), { credentials: 'same-origin' })
            .then(function (r) { return r.text(); })
            .then(function (t) {
                if (pSeq !== bscProjectArchiveTitleSeq) return;
                var d = new DOMParser().parseFromString(t, 'text/html');
                var b = d.getElementById('bsProjTitleBlock');
                pApplyTitle(b ? b.innerHTML.trim() : '');
            });
    } else {
        pApplyTitle(pCustom);
    }
    var pActive = document.getElementById('bsProjBreadcrumbActive');
    if (pActive && pj.title !== undefined) pActive.textContent = (pj.title || '').trim() || 'پروژه ها';
    if (pt && pj.title !== undefined) pt.textContent = (pj.title || '').trim() || 'پروژه ها';
    var pDesc = document.getElementById('bsProjDesc');
    if (pDesc && pj.description !== undefined) {
        var dTxt = (pj.description || '').trim();
        pDesc.textContent = dTxt;
        pDesc.style.display = dTxt === '' ? 'none' : '';
    }
    // «توضیحات بعدی»: توضیح بالای پروژه‌ها یا بعد از گرید+صفحه‌بندی (عیناً وبلاگ، bscBlogArchiveSettingsPreview)
    if (pDesc) {
        if (pj.descAfter) { document.getElementById('bsProjDescBottom').before(pDesc); pDesc.className = 'text-muted mt-4 mb-0 bs-proj-desc'; }
        else { document.getElementById('bsProjDescTop').after(pDesc); pDesc.className = 'text-muted mb-4 bs-proj-desc'; }
    }
    var pc = document.getElementById('bsProjContainer');
    if (pc && pj.sidebar) { pc.className = (pj.sidebar === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4') + ' bs-proj-container'; pc.style.maxWidth = pj.sidebar === 'centered' ? '960px' : ''; bscApplyBlogSidebar(pj.sidebar); }
    var pg = document.getElementById('bsProjGrid');
    if (pg) bscProjectArchiveLayout(pg, pj);
    var pper = parseInt(pj.perPage, 10);
    if (pg && pper > 0) Array.prototype.forEach.call(pg.children, function (it, i) { it.style.display = i >= pper ? 'none' : ''; });
    Array.prototype.forEach.call(document.querySelectorAll('.bs-proj-placeholder'), function (e) { e.style.display = pj.placeholder ? '' : 'none'; });
    var plen = Math.max(0, parseInt(pj.excerptLen, 10) || 0);
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-proj-excerpt]'), function (p) {
        if (!p.hasAttribute('data-full')) return;
        var full = p.getAttribute('data-full'), txt;
        // آینه‌ی Str::limit سمت سرور: خودِ n حرف + «...» (🐛 قبلاً n-3 حرف ⇒ پیش‌نمایش ۳ حرف کوتاه‌تر از سایت)
        var ch = Array.from(full);
        if (pj.excerptBy === 'chars') txt = ch.length > plen ? ch.slice(0, plen).join('').replace(/\s+$/, '') + '...' : full;
        else { var ws = full.split(/\s+/).filter(Boolean); txt = ws.length > plen ? ws.slice(0, plen).join(' ') + '...' : full; }
        p.textContent = txt; p.style.display = (plen === 0 || txt === '') ? 'none' : '';
    });
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-proj-readmore]'), function (e) { e.textContent = (pj.readmoreText || '').trim() || 'اطلاعات بیشتر'; });
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-proj-readmore-icon]'), function (e) { e.className = (pj.readmoreIcon || 'fa-solid fa-arrow-left') + ' ms-1 bs-proj-readmore-icon'; });
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-proj-hover-icon]'), function (e) { e.className = (pj.hoverIcon || 'fa-solid fa-link') + ' bs-proj-icon'; });
}
