<?php

namespace Modules\Aggregator\Services\Matching;

use Illuminate\Support\Collection;
use Modules\Aggregator\Contracts\ProductMatchingStrategy;
use Modules\Aggregator\Models\AggCanonicalProduct;
use Modules\Aggregator\Models\AggRawProduct;

/**
 * تطبیق ساده متن‌محور — بر اساس همپوشانی توکن‌های نرمال‌شده‌ی عنوان (نه تطابق
 * کامل رشته، و عمداً بدون استفاده از قیمت به‌عنوان سیگنال چون قیمت بین
 * فروشندگان مختلفِ همان محصول به‌طور طبیعی متفاوت است).
 */
class SimpleTextMatchingStrategy implements ProductMatchingStrategy
{
    /** کلمات پرتکرار بی‌اثر در تطبیق — فارسی و انگلیسی */
    private const STOPWORDS = [
        'the', 'and', 'or', 'for', 'with', 'a', 'an', 'of', 'in', 'on',
        'به', 'با', 'از', 'در', 'را', 'و', 'یا', 'برای', 'های', 'ها',
    ];

    public function suggest(AggRawProduct $product): Collection
    {
        $tokens = $this->tokenize($product->title);

        if (empty($tokens)) {
            return collect();
        }

        return AggCanonicalProduct::all()
            ->map(fn (AggCanonicalProduct $canonical) => [
                'canonical'  => $canonical,
                'confidence' => $this->score($tokens, $this->tokenize($canonical->title)),
            ])
            ->filter(fn (array $c) => $c['confidence'] > 0)
            ->sortByDesc('confidence')
            ->values();
    }

    /**
     * @return list<string>
     */
    private function tokenize(string $title): array
    {
        $normalized = mb_strtolower(trim($title));
        $normalized = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $normalized) ?? '';
        $tokens     = preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $tokens = array_filter($tokens, fn (string $t) => mb_strlen($t) > 1 && ! in_array($t, self::STOPWORDS, true));

        return array_values(array_unique($tokens));
    }

    /**
     * @param  list<string>  $tokensA
     * @param  list<string>  $tokensB
     */
    private function score(array $tokensA, array $tokensB): int
    {
        if (empty($tokensA) || empty($tokensB)) {
            return 0;
        }

        $intersection = count(array_intersect($tokensA, $tokensB));
        $union        = count(array_unique(array_merge($tokensA, $tokensB)));

        if ($union === 0) {
            return 0;
        }

        return (int) round(($intersection / $union) * 100);
    }
}
