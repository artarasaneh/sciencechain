<?php

namespace Modules\ArtMentor\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
        if (!empty($data['containers'])) {
            $data['containers'] = $this->migrateHtmlToRichtext($data['containers']);
            return $data;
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
            'builderPreviewUrl'
        ));
    }

    /**
     * ذخیره builder_data پست
     */
    public function save(Request $request, Post $post): JsonResponse
    {
        $request->validate(['config' => 'required|array']);

        $post->update(['builder_data' => $request->input('config')]);

        return response()->json(['success' => true, 'message' => 'ذخیره شد']);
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
