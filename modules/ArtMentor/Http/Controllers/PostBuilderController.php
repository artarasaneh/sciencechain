<?php

namespace Modules\ArtMentor\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Front\PostController;
use App\Models\Post;
use App\Support\BuilderRuntime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Modules\ArtMentor\Support\PageRenderer;
use Modules\ArtMentor\Support\PostContent;
use Modules\ArtMentor\Support\LegacyWidgets;

class PostBuilderController extends Controller
{
    /**
     * تبدیل بازگشتی تمام widget‌های html به richtext در یک آرایه containers
     * این تابع روی تمام containers و children به‌صورت عمقی اعمال می‌شود
     */
    private function migrateHtmlToRichtext(array $containers): array
    {
        foreach ($containers as &$container) {
            if (!empty($container['children'])) {
                foreach ($container['children'] as &$child) {
                    if (($child['type'] ?? '') === 'widget' && ($child['widget'] ?? '') === 'html') {
                        $child['widget'] = 'richtext';
                    }
                    // نسل‌های عمیق‌تر (nested containers)
                    if (!empty($child['children'])) {
                        $child['children'] = $this->migrateHtmlToRichtext($child['children']);
                    }
                }
                unset($child);
            }
        }
        unset($container);

        return $containers;
    }

    /**
     * تبدیل محتوای متنی موجود به المان richtext در builder
     * اگر builder_data خالی باشد ولی content متن داشته باشد،
     * یک container با یک richtext widget می‌سازیم — مثل Elementor
     * اگر builder_data وجود داشته باشد، widget‌های html را به richtext تبدیل می‌کنیم
     */
    private function resolveBuilderConfig(Post $post): array
    {
        $data = $post->builder_data;

        // اگر builder_data تنظیم شده و containers دارد → تبدیل html به richtext و برگردان
        // ۲۰۲۶-۱۱-۲۴ — فقط اگر متن نوشته از آخرین ذخیره‌ی آرت‌منتور دست نخورده باشد؛ اگر کسی بعدش در فرم معمولی
        // «ویرایش نوشته» متن را عوض کرده، نسخه‌ی آرت‌منتور کهنه است ⇒ از خود متن نوشته از نو ساخته می‌شود.
        if (!empty($data['containers']) && ($data['contentHash'] ?? null) === md5((string) $post->content)) {
            $data['containers'] = $this->migrateHtmlToRichtext($data['containers']);
            // ۲۰۲۶-۱۲-۰۸ — ویجت‌های ادغام‌شده (مثلاً «گالری تصاویر») به ویجت باقی‌مانده؛ ذخیره‌ی بعدی نوع تازه را می‌نویسد
            return LegacyWidgets::upgradeTree($data);
        }

        // اگر محتوای متنی قدیمی وجود دارد → تبدیل به HTML widget
        $content = trim($post->content ?? '');
        if ($content !== '') {
            return [
                'version'    => '1.0',
                'containers' => [
                    [
                        'id'     => 'auto-content-' . $post->id,
                        'type'   => 'container',
                        'layout' => [
                            'direction'     => 'column',
                            'containerType' => 'flex',
                            'width'         => ['value' => 100, 'unit' => '%'],
                        ],
                        'style'  => [
                            'padding'    => ['top' => 20, 'right' => 20, 'bottom' => 20, 'left' => 20, 'linked' => false, 'unit' => 'px'],
                            'margin'     => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'linked' => false, 'unit' => 'px'],
                            'background' => ['type' => 'none'],
                            'border'     => ['style' => 'none', 'width' => 0, 'color' => '', 'radius' => 0],
                            'shadow'     => ['type' => 'none'],
                        ],
                        'children' => [
                            [
                                'id'      => 'auto-text-' . $post->id,
                                'type'    => 'widget',
                                'widget'  => 'richtext',
                                'content' => ['html' => $content],
                                'style'   => [
                                    'padding' => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'linked' => false, 'unit' => 'px'],
                                    'margin'  => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0, 'linked' => false, 'unit' => 'px'],
                                ],
                            ],
                        ],
                    ],
                ],
            ];
        }

        // هیچ محتوایی نیست → canvas خالی
        return ['version' => '1.0', 'containers' => []];
    }

    /**
     * نمایش ویرایشگر ArtMentor برای پست
     */
    public function edit(Post $post): View
    {
        $builderConfig     = $this->resolveBuilderConfig($post);
        $builderTitle      = $post->title;
        $builderSaveUrl    = route('post-builder.save', $post);
        $builderPublishUrl = route('post-builder.publish', $post);
        $builderPreviewUrl = route('blog.show', $post->slug);
        // ۲۰۲۶-۱۲-۰۸ — کانواس نسخه‌ی ۲: iframe از خودِ صفحه‌ی نوشته (عنوان، تصویر شاخص، ستون کناری، «قالب تک‌نوشته»)
        // و متن نوشته دقیقاً همان که روی سایت ذخیره/نمایش داده می‌شود (Support\PostContent).
        $builderCanvasFrameUrl  = route('post-builder.canvas-frame', $post);
        $builderCanvasRenderUrl = route('post-builder.canvas-render', $post);

        // builder/index.blade.php را با page-compat stub لود می‌کنیم
        // تا $page->xxx fallback‌ها کار نکنند، یک stub ارسال می‌کنیم
        $page = $post; // فقط برای fallback‌های احتمالی در view

        return view('artmentor::index', compact(
            'post',
            'page',
            'builderConfig',
            'builderTitle',
            'builderSaveUrl',
            'builderPublishUrl',
            'builderPreviewUrl',
            'builderCanvasFrameUrl',
            'builderCanvasRenderUrl'
        ));
    }

    /**
     * ذخیره builder_data پست
     */
    public function save(Request $request, Post $post): JsonResponse
    {
        $request->validate(['config' => 'required|array']);

        // 🐛 ۲۰۲۶-۱۱-۲۴ — تا امروز فقط builder_data ذخیره می‌شد و هیچ‌جای سایت آن را نمی‌خواند (قالب تک‌نوشته،
        // جستجو، زمان مطالعه، نقشه‌ی سایت همه `content` را می‌خوانند) ⇒ هر ویرایش نوشته در آرت‌منتور روی سایت بی‌اثر
        // بود. حالا متن ساخته‌شده در `content` هم نوشته می‌شود (تصمیم کاربر: یک منبع برای سایت و فرم ویرایش).
        $config  = $request->input('config');
        // مثل بازدیدکننده — متن ذخیره‌شده را مهمان‌ها می‌بینند (ویجت‌های وابسته به ورود نباید نسخه‌ی مدیر را ذخیره کنند)
        $content = PageRenderer::asVisitor(fn () => PostContent::html(array_values(array_filter((array) ($config['containers'] ?? []), 'is_array'))));
        $config['contentHash'] = md5($content);

        $post->update(['builder_data' => $config, 'content' => $content]);

        return response()->json(['success' => true, 'message' => 'ذخیره شد']);
    }

    /**
     * کانواس نسخه‌ی ۲: خودِ صفحه‌ی نوشته (PostController::renderPost، بدون شمارش بازدید و برای پیش‌نویس هم)، با
     * نشانگر بخش‌ها جای متن نوشته — داخل `.ar-content` قالب یا ویجت «محتوای نوشته»ی «قالب تک‌نوشته».
     *
     * دو <style> کانواس هم همان‌جا قبل از نشانگر می‌آیند: روی سایت <style> چیدمان غیرساده داخل متن نوشته است (نه
     * <head>)، پس ترتیبش در cascade همان می‌ماند. متن نوشته فقط در حافظه عوض می‌شود و هرگز ذخیره نمی‌شود.
     *
     * @param  Post  $post
     * @return Response
     */
    public function canvasFrame(Post $post): Response
    {
        return response(PageRenderer::asVisitor(function () use ($post) {
            $post->setAttribute('content', '<style id="pb-canvas-responsive-css"></style><style id="pb-canvas-custom-css"></style>'
                . '<template id="pb-canvas-anchor"></template>');
            $view = app(PostController::class)->renderPost($post);

            // «قالب تک‌نوشته» (artmentor::single-post) runtime را خودش دارد؛ قالب معمولی فقط وقتی متن نوشته چیدمان
            // آرت‌منتوری دارد (theme posts/show ⇒ BuilderRuntime::open) — کانواس همیشه لازمش دارد چون چیدمان وسط ویرایش
            // عوض می‌شود. markPageRuntime ⇒ سربرگ/پاورقی‌ساز runtime را دوباره اضافه نمی‌کنند.
            $isTemplate = $view->name() === 'artmentor::single-post';
            $head    = ($isTemplate ? '' : view('artmentor::partials._runtime_head')->render())
                . view('artmentor::partials._canvas_frame_head')->render();
            $scripts = ($isTemplate ? '' : view('artmentor::partials._runtime_scripts', ['page' => null])->render())
                . view('artmentor::partials._canvas_frame_scripts')->render();
            if (! $isTemplate) {
                BuilderRuntime::markPageRuntime();
            }
            view()->startPush('styles', $head);
            view()->startPush('scripts', $scripts);

            return $view->render();
        }));
    }

    /**
     * رندر بخش‌های کانواس نوشته از config در حافظه‌ی ویرایشگر — همان قاعده‌ی متن ذخیره‌شده (PostContent).
     *
     * حالت ساده فقط با یک کانتینر ممکن است؛ وقتی تعداد بخش‌ها عوض می‌شود، ویرایشگر همه را دوباره می‌خواهد
     * (canvas-v2.js ‹ PB_CANVAS_RERENDER_ON_COUNT) تا بخش دست‌نخورده هم بین «پوسته‌ی شفاف» و رندر کامل جابه‌جا شود.
     *
     * @param  Request  $request
     * @param  Post  $post
     * @return JsonResponse
     */
    public function canvasRender(Request $request, Post $post): JsonResponse
    {
        $request->validate([
            'containers' => 'present|array',
            'sections'   => 'nullable|array',
        ]);

        $containers = array_values(array_filter((array) $request->input('containers', []), 'is_array'));
        $wanted     = array_map('strval', (array) $request->input('sections', []));

        $start = microtime(true);
        [$css, $sections] = PageRenderer::asVisitor(function () use ($containers, $wanted) {
            $simple   = PostContent::isSimple($containers);
            $sections = [];
            foreach ($containers as $container) {
                $id = (string) ($container['id'] ?? '');
                if ($id === '' || ($wanted !== [] && ! in_array($id, $wanted, true))) {
                    continue;
                }
                $sections[$id] = PostContent::canvasSection($container, $simple);
            }

            return [$simple ? '' : PostContent::css($containers), $sections];
        });

        return response()->json([
            'responsiveCss' => $css,
            'customCss'     => '',
            'sections'      => (object) $sections,
            'ms'            => (int) round((microtime(true) - $start) * 1000),
        ]);
    }

    /**
     * انتشار پست از builder
     */
    public function publish(Post $post): JsonResponse
    {
        $post->update(['status' => 'published']);

        return response()->json(['success' => true, 'message' => 'منتشر شد']);
    }
}
