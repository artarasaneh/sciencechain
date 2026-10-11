<?php

use App\Support\RssFeed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * ابزارک «RSS» (App\Support\RssFeed) — واکشی/پارس/کش یک خوراک خارجی.
 */

const RSS2_SAMPLE = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:content="http://purl.org/rss/1.0/modules/content/">
  <channel>
    <title>نمونه خوراک</title>
    <item>
      <title>مقاله یک</title>
      <link>https://example.com/post-1</link>
      <pubDate>Mon, 10 Oct 2026 10:00:00 +0330</pubDate>
      <dc:creator>نویسنده یک</dc:creator>
      <content:encoded><![CDATA[<p>متن <b>کامل</b> مقاله یک</p>]]></content:encoded>
    </item>
    <item>
      <title>مقاله دو</title>
      <link>https://example.com/post-2</link>
      <pubDate>Tue, 11 Oct 2026 12:00:00 +0330</pubDate>
      <description>چکیده مقاله دو</description>
    </item>
  </channel>
</rss>
XML;

const ATOM_SAMPLE = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns="http://www.w3.org/2005/Atom">
  <title>خوراک اتم نمونه</title>
  <entry>
    <title>ورودی اتم</title>
    <link href="https://example.com/atom-1" />
    <updated>2026-10-10T10:00:00Z</updated>
    <author><name>نویسنده اتم</name></author>
    <summary>خلاصه ورودی اتم</summary>
  </entry>
</feed>
XML;

test('empty url returns an empty collection without any HTTP call', function () {
    Http::fake();
    $items = RssFeed::items('');
    expect($items)->toHaveCount(0);
    Http::assertNothingSent();
});

test('a valid RSS 2.0 feed is parsed with title/link/author/date/content', function () {
    Http::fake(['https://example.com/feed.xml' => Http::response(RSS2_SAMPLE, 200)]);

    $items = RssFeed::items('https://example.com/feed.xml', 10);

    expect($items)->toHaveCount(2);
    $first = $items->first();
    expect($first['title'])->toBe('مقاله یک');
    expect($first['link'])->toBe('https://example.com/post-1');
    expect($first['author'])->toBe('نویسنده یک');
    expect($first['content'])->toContain('متن');
    expect($first['date'])->not->toBeNull();

    $second = $items->last();
    expect($second['author'])->toBe('');
    expect($second['content'])->toBe('چکیده مقاله دو');
});

test('an Atom feed is parsed too (link href + author name + summary)', function () {
    Http::fake(['https://example.com/atom.xml' => Http::response(ATOM_SAMPLE, 200)]);

    $items = RssFeed::items('https://example.com/atom.xml', 10);

    expect($items)->toHaveCount(1);
    expect($items->first()['title'])->toBe('ورودی اتم');
    expect($items->first()['link'])->toBe('https://example.com/atom-1');
    expect($items->first()['author'])->toBe('نویسنده اتم');
    expect($items->first()['content'])->toBe('خلاصه ورودی اتم');
});

test('limit is respected and clamped between 1 and 20', function () {
    Http::fake(['https://example.com/feed.xml' => Http::response(RSS2_SAMPLE, 200)]);

    expect(RssFeed::items('https://example.com/feed.xml', 1))->toHaveCount(1);
    expect(RssFeed::items('https://example.com/feed.xml', 999))->toHaveCount(2);
});

test('an unreachable feed (non-2xx) returns an empty collection, not an error', function () {
    Http::fake(['https://example.com/down.xml' => Http::response('', 500)]);

    expect(RssFeed::items('https://example.com/down.xml'))->toHaveCount(0);
});

test('invalid XML returns an empty collection, not an error', function () {
    Http::fake(['https://example.com/broken.xml' => Http::response('<not valid xml', 200)]);

    expect(RssFeed::items('https://example.com/broken.xml'))->toHaveCount(0);
});

test('a second call within the TTL window does not hit the network again', function () {
    Cache::flush();
    Http::fake(['https://example.com/feed.xml' => Http::response(RSS2_SAMPLE, 200)]);

    RssFeed::items('https://example.com/feed.xml');
    RssFeed::items('https://example.com/feed.xml');

    Http::assertSentCount(1);
});
