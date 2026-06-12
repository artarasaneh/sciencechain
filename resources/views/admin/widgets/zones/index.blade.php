@extends('admin.layouts.app')

@section('title', 'مدیریت Zone ها')
@section('page-title', 'مدیریت Zone ها')

@section('content')

@if(session('success'))
    <div class="mb-4 flex items-center gap-2 bg-green-50 border border-green-200 text-green-700 rounded-xl px-4 py-3 text-sm">
        {{ session('success') }}
    </div>
@endif

<div class="flex justify-between items-center mb-5">
    <a href="{{ route('admin.widget-zones.create') }}"
       class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Zone جدید
    </a>
</div>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
            <tr>
                <th class="px-5 py-3 text-right">کلید (name)</th>
                <th class="px-5 py-3 text-right">نام نمایشی</th>
                <th class="px-5 py-3 text-right">توضیح</th>
                <th class="px-5 py-3 text-right">ویجت‌ها</th>
                <th class="px-5 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($zones as $zone)
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-3 font-mono text-gray-600">{{ $zone->name }}</td>
                    <td class="px-5 py-3 font-medium text-gray-800">{{ $zone->label }}</td>
                    <td class="px-5 py-3 text-gray-500">{{ $zone->description ?? '—' }}</td>
                    <td class="px-5 py-3">
                        <span class="bg-blue-50 text-blue-700 text-xs px-2 py-0.5 rounded-full">{{ $zone->widgets_count }}</span>
                    </td>
                    <td class="px-5 py-3 text-left">
                        <div class="flex items-center justify-end gap-2">
                            <a href="{{ route('admin.widget-zones.edit', $zone) }}"
                               class="text-xs text-blue-600 hover:underline">ویرایش</a>
                            <form action="{{ route('admin.widget-zones.destroy', $zone) }}" method="POST"
                                  onsubmit="return confirm('حذف شود؟')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-red-500 hover:underline">حذف</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-gray-400">هنوز zone ای تعریف نشده.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@endsection
