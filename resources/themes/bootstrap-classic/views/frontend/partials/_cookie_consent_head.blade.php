{{-- «عمومی ‹ پیغام کوکی» — Google Analytics (ID از /admin/settings ‹ سئو، تا قبل از این هیچ‌جا رندر نمی‌شد)، مسدود
     در دسته‌ی «تحلیلی» تا رضایت بازدیدکننده (موتور: _cookie_consent.blade.php). نقشه‌ی فایل‌ها: بالای
     resources/views/admin/themes/bootstrap-customizer/cookie-notice.blade.php --}}
@php $bsGaId = trim((string) \App\Models\Setting::get('google_analytics_id', '')); @endphp
@if(preg_match('/^[A-Za-z0-9-]{4,40}$/', $bsGaId))
    <script type="text/plain" data-cookie-category="analytics" data-src="https://www.googletagmanager.com/gtag/js?id={{ $bsGaId }}"></script>
    <script type="text/plain" data-cookie-category="analytics">window.dataLayer = window.dataLayer || []; function gtag(){dataLayer.push(arguments);} gtag('js', new Date()); gtag('config', @json($bsGaId));</script>
@endif
