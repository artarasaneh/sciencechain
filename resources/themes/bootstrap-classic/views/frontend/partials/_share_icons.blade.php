{{--
    «عمومی ‹ آیکون‌های اشتراک‌گذاری» — نوار اشتراک‌گذاری (نوشته/محصول/برگه).
    ورودی: $bsShareType (post|product|page)، $bsShareTitle
    آینه‌ی JS در layouts/app.blade.php (پیام share_icons)؛ هر دو باید هم‌زمان تغییر کنند.
--}}
@php
    // طبق قانون ۴.۱۰ RULES.md — منطق در App\Support\ShareIcons (نقشه‌ی فایل‌ها: بالای admin/themes/bootstrap-customizer/share-icons.blade.php)
    $bsShTypes = \App\Support\ShareIcons::types();
    $bsShIcons = \App\Support\ShareIcons::icons();
    $bsShMode = \App\Support\ShareIcons::colorMode();
    $bsShHead = \App\Support\ShareIcons::title();
    $bsShInline = \App\Support\ShareIcons::inlineTitle();
    $bsShMap = \App\Support\ShareIcons::map(url()->current(), (string) ($bsShareTitle ?? ''));
@endphp
{{-- دسترس‌پذیری (۲۰۲۶-۱۱-۱۵): این آیکون‌ها از قبل `title` داشتند (پس axe ردشان نمی‌کرد)، ولی
     `title` نام ضعیفی است و همه‌ی صفحه‌خوان‌ها یکسان نمی‌خوانندش ⇒ `aria-label` صریح کنارش،
     و `aria-hidden` روی خودِ آیکون تا نام دوبار خوانده نشود. منبع نام‌ها: App\Support\ShareIcons --}}
<div id="bsShareSlot" data-share-type="{{ $bsShareType }}" data-share-title="{{ $bsShareTitle ?? '' }}" data-share-url="{{ url()->current() }}">
@if(in_array($bsShareType, $bsShTypes, true) && count($bsShIcons) > 0)
    <div class="bs-share d-flex flex-wrap align-items-center gap-2 my-4 bs-share-mode-{{ $bsShMode }}" id="bsShare">
        @if($bsShHead !== '')<span class="bs-share-title {{ $bsShInline ? 'bs-share-inline-title' : 'w-100 fw-bold' }}">{{ $bsShHead }}</span>@endif
        @foreach($bsShIcons as $k)
            @if(isset($bsShMap[$k]))
                @if(in_array($k, ['print', 'shortlink', 'device'], true))
                    <a href="#" role="button" class="bs-share-icon" title="{{ $bsShMap[$k][3] }}" aria-label="{{ $bsShMap[$k][3] }}" data-share-key="{{ $k }}" style="--bs-share-brand: {{ $bsShMap[$k][2] }}{{ $k === 'device' ? '; display: none' : '' }}"><i class="{{ $bsShMap[$k][0] }}" aria-hidden="true"></i></a>
                @else
                    <a href="{{ $bsShMap[$k][1] }}" target="_blank" rel="noopener" class="bs-share-icon" title="{{ $bsShMap[$k][3] }}" aria-label="{{ $bsShMap[$k][3] }}" data-share-key="{{ $k }}" style="--bs-share-brand: {{ $bsShMap[$k][2] }}"><i class="{{ $bsShMap[$k][0] }}" aria-hidden="true"></i></a>
                @endif
            @endif
        @endforeach
    </div>
@endif
</div>
@once
<script>
// «چاپ» و «کپی لینک» نوار اشتراک‌گذاری (روی آینه‌ی پیش‌نمایش زنده هم کار می‌کند، چون با data-share-key پیدا می‌شوند)
document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('.bs-share-icon[data-share-key="print"], .bs-share-icon[data-share-key="shortlink"], .bs-share-icon[data-share-key="device"]');
    if (!a) return;
    e.preventDefault();
    if (a.dataset.shareKey === 'print') { window.print(); return; }
    var slot = a.closest('#bsShareSlot'), url = (slot && slot.dataset.shareUrl) || window.location.href;
    if (a.dataset.shareKey === 'device') {
        if (navigator.share) navigator.share({ title: (slot && slot.dataset.shareTitle) || document.title, url: url }).catch(function () {});
        return;
    }
    var fallback = function () { window.prompt('لینک این صفحه را کپی کنید:', url); };
    if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(url).catch(fallback); } else { fallback(); }
});
// «اشتراک با گوشی» فقط وقتی مرورگر پنجره‌ی اشتراک دستگاه را دارد (موبایل، بعضی دسکتاپ‌ها؛ فقط روی https)
window.bsShareShowDevice = function () {
    if (navigator.share) document.querySelectorAll('.bs-share-icon[data-share-key="device"]').forEach(function (a) { a.style.display = ''; });
};
window.bsShareShowDevice();
</script>
@endonce
