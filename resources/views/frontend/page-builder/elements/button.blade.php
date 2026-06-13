@php
    $content  = $element->content  ?? [];
    $settings = $element->settings ?? [];
    $target   = in_array($content['target'] ?? '_self', ['_self','_blank']) ? ($content['target'] ?? '_self') : '_self';
    $style    = implode('; ', array_filter([
        isset($settings['backgroundColor']) ? "background-color: {$settings['backgroundColor']}" : '',
        isset($settings['color'])           ? "color: {$settings['color']}"                      : '',
        isset($settings['padding'])         ? "padding: {$settings['padding']}"                  : '',
        isset($settings['borderRadius'])    ? "border-radius: {$settings['borderRadius']}"       : '',
        isset($settings['fontSize'])        ? "font-size: {$settings['fontSize']}"               : '',
        'display: inline-block',
        'text-decoration: none',
        'font-weight: 600',
    ]));
@endphp
<div class="pb-button mb-4">
    <a href="{{ $content['url'] ?? '#' }}" target="{{ $target }}" style="{{ $style }}">
        {{ $content['label'] ?? 'دکمه' }}
    </a>
</div>
