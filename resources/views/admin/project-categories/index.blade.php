@extends('admin.layouts.app')

@section('title', 'دسته‌بندی پروژه‌ها')
@section('page-title', 'دسته‌بندی پروژه‌ها')

@section('content')

<div class="flex items-center justify-between mb-5">
    <p class="text-sm text-gray-500">مجموع {{ $categories->total() }} دسته‌بندی</p>
    <a href="{{ route('admin.project-categories.create') }}"
       class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        دسته‌بندی جدید
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-gray-100 bg-gray-50 text-right">
                <th class="px-4 py-3">
                    <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'name', 'sort_dir' => request('sort_dir') === 'asc' ? 'desc' : 'asc']) }}"
                       class="flex items-center gap-1 hover:text-blue-600">
                        نام
                        @if(request('sort_by') === 'name')
                            <svg class="w-3 h-3 {{ request('sort_dir') === 'desc' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                            </svg>
                        @endif
                    </a>
                </th>
                <th class="px-4 py-3 hidden md:table-cell">توضیحات</th>
                <th class="px-4 py-3">
                    <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'projects_count', 'sort_dir' => request('sort_dir') === 'asc' ? 'desc' : 'asc']) }}"
                       class="flex items-center gap-1 hover:text-blue-600">
                        پروژه‌ها
                        @if(request('sort_by') === 'projects_count')
                            <svg class="w-3 h-3 {{ request('sort_dir') === 'desc' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                            </svg>
                        @endif
                    </a>
                </th>
                <th class="px-4 py-3">وضعیت</th>
                <th class="px-4 py-3 w-20">عملیات</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($categories as $category)
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.project-categories.edit', $category) }}"
                           class="font-medium text-gray-800 hover:text-blue-600">
                            {{ $category->name }}
                        </a>
                        <p class="text-xs text-gray-400 font-mono mt-0.5">{{ $category->slug }}</p>
                    </td>
                    <td class="px-4 py-3 hidden md:table-cell text-gray-500 text-sm">
                        {{ $category->description ? mb_substr($category->description, 0, 60) . (mb_strlen($category->description) > 60 ? '...' : '') : '—' }}
                    </td>
                    <td class="px-4 py-3">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-blue-50 text-blue-700 text-xs font-bold">
                            {{ $category->projects_count }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        @if($category->is_active)
                            <span class="text-xs bg-green-50 text-green-700 px-2 py-1 rounded-full">فعال</span>
                        @else
                            <span class="text-xs bg-gray-100 text-gray-500 px-2 py-1 rounded-full">غیرفعال</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-1">
                            <a href="{{ route('admin.project-categories.edit', $category) }}"
                               class="p-1.5 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition"
                               title="ویرایش">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </a>
                            <form method="POST" action="{{ route('admin.project-categories.destroy', $category) }}"
                                  onsubmit="return confirm('دسته‌بندی «{{ $category->name }}» حذف شود؟')">
                                @csrf @method('DELETE')
                                <button type="submit"
                                        class="p-1.5 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition"
                                        title="حذف">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-4 py-12 text-center text-gray-400">
                        <svg class="w-12 h-12 mx-auto mb-3 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                        </svg>
                        دسته‌بندی‌ای یافت نشد
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($categories->hasPages())
    <div class="mt-4">
        {{ $categories->links() }}
    </div>
@endif

@endsection
