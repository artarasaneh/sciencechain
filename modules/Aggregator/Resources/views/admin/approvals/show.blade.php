@extends('admin.layouts.app')
@section('title', 'محصولات — ' . $site->site_name)

@section('content')
<div class="p-6 space-y-5 max-w-5xl">
    <a href="{{ route('admin.aggregator.sites.index') }}" class="text-sm text-indigo-600">&larr; بازگشت</a>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm rounded-lg px-4 py-3">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm p-6 space-y-2">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-bold text-gray-900">{{ $site->site_name }}</h1>
            <span class="px-2 py-1 rounded text-xs bg-gray-100">{{ $site->status }}</span>
        </div>
        <p class="text-sm text-gray-500">{{ $site->site_url }}</p>
        <p class="text-sm text-gray-500">فروشنده: {{ $site->user->name }} ({{ $site->user->email }})</p>
        <p class="text-sm text-gray-500">نسخه پلاگین: {{ $site->plugin_version ?? '—' }}</p>
        <p class="text-sm text-gray-500">آخرین sync: {{ $site->last_synced_at?->diffForHumans() ?? '—' }}</p>
        <p class="text-sm text-gray-500">تعداد محصولات وارد‌شده: {{ $productsCount }}</p>

        @if ($site->status !== 'active')
        <div class="flex gap-3 pt-3">
            <form method="POST" action="{{ route('admin.aggregator.sites.approve', $site) }}">
                @csrf
                <button class="px-4 py-2 bg-emerald-600 text-white rounded-lg text-sm">تایید و فعال‌سازی</button>
            </form>

            <form method="POST" action="{{ route('admin.aggregator.sites.reject', $site) }}" class="flex gap-2 items-start">
                @csrf
                <input type="text" name="reason" placeholder="دلیل رد (الزامی)"
                       class="border border-gray-300 rounded-lg px-3 py-2 text-sm" required>
                <button class="px-4 py-2 bg-rose-600 text-white rounded-lg text-sm">رد سایت</button>
            </form>
        </div>
        @endif
    </div>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">تصویر</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">عنوان</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">قیمت</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">موجودی</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">تنوع</th>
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
                    <td class="px-4 py-3">{{ $product->is_variation ? 'بله' : '—' }}</td>
                    <td class="px-4 py-3">
                        <form method="POST" action="{{ route('admin.aggregator.sites.products.toggle-visibility', [$site, $product]) }}">
                            @csrf
                            <button type="submit"
                                    class="px-3 py-1 rounded-full text-xs font-medium {{ $product->is_visible ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                {{ $product->is_visible ? '✓ فعال' : 'غیرفعال' }}
                            </button>
                        </form>
                    </td>
                    <td class="px-4 py-3">
                        @if ($site->status === 'active' && $product->is_visible && $product->slug)
                            <a href="{{ route('aggregator.products.show', $product->slug) }}" target="_blank"
                               class="text-indigo-600 text-xs">مشاهده در سایت</a>
                        @else
                            <span class="text-xs text-gray-400">هنوز عمومی نیست</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="px-4 py-6 text-center text-gray-400">هنوز محصولی وارد نشده.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $products->links() }}
</div>
@endsection
