{{--
    «سئو ‹ ویرایش گروهی» (ماژول سئو فاز ۴d — ۲۰۲۶-۱۱-۰۹). هر ردیف که تغییر کند علامت changed می‌گیرد و فقط همان‌ها ذخیره
    می‌شوند (SeoBulkController::update). عنوان/توضیحات همان ستون‌های meta_* مدل؛ کلمه کلیدی و noindex در seo_meta.
--}}
@extends('admin.layouts.app')

@section('title', 'ویرایش گروهی سئو')
@section('page-title', 'ویرایش گروهی سئو')

@section('content')
@php
    $bkInput = 'w-full border border-gray-200 rounded-lg px-2 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500';
@endphp
<div class="space-y-4">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-3">
        <div class="flex gap-1 text-sm">
            @foreach(['post' => 'نوشته‌ها', 'page' => 'برگه‌ها'] as $bkT => $bkL)
                <a href="{{ route('admin.seo.bulk', ['type' => $bkT]) }}" title="{{ $bkL }}"
                   class="px-3 py-1.5 rounded-lg whitespace-nowrap {{ $type === $bkT ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100' }}">{{ $bkL }}</a>
            @endforeach
        </div>
        <form method="GET" class="flex items-center gap-2 mr-auto">
            <input type="hidden" name="type" value="{{ $type }}">
            <label for="bkQ" class="text-sm text-gray-600">جستجو</label>
            <input id="bkQ" name="q" value="{{ $q }}" class="{{ $bkInput }} w-56" dir="auto">
        </form>
    </div>

    @if($errors->any())
        <div class="bg-red-50 text-red-700 text-sm rounded-lg p-3">@foreach($errors->all() as $bkE)<div>{{ $bkE }}</div>@endforeach</div>
    @endif

    <form method="POST" action="{{ route('admin.seo.bulk.update') }}" class="bg-white rounded-xl shadow-sm border border-gray-100" x-data="{ dirty: 0 }">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">
        <div class="p-4 flex items-center gap-3 border-b border-gray-100">
            <span class="text-xs text-gray-500" x-text="dirty ? dirty + ' ردیف تغییر کرده' : 'هر فیلدی را عوض کنید و در پایان «ذخیره» بزنید.'"></span>
            <button type="submit" class="mr-auto bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg whitespace-nowrap disabled:opacity-50" :disabled="!dirty" title="ذخیره">ذخیره</button>
        </div>
        <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-xs text-gray-500 bg-gray-50">
                <tr>
                    <th class="px-3 py-3 text-right min-w-[11rem] w-48">{{ $type === 'page' ? 'برگه' : 'نوشته' }}</th>
                    <th class="px-3 py-3 text-right min-w-[14rem]">عنوان سئو</th>
                    <th class="px-3 py-3 text-right min-w-[16rem]">توضیحات سئو</th>
                    <th class="px-3 py-3 text-right min-w-[9rem] w-40">کلمه کلیدی کانونی</th>
                    <th class="px-3 py-3 text-center w-16" title="ایندکس نشود">noindex</th>
                    <th class="px-3 py-3 text-center w-16">امتیاز</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($items as $bk)
                    @php $bkMeta = $metas[$bk->id] ?? null; @endphp
                    <tr x-data="{ changed: false }" @input="if (!changed) { changed = true; dirty++ }" @change="if (!changed) { changed = true; dirty++ }"
                        :class="changed ? 'bg-amber-50' : ''" data-bulk-row="{{ $bk->id }}">
                        <td class="px-3 py-2 align-top">
                            <a href="{{ $type === 'page' ? route('admin.pages.edit', $bk) : route('admin.posts.edit', $bk) }}" class="text-blue-600 hover:underline line-clamp-2 text-xs" title="{{ $bk->title }}">{{ $bk->title }}</a>
                            @if($bk->status !== 'published')<span class="text-[10px] text-gray-400">پیش‌نویس</span>@endif
                            <input type="hidden" name="rows[{{ $bk->id }}][changed]" :value="changed ? 1 : 0">
                        </td>
                        <td class="px-3 py-2 align-top"><input name="rows[{{ $bk->id }}][meta_title]" maxlength="{{ $limits[0] }}" class="{{ $bkInput }}" value="{{ $bk->meta_title }}" placeholder="{{ $bk->title }}"></td>
                        <td class="px-3 py-2 align-top"><textarea name="rows[{{ $bk->id }}][meta_description]" maxlength="{{ $limits[1] }}" rows="2" class="{{ $bkInput }} resize-y" style="min-height:3.25rem">{{ $bk->meta_description }}</textarea></td>
                        <td class="px-3 py-2 align-top"><input name="rows[{{ $bk->id }}][focus_keyword]" maxlength="191" class="{{ $bkInput }}" value="{{ $bkMeta?->focus_keyword }}"></td>
                        <td class="px-3 py-2 align-top text-center"><input type="checkbox" name="rows[{{ $bk->id }}][noindex]" value="1" class="rounded" @checked($bkMeta?->robots_noindex)></td>
                        <td class="px-3 py-2 align-top text-center">@include('seo::score-badge', ['score' => $bkMeta?->score])</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-gray-400">موردی یافت نشد.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </form>
    <div>{{ $items->links() }}</div>
</div>
@endsection
