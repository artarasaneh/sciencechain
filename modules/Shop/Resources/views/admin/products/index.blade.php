@extends('admin.layouts.app')

@section('title', 'محصولات')
@section('page-title', 'مدیریت محصولات')

@section('content')

@php
    /* ستون‌های زبان (مثل Polylang/Botble): هر محصول یک ردیف به زبان انتخاب‌شده‌ی فهرست
       (کنترلر با AdminListLanguage محدودش می‌کند) و یک ستون به ازای هر زبان با ✓/✎/+.
       خانواده‌ها یک‌بار برای کل صفحه خوانده می‌شوند — `familiesFor()` سه کوئری
       می‌زند، در حالی که `family()` به ازای هر ردیف دو تا. */
    $trxOn = module_active('translation')
        && view()->exists('translation::list-head')
        && \Modules\Translation\Support\Locales::all()->count() > 1;
    $trxFamilies = $trxOn
        ? \Modules\Translation\Support\TranslationLinks::familiesFor($products->getCollection())
        : [];
@endphp

{{-- نوار ابزار --}}
<div class="flex items-center justify-between mb-5">
    <form method="GET" class="flex flex-wrap gap-2">
        <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
               placeholder="جستجو در عنوان، کد..."
               class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 w-52">

        <select name="status" class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">همه وضعیت‌ها</option>
            @foreach($statuses as $key => $label)
                <option value="{{ $key }}" {{ ($filters['status'] ?? '') === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>

        <select name="category_id" class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">همه دسته‌بندی‌ها</option>
            @foreach($categories as $id => $name)
                <option value="{{ $id }}" {{ ($filters['category_id'] ?? '') == $id ? 'selected' : '' }}>{{ $name }}</option>
            @endforeach
        </select>

        {{-- زبان فهرست (ماژول چندزبانگی) با «فیلتر» گم نشود --}}
        @if($trxOn && request()->filled('lang'))
            <input type="hidden" name="lang" value="{{ request('lang') }}">
        @endif

        <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-4 py-2 rounded-lg transition">
            فیلتر
        </button>
        <a href="{{ route('admin.shop.products.index') }}" class="text-sm text-gray-400 hover:text-gray-600 py-2">پاک‌کردن</a>
    </form>

    <a href="{{ route('admin.shop.products.create') }}"
       class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        محصول جدید
    </a>
</div>

{{-- زبان فهرست: بیرون از حالت «خالی» تا از زبانی بی‌محصول بشود برگشت --}}
@if($trxOn && view()->exists('translation::list-locale-tabs'))
    <div class="flex flex-wrap items-center gap-3 mb-3">
        <p class="text-sm text-gray-500">مجموع {{ number_format($products->total()) }} محصول</p>
        @include('translation::list-locale-tabs')
    </div>
@endif

{{-- جدول --}}
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    @if($products->isEmpty())
        <div class="p-12 text-center">
            <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
            </svg>
            <p class="text-gray-400 text-sm">محصولی یافت نشد.</p>
            <a href="{{ route('admin.shop.products.create') }}" class="mt-3 inline-block text-blue-600 text-sm hover:underline">اولین محصول را اضافه کنید</a>
        </div>
    @else
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-100 bg-gray-50 text-xs text-gray-500">
                    <th class="text-right px-4 py-3 font-medium w-12"></th>
                    <th class="text-right px-4 py-3 font-medium">محصول</th>
                    <th class="text-right px-4 py-3 font-medium">قیمت</th>
                    <th class="text-right px-4 py-3 font-medium">موجودی</th>
                    <th class="text-right px-4 py-3 font-medium">دسته‌بندی</th>
                    <th class="text-right px-4 py-3 font-medium">وضعیت</th>
                    @if($trxOn)
                        @include('translation::list-head')
                    @endif
                    <th class="text-right px-4 py-3 font-medium w-28">عملیات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($products as $product)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-4 py-3">
                            <img src="{{ $product->main_image_url }}"
                                 alt="{{ $product->title }}"
                                 class="w-10 h-10 rounded-lg object-cover border border-gray-100">
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-800 text-right" dir="auto">{{ $product->title }}</div>
                            <div class="text-xs text-gray-400 mt-0.5 font-mono">{{ $product->sku ?: '—' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-800">{{ number_format($product->price) }}</div>
                            @if($product->compare_price)
                                <div class="text-xs text-gray-400 line-through">{{ number_format($product->compare_price) }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($product->stock_status === 'in_stock')
                                <span class="text-green-600 font-medium">{{ $product->stock }}</span>
                            @elseif($product->stock_status === 'out_of_stock')
                                <span class="text-red-500 text-xs font-medium">ناموجود</span>
                            @else
                                <span class="text-yellow-600 text-xs">پیش‌سفارش</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-500">
                            {{ $product->categories->pluck('name')->implode('، ') ?: '—' }}
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $statusMap = [
                                    'published' => ['bg-green-50 text-green-700', 'منتشر'],
                                    'draft'     => ['bg-gray-100 text-gray-600', 'پیش‌نویس'],
                                    'archived'  => ['bg-red-50 text-red-600', 'آرشیو'],
                                ];
                                [$cls, $lbl] = $statusMap[$product->status] ?? ['bg-gray-100 text-gray-500', $product->status];
                            @endphp
                            <span class="inline-block {{ $cls }} text-xs font-medium px-2 py-0.5 rounded-full">{{ $lbl }}</span>
                            @if($product->is_featured)
                                <span class="inline-block bg-yellow-50 text-yellow-600 text-xs font-medium px-2 py-0.5 rounded-full mr-1">ویژه</span>
                            @endif
                        </td>
                        @if($trxOn)
                            @include('translation::list-cells', ['model' => $product, 'type' => 'product', 'families' => $trxFamilies])
                        @endif
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.shop.products.edit', $product) }}"
                                   class="text-blue-600 hover:text-blue-800 text-xs font-medium">ویرایش</a>
                                <a href="{{ route('admin.shop.products.barcode', $product) }}"
                                   class="text-purple-600 hover:text-purple-800 text-xs font-medium">بارکد</a>
                                <form method="POST" action="{{ route('admin.shop.products.destroy', $product) }}"
                                      id="del-product-{{ $product->id }}"
                                      onsubmit="return confirm('محصول «{{ $product->title }}» حذف شود؟')">
                                    @csrf @method('DELETE')
                                </form>
                                <button type="submit" form="del-product-{{ $product->id }}"
                                        class="text-red-500 hover:text-red-700 text-xs">حذف</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="px-4 py-3 border-t border-gray-100">
            {{ $products->links() }}
        </div>
    @endif
</div>

@endsection
