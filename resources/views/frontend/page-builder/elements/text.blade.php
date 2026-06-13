@php
    $content  = $element->content  ?? [];
    $settings = $element->settings ?? [];
    $tag      = in_array($content['tag'] ?? 'p', ['p','h1','h2','h3']) ? ($content['tag'] ?? 'p') : 'p';
    $style    = implode('; ', array_filter([
        isset($settings['fontSize'])   ? "font-size: {$settings['fontSize']}"     : '',
        isset($settings['color'])      ? "color: {$settings['color']}"            : '',
        isset($settings['textAlign'])  ? "text-align: {$settings['textAlign']}"   : '',
        isset($settings['fontWeight']) ? "font-weight: {$settings['fontWeight']}" : '',
        isset($settings['lineHeight']) ? "line-height: {$settings['lineHeight']}" : '',
    ]));
@endphp
<{{ $tag }} style="{{ $style }}" class="pb-text mb-4">{!! $content['html'] ?? '' !!}</{{ $tag }}>
