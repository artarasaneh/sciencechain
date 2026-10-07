{{-- «سربرگ ‹ سربرگ (تنظیمات بیشتر)» ‹ «پوشش پس‌زمینه برای منوی کشویی»: کلاس bs-mbo-on با باز/بسته‌شدن
     منوهای کشویی Bootstrap. فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-extra.blade.php --}}
<script>
document.addEventListener('show.bs.dropdown', function (e) { document.body.classList.add('bs-mbo-on'); var bar = e.target && e.target.closest && e.target.closest('.bsc-bar'); if (bar) bar.classList.add('bs-mbo-raise'); });
document.addEventListener('hidden.bs.dropdown', function (e) { var bar = e.target && e.target.closest && e.target.closest('.bsc-bar'); if (bar && !bar.querySelector('.dropdown-menu.show')) bar.classList.remove('bs-mbo-raise'); if (!document.querySelector('.dropdown-menu.show')) document.body.classList.remove('bs-mbo-on'); });
</script>
