{{-- «سربرگ ‹ سربرگ (الگوی دلخواه)» ‹ سربرگ چسبان دلخواه (App\Support\HeaderCustomSticky).
     فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-pattern.blade.php
     همیشه رندر می‌شه (خالی و پنهان وقتی خاموشه) تا پیش‌نمایش زنده بتونه پرش کنه
     (bscHeaderStickyPreview در _header_custom_sticky_preview.blade.php). نشانگر صفر-ارتفاع
     #bsCustomStickyMark (انتهای کل خروجی سربرگ — بعد از هدر پیش‌فرض، الگوهای دلخواه و نوارها؛
     هر کدوم که نمایش داده بشه) مرز «اسکرول از زیر هدر اصلی» رو مشخص می‌کنه. وقتی ظاهره،
     body.bsc-cs-on هدر اصلی/نوار بالا رو نامرئی می‌کنه (جاشون حفظ می‌شه — بدون جابه‌جایی). --}}
@php $bsCsHtml = \App\Support\HeaderCustomSticky::html(); @endphp
<div id="bsCustomStickyMark" style="height:0"></div>
<div id="bsCustomSticky" class="bsc-cs" data-smart="{{ \App\Support\HeaderCustomSticky::smart() ? '1' : '0' }}" aria-hidden="true"@if($bsCsHtml === '') hidden @endif>{!! $bsCsHtml !!}</div>
<style>
    /* --bsc-admin-bar: ارتفاع نوار ادمین سراسری (فقط مدیر واردشده؛ بقیه ۰) — قبلاً ۳۲px بالای این سربرگ زیرش می‌رفت */
    .bsc-cs { position: fixed; top: var(--bsc-admin-bar, 0px); left: 0; right: 0; z-index: 1030; background: var(--bs-body-bg); box-shadow: 0 2px 8px rgba(0,0,0,.08); transform: translateY(calc(-110% - var(--bsc-admin-bar, 0px))); transition: transform .3s ease; }
    .bsc-cs.is-shown { transform: none; }
    body.bsc-cs-on .bsc-main-header, body.bsc-cs-on .bsc-topbar:not(.bsc-bar), body.bsc-cs-on .bsc-bar-bottombar { visibility: hidden; }
</style>
<script>
(function () {
    var el = document.getElementById('bsCustomSticky');
    if (!el) return;
    var mark = document.getElementById('bsCustomStickyMark');
    var last = window.scrollY;
    function update() {
        var y = window.scrollY, up = y < last;
        var past = mark.getBoundingClientRect().top < (parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--bsc-admin-bar')) || 0);
        var show = !el.hidden && past && (el.dataset.smart !== '1' || up);
        el.classList.toggle('is-shown', show);
        el.setAttribute('aria-hidden', show ? 'false' : 'true');
        document.body.classList.toggle('bsc-cs-on', show);
        last = y;
    }
    window.bscCustomStickyUpdate = update;
    window.addEventListener('scroll', update, { passive: true });
    update();
})();
</script>
