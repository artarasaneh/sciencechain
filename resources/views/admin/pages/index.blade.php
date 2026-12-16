@extends('admin.layouts.app')

@section('title', 'صفحات')
@section('page-title', 'صفحات')

@section('content')

@php
    /* ستون‌های زبان: هر برگه یک ردیف به زبان انتخاب‌شده‌ی فهرست (کنترلر با
       AdminListLanguage محدودش می‌کند) و یک ستون به ازای هر زبان با ✓/✎/+. */
    $trxOn = module_active('translation')
        && view()->exists('translation::list-head')
        && \Modules\Translation\Support\Locales::all()->count() > 1;
    $trxFamilies = $trxOn
        ? \Modules\Translation\Support\TranslationLinks::familiesFor($pages->getCollection())
        : [];
@endphp

<div class="flex items-center justify-between mb-5">
    <div class="flex flex-wrap items-center gap-3">
        <p class="text-sm text-gray-500">مجموع {{ $pages->total() }} صفحه</p>
        @if($trxOn && view()->exists('translation::list-locale-tabs'))
            @include('translation::list-locale-tabs')
        @endif
    </div>
    <a href="{{ route('admin.pages.create') }}"
       class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        صفحه جدید
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-gray-100 bg-gray-50 text-right">
                <th class="px-4 py-3">
                    <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'title', 'sort_dir' => request('sort_dir') === 'asc' ? 'desc' : 'asc']) }}"
                       class="flex items-center gap-1 hover:text-blue-600">
                        عنوان
                        @if(request('sort_by') === 'title')
                            <svg class="w-3 h-3 {{ request('sort_dir') === 'desc' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                            </svg>
                        @endif
                    </a>
                </th>
                <th class="px-4 py-3 hidden md:table-cell">قالب</th>
                <th class="px-4 py-3">
                    <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'status', 'sort_dir' => request('sort_dir') === 'asc' ? 'desc' : 'asc']) }}"
                       class="flex items-center gap-1 hover:text-blue-600">وضعیت</a>
                </th>
                <th class="px-4 py-3 hidden lg:table-cell">
                    <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'order_column', 'sort_dir' => request('sort_dir') === 'asc' ? 'desc' : 'asc']) }}"
                       class="flex items-center gap-1 hover:text-blue-600">ترتیب</a>
                </th>
                <th class="px-4 py-3 hidden xl:table-cell">
                    <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'created_at', 'sort_dir' => request('sort_dir') === 'asc' ? 'desc' : 'asc']) }}"
                       class="flex items-center gap-1 hover:text-blue-600">تاریخ</a>
                </th>
                @if($trxOn)
                    @include('translation::list-head')
                @endif
                @if(module_active('seo'))<th class="px-4 py-3 w-16" title="امتیاز سئو">سئو</th>@endif
                <th class="px-4 py-3 w-20">عملیات</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @php $seoScores = module_active('seo') ? \Modules\Seo\Support\SeoMetaService::scores((new \App\Models\Page)->getMorphClass(), collect($pages->items())->pluck('id')->all()) : []; @endphp
            @forelse($pages as $page)
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.pages.edit', $page) }}" dir="auto"
                           class="block text-right font-medium text-gray-800 hover:text-blue-600">
                            {{ $page->title }}
                        </a>
                        <p class="text-xs text-gray-400 font-mono mt-0.5">{{ $page->slug }}</p>
                    </td>
                    <td class="px-4 py-3 hidden md:table-cell">
                        <span class="text-xs px-2 py-1 bg-gray-100 text-gray-600 rounded-lg font-mono">
                            {{ $page->template ?? 'default' }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        @if($page->status === 'published')
                            <span class="text-xs font-medium px-2 py-1 rounded-full bg-green-100 text-green-700">منتشرشده</span>
                        @else
                            <span class="text-xs font-medium px-2 py-1 rounded-full bg-gray-100 text-gray-500">پیش‌نویس</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 hidden lg:table-cell text-gray-500">
                        {{ $page->order_column }}
                    </td>
                    <td class="px-4 py-3 hidden xl:table-cell text-gray-500 text-xs">
                        {{ $page->created_at->format('Y/m/d') }}
                    </td>
                    @if($trxOn)
                        @include('translation::list-cells', ['model' => $page, 'type' => 'page', 'families' => $trxFamilies])
                    @endif
                    @if(module_active('seo'))<td class="px-4 py-3">@include('seo::score-badge', ['score' => $seoScores[$page->id] ?? null])</td>@endif
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-1">
                            @if(module_active('art-mentor'))
                            <a href="{{ route('builder.edit', $page) }}"
                               class="p-1.5 text-gray-400 hover:text-purple-600 hover:bg-purple-50 rounded-lg transition"
                               title="ArtMentor">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zM14 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/>
                                </svg>
                            </a>
                            @endif
                            <a href="{{ route('admin.pages.edit', $page) }}"
                               class="p-1.5 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition"
                               title="ویرایش">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </a>
                            {{-- کپی برگه (۲۰۲۶-۱۱-۱۹) — پیش‌نویس با همان طراحی/محتوا/سئو --}}
                            <form method="POST" action="{{ route('admin.pages.duplicate', $page) }}">
                                @csrf
                                <button type="submit"
                                        class="p-1.5 text-gray-400 hover:text-green-600 hover:bg-green-50 rounded-lg transition"
                                        title="کپی برگه">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                    </svg>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.pages.destroy', $page) }}"
                                  onsubmit="return confirm('صفحه «{{ $page->title }}» حذف شود؟')">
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
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                        صفحه‌ای یافت نشد
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($pages->hasPages())
    <div class="mt-4">
        {{ $pages->links() }}
    </div>
@endif

@endsection
