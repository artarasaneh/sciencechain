@php
    $recentPosts = \App\Models\Post::published()->latest()->take(5)->get();
@endphp

<div class="site-footer__widget">
    <h5 class="footer-contacts__title">{{ $widget->title }}</h5>

    @if($recentPosts->isNotEmpty())
        <ul class="footer-links__list">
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
