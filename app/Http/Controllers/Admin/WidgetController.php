<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWidgetItemRequest;
use App\Http\Requests\StoreWidgetRequest;
use App\Http\Requests\UpdateWidgetRequest;
use App\Models\Widget;
use App\Models\WidgetItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WidgetController extends Controller
{
    /**
     * لیست ویجت‌ها با آیتم‌هایشان
     */
    public function index(): View
    {
        $widgets = Widget::withCount('items')->orderBy('order')->orderBy('title')->get();

        return view('admin.widgets.index', compact('widgets'));
    }

    /**
     * فرم ساخت ویجت جدید
     */
    public function create(): View
    {
        return view('admin.widgets.create');
    }

    /**
     * ذخیره ویجت جدید
     */
    public function store(StoreWidgetRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        if ($data['type'] === 'social') {
            $data['content'] = $this->buildSocialContent($data['social'] ?? []);
        }
        unset($data['social']);

        Widget::create($data);

        return redirect()->route('admin.widgets.index')
            ->with('success', 'ویجت با موفقیت ایجاد شد.');
    }

    /**
     * فرم ویرایش ویجت + مدیریت آیتم‌ها
     */
    public function edit(Widget $widget): View
    {
        $widget->load(['items' => fn ($q) => $q->orderBy('order')]);

        return view('admin.widgets.edit', compact('widget'));
    }

    /**
     * بروزرسانی ویجت
     */
    public function update(UpdateWidgetRequest $request, Widget $widget): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        if ($data['type'] === 'social') {
            $data['content'] = $this->buildSocialContent($data['social'] ?? []);
        }
        unset($data['social']);

        $widget->update($data);

        return redirect()->route('admin.widgets.edit', $widget)
            ->with('success', 'ویجت بروزرسانی شد.');
    }

    /**
     * تبدیل ردیف‌های شبکه اجتماعی به JSON مرتب — پاک‌سازی HTML و حذف ردیف‌های بدون URL
     *
     * @param array<int, array<string, mixed>> $rows
     */
    private function buildSocialContent(array $rows): string
    {
        $clean = [];

        foreach ($rows as $row) {
            $url = trim(strip_tags($row['url'] ?? ''));

            if ($url === '') {
                continue;
            }

            $clean[] = [
                'icon'  => trim(strip_tags($row['icon'] ?? '')),
                'label' => trim(strip_tags($row['label'] ?? '')),
                'url'   => $url,
            ];
        }

        return json_encode($clean, JSON_UNESCAPED_UNICODE);
    }

    /**
     * حذف ویجت (آیتم‌ها cascade حذف می‌شوند)
     */
    public function destroy(Widget $widget): RedirectResponse
    {
        $widget->delete();

        return redirect()->route('admin.widgets.index')
            ->with('success', 'ویجت حذف شد.');
    }

    // -------------------------------------------------------------------------
    // Widget Items — AJAX endpoints
    // -------------------------------------------------------------------------

    /**
     * مرتب‌سازی مجدد آیتم‌ها — JSON
     */
    public function reorderItems(Request $request, Widget $widget): JsonResponse
    {
        $ids = $request->input('ids', []);
        foreach ($ids as $order => $id) {
            $widget->items()->where('id', (int) $id)->update(['order' => $order + 1]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * افزودن آیتم جدید به ویجت — JSON
     */
    public function storeItem(StoreWidgetItemRequest $request, Widget $widget): JsonResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);
        $data['order'] = $widget->items()->max('order') + 1;

        $item = $widget->items()->create($data);

        return response()->json(['success' => true, 'item' => $item]);
    }

    /**
     * ویرایش آیتم — JSON
     */
    public function updateItem(StoreWidgetItemRequest $request, Widget $widget, WidgetItem $item): JsonResponse
    {
        abort_if($item->widget_id !== $widget->id, 404);

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $item->update($data);

        return response()->json(['success' => true, 'item' => $item->fresh()]);
    }

    /**
     * حذف آیتم — JSON
     */
    public function destroyItem(Widget $widget, WidgetItem $item): JsonResponse
    {
        abort_if($item->widget_id !== $widget->id, 404);

        $item->delete();

        return response()->json(['success' => true]);
    }
}
