@extends('admin.layouts.app')

@section('title', 'انبارها')
@section('page-title', 'مدیریت انبارها')

@section('content')

<div class="flex items-center justify-between mb-5">
    <p class="text-sm text-gray-500">{{ $warehouses->total() }} انبار</p>
    <a href="{{ route('admin.shop.warehouses.create') }}"
       class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg transition">
        + انبار جدید
    </a>
</div>

@if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 mb-4 text-sm">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 mb-4 text-sm">
        {{ session('error') }}
    </div>
@endif

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="min-w-full divide-y divide-gray-100 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-right font-medium text-gray-600">نام انبار</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">کد</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">مسئول</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">شهر</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">هشدارها</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($warehouses as $warehouse)
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-3 font-medium text-gray-800">
                    {{ $warehouse->name }}
                    @if($warehouse->is_default)
                        <span class="mr-1 text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full">پیش‌فرض</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-gray-500 font-mono">{{ $warehouse->code }}</td>
                <td class="px-4 py-3 text-gray-600">{{ $warehouse->manager_name ?? '—' }}</td>
                <td class="px-4 py-3 text-gray-600">{{ $warehouse->city ?? '—' }}</td>
                <td class="px-4 py-3">
                    @if($warehouse->stock_alerts_count > 0)
                        <span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded-full">
                            {{ $warehouse->stock_alerts_count }} هشدار
                        </span>
                    @else
                        <span class="text-xs text-gray-400">—</span>
                    @endif
                </td>
                <td class="px-4 py-3">
                    <span class="text-xs px-2 py-0.5 rounded-full {{ $warehouse->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                        {{ $warehouse->is_active ? 'فعال' : 'غیرفعال' }}
                    </span>
                </td>
                <td class="px-4 py-3 text-left">
                    <div class="flex items-center gap-2 justify-end">
                        <a href="{{ route('admin.shop.warehouses.stock-report', $warehouse) }}"
                           class="text-xs text-purple-600 hover:underline">گزارش موجودی</a>
                        <a href="{{ route('admin.shop.warehouses.show', $warehouse) }}"
                           class="text-xs text-indigo-600 hover:underline">جابجایی‌ها</a>
                        <a href="{{ route('admin.shop.warehouses.edit', $warehouse) }}"
                           class="text-xs text-blue-600 hover:underline">ویرایش</a>
                        @if(!$warehouse->is_default)
                        <form method="POST" action="{{ route('admin.shop.warehouses.destroy', $warehouse) }}"
                              onsubmit="return confirm('حذف شود؟')">
                            @csrf @method('DELETE')
                            <button class="text-xs text-red-500 hover:underline">حذف</button>
                        </form>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="px-4 py-10 text-center text-gray-400">هیچ انباری ثبت نشده است.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $warehouses->links() }}</div>

@endsection
