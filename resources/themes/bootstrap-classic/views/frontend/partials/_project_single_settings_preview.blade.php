{{-- «پروژه‌ها ‹ تنظیمات برای هر نوشته» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی
     layouts/app.blade.php، بدون تگ <script> خودش). شاخه‌ی listener 'project_single'
     فقط این تابع رو صدا می‌زنه؛ آینه‌ی JS منطق projects/show.blade.php.
     فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/project-single-settings.blade.php --}}
function bscProjectSingleSettingsPreview(sv) {
    var ps = bscSbResolve(sv, bscProjectSingleSettingsPreview), psc = document.getElementById('bsProjSingle');
    if (psc && ps.sidebar) { psc.className = (ps.sidebar === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4') + ' bs-proj-single'; bscApplyBlogSidebar(ps.sidebar); }
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-ps]'), function (e) { if ((ps.features || []).indexOf(e.getAttribute('data-bs-ps')) === -1) e.style.setProperty('display', 'none', 'important'); else e.style.removeProperty('display'); });
    var prel = document.getElementById('bsPsRelated'); if (prel) prel.style.display = ps.relatedColumns === 'none' ? 'none' : '';
    var rcls = { '2': 'col-md-6', '3': 'col-md-4', '4': 'col-md-3' }[ps.relatedColumns] || 'col-md-4';
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-ps-relcol]'), function (c) { c.className = rcls; });
    var prt = document.getElementById('bsPsRelatedTitle'); if (prt) prt.textContent = (ps.relatedTitle || '').trim() || 'پروژه های مرتبط';
}
