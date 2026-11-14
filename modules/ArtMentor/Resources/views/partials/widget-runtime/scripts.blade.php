{{-- ═══ runtime سایتِ ویجت‌های «جلوه‌های تعاملی» آرت‌منتور (۲۰۲۶-۱۱-۰۷) ═══
     سکانس اسکرول ([data-pb-seq]) · گالری سه‌بعدی ([data-pb-g3d] + نمایشگر) · کارت‌های پشته‌ای ([data-pb-deck])
     · کره‌ی نقطه‌ای ([data-pb-globe]). از partials/_runtime_scripts.blade.php include می‌شود؛ همه با pbOnScope
     ثبت شده‌اند تا محتوای «رندر با تأخیر»/الگوها هم راه بیفتد. بدون وابستگی خارجی.
     ۲۰۲۶-۱۱-۱۰: خودِ کد در public/js/artmentor/effects.js (استاتیک، کش مرورگر) — قبلاً ~۳۳KB inline در هر صفحه. --}}
<script src="{{ \App\Support\BuilderRuntime::asset('js/artmentor/effects.js') }}"></script>
