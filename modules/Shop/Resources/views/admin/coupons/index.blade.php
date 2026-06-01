@extends('admin.layouts.app')

@section('title', 'کدهای تخفیف')
@section('page-title', 'کدهای تخفیف')

@section('content')

<div class="flex items-center justify-between mb-5">
    <p class="text-sm text-gray-500">{{ $coupons->total() }} کد تخفیف</p>
    <a href="{{ route('admin.shop.coupons.create') }}"
       class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        کد تخفیف جدید
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    @if($coupons->isEmpty())
        <div class="p-12 text-center text-gray-400 text-sm">هیچ کد تخفیفی ثبت نشده است.</div>
    @else
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-100 bg-gray-50 text-xs text-gray-500">
                    <th class="text-right px-4 py-3 font-medium">کد</th>
                    <th class="text-right px-4 py-3 font-medium">عنوان</th>
                    <th class="text-right px-4 py-3 font-medium">نوع / مقدار</th>
                    <th class="text-right px-4 py-3 font-medium">استفاده</th>
                    <th class="text-right px-4 py-3 font-medium">انقضا</th>
                    <th class="text-right px-4 py-3 font-medium">وضعیت</th>
                    <th class="text-right px-4 py-3 font-medium w-24">عملیات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($coupons as $coupon)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-4 py-3 font-mono font-bold text-gray-800">{{ $coupon->code }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $coupon->title }}</td>
                        <td class="px-4 py-3 text-gray-600">
                            @if($coupon->type === 'percent') {{ $coupon->value }}٪
                            @elseif($coupon->type === 'fixed') {{ number_format($coupon->value) }} تومان
                            @else ارسال رایگان @endif
                        </td>
                        <td class="px-4 py-3 text-gray-500">
                            {{ $coupon->uses_count }}
                            @if($coupon->max_uses) / {{ $coupon->max_uses }} @endif
                        </td>
                        <td class="px-4 py-3 text-gray-500 text-xs">
                            {{ $coupon->expires_at?->format('Y/m/d') ?? 'بدون انقضا' }}
                        </td>
                        <td class="px-4 py-3">
                            @if(!$coupon->is_active)
                                <span class="inline-block bg-gray-100 text-gray-500 text-xs px-2 py-0.5 rounded-full">غیرفعال</span>
                            @elseif($coupon->isExpired())
                                <span class="inline-block bg-red-50 text-red-600 text-xs px-2 py-0.5 rounded-full">منقضی</span>
                            @elseif($coupon->hasReachedMaxUses())
                                <span class="inline-block bg-yellow-50 text-yellow-700 text-xs px-2 py-0.5 rounded-full">تمام‌شده</span>
                            @else
                                <span class="inline-block bg-green-50 text-green-700 text-xs px-2 py-0.5 rounded-full">فعال</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.shop.coupons.edit', $coupon) }}"
                                   class="text-blue-600 hover:text-blue-800 text-xs font-medium">ویرایش</a>
                                <form method="POST" action="{{ route('admin.shop.coupons.destroy', $coupon) }}"
                                      id="del-coupon-{{ $coupon->id }}"
                                      onsubmit="return confirm('کد «{{ $coupon->code }}» حذف شود؟')">
                                    @csrf @method('DELETE')
                                </form>
                                <button type="submit" form="del-coupon-{{ $coupon->id }}"
                                        class="text-red-500 hover:text-red-700 text-xs">حذف</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-4 py-3 border-t border-gray-100">{{ $coupons->links() }}</div>
    @endif
</div>

@endsection
