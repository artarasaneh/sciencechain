{{-- «سربرگ ‹ سربرگ (نوار بالا)» — نوار بالای سایت (سه ناحیه‌ی چپ/وسط/راست، داده از App\Support\HeaderTopbar).
     فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-topbar.blade.php
     $bsLogoUrl/$bsLogoAltUrl از بلوک php بالای components/theme/header.blade.php (App\Support\HeaderLogo).
     ⚠️ تورفتگی خطوط عمداً همون تورفتگی قبلی داخل header.blade.php است تا HTML بایت‌به‌بایت یکسان بمونه. --}}
@php($bsTopbarZones = \App\Support\HeaderTopbar::zones())
<div class="bsc-topbar">
    <div class="bsc-topbar-zone bsc-topbar-left">
        @foreach($bsTopbarZones['left'] as $bsTbItem)
            {!! bs_render_topbar_element($bsTbItem, $bsLogoUrl, $bsLogoAltUrl, bs_site_title()) !!}
        @endforeach
    </div>
    <div class="bsc-topbar-zone bsc-topbar-center">
        @foreach($bsTopbarZones['center'] as $bsTbItem)
            {!! bs_render_topbar_element($bsTbItem, $bsLogoUrl, $bsLogoAltUrl, bs_site_title()) !!}
        @endforeach
    </div>
    <div class="bsc-topbar-zone bsc-topbar-right">
        @foreach($bsTopbarZones['right'] as $bsTbItem)
            {!! bs_render_topbar_element($bsTbItem, $bsLogoUrl, $bsLogoAltUrl, bs_site_title()) !!}
        @endforeach
    </div>
</div>
