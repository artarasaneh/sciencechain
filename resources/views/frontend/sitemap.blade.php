<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>{{-- نقشه‌ی یک نوع محتوا (/sitemap-{type}.xml) — سئو فاز ۲؛ ورودی: $urls (loc/lastmod/image/alternates) از Front\SitemapController.
    فضای نام xhtml فقط وقتی اعلام می‌شود که واقعاً آدرس هم‌ارزی وجود داشته باشد (سایت تک‌زبانه = خروجی قبلی، بایت‌به‌بایت). --}}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"@if(!empty($xhtml)) xmlns:xhtml="http://www.w3.org/1999/xhtml"@endif>
@foreach($urls as $u)
    <url>
        <loc>{{ $u['loc'] }}</loc>
@if(!empty($u['lastmod']))
        <lastmod>{{ $u['lastmod'] }}</lastmod>
@endif
@foreach($u['alternates'] ?? [] as $alt)
        <xhtml:link rel="alternate" hreflang="{{ $alt['hreflang'] }}" href="{{ $alt['href'] }}"/>
@endforeach
@if(!empty($u['image']))
        <image:image><image:loc>{{ $u['image'] }}</image:loc></image:image>
@endif
    </url>
@endforeach
</urlset>
