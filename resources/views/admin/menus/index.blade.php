@extends('admin.layouts.app')

@section('title', 'مدیریت منوها')
@section('page-title', 'مدیریت منوها')

@section('content')

@if(session('success'))
    <div class="mb-4 flex items-center gap-2 bg-green-50 border border-green-200 text-green-700 rounded-xl px-4 py-3 text-sm">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        {{ session('success') }}
    </div>
@endif

<div class="flex items-center justify-between mb-5">
    <a href="{{ route('admin.menus.create') }}"
       class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        منوی جدید
    </a>
</div>

<div class="space-y-3">
    @forelse($menus as $menu)
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm px-5 py-4 flex items-center gap-3">
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-gray-800">{{ $menu->name }}</p>
                <p class="text-xs text-gray-400">
                    موقعیت: <code class="bg-gray-50 px-1.5 py-0.5 rounded">{{ $menu->location }}</code>
                    &nbsp;·&nbsp; {{ count($menu->items ?? []) }} آیتم اصلی
                </p>
            </div>

            <a href="{{ route('admin.menus.edit', $menu) }}"
               class="text-xs px-3 py-1 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 transition">
                ویرایش
            </a>

            <form action="{{ route('admin.menus.destroy', $menu) }}" method="POST"
                  onsubmit="return confirm('این منو حذف شود؟')">
                @csrf @method('DELETE')
                <button type="submit"
                        class="text-xs px-3 py-1 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 transition">
                    حذف
                </button>
            </form>
        </div>
    @empty
        <div class="bg-white rounded-xl border border-dashed border-gray-200 p-10 text-center">
            <p class="text-gray-400 text-sm">هنوز منویی ساخته نشده — تا این‌جا سایت از منوی پیش‌فرض هاردکد استفاده می‌کند.</p>
            <a href="{{ route('admin.menus.create') }}" class="mt-3 inline-block text-sm text-blue-600 hover:underline">
                اولین منو را بسازید
            </a>
        </div>
    @endforelse
</div>

@endsection
