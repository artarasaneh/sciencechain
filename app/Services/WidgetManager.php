<?php

namespace App\Services;

use App\Models\Widget;
use App\Models\WidgetZone;
use Illuminate\Support\Collection;

class WidgetManager
{
    /**
     * تمام ویجت‌های فعال یک zone را برمی‌گرداند
     */
    public function getZone(string $zone): Collection
    {
        $widgetZone = WidgetZone::where('name', $zone)->first();

        if (! $widgetZone) {
            return collect();
        }

        return $widgetZone->widgets()
            ->active()
            ->with(['items' => fn ($q) => $q->active()])
            ->get();
    }

    /**
     * تمام ویجت‌های یک zone را رندر کرده و HTML برمی‌گرداند
     */
    public function render(string $zone): string
    {
        $widgets = $this->getZone($zone);

        if ($widgets->isEmpty()) {
            return '';
        }

        // «سرعت و عملکرد ‹ Cache Widgets» (App\Support\WidgetCache)
        // تگ عنوان: ناحیه‌های footer-col-* = «عنوان ابزارک‌های فوتر»، بقیه = «عنوان ابزارک‌ها» (در کلید کش هم)
        $titleTag = \App\Support\SeoLabels::widgetTitleTag(str_starts_with($zone, 'footer-col') ? 'footer' : 'sidebar');

        return \App\Support\WidgetCache::render('zone:' . $zone . ':' . $titleTag, $widgets, fn () => view('widgets.zone', ['widgets' => $widgets, 'pbcTitleTag' => $titleTag])->render());
    }

    /**
     * zone های ستون فوتر (footer-col-*) که حداقل یک ویجت فعال دارند —
     * مرتب‌شده بر اساس پیشوند عددی نام (footer-col-1 .. footer-col-N)،
     * چون zone خودش ستون order ندارد.
     *
     * @return Collection<int, array{zone: WidgetZone, widgets: Collection}>
     */
    public function getFooterColumns(): Collection
    {
        return WidgetZone::where('name', 'like', 'footer-col-%')
            ->get()
            ->map(fn (WidgetZone $zone) => [
                'zone'    => $zone,
                'widgets' => $this->getZone($zone->name),
            ])
            ->filter(fn (array $column) => $column['widgets']->isNotEmpty())
            ->sortBy(function (array $column) {
                preg_match('/-(\d+)$/', $column['zone']->name, $matches);

                return isset($matches[1]) ? (int) $matches[1] : PHP_INT_MAX;
            })
            ->values();
    }

    /**
     * ستون‌های فوتر را در یک grid پویا رندر می‌کند — اگر همه zone ها خالی
     * باشند رشته خالی برمی‌گرداند (بدون هیچ markup ای)
     */
    public function renderFooterColumns(): string
    {
        $columns = $this->getFooterColumns();

        if ($columns->isEmpty()) {
            return '';
        }

        return view('widgets.footer-columns', compact('columns'))->render();
    }
}
