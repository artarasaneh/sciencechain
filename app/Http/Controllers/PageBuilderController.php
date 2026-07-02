<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageBuilderController extends Controller
{
    /**
     * نمایش ویرایشگر page builder برای صفحه داده‌شده
     */
    public function edit(Page $page): View
    {
        return view('builder.index', compact('page'));
    }

    /**
     * رندر عمومی صفحه — همان منطق page.show، اما مستقل از Front\PageController
     */
    public function render(string $slug): View
    {
        $page = Page::where('slug', $slug)->firstOrFail();

        if (!empty($page->config['containers'])) {
            return view('builder.render', compact('page'));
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
        $file->move(public_path($folder), $filename);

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
