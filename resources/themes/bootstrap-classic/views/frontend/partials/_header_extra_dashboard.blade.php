{{-- «سربرگ ‹ سربرگ (تنظیمات بیشتر)» ‹ «پیشخوان اضافی سربرگ» (تصمیم کاربر ۲۰۲۶-۱۰-۰۷: پنل کشویی با دکمه) —
     یک زبانه‌ی کوچیک «پیشخوان» زیر لبه‌ی سربرگ؛ کلیک ← پنل تمام‌عرض زیر سربرگ با محتوای برگه‌ی انتخابی باز/بسته می‌شه
     (محتوا رو هل می‌ده پائین، روی صفحه نمی‌افته). همیشه رندر می‌شه (خالی و hidden وقتی برگه‌ای نیست) تا پیش‌نمایش
     زنده (bscHeaderExtraDashboardPreview) بتونه پرش کنه. داده: App\Support\HeaderExtra::dashboardHtml().
     فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-extra.blade.php --}}
@php $bsHdashHtml = \App\Support\HeaderExtra::dashboardHtml(); @endphp
<div id="bsHdrDash" class="bs-hdash"@if($bsHdashHtml === '') hidden @endif>
    <div class="bs-hdash-panel" id="bsHdrDashPanel" hidden><div class="container py-3 bs-hdash-body">{!! $bsHdashHtml !!}</div></div>
    <div class="bs-hdash-tab-wrap"><button type="button" class="bs-hdash-tab" aria-expanded="false" aria-controls="bsHdrDashPanel"><i class="fa-solid fa-table-cells-large"></i> پیشخوان <i class="fa-solid fa-chevron-down bs-hdash-caret"></i></button></div>
</div>
<script>
(function () {
    var w = document.getElementById('bsHdrDash'); if (!w) return;
    var btn = w.querySelector('.bs-hdash-tab'), panel = document.getElementById('bsHdrDashPanel');
    btn.addEventListener('click', function () {
        var open = panel.hidden;
        panel.hidden = !open;
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        w.classList.toggle('is-open', open);
    });
})();
</script>
