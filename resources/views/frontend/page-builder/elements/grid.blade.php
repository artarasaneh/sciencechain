@php
    $content  = $element->content  ?? [];
    $settings = $element->settings ?? [];
    $columns  = intval($content['columns'] ?? 2);
    $gap      = $settings['gap'] ?? '16px';
    $style    = "display: grid; grid-template-columns: repeat({$columns}, 1fr); gap: {$gap};";
@endphp
<div class="pb-grid mb-4" style="{{ $style }}">
    @for ($i = 0; $i < $columns; $i++)
        <div class="pb-grid-col"></div>
    @endfor
</div>
