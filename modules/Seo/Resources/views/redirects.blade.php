{{--
    «سئو ‹ ریدایرکت‌ها» (ماژول سئو فاز ۴c — ۲۰۲۶-۱۱-۰۹، طرح تأییدشده‌ی کاربر): فرم افزودن بالا (از → به → نوع → کد)، جدول
    قابل‌جستجو پایین با بازدید و حذف. ریدایرکت‌های «خودکار» با تغییر نامک محتوای منتشرشده ساخته می‌شوند.
--}}
@extends('admin.layouts.app')

@section('title', 'ریدایرکت‌ها')
@section('page-title', 'ریدایرکت‌ها')

@section('content')
@php
    $rdInput = 'border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500';
    // select در RTL: فلش پلاگین forms سمت چپ (وگرنه روی متن راست‌چین می‌افتاد)
    $rdSelect = 'border border-gray-200 rounded-lg pr-3 pl-9 py-2 text-sm bg-[left_0.5rem_center] focus:outline-none focus:ring-2 focus:ring-blue-500';
@endphp
<div class="max-w-5xl space-y-4">
    <form method="POST" action="{{ route('admin.seo.redirects.store') }}" class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3"
          x-data="{ code: '{{ old('status_code', 301) }}' }">
        @csrf
        <div class="flex items-center gap-3">
            <label for="rdSource" class="w-10 shrink-0 text-sm text-gray-600">از</label>
            <input id="rdSource" name="source" dir="ltr" maxlength="500" class="{{ $rdInput }} flex-1" placeholder="/old-page" value="{{ old('source', $prefill) }}" required>
            <label for="rdTarget" class="w-10 shrink-0 text-sm text-gray-600 text-center">به</label>
            <input id="rdTarget" name="target" dir="ltr" maxlength="1000" class="{{ $rdInput }} flex-1" placeholder="/new-page"
                   value="{{ old('target') }}" :disabled="code === '410'" :class="code === '410' ? 'bg-gray-100' : ''">
        </div>
        <div class="flex items-center gap-3">
            <label for="rdMatch" class="w-10 shrink-0 text-sm text-gray-600">نوع</label>
            <select id="rdMatch" name="match_type" class="{{ $rdSelect }}">
                @foreach(\Modules\Seo\Models\SeoRedirect::MATCH_TYPES as $rdK => $rdL)
                    <option value="{{ $rdK }}" @selected(old('match_type', 'exact') === $rdK)>{{ $rdL }}</option>
                @endforeach
            </select>
            <label for="rdCode" class="w-10 shrink-0 text-sm text-gray-600 text-center">کد</label>
            <select id="rdCode" name="status_code" class="{{ $rdSelect }}" x-model="code">
                @foreach(\Modules\Seo\Models\SeoRedirect::CODES as $rdK => $rdL)
                    <option value="{{ $rdK }}">{{ $rdL }}</option>
                @endforeach
            </select>
            <button type="submit" class="mr-auto bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg whitespace-nowrap" title="افزودن">افزودن</button>
        </div>
        @if($errors->any())
            <p class="text-sm text-red-600">{{ $errors->first() }}</p>
        @endif
        <p class="text-xs text-gray-400">«شروع با»: هر آدرسی که با مبدأ شروع شود، با حفظ بقیه‌ی مسیر به مقصد می‌رود (‎/old-blog/x ← /blog/x). کوئری‌استرینگ (مثل utm) حفظ می‌شود.</p>
    </form>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <form method="GET" class="p-4 flex items-center gap-3 border-b border-gray-100">
            <label for="rdQ" class="text-sm text-gray-600 shrink-0">جستجو</label>
            <input id="rdQ" name="q" value="{{ $q }}" class="{{ $rdInput }} w-64" dir="auto">
            <span class="text-xs text-gray-400 mr-auto">{{ \Modules\Seo\Support\SeoAnalyzer::fa($redirects->total()) }} ریدایرکت</span>
        </form>
        <table class="w-full text-sm">
            <thead class="text-xs text-gray-500 bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right">از</th>
                    <th class="px-4 py-3 text-right">به</th>
                    <th class="px-4 py-3 text-right">نوع</th>
                    <th class="px-4 py-3 text-right">کد</th>
                    <th class="px-4 py-3 text-right">بازدید</th>
                    <th class="px-4 py-3 w-12"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($redirects as $rd)
                    <tr data-redirect="{{ $rd->id }}">
                        <td class="px-4 py-2 font-mono text-xs max-w-[16rem] truncate" dir="ltr" title="{{ $rd->source }}">{{ $rd->source }}{{ $rd->match_type === 'prefix' ? '/*' : '' }}</td>
                        <td class="px-4 py-2 font-mono text-xs max-w-[16rem] truncate" dir="ltr" title="{{ $rd->target }}">{{ $rd->target ?? '—' }}</td>
                        <td class="px-4 py-2 text-xs whitespace-nowrap">
                            {{ \Modules\Seo\Models\SeoRedirect::MATCH_TYPES[$rd->match_type] ?? $rd->match_type }}
                            @if($rd->is_auto)<span class="mr-1 text-[10px] px-1.5 py-0.5 rounded bg-blue-50 text-blue-600">خودکار</span>@endif
                        </td>
                        <td class="px-4 py-2 text-xs">{{ $rd->status_code }}</td>
                        <td class="px-4 py-2 text-xs">{{ \Modules\Seo\Support\SeoAnalyzer::fa($rd->hits) }}</td>
                        <td class="px-4 py-2">
                            <form method="POST" action="{{ route('admin.seo.redirects.destroy', $rd) }}" onsubmit="return confirm('این ریدایرکت حذف شود؟')">
                                @csrf @method('DELETE')
                                <button type="submit" class="p-1.5 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg" title="حذف">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-gray-400">ریدایرکتی ثبت نشده است.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $redirects->links() }}</div>
    </div>
</div>
@endsection
