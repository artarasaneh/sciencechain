{{-- «سربرگ ‹ سربرگ (تنظیمات بیشتر)» ‹ «بنر سربرگ» — بنر بالای سایت (داده از App\Support\HeaderExtra) + اسکریپت
     بستن (localStorage). فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-extra.blade.php --}}
@php
    // «بنر سربرگ» (سربرگ ‹ تنظیمات بیشتر): محتوای برگه‌ی انتخابی، وگرنه متن ساده
    $bsBnPage = \App\Support\HeaderExtra::bannerPage();
    $bsBnText = \App\Support\HeaderExtra::bannerText();
    $bsBnIcon = \App\Support\HeaderExtra::bannerIcon();
    $bsBnAlways = \App\Support\HeaderExtra::bannerAlways();
    $bsBnHas = $bsBnPage !== '' || $bsBnText !== '';
@endphp
<div id="bsHdrBanner" class="bs-banner d-flex align-items-center justify-content-center gap-2 px-3 py-2" data-always="{{ $bsBnAlways ? 1 : 0 }}" @if(! $bsBnHas) hidden @endif>
    <i class="bs-banner-icon {{ $bsBnIcon }}" @if($bsBnIcon === '') hidden @endif></i>
    <div class="bs-banner-body flex-grow-1 text-center">@if($bsBnPage !== ''){!! $bsBnPage !!}@else{!! nl2br(e($bsBnText)) !!}@endif</div>
    <button type="button" class="btn-close bs-banner-close" aria-label="بستن" @if($bsBnAlways) hidden @endif></button>
</div>
<script>
(function () {
    var b = document.getElementById('bsHdrBanner'); if (!b || b.hidden || window.self !== window.top) return;
    var key = 'bsBannerClosed:' + (b.querySelector('.bs-banner-body').textContent || '').trim().slice(0, 60);
    if (b.getAttribute('data-always') !== '1') { try { if (localStorage.getItem(key) === '1') b.hidden = true; } catch (e) {} }
    b.querySelector('.bs-banner-close').addEventListener('click', function () { b.hidden = true; try { localStorage.setItem(key, '1'); } catch (e) {} });
})();
</script>
