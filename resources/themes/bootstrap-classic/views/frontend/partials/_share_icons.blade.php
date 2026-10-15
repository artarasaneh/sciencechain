{{--
    «عمومی ‹ آیکون‌های اشتراک‌گذاری» — نوار اشتراک‌گذاری (نوشته/محصول/برگه).
    ورودی: $bsShareType (post|product|page)، $bsShareTitle
    آینه‌ی JS در layouts/app.blade.php (پیام share_icons)؛ هر دو باید هم‌زمان تغییر کنند.
--}}
@php
    $bsShTypes = json_decode((string) \App\Models\Setting::get('bootstrap_theme_share_post_types', ''), true);
    $bsShTypes = is_array($bsShTypes) ? $bsShTypes : ['post', 'product', 'portfolio'];
    $bsShIcons = json_decode((string) \App\Models\Setting::get('bootstrap_theme_share_icons_enabled', ''), true);
    $bsShIcons = is_array($bsShIcons) ? $bsShIcons : ['facebook', 'pinterest', 'delicious', 'whatsapp', 'email'];
    $bsShMode = \App\Models\Setting::get('bootstrap_theme_share_color_mode', 'primary-bg');
    $bsShHead = trim((string) \App\Models\Setting::get('bootstrap_theme_share_title', ''));
    $bsShInline = filter_var(\App\Models\Setting::get('bootstrap_theme_share_inline_title_enabled', false), FILTER_VALIDATE_BOOLEAN);
    $bsShUrl = urlencode(url()->current());
    $bsShTt = urlencode((string) ($bsShareTitle ?? ''));
    $bsShMap = [
        'facebook' => ['fa-brands fa-facebook-f', 'https://www.facebook.com/sharer/sharer.php?u=' . $bsShUrl, '#1877f2', 'فیسبوک'],
        'pinterest' => ['fa-brands fa-pinterest-p', 'https://pinterest.com/pin/create/button/?url=' . $bsShUrl . '&description=' . $bsShTt, '#e60023', 'پینترست'],
        'delicious' => ['fa-solid fa-bookmark', 'https://del.icio.us/save?url=' . $bsShUrl . '&title=' . $bsShTt, '#3399ff', 'دلیشس'],
        'whatsapp' => ['fa-brands fa-whatsapp', 'https://wa.me/?text=' . $bsShTt . '%20' . $bsShUrl, '#25d366', 'واتساپ'],
        'telegram' => ['fa-brands fa-telegram', 'https://t.me/share/url?url=' . $bsShUrl . '&text=' . $bsShTt, '#26a5e4', 'تلگرام'],
        'instagram' => ['fa-brands fa-instagram', 'https://www.instagram.com/', '#e4405f', 'اینستاگرام'],
        'tiktok' => ['fa-brands fa-tiktok', 'https://www.tiktok.com/', '#010101', 'تیک‌تاک'],
        'twitter' => ['fa-brands fa-x-twitter', 'https://twitter.com/intent/tweet?url=' . $bsShUrl . '&text=' . $bsShTt, '#000000', 'توییتر'],
        'reddit' => ['fa-brands fa-reddit-alien', 'https://www.reddit.com/submit?url=' . $bsShUrl . '&title=' . $bsShTt, '#ff4500', 'ردیت'],
        'linkedin' => ['fa-brands fa-linkedin-in', 'https://www.linkedin.com/sharing/share-offsite/?url=' . $bsShUrl, '#0a66c2', 'لینکدین'],
        'aparat' => ['fa-solid fa-play', 'https://www.aparat.com/', '#ed145b', 'آپارات'],
        'youtube' => ['fa-brands fa-youtube', 'https://www.youtube.com/', '#ff0000', 'یوتیوب'],
        'email' => ['fa-regular fa-envelope', 'mailto:?subject=' . $bsShTt . '&body=' . $bsShUrl, '#6c757d', 'ایمیل'],
        // «چاپ»/«کپی لینک» با اسکریپت پایین (نه لینک): قبلاً `javascript:window.print()` و `#`
        // با target=_blank بودند ⇒ به‌جای چاپ/کپی یک زبانه‌ی تازه باز می‌شد (🐛 audit «عمومی» ۲۰۲۶-۱۰-۱۵)
        'print' => ['fa-solid fa-print', '#', '#6c757d', 'چاپ'],
        'shortlink' => ['fa-solid fa-link', '#', '#6c757d', 'کپی لینک'],
    ];
@endphp
<div id="bsShareSlot" data-share-type="{{ $bsShareType }}" data-share-title="{{ $bsShareTitle ?? '' }}" data-share-url="{{ url()->current() }}">
@if(in_array($bsShareType, $bsShTypes, true) && count($bsShIcons) > 0)
    <div class="bs-share d-flex flex-wrap align-items-center gap-2 my-4 bs-share-mode-{{ $bsShMode }}" id="bsShare">
        @if($bsShHead !== '')<span class="bs-share-title {{ $bsShInline ? 'bs-share-inline-title' : 'w-100 fw-bold' }}">{{ $bsShHead }}</span>@endif
        @foreach($bsShIcons as $k)
            @if(isset($bsShMap[$k]))
                @if(in_array($k, ['print', 'shortlink'], true))
                    <a href="#" role="button" class="bs-share-icon" title="{{ $bsShMap[$k][3] }}" data-share-key="{{ $k }}" style="--bs-share-brand: {{ $bsShMap[$k][2] }}"><i class="{{ $bsShMap[$k][0] }}"></i></a>
                @else
                    <a href="{{ $bsShMap[$k][1] }}" target="_blank" rel="noopener" class="bs-share-icon" title="{{ $bsShMap[$k][3] }}" data-share-key="{{ $k }}" style="--bs-share-brand: {{ $bsShMap[$k][2] }}"><i class="{{ $bsShMap[$k][0] }}"></i></a>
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
    var a = e.target.closest && e.target.closest('.bs-share-icon[data-share-key="print"], .bs-share-icon[data-share-key="shortlink"]');
    if (!a) return;
    e.preventDefault();
    if (a.dataset.shareKey === 'print') { window.print(); return; }
    var slot = a.closest('#bsShareSlot'), url = (slot && slot.dataset.shareUrl) || window.location.href;
    var fallback = function () { window.prompt('لینک این صفحه را کپی کنید:', url); };
    if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(url).catch(fallback); } else { fallback(); }
});
</script>
@endonce
