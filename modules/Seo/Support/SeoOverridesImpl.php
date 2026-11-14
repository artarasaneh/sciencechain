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
        // تب «اسکیما»: سؤالات متداول ⇒ گره FAQPage در همان @graph (بلوک قابل‌مشاهده‌اش faqHtml())
        $faq = SeoMeta::for($model)?->faq ?? [];
        if ($faq) {
            \App\Support\SeoSchema::add(['@type' => 'FAQPage', '@id' => url()->current() . '#faq', 'mainEntity' => array_map(fn ($r) => [
                '@type' => 'Question', 'name' => $r['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $r['a']],
            ], $faq)]);
        }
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

    /**
     * {@inheritdoc}
     */
    public function schemaType(Model $model): ?string
    {
        return SeoMeta::for($model)?->schema_type ?: null;
    }

    /**
     * {@inheritdoc}
     */
    public function faqHtml(Model $model): string
    {
        $meta = SeoMeta::for($model);
        $faq = $meta?->faq ?? [];
        $qTag = in_array($meta?->faq_heading, SeoMeta::FAQ_HEADINGS, true) ? $meta->faq_heading : SeoMeta::FAQ_HEADINGS[0];

        return $faq ? view('seo::faq', ['faq' => $faq, 'uid' => 'seoFaq' . $model->getKey(),
            'title' => trim((string) ($meta->faq_title ?? '')) ?: 'سؤالات متداول', 'qTag' => $qTag])->render() : '';
    }
}
