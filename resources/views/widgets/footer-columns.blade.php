<div class="site-footer__widgets-grid" style="--footer-cols: {{ $columns->count() }};">
    @foreach($columns as $column)
        <div class="site-footer__widgets-grid-col">
            {{-- همون حلقه‌ی widgets.zone تا ۴ سوییچ مشترک و «کانتینر» روی سایت هم اعمال بشن --}}
            @include('widgets.zone', ['widgets' => $column['widgets'], 'pbcTitleTag' => \App\Support\SeoLabels::widgetTitleTag('footer')])
        </div>
    @endforeach
</div>
