{{-- Livewire component: VendorProductList --}}
<div>
    <div class="flex gap-3 mb-4">
        <input wire:model.live.debounce.300ms="search" type="text"
               placeholder="جستجو در محصولات..."
               class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm">
        <select wire:model.live="status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <option value="">همه وضعیت‌ها</option>
            <option value="published">منتشر شده</option>
            <option value="draft">پیش‌نویس</option>
            <option value="archived">آرشیو</option>
        </select>
    </div>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600 cursor-pointer" wire:click="sort('title')">
                        محصول @if($sortBy === 'title'){{ $sortDir === 'asc' ? '▲' : '▼' }}@endif
                    </th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600 cursor-pointer" wire:click="sort('price')">
                        قیمت @if($sortBy === 'price'){{ $sortDir === 'asc' ? '▲' : '▼' }}@endif
                    </th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">موجودی</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($products as $product)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $product->title }}</td>
                    <td class="px-4 py-3">{{ number_format($product->price) }}</td>
                    <td class="px-4 py-3 {{ $product->stock <= 5 ? 'text-amber-600 font-semibold' : 'text-gray-700' }}">
                        {{ $product->stock }}
                    </td>
                    <td class="px-4 py-3">
                        <button wire:click="toggleStatus({{ $product->id }})"
                                class="px-2 py-0.5 rounded-full text-xs {{ $product->status === 'published' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' }} hover:opacity-75 transition">
                            {{ $product->status === 'published' ? 'منتشر' : 'پیش‌نویس' }}
                        </button>
                    </td>
                    <td class="px-4 py-3 flex gap-2 justify-end">
                        <a href="{{ route('vendor.products.edit', $product) }}" class="text-xs text-indigo-600 hover:underline">ویرایش</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">
                    @if($search) نتیجه‌ای برای "{{ $search }}" یافت نشد @else هیچ محصولی ندارید @endif
                </td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-4 py-3">{{ $products->links() }}</div>
    </div>

    <div wire:loading class="fixed bottom-4 left-4 bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm shadow">
        در حال بارگذاری...
    </div>
</div>
