{{--
    صفحه‌ی «سئو» ماژول سئو (فاز ۴b — ۲۰۲۶-۱۱-۰۹). تصمیم کاربر: صفحه‌ی جدا با ۳ تب «عنوان و توضیحات / نقشه سایت / ابزار وبمستر»
    و یک دکمه‌ی ذخیره؛ هر فیلد یک خط (لیبل راست، کنترل چپ — RULES.md ۲.۱). مقادیر: Modules\Seo\Support\SeoSettings.
    پیش‌فرض‌ها = عنوان‌های فعلی سایت؛ تا قالب/جداکننده عوض نشود هیچ عنوانی تغییر نمی‌کند.
    ورودی قالب‌ها dir="ltr": در rtl علامت‌های «%» متغیرها جابه‌جا نمایش داده می‌شدند (bidi) — مثل یک فیلد کد.
--}}
@extends('admin.layouts.app')

@section('title', 'سئو')
@section('page-title', 'سئو')

@section('content')
@php
    $seoSep = \Modules\Seo\Support\SeoSettings::separator();
    $seoInput = 'w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500';
    $seoRow = 'flex items-center gap-3';
    $seoLabel = 'w-40 shrink-0 text-sm text-gray-600 truncate';
    $seoTab = in_array(request('tab'), ['titles', 'sitemap', 'webmaster'], true) ? request('tab') : 'titles';
@endphp
<form method="POST" action="{{ route('admin.seo.settings.update') }}" x-data="{ tab: @js($seoTab) }" class="max-w-4xl">
    @csrf
    <input type="hidden" name="tab" :value="tab">

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <div class="flex items-center justify-between gap-3 border-b border-gray-100 mb-5">
            <div class="flex gap-1 text-sm">
                @foreach(['titles' => 'عنوان و توضیحات', 'sitemap' => 'نقشه سایت', 'webmaster' => 'ابزار وبمستر'] as $seoT => $seoTL)
                    <button type="button" @click="tab = '{{ $seoT }}'" title="{{ $seoTL }}" class="px-3 py-2 -mb-px border-b-2 whitespace-nowrap"
                            :class="tab === '{{ $seoT }}' ? 'border-blue-600 text-blue-600 font-medium' : 'border-transparent text-gray-500 hover:text-gray-700'">{{ $seoTL }}</button>
                @endforeach
            </div>
            <button type="submit" class="mb-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg whitespace-nowrap" title="ذخیره">ذخیره</button>
        </div>

        @if($errors->any())
            <div class="mb-4 text-sm text-red-600">{{ $errors->first() }}</div>
        @endif

        {{-- ── عنوان و توضیحات ── --}}
        <div x-show="tab === 'titles'" class="space-y-4">
            <div class="{{ $seoRow }}">
                <span class="{{ $seoLabel }}" title="جداکننده">جداکننده</span>
                <div class="flex gap-1">
                    @foreach(\Modules\Seo\Support\SeoSettings::SEPARATORS as $seoS)
                        <label class="cursor-pointer" title="{{ $seoS }}">
                            <input type="radio" name="separator" value="{{ $seoS }}" class="peer sr-only" @checked(old('separator', $seoSep) === $seoS)>
                            <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-gray-200 text-sm peer-checked:border-blue-600 peer-checked:bg-blue-50 peer-checked:text-blue-700">{{ $seoS }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            @foreach($types as $seoType => [$seoTypeLabel, $seoDefault])
                @php
                    $seoTitleVal = \Modules\Seo\Support\SeoSettings::titleTemplate($seoType);
                    $seoDescVal = \Modules\Seo\Support\SeoSettings::descTemplate($seoType);
                @endphp
                <div class="pt-3 border-t border-gray-100 space-y-2" data-seo-type="{{ $seoType }}">
                    <div class="text-xs font-semibold text-gray-500">{{ $seoTypeLabel }}</div>
                    <div class="{{ $seoRow }}">
                        <label for="tpl-{{ $seoType }}-title" class="{{ $seoLabel }}" title="قالب عنوان">قالب عنوان</label>
                        <input type="text" id="tpl-{{ $seoType }}-title" name="tpl[{{ $seoType }}][title]" maxlength="255" dir="ltr"
                               class="{{ $seoInput }}" value="{{ old('tpl.' . $seoType . '.title', $seoTitleVal) }}" placeholder="{{ $seoDefault }}">
                    </div>
                    <div class="{{ $seoRow }}">
                        <label for="tpl-{{ $seoType }}-desc" class="{{ $seoLabel }}" title="قالب توضیحات">قالب توضیحات</label>
                        <input type="text" id="tpl-{{ $seoType }}-desc" name="tpl[{{ $seoType }}][desc]" maxlength="500" dir="ltr"
                               class="{{ $seoInput }}" value="{{ old('tpl.' . $seoType . '.desc', $seoDescVal) }}" placeholder="خالی = توضیحات خودکار فعلی">
                    </div>
                </div>
            @endforeach

            <div class="pt-3 border-t border-gray-100 text-xs text-gray-500 leading-6">
                <div class="font-semibold mb-1">متغیرها</div>
                @foreach(\Modules\Seo\Support\SeoSettings::VARIABLES as $seoVar => $seoVarLabel)
                    <span class="inline-block ml-3 whitespace-nowrap"><code class="ltr" dir="ltr">{{ $seoVar }}</code> {{ $seoVarLabel }}</span>
                @endforeach
                <p class="mt-2">قالب توضیحات فقط وقتی به کار می‌رود که آن صفحه «توضیحات سئو»ی اختصاصی نداشته باشد. عنوان سئوی اختصاصی هر نوشته/برگه جای <code dir="ltr">%title%</code> می‌نشیند.</p>
            </div>
        </div>

        {{-- ── نقشه سایت ── --}}
        <div x-show="tab === 'sitemap'" style="display:none" class="space-y-3">
            @foreach($sitemapTypes as $seoMapType => $seoMapLabel)
                <div class="{{ $seoRow }}">
                    <label for="map-{{ $seoMapType }}" class="{{ $seoLabel }}" title="{{ $seoMapLabel }}">{{ $seoMapLabel }}</label>
                    <input type="checkbox" id="map-{{ $seoMapType }}" name="sitemap[]" value="{{ $seoMapType }}" class="rounded" @checked(in_array($seoMapType, old('sitemap', $enabled), true))>
                </div>
            @endforeach
            <p class="text-xs text-gray-500 pt-2">
                نقشه‌ی سایت: <a href="{{ route('sitemap') }}" target="_blank" class="text-blue-600 hover:underline ltr" dir="ltr">{{ route('sitemap') }}</a>
                — صفحه‌های «ایندکس نشود» (جعبه‌ی سئو) و نوع‌های بدون محتوا خودکار حذف می‌شوند.
            </p>
        </div>

        {{-- ── ابزار وبمستر ── --}}
        <div x-show="tab === 'webmaster'" style="display:none" class="space-y-3">
            @foreach(['google_verification' => ['Google Search Console', 'google_search_console'], 'bing_verification' => ['Bing Webmaster', 'seo_bing_verification'], 'yandex_verification' => ['Yandex Webmaster', 'seo_yandex_verification']] as $seoField => [$seoFieldLabel, $seoKey])
                <div class="{{ $seoRow }}">
                    <label for="{{ $seoField }}" class="{{ $seoLabel }}" title="{{ $seoFieldLabel }}">{{ $seoFieldLabel }}</label>
                    <input type="text" id="{{ $seoField }}" name="{{ $seoField }}" maxlength="300" dir="ltr" class="{{ $seoInput }}"
                           value="{{ old($seoField, \App\Models\Setting::get($seoKey, '')) }}" placeholder="کد تأیید یا کل تگ متا">
                </div>
            @endforeach
            <div class="flex items-start gap-3">
                <label for="robots_txt" class="{{ $seoLabel }} pt-2" title="محتوای robots.txt">محتوای robots.txt</label>
                <div class="flex-1">
                    <textarea id="robots_txt" name="robots_txt" rows="7" dir="ltr" class="{{ $seoInput }} font-mono" style="min-height:9rem"
                              placeholder="User-agent: *&#10;Disallow: /admin/">{{ old('robots_txt', $robotsTxt) }}</textarea>
                    <p class="text-xs text-gray-500 mt-1">خالی = پیش‌فرض (بستن /admin/). خط Sitemap خودکار اضافه می‌شود.
                        <a href="{{ url('/robots.txt') }}" target="_blank" class="text-blue-600 hover:underline">مشاهده</a></p>
                </div>
            </div>

            {{-- معرفی سایت به موتورهای هوش مصنوعی — خلاصه‌ی بالای /llms.txt (بقیه‌ی فایل خودکار ساخته می‌شود) --}}
            @if(\Illuminate\Support\Facades\Route::has('llms'))
            <div class="flex items-start gap-3">
                <label for="llms_intro" class="{{ $seoLabel }} pt-2" title="معرفی برای هوش مصنوعی">معرفی برای هوش مصنوعی</label>
                {{-- ⚠️ عمداً بدون maxlength (درخواست کاربر): هر سقفی روی textarea، پیست را بی‌صدا می‌بُرد. --}}
                <div class="flex-1" x-data="{ len: @js(mb_strlen((string) old('llms_intro', \App\Models\Setting::get(\Modules\Seo\Support\LlmsTxt::KEY_INTRO, '')))), fa(n) { return new Intl.NumberFormat('fa-IR').format(n); } }">
                    <textarea id="llms_intro" name="llms_intro" rows="12"
                              class="{{ $seoInput }}" style="min-height:16rem;resize:vertical"
                              @input="len = $el.value.length"
                              placeholder="سایت در چند جمله: چه کسی هستید، چه کاری انجام می‌دهید و برای چه کسی">{{ old('llms_intro', \App\Models\Setting::get(\Modules\Seo\Support\LlmsTxt::KEY_INTRO, '')) }}</textarea>
                    <p class="text-xs text-gray-500 mt-1">خلاصه‌ی بالای <span class="font-mono" dir="ltr">/llms.txt</span>؛ خالی = معرفی کوتاه سایت.
                        بقیه‌ی فایل (بخش‌ها از منوی اصلی، دسته‌های مقالات، نقشه‌ی سایت) خودکار ساخته می‌شود.
                        <a href="{{ url('/llms.txt') }}" target="_blank" class="text-blue-600 hover:underline">مشاهده</a>
                        <span class="mr-2 text-gray-400" x-show="len > 0" x-cloak>
                            <span x-text="fa(len)"></span> نویسه (بدون محدودیت)
                        </span>
                    </p>
                </div>
            </div>
            @endif
        </div>
    </div>
</form>
@endsection
