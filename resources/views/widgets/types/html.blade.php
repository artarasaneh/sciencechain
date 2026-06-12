<div class="site-footer__widget">
    <h5 class="footer-contacts__title">{{ $widget->title }}</h5>
    @if($widget->content)
        {!! $widget->content !!}
    @endif
</div>
