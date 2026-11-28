{{--
    «چندزبانگی ‹ ترجمه‌ی رشته‌ها» — مقدار تنظیمات متنی سایت (عنوان، شعار، متن دکمه‌ها و
    برچسب‌های قالب/کاستومایزر) در هر زبان. مقدار خالی = بدون ترجمه ⇒ همان متن زبان پیش‌فرض.
--}}
@extends('admin.layouts.app')

@section('title', 'ترجمه‌ی رشته‌ها')
@section('page-title', 'ترجمه‌ی رشته‌ها')

@section('content')
@php
    $strInput = 'border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500';
@endphp

<div class="max-w-5xl space-y-4">

    @if(session('success'))
        <div class="bg-green-50 border border-green-100 text-green-800 rounded-xl p-3 text-sm">{{ session('success') }}</div>
    @endif

    @if($languages->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 text-sm text-gray-600">
            هنوز زبان دومی اضافه نشده. از صفحه‌ی
            <a href="{{ route('admin.languages.index') }}" class="text-blue-600 hover:underline">زبان‌ها</a>
            یک زبان اضافه کنید.
        </div>
    @else
        {{-- انتخاب زبان --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center gap-2 flex-wrap">
            @foreach($languages as $strLang)
                <a href="{{ route('admin.languages.strings', ['locale' => $strLang->code]) }}"
                   class="text-sm px-3 py-1.5 rounded-lg {{ $language?->code === $strLang->code ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
                   title="{{ $strLang->name }}">{{ $strLang->flag }} {{ $strLang->name }}</a>
            @endforeach
        </div>

        @if($language !== null)
            <form method="GET" action="{{ route('admin.languages.strings') }}"
                  class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center justify-between gap-3">
                <input type="hidden" name="locale" value="{{ $language->code }}">
                <label for="strSearch" class="text-sm text-gray-600 shrink-0">جستجو در کلید یا متن</label>
                <span class="flex items-center gap-2">
                    <input id="strSearch" name="q" value="{{ $search }}" class="{{ $strInput }} w-64" placeholder="مثلاً site_title">
                    <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-sm px-4 py-2 rounded-lg" title="جستجو">جستجو</button>
                </span>
            </form>

            {{-- ورود/خروج CSV: برای سپردن ترجمه به مترجم بیرونی بدون دادن دسترسی پنل --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-gray-600 shrink-0">خروجی CSV همه‌ی رشته‌های این زبان</span>
                    <a href="{{ route('admin.languages.strings.export', ['locale' => $language->code]) }}"
                       class="bg-gray-100 hover:bg-gray-200 text-sm px-4 py-2 rounded-lg shrink-0"
                       title="دریافت فایل CSV">دریافت CSV</a>
                </div>

                <form method="POST" action="{{ route('admin.languages.strings.import') }}" enctype="multipart/form-data"
                      class="flex items-center justify-between gap-3 pt-3 border-t border-gray-50">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $language->code }}">
                    <label for="strCsv" class="text-sm text-gray-600 shrink-0">ورود فایل CSV ترجمه‌شده</label>
                    <span class="flex items-center gap-2">
                        <input id="strCsv" type="file" name="file" accept=".csv,text/csv" required
                               class="text-sm file:mr-2 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-1.5 file:text-sm">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg" title="ورود">ورود</button>
                    </span>
                </form>

                <p class="text-xs text-gray-400 leading-6">
                    ستون‌ها: <span dir="ltr" class="font-mono">group,key,original,translation</span>. فقط ستون آخر خوانده
                    می‌شود؛ <span dir="ltr" class="font-mono">original</span> فقط برای دیدن متن اصلی است. کلیدی که در
                    همین صفحه نباشد نادیده گرفته می‌شود (گزارشش بعد از ورود می‌آید) و سلول خالی ترجمه را پاک می‌کند.
                    فایل با BOM ذخیره می‌شود تا Excel فارسی را درست نشان دهد.
                </p>
            </div>

            <form method="POST" action="{{ route('admin.languages.strings.update') }}"
                  class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                @csrf
                <input type="hidden" name="locale" value="{{ $language->code }}">

                {{-- table-fixed اجباری است: بدون آن، یک مقدار بلند ستون را پهن می‌کند، جدول از کارت
                     بیرون می‌زند و ستون «ترجمه» از دید خارج می‌شود (truncate هم بی‌اثر می‌ماند). --}}
                <table class="w-full text-sm table-fixed">
                    <thead class="bg-gray-50 text-gray-500 text-xs">
                        <tr>
                            <th class="px-4 py-2 text-right font-medium w-1/4">کلید</th>
                            <th class="px-4 py-2 text-right font-medium w-1/3">متن زبان پیش‌فرض</th>
                            <th class="px-4 py-2 text-right font-medium">ترجمه ({{ $language->name }})</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($rows as $strRow)
                            <tr class="hover:bg-gray-50/60">
                                <td class="px-4 py-2 align-middle">
                                    <span class="font-mono text-xs text-gray-600 block truncate" dir="ltr"
                                          title="{{ $strRow['key'] }}">{{ $strRow['key'] }}</span>
                                </td>
                                <td class="px-4 py-2 align-middle">
                                    <span class="text-xs text-gray-500 block truncate" title="{{ $strRow['original'] }}">{{ $strRow['original'] }}</span>
                                </td>
                                <td class="px-4 py-2 align-middle">
                                    {{-- placeholder عمداً متن اصلی نیست: کاربر نباید فیلد خالی را
                                         «ترجمه‌شده» ببیند (دام شناخته‌شده‌ی placeholder — RULES.md درس‌های کلیدی) --}}
                                    <input name="values[{{ $strRow['key'] }}]" value="{{ $strRow['value'] }}"
                                           dir="{{ $language->dir() }}" class="{{ $strInput }} w-full"
                                           placeholder="بدون ترجمه">
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-6 text-center text-sm text-gray-500">تنظیم متنی‌ای برای ترجمه پیدا نشد.</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="p-4 border-t border-gray-50 flex items-center gap-3">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg" title="ذخیره">ذخیره</button>
                    <span class="text-xs text-gray-400">
                        فیلد خالی = بدون ترجمه ⇒ همان متن زبان پیش‌فرض نمایش داده می‌شود. فقط تنظیمات متنی اینجا می‌آیند؛
                        رنگ، اندازه، مسیر فایل و تنظیمات رفتاری عمداً ترجمه‌شدنی نیستند.
                    </span>
                </div>
            </form>

            {{-- رابط پنل مدیریت: رشته‌هایی که حین باز شدن صفحه‌های پنل دیده شده‌اند --}}
            <form method="POST" action="{{ route('admin.languages.strings.update') }}"
                  class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                @csrf
                <input type="hidden" name="locale" value="{{ $language->code }}">

                <div class="p-4 border-b border-gray-50 flex items-center justify-between gap-3 flex-wrap">
                    <h3 class="text-sm font-semibold text-gray-700">رابط پنل مدیریت</h3>
                    <span class="flex items-center gap-3 text-xs text-gray-500">
                        <span>{{ number_format($adminUiStats['total']) }} رشته، {{ number_format($adminUiStats['missing']) }} ترجمه‌نشده</span>
                        <a href="{{ route('admin.languages.strings', array_filter(['locale' => $language->code, 'q' => $search, 'only' => $onlyMissing ? null : 'missing'])) }}"
                           class="text-blue-600 hover:underline"
                           title="{{ $onlyMissing ? 'نمایش همه‌ی رشته‌ها' : 'فقط رشته‌های ترجمه‌نشده' }}">{{ $onlyMissing ? 'نمایش همه' : 'فقط ترجمه‌نشده‌ها' }}</a>
                    </span>
                </div>

                <table class="w-full text-sm table-fixed">
                    <thead class="bg-gray-50 text-gray-500 text-xs">
                        <tr>
                            <th class="px-4 py-2 text-right font-medium w-1/2">متن فارسی در پنل</th>
                            <th class="px-4 py-2 text-right font-medium">ترجمه ({{ $language->name }})</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($adminUi as $uiRow)
                            <tr class="hover:bg-gray-50/60">
                                <td class="px-4 py-2 align-middle">
                                    <span class="block truncate" title="{{ $uiRow['key'] }}">{{ $uiRow['key'] }}</span>
                                </td>
                                <td class="px-4 py-2 align-middle">
                                    <input name="admin_ui[{{ $uiRow['key'] }}]" value="{{ $uiRow['value'] }}"
                                           dir="{{ $language->dir() }}" class="{{ $strInput }} w-full"
                                           placeholder="{{ $uiRow['seeded'] ? 'ترجمه‌ی پیش‌فرض ماژول' : 'بدون ترجمه' }}">
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="px-4 py-6 text-center text-sm text-gray-500">
                                رشته‌ای برای نمایش نیست. زبان پنل را روی «{{ $language->name }}» بگذارید و چند صفحه‌ی پنل را باز کنید؛ متن‌های دیده‌شده خودکار اینجا فهرست می‌شوند.
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="p-4 border-t border-gray-50 flex items-center gap-3">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg" title="ذخیره">ذخیره</button>
                    <span class="text-xs text-gray-400 leading-6">
                        این فهرست خودکار پر می‌شود: هر متن فارسیِ تازه‌ای که در صفحه‌های پنل دیده شود اینجا اضافه می‌شود
                        (حداکثر {{ number_format($adminUiLimit) }} ردیف در هر صفحه). ترجمه‌ی شما بر ترجمه‌ی پیش‌فرض ماژول اولویت دارد.
                    </span>
                </div>
            </form>

            {{-- متن‌های ثابت قالب که در تنظیمات نیستند (با t_string در قالب صدا زده می‌شوند) --}}
            @if(! empty($themeStrings))
                <form method="POST" action="{{ route('admin.languages.strings.update') }}"
                      class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $language->code }}">
                    <h3 class="text-sm font-semibold text-gray-700">متن‌های ثابت قالب</h3>
                    @foreach($themeStrings as $strKey => $strValue)
                        <div class="flex items-center justify-between gap-3">
                            <label for="thm-{{ $loop->index }}" class="text-sm text-gray-600 shrink-0 font-mono text-xs truncate max-w-xs"
                                   dir="ltr" title="{{ $strKey }}">{{ $strKey }}</label>
                            <input id="thm-{{ $loop->index }}" name="theme[{{ $strKey }}]" value="{{ $strValue }}"
                                   dir="{{ $language->dir() }}" class="{{ $strInput }} w-80">
                        </div>
                    @endforeach
                    <div class="pt-2 border-t border-gray-50">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg" title="ذخیره">ذخیره</button>
                    </div>
                </form>
            @endif
        @endif
    @endif
</div>
@endsection
