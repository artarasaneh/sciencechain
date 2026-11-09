<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>{{-- /sitemap.xml = فهرست نقشه‌های فرزند — سئو فاز ۲؛ ورودی: $maps (loc/lastmod) از Front\SitemapController --}}
<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach($maps as $m)
    <sitemap>
        <loc>{{ $m['loc'] }}</loc>
@if(!empty($m['lastmod']))
        <lastmod>{{ $m['lastmod'] }}</lastmod>
@endif
    </sitemap>
@endforeach
</sitemapindex>
