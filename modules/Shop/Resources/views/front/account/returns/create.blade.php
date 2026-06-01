@extends('frontend.layouts.app')
@section('title', 'درخواست مرجوعی')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8 flex gap-6" dir="rtl">
    @include('shop::front.account._sidebar')

    <main class="flex-1 min-w-0">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h1 class="font-bold text-gray-800 mb-5">درخواست مرجوعی</h1>

            {{-- محصول --}}
            <div class="flex items-center gap-3 bg-gray-50 rounded-xl p-4 mb-5">
                <img src="{{ $item->product?->main_image_url }}" class="w-14 h-14 object-cover rounded-lg">
                <div>
                    <p class="font-medium text-gray-800 text-sm">{{ $item->product_title }}</p>
                    <p class="text-xs text-gray-500">سفارش {{ $item->order?->order_number }}</p>
                    <p class="text-xs text-gray-500">تعداد: {{ $item->quantity }} | قیمت: {{ number_format($item->total) }} تومان</p>
                </div>
            </div>

            @if(session('error'))
                <div class="bg-red-50 border border-red-200 text-red-800 rounded-xl px-4 py-3 text-sm mb-4">{{ session('error') }}</div>
            @endif

            <form method="POST" action="{{ route('shop.account.returns.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="order_item_id" value="{{ $item->id }}">

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">دلیل مرجوعی <span class="text-red-500">*</span></label>
                    <select name="reason" required
                            class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                        <option value="">انتخاب کنید...</option>
                        @foreach([
                            'defective'        => 'معیوب/خراب',
                            'wrong_item'       => 'کالای اشتباه ارسال شد',
                            'not_as_described' => 'عدم تطابق با توضیحات',
                            'changed_mind'     => 'پشیمانی از خرید',
                            'other'            => 'سایر',
                        ] as $val => $label)
                        <option value="{{ $val }}" {{ old('reason') === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('reason') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">توضیحات</label>
                    <textarea name="description" rows="3"
                              class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                              placeholder="جزئیات بیشتر را توضیح دهید...">{{ old('description') }}</textarea>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit"
                            class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm px-6 py-2.5 rounded-xl transition">
                        ثبت درخواست
                    </button>
                    <a href="{{ route('shop.account.returns') }}"
                       class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-5 py-2.5 rounded-xl transition">
                        انصراف
                    </a>
                </div>
            </form>
        </div>
    </main>
</div>
@endsection
