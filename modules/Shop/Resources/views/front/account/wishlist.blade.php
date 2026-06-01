@extends('frontend.layouts.app')
@section('title', 'علاقه‌مندی‌ها')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8 flex gap-6" dir="rtl">
    @include('shop::front.account._sidebar')

    <main class="flex-1 min-w-0">
        <h1 class="text-lg font-bold text-gray-800 mb-5">علاقه‌مندی‌ها</h1>

        @if(session('success'))
            <div class="bg-green-50 border border-green-200 text-green-800 rounded-xl px-4 py-3 text-sm mb-4">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="bg-red-50 border border-red-200 text-red-800 rounded-xl px-4 py-3 text-sm mb-4">{{ session('error') }}</div>
        @endif

        @if($items->isEmpty())
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-16 text-center">
                <svg class="w-12 h-12 text-gray-200 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                </svg>
                <p class="text-gray-400 text-sm">هیچ محصولی در علاقه‌مندی‌ها وجود ندارد.</p>
                <a href="{{ route('shop.index') }}" class="mt-3 inline-block text-sm text-indigo-600 hover:underline">رفتن به فروشگاه</a>
            </div>
        @else
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            @foreach($items as $item)
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden group">
                <a href="{{ route('shop.show', $item->product->slug) }}" class="block">
                    <img src="{{ $item->product->main_image_url }}"
                         alt="{{ $item->product->title }}"
                         class="w-full aspect-square object-cover group-hover:scale-105 transition-transform duration-300">
                </a>
                <div class="p-3">
                    <a href="{{ route('shop.show', $item->product->slug) }}"
                       class="text-sm font-medium text-gray-800 hover:text-indigo-600 line-clamp-2">
                        {{ $item->product->title }}
                    </a>
                    <p class="text-sm font-bold text-indigo-600 mt-1">{{ $item->product->formatted_price }}</p>

                    <div class="flex gap-2 mt-3">
                        <form method="POST" action="{{ route('shop.account.wishlist.move', $item) }}" class="flex-1">
                            @csrf
                            <button class="w-full bg-indigo-600 hover:bg-indigo-700 text-white text-xs py-1.5 rounded-lg transition">
                                افزودن به سبد
                            </button>
                        </form>
                        <form method="POST" action="{{ route('shop.account.wishlist.destroy', $item) }}">
                            @csrf @method('DELETE')
                            <button class="px-2 py-1.5 border border-red-200 text-red-500 hover:bg-red-50 rounded-lg transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $items->links() }}</div>
        @endif
    </main>
</div>
@endsection
