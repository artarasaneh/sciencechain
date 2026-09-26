@php
    $recentPosts = \App\Models\Post::published()->latest()->take(5)->get();

    $pbcClasses = ['site-footer__widget'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp

<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}">
    <h5 class="footer-contacts__title pbc-widget-title" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</h5>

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
