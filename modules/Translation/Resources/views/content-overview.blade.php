{{--
    «چندزبانگی ‹ وضعیت ترجمه‌ها» — جدول محتوا × زبان.
    ردیف‌ها همیشه زبان پیش‌فرض‌اند (مبدأ ترجمه)؛ هر ستون یک زبان دیگر.
    دکمه‌ی «افزودن» همان اندپوینت جعبه‌ی ترجمه‌ی فرم‌هاست (admin.translations.store).
--}}
@extends('admin.layouts.app')

@section('title', 'وضعیت ترجمه‌ها')
@section('page-title', 'وضعیت ترجمه‌ها')

@section('content')
@php
    $covInput = 'border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500';
    $covSelect = 'border border-gray-200 rounded-lg pr-3 pl-9 py-2 text-sm bg-[left_0.5rem_center] focus:outline-none focus:ring-2 focus:ring-blue-500';
@endphp

<div class="max-w-6xl space-y-4">

    @if($languages->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 text-sm text-gray-600">
            هنوز زبان دومی اضافه نشده. از صفحه‌ی
            <a href="{{ route('admin.languages.index') }}" class="text-blue-600 hover:underline">زبان‌ها</a>
            یک زبان اضافه کنید تا وضعیت ترجمه‌ها اینجا دیده شود.
        </div>
    @else
        @include('translation::_post-helper')

        {{-- فیلترها: نوع محتوا، جستجو، وضعیت --}}
        <form method="GET" action="{{ route('admin.languages.content') }}"
              class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-3">
            <div class="flex items-center justify-between gap-3">
                <label for="cov-type" class="text-sm text-gray-600 shrink-0">نوع محتوا</label>
                <select id="cov-type" name="type" class="{{ $covSelect }} w-64" onchange="this.form.submit()">
                    @foreach($types as $covKey => $covMeta)
                        <option value="{{ $covKey }}" @selected($type === $covKey)>{{ $covMeta['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center justify-between gap-3">
                <label for="cov-q" class="text-sm text-gray-600 shrink-0">جستجو در عنوان</label>
                <span class="flex items-center gap-2">
                    <input id="cov-q" name="q" value="{{ $search }}" class="{{ $covInput }} w-64" placeholder="بخشی از عنوان">
                    <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-sm px-4 py-2 rounded-lg" title="جستجو">جستجو</button>
                </span>
            </div>
            <div class="flex items-center justify-between gap-3 pt-2 border-t border-gray-50">
                <span class="text-sm text-gray-600">نمایش</span>
                <span class="flex items-center gap-2">
                    @foreach(['' => 'همه', 'missing' => 'فقط ناقص‌ها', 'done' => 'فقط کامل‌ها'] as $covVal => $covLabel)
                        <a href="{{ route('admin.languages.content', array_filter(['type' => $type, 'q' => $search, 'only' => $covVal ?: null])) }}"
                           class="text-sm px-3 py-1.5 rounded-lg {{ $only === $covVal ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
                           title="{{ $covLabel }}">{{ $covLabel }}</a>
                    @endforeach
                </span>
            </div>
        </form>

        {{-- جدول محتوا × زبان --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="w-full text-sm table-fixed">
                <thead class="bg-gray-50 text-gray-500 text-xs">
                    <tr>
                        <th class="px-4 py-2 text-right font-medium">
                            عنوان <span class="text-gray-400">({{ $defaultLang?->name ?? 'زبان پیش‌فرض' }})</span>
                        </th>
                        @foreach($languages as $covLang)
                            <th class="px-4 py-2 text-right font-medium w-44">{{ $covLang->flag }} {{ $covLang->name }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($rows as $covRow)
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-4 py-2 align-middle">
                                @if($covRow['edit'])
                                    <a href="{{ $covRow['edit'] }}" class="text-gray-700 hover:text-blue-600 block truncate"
                                       title="{{ $covRow['title'] }}">{{ $covRow['title'] }}</a>
                                @else
                                    <span class="block truncate" title="{{ $covRow['title'] }}">{{ $covRow['title'] }}</span>
                                @endif
                            </td>

                            @foreach($languages as $covLang)
                                @php $covCell = $covRow['cells'][$covLang->code] ?? ['status' => 'missing']; @endphp
                                <td class="px-4 py-2 align-middle whitespace-nowrap">
                                    @if($covCell['status'] === 'missing')
                                        <button type="button" class="text-xs text-blue-600 hover:underline"
                                                title="ساخت نسخه‌ی {{ $covLang->name }} (کپی پیش‌نویس برای ترجمه)"
                                                onclick="artaTranslationPost('{{ route('admin.translations.store', [$type, $covRow['model']->getKey(), $covLang->code]) }}')">+ افزودن</button>
                                    @else
                                        <span class="inline-flex items-center gap-2">
                                            <span class="text-xs rounded px-2 py-0.5 {{ $covCell['status'] === 'published' ? 'text-green-700 bg-green-50' : 'text-amber-700 bg-amber-50' }}">
                                                {{ $covCell['status'] === 'published' ? 'منتشرشده' : 'پیش‌نویس' }}
                                            </span>
                                            @if($covCell['edit'])
                                                <a href="{{ $covCell['edit'] }}" class="text-xs text-blue-600 hover:underline" title="ویرایش نسخه‌ی {{ $covLang->name }}">ویرایش</a>
                                            @endif
                                        </span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $languages->count() + 1 }}" class="px-4 py-6 text-center text-sm text-gray-500">
                                محتوایی با این فیلترها پیدا نشد.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if($paginator && $paginator->hasPages())
                <div class="p-4 border-t border-gray-50">{{ $paginator->links() }}</div>
            @endif
        </div>

        <p class="text-xs text-gray-400 leading-6">
            ردیف‌ها محتوای زبان پیش‌فرض‌اند (مبدأ ترجمه). «+ افزودن» یک کپی کامل — شامل چیدمان آرت‌منتور و
            تنظیمات سئو — به‌صورت <b>پیش‌نویس</b> می‌سازد و شما را به فرم ویرایشش می‌برد.
            @if($only === 'missing')
                فیلتر «فقط ناقص‌ها» ردیف‌هایی را نشان می‌دهد که دست‌کم یک زبانشان ترجمه ندارد.
            @endif
        </p>
    @endif
</div>
@endsection
