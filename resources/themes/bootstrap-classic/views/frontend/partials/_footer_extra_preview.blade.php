{{-- «پاورقی ‹ پاورقی (تنظیمات بیشتر)» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی
     layouts/app.blade.php، بدون تگ <script> خودش). شاخه‌ی listener 'footer_extra' فقط این
     تابع رو صدا می‌زنه؛ bsQuickContactPreview (جعبه‌ی تماس سریع) از _quick_contact_assets
     می‌آد، مشترک/دست‌نخورده.
     فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/footer-extra.blade.php --}}
function bscFooterExtraPreview(value) {
    var fxv = value || {}, fx = document.getElementById('bsFooterExtra');
    if (fx) {
        fx.hidden = !fxv.enabled;
        var fxc = document.getElementById('bsFxContact'); fxc.hidden = !fxv.link; fxc.setAttribute('href', fxv.link || '#');
        // تب جدید فقط برای آدرس وب — آینه‌ی App\Support\FooterExtra::opensNewTab
        if (/^(https?:)?\/\//i.test(fxv.link || '')) { fxc.setAttribute('target', '_blank'); fxc.setAttribute('rel', 'noopener'); } else { fxc.removeAttribute('target'); fxc.removeAttribute('rel'); }
        // «تماس سریع»: آینه‌ی جعبه (_quick_contact_assets) — دکمه وقتی لینک یا جعبه هست
        bsQuickContactPreview(fxv.quickContact, function (on) { fxc.hidden = !fxv.link && !on; });
        fxc.querySelector('i').className = (fxv.contactIcon || 'fa-brands fa-whatsapp') + ' bs-fx-contact-icon';
        document.querySelector('#bsFxTop i').className = fxv.topIcon || 'fa-solid fa-chevron-up';
    }
}
