{{-- «سربرگ ‹ ثابت (ناوبری موبایل)» — باز/بسته‌شدن «منوهای داخلی» با دکمه‌ی «گسترش» (data-bs-mn-expand) و
     بسته‌شدن با کلیک بیرون. فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/header-mobile-nav.blade.php --}}
<script>
document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-bs-mn-expand]'), nav = document.getElementById('bsMobNav'); if (!nav) return;
    var inner = nav.querySelector('.bs-mn-inner');
    if (b) { inner.hidden = !inner.hidden; return; }
    if (inner && !inner.hidden && !e.target.closest('.bs-mn-inner')) inner.hidden = true;
});
</script>
