<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:content="http://purl.org/rss/1.0/modules/content/">
<channel>
    <title><![CDATA[{{ $siteTitle }}]]></title>
    <link>{{ $siteUrl }}</link>
    <description><![CDATA[{{ $siteDescription }}]]></description>
    <language>fa</language>
    <lastBuildDate>{{ now()->toRfc2822String() }}</lastBuildDate>
    <atom:link href="{{ route('feed') }}" rel="self" type="application/rss+xml"/>

    @foreach($posts as $post)
    <item>
        <title><![CDATA[{{ $post->title }}]]></title>
        <link>{{ route('blog.show', $post->slug) }}</link>
        <guid isPermaLink="true">{{ route('blog.show', $post->slug) }}</guid>
        <pubDate>{{ $post->published_at->toRfc2822String() }}</pubDate>
        @if($post->user)
        <author>{{ $post->user->email ?? '' }} ({{ $post->user->display_name ?? $post->user->name }})</author>
        @endif
        @if($post->category)
        <category><![CDATA[{{ $post->category->name }}]]></category>
        @endif
        @if($post->excerpt)
        <description><![CDATA[{{ $post->excerpt }}]]></description>
        @endif
        <content:encoded><![CDATA[{!! $post->content !!}]]></content:encoded>
    </item>
    @endforeach

</channel>
</rss>
