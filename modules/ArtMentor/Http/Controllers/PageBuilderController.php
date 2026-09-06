<?php

namespace Modules\ArtMentor\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PageBuilderController extends Controller
{
    /**
     * تبدیل محتوای متنی موجود به المان HTML در builder
     * اگر config خالی باشد ولی content متن داشته باشد،
     * یک container با یک HTML widget می‌سازیم — مثل Elementor
     */
    private function resolveBuilderConfig(Page $page): array
    {
        $config = $page->config;

        if (!empty($config['containers'])) {
            return $config;
        }

        // config !== null یعنی صفحه قبلاً در builder باز/ذخیره شده —
        // حتی اگر containers خالی باشد، این یعنی خالی بودن عمدی است،
        // نه اینکه صفحه هرگز builder را ندیده. فقط وقتی config هنوز
        // null است (صفحه هرگز touch نشده) legacy content تبدیل می‌شود.
        $content = $config === null ? trim($page->content ?? '') : '';
        if ($content !== '') {
            return [
                'version'    => '1.0',
                'containers' => [
                    [
                        'id'     => 'auto-content-' . $page->id,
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
                                'id'      => 'auto-text-' . $page->id,
                                'type'    => 'widget',
                                'widget'  => 'html',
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

        return ['version' => '1.0', 'containers' => []];
    }

    /**
     * نمایش ویرایشگر page builder برای صفحه داده‌شده
     */
    public function edit(Page $page): View
    {
        $builderConfig     = $this->resolveBuilderConfig($page);
        $builderTitle      = $page->title;
        $builderSaveUrl    = route('builder.save', $page);
        $builderPublishUrl = route('builder.publish', $page);
        $builderPreviewUrl = '/page/' . $page->slug;

        return view('artmentor::index', compact(
            'page',
            'builderConfig',
            'builderTitle',
            'builderSaveUrl',
            'builderPublishUrl',
            'builderPreviewUrl'
        ));
    }

    /**
     * رندر عمومی صفحه — همان منطق page.show، اما مستقل از Front\PageController
     */
    public function render(string $slug): View
    {
        $page = Page::where('slug', $slug)->firstOrFail();

        if (!empty($page->config['containers'])) {
            return view('artmentor::render', compact('page'));
        }

        abort_unless($page->status === 'published', 404);

        return view('frontend.page.show', compact('page'));
    }

    /**
     * ذخیره config کانتینرها
     */
    public function save(Request $request, Page $page): JsonResponse
    {
        $request->validate(['config' => 'required|array']);

        $config = $request->input('config');
        $config['containers'] = $this->normalizeWidths($config['containers'] ?? []);

        $page->update(['config' => $config]);

        return response()->json(['success' => true, 'message' => 'ذخیره شد']);
    }

    /**
     * تغییر وضعیت صفحه به منتشرشده
     */
    public function publish(Page $page): JsonResponse
    {
        $page->update(['status' => 'published']);

        return response()->json(['success' => true, 'message' => 'منتشر شد']);
    }

    /**
     * لیست دسته‌بندی‌های مطالب برای dropdown در تنظیمات المان‌های posts
     */
    public function postCategories(): JsonResponse
    {
        $categories = \App\Models\Category::orderBy('name')
            ->get(['id', 'name', 'slug']);

        return response()->json($categories);
    }

    /**
     * لیست فایل‌های رسانه برای media picker در builder
     * پارامتر type: image | video | all (پیش‌فرض: image)
     */
    public function mediaFiles(Request $request): JsonResponse
    {
        $type  = $request->get('type', 'image');
        $disk  = Storage::disk('public');

        $imageExts = 'jpg|jpeg|png|gif|webp|svg|bmp';
        $videoExts = 'mp4|webm|ogg|mov|avi|mkv';

        $pattern = match ($type) {
            'video' => "/\.({$videoExts})$/i",
            'all'   => "/\.({$imageExts}|{$videoExts})$/i",
            default => "/\.({$imageExts})$/i",
        };

        $files = collect($disk->allFiles('uploads'))
            ->filter(fn ($p) => ! preg_match('/_(thumb|medium)\.[a-z]+$/i', basename($p)))
            ->filter(fn ($p) => preg_match($pattern, $p))
            ->map(fn ($p) => [
                'url'  => $disk->url($p),
                'name' => basename($p),
                'type' => preg_match("/\.({$videoExts})$/i", $p) ? 'video' : 'image',
                'ts'   => $disk->lastModified($p),
            ])
            ->sortByDesc('ts')
            ->values()
            ->map(fn ($f) => ['url' => $f['url'], 'name' => $f['name'], 'type' => $f['type']]);

        return response()->json($files);
    }

    /**
     * آپلود فایل (تصویر یا ویدیو) به media library از builder media picker
     */
    public function mediaUpload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|max:102400|mimes:jpg,jpeg,png,gif,webp,svg,mp4,webm,ogg,mov',
        ]);

        $file     = $request->file('file');
        $ext      = strtolower($file->getClientOriginalExtension());
        $filename = now()->format('Ymd_His') . '_' . Str::uuid() . '.' . $ext;
        $path     = $file->storeAs('uploads/builder', $filename, 'public');

        return response()->json([
            'success' => true,
            'url'     => Storage::disk('public')->url($path),
            'name'    => $filename,
        ]);
    }

    /**
     * آپلود فایل (تصویر یا ویدیو) برای page builder
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|max:102400|mimes:jpg,jpeg,png,gif,webp,svg,mp4,webm,ogg,mov',
        ]);

        $file = $request->file('file');
        $type = in_array($file->getClientOriginalExtension(), ['mp4', 'webm', 'ogg', 'mov']) ? 'video' : 'image';
        $folder = 'uploads/builder/' . $type . 's';

        $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->move(real_public_path($folder), $filename);

        return response()->json([
            'success' => true,
            'url' => asset($folder . '/' . $filename),
        ]);
    }

    /**
     * نرمال‌سازی بازگشتی عرض ستون‌ها — مجموع ۱۰۰٪، دقت ۲ رقم اعشار، فقط واحد %
     */
    private function normalizeWidths(array $containers): array
    {
        foreach ($containers as &$container) {
            if (!empty($container['children']) && ($container['layout']['direction'] ?? '') === 'row') {
                $children    = &$container['children'];
                $rowChildren = array_filter($children, fn ($c) => ($c['layout']['width']['unit'] ?? '%') === '%');
                $total       = array_sum(array_map(fn ($c) => $c['layout']['width']['value'] ?? 0, $rowChildren));

                if ($total > 0 && abs($total - 100) > 0.5) {
                    foreach ($children as &$child) {
                        if (($child['layout']['width']['unit'] ?? '%') === '%') {
                            $child['layout']['width']['value'] = round(
                                ($child['layout']['width']['value'] / $total) * 100,
                                2
                            );
                        }
                    }
                    unset($child);
                }
            }

            if (!empty($container['children'])) {
                $container['children'] = $this->normalizeWidths($container['children']);
            }
        }

        return $containers;
    }
}
