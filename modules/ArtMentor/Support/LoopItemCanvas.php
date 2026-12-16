<?php

namespace Modules\ArtMentor\Support;

use App\Models\Page;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * کانواس نسخه‌ی ۲ برای «الگوی آیتم حلقه» (برگه‌ی `template_type = loop-item`).
 *
 * این الگو صفحه‌ی منتشرشده‌ی خودش را ندارد: روی سایت داخل هر خانه‌ی یک «شبکه حلقه» و به‌ازای هر
 * رکورد رندر می‌شود (`pbRenderLoopGridItems`، عمق شبکه + ۱، با رکورد واقعی). پس «همان چیزی که سایت
 * نشان می‌دهد» یعنی همان بخشِ سایت که این شبکه در آن است. این کلاس:
 *
 * - «میزبان» را پیدا می‌کند: اولین شبکه‌ی حلقه‌ای که روی یک برگه همین الگو را دارد (منتشرشده‌ها اول)؛
 *   اگر هنوز هیچ شبکه‌ای از الگو استفاده نکرده، یک شبکه‌ی تازه با تنظیمات پیش‌فرض ویرایشگر
 *   (سه ستون، فاصله‌ی ۲۰، `defaultLoopGridContainer` در pagebuilder.js).
 * - بخش ریشه‌ی میزبان را با همان renderContainer سایت رندر می‌کند؛ قلاب `ATTR` داخل
 *   `pbRenderLoopGridItems` خانه‌ی اول را نشانگر کانواس می‌کند (پیش‌نویس ویرایشگر با رکورد اول همان
 *   کوئری، با همان عمق/زمینه‌ی سایت) و بقیه‌ی خانه‌ها را با همان پیش‌نویس به‌عنوان کارت‌های کناری
 *   (`data-pb-loop-ghost`، غیرقابل‌انتخاب) می‌سازد.
 *
 * ⚠️ چرخ‌وفلک حلقه میزبان حساب نمی‌شود (اسلاید با عرض محاسبه‌شده‌ی JS)؛ الگویی که فقط در چرخ‌وفلک است
 * در شبکه‌ی پیش‌فرض پیش‌نمایش می‌شود.
 *
 * منبعی که هنوز هیچ رکوردی ندارد: سایت فقط «موردی برای نمایش وجود ندارد» نشان می‌دهد؛ کانواس سه کارت با
 * رکوردهای نمونه‌ی ذخیره‌نشده (demoRecords) می‌سازد تا الگو قابل طراحی باشد — تفاوت اعلام‌شده در نوار کانواس.
 */
final class LoopItemCanvas
{
    /** کلید request()->attributes برای قلاب داخل pbRenderLoopGridItems */
    public const ATTR = 'pb_loop_canvas';

    /** شناسه‌ی شبکه‌ی پیش‌فرض (وقتی هیچ برگه‌ای از الگو استفاده نکرده) */
    public const PREVIEW_GRID_ID = 'pb-loop-preview-grid';

    /**
     * شبکه‌ی میزبان الگو.
     *
     * @param  Page  $template
     * @return array{page: ?Page, root: array, gridId: string, grid: array}
     */
    public static function host(Page $template): array
    {
        $id = (int) $template->id;

        $candidates = Page::query()
            ->where('id', '!=', $id)
            ->where(function ($q) use ($id) {
                // فیلتر سریع متنی؛ تطابق واقعی پایین‌تر با پیمایش درخت بررسی می‌شود (۵ با ۵۰ یکی نیست)
                $q->where('config', 'like', '%"templatePageId":' . $id . '%')
                  ->orWhere('config', 'like', '%"templatePageId":"' . $id . '"%');
            })
            ->orderByRaw("CASE WHEN status = 'published' THEN 0 ELSE 1 END")
            ->orderByDesc('updated_at')
            ->get();

        foreach ($candidates as $page) {
            foreach ((array) ($page->config['containers'] ?? []) as $root) {
                if (!is_array($root)) {
                    continue;
                }
                $grid = self::findGrid($root, $id);
                if ($grid !== null) {
                    return ['page' => $page, 'root' => $root, 'gridId' => (string) $grid['id'], 'grid' => $grid];
                }
            }
        }

        $grid = self::previewGrid($template);

        return ['page' => null, 'root' => $grid, 'gridId' => self::PREVIEW_GRID_ID, 'grid' => $grid];
    }

    /**
     * اولین شبکه‌ی حلقه با این الگو در یک درخت (خودِ گره یا فرزندانش).
     *
     * @param  array  $node
     * @param  int  $templateId
     * @return array|null
     */
    private static function findGrid(array $node, int $templateId): ?array
    {
        if (($node['layout']['containerType'] ?? '') === 'loop-grid'
            && (string) ($node['loopGrid']['templatePageId'] ?? '') === (string) $templateId
            && ($node['id'] ?? '') !== '') {
            return $node;
        }
        foreach ((array) ($node['children'] ?? []) as $child) {
            if (is_array($child) && ($found = self::findGrid($child, $templateId)) !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * شبکه‌ی پیش‌فرض: همان مقادیری که ویرایشگر برای «شبکه حلقه»ی تازه می‌گذارد
     * (defaultContainer + defaultLoopGridContainer در pagebuilder.js)، با منبع همین الگو.
     *
     * @param  Page  $template
     * @return array
     */
    public static function previewGrid(Page $template): array
    {
        $source = (string) ($template->loop_source ?? 'posts');

        return [
            'id'     => self::PREVIEW_GRID_ID,
            'type'   => 'container',
            'layout' => [
                'containerType' => 'loop-grid',
                'gridCols'      => 3,
                'gridRowGap'    => '20',
                'gridColGap'    => '20',
                'width'         => ['value' => 100, 'unit' => '%'],
                'contentWidth'  => 'full',
                'boxedMaxWidth' => 1140,
            ],
            'advanced' => [
                'padding' => ['top' => 10, 'right' => 10, 'bottom' => 10, 'left' => 10, 'unit' => 'px', 'linked' => true],
            ],
            'loopGrid' => [
                'source'         => $source,
                'itemType'       => $source,
                'orderBy'        => 'date',
                'order'          => 'desc',
                'templatePageId' => (int) $template->id,
                'postsPerPage'   => 6,
                'paginationType' => 'none',
            ],
            'children' => [],
        ];
    }

    /**
     * آیا شبکه‌ی میزبان هیچ رکوردی ندارد (⇒ کانواس با رکوردهای نمونه)؟
     *
     * @param  array{grid: array}  $host
     * @return bool
     */
    public static function usesDemo(array $host): bool
    {
        view('artmentor::partials._render_functions')->render();
        [$items] = pbLoopGridQuery((array) ($host['grid']['loopGrid'] ?? []), 1, 1);

        return $items->isEmpty();
    }

    /**
     * سه رکورد نمونه‌ی ذخیره‌نشده برای منبعی که هنوز رکوردی ندارد — فقط فیلدهایی که pbLoopRecordField
     * می‌خواند؛ رابطه‌ها از پیش گذاشته می‌شوند تا هیچ کوئری‌ای با شناسه‌ی خالی اجرا نشود.
     *
     * @param  string  $source  منبع حل‌شده (pbLoopGridResolvedSource)
     * @return Collection<int, Model|null>
     */
    public static function demoRecords(string $source): Collection
    {
        $ordinals = ['اول', 'دوم', 'سوم'];
        $excerpt  = 'این یک متن نمونه است تا ظاهر کارت پیش از انتشار اولین مورد دیده شود.';
        $out = collect();
        foreach ($ordinals as $i => $ord) {
            $date = now()->subDays($i);
            $base = ['slug' => 'sample-' . ($i + 1), 'created_at' => $date, 'updated_at' => $date];
            $model = match ($source) {
                'posts' => (new \App\Models\Post())->forceFill($base + [
                    'title' => 'عنوان نوشته‌ی نمونه‌ی ' . $ord, 'excerpt' => $excerpt, 'content' => '<p>' . $excerpt . '</p>', 'published_at' => $date,
                ])->setRelation('user', (new \App\Models\User())->forceFill(['name' => 'نویسنده‌ی نمونه']))
                  ->setRelation('category', (new \App\Models\Category())->forceFill(['name' => 'دسته‌ی نمونه', 'slug' => 'sample'])),
                'projects' => (new \App\Models\Project())->forceFill($base + [
                    'title' => 'نمونه‌کار ' . $ord, 'excerpt' => $excerpt, 'published_at' => $date,
                ])->setRelation('user', (new \App\Models\User())->forceFill(['name' => 'نویسنده‌ی نمونه']))
                  ->setRelation('category', null),
                'pages' => (new Page())->forceFill($base + [
                    'title' => 'برگه‌ی نمونه‌ی ' . $ord, 'meta_description' => $excerpt, 'content' => '<p>' . $excerpt . '</p>',
                ]),
                'products' => class_exists(\Modules\Shop\Models\Product::class)
                    ? (new \Modules\Shop\Models\Product())->forceFill($base + [
                        'title' => 'محصول نمونه‌ی ' . $ord, 'short_description' => $excerpt, 'price' => 1250000 * ($i + 1),
                    ])->setRelation('categories', collect())->setRelation('mainImage', null)
                    : null,
                'post-categories' => (new \App\Models\Category())->forceFill($base + ['name' => 'دسته‌ی نمونه‌ی ' . $ord, 'description' => $excerpt]),
                'product-categories' => (new \App\Models\ProductCategory())->forceFill($base + ['name' => 'دسته‌ی محصول نمونه‌ی ' . $ord, 'description' => $excerpt]),
                default => null,
            };
            $out->push($model);
        }

        return $out->filter()->isEmpty() ? collect([null]) : $out;
    }

    /**
     * بخش ریشه‌ی میزبان با پیش‌نویس الگو در خانه‌ها.
     *
     * @param  array{page: ?Page, root: array, gridId: string, grid: array}  $host
     * @param  array  $containers  کانتینرهای ریشه‌ی الگو (پیش‌نویس ویرایشگر)
     * @return array{html: string, sections: array<string, string>, ghosts: string}
     *         html: کل بخش (خانه‌ی اول = نشانگر کانواس)، sections: HTML هر کانتینر ریشه‌ی الگو در خانه‌ی اول،
     *         ghosts: خانه‌های دوم به بعد
     */
    public static function render(array $host, array $containers): array
    {
        request()->attributes->set(self::ATTR, [
            'gridId'     => $host['gridId'],
            'containers' => $containers,
            'sections'   => [],
            'ghosts'     => '',
        ]);

        try {
            $loopRecord = $host['page'] ? PageRenderer::boot($host['page']) : [];
            if (!$host['page']) {
                view('artmentor::partials._render_functions')->render();
            }
            $html  = renderContainer($host['root'], 0, [], null, $loopRecord ?: null);
            $state = (array) request()->attributes->get(self::ATTR, []);
        } finally {
            request()->attributes->remove(self::ATTR);
        }

        return [
            'html'     => $html,
            'sections' => (array) ($state['sections'] ?? []),
            'ghosts'   => (string) ($state['ghosts'] ?? ''),
        ];
    }

    /**
     * CSS واکنشگرا/دلخواه بخش میزبان، با پیش‌نویس الگو به‌جای نسخه‌ی ذخیره‌شده‌اش.
     *
     * سایت CSS الگوها را از pbCollectLoopTemplateContainers (نسخه‌ی ذخیره‌شده) می‌سازد؛ اینجا کانتینرهای
     * ذخیره‌شده‌ی همین الگو کنار گذاشته و پیش‌نویس جایشان می‌آید (ترتیب بقیه مثل PageRenderer::css).
     *
     * @param  array{page: ?Page, root: array, gridId: string, grid: array}  $host
     * @param  Page  $template
     * @param  array  $containers  پیش‌نویس
     * @return array{responsive: string, custom: string}
     */
    public static function css(array $host, Page $template, array $containers): array
    {
        view('artmentor::partials._render_functions')->render();

        $savedIds = array_map(
            fn ($c) => (string) ($c['id'] ?? ''),
            array_filter((array) ($template->config['containers'] ?? []), 'is_array')
        );
        $others = array_values(array_filter(
            pbCollectLoopTemplateContainers([$host['root']]),
            fn ($c) => !in_array((string) ($c['id'] ?? ''), $savedIds, true)
        ));

        $source = array_merge([$host['root']], $others, $containers, pbCollectLoopTemplateContainers($containers));

        return [
            'responsive' => pbBuildResponsiveCss($source),
            'custom'     => pbBuildCustomCss($source),
        ];
    }
}
