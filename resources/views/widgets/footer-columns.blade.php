<div class="site-footer__widgets-grid" style="--footer-cols: {{ $columns->count() }};">
    @foreach($columns as $column)
        <div class="site-footer__widgets-grid-col">
            @foreach($column['widgets'] as $widget)
                @includeIf('widgets.types.' . $widget->type, ['widget' => $widget])
            @endforeach
        </div>
    @endforeach
</div>
