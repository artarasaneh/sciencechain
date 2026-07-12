@php
    $socialLinks = collect(json_decode($widget->content ?? '[]', true) ?: [])
        ->filter(fn ($link) => ! empty($link['url'] ?? null))
        ->values();
@endphp
@if($socialLinks->isNotEmpty())
    <div class="site-footer__widget footer-social">
        @if($widget->title)
            <h5 class="footer-contacts__title">{{ $widget->title }}</h5>
        @endif
        <div class="social-links">
            <ul class="social-links__list">
                @foreach($socialLinks as $link)
                    @php
                        $url = $link['url'];
                        $label = $link['label'] ?? (parse_url($url, PHP_URL_HOST) ?: $url);
                    @endphp
                    <li class="social-links__item">
                        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $label }}">
                            <i class="{{ $link['icon'] ?? '' }}"></i>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
