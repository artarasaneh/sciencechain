@php
    $content  = $element->content  ?? [];
    $settings = $element->settings ?? [];
    $style    = implode('; ', array_filter([
        isset($settings['width'])        ? "width: {$settings['width']}"              : '',
        isset($settings['height'])       ? "height: {$settings['height']}"            : '',
        isset($settings['borderRadius']) ? "border-radius: {$settings['borderRadius']}" : '',
        isset($settings['objectFit'])    ? "object-fit: {$settings['objectFit']}"     : '',
    ]));
@endphp
@if (!empty($content['src']))
<figure class="pb-image mb-4">
    <img src="{{ $content['src'] }}" alt="{{ $content['alt'] ?? '' }}" style="{{ $style }}" class="block max-w-full">
    @if (!empty($content['caption']))
        <figcaption class="text-sm text-center text-gray-500 mt-1">{{ $content['caption'] }}</figcaption>
    @endif
</figure>
@endif
