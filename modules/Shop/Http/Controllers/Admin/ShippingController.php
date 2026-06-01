<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\ShippingMethod;
use Modules\Shop\Models\ShippingZone;

class ShippingController extends Controller
{
    // ═══════════════════════════════════════════════════════════
    //  Shipping Zones
    // ═══════════════════════════════════════════════════════════

    /** لیست مناطق ارسال */
    public function zonesIndex(): View
    {
        $zones = ShippingZone::withCount('methods')->latest()->paginate(20);

        return view('shop::admin.shipping.zones.index', compact('zones'));
    }

    /** فرم ایجاد منطقه */
    public function zonesCreate(): View
    {
        return view('shop::admin.shipping.zones.create');
    }

    /** ذخیره منطقه جدید */
    public function zonesStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:100'],
            'countries' => ['nullable', 'array'],
            'provinces' => ['nullable', 'array'],
            'cities'    => ['nullable', 'array'],
            'is_active' => ['boolean'],
        ]);

        // تبدیل رشته‌های چندخطی به آرایه
        $data['provinces'] = $this->textToArray($request->input('provinces_text', ''));
        $data['cities']    = $this->textToArray($request->input('cities_text', ''));

        ShippingZone::create($data);

        return redirect()->route('admin.shop.shipping.zones.index')
            ->with('success', 'منطقه ارسال ایجاد شد.');
    }

    /** فرم ویرایش منطقه */
    public function zonesEdit(ShippingZone $zone): View
    {
        $zone->loadMissing('methods');

        return view('shop::admin.shipping.zones.edit', compact('zone'));
    }

    /** به‌روزرسانی منطقه */
    public function zonesUpdate(Request $request, ShippingZone $zone): RedirectResponse
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:100'],
            'is_active' => ['boolean'],
        ]);

        $data['provinces'] = $this->textToArray($request->input('provinces_text', ''));
        $data['cities']    = $this->textToArray($request->input('cities_text', ''));

        $zone->update($data);

        return redirect()->route('admin.shop.shipping.zones.index')
            ->with('success', 'منطقه ارسال به‌روزرسانی شد.');
    }

    /** حذف منطقه */
    public function zonesDestroy(ShippingZone $zone): RedirectResponse
    {
        if ($zone->methods()->exists()) {
            return back()->with('error', 'ابتدا روش‌های ارسال این منطقه را حذف کنید.');
        }

        $zone->delete();

        return redirect()->route('admin.shop.shipping.zones.index')
            ->with('success', 'منطقه ارسال حذف شد.');
    }

    // ═══════════════════════════════════════════════════════════
    //  Shipping Methods
    // ═══════════════════════════════════════════════════════════

    /** لیست روش‌های ارسال */
    public function methodsIndex(): View
    {
        $methods = ShippingMethod::with('zone')->orderBy('order')->paginate(30);

        return view('shop::admin.shipping.methods.index', compact('methods'));
    }

    /** فرم ایجاد روش ارسال */
    public function methodsCreate(): View
    {
        $zones = ShippingZone::active()->get();

        return view('shop::admin.shipping.methods.create', compact('zones'));
    }

    /** ذخیره روش ارسال */
    public function methodsStore(Request $request): RedirectResponse
    {
        $data = $request->validate($this->methodRules());

        ShippingMethod::create($data);

        return redirect()->route('admin.shop.shipping.methods.index')
            ->with('success', 'روش ارسال ایجاد شد.');
    }

    /** فرم ویرایش روش ارسال */
    public function methodsEdit(ShippingMethod $method): View
    {
        $zones = ShippingZone::active()->get();

        return view('shop::admin.shipping.methods.edit', compact('method', 'zones'));
    }

    /** به‌روزرسانی روش ارسال */
    public function methodsUpdate(Request $request, ShippingMethod $method): RedirectResponse
    {
        $data = $request->validate($this->methodRules());

        $method->update($data);

        return redirect()->route('admin.shop.shipping.methods.index')
            ->with('success', 'روش ارسال به‌روزرسانی شد.');
    }

    /** حذف روش ارسال */
    public function methodsDestroy(ShippingMethod $method): RedirectResponse
    {
        $method->delete();

        return redirect()->route('admin.shop.shipping.methods.index')
            ->with('success', 'روش ارسال حذف شد.');
    }

    // ─── Helpers ────────────────────────────────────────────────────────────────

    /** قوانین اعتبارسنجی روش ارسال */
    private function methodRules(): array
    {
        return [
            'zone_id'                   => ['required', 'exists:shipping_zones,id'],
            'name'                      => ['required', 'string', 'max:100'],
            'description'               => ['nullable', 'string', 'max:500'],
            'carrier'                   => ['nullable', 'string', 'max:100'],
            'type'                      => ['required', 'in:flat,weight,cart_total,free'],
            'cost'                      => ['required', 'integer', 'min:0'],
            'free_shipping_threshold'   => ['nullable', 'integer', 'min:0'],
            'min_weight'                => ['nullable', 'numeric', 'min:0'],
            'max_weight'                => ['nullable', 'numeric', 'min:0'],
            'min_order'                 => ['nullable', 'integer', 'min:0'],
            'max_order'                 => ['nullable', 'integer', 'min:0'],
            'estimated_days_min'        => ['required', 'integer', 'min:1'],
            'estimated_days_max'        => ['required', 'integer', 'min:1'],
            'is_active'                 => ['boolean'],
            'order'                     => ['integer', 'min:0'],
        ];
    }

    /** تبدیل متن چندخطی به آرایه */
    private function textToArray(string $text): array
    {
        return array_filter(
            array_map('trim', explode("\n", $text)),
            fn ($v) => $v !== ''
        );
    }
}
