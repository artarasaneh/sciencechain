<?php

namespace Modules\FlashSale\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\FlashSale\Models\FlashSale;
use Modules\FlashSale\Models\FlashSaleItem;
use Modules\Shop\Models\Product;

class FlashSaleAdminController extends Controller
{
    /** لیست همه حراج‌ها */
    public function index(): View
    {
        $sales = FlashSale::latest()->get();

        return view('flashsale::admin.index', compact('sales'));
    }

    /** فرم ساخت حراج جدید */
    public function create(): View
    {
        return view('flashsale::admin.create');
    }

    /** ذخیره حراج جدید */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title'            => 'required|string|max:255',
            'subtitle'         => 'nullable|string|max:255',
            'starts_at'        => 'required|date',
            'ends_at'          => 'required|date|after:starts_at',
            'is_active'        => 'nullable|boolean',
            'background_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $data['is_active']        = $request->boolean('is_active', true);
        $data['background_image'] = $request->hasFile('background_image')
            ? $this->uploadImage($request)
            : null;

        $sale = FlashSale::create($data);

        return redirect()->route('admin.flash-sale.edit', $sale)
            ->with('success', 'حراج ویژه با موفقیت ایجاد شد. اکنون محصولات را اضافه کنید.');
    }

    /** فرم ویرایش حراج + مدیریت محصولات */
    public function edit(FlashSale $sale): View
    {
        $sale->load(['items.product.mainImage']);
        $products = Product::where('status', 'published')->orderBy('title')->get(['id', 'title', 'price', 'sku']);

        return view('flashsale::admin.edit', compact('sale', 'products'));
    }

    /** به‌روزرسانی اطلاعات حراج */
    public function update(Request $request, FlashSale $sale): RedirectResponse
    {
        $data = $request->validate([
            'title'            => 'required|string|max:255',
            'subtitle'         => 'nullable|string|max:255',
            'starts_at'        => 'required|date',
            'ends_at'          => 'required|date|after:starts_at',
            'is_active'        => 'nullable|boolean',
            'background_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $data['is_active'] = $request->boolean('is_active', false);

        if ($request->hasFile('background_image')) {
            $this->deleteOldImage($sale->background_image);
            $data['background_image'] = $this->uploadImage($request);
        } else {
            unset($data['background_image']);
        }

        $sale->update($data);

        return redirect()->route('admin.flash-sale.edit', $sale)
            ->with('success', 'حراج با موفقیت به‌روزرسانی شد.');
    }

    /** حذف حراج */
    public function destroy(FlashSale $sale): RedirectResponse
    {
        $this->deleteOldImage($sale->background_image);
        $sale->delete();

        return redirect()->route('admin.flash-sale.index')
            ->with('success', 'حراج حذف شد.');
    }

    /** افزودن محصول به حراج */
    public function addProduct(Request $request, FlashSale $sale): RedirectResponse
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'sale_price' => 'required|integer|min:1',
        ]);

        FlashSaleItem::updateOrCreate(
            ['flash_sale_id' => $sale->id, 'product_id' => $request->product_id],
            ['sale_price' => $request->sale_price]
        );

        return redirect()->route('admin.flash-sale.edit', $sale)
            ->with('success', 'محصول به حراج اضافه شد.');
    }

    /** حذف محصول از حراج */
    public function removeProduct(FlashSale $sale, FlashSaleItem $item): RedirectResponse
    {
        abort_if($item->flash_sale_id !== $sale->id, 404);
        $item->delete();

        return redirect()->route('admin.flash-sale.edit', $sale)
            ->with('success', 'محصول از حراج حذف شد.');
    }

    /** نصب ماژول */
    public function install(): RedirectResponse
    {
        DB::table('flash_sale_settings')->updateOrInsert(
            ['key' => 'is_installed'],
            ['value' => '1', 'updated_at' => now()]
        );

        return redirect()->route('admin.flash-sale.index')
            ->with('success', 'ماژول حراج ویژه نصب و فعال شد.');
    }

    /** حذف نصب ماژول */
    public function uninstall(): RedirectResponse
    {
        DB::table('flash_sale_settings')->updateOrInsert(
            ['key' => 'is_installed'],
            ['value' => '0', 'updated_at' => now()]
        );

        return redirect()->route('admin.flash-sale.index')
            ->with('success', 'ماژول غیرفعال شد. داده‌ها حفظ شدند.');
    }

    /** آپلود تصویر پس‌زمینه */
    private function uploadImage(Request $request): string
    {
        $file = $request->file('background_image');
        $name = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $dest = real_public_path('uploads/flash-sale');

        if (! is_dir($dest)) {
            mkdir($dest, 0775, true);
        }

        $file->move($dest, $name);

        return $name;
    }

    /** حذف تصویر قدیمی از دیسک */
    private function deleteOldImage(?string $filename): void
    {
        if ($filename) {
            $path = real_public_path('uploads/flash-sale/' . $filename);
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }
}
