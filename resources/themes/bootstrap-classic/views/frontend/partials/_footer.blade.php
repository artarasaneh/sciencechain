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

@if($hasBuilderFooter)
    @include('artmentor::partials._render_functions')
    @php
        $fbContainers = $footerBuilderPage->config['containers'];
        $fbRespCss    = pbBuildResponsiveCss($fbContainers);
        $fbCustomCss  = pbBuildCustomCss($fbContainers);
    @endphp
    <style>
        {!! $fbRespCss !!}
        {!! $fbCustomCss !!}
    </style>
    <footer class="site-footer">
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
    <footer class="site-footer text-light pt-5 pt-md-5">
        <div class="container">
            <div class="row gy-4">
                @php
                    $bsFooterColumns = app(\App\Services\WidgetManager::class)->getFooterColumns();
                @endphp
                @forelse($bsFooterColumns as $column)
                    <div class="col-12 col-md-6 col-lg-3">
                        @foreach($column['widgets'] as $widget)
                            @includeIf('widgets.types.' . $widget->type, ['widget' => $widget])
                        @endforeach
                    </div>
                @empty
                    <div class="col-12 text-center text-white-50">
                        محتوای فوتر از /admin/widgets قابل تنظیم است.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="border-top border-secondary-subtle mt-4">
            <div class="container py-3 d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 small text-white-50">
                <div>&copy; کپی‌رایت {{ date('Y') }} — کلیه حقوق این وب‌سایت برای {{ config('app.name') }} محفوظ است.</div>
                <div>طراحی و توسعه توسط <a href="https://artarasaneh.ir" target="_blank" rel="noopener" class="text-white-50">آرتا رسانه</a></div>
            </div>
        </div>
    </footer>
@endif
