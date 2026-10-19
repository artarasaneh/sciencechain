<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWidgetZoneRequest;
use App\Http\Requests\UpdateWidgetZoneRequest;
use App\Models\WidgetZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WidgetZoneController extends Controller
{
    /**
     * لیست تمام zone ها
     */
    public function index(): View
    {
        $zones = WidgetZone::withCount('widgets')->orderBy('name')->get();

        return view('admin.widgets.zones.index', compact('zones'));
    }

    /**
     * فرم ساخت zone جدید
     */
    public function create(): View
    {
        return view('admin.widgets.zones.create');
    }

    /**
     * ذخیره zone جدید
     */
    public function store(StoreWidgetZoneRequest $request): RedirectResponse
    {
        WidgetZone::create($request->validated());

        return redirect()->route('admin.widget-zones.index')
            ->with('success', 'Zone با موفقیت ایجاد شد.');
    }

    /**
     * فرم ویرایش zone
     */
    public function edit(WidgetZone $widgetZone): View
    {
        return view('admin.widgets.zones.edit', compact('widgetZone'));
    }

    /**
     * بروزرسانی zone
     */
    public function update(UpdateWidgetZoneRequest $request, WidgetZone $widgetZone): RedirectResponse
    {
        // کلید name را نمی‌توان ویرایش کرد (FK در assignments)
        $widgetZone->update($request->only(['label', 'description']));

        return redirect()->route('admin.widget-zones.index')
            ->with('success', 'Zone با موفقیت بروزرسانی شد.');
    }

    /**
     * حذف zone
     */
    public function destroy(WidgetZone $widgetZone): RedirectResponse
    {
        $widgetZone->delete();

        return redirect()->route('admin.widget-zones.index')
            ->with('success', 'Zone حذف شد.');
    }
}
