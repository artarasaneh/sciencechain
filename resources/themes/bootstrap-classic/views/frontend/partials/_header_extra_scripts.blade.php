{{-- «سربرگ ‹ سربرگ (تنظیمات بیشتر)» ‹ «پوشش پس‌زمینه برای منوی کشویی»: کلاس bs-mbo-on با باز/بسته‌شدن
     منوهای کشویی Bootstrap. فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-extra.blade.php --}}
<script>
document.addEventListener('show.bs.dropdown', function () { document.body.classList.add('bs-mbo-on'); });
document.addEventListener('hidden.bs.dropdown', function () { if (!document.querySelector('.dropdown-menu.show')) document.body.classList.remove('bs-mbo-on'); });
</script>
