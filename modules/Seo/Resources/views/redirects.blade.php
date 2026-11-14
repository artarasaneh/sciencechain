{{--
    «سئو ‹ ریدایرکت‌ها» (ماژول سئو فاز ۴c — ۲۰۲۶-۱۱-۰۹، طرح تأییدشده‌ی کاربر): فرم افزودن بالا (از → به → نوع → کد)، جدول
    قابل‌جستجو پایین با بازدید و حذف. ریدایرکت‌های «خودکار» با تغییر نامک محتوای منتشرشده ساخته می‌شوند.
    ۲۰۲۶-۱۱-۱۴: ویرایش هر ردیف (همان فرم، درون‌خطی)، کلید فعال/غیرفعال، و درون‌ریزی گروهی CSV.
--}}
@extends('admin.layouts.app')

@section('title', 'ریدایرکت‌ها')
@section('page-title', 'ریدایرکت‌ها')

@section('content')
@php
    $rdInput = 'border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500';
    // select در RTL: فلش پلاگین forms سمت چپ (وگرنه روی متن راست‌چین می‌افتاد)
    $rdSelect = 'border border-gray-200 rounded-lg pr-3 pl-9 py-2 text-sm bg-[left_0.5rem_center] focus:outline-none focus:ring-2 focus:ring-blue-500';
    $rdEditId = (int) (session('editId') ?? $editId ?? 0);
@endphp
<div class="max-w-5xl space-y-4" x-data="{ edit: {{ $rdEditId ?: 'null' }}, showImport: false }">
    <form method="POST" action="{{ route('admin.seo.redirects.store') }}" class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3"
          x-data="{ code: '{{ old('status_code', 301) }}' }" x-show="edit === null">
        @csrf
        <div class="flex items-center gap-3">
            <label for="rdSource" class="w-10 shrink-0 text-sm text-gray-600">از</label>
            <input id="rdSource" name="source" dir="ltr" maxlength="500" class="{{ $rdInput }} flex-1" placeholder="/old-page" value="{{ $rdEditId ? '' : old('source', $prefill) }}" required>
            <label for="rdTarget" class="w-10 shrink-0 text-sm text-gray-600 text-center">به</label>
            <input id="rdTarget" name="target" dir="ltr" maxlength="1000" class="{{ $rdInput }} flex-1" placeholder="/new-page"
                   value="{{ $rdEditId ? '' : old('target') }}" :disabled="code === '410'" :class="code === '410' ? 'bg-gray-100' : ''">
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
        @if($errors->any() && ! $rdEditId)
            <p class="text-sm text-red-600">{{ $errors->first() }}</p>
        @endif
        <p class="text-xs text-gray-400">«شروع با»: هر آدرسی که با مبدأ شروع شود، با حفظ بقیه‌ی مسیر به مقصد می‌رود (‎/old-blog/x ← /blog/x). کوئری‌استرینگ (مثل utm) حفظ می‌شود.</p>
        <div class="flex items-center gap-3 pt-2 border-t border-gray-50">
            <button type="button" class="text-xs text-blue-600 hover:underline" @click="showImport = ! showImport" title="درون‌ریزی گروهی از فایل CSV">درون‌ریزی گروهی از CSV</button>
        </div>
    </form>

    {{-- درون‌ریزی گروهی CSV (مناسب مهاجرت از سایت قبلی) --}}
    <form method="POST" action="{{ route('admin.seo.redirects.import') }}" enctype="multipart/form-data" x-show="showImport" x-cloak
          class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3">
        @csrf
        <div class="flex items-center gap-3">
            <label for="rdFile" class="shrink-0 text-sm text-gray-600">فایل CSV</label>
            <input id="rdFile" type="file" name="file" accept=".csv,text/csv,text/plain" class="{{ $rdInput }} flex-1" required>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg whitespace-nowrap" title="درون‌ریزی">درون‌ریزی</button>
        </div>
        @error('file')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
        <p class="text-xs text-gray-400" dir="ltr">هر خط: <span class="font-mono">/old-page,/new-page,301,exact</span> — کد و نوع اختیاری‌اند (پیش‌فرض 301 و «دقیقاً»). سطر عنوان و مبدأهای تکراری رد می‌شوند.</p>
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
                    <th class="px-4 py-3 text-right">فعال</th>
                    <th class="px-4 py-3 w-20"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($redirects as $rd)
                    @php $rdOff = ! $rd->is_active; @endphp
                    <tr data-redirect="{{ $rd->id }}" x-show="edit !== {{ $rd->id }}" class="{{ $rdOff ? 'opacity-50' : '' }}">
                        <td class="px-4 py-2 font-mono text-xs max-w-[16rem] truncate" dir="ltr" title="{{ $rd->source }}">{{ $rd->source }}{{ $rd->match_type === 'prefix' ? '/*' : '' }}</td>
                        <td class="px-4 py-2 font-mono text-xs max-w-[16rem] truncate" dir="ltr" title="{{ $rd->target }}">{{ $rd->target ?? '—' }}</td>
                        <td class="px-4 py-2 text-xs whitespace-nowrap">
                            {{ \Modules\Seo\Models\SeoRedirect::MATCH_TYPES[$rd->match_type] ?? $rd->match_type }}
                            @if($rd->is_auto)<span class="mr-1 text-[10px] px-1.5 py-0.5 rounded bg-blue-50 text-blue-600">خودکار</span>@endif
                        </td>
                        <td class="px-4 py-2 text-xs">{{ $rd->status_code }}</td>
                        <td class="px-4 py-2 text-xs">{{ \Modules\Seo\Support\SeoAnalyzer::fa($rd->hits) }}</td>
                        <td class="px-4 py-2">
                            {{-- کلید فعال/غیرفعال: ریدایرکت غیرفعال اصلاً اعمال نمی‌شود، اما ردیفش (و بازدیدهایش) می‌ماند --}}
                            <form method="POST" action="{{ route('admin.seo.redirects.toggle', $rd) }}">
                                @csrf
                                <button type="submit" title="{{ $rdOff ? 'فعال کردن' : 'غیرفعال کردن' }}"
                                        class="relative w-9 h-5 rounded-full transition {{ $rdOff ? 'bg-gray-200' : 'bg-blue-600' }}">
                                    <span class="absolute top-0.5 w-4 h-4 bg-white rounded-full shadow transition {{ $rdOff ? 'right-0.5' : 'left-0.5' }}"></span>
                                </button>
                            </form>
                        </td>
                        <td class="px-4 py-2">
                            <div class="flex items-center gap-1">
                                <button type="button" @click="edit = {{ $rd->id }}" title="ویرایش"
                                        class="p-1.5 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <form method="POST" action="{{ route('admin.seo.redirects.destroy', $rd) }}" onsubmit="return confirm('این ریدایرکت حذف شود؟')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-1.5 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg" title="حذف">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    {{-- فرم ویرایش درون‌خطی: همان چیدمان تک‌خطی فرم افزودن (RULES.md ۲.۱) --}}
                    <tr x-show="edit === {{ $rd->id }}" x-cloak class="bg-blue-50/40">
                        <td colspan="7" class="px-4 py-4">
                            <form method="POST" action="{{ route('admin.seo.redirects.update', $rd) }}" class="space-y-3"
                                  x-data="{ code: '{{ $rdEditId === $rd->id ? old('status_code', $rd->status_code) : $rd->status_code }}' }">
                                @csrf @method('PUT')
                                <div class="flex items-center gap-3">
                                    <label for="rdSource{{ $rd->id }}" class="w-10 shrink-0 text-sm text-gray-600">از</label>
                                    <input id="rdSource{{ $rd->id }}" name="source" dir="ltr" maxlength="500" class="{{ $rdInput }} flex-1"
                                           value="{{ $rdEditId === $rd->id ? old('source', $rd->source) : $rd->source }}" required>
                                    <label for="rdTarget{{ $rd->id }}" class="w-10 shrink-0 text-sm text-gray-600 text-center">به</label>
                                    <input id="rdTarget{{ $rd->id }}" name="target" dir="ltr" maxlength="1000" class="{{ $rdInput }} flex-1" placeholder="/new-page"
                                           value="{{ $rdEditId === $rd->id ? old('target', $rd->target) : $rd->target }}" :disabled="code === '410'" :class="code === '410' ? 'bg-gray-100' : ''">
                                </div>
                                <div class="flex items-center gap-3">
                                    <label for="rdMatch{{ $rd->id }}" class="w-10 shrink-0 text-sm text-gray-600">نوع</label>
                                    <select id="rdMatch{{ $rd->id }}" name="match_type" class="{{ $rdSelect }}">
                                        @foreach(\Modules\Seo\Models\SeoRedirect::MATCH_TYPES as $rdK => $rdL)
                                            <option value="{{ $rdK }}" @selected(($rdEditId === $rd->id ? old('match_type', $rd->match_type) : $rd->match_type) === $rdK)>{{ $rdL }}</option>
                                        @endforeach
                                    </select>
                                    <label for="rdCode{{ $rd->id }}" class="w-10 shrink-0 text-sm text-gray-600 text-center">کد</label>
                                    <select id="rdCode{{ $rd->id }}" name="status_code" class="{{ $rdSelect }}" x-model="code">
                                        @foreach(\Modules\Seo\Models\SeoRedirect::CODES as $rdK => $rdL)
                                            <option value="{{ $rdK }}">{{ $rdL }}</option>
                                        @endforeach
                                    </select>
                                    <div class="flex items-center gap-2 mr-auto">
                                        <button type="button" @click="edit = null" class="border border-gray-200 hover:bg-gray-50 text-gray-600 text-sm font-medium px-4 py-2 rounded-lg whitespace-nowrap" title="انصراف">انصراف</button>
                                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg whitespace-nowrap" title="ذخیره">ذخیره</button>
                                    </div>
                                </div>
                                @if($errors->any() && $rdEditId === $rd->id)
                                    <p class="text-sm text-red-600">{{ $errors->first() }}</p>
                                @endif
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-gray-400">ریدایرکتی ثبت نشده است.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $redirects->links() }}</div>
    </div>
</div>
@endsection
