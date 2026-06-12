<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Widget;
use App\Models\WidgetZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WidgetAssignmentController extends Controller
{
    /**
     * صفحه اختصاص ویجت به zone ها
     */
    public function index(): View
    {
        $zones   = WidgetZone::with(['widgets' => fn ($q) => $q->orderByPivot('order')])->orderBy('name')->get();
        $widgets = Widget::orderBy('title')->get();

        return view('admin.widgets.assignments', compact('zones', 'widgets'));
    }

    /**
     * اختصاص ویجت به یک zone — JSON
     */
    public function assign(Request $request, WidgetZone $zone): JsonResponse
    {
        $request->validate(['widget_id' => ['required', 'exists:widgets,id']]);

        $maxOrder = $zone->widgets()->max('widget_zone_assignments.order') ?? 0;

        $zone->widgets()->syncWithoutDetaching([
            $request->widget_id => ['order' => $maxOrder + 1],
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * حذف ویجت از zone — JSON
     */
    public function unassign(WidgetZone $zone, Widget $widget): JsonResponse
    {
        $zone->widgets()->detach($widget->id);

        return response()->json(['success' => true]);
    }

    /**
     * تغییر وضعیت فعال/غیرفعال ویجت — JSON
     */
    public function toggleActive(Request $request, Widget $widget): JsonResponse
    {
        $widget->update(['is_active' => ! $widget->is_active]);

        return response()->json(['success' => true, 'is_active' => $widget->is_active]);
    }
}
