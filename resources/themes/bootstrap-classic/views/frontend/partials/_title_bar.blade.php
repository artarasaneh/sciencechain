{{--
    «عنوان و راهنمای مسیر» — نوار عنوان بالای صفحه (تنظیمات «سربرگ ‹ عنوان و راهنمای مسیر»).
    ورودی: $bsTbTitle (متن عنوان)، $bsTbCrumbs (آرایه‌ی [برچسب، آدرس|null]).
    وقتی نوع «پیش‌فرض» باشد نوار رندر نمی‌شود (عنوان/راهنمای مسیر خودِ صفحه دیده می‌شود).
    آینه‌ی JS: پیام title_bar در layouts/app.blade.php.
--}}
@php
    $bsTbType = \App\Models\Setting::get('bootstrap_theme_title_breadcrumb_type', 'default');
    $bsTbLoc = \App\Models\Setting::get('bootstrap_theme_title_breadcrumb_location', 'default');
    $bsTbHideBc = filter_var(\App\Models\Setting::get('bootstrap_theme_title_breadcrumb_hide', false), FILTER_VALIDATE_BOOLEAN);
    $bsTbHomeType = \App\Models\Setting::get('bootstrap_theme_title_breadcrumb_home_type', 'icon');
    $bsTbHomeIcon = trim((string) \App\Models\Setting::get('bootstrap_theme_title_breadcrumb_home_icon', '')) ?: 'fa-solid fa-house';
    $bsTbSepIcon = trim((string) \App\Models\Setting::get('bootstrap_theme_title_breadcrumb_separator_icon', '')) ?: 'fa-solid fa-angle-left';
    $bsTbPt = [
        'enabled' => filter_var(\App\Models\Setting::get('bootstrap_theme_title_breadcrumb_particles_enabled', false), FILTER_VALIDATE_BOOLEAN),
        'color' => (string) \App\Models\Setting::get('bootstrap_theme_title_breadcrumb_particles_color', ''),
        'shape' => (string) \App\Models\Setting::get('bootstrap_theme_title_breadcrumb_particles_shape', 'circle'),
        'sizeMin' => (int) \App\Models\Setting::get('bootstrap_theme_title_breadcrumb_particles_size_min', 2),
        'sizeMax' => (int) \App\Models\Setting::get('bootstrap_theme_title_breadcrumb_particles_size_max', 5),
        'density' => (int) \App\Models\Setting::get('bootstrap_theme_title_breadcrumb_particles_density', 80),
        'speed' => (float) \App\Models\Setting::get('bootstrap_theme_title_breadcrumb_particles_speed', 1),
        'opacity' => (float) \App\Models\Setting::get('bootstrap_theme_title_breadcrumb_particles_opacity', 1),
    ];
    $bsTbLocMap = [
        'default' => [true, true, 'stack'], 'breadcrumb-and-title' => [true, true, 'stack'], 'title-only' => [true, false, 'stack'],
        'breadcrumb-only' => [false, true, 'stack'], 'title-above-content' => [true, false, 'start'],
        'title-right-breadcrumb-left' => [true, true, 'row'], 'breadcrumb-left' => [true, true, 'bcleft'],
        'breadcrumb-title-above-content' => [true, true, 'start'],
    ];
    [$bsTbShowTitle, $bsTbShowBc, $bsTbLayout] = $bsTbLocMap[$bsTbLoc] ?? $bsTbLocMap['default'];
    $bsTbShowBc = $bsTbShowBc && ! $bsTbHideBc;
@endphp
<div id="bsTitleBar" class="bs-tb bs-tb-l-{{ $bsTbLayout }}" data-title="{{ $bsTbTitle }}" data-crumbs='@json($bsTbCrumbs)' @if($bsTbType !== 'title-breadcrumb') hidden @endif>
    <div id="bsTbParticles" class="bs-tb-particles" data-cfg='@json($bsTbPt)' @if(! $bsTbPt['enabled']) hidden @endif></div>
    <div class="container bs-tb-inner">
        <div class="bs-tb-row" @if(! $bsTbShowTitle) hidden @endif><h1 class="bs-tb-title">{{ $bsTbTitle }}</h1></div>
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
