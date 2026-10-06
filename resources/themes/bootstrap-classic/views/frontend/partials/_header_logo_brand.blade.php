{{-- «سربرگ ‹ لوگو» — لوگوی navbar-brand هدر (رندر واقعی سایت). فهرست همه‌ی
     فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-logo.blade.php
     ⚠️ تورفتگی خطوط عمداً همون تورفتگی قبلی داخل header.blade.php است تا
     خروجی HTML بایت‌به‌بایت یکسان بمونه. .bsc-brand (به‌جای fw-bold/fs-4 با
     !important) در <style> اصلی layouts/app.blade.php تعریف شده. --}}
<a class="navbar-brand bsc-brand" href="{{ url('/') }}">
                @if($bsLogoUrl)
                    <img src="{{ $bsLogoUrl }}" alt="{{ bs_site_title() }}" style="max-height:44px;">
                @else
                    {{ bs_site_title() }}
                @endif
            </a>
