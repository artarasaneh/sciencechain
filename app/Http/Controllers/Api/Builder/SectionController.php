<?php

namespace App\Http\Controllers\Api\Builder;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\PageSection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SectionController extends Controller
{
    /**
     * افزودن section به صفحه
     */
    public function store(Request $request, Page $page): JsonResponse
    {
        $data = $request->validate([
            'settings' => 'nullable|array',
        ]);

        $maxOrder = $page->sections()->max('order_index') ?? -1;

        $section = $page->sections()->create([
            'order_index' => $maxOrder + 1,
            'settings'    => $data['settings'] ?? ['backgroundColor' => '#ffffff', 'paddingTop' => '40px', 'paddingBottom' => '40px'],
        ]);

        return response()->json(['success' => true, 'data' => $section, 'message' => 'سکشن اضافه شد.'], 201);
    }

    /**
     * به‌روزرسانی تنظیمات section
     */
    public function update(Request $request, PageSection $section): JsonResponse
    {
        $data = $request->validate([
            'settings'    => 'nullable|array',
            'order_index' => 'nullable|integer|min:0',
        ]);

        $section->update($data);

        return response()->json(['success' => true, 'data' => $section, 'message' => 'سکشن به‌روزرسانی شد.']);
    }

    /**
     * حذف section
     */
    public function destroy(PageSection $section): JsonResponse
    {
        $section->delete();

        return response()->json(['success' => true, 'message' => 'سکشن حذف شد.']);
    }

    /**
     * مرتب‌سازی مجدد sections
     */
    public function reorder(Request $request): JsonResponse
    {
        $items = $request->validate([
            'items'              => 'required|array',
            'items.*.id'         => 'required|integer|exists:page_sections,id',
            'items.*.order_index'=> 'required|integer|min:0',
        ])['items'];

        foreach ($items as $item) {
            PageSection::where('id', $item['id'])->update(['order_index' => $item['order_index']]);
        }

        return response()->json(['success' => true, 'message' => 'مرتب‌سازی ذخیره شد.']);
    }
}
