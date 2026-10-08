@php
/**
 * اگر صفحه __footer__ در ArtMentor ساخته شده، همان را رندر کن (یک ویژگی
 * سراسری سایت، مستقل از قالب فعال) — وگرنه فوتر پیش‌فرض این قالب.
 */
try {
    $footerBuilderPage = \App\Models\Page::where('slug', '__footer__')->first();
    $hasBuilderFooter  = !empty($footerBuilderPage?->config['containers']) && module_active('art-mentor');
} catch (\Throwable $e) {
    $hasBuilderFooter  = false;
    $footerBuilderPage = null;
}
@endphp

@php
    // «پاورقی ‹ پاورقی (الگوی دلخواه)» — فهرست همه‌ی فایل‌های این بخش: بالای
    // resources/views/admin/themes/bootstrap-customizer/footer-pattern.blade.php
    $bsFpDesk = bs_pattern_html('footer_pattern_select');
    $bsFpMob = bs_pattern_html('footer_pattern_tablet_mobile');
@endphp
<div id="bsFtrPatDesk" class="d-none d-lg-block">{!! $bsFpDesk !!}</div>
<div id="bsFtrPatMob" class="d-lg-none">{!! $bsFpMob !!}</div>
<div id="bsFtrDefault" class="bs-pat-default {{ bs_pattern_classes($bsFpDesk !== '', $bsFpMob !== '') }}">
<div id="bsFooterDividerSlot">{!! bs_divider_html('footer_divider') !!}</div>
{!! \App\Support\FooterBars::render('footer_top', 'foottop') !!}
@if($hasBuilderFooter)
    @include('artmentor::partials._render_functions')
    @php
        $fbContainers = $footerBuilderPage->config['containers'];
        $fbRespCss    = pbBuildResponsiveCss($fbContainers);
        $fbCustomCss  = pbBuildCustomCss($fbContainers);
    @endphp
    {!! \App\Support\BuilderRuntime::open() !!}{{-- runtime تعاملی ویجت‌ها (app/Support/BuilderRuntime.php) --}}
    <style>
        {!! $fbRespCss !!}
        {!! $fbCustomCss !!}
    </style>
    <footer class="site-footer" data-pb-page="{{ $footerBuilderPage->id }}">
        @foreach($fbContainers as $container)
            {!! renderContainer($container) !!}
        @endforeach
    </footer>
@else
    {{--
        فوتر پیش‌فرض قالب بوت‌استرپ — محتوای ستون‌ها از همان سیستم Widget
        Manager موجود پروژه می‌آید (مدیریت از /admin/widgets)، فقط با
        مارک‌آپ Bootstrap بازطراحی شده.
    --}}
    <footer class="site-footer {{ bs_is_light_color((string) \App\Models\Setting::get('bootstrap_theme_footer_bg_color', '#212529')) ? 'bs-footer-light' : '' }} pt-5 pt-md-5 position-relative" style="overflow:hidden">
        @php
                $bsPtOn = filter_var(\App\Models\Setting::get('bootstrap_theme_footer_widgets_particles_enabled', false), FILTER_VALIDATE_BOOLEAN);
                $bsPtCfg = [
                    'color' => (string) \App\Models\Setting::get('bootstrap_theme_footer_widgets_particles_color', ''),
                    'shape' => (string) \App\Models\Setting::get('bootstrap_theme_footer_widgets_particles_shape', 'circle'),
                    'sizeMin' => (int) \App\Models\Setting::get('bootstrap_theme_footer_widgets_particles_size_min', 2),
                    'sizeMax' => (int) \App\Models\Setting::get('bootstrap_theme_footer_widgets_particles_size_max', 5),
                    'density' => (int) \App\Models\Setting::get('bootstrap_theme_footer_widgets_particles_density', 80),
                    'speed' => (float) \App\Models\Setting::get('bootstrap_theme_footer_widgets_particles_speed', 1),
                    'opacity' => (float) \App\Models\Setting::get('bootstrap_theme_footer_widgets_particles_opacity', 1),
                ];
            @endphp
        <div id="bsFwParticles" class="bs-fw-particles" data-cfg='@json($bsPtCfg)' @if(! $bsPtOn) hidden @endif></div>
        <div class="container bs-fw-container position-relative">
            @php
                $bsFooterColumns = app(\App\Services\WidgetManager::class)->getFooterColumns();
                // «پاورقی ‹ ابزارک‌ها ‹ ستون‌ها»: عرض درصدی هر ستون در دسکتاپ (خالی = چهار ستون مساوی قبلی)
                $bsFwWidths = bs_footer_column_widths((string) \App\Models\Setting::get('bootstrap_theme_footer_widgets_columns', ''));
                $bsFwCss = '';
                foreach ($bsFwWidths as $bsFwI => $bsFwW) {
                    $bsFwCss .= '#bsFooterRow>[data-fw-col="' . $bsFwI . '"]{flex:0 0 auto;width:' . round($bsFwW, 3) . '%}';
                }
            @endphp
            <style id="bsFooterColsCss">@if($bsFwCss !== '')@media (min-width:992px){ {!! $bsFwCss !!} }@endif</style>
            <div class="row gy-4 bs-fw-inner-row" id="bsFooterRow">
                @forelse($bsFooterColumns as $column)
                    <div class="col-12 col-md-6 col-lg-3 bs-fw-col" data-fw-col="{{ $loop->index }}">{!! \App\Support\FooterWidgets::open() !!}
                        {{-- «سرعت و عملکرد ‹ Cache Widgets» (App\Support\WidgetCache) --}}
                        {!! \App\Support\WidgetCache::render('footer-col:' . $column['zone']->name, $column['widgets'], fn () => view('widgets.list', ['widgets' => $column['widgets']])->render()) !!}
                    {!! \App\Support\FooterWidgets::close() !!}</div>
                @empty
                    <div class="col-12 text-center bs-fmuted">
                        محتوای فوتر از /admin/widgets قابل تنظیم است.
                    </div>
                @endforelse
            </div>
            {{-- «سرعت و عملکرد ‹ ابزارک های پاورقی»: ساخت محتوای template ستون‌ها --}}
            @if($bsFooterColumns->isNotEmpty() && \App\Support\FooterWidgets::delayEnabled())
                @include('frontend.partials._footer_widgets_assets')
            @endif
        </div>

        <div class="border-top border-secondary-subtle mt-4">
            <div class="container py-3 d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 small bs-fmuted">
                <div>&copy; کپی‌رایت {{ date('Y') }} — کلیه حقوق این وب‌سایت برای {{ config('app.name') }} محفوظ است.</div>
                <div>طراحی و توسعه توسط <a href="https://artarasaneh.ir" target="_blank" rel="noopener">آرتا رسانه</a></div>
            </div>
        </div>
    </footer>
@endif
{!! \App\Support\FooterBars::render('footer_bottom', 'footbtm') !!}
</div>

{{-- «پاورقی ‹ تنظیمات بیشتر»: پاورقی ثابت (بازگشت به بالا + تماس سریع با لینک مستقیم) --}}
@php
    $bsFxOn = filter_var(\App\Models\Setting::get('bootstrap_theme_footer_extra_enabled', false), FILTER_VALIDATE_BOOLEAN);
    $bsFxTopIcon = trim((string) \App\Models\Setting::get('bootstrap_theme_footer_extra_back_to_top_icon', '')) ?: 'fa-solid fa-chevron-up';
    $bsFxLink = trim((string) \App\Models\Setting::get('bootstrap_theme_footer_extra_direct_link', ''));
    $bsFxContactIcon = trim((string) \App\Models\Setting::get('bootstrap_theme_footer_extra_contact_icon', '')) ?: 'fa-brands fa-whatsapp';
    // «تماس سریع»: جعبه‌ی برگه‌ی انتخاب‌شده (اولویت با جعبه، وگرنه لینک مستقیم)
    $bsFxQc = \App\Support\QuickContactBox::render();
@endphp
<div class="bs-fx" id="bsFooterExtra" @if(! $bsFxOn) hidden @endif>
    <a href="{{ $bsFxLink !== '' ? $bsFxLink : '#' }}" class="bs-fx-contact" id="bsFxContact" target="_blank" rel="noopener" aria-controls="bsFxQc" aria-expanded="false" @if($bsFxLink === '' && $bsFxQc === '') hidden @endif><i class="{{ $bsFxContactIcon }} bs-fx-contact-icon"></i></a>
    <button type="button" class="bs-fx-backtotop" id="bsFxTop" title="بازگشت به بالا" onclick="window.scrollTo({top:0,behavior:'smooth'})"><i class="{{ $bsFxTopIcon }}"></i></button>
    {!! $bsFxQc !!}
</div>
