{{--
    «چندزبانگی ‹ زبان‌ها» — ماژول translation.
    طرح: فرم افزودن/ویرایش بالا (هر فیلد یک خط، لیبل راست و کنترل چپ — RULES.md ۲.۱)،
    جدول زبان‌ها پایین، و یک کارت «زبان پنل مدیریت» در انتها.
    نقشه‌ی فایل‌های این ماژول در modules/Translation/README.md است.
--}}
@extends('admin.layouts.app')

@section('title', 'زبان‌ها')
@section('page-title', 'زبان‌ها')

@section('content')
@php
    $lngInput = 'border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500';
    $lngSelect = 'border border-gray-200 rounded-lg pr-3 pl-9 py-2 text-sm bg-[left_0.5rem_center] focus:outline-none focus:ring-2 focus:ring-blue-500';
    $lngEdit = $languages->firstWhere('id', (int) ($editId ?? 0));
    $lngDefault = $languages->firstWhere('is_default', true);
@endphp

<div class="max-w-5xl space-y-4">

    {{-- راهنمای رفتار آدرس‌ها: مهم‌ترین نکته‌ی سئویی این صفحه --}}
    <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 text-xs text-blue-900 leading-6">
        زبان <b>پیش‌فرض</b> همیشه بدون پیشوند است، پس آدرس‌های فعلی سایت دست‌نخورده می‌مانند
        (<span dir="ltr" class="font-mono">/about</span>). هر زبان دیگر زیر پیشوند خودش می‌آید
        (<span dir="ltr" class="font-mono">/en/about-us</span>) و می‌تواند <b>نامک مستقل</b> داشته باشد.
        تگ‌های <span dir="ltr" class="font-mono">hreflang</span> و <span dir="ltr" class="font-mono">x-default</span>،
        <span dir="ltr" class="font-mono">canonical</span> هر زبان و نقشه‌ی سایت جدای هر زبان خودکار ساخته می‌شوند.
    </div>

    @if(session('success'))
        <div class="bg-green-50 border border-green-100 text-green-800 rounded-xl p-3 text-sm">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="bg-red-50 border border-red-100 text-red-700 rounded-xl p-3 text-sm">{{ $errors->first() }}</div>
    @endif

    {{-- فرم افزودن/ویرایش زبان --}}
    <form method="POST" action="{{ $lngEdit ? route('admin.languages.update', $lngEdit) : route('admin.languages.store') }}"
          class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3">
        @csrf
        @if($lngEdit) @method('PUT') @endif

        <div class="flex items-center justify-between gap-3">
            <h3 class="text-sm font-semibold text-gray-700">{{ $lngEdit ? 'ویرایش زبان: ' . $lngEdit->name : 'افزودن زبان' }}</h3>
            @if($lngEdit)
                <a href="{{ route('admin.languages.index') }}" class="text-xs text-blue-600 hover:underline" title="لغو ویرایش">لغو</a>
            @endif
        </div>

        @php
            $lngFields = [
                ['name', 'نام زبان (در پنل)', 'text', 'انگلیسی', true],
                ['native_name', 'نام بومی (در سوییچر سایت)', 'text', 'English', false],
                ['code', 'کد زبان', 'text', 'en', true],
                ['url_prefix', 'پیشوند آدرس', 'text', 'en', false],
                ['locale', 'لوکال', 'text', 'en_US', false],
                ['hreflang', 'مقدار hreflang', 'text', 'en', false],
                ['flag', 'پرچم (ایموجی)', 'text', '🇬🇧', false],
            ];
        @endphp

        @foreach($lngFields as [$lngKey, $lngLabel, $lngType, $lngPlaceholder, $lngRequired])
            <div class="flex items-center justify-between gap-3">
                <label for="lng-{{ $lngKey }}" class="text-sm text-gray-600 shrink-0">{{ $lngLabel }}</label>
                <input id="lng-{{ $lngKey }}" name="{{ $lngKey }}" type="{{ $lngType }}"
                       dir="{{ in_array($lngKey, ['code', 'url_prefix', 'locale', 'hreflang'], true) ? 'ltr' : 'auto' }}"
                       class="{{ $lngInput }} w-64"
                       placeholder="{{ $lngPlaceholder }}"
                       value="{{ old($lngKey, $lngEdit?->{$lngKey} ?? '') }}"
                       @if($lngKey === 'url_prefix' && $lngEdit?->is_default) disabled title="زبان پیش‌فرض همیشه بدون پیشوند است" @endif
                       @if($lngRequired) required @endif>
            </div>
        @endforeach

        <div class="flex items-center justify-between gap-3">
            <label for="lng-direction" class="text-sm text-gray-600 shrink-0">جهت نوشتار</label>
            <select id="lng-direction" name="direction" class="{{ $lngSelect }} w-64">
                <option value="rtl" @selected(old('direction', $lngEdit?->direction ?? 'rtl') === 'rtl')>راست‌به‌چپ (RTL)</option>
                <option value="ltr" @selected(old('direction', $lngEdit?->direction ?? '') === 'ltr')>چپ‌به‌راست (LTR)</option>
            </select>
        </div>

        <div class="flex items-center justify-between gap-3">
            <label for="lng-active" class="text-sm text-gray-600 shrink-0">فعال روی سایت</label>
            <span class="w-64 flex items-center">
                <input id="lng-active" name="is_active" type="checkbox" value="1" class="rounded border-gray-300"
                       @checked(old('is_active', $lngEdit?->is_active ?? true))>
            </span>
        </div>

        <div class="pt-2 border-t border-gray-50 flex items-center gap-3">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg"
                    title="{{ $lngEdit ? 'ذخیره' : 'افزودن زبان' }}">{{ $lngEdit ? 'ذخیره' : 'افزودن' }}</button>
            <span class="text-xs text-gray-400">پیشوند خالی برای زبان غیرپیش‌فرض ⇒ خودکار برابر کد زبان می‌شود.</span>
        </div>
    </form>

    {{-- جدول زبان‌ها --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs">
                <tr>
                    <th class="px-4 py-2 text-right font-medium">زبان</th>
                    <th class="px-4 py-2 text-right font-medium">کد</th>
                    <th class="px-4 py-2 text-right font-medium">آدرس</th>
                    <th class="px-4 py-2 text-right font-medium">hreflang</th>
                    <th class="px-4 py-2 text-right font-medium">محتوا</th>
                    <th class="px-4 py-2 text-right font-medium">وضعیت</th>
                    <th class="px-4 py-2 text-left font-medium">عملیات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($languages as $lng)
                    <tr class="hover:bg-gray-50/60">
                        <td class="px-4 py-2 whitespace-nowrap">
                            <span class="ml-1">{{ $lng->flag }}</span>{{ $lng->name }}
                            @if($lng->native_name)<span class="text-xs text-gray-400 mr-1">({{ $lng->native_name }})</span>@endif
                        </td>
                        <td class="px-4 py-2 font-mono text-xs" dir="ltr">{{ $lng->code }}</td>
                        <td class="px-4 py-2 font-mono text-xs text-gray-500" dir="ltr">
                            {{ $lng->url_prefix === '' ? '/' : '/' . $lng->url_prefix . '/' }}
                        </td>
                        <td class="px-4 py-2 font-mono text-xs text-gray-500" dir="ltr">{{ $lng->hreflangTag() }}</td>
                        <td class="px-4 py-2 text-xs text-gray-500 whitespace-nowrap"
                            title="{{ $lng->is_default ? 'همه‌ی محتوایی که ترجمه‌ی زبان دیگری نیست، به این زبان است' : 'تعداد محتوای ترجمه‌شده به این زبان' }}">
                            {{ $lng->is_default ? '—' : number_format($counts[$lng->code] ?? 0) }}
                        </td>
                        <td class="px-4 py-2 text-xs">
                            @if($lng->is_default)
                                <span class="text-blue-700 bg-blue-50 rounded px-2 py-0.5">پیش‌فرض</span>
                            @elseif($lng->is_active)
                                <span class="text-green-700 bg-green-50 rounded px-2 py-0.5">فعال</span>
                            @else
                                <span class="text-gray-500 bg-gray-100 rounded px-2 py-0.5">غیرفعال</span>
                            @endif
                        </td>
                        <td class="px-4 py-2 text-left whitespace-nowrap">
                            <a href="{{ route('admin.languages.index', ['edit' => $lng->id]) }}"
                               class="text-xs text-blue-600 hover:underline" title="ویرایش">ویرایش</a>
                            @unless($lng->is_default)
                                <form method="POST" action="{{ route('admin.languages.toggle', $lng) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-xs text-gray-600 hover:underline mr-2"
                                            title="{{ $lng->is_active ? 'غیرفعال کردن' : 'فعال کردن' }}">{{ $lng->is_active ? 'غیرفعال' : 'فعال' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.languages.default', $lng) }}" class="inline"
                                      onsubmit="return confirm('زبان پیش‌فرض عوض می‌شود: این زبان بی‌پیشوند و زبان فعلی پیشوند‌دار می‌شود. اگر سایت ایندکس شده، باید ریدایرکت ۳۰۱ بگذارید. مطمئنید؟')">
                                    @csrf
                                    <button type="submit" class="text-xs text-gray-600 hover:underline mr-2" title="پیش‌فرض کردن">پیش‌فرض</button>
                                </form>
                                <form method="POST" action="{{ route('admin.languages.destroy', $lng) }}" class="inline"
                                      onsubmit="return confirm('زبان حذف شود؟ محتوای این زبان پاک نمی‌شود، فقط پیوند زبانش برداشته می‌شود.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs text-red-600 hover:underline mr-2" title="حذف">حذف</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- پیشنهاد زبان مرورگر (بنر، نه ریدایرکت) --}}
    <form method="POST" action="{{ route('admin.languages.banner') }}"
          class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3">
        @csrf
        <h3 class="text-sm font-semibold text-gray-700">پیشنهاد زبان مرورگر</h3>
        <div class="flex items-center justify-between gap-3">
            <label for="lng-banner" class="text-sm text-gray-600 shrink-0">نمایش نوار پیشنهاد زبان به بازدیدکننده</label>
            <select id="lng-banner" name="enabled" class="{{ $lngSelect }} w-64">
                <option value="0" @selected(! $localeBanner)>خاموش</option>
                <option value="1" @selected($localeBanner)>روشن</option>
            </select>
        </div>
        <div class="flex items-center gap-3 pt-2 border-t border-gray-50">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg" title="ذخیره">ذخیره</button>
            <span class="text-xs text-gray-400 leading-6">
                اگر زبان مرورگر بازدیدکننده با زبان صفحه‌ای که باز کرده یکی نباشد و همان صفحه در زبان او موجود باشد،
                یک نوار پایین صفحه پیشنهاد می‌دهد. <b>هیچ ریدایرکت خودکاری انجام نمی‌شود</b> — ریدایرکت زبانی به سئو
                ضربه می‌زند (خزنده‌ی گوگل با زبان انگلیسی می‌آید) و کاربری که آدرس را به‌عمد باز کرده پرت می‌شود.
                متن نوار در «ترجمه‌ی رشته‌ها» برای هر زبان جدا قابل نوشتن است
                (<span dir="ltr" class="font-mono">translation_banner_text</span>).
            </span>
        </div>
    </form>

    {{-- زبان پنل مدیریت (جدا از زبان سایت) --}}
    <form method="POST" action="{{ route('admin.languages.admin-locale') }}"
          class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3">
        @csrf
        <h3 class="text-sm font-semibold text-gray-700">زبان پنل مدیریت</h3>
        <div class="flex items-center justify-between gap-3">
            <label for="lng-admin" class="text-sm text-gray-600 shrink-0">زبان رابط پنل برای همین کاربر</label>
            <select id="lng-admin" name="locale" class="{{ $lngSelect }} w-64">
                @foreach($languages->where('is_active', true) as $lng)
                    <option value="{{ $lng->code }}" @selected($adminLocale === $lng->code)>{{ $lng->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-3 pt-2 border-t border-gray-50">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg" title="ذخیره">ذخیره</button>
            <span class="text-xs text-gray-400">
                این فقط زبان <b>پنل</b> را عوض می‌کند، نه زبان سایت. توجه: بخشی از متن‌های پنل این پروژه مستقیم فارسی
                در فایل‌های قالب نوشته شده‌اند و تا منتقل‌شدنشان به سیستم ترجمه، با این کلید عوض نمی‌شوند.
            </span>
        </div>
    </form>
</div>
@endsection
