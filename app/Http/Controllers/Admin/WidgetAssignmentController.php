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
     * دیتای پنل «ابزارک‌ها»ی سفارشی‌سازی بوت‌استرپ — zoneهای واقعی فوتر
     * (`footer-col-%`) + `sidebar` + `offcanvas` (فیلتر پایین‌تر)، با
     * ویجت‌های واقعاً اختصاص‌یافته به هرکدوم. روی همون سیستم واقعی
     * Widget/WidgetZone کار می‌کنه، نه یک Setting تزئینی (دقیقاً همون
     * تصمیم قبلی برای پنل «فهرست‌ها»). zoneهای `header`/`footer-social`
     * در DB وجود دارن ولی عمداً از این فیلتر بیرون‌اند.
     */
    public function panelZones(): JsonResponse
    {
        $zones = WidgetZone::with(['widgets' => fn ($q) => $q->orderByPivot('order')])
            ->where(fn ($q) => $q->where('name', 'like', 'footer-col-%')->orWhere('name', 'sidebar')->orWhere('name', 'offcanvas')) // «سایدبار» صفحات وبلاگ + «بوم خاموش» هم
            ->orderBy('name')
            ->get()
            ->map(fn (WidgetZone $zone) => [
                'name' => $zone->name,
                'label' => $zone->label,
                'widgets' => $zone->widgets->map(fn (Widget $w) => [
                    'id' => $w->id,
                    'title' => $w->title,
                    'type' => $w->type,
                    'content' => $w->content,
                    // (object) نه [] — وقتی ستون واقعاً خالیه، باید توی JSON
                    // به‌شکل {} دربیاد نه []، وگرنه سمت JS یک آرایه‌ی خالیِ
                    // truthy می‌گیره (`[] || {}` در JS همون [] می‌مونه) و هر
                    // کلید بولینی که بعداً روش ست بشه از JSON.stringify گم
                    // می‌شه (چون فقط ایندکس عددی آرایه سریالایز می‌شه).
                    'settings' => (object) ($w->settings ?? []),
                    'is_active' => $w->is_active,
                ])->values(),
            ])
            ->values();

        return response()->json($zones);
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

    /**
     * کپی کامل یک ویجت (با تمام تنظیمات/محتوایش) دقیقاً زیر خودش در
     * همون zone — جایگزین دکمه‌ی قبلیِ «فعال/غیرفعال» در ردیف جمع‌شده‌ی
     * هر ویجت (طبق درخواست صریح کاربر که اون دکمه رو «صد در صد بی‌مصرف»
     * دونست). چون ویجت‌های نوع قدیمی‌تر (links/menu/...) آیتم‌هاشون رو
     * در جدول جدای widget_items نگه می‌دارن (نه توی ستون content مثل
     * about/ads/hours)، برای این‌که «کپی با تمام تنظیمات» واقعا برای هر
     * نوع ویجتی درست باشه، آیتم‌های فرزند هم صریحاً کپی می‌شن، نه فقط
     * خودِ ردیف Widget.
     */
    public function duplicate(WidgetZone $zone, Widget $widget): JsonResponse
    {
        $pivotOrder = $zone->widgets()->find($widget->id)?->pivot->order ?? 0;

        // جای خالی درست کن — هر ویجت دیگه‌ی همین zone که بعد از این یکی
        // میاد، یک واحد به عقب می‌ره تا کپی جدید دقیقا زیر اصلی بشینه.
        $zone->widgets()
            ->wherePivot('order', '>', $pivotOrder)
            ->get()
            ->each(fn (Widget $w) => $zone->widgets()->updateExistingPivot($w->id, ['order' => $w->pivot->order + 1]));

        $copy = $widget->replicate();
        $copy->save();

        foreach ($widget->items as $item) {
            $itemCopy = $item->replicate();
            $itemCopy->widget_id = $copy->id;
            $itemCopy->save();
        }

        $zone->widgets()->attach($copy->id, ['order' => $pivotOrder + 1]);

        return response()->json(['success' => true, 'widget' => [
            'id' => $copy->id,
            'title' => $copy->title,
            'type' => $copy->type,
            'content' => $copy->content,
            'settings' => (object) ($copy->settings ?? []),
            'is_active' => $copy->is_active,
        ]]);
    }
}
