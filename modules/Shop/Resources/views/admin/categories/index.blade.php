@extends('admin.layouts.app')

@section('title', 'دسته‌بندی محصولات')
@section('page-title', 'دسته‌بندی محصولات')

@section('content')

@php
    /* ستون‌های زبان: هر دسته‌ی محصول یک ردیف به زبان انتخاب‌شده‌ی فهرست (کنترلر با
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
        <p class="text-sm text-gray-500">{{ $categories->total() }} دسته‌بندی</p>
        @if($trxOn && view()->exists('translation::list-locale-tabs'))
            @include('translation::list-locale-tabs')
        @endif
    </div>
    <a href="{{ route('admin.shop.categories.create') }}"
       class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        دسته‌بندی جدید
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    @if($categories->isEmpty())
        <div class="p-12 text-center">
            <p class="text-gray-400 text-sm">هیچ دسته‌بندی ثبت نشده است.</p>
        </div>
    @else
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-100 bg-gray-50 text-xs text-gray-500">
                    <th class="text-right px-4 py-3 font-medium">نام</th>
                    <th class="text-right px-4 py-3 font-medium">والد</th>
                    <th class="text-right px-4 py-3 font-medium">وضعیت</th>
                    <th class="text-right px-4 py-3 font-medium">ترتیب</th>
                    @if($trxOn)
                        @include('translation::list-head')
                    @endif
                    <th class="text-right px-4 py-3 font-medium w-28">عملیات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($categories as $cat)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-4 py-3 font-medium text-gray-800 text-right" dir="auto">{{ $cat->name }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $cat->parent?->name ?? '—' }}</td>
                        <td class="px-4 py-3">
                            @if($cat->is_active)
                                <span class="inline-block bg-green-50 text-green-700 text-xs font-medium px-2 py-0.5 rounded-full">فعال</span>
                            @else
                                <span class="inline-block bg-gray-100 text-gray-500 text-xs font-medium px-2 py-0.5 rounded-full">غیرفعال</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-500">{{ $cat->order_column }}</td>
                        @if($trxOn)
                            @include('translation::list-cells', ['model' => $cat, 'type' => 'product_category', 'families' => $trxFamilies])
                        @endif
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.shop.categories.edit', $cat) }}"
                                   class="text-blue-600 hover:text-blue-800 text-xs font-medium">ویرایش</a>
                                <form method="POST" action="{{ route('admin.shop.categories.destroy', $cat) }}"
                                      id="del-cat-{{ $cat->id }}"
                                      onsubmit="return confirm('دسته‌بندی «{{ $cat->name }}» حذف شود؟')">
                                    @csrf @method('DELETE')
                                </form>
                                <button type="submit" form="del-cat-{{ $cat->id }}"
                                        class="text-red-500 hover:text-red-700 text-xs">حذف</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-4 py-3 border-t border-gray-100">{{ $categories->links() }}</div>
    @endif
</div>

@endsection
