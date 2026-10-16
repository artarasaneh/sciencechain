@php
    // content-JSON (فقط count، از پنل کاستومایزر «نوشته‌های تازه»)؛ ابزارک‌های قدیمی
    // که content ندارن/JSON نیستن عیناً همون ۵ نوشته‌ی قبلی رو نشون می‌دن (بدون تغییر رفتار).
    $rp = json_decode($widget->content ?? '{}', true);
    $rpCount = (int) (is_array($rp) ? ($rp['count'] ?? 5) : 5);
    if ($rpCount < 1 || $rpCount > 50) $rpCount = 5;
    $recentPosts = \App\Models\Post::published()->latest()->take($rpCount)->get();

    $pbcClasses = ['site-footer__widget'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp

<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($recentPosts->isNotEmpty())
        <ul class="footer-links__list" data-widget-content>
            @foreach($recentPosts as $post)
                <li class="footer-links__item">
                    <a href="{{ route('blog.show', $post->slug) }}" class="footer-links__link">
                        {{ Str::limit($post->title, 45) }}
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
