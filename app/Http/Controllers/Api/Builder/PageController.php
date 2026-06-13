<?php

namespace App\Http\Controllers\Api\Builder;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PageController extends Controller
{
    /**
     * لیست همه صفحات
     */
    public function index(): JsonResponse
    {
        $pages = Page::select(['id', 'title', 'slug', 'status', 'created_at', 'updated_at'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['success' => true, 'data' => $pages]);
    }

    /**
     * ایجاد صفحه جدید
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title'            => 'required|string|max:255',
            'slug'             => 'nullable|string|max:255|unique:pages,slug',
            'status'           => 'in:draft,published',
            'meta_title'       => 'nullable|string|max:60',
            'meta_description' => 'nullable|string|max:160',
        ]);

        $data['status'] = $data['status'] ?? 'draft';
        $data['content'] = '';

        $page = Page::create($data);

        return response()->json(['success' => true, 'data' => $page, 'message' => 'صفحه ایجاد شد.'], 201);
    }

    /**
     * نمایش یک صفحه با sections و elements
     */
    public function show(Page $page): JsonResponse
    {
        $page->load(['sections.elements']);

        return response()->json(['success' => true, 'data' => $page]);
    }

    /**
     * به‌روزرسانی متادیتای صفحه
     */
    public function update(Request $request, Page $page): JsonResponse
    {
        $data = $request->validate([
            'title'            => 'sometimes|string|max:255',
            'slug'             => 'sometimes|string|max:255|unique:pages,slug,' . $page->id,
            'status'           => 'sometimes|in:draft,published',
            'meta_title'       => 'nullable|string|max:60',
            'meta_description' => 'nullable|string|max:160',
        ]);

        $page->update($data);

        return response()->json(['success' => true, 'data' => $page, 'message' => 'صفحه به‌روزرسانی شد.']);
    }

    /**
     * حذف صفحه
     */
    public function destroy(Page $page): JsonResponse
    {
        $page->delete();

        return response()->json(['success' => true, 'message' => 'صفحه حذف شد.']);
    }

    /**
     * انتشار صفحه
     */
    public function publish(Page $page): JsonResponse
    {
        $page->update(['status' => 'published']);

        return response()->json(['success' => true, 'data' => $page, 'message' => 'صفحه منتشر شد.']);
    }
}
