@extends('admin.layouts.app')

@section('title', 'محصولات')
@section('page-title', 'محصولات')

@section('content')

<div class="flex items-center justify-between mb-5">
    <p class="text-sm text-gray-500">مجموع {{ $products->total() }} محصول</p>
    <a href="{{ route('admin.products.create') }}"
       class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        محصول جدید
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-4 p-4">
    <form method="GET" action="{{ route('admin.products.index') }}" class="flex flex-wrap gap-3">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="جستجو در نام یا SKU..."
               class="flex-1 min-w-[180px] border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">

        <select name="status"
                class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">همه وضعیت‌ها</option>
            <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>منتشرشده</option>
            <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>پیش‌نویس</option>
            <option value="archived" {{ request('status') === 'archived' ? 'selected' : '' }}>آرشیو</option>
        </select>

        <button type="submit"
                class="bg-gray-800 hover:bg-gray-900 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
            جستجو
        </button>
        <a href="{{ route('admin.products.index') }}"
           class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium px-4 py-2 rounded-lg transition">
            پاک کردن
        </a>
    </form>
</div>

@if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 text-sm rounded-lg px-4 py-3 mb-4">
        {{ session('success') }}
    </div>
@endif

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-100">
            <tr>
                <th class="text-right px-4 py-3 font-medium text-gray-600 w-16">تصویر</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">نام محصول</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600 hidden lg:table-cell">قیمت</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600 hidden lg:table-cell">موجودی</th>
                <th class="text-right px-4 py-3 font-medium text-gray-600">وضعیت</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($products as $product)
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3">
                        @if($product->image)
                            <img src="{{ Storage::disk('public')->url($product->image) }}"
                                 alt="{{ $product->title }}"
                                 class="w-12 h-12 object-cover rounded-lg border border-gray-200">
                        @else
                            <div class="w-12 h-12 bg-gray-100 rounded-lg flex items-center justify-center">
                                <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                          d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-gray-900">{{ $product->title }}</div>
                        <div class="text-xs text-gray-400 mt-0.5">{{ $product->sku }}</div>
                        @if($product->gallery && count($product->gallery) > 0)
                            <span class="text-xs text-blue-500">{{ count($product->gallery) }} تصویر گالری</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 hidden lg:table-cell">
                        @if($product->compare_price && $product->compare_price > $product->price)
                            <div class="text-green-600 font-medium">{{ number_format($product->price) }} ت</div>
                            <div class="text-xs text-gray-400 line-through">{{ number_format($product->compare_price) }} ت</div>
                        @else
                            <div class="text-gray-800 font-medium">{{ number_format($product->price) }} ت</div>
                        @endif
                    </td>
                    <td class="px-4 py-3 hidden lg:table-cell">
                        <span class="{{ $product->stock > 0 ? 'text-gray-800' : 'text-red-500' }} font-medium">
                            {{ $product->stock }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        @if($product->status === 'published')
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">منتشر</span>
                        @elseif($product->status === 'draft')
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-700">پیش‌نویس</span>
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500">آرشیو</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2 justify-end">
                            <a href="{{ route('admin.products.edit', $product) }}"
                               class="text-blue-600 hover:text-blue-800 text-xs font-medium">ویرایش</a>
                            <form method="POST" action="{{ route('admin.products.destroy', $product) }}"
                                  onsubmit="return confirm('محصول «{{ $product->title }}» حذف شود؟')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-500 hover:text-red-700 text-xs font-medium">حذف</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-10 text-center text-gray-400 text-sm">محصولی یافت نشد.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if($products->hasPages())
        <div class="px-4 py-3 border-t border-gray-100">
            {{ $products->links() }}
        </div>
    @endif
</div>

@endsection
