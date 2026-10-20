{{-- «پاورقی ‹ پاورقی (تنظیمات بیشتر)»: پاورقی ثابت (بازگشت به بالا + تماس سریع با لینک مستقیم).
     منطق محاسبه‌ای: App\Support\FooterExtra. جعبه‌ی تماس سریع: App\Support\QuickContactBox
     (+ frontend/partials/_quick_contact_assets.blade.php، مشترک/دست‌نخورده).
     فهرست همه‌ی فایل‌های این بخش: بالای admin/themes/bootstrap-customizer/footer-extra.blade.php --}}
@php
    $bsFxOn = \App\Support\FooterExtra::enabled();
    $bsFxTopIcon = \App\Support\FooterExtra::topIcon();
    $bsFxLink = \App\Support\FooterExtra::link();
    $bsFxContactIcon = \App\Support\FooterExtra::contactIcon();
    // «تماس سریع»: جعبه‌ی برگه‌ی انتخاب‌شده (اولویت با جعبه، وگرنه لینک مستقیم)
    $bsFxQc = \App\Support\QuickContactBox::render();
@endphp
<div class="bs-fx" id="bsFooterExtra" @if(! $bsFxOn) hidden @endif>
    {{-- 🐛 aria-label: دکمه فقط آیکون داشت ⇒ بدون نام دسترس‌پذیر؛ target فقط برای آدرس وب (FooterExtra::opensNewTab) --}}
    <a href="{{ $bsFxLink !== '' ? $bsFxLink : '#' }}" class="bs-fx-contact" id="bsFxContact" aria-label="تماس"@if(\App\Support\FooterExtra::opensNewTab($bsFxLink)) target="_blank" rel="noopener"@endif aria-controls="bsFxQc" aria-expanded="false" @if($bsFxLink === '' && $bsFxQc === '') hidden @endif><i class="{{ $bsFxContactIcon }} bs-fx-contact-icon"></i></a>
    {{-- 🐛 رفع‌شده ۲۰۲۶-۱۰-۱۹ («چک نهایی»): دکمه فقط آیکون داشت، مثل دکمه‌ی تماس بالا aria-label نداشت. --}}
    <button type="button" class="bs-fx-backtotop" id="bsFxTop" title="بازگشت به بالا" aria-label="بازگشت به بالا" onclick="window.scrollTo({top:0,behavior:'smooth'})"><i class="{{ $bsFxTopIcon }}"></i></button>
    {!! $bsFxQc !!}
</div>
<script>
    // «بازگشت به بالا» فقط بعد از ۳۰۰px اسکرول (CSS: .bs-fx-scrolled در layouts/app.blade.php)
    (function () {
        var fx = document.getElementById('bsFooterExtra'), queued = false;
        function sync() { queued = false; fx.classList.toggle('bs-fx-scrolled', window.scrollY > 300); }
        window.addEventListener('scroll', function () { if (!queued) { queued = true; requestAnimationFrame(sync); } }, { passive: true });
        sync();
    })();
</script>
