<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * ابزارک «RSS» — واکشی/پارس/کش یک خوراک RSS 2.0 یا Atom خارجی.
 *
 * RULES.md ۴.۵ (Honest Gap): اگر URL خالی باشه، فراخوانی HTTP شکست بخوره، یا
 * XML معتبر نباشه، یک Collection خالی برمی‌گرده (نه خطا، نه خروجی جعلی) —
 * رندرر هم طبق همون قرارداد بقیه‌ی ابزارک‌ها، وقتی آیتمی نیست هیچی رندر
 * نمی‌کنه.
 *
 * کش مستقل از WidgetCache (HTML رندرشده‌ی ابزارک): این کش فقط خودِ واکشی
 * HTTP/پارس XML رو throttle می‌کنه (هر URL حداکثر هر ۱۵ دقیقه یک‌بار واقعاً
 * fetch می‌شه) — چون WidgetCache وقتی خاموشه هر درخواست رو زنده رندر
 * می‌کنه و بدون این لایه‌ی جدا، یک فید ممکنه در هر بازدید واقعی site دوباره
 * fetch بشه.
 */
class RssFeed
{
    public const CACHE_TTL = 900;

    /**
     * حداکثر $limit آیتم اول خوراک $url.
     *
     * @return Collection<int, array{title: string, link: string, author: string, date: ?string, content: string}>
     */
    public static function items(string $url, int $limit = 10): Collection
    {
        $url = trim($url);
        if ($url === '') {
            return collect();
        }

        $items = Cache::remember('rss_feed:' . md5($url), self::CACHE_TTL, fn () => self::fetch($url));

        return collect($items)->take(max(1, min(20, $limit)));
    }

    /**
     * @return array<int, array{title: string, link: string, author: string, date: ?string, content: string}>
     */
    private static function fetch(string $url): array
    {
        try {
            $response = Http::timeout(5)->get($url);
            if (! $response->successful()) {
                return [];
            }

            $xml = @simplexml_load_string($response->body());
            if ($xml === false) {
                return [];
            }

            // RSS 2.0: channel > item ؛ Atom: feed > entry
            $rawItems = $xml->channel->item ?? ($xml->entry ?? []);

            $out = [];
            foreach ($rawItems as $item) {
                $out[] = [
                    'title' => trim((string) ($item->title ?? '')),
                    'link' => self::extractLink($item),
                    'author' => self::extractAuthor($item),
                    'date' => self::extractDate($item),
                    'content' => self::extractContent($item),
                ];
            }

            return $out;
        } catch (\Throwable $e) {
            Log::warning('ابزارک RSS: واکشی خوراک شکست خورد', ['url' => $url, 'error' => $e->getMessage()]);

            return [];
        }
    }

    private static function extractLink(\SimpleXMLElement $item): string
    {
        if (! isset($item->link)) {
            return '';
        }
        // Atom: <link href="...">؛ RSS 2.0: <link>متن خام</link>
        $attrs = $item->link->attributes();
        if (isset($attrs['href'])) {
            return (string) $attrs['href'];
        }

        return trim((string) $item->link);
    }

    private static function extractAuthor(\SimpleXMLElement $item): string
    {
        $dc = $item->children('http://purl.org/dc/elements/1.1/');
        if (isset($dc->creator) && trim((string) $dc->creator) !== '') {
            return trim((string) $dc->creator);
        }
        if (isset($item->author)) {
            // Atom: <author><name>...</name></author>
            if (isset($item->author->name)) {
                return trim((string) $item->author->name);
            }

            return trim((string) $item->author);
        }

        return '';
    }

    private static function extractDate(\SimpleXMLElement $item): ?string
    {
        $raw = (string) ($item->pubDate ?? ($item->updated ?? ($item->published ?? '')));
        if (trim($raw) === '') {
            return null;
        }
        try {
            return Carbon::parse($raw)->toIso8601String();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private static function extractContent(\SimpleXMLElement $item): string
    {
        $content = $item->children('http://purl.org/rss/1.0/modules/content/');
        if (isset($content->encoded) && trim((string) $content->encoded) !== '') {
            return (string) $content->encoded;
        }
        if (isset($item->description)) {
            return (string) $item->description;
        }
        if (isset($item->summary)) {
            return (string) $item->summary;
        }

        return '';
    }
}
