<?php

namespace Modules\Seo\Support;

/**
 * تحلیل سئوی محتوای فارسی و امتیاز ۰..۱۰۰ (ماژول سئو، فاز ۴a — ۲۰۲۶-۱۱-۰۹).
 *
 * تنها پیاده‌سازی تحلیل: هم امتیاز ستون لیست‌ها (موقع ذخیره) و هم چک‌لیست زنده‌ی جعبه‌ی سئو (endpoint
 * admin/seo/analyze) از همین کلاس می‌آیند — نسخه‌ی JS جدا نداریم تا دو پیاده‌سازی از هم جدا نشوند (درس رندر PHP/JS).
 *
 * هر بررسی: ['id', 'group' (basic|extra|readability), 'status' (pass|warn|fail), 'text', 'points'(کسب‌شده), 'max'].
 * جمع max همه‌ی بررسی‌ها = ۱۰۰. بدون کلمه کلیدی کانونی، بررسی‌های وابسته به آن fail می‌شوند (مثل Rank Math).
 */
class SeoAnalyzer
{
    /**
     * تحلیل کامل.
     *
     * @param  array{keyword?: ?string, title?: ?string, description?: ?string, slug?: ?string, html?: ?string, site_host?: ?string, keyword_used_elsewhere?: bool}  $in
     * @return array{score: int, checks: array<int, array<string, mixed>>}
     */
    public static function analyze(array $in): array
    {
        $kw = self::normalize((string) ($in['keyword'] ?? ''));
        $title = self::normalize((string) ($in['title'] ?? ''));
        $desc = self::normalize((string) ($in['description'] ?? ''));
        $slug = self::normalize(str_replace(['-', '_'], ' ', urldecode((string) ($in['slug'] ?? ''))));
        $html = (string) ($in['html'] ?? '');
        $host = strtolower((string) ($in['site_host'] ?? ''));

        $text = self::normalize(html_entity_decode(strip_tags(preg_replace('#<(script|style)[^>]*>.*?</\1>#si', ' ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $words = self::words($text);
        $wordCount = count($words);
        $paragraphs = self::paragraphs($html);
        $firstPara = self::normalize(strip_tags($paragraphs[0] ?? ''));
        $headings = array_map(fn ($h) => self::normalize(strip_tags($h)), self::matches('#<h[2-4][^>]*>(.*?)</h[2-4]>#si', $html));
        preg_match_all('#<img\b[^>]*>#i', $html, $imgs);
        preg_match_all('#<a\b[^>]*href\s*=\s*["\']([^"\']+)["\']#i', $html, $links);
        $hasKw = $kw !== '';
        $has = fn (string $hay): bool => $hasKw && $hay !== '' && mb_strpos($hay, $kw) !== false;

        $checks = [];
        $add = function (string $id, string $group, int $max, string $status, string $text) use (&$checks): void {
            $points = $status === 'pass' ? $max : ($status === 'warn' ? intdiv($max, 2) : 0);
            $checks[] = compact('id', 'group', 'status', 'text', 'max', 'points');
        };

        // ── پایه (۵۴) ─────────────────────────────────────────────────────────
        $add('keyword_set', 'basic', 6, $hasKw ? 'pass' : 'fail', $hasKw ? 'کلمه کلیدی کانونی تعیین شده است.' : 'کلمه کلیدی کانونی را وارد کنید.');
        $add('keyword_title', 'basic', 10, $has($title) ? 'pass' : 'fail', $has($title) ? 'کلمه کلیدی در عنوان سئو آمده است.' : 'کلمه کلیدی را در عنوان سئو بیاورید.');
        $add('keyword_desc', 'basic', 8, $has($desc) ? 'pass' : 'fail', $has($desc) ? 'کلمه کلیدی در توضیحات سئو آمده است.' : 'کلمه کلیدی را در توضیحات سئو بیاورید.');
        $add('keyword_slug', 'basic', 6, $has($slug) ? 'pass' : 'fail', $has($slug) ? 'کلمه کلیدی در نامک (آدرس) آمده است.' : 'کلمه کلیدی را در نامک (آدرس) بیاورید.');
        $add('keyword_first', 'basic', 8, $has($firstPara) ? 'pass' : 'fail', $has($firstPara) ? 'کلمه کلیدی در پاراگراف اول آمده است.' : 'کلمه کلیدی را در پاراگراف اول محتوا بیاورید.');
        $add('keyword_content', 'basic', 6, $has($text) ? 'pass' : 'fail', $has($text) ? 'کلمه کلیدی در محتوا آمده است.' : 'کلمه کلیدی در محتوا نیامده است.');
        $lenStatus = $wordCount >= 600 ? 'pass' : ($wordCount >= 300 ? 'warn' : 'fail');
        $add('content_length', 'basic', 10, $lenStatus, 'طول محتوا ' . self::fa($wordCount) . ' کلمه است' . ($lenStatus === 'pass' ? '.' : ' (پیشنهاد: حداقل ۶۰۰ کلمه).'));

        // ── اضافی (۳۰) ────────────────────────────────────────────────────────
        $inHeading = $hasKw && count(array_filter($headings, fn ($h) => mb_strpos($h, $kw) !== false)) > 0;
        $add('keyword_heading', 'extra', 6, $inHeading ? 'pass' : 'fail', $inHeading ? 'کلمه کلیدی در یک زیرعنوان (H2-H4) آمده است.' : 'کلمه کلیدی را در یکی از زیرعنوان‌ها (H2 تا H4) بیاورید.');
        $density = $hasKw && $wordCount > 0 ? self::occurrences($text, $kw) * count(self::words($kw)) / $wordCount * 100 : 0.0;
        $densityStatus = $density >= 0.5 && $density <= 2.5 ? 'pass' : ($density > 0 ? 'warn' : 'fail');
        $add('keyword_density', 'extra', 6, $densityStatus, 'تراکم کلمه کلیدی ' . self::fa(number_format($density, 1)) . '٪ است' . ($densityStatus === 'pass' ? '.' : ' (پیشنهاد: ۰٫۵ تا ۲٫۵٪).'));
        $imgCount = count($imgs[0]);
        $altKw = $hasKw && count(array_filter($imgs[0], fn ($t) => preg_match('#\balt\s*=\s*["\']([^"\']*)["\']#i', $t, $m) && mb_strpos(self::normalize($m[1]), $kw) !== false)) > 0;
        $add('image_alt', 'extra', 4, $imgCount === 0 ? 'fail' : ($altKw ? 'pass' : 'warn'), $imgCount === 0 ? 'محتوا تصویری ندارد.' : ($altKw ? 'کلمه کلیدی در متن جایگزین (alt) یک تصویر آمده است.' : 'کلمه کلیدی را در متن جایگزین (alt) یکی از تصاویر بیاورید.'));
        [$internal, $external] = [0, 0];
        foreach ($links[1] as $href) {
            if (preg_match('#^(mailto:|tel:|javascript:|\#)#i', $href)) {
                continue;
            }
            $linkHost = strtolower((string) parse_url($href, PHP_URL_HOST));
            ($linkHost === '' || $linkHost === $host) ? $internal++ : $external++;
        }
        $add('internal_links', 'extra', 5, $internal > 0 ? 'pass' : 'fail', $internal > 0 ? 'محتوا ' . self::fa($internal) . ' پیوند داخلی دارد.' : 'به صفحات دیگر سایت پیوند داخلی بدهید.');
        $add('external_links', 'extra', 3, $external > 0 ? 'pass' : 'warn', $external > 0 ? 'محتوا ' . self::fa($external) . ' پیوند خارجی دارد.' : 'پیوند به یک منبع معتبر خارجی بدهید.');
        $unique = empty($in['keyword_used_elsewhere']);
        $add('keyword_unique', 'extra', 6, ! $hasKw ? 'fail' : ($unique ? 'pass' : 'warn'), ! $hasKw ? 'کلمه کلیدی تعیین نشده است.' : ($unique ? 'این کلمه کلیدی قبلاً برای صفحه‌ی دیگری استفاده نشده است.' : 'این کلمه کلیدی کانونی صفحه‌ی دیگری هم هست (رقابت داخلی).'));

        // ── عنوان/توضیحات و خوانایی (۱۶) ──────────────────────────────────────
        $tLen = mb_strlen($title);
        $add('title_length', 'readability', 4, $tLen >= 30 && $tLen <= 60 ? 'pass' : ($tLen > 0 ? 'warn' : 'fail'), 'طول عنوان سئو ' . self::fa($tLen) . ' نویسه است (پیشنهاد: ۳۰ تا ۶۰).');
        $dLen = mb_strlen($desc);
        $add('desc_length', 'readability', 4, $dLen >= 120 && $dLen <= 160 ? 'pass' : ($dLen > 0 ? 'warn' : 'fail'), 'طول توضیحات سئو ' . self::fa($dLen) . ' نویسه است (پیشنهاد: ۱۲۰ تا ۱۶۰).');
        $longParas = count(array_filter($paragraphs, fn ($p) => count(self::words(self::normalize(strip_tags($p)))) > 150));
        $add('short_paragraphs', 'readability', 4, $paragraphs === [] ? 'fail' : ($longParas === 0 ? 'pass' : 'warn'), $longParas === 0 ? ($paragraphs === [] ? 'محتوا پاراگراف ندارد.' : 'پاراگراف‌ها کوتاه‌اند (حداکثر ۱۵۰ کلمه).') : self::fa($longParas) . ' پاراگراف بیش از ۱۵۰ کلمه دارد؛ آن را کوتاه‌تر کنید.');
        $needsHeadings = $wordCount > 300;
        $add('subheadings', 'readability', 4, ! $needsHeadings || $headings !== [] ? 'pass' : 'fail', ! $needsHeadings || $headings !== [] ? 'محتوا با زیرعنوان بخش‌بندی شده است.' : 'محتوای بلند را با زیرعنوان (H2/H3) بخش‌بندی کنید.');

        $score = array_sum(array_column($checks, 'points'));

        return ['score' => max(0, min(100, $score)), 'checks' => $checks];
    }

    /**
     * یکسان‌سازی متن فارسی برای مقایسه: ی/ک عربی، اعراب، نیم‌فاصله ⇒ فاصله، حروف کوچک لاتین، فاصله‌های تکراری.
     *
     * @param  string  $s
     * @return string
     */
    public static function normalize(string $s): string
    {
        $s = strtr($s, ['ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک', 'ة' => 'ه', "\u{200C}" => ' ', "\u{200F}" => '', "\u{200E}" => '', "\u{00A0}" => ' ']);
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $s) ?? $s;

        return trim(preg_replace('/\s+/u', ' ', mb_strtolower($s)) ?? $s);
    }

    /**
     * کلمه‌های یک متن یکسان‌شده.
     *
     * @param  string  $s
     * @return array<int, string>
     */
    private static function words(string $s): array
    {
        return array_values(array_filter(preg_split('/[^\p{L}\p{N}]+/u', $s) ?: [], fn ($w) => $w !== ''));
    }

    /**
     * تعداد رخداد عبارت در متن (هر دو یکسان‌شده).
     */
    private static function occurrences(string $text, string $kw): int
    {
        return $kw === '' ? 0 : substr_count($text, $kw);
    }

    /**
     * پاراگراف‌های HTML (<p>؛ بدون <p> ⇒ بلوک‌های جداشده با خط خالی).
     *
     * @return array<int, string>
     */
    private static function paragraphs(string $html): array
    {
        $ps = array_values(array_filter(self::matches('#<p\b[^>]*>(.*?)</p>#si', $html), fn ($p) => trim(strip_tags($p)) !== ''));
        if ($ps !== []) {
            return $ps;
        }

        return array_values(array_filter(preg_split('/\n\s*\n/u', strip_tags($html)) ?: [], fn ($p) => trim($p) !== ''));
    }

    /**
     * گروه اول همه‌ی تطابق‌ها.
     *
     * @return array<int, string>
     */
    private static function matches(string $re, string $s): array
    {
        preg_match_all($re, $s, $m);

        return $m[1] ?? [];
    }

    /**
     * ارقام فارسی.
     */
    public static function fa(int|string $n): string
    {
        return strtr((string) $n, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹', '.' => '٫']);
    }
}
