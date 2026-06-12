@foreach($widgets as $widget)
    @includeIf('widgets.types.' . $widget->type, ['widget' => $widget])
@endforeach
