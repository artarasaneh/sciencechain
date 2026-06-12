<div class="site-footer__widget footer-links">
    <h5 class="footer-links__title">{{ $widget->title }}</h5>
    <ul class="footer-links__list">
        @foreach($widget->items as $item)
            <li class="footer-links__item">
                <a href="{{ $item->url ?? '#' }}"
                   class="footer-links__link"
                   @if($item->target === '_blank') target="_blank" rel="noopener noreferrer" @endif>
                    {{ $item->title }}
                </a>
            </li>
        @endforeach
    </ul>
</div>
