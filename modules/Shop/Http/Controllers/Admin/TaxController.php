<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\TaxClass;
use Modules\Shop\Models\TaxRate;

class TaxController extends Controller
{
    // ═══════════════════════════════════════════════════════════
    //  Tax Classes
    // ═══════════════════════════════════════════════════════════

    /** لیست کلاس‌های مالیاتی */
    public function index(): View
    {
        $classes = TaxClass::withCount('rates')->latest()->get();

        return view('shop::admin.tax.index', compact('classes'));
    }

    /** ذخیره کلاس مالیاتی جدید (Ajax-friendly) */
    public function storeClass(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:300'],
        ]);

        TaxClass::create($data);

        return redirect()->route('admin.shop.tax.index')
            ->with('success', 'کلاس مالیاتی ایجاد شد.');
    }

    /** به‌روزرسانی کلاس مالیاتی */
    public function updateClass(Request $request, TaxClass $taxClass): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:300'],
        ]);

        $taxClass->update($data);

        return redirect()->route('admin.shop.tax.index')
            ->with('success', 'کلاس مالیاتی به‌روزرسانی شد.');
    }

    /** حذف کلاس مالیاتی */
    public function destroyClass(TaxClass $taxClass): RedirectResponse
    {
        if ($taxClass->products()->exists()) {
            return back()->with('error', 'این کلاس مالیاتی به محصولاتی متصل است.');
        }

        $taxClass->delete();

        return redirect()->route('admin.shop.tax.index')
            ->with('success', 'کلاس مالیاتی حذف شد.');
    }

    // ═══════════════════════════════════════════════════════════
    //  Tax Rates
    // ═══════════════════════════════════════════════════════════

    /** فرم مدیریت نرخ‌های مالیاتی یک کلاس */
    public function rates(TaxClass $taxClass): View
    {
        $taxClass->loadMissing('rates');

        return view('shop::admin.tax.rates', compact('taxClass'));
    }

    /** ذخیره نرخ مالیاتی */
    public function storeRate(Request $request, TaxClass $taxClass): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'rate'        => ['required', 'numeric', 'min:0', 'max:100'],
            'country'     => ['nullable', 'string', 'max:5'],
            'province'    => ['nullable', 'string', 'max:60'],
            'city'        => ['nullable', 'string', 'max:60'],
            'is_compound' => ['boolean'],
            'priority'    => ['integer', 'min:1', 'max:99'],
            'is_active'   => ['boolean'],
        ]);

        $data['tax_class_id'] = $taxClass->id;
        $data['country']      = $data['country'] ?: 'IR';

        TaxRate::create($data);

        return redirect()->route('admin.shop.tax.rates', $taxClass)
            ->with('success', 'نرخ مالیاتی اضافه شد.');
    }

    /** به‌روزرسانی نرخ مالیاتی */
    public function updateRate(Request $request, TaxClass $taxClass, TaxRate $rate): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'rate'        => ['required', 'numeric', 'min:0', 'max:100'],
            'province'    => ['nullable', 'string', 'max:60'],
            'city'        => ['nullable', 'string', 'max:60'],
            'is_compound' => ['boolean'],
            'priority'    => ['integer', 'min:1', 'max:99'],
            'is_active'   => ['boolean'],
        ]);

        $rate->update($data);

        return redirect()->route('admin.shop.tax.rates', $taxClass)
            ->with('success', 'نرخ مالیاتی به‌روزرسانی شد.');
    }

    /** حذف نرخ مالیاتی */
    public function destroyRate(TaxClass $taxClass, TaxRate $rate): RedirectResponse
    {
        $rate->delete();

        return redirect()->route('admin.shop.tax.rates', $taxClass)
            ->with('success', 'نرخ مالیاتی حذف شد.');
    }
}
