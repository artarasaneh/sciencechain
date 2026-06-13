<?php

namespace App\Http\Controllers\Api\Builder;

use App\Http\Controllers\Controller;
use App\Models\PageElement;
use App\Models\PageSection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ElementController extends Controller
{
    /** پیش‌فرض‌های content و settings برای هر نوع المان */
    private const DEFAULTS = [
        'text' => [
            'content'  => ['html' => '<p>متن خود را اینجا بنویسید</p>', 'tag' => 'p'],
            'settings' => ['fontSize' => '16px', 'color' => '#333333', 'textAlign' => 'right', 'fontWeight' => 'normal', 'lineHeight' => '1.8'],
        ],
        'image' => [
            'content'  => ['src' => '', 'alt' => '', 'caption' => ''],
            'settings' => ['width' => '100%', 'height' => 'auto', 'borderRadius' => '0px', 'objectFit' => 'cover'],
        ],
        'button' => [
            'content'  => ['label' => 'اینجا کلیک کنید', 'url' => '#', 'target' => '_self'],
            'settings' => ['backgroundColor' => '#3B82F6', 'color' => '#ffffff', 'padding' => '12px 24px', 'borderRadius' => '6px', 'fontSize' => '16px'],
        ],
        'grid' => [
            'content'  => ['columns' => 2, 'children' => []],
            'settings' => ['gap' => '16px', 'columnWidths' => ['50%', '50%']],
        ],
    ];

    /**
     * افزودن element به section
     */
    public function store(Request $request, PageSection $section): JsonResponse
    {
        $data = $request->validate([
            'type'     => 'required|in:text,image,button,grid',
            'content'  => 'nullable|array',
            'settings' => 'nullable|array',
        ]);

        $defaults = self::DEFAULTS[$data['type']];
        $maxOrder = $section->elements()->max('order_index') ?? -1;

        $element = $section->elements()->create([
            'type'        => $data['type'],
            'order_index' => $maxOrder + 1,
            'content'     => $data['content'] ?? $defaults['content'],
            'settings'    => $data['settings'] ?? $defaults['settings'],
        ]);

        return response()->json(['success' => true, 'data' => $element, 'message' => 'المان اضافه شد.'], 201);
    }

    /**
     * به‌روزرسانی element
     */
    public function update(Request $request, PageElement $element): JsonResponse
    {
        $data = $request->validate([
            'content'     => 'nullable|array',
            'settings'    => 'nullable|array',
            'order_index' => 'nullable|integer|min:0',
        ]);

        $element->update($data);

        return response()->json(['success' => true, 'data' => $element, 'message' => 'المان به‌روزرسانی شد.']);
    }

    /**
     * حذف element
     */
    public function destroy(PageElement $element): JsonResponse
    {
        $element->delete();

        return response()->json(['success' => true, 'message' => 'المان حذف شد.']);
    }

    /**
     * مرتب‌سازی مجدد elements
     */
    public function reorder(Request $request): JsonResponse
    {
        $items = $request->validate([
            'items'              => 'required|array',
            'items.*.id'         => 'required|integer|exists:page_elements,id',
            'items.*.order_index'=> 'required|integer|min:0',
        ])['items'];

        foreach ($items as $item) {
            PageElement::where('id', $item['id'])->update(['order_index' => $item['order_index']]);
        }

        return response()->json(['success' => true, 'message' => 'مرتب‌سازی ذخیره شد.']);
    }

    /**
     * آپلود تصویر برای image element
     */
    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate(['image' => 'required|image|max:5120']);

        $path = $request->file('image')->store('builder', 'public');

        return response()->json(['success' => true, 'data' => ['url' => asset('storage/' . $path)]]);
    }
}
