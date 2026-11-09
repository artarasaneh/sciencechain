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

    /**
     * {@inheritdoc}
     */
    public function title(array $context): ?string
    {
        $type = (string) ($context['type'] ?? '');
        if (! SeoSettings::titleCustomized($type)) {
            return null;
        }
        $tpl = SeoSettings::titleTemplate($type);
        // صفحه‌ی ۲+ بایگانی و قالب بدون %page% ⇒ «صفحه N» قبل از نام سایت (مثل پسوند هسته)
        if ((int) ($context['page'] ?? 0) > 1 && ! str_contains($tpl, '%page%')) {
            $tpl = str_contains($tpl, '%sep% %sitename%') ? str_replace('%sep% %sitename%', '%sep% %page% %sep% %sitename%', $tpl) : $tpl . ' %sep% %page%';
        }
        $out = SeoSettings::render($tpl, $context);

        return $out !== '' ? $out : null;
    }

    /**
     * {@inheritdoc}
     */
    public function description(array $context): ?string
    {
        if (! empty($context['has_desc'])) {
            return null;
        }
        $tpl = SeoSettings::descTemplate((string) ($context['type'] ?? ''));
        $out = $tpl !== '' ? SeoSettings::render($tpl, $context) : '';

        return $out !== '' ? mb_substr($out, 0, 300) : null;
    }

    /**
     * {@inheritdoc}
     */
    public function sitemapTypes(): array
    {
        return SeoSettings::sitemapTypes();
    }
}
