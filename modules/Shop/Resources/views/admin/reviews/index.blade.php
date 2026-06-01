@extends('admin.layouts.app')
@section('title', 'نظرات محصولات')
@section('page-title', 'مدیریت نظرات')

@section('content')

<div class="flex items-center gap-2 mb-4">
    @foreach(['' => 'همه', 'pending' => 'در انتظار', 'approved' => 'تأیید‌شده', 'rejected' => 'رد‌شده'] as $s => $label)
    <a href="{{ route('admin.shop.reviews.index', $s ? ['status' => $s] : []) }}"
       class="text-xs px-3 py-1.5 rounded-full {{ request('status', '') === $s ? 'bg-blue-600 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' }}">
        {{ $label }}
    </a>
    @endforeach
</div>

@if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 mb-4 text-sm">{{ session('success') }}</div>
@endif

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="min-w-full divide-y divide-gray-100 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-right font-medium text-gray-600">محصول / کاربر</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">امتیاز</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">نظر</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">تاریخ</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($reviews as $review)
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-3">
                    <p class="font-medium text-gray-800 text-xs">{{ $review->product?->title }}</p>
                    <p class="text-xs text-gray-400">{{ $review->user?->name }}</p>
                    @if($review->is_verified_purchase)
                        <span class="text-xs text-green-600">✓ خرید تأیید‌شده</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-amber-400 text-sm">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</td>
                <td class="px-4 py-3 text-gray-600 text-xs max-w-xs">
                    @if($review->title) <p class="font-medium text-gray-800">{{ $review->title }}</p> @endif
                    <p class="line-clamp-2">{{ $review->body }}</p>
                </td>
                <td class="px-4 py-3">
                    <span class="text-xs px-2 py-0.5 rounded-full
                        {{ $review->status === 'approved' ? 'bg-green-100 text-green-700' : ($review->status === 'pending' ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700') }}">
                        {{ $review->status === 'approved' ? 'تأیید' : ($review->status === 'pending' ? 'در انتظار' : 'رد') }}
                    </span>
                </td>
                <td class="px-4 py-3 text-gray-400 text-xs">{{ $review->created_at->diffForHumans() }}</td>
                <td class="px-4 py-3">
                    <div class="flex gap-1.5">
                        @if($review->status !== 'approved')
                        <form method="POST" action="{{ route('admin.shop.reviews.approve', $review) }}">
                            @csrf
                            <button class="text-xs bg-green-100 text-green-700 hover:bg-green-200 px-2 py-1 rounded-lg">تأیید</button>
                        </form>
                        @endif
                        @if($review->status !== 'rejected')
                        <form method="POST" action="{{ route('admin.shop.reviews.reject', $review) }}">
                            @csrf
                            <button class="text-xs bg-red-100 text-red-600 hover:bg-red-200 px-2 py-1 rounded-lg">رد</button>
                        </form>
                        @endif
                        <form method="POST" action="{{ route('admin.shop.reviews.destroy', $review) }}" onsubmit="return confirm('حذف شود؟')">
                            @csrf @method('DELETE')
                            <button class="text-xs text-gray-400 hover:text-red-500 px-1">✕</button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="px-4 py-10 text-center text-gray-400">نظری یافت نشد.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $reviews->links() }}</div>
@endsection
