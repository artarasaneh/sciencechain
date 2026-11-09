<?php

namespace Modules\Seo\Support;

use App\Contracts\SeoOverrides;
use Illuminate\Database\Eloquent\Model;
use Modules\Seo\Models\SeoMeta;

/**
 * پیاده‌سازی App\Contracts\SeoOverrides هسته توسط ماژول سئو (ثبت در SeoServiceProvider).
 */
class SeoOverridesImpl implements SeoOverrides
{
    /**
     * {@inheritdoc}
     */
    public function ogImage(Model $model): ?string
    {
        $path = SeoMeta::for($model)?->og_image;

        return $path ? asset('storage/' . $path) : null;
    }

    /**
     * {@inheritdoc}
     */
    public function apply(Model $model): void
    {
        SeoMetaService::applyFrontend($model);
    }

    /**
     * {@inheritdoc}
     */
    public function sitemapExcludedIds(string $morphClass): array
    {
        return SeoMetaService::noindexIds($morphClass);
    }
}
