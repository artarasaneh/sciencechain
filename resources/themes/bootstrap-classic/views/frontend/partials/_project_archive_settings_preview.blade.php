{{-- «پروژه‌ها ‹ تنظیمات بایگانی» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی
     layouts/app.blade.php، بدون تگ <script> خودش). شاخه‌ی listener 'project_archive'
     فقط این تابع رو صدا می‌زنه؛ آینه‌ی JS منطق projects/index.blade.php.
     فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/project-archive-settings.blade.php --}}
function bscProjectArchiveSettingsPreview(pj) {
    pj = bscSbResolve(pj, bscProjectArchiveSettingsPreview); // «~ پیش‌فرض ~» ⇒ «عمومی ‹ طرح‌بندی ‹ نوار کناری»
    var pc = document.getElementById('bsProjContainer');
    var off = pj.titleType === 'disabled';
    var pb = document.getElementById('bsProjBreadcrumb'), pt = document.getElementById('bsProjTitle');
    if (pb) pb.style.display = off ? 'none' : ''; if (pt) pt.style.display = off ? 'none' : '';
    if (pc && pj.sidebar) { pc.className = (pj.sidebar === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4') + ' bs-proj-container'; pc.style.maxWidth = pj.sidebar === 'centered' ? '960px' : ''; bscApplyBlogSidebar(pj.sidebar); }
    var pg = document.getElementById('bsProjGrid'), pper = parseInt(pj.perPage, 10);
    if (pg && pper > 0) Array.prototype.forEach.call(pg.children, function (it, i) { it.style.display = i >= pper ? 'none' : ''; });
    Array.prototype.forEach.call(document.querySelectorAll('.bs-proj-placeholder'), function (e) { e.style.display = pj.placeholder ? '' : 'none'; });
    var plen = Math.max(0, parseInt(pj.excerptLen, 10) || 0);
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-proj-excerpt]'), function (p) {
        var full = p.getAttribute('data-full') || '', txt;
        if (pj.excerptBy === 'chars') txt = full.length > plen ? full.slice(0, Math.max(0, plen - 3)).replace(/\s+$/, '') + '...' : full;
        else { var ws = full.split(/\s+/).filter(Boolean); txt = ws.length > plen ? ws.slice(0, plen).join(' ') + '...' : full; }
        p.textContent = txt; p.style.display = (plen === 0 || txt === '') ? 'none' : '';
    });
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-proj-readmore]'), function (e) { e.textContent = (pj.readmoreText || '').trim() || 'اطلاعات بیشتر'; });
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-proj-readmore-icon]'), function (e) { e.className = (pj.readmoreIcon || 'fa-solid fa-arrow-left') + ' ms-1 bs-proj-readmore-icon'; });
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-proj-hover-icon]'), function (e) { e.className = (pj.hoverIcon || 'fa-solid fa-link') + ' bs-proj-icon'; });
}
