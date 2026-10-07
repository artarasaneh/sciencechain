{{-- «سربرگ ‹ سربرگ (چسبان)» — «چسبان هوشمند»: با اسکرول رو به پایین سربرگ/نوار چسبان مخفی، رو به بالا
     دوباره نمایان (body.bsc-st-hidden). فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/header-sticky.blade.php --}}
<script>
(function () {
    var last = window.scrollY;
    window.addEventListener('scroll', function () {
        var b = document.body; if (!b.classList.contains('bsc-st-smart')) return;
        var y = window.scrollY;
        b.classList.toggle('bsc-st-hidden', y > last && y > 120);
        last = y;
    }, { passive: true });
})();
</script>
