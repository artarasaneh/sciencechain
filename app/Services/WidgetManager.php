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

        return view('widgets.zone', compact('widgets'))->render();
    }
}
