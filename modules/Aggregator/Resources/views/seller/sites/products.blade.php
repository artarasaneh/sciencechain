@extends('aggregator::seller.layouts.app')

@section('content')
<a href="{{ route('aggregator.sites.index') }}" class="text-sm text-indigo-600 mb-4 inline-block">&larr; بازگشت به سایت‌ها</a>

<h2 class="text-lg font-semibold text-gray-900 mb-1">محصولات {{ $site->site_name }}</h2>
<p class="text-sm text-gray-500 mb-4">
    فقط محصولاتی که «نمایش عمومی» آن‌ها فعال باشد، در فروشگاه TouchVitrine (
    <a href="{{ route('aggregator.products.index') }}" class="text-indigo-600" target="_blank">/products</a>
    ) دیده می‌شوند — البته فقط وقتی وضعیت کل سایت هم «فعال» باشد.
</p>

<div class="bg-white rounded-xl shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-right font-medium text-gray-600">تصویر</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">عنوان</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">قیمت</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">نمایش عمومی</th>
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
                <td class="px-4 py-3">
                    <form method="POST" action="{{ route('aggregator.sites.products.toggle-visibility', [$site, $product]) }}">
                        @csrf
                        <button type="submit"
                                class="px-3 py-1 rounded-full text-xs font-medium {{ $product->is_visible ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                            {{ $product->is_visible ? '✓ نمایش داده می‌شود' : 'پنهان است' }}
                        </button>
                    </form>
                </td>
            </tr>
            @empty
            <tr><td colspan="4" class="px-4 py-6 text-center text-gray-400">هنوز محصولی وارد نشده.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $products->links() }}
</div>
@endsection
