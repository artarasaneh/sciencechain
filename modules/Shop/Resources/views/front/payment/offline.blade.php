@extends('frontend.layouts.app')

@section('title', 'پرداخت از طریق انتقال بانکی')

@section('content')
<div class="min-h-screen bg-gray-50 py-12 px-4">
    <div class="max-w-lg mx-auto">

        <div class="bg-white rounded-2xl shadow-lg overflow-hidden">

            {{-- Header --}}
            <div class="bg-indigo-600 px-6 py-5 text-white text-right">
                <h1 class="text-xl font-bold">پرداخت از طریق انتقال بانکی</h1>
                <p class="text-indigo-200 text-sm mt-1">پس از واریز وجه، رسید خود را آپلود کنید</p>
            </div>

            <div class="p-6">

                {{-- مبلغ --}}
                <div class="bg-indigo-50 rounded-xl p-4 mb-6 text-center">
                    <p class="text-sm text-indigo-600 mb-1">مبلغ قابل پرداخت</p>
                    <p class="text-3xl font-bold text-indigo-800">{{ number_format($payment->amount) }}</p>
                    <p class="text-sm text-indigo-600">ریال</p>
                </div>

                {{-- اطلاعات حساب‌ها --}}
                <div class="mb-6">
                    <h3 class="text-sm font-semibold text-gray-700 mb-3 text-right">اطلاعات حساب</h3>
                    @foreach($bankAccounts as $account)
                    <div class="border border-gray-200 rounded-xl p-4 mb-3 text-right">
                        <p class="font-semibold text-gray-800 mb-2">{{ $account['bank'] }}</p>
                        <div class="space-y-1 text-sm">
                            <div class="flex justify-between">
                                <span class="font-mono ltr text-gray-700">{{ $account['card'] }}</span>
                                <span class="text-gray-500">شماره کارت</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="font-mono ltr text-gray-700 text-xs">{{ $account['sheba'] }}</span>
                                <span class="text-gray-500">شبا</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-700">{{ $account['owner'] }}</span>
                                <span class="text-gray-500">صاحب حساب</span>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- فرم آپلود رسید --}}
                <form method="POST"
                      action="{{ route('shop.payment.offline.store') }}?payment_ref={{ $payment->payment_ref }}"
                      enctype="multipart/form-data"
                      class="text-right">
                    @csrf

                    @if($errors->any())
                    <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 mb-4 text-sm">
                        {{ $errors->first() }}
                    </div>
                    @endif

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">شماره پیگیری / شناسه تراکنش</label>
                        <input type="text" name="account_number" placeholder="مثال: 123456789"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">تاریخ واریز</label>
                        <input type="text" name="transfer_date" placeholder="مثال: ۱۴۰۳/۰۱/۰۱"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    </div>

                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            تصویر رسید <span class="text-red-500">*</span>
                        </label>
                        <input type="file" name="receipt" accept=".jpg,.jpeg,.png,.pdf" required
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm file:ml-3 file:py-1 file:px-3 file:rounded file:border-0 file:bg-indigo-50 file:text-indigo-700">
                        <p class="text-xs text-gray-400 mt-1">فرمت‌های مجاز: JPG، PNG، PDF — حداکثر ۵ مگابایت</p>
                    </div>

                    <button type="submit"
                            class="w-full py-3 bg-indigo-600 text-white rounded-lg font-medium hover:bg-indigo-700 transition">
                        ثبت رسید و تکمیل سفارش
                    </button>
                </form>

                <p class="text-xs text-gray-400 text-center mt-4">
                    پس از بررسی رسید توسط ادمین، سفارش شما تأیید خواهد شد.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
