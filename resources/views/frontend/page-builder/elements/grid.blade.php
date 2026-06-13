@php
    $content  = $element->content  ?? [];
    $settings = $element->settings ?? [];
    $columns  = intval($content['columns'] ?? 2);
    $children = $content['children'] ?? [];
    $gap      = $settings['gap'] ?? '16px';
    $style    = "display: grid; grid-template-columns: repeat({$columns}, 1fr); gap: {$gap};";
@endphp
<div class="pb-grid mb-4" style="{{ $style }}">
    @for ($i = 0; $i < $columns; $i++)
        <div class="pb-grid-col">
            @foreach ($children[$i] ?? [] as $child)
                @if (in_array($child['type'] ?? '', ['text', 'image', 'button']))
                    @php
                        $childEl = (object) [
                            'type'     => $child['type'],
                            'content'  => (array) ($child['content']  ?? []),
                            'settings' => (array) ($child['settings'] ?? []),
                        ];
                    @endphp
                    @include('frontend.page-builder.elements.' . $child['type'], ['element' => $childEl])
                @endif
            @endforeach
        </div>
    @endfor
</div>
