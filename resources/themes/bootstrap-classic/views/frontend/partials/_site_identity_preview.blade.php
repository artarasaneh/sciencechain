{{-- «هویت سایت» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی layouts/app.blade.php، بدون تگ
     <script> خودش). شاخه‌ی listener 'site_identity' فقط این تابع رو صدا می‌زنه.
     ⚠️ BSC_SITE_NAME/BSC_GLOBAL_SITE_NAME/BSC_FALLBACK_FAVICON_URL چندبخشی‌اند (BSC_SITE_NAME در
     رندر نوارها هم استفاده می‌شه) — طبق RULES.md ۴.۱۰.۶ در layouts/app.blade.php (همون‌جای قبلی)
     دست‌نخورده موندن، فقط اینجا reference می‌شن.
     فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/site-identity.blade.php --}}
function bscSiteIdentityPreview(siv) {
    siv = siv || {};
    var oldName = BSC_SITE_NAME;
    // 🐛 رفع شد: قبلاً وقتی «عنوان سایت» توی پنل خالی می‌شد، به oldName (آخرین نام نمایش‌داده‌شده)
    // برمی‌گشت، نه به fallback واقعیِ سمت سرور (site_name()) — یعنی خالی کردن فیلد توی پیش‌نمایش
    // هیچ اثری نداشت.
    var newName = (siv.title || '').trim() || BSC_GLOBAL_SITE_NAME;
    if (newName !== oldName) {
        document.title = document.title.split(oldName).join(newName);
        Array.prototype.forEach.call(document.querySelectorAll('.navbar-brand, .bsc-topbar-el-logo-text, .bsc-topbar-el-logo-alt-text'), function (b) { if (!b.querySelector('img') && b.textContent.trim() === oldName) b.textContent = newName; });
        Array.prototype.forEach.call(document.querySelectorAll('h1'), function (h1) { if (h1.textContent.trim() === oldName) h1.textContent = newName; });
        BSC_SITE_NAME = newName;
    }
    // 🐛 رفع شد: قبلاً فقط وقتی tagline غیرخالی بود آپدیت می‌شد — خالی کردنش توی پنل در
    // پیش‌نمایش گم می‌شد (متن قبلی می‌ماند).
    var tg = document.querySelector('.bs-tagline'); if (tg) tg.textContent = (siv.tagline || '').trim();
    // 🐛 رفع شد: قبلاً فقط وقتی icon ست می‌شد favicon آپدیت می‌شد — حذف آیکون در پنل باعث نمی‌شد
    // پیش‌نمایش به favicon واقعیِ fallback (لوگوی هدر، یا هیچ‌کدام) برگردد.
    var fv = document.getElementById('bsFavicon');
    var faviconUrl = siv.icon || BSC_FALLBACK_FAVICON_URL;
    if (faviconUrl) {
        if (!fv) { fv = document.createElement('link'); fv.rel = 'icon'; fv.id = 'bsFavicon'; document.head.appendChild(fv); }
        fv.href = faviconUrl;
    } else if (fv) {
        fv.remove();
    }
}
