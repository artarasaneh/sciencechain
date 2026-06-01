@extends('admin.layouts.app')
@section('title', 'سبدهای رها شده')

@section('content')
<div class="p-6 space-y-6">

    <h1 class="text-2xl font-bold text-gray-900">سبدهای رها شده</h1>

    {{-- Filter --}}
    <form method="GET" class="bg-white rounded-xl shadow-sm p-4 flex flex-wrap gap-3 items-end">
        <div class="flex flex-col gap-1">
            <label class="text-xs text-gray-500">از تاریخ</label>
            <input type="date" name="from" value="{{ $from->toDateString() }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div class="flex flex-col gap-1">
            <label class="text-xs text-gray-500">تا تاریخ</label>
            <input type="date" name="to" value="{{ $to->toDateString() }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">اعمال</button>
    </form>

    {{-- Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-xs text-gray-500">تعداد سبد رها</p>
            <p class="text-2xl font-bold text-rose-600 mt-1">{{ number_format($stats['total_count']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-xs text-gray-500">ارزش از دست رفته</p>
            <p class="text-2xl font-bold text-rose-600 mt-1">{{ number_format($stats['total_value']) }} تومان</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-xs text-gray-500">سبدهای بازیابی شده</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($stats['recovered_count']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-xs text-gray-500">نرخ بازیابی</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $stats['recovery_rate'] }}%</p>
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">مشتری / ایمیل</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">تعداد اقلام</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">ارزش سبد</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">زمان رها شدن</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">عملیات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($carts as $cart)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3">
                        @if($cart->user)
                            <span class="font-medium text-gray-900">{{ $cart->user->name }}</span>
                            <span class="block text-xs text-gray-400">{{ $cart->user->email }}</span>
                        @elseif($cart->email)
                            <span class="text-gray-600">{{ $cart->email }}</span>
                            <span class="block text-xs text-gray-400">مهمان</span>
                        @else
                            <span class="text-gray-400">ناشناس</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-gray-700">{{ $cart->items_count }} قلم</td>
                    <td class="px-4 py-3 font-semibold text-rose-600">{{ number_format($cart->total_value) }}</td>
                    <td class="px-4 py-3 text-gray-500 text-xs">
                        {{ $cart->abandoned_at?->diffForHumans() ?? '—' }}
                    </td>
                    <td class="px-4 py-3">
                        @if($cart->recovered_at)
                            <span class="px-2 py-0.5 rounded-full text-xs bg-emerald-100 text-emerald-700">بازیابی شده</span>
                        @elseif($cart->reminder_sent_at)
                            <span class="px-2 py-0.5 rounded-full text-xs bg-amber-100 text-amber-700">یادآوری ارسال شد</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-xs bg-rose-100 text-rose-700">رها شده</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        @if($cart->email && !$cart->reminder_sent_at && !$cart->recovered_at)
                        <form method="POST" action="{{ route('admin.analytics.abandoned-carts.remind', $cart) }}">
                            @csrf
                            <button type="submit"
                                    class="px-3 py-1 bg-indigo-600 text-white text-xs rounded-lg hover:bg-indigo-700"
                                    onclick="return confirm('ارسال ایمیل یادآوری؟')">
                                ارسال یادآوری
                            </button>
                        </form>
                        @else
                            <span class="text-gray-300 text-xs">—</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">سبد رها شده‌ای یافت نشد</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-4 py-3 border-t border-gray-100">{{ $carts->links() }}</div>
    </div>

</div>
@endsection
