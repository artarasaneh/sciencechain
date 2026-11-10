{{--
    «سئو ‹ درون‌ریزی از وردپرس» (ماژول سئو فاز ۴d — ۲۰۲۶-۱۱-۰۹). مرحله ۱: بارگذاری WXR؛ مرحله ۲: پیش‌نمایش (چه چیزی برای کدام
    نوشته/برگه پر می‌شود) ⇒ «اعمال». فقط فیلدهای خالی پر می‌شوند؛ مقادیر حاوی متغیر قالب وردپرس رد می‌شوند.
--}}
@extends('admin.layouts.app')

@section('title', 'درون‌ریزی از وردپرس')
@section('page-title', 'درون‌ریزی سئو از وردپرس')

@section('content')
<div class="max-w-5xl space-y-4">
    <form method="POST" action="{{ route('admin.seo.import.preview') }}" enctype="multipart/form-data" class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3">
        @csrf
        <div class="flex items-center gap-3">
            <label for="wpFile" class="w-40 shrink-0 text-sm text-gray-600">فایل خروجی وردپرس</label>
            <input type="file" id="wpFile" name="file" accept=".xml,text/xml,application/xml" class="text-sm flex-1" required>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg whitespace-nowrap" title="پیش‌نمایش">پیش‌نمایش</button>
        </div>
        @if($errors->any())<p class="text-sm text-red-600">{{ $errors->first() }}</p>@endif
        <p class="text-xs text-gray-500 leading-6">در وردپرس: «ابزارها ‹ برون‌بری ‹ همه‌ی محتوا». داده‌ی سئوی Yoast و Rank Math (عنوان، توضیحات، کلمه کلیدی، canonical، noindex،
            عنوان/توضیحات شبکه‌ها) برای نوشته/برگه‌ای که <strong>همین‌جا با همان نامک وجود دارد</strong> وارد می‌شود؛ خودِ محتوا وارد نمی‌شود.
            فقط فیلدهای خالی پر می‌شوند و مقدارهایی که متغیر قالب دارند (مثل <code dir="ltr">%%title%%</code>) نادیده گرفته می‌شوند.</p>
    </form>

    @if($rows !== null)
        @php
            $wpReady = collect($rows)->filter(fn ($r) => $r['id'] && $r['fill'])->count();
            $wpMissing = collect($rows)->whereNull('id')->count();
        @endphp
        <div class="bg-white rounded-xl shadow-sm border border-gray-100">
            <div class="p-4 flex items-center gap-3 border-b border-gray-100 text-sm">
                <span>{{ \Modules\Seo\Support\SeoAnalyzer::fa(count($rows)) }} مورد با داده‌ی سئو — <strong>{{ \Modules\Seo\Support\SeoAnalyzer::fa($wpReady) }}</strong> قابل اعمال، {{ \Modules\Seo\Support\SeoAnalyzer::fa($wpMissing) }} بدون معادل این‌جا</span>
                @if($wpReady > 0)
                    <form method="POST" action="{{ route('admin.seo.import.apply') }}" class="mr-auto">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">
                        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-5 py-2 rounded-lg whitespace-nowrap" title="اعمال">اعمال</button>
                    </form>
                @endif
            </div>
            <table class="w-full text-sm">
                <thead class="text-xs text-gray-500 bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-right">نامک</th>
                        <th class="px-4 py-3 text-right">نوع</th>
                        <th class="px-4 py-3 text-right">منبع</th>
                        <th class="px-4 py-3 text-right">پر می‌شود</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($rows as $wpRow)
                        <tr data-import-row="{{ $wpRow['slug'] }}">
                            <td class="px-4 py-2 text-xs max-w-[16rem] truncate" title="{{ $wpRow['title'] }}">{{ $wpRow['slug'] }}</td>
                            <td class="px-4 py-2 text-xs">{{ $wpRow['type'] === 'page' ? 'برگه' : 'نوشته' }}</td>
                            <td class="px-4 py-2 text-xs">{{ $wpRow['source'] }}</td>
                            <td class="px-4 py-2 text-xs">
                                @if(! $wpRow['id'])
                                    <span class="text-gray-400">این نامک این‌جا وجود ندارد</span>
                                @elseif(! $wpRow['fill'])
                                    <span class="text-gray-400">همه‌ی فیلدها از قبل پر است</span>
                                @else
                                    {{ collect(array_keys($wpRow['fill']))->map(fn ($k) => \Modules\Seo\Support\WordPressImporter::FIELDS[$k] ?? $k)->implode('، ') }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
