@extends('multi-vendor::vendor.layouts.app')
@section('title', 'محصولات من')

@section('content')
<div class="p-6">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-xl font-bold text-gray-900">محصولات من</h1>
        <a href="{{ route('vendor.products.create') }}"
           class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">
            + محصول جدید
        </a>
    </div>

    @if(class_exists(\Livewire\Livewire::class))
        @livewire('vendor-product-list', ['vendor' => $vendor])
    @else
        {{-- Alpine fallback --}}
        <div x-data="{ search: '', status: '' }">
            <div class="bg-white rounded-xl shadow-sm p-4 mb-4 flex gap-3">
                <input type="text" x-model="search" placeholder="جستجو..."
                       class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <select x-model="status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <option value="">همه وضعیت‌ها</option>
                    <option value="published">منتشر شده</option>
                    <option value="draft">پیش‌نویس</option>
                </select>
            </div>

            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">محصول</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">قیمت</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">موجودی</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse(\Modules\Shop\Models\Product::where('seller_id', $vendor->user_id)->latest()->paginate(20) as $product)
                        <tr class="hover:bg-gray-50"
                            x-show="(!search || '{{ $product->title }}'.includes(search)) && (!status || '{{ $product->status }}' === status)">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if($product->mainImage)
                                    <img src="{{ Storage::url($product->mainImage->path) }}" class="w-10 h-10 rounded object-cover">
                                    @else
                                    <div class="w-10 h-10 bg-gray-100 rounded flex items-center justify-center text-gray-400 text-xs">بدون تصویر</div>
                                    @endif
                                    <span class="font-medium text-gray-900">{{ $product->title }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3">{{ number_format($product->price) }}</td>
                            <td class="px-4 py-3">
                                <span class="{{ $product->stock <= config('multi-vendor.low_stock_threshold', 5) ? 'text-amber-600' : 'text-gray-700' }}">
                                    {{ $product->stock }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs {{ $product->status === 'published' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">
                                    {{ $product->status === 'published' ? 'منتشر' : 'پیش‌نویس' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 flex gap-2 justify-end">
                                <a href="{{ route('vendor.products.edit', $product) }}"
                                   class="text-xs text-indigo-600 hover:underline">ویرایش</a>
                                <form method="POST" action="{{ route('vendor.products.destroy', $product) }}"
                                      onsubmit="return confirm('حذف شود؟')">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-rose-500 hover:underline">حذف</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">محصولی ندارید. اولین محصول را اضافه کنید!</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
