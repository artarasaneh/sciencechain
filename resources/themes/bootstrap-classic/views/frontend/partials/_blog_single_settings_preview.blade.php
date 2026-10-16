{{-- «وبلاگ ‹ تنظیمات برای هر نوشته» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی
     layouts/app.blade.php، بدون تگ <script> خودش). شاخه‌ی listener 'blog_single'
     فقط این تابع رو صدا می‌زنه؛ آینه‌ی JS منطق posts/show.blade.php.
     فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/blog-single-settings.blade.php --}}
function bscBlogSinglePreview(sv) {
    sv = bscSbResolve(sv, bscBlogSinglePreview); // «~ پیش‌فرض ~» ⇒ «عمومی ‹ طرح‌بندی ‹ نوار کناری»
    var feats = sv.features || [];
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-sg]'), function (e) {
        if (feats.indexOf(e.getAttribute('data-bs-sg')) === -1) e.style.setProperty('display', 'none', 'important'); else e.style.removeProperty('display');
    });
    var sCt = document.getElementById('bsBlogSingle');
    if (sCt && sv.sidebar) {
        sCt.className = (sv.sidebar === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4') + ' bs-blog-single';
        bscApplyBlogSidebar(sv.sidebar);
        sCt.style.maxWidth = sv.sidebar === 'full-width' ? '' : '900px';
    }
    var sRel = document.getElementById('bsSgRelated');
    if (sRel) sRel.style.display = sv.relCols === 'none' ? 'none' : '';
    var relCls = { '2': 'col-md-6', '3': 'col-md-4', '4': 'col-md-3' }[sv.relCols] || 'col-md-4';
    Array.prototype.forEach.call(document.querySelectorAll('[data-bs-sg-relcol]'), function (e) { e.className = relCls; });
    var sRt = document.getElementById('bsSgRelatedTitle');
    if (sRt) sRt.textContent = (sv.relTitle || '').trim() || 'نوشته های مرتبط';
    // «عنوان متا پست»/«بلوک متا پست» — آینه‌ی شرط‌های bs-bsg-meta-label/bs-bsg-meta-block
    var sTm = document.getElementById('bsBsgTitleMeta');
    if (sTm) {
        sTm.classList.toggle('bs-bsg-meta-block', !!sv.metaBlock);
        Array.prototype.forEach.call(sTm.querySelectorAll('.bs-bsg-meta-label'), function (e) {
            e.style.display = sv.titleMeta ? '' : 'none';
        });
    }
    // «اندازه تصاویر مرتبط» — نسبت ابعاد (آینه‌ی App\Support\BlogSingleSettings::relatedImageAspectRatio())
    Array.prototype.forEach.call(document.querySelectorAll('.bs-bsg-rel-image'), function (e) {
        e.style.aspectRatio = sv.relImgRatio || '16/9';
    });
}
