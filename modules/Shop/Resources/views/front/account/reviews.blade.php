@extends('frontend.layouts.app')
@section('title', 'نظرات من')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8 flex gap-6" dir="rtl">
    @include('shop::front.account._sidebar')

    <main class="flex-1 min-w-0 space-y-5">
        @if(session('success'))
            <div class="bg-green-50 border border-green-200 text-green-800 rounded-xl px-4 py-3 text-sm">{{ session('success') }}</div>
        @endif

        {{-- منتظر نظر --}}
        @if($pendingItems->isNotEmpty())
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5">
            <h2 class="text-sm font-semibold text-amber-800 mb-3">می‌توانید برای این محصولات نظر بدهید</h2>
            <div class="space-y-3">
                @foreach($pendingItems as $item)
                <div class="flex items-center gap-3 bg-white rounded-xl p-3">
                    <img src="{{ $item->product?->main_image_url }}" class="w-12 h-12 object-cover rounded-lg">
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-800 truncate">{{ $item->product_title }}</p>
                    </div>
                    <a href="{{ route('shop.account.reviews.create', $item->product_id) }}"
                       class="shrink-0 bg-amber-500 hover:bg-amber-600 text-white text-xs px-3 py-1.5 rounded-lg transition">
                        ثبت نظر
                    </a>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- نظرات ثبت‌شده --}}
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm">
            <div class="px-5 py-4 border-b border-gray-50">
                <h2 class="font-semibold text-gray-800">نظرات ثبت‌شده</h2>
            </div>

            @forelse($myReviews as $review)
            <div class="px-5 py-4 border-b border-gray-50 last:border-0">
                <div class="flex items-start gap-3">
                    <img src="{{ $review->product?->main_image_url }}" class="w-12 h-12 object-cover rounded-xl shrink-0">
                    <div class="flex-1">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium text-gray-800">{{ $review->product?->title }}</p>
                            <span class="text-xs px-2 py-0.5 rounded-full
                                {{ $review->status === 'approved' ? 'bg-green-100 text-green-700' : ($review->status === 'pending' ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700') }}">
                                {{ $review->status === 'approved' ? 'تأیید شده' : ($review->status === 'pending' ? 'در انتظار تأیید' : 'رد شده') }}
                            </span>
                        </div>
                        <div class="text-amber-400 text-sm mt-0.5">{{ $review->starDisplay() }}</div>
                        @if($review->title)
                            <p class="text-sm font-medium text-gray-700 mt-1">{{ $review->title }}</p>
                        @endif
                        <p class="text-sm text-gray-500 mt-1 line-clamp-2">{{ $review->body }}</p>
                        <p class="text-xs text-gray-400 mt-1">{{ $review->created_at->diffForHumans() }}</p>
                    </div>
                </div>
            </div>
            @empty
            <div class="px-5 py-12 text-center text-gray-400 text-sm">هنوز نظری ثبت نکرده‌اید.</div>
            @endforelse
        </div>

        <div>{{ $myReviews->links() }}</div>
    </main>
</div>
@endsection
