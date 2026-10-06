@extends('admin.layouts.app')
@section('title', 'محصولات دستی — ' . $site->site_name)

@section('content')
<div class="p-6 space-y-5 max-w-6xl">
    <div class="flex items-center justify-between">
        <div>
            <a href="{{ route('admin.aggregator.sites.show', $site) }}" class="text-sm text-indigo-600">&larr; بازگشت به {{ $site->site_name }}</a>
            <h1 class="text-xl font-bold text-gray-900 mt-1">
                محصولات دستی — {{ $site->site_name }}
                @if ($site->is_primary_store)
                    <span class="px-2 py-0.5 rounded-full text-xs bg-indigo-100 text-indigo-700">فروشگاه اصلی</span>
                @endif
            </h1>
        </div>
        <a href="{{ route('admin.aggregator.manual-products.create', $site) }}"
           class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">+ محصول جدید</a>
    </div>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm rounded-lg px-4 py-3">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">تصویر</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">عنوان</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">قیمت</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">موجودی</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">نمایش عمومی</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($products as $product)
                <tr>
                    <td class="px-4 py-3">
                        @if ($product->image_url)
                            <img src="{{ $product->image_url }}" class="w-10 h-10 rounded object-cover">
                        @endif
                    </td>
                    <td class="px-4 py-3">{{ $product->title }}</td>
                    <td class="px-4 py-3">{{ number_format($product->price) }} تومان</td>
                    <td class="px-4 py-3">{{ $product->stock_status === 'instock' ? 'موجود' : 'ناموجود' }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 rounded-full text-xs font-medium {{ $product->is_visible ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                            {{ $product->is_visible ? 'فعال' : 'غیرفعال' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 flex items-center gap-3">
                        <a href="{{ route('admin.aggregator.manual-products.edit', [$site, $product]) }}" class="text-indigo-600 text-xs">ویرایش</a>
                        @if ($product->slug && $product->is_visible && $site->status === 'active')
                            <a href="{{ route('aggregator.products.show', $product->slug) }}" target="_blank" class="text-xs text-gray-500">مشاهده</a>
                        @endif
                        <form method="POST" action="{{ route('admin.aggregator.manual-products.destroy', [$site, $product]) }}"
                              onsubmit="return confirm('حذف این محصول؟')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-xs text-rose-600">حذف</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-6 text-center text-gray-400">هنوز محصولی ثبت نشده.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $products->links() }}
</div>
@endsection
