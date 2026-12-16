@extends('admin.layouts.app')
@section('title', 'تنظیمات بله‌پی')

{{-- فروشگاه ‹ تنظیمات بله‌پی — ۲۰۲۶-۱۲-۰۷.
     توکن‌ها هرگز در HTML برنمی‌گردند (فقط ••••چهار نویسه‌ی آخر).
     چیدمان: قانون تک‌خطی RULES.md ۲.۱ — لیبل راست، کنترل در همان خط. --}}

@php
    // «.env» داخل متن راست‌چین بدون ایزوله «env.» نمایش داده می‌شود
    $envTxt = "\u{2066}.env\u{2069}";
    $row   = 'flex items-center justify-between gap-4 py-2';
    $label = 'text-sm font-medium text-gray-700 shrink-0';
    $input = 'w-80 border border-gray-300 rounded-lg px-3 py-2 text-sm';
    $hint  = 'text-xs text-gray-400 mt-1 text-left';
    $btn   = 'px-4 py-2 border border-gray-300 text-gray-600 rounded-lg text-sm hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed';
    $info  = session('webhook_info');
@endphp

@section('content')
<div class="p-6 max-w-3xl space-y-5">

    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">تنظیمات بله‌پی</h1>
        @if($paymentSettings)
            <a href="{{ $paymentSettings }}" class="{{ $btn }}">تنظیمات پرداخت</a>
        @endif
    </div>

    @if(session('success'))
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-lg p-4 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
    <div class="bg-rose-50 border border-rose-200 text-rose-700 rounded-lg p-4 text-sm">{{ session('error') }}</div>
    @endif
    @if($errors->any())
    <div class="bg-rose-50 border border-rose-200 text-rose-700 rounded-lg p-4 text-sm">
        <ul class="list-disc pr-5 space-y-1">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm p-5 text-sm {{ $row }}" data-bale-status>
        <span class="font-semibold text-gray-700">وضعیت در تسویه‌حساب</span>
        @if($active)
            <span class="bg-emerald-50 text-emerald-700 rounded px-2 py-0.5">فعال — مشتری «پرداخت با بله» را می‌بیند</span>
        @elseif(! $configured)
            <span class="bg-amber-50 text-amber-700 rounded px-2 py-0.5">پیکربندی نشده — توکن و نام کاربری بازو لازم است</span>
        @else
            <span class="bg-gray-100 text-gray-600 rounded px-2 py-0.5">خاموش</span>
        @endif
    </div>

    <form method="POST" action="{{ route('admin.bale-pay.settings.update') }}" class="space-y-5">
        @csrf

        <div class="bg-white rounded-xl shadow-sm p-5">
            <h2 class="font-semibold text-gray-700 text-sm mb-2">بازوی بله</h2>

            <div class="{{ $row }}">
                <label class="{{ $label }}" for="bp-enabled">فعال</label>
                <input id="bp-enabled" type="checkbox" name="bale_enabled" value="1" class="w-5 h-5" @checked($enabled)>
            </div>

            <div class="{{ $row }}">
                <label class="{{ $label }}" for="bp-username">نام کاربری بازو</label>
                <div>
                    <input id="bp-username" type="text" name="bale_bot_username" dir="ltr" placeholder="buysell_bot"
                           value="{{ old('bale_bot_username', $stored['bale_bot_username']) }}" class="{{ $input }}">
                    <p class="{{ $hint }}">{{ filled($envUsername) ? 'از ' . $envTxt . ': ' . $envUsername : 'در ' . $envTxt . ' خالی است' }}</p>
                </div>
            </div>

            @foreach([
                'bale_bot_token'      => 'توکن بازو',
                'bale_provider_token' => 'توکن پرداخت (provider)',
                'bale_webhook_secret' => 'راز وب‌هوک',
            ] as $key => $title)
            <div class="{{ $row }}">
                <label class="{{ $label }}" for="bp-{{ $key }}">{{ $title }}</label>
                <div>
                    <input id="bp-{{ $key }}" type="password" name="{{ $key }}" dir="ltr" autocomplete="new-password"
                           placeholder="{{ match ($secrets[$key]['source']) {
                               'panel' => 'ذخیره شده (' . $secrets[$key]['mask'] . ') — برای تغییر مقدار تازه بنویسید',
                               'env'   => 'از ' . $envTxt . ' — برای جایگزینی مقدار تازه بنویسید',
                               default => 'خالی',
                           } }}"
                           class="{{ $input }}">
                    @if($secrets[$key]['source'] === 'panel')
                        <label class="{{ $hint }} flex items-center gap-1 justify-end">
                            <input type="checkbox" name="clear_{{ $key }}" value="1"> حذف مقدار ذخیره‌شده (برگشت به {{ $envTxt }})
                        </label>
                    @endif
                    @if($key === 'bale_webhook_secret')
                        <label class="{{ $hint }} flex items-center gap-1 justify-end">
                            <input type="checkbox" name="generate_webhook_secret" value="1"> ساختن راز تصادفی تازه
                        </label>
                    @endif
                </div>
            </div>
            @endforeach
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">ذخیره</button>
        </div>
    </form>

    <div class="bg-white rounded-xl shadow-sm p-5 space-y-3" data-bale-webhook>
        <h2 class="font-semibold text-gray-700 text-sm">وب‌هوک</h2>
        <div class="{{ $row }}">
            <span class="{{ $label }}">آدرس</span>
            <code dir="ltr" class="text-xs text-gray-600 break-all">{{ $webhookUrl ?? '— راز وب‌هوک خالی است' }}</code>
        </div>
        @if($urlProblem)
            <p class="text-xs text-amber-700 bg-amber-50 rounded-lg p-3">{{ $urlProblem }}</p>
        @endif

        @if($info)
        <div class="text-xs bg-gray-50 rounded-lg p-3 space-y-1" data-webhook-info>
            <div>ثبت‌شده در بله: <code dir="ltr">{{ $info['url'] ?? '— هیچ' }}</code>
                @if($info['matches'])
                    <span class="text-emerald-700">(همین سایت)</span>
                @else
                    <span class="text-rose-700">(با آدرس این سایت یکی نیست)</span>
                @endif
            </div>
            <div>آپدیت‌های در صف: {{ $info['pending'] }}</div>
            @if($info['last_error'])
                <div class="text-rose-700">آخرین خطا{{ $info['last_error_at'] ? ' (' . $info['last_error_at'] . ')' : '' }}: {{ $info['last_error'] }}</div>
            @endif
        </div>
        @endif

        <div class="flex justify-end gap-2">
            <form method="POST" action="{{ route('admin.bale-pay.settings.webhook-info') }}">
                @csrf
                <button type="submit" class="{{ $btn }}" @disabled(! $configured)>بررسی وب‌هوک</button>
            </form>
            <form method="POST" action="{{ route('admin.bale-pay.settings.webhook') }}">
                @csrf
                <button type="submit" class="{{ $btn }}" @disabled(! $configured || $urlProblem || ! $webhookUrl)>ثبت وب‌هوک در بله</button>
            </form>
        </div>
    </div>
</div>
@endsection
