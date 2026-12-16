@extends('admin.layouts.app')
@section('title', 'تنظیمات پرداخت')

{{-- فروشگاه ‹ تنظیمات پرداخت — ۲۰۲۶-۱۲-۰۷.
     هر فیلد خالی = همان مقدار .env (زیر فیلد نشان داده می‌شود).
     چیدمان: قانون تک‌خطی RULES.md ۲.۱ — لیبل راست، کنترل در همان خط. --}}

@php
    // «.env» داخل متن راست‌چین بدون ایزوله «env.» نمایش داده می‌شود
    $envTxt = "\u{2066}.env\u{2069}";
    $row   = 'flex items-center justify-between gap-4 py-2';
    $label = 'text-sm font-medium text-gray-700 shrink-0';
    $input = 'w-80 border border-gray-300 rounded-lg px-3 py-2 text-sm';
    $hint  = 'text-xs text-gray-400 mt-1 text-left';
    $envOf = fn ($k) => filled($env[$k] ?? null) ? 'از ' . $envTxt . ': ' . $env[$k] : 'در ' . $envTxt . ' خالی است';
@endphp

@section('content')
<div class="p-6 max-w-3xl space-y-5">

    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">تنظیمات پرداخت</h1>
    </div>

    @if(session('success'))
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-lg p-4 text-sm">{{ session('success') }}</div>
    @endif
    @if($errors->any())
    <div class="bg-rose-50 border border-rose-200 text-rose-700 rounded-lg p-4 text-sm">
        <ul class="list-disc pr-5 space-y-1">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm p-5 text-sm" data-active-gateways>
        <span class="font-semibold text-gray-700">درگاه‌هایی که الان در تسویه‌حساب دیده می‌شوند:</span>
        @forelse($active as $name => $title)
            <span class="inline-block bg-emerald-50 text-emerald-700 rounded px-2 py-0.5 mr-1">{{ $title }}</span>
        @empty
            <span class="text-rose-600">هیچ‌کدام — مشتری نمی‌تواند پرداخت کند.</span>
        @endforelse
        @if($active && ! isset($active[$effective['default']]))
            <p class="text-xs text-amber-700 mt-2">درگاه پیش‌فرض ({{ $gateways[$effective['default']] ?? $effective['default'] }}) الان فعال نیست؛ در تسویه‌حساب اولین درگاه فعال انتخاب می‌شود.</p>
        @endif
    </div>

    <form method="POST" action="{{ route('admin.shop.payment-settings.update') }}" class="space-y-5">
        @csrf

        <div class="bg-white rounded-xl shadow-sm p-5">
            <h2 class="font-semibold text-gray-700 text-sm mb-2">عمومی</h2>
            <div class="{{ $row }}">
                <label class="{{ $label }}" for="ps-default">درگاه پیش‌فرض</label>
                <select id="ps-default" name="payment_default_gateway" class="{{ $input }}">
                    <option value="">همان {{ $envTxt }} ({{ $env['payment_default_gateway'] ?? '—' }})</option>
                    @foreach($gateways as $name => $title)
                        <option value="{{ $name }}" @selected(old('payment_default_gateway', $stored['payment_default_gateway']) === $name)>{{ $title }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-5">
            <h2 class="font-semibold text-gray-700 text-sm mb-2">کارت به کارت</h2>
            <div class="{{ $row }}">
                <label class="{{ $label }}" for="ps-off-on">فعال</label>
                <input id="ps-off-on" type="checkbox" name="payment_offline_enabled" value="1" class="w-5 h-5"
                       @checked(old('payment_offline_enabled', $stored['payment_offline_enabled'] ?? ($env['payment_offline_enabled'] ? '1' : '0')) === '1')>
            </div>
            @foreach([
                'payment_offline_card'  => ['شماره کارت', 'ltr'],
                'payment_offline_sheba' => ['شماره شبا', 'ltr'],
                'payment_offline_bank'  => ['نام بانک', 'rtl'],
                'payment_offline_owner' => ['به نام', 'rtl'],
            ] as $key => [$title, $dir])
            <div class="{{ $row }}">
                <label class="{{ $label }}" for="ps-{{ $key }}">{{ $title }}</label>
                <div>
                    <input id="ps-{{ $key }}" type="text" name="{{ $key }}" dir="{{ $dir }}"
                           value="{{ old($key, $stored[$key]) }}" class="{{ $input }}">
                    <p class="{{ $hint }}">{{ $envOf($key) }}</p>
                </div>
            </div>
            @endforeach
            <p class="text-xs text-gray-500 mt-2">تا شماره کارت یا شبا خالی است، کارت‌به‌کارت در تسویه‌حساب نشان داده نمی‌شود.</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-5">
            <h2 class="font-semibold text-gray-700 text-sm mb-2">زرین‌پال</h2>
            <div class="{{ $row }}">
                <label class="{{ $label }}" for="ps-zp-on">فعال</label>
                <input id="ps-zp-on" type="checkbox" name="payment_zarinpal_enabled" value="1" class="w-5 h-5"
                       @checked($effective['zarinpal_enabled'])>
            </div>
            <div class="{{ $row }}">
                <label class="{{ $label }}" for="ps-zp-merchant">مرچنت کد</label>
                <div>
                    <input id="ps-zp-merchant" type="text" name="payment_zarinpal_merchant_id" dir="ltr" autocomplete="off"
                           placeholder="{{ $merchantMask ? 'ذخیره شده (' . $merchantMask . ') — برای تغییر مقدار تازه بنویسید' : 'خالی = همان ' . $envTxt }}"
                           class="{{ $input }}">
                    @if($merchantMask)
                        <label class="{{ $hint }} flex items-center gap-1 justify-end">
                            <input type="checkbox" name="clear_zarinpal_merchant_id" value="1"> حذف مقدار ذخیره‌شده
                        </label>
                    @endif
                </div>
            </div>
            <div class="{{ $row }}">
                <label class="{{ $label }}" for="ps-zp-sandbox">حالت آزمایشی (sandbox)</label>
                <input id="ps-zp-sandbox" type="checkbox" name="payment_zarinpal_sandbox" value="1" class="w-5 h-5"
                       @checked($effective['zarinpal_sandbox'])>
            </div>
        </div>

        @if($baleSettings)
        <div class="bg-white rounded-xl shadow-sm p-5 {{ $row }}">
            <span class="text-sm font-semibold text-gray-700">پرداخت با بله</span>
            <a href="{{ $baleSettings }}" class="px-4 py-2 border border-gray-300 text-gray-600 rounded-lg text-sm hover:bg-gray-50">تنظیمات بله‌پی</a>
        </div>
        @endif

        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">ذخیره</button>
        </div>
    </form>
</div>
@endsection
