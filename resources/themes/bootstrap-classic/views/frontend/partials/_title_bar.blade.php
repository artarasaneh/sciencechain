{{--
    «عنوان و راهنمای مسیر» — نوار عنوان بالای صفحه (تنظیمات «سربرگ ‹ عنوان و راهنمای مسیر»).
    ورودی: $bsTbTitle (متن عنوان)، $bsTbCrumbs (آرایه‌ی [برچسب، آدرس|null]).
    وقتی نوع «پیش‌فرض» باشد نوار رندر نمی‌شود (عنوان/راهنمای مسیر خودِ صفحه دیده می‌شود).
    آینه‌ی JS: frontend/partials/_header_title_breadcrumb_preview.blade.php — هر دو باید هم‌زمان تغییر کنند.
    مقادیر: App\Support\TitleBreadcrumb (طبق قانون ۴.۱۰ RULES.md). فهرست همه‌ی فایل‌های این بخش: بالای
    resources/views/admin/themes/bootstrap-customizer/header-title-breadcrumb.blade.php
--}}
@php
    $bsTbType = \App\Support\TitleBreadcrumb::type();
    $bsTbLoc = \App\Support\TitleBreadcrumb::location();
    $bsTbHideBc = \App\Support\TitleBreadcrumb::hideBreadcrumb();
    $bsTbHomeType = \App\Support\TitleBreadcrumb::homeType();
    $bsTbHomeIcon = \App\Support\TitleBreadcrumb::homeIcon();
    $bsTbSepIcon = \App\Support\TitleBreadcrumb::separatorIcon();
    $bsTbPt = \App\Support\TitleBreadcrumb::particles();
    [$bsTbShowTitle, $bsTbShowBc, $bsTbLayout] = \App\Support\TitleBreadcrumb::locationLayout($bsTbLoc);
    $bsTbShowBc = $bsTbShowBc && ! $bsTbHideBc;
    // «نوع عنوان» دلخواه (تصویر/کد کوتاه/محتوای برگه) جای نوار؛ «سربرگ بعد از عنوان» ⇒ نوار با @push بالای سربرگ (۲۰۲۶-۱۰-۱۶)
    $bsTbCustom = \App\Support\TitleBreadcrumb::customHtml();
    $bsTbOn = $bsTbType === 'title-breadcrumb' || $bsTbCustom !== '';
    $bsTbTop = \App\Support\TitleBreadcrumb::headerAfterTitle();
    // سئو فاز ۲ (۲۰۲۶-۱۱-۰۹): همین راهنمای مسیر ⇒ JSON-LD BreadcrumbList (حتی وقتی نوار پنهان است) — App\Support\SeoSchema
    \App\Support\SeoSchema::breadcrumb($bsTbCrumbs);
@endphp
{{-- جای اصلی نوار (پیش‌نمایش زنده با تغییر «موقعیت سربرگ» نوار رو بین این‌جا و بالای سربرگ جابه‌جا می‌کنه) --}}
<span id="bsTitleBarHome" hidden></span>
@if($bsTbTop) @push('bsTitleBarTop') @endif
<div id="bsTitleBar" class="bs-tb bs-tb-l-{{ $bsTbLayout }}{{ $bsTbCustom !== '' ? ' is-custom' : '' }}" data-title="{{ $bsTbTitle }}" data-crumbs='@json($bsTbCrumbs)' @if(! $bsTbOn) hidden @endif>
    <div class="bs-tb-custom-body">{!! $bsTbCustom !!}</div>
    <div id="bsTbParticles" class="bs-tb-particles" data-cfg='@json($bsTbPt)' @if(! $bsTbPt['enabled']) hidden @endif></div>
    <div class="container bs-tb-inner">
        <div class="bs-tb-row" @if(! $bsTbShowTitle) hidden @endif><{{ $bsTbH1Tag = \App\Support\TitleBreadcrumb::barHoldsH1() ? 'h1' : 'div' }} class="bs-tb-title">{{ $bsTbTitle }}</{{ $bsTbH1Tag }}></div>
        <div class="bs-tb-br" @if(! $bsTbShowBc) hidden @endif>
            <div class="bs-tb-br-row">
                <nav class="bs-tb-path" aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        @foreach($bsTbCrumbs as $bsTbI => $bsTbC)
                            <li class="breadcrumb-item">
                                @if($bsTbI === 0 && $bsTbHomeType === 'icon')<a href="{{ $bsTbC[1] ?? '#' }}" class="text-decoration-none"><i class="{{ $bsTbHomeIcon }}"></i></a>
                                @elseif(! empty($bsTbC[1]))<a href="{{ $bsTbC[1] }}" class="text-decoration-none">{{ $bsTbC[0] }}</a>
                                @else<span>{{ $bsTbC[0] }}</span>@endif
                            </li>
                            @if(! $loop->last)<li class="bs-tb-sep" aria-hidden="true"><i class="{{ $bsTbSepIcon }}"></i></li>@endif
                        @endforeach
                    </ol>
                </nav>
            </div>
        </div>
    </div>
    <div id="bsTbDividerSlot" class="bs-tb-divider">{!! bs_divider_html('title_breadcrumb_divider', 'bsTitleDivider') !!}</div>
</div>
@if($bsTbTop) @endpush @endif
