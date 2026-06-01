@extends('admin.layouts.app')

@section('title', 'مناطق ارسال')
@section('page-title', 'مناطق ارسال')

@section('content')

<div class="flex items-center justify-between mb-5">
    <div class="flex gap-3">
        <a href="{{ route('admin.shop.shipping.zones.create') }}"
           class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg transition">+ منطقه جدید</a>
        <a href="{{ route('admin.shop.shipping.methods.index') }}"
           class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-4 py-2 rounded-lg transition">روش‌های ارسال</a>
    </div>
</div>

@if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 mb-4 text-sm">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 mb-4 text-sm">{{ session('error') }}</div>
@endif

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="min-w-full divide-y divide-gray-100 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-right font-medium text-gray-600">نام منطقه</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">استان‌ها</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">روش‌های ارسال</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($zones as $zone)
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-3 font-medium text-gray-800">{{ $zone->name }}</td>
                <td class="px-4 py-3 text-gray-500 text-xs">
                    {{ $zone->provinces ? implode('، ', $zone->provinces) : 'همه مناطق' }}
                </td>
                <td class="px-4 py-3">
                    <span class="text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full">
                        {{ $zone->methods_count }} روش
                    </span>
                </td>
                <td class="px-4 py-3">
                    <span class="text-xs px-2 py-0.5 rounded-full {{ $zone->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                        {{ $zone->is_active ? 'فعال' : 'غیرفعال' }}
                    </span>
                </td>
                <td class="px-4 py-3 text-left">
                    <div class="flex gap-2 justify-end">
                        <a href="{{ route('admin.shop.shipping.zones.edit', $zone) }}"
                           class="text-xs text-blue-600 hover:underline">ویرایش</a>
                        <form method="POST" action="{{ route('admin.shop.shipping.zones.destroy', $zone) }}"
                              onsubmit="return confirm('حذف شود؟')">
                            @csrf @method('DELETE')
                            <button class="text-xs text-red-500 hover:underline">حذف</button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="px-4 py-10 text-center text-gray-400">هیچ منطقه‌ای ثبت نشده است.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $zones->links() }}</div>

@endsection
