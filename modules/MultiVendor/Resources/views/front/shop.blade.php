@extends('frontend.layouts.app')
@section('title', $vendor->shop_name)

@section('content')
<div class="min-h-screen bg-gray-50">

    {{-- Banner + Header --}}
    <div class="relative">
        @if($vendor->banner)
        <img src="{{ Storage::url($vendor->banner) }}" class="w-full h-48 object-cover">
        @else
        <div class="w-full h-48 bg-gradient-to-r from-indigo-600 to-indigo-800"></div>
        @endif

        <div class="absolute bottom-0 right-0 left-0 p-6 bg-gradient-to-t from-black/60">
            <div class="max-w-6xl mx-auto flex items-end gap-4">
                @if($vendor->logo)
                <img src="{{ Storage::url($vendor->logo) }}" class="w-20 h-20 rounded-xl border-2 border-white shadow-lg object-cover">
                @endif
                <div class="text-white">
                    <h1 class="text-2xl font-bold">{{ $vendor->shop_name }}</h1>
                    <div class="flex items-center gap-3 mt-1 text-sm">
                        <span>⭐ {{ number_format($vendor->rating, 1) }}</span>
                        <span>({{ $vendor->review_count }} نظر)</span>
                        @if($vendor->is_verified)
                        <span class="bg-emerald-500 text-white px-2 py-0.5 rounded-full text-xs">تایید شده</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-6xl mx-auto px-6 py-8">
        <div class="flex gap-8">

            {{-- Sidebar --}}
            <aside class="w-56 shrink-0">
                @if($vendor->short_description)
                <div class="bg-white rounded-xl p-4 shadow-sm text-sm text-gray-600 mb-4">
                    {{ $vendor->short_description }}
                </div>
                @endif

                {{-- فیلتر --}}
                <form method="GET" class="bg-white rounded-xl p-4 shadow-sm space-y-3">
                    <p class="text-sm font-semibold text-gray-700">مرتب‌سازی</p>
                    @foreach(['newest' => 'جدیدترین', 'price_asc' => 'ارزان‌ترین', 'price_desc' => 'گران‌ترین'] as $v => $l)
                    <label class="flex items-center gap-2 text-sm text-gray-600">
                        <input type="radio" name="sort" value="{{ $v }}" class="text-indigo-600"
                               @checked(request('sort', 'newest') === $v)
                               onchange="this.form.submit()">
                        {{ $l }}
                    </label>
                    @endforeach
                </form>
            </aside>

            {{-- Products --}}
            <div class="flex-1">
                {{-- Search --}}
                <form method="GET" class="mb-5">
                    <input type="text" name="q" value="{{ request('q') }}"
                           placeholder="جستجو در محصولات..."
                           class="w-full border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-300 focus:border-indigo-400">
                </form>

                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                    @forelse($products as $product)
                    <a href="{{ route('front.shop.products.show', $product->slug) }}"
                       class="bg-white rounded-xl shadow-sm overflow-hidden hover:shadow-md transition">
                        @if($product->mainImage)
                        <img src="{{ Storage::url($product->mainImage->path) }}" class="w-full h-40 object-cover">
                        @else
                        <div class="w-full h-40 bg-gray-100 flex items-center justify-center text-gray-400 text-xs">بدون تصویر</div>
                        @endif
                        <div class="p-3">
                            <p class="text-sm font-medium text-gray-900 line-clamp-2">{{ $product->title }}</p>
                            <p class="text-indigo-600 font-bold text-sm mt-1">{{ \App\Support\Price::number($product->price) }} تومان</p>
                        </div>
                    </a>
                    @empty
                    <div class="col-span-full py-16 text-center text-gray-400">
                        محصولی یافت نشد
                    </div>
                    @endforelse
                </div>

                <div class="mt-6">{{ $products->links() }}</div>

                {{-- نظرات --}}
                @if($reviews->count())
                <div class="mt-10">
                    <h2 class="text-lg font-bold text-gray-900 mb-4">نظرات مشتریان</h2>
                    <div class="space-y-3">
                        @foreach($reviews as $review)
                        <div class="bg-white rounded-xl p-4 shadow-sm">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="font-medium text-gray-900">{{ $review->user?->name }}</span>
                                <span class="text-amber-500">{{ str_repeat('⭐', $review->rating) }}</span>
                            </div>
                            @if($review->title)<p class="font-medium text-gray-700 text-sm">{{ $review->title }}</p>@endif
                            @if($review->body)<p class="text-sm text-gray-600 mt-1">{{ $review->body }}</p>@endif
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

        </div>
    </div>
</div>
@endsection
