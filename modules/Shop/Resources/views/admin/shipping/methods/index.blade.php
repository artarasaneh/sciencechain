@extends('admin.layouts.app')

@section('title', 'روش‌های ارسال')
@section('page-title', 'روش‌های ارسال')

@section('content')

<div class="flex items-center justify-between mb-5">
    <div class="flex gap-3">
        <a href="{{ route('admin.shop.shipping.methods.create') }}"
           class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg transition">+ روش جدید</a>
        <a href="{{ route('admin.shop.shipping.zones.index') }}"
           class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-4 py-2 rounded-lg transition">مناطق ارسال</a>
    </div>
</div>

@if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 mb-4 text-sm">{{ session('success') }}</div>
@endif

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="min-w-full divide-y divide-gray-100 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-right font-medium text-gray-600">نام روش</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">منطقه</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">نوع</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">هزینه</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">ارسال رایگان از</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">زمان</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($methods as $method)
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-3 font-medium text-gray-800">{{ $method->name }}</td>
                <td class="px-4 py-3 text-gray-500 text-xs">{{ $method->zone?->name }}</td>
                <td class="px-4 py-3">
                    <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full">{{ $method->typeLabel() }}</span>
                </td>
                <td class="px-4 py-3 text-gray-700 font-mono">{{ number_format($method->cost) }}</td>
                <td class="px-4 py-3 text-gray-500 text-xs">
                    {{ $method->free_shipping_threshold ? number_format($method->free_shipping_threshold) . ' تومان' : '—' }}
                </td>
                <td class="px-4 py-3 text-gray-500 text-xs">{{ $method->estimatedDeliveryText() }}</td>
                <td class="px-4 py-3">
                    <span class="text-xs px-2 py-0.5 rounded-full {{ $method->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                        {{ $method->is_active ? 'فعال' : 'غیرفعال' }}
                    </span>
                </td>
                <td class="px-4 py-3 text-left">
                    <div class="flex gap-2 justify-end">
                        <a href="{{ route('admin.shop.shipping.methods.edit', $method) }}"
                           class="text-xs text-blue-600 hover:underline">ویرایش</a>
                        <form method="POST" action="{{ route('admin.shop.shipping.methods.destroy', $method) }}"
                              onsubmit="return confirm('حذف شود؟')">
                            @csrf @method('DELETE')
                            <button class="text-xs text-red-500 hover:underline">حذف</button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="px-4 py-10 text-center text-gray-400">هیچ روش ارسالی تعریف نشده است.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $methods->links() }}</div>

@endsection
