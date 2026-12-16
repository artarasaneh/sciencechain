@extends('admin.layouts.app')

@section('title', 'دسته‌بندی‌ها')
@section('page-title', 'دسته‌بندی‌ها')

@section('content')

@php
    /* ستون‌های زبان: هر دسته یک ردیف به زبان انتخاب‌شده‌ی فهرست (کنترلر با
       AdminListLanguage محدودش می‌کند) و یک ستون به ازای هر زبان با ✓/✎/+. */
    $trxOn = module_active('translation')
        && view()->exists('translation::list-head')
        && \Modules\Translation\Support\Locales::all()->count() > 1;
    $trxFamilies = $trxOn
        ? \Modules\Translation\Support\TranslationLinks::familiesFor($categories->getCollection())
        : [];
@endphp

<div class="flex items-center justify-between mb-5">
    <div class="flex flex-wrap items-center gap-3">
        <p class="text-sm text-gray-500">مجموع {{ $categories->total() }} دسته‌بندی</p>
        @if($trxOn && view()->exists('translation::list-locale-tabs'))
            @include('translation::list-locale-tabs')
        @endif
    </div>
    <a href="{{ route('admin.categories.create') }}"
       class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        دسته‌بندی جدید
    </a>
</div>

@if($errors->has('delete'))
    <div class="mb-4 bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 text-sm">
        {{ $errors->first('delete') }}
    </div>
@endif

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
                <th class="px-4 py-3 hidden md:table-cell">والد</th>
                <th class="px-4 py-3">
                    <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'posts_count', 'sort_dir' => request('sort_dir') === 'asc' ? 'desc' : 'asc']) }}"
                       class="flex items-center gap-1 hover:text-blue-600">
                        پست‌ها
                        @if(request('sort_by') === 'posts_count')
                            <svg class="w-3 h-3 {{ request('sort_dir') === 'desc' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                            </svg>
                        @endif
                    </a>
                </th>
                <th class="px-4 py-3 hidden lg:table-cell">وضعیت</th>
                <th class="px-4 py-3 hidden xl:table-cell">
                    <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'order_column', 'sort_dir' => request('sort_dir') === 'asc' ? 'desc' : 'asc']) }}"
                       class="flex items-center gap-1 hover:text-blue-600">
                        ترتیب
                    </a>
                </th>
                <th class="px-4 py-3 hidden xl:table-cell">
                    <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'created_at', 'sort_dir' => request('sort_dir') === 'asc' ? 'desc' : 'asc']) }}"
                       class="flex items-center gap-1 hover:text-blue-600">تاریخ</a>
                </th>
                @if($trxOn)
                    @include('translation::list-head')
                @endif
                <th class="px-4 py-3 w-20">عملیات</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($categories as $category)
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3">
                        <div>
                            <a href="{{ route('admin.categories.edit', $category) }}" dir="auto"
                               class="block text-right font-medium text-gray-800 hover:text-blue-600">
                                {{ $category->name }}
                            </a>
                            <p class="text-xs text-gray-400 font-mono mt-0.5">{{ $category->slug }}</p>
                        </div>
                    </td>
                    <td class="px-4 py-3 hidden md:table-cell text-gray-500 text-sm">
                        {{ $category->parent?->name ?? '—' }}
                    </td>
                    <td class="px-4 py-3">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-blue-50 text-blue-700 text-xs font-bold">
                            {{ $category->posts_count }}
                        </span>
                    </td>
                    <td class="px-4 py-3 hidden lg:table-cell">
                        @if($category->is_active)
                            <span class="text-xs font-medium px-2 py-1 rounded-full bg-green-100 text-green-700">فعال</span>
                        @else
                            <span class="text-xs font-medium px-2 py-1 rounded-full bg-gray-100 text-gray-500">غیرفعال</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 hidden xl:table-cell text-gray-500">
                        {{ $category->order_column }}
                    </td>
                    <td class="px-4 py-3 hidden xl:table-cell text-gray-500 text-xs">
                        {{ $category->created_at->format('Y/m/d') }}
                    </td>
                    @if($trxOn)
                        @include('translation::list-cells', ['model' => $category, 'type' => 'category', 'families' => $trxFamilies])
                    @endif
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-1">
                            <a href="{{ route('admin.categories.edit', $category) }}"
                               class="p-1.5 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition"
                               title="ویرایش">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </a>
                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}"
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
                    <td colspan="20" class="px-4 py-12 text-center text-gray-400">
                        <svg class="w-12 h-12 mx-auto mb-3 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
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
