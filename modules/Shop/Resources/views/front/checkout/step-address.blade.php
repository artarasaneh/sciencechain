@extends('frontend.layouts.app')

@section('title', 'تسویه‌حساب — آدرس تحویل')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">

    {{-- نوار پیشرفت --}}
    @include('shop::front.checkout._progress', ['step' => 1])

    <h1 class="text-xl font-bold text-gray-800 mb-6">آدرس تحویل</h1>

    <form method="POST" action="{{ route('shop.checkout.address.post') }}" x-data="{ mode: '{{ $addresses->isEmpty() ? 'new' : 'existing' }}' }">
        @csrf

        @if($addresses->isNotEmpty())
            {{-- آدرس‌های ذخیره‌شده --}}
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-4">آدرس‌های قبلی</h3>
                <div class="space-y-3">
                    @foreach($addresses as $address)
                        <label class="flex items-start gap-3 cursor-pointer p-3 border rounded-lg hover:border-blue-400 transition has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
                            <input type="radio" name="address_id" value="{{ $address->id }}"
                                   @click="mode = 'existing'"
                                   {{ $address->is_default ? 'checked' : '' }}
                                   class="mt-0.5 text-blue-600">
                            <div class="flex-1 text-sm">
                                <div class="font-medium text-gray-800">{{ $address->title }} — {{ $address->receiver_name }}</div>
                                <div class="text-gray-500 text-xs mt-0.5">{{ $address->short_address }}</div>
                                <div class="text-gray-400 text-xs">{{ $address->phone }}</div>
                            </div>
                        </label>
                    @endforeach
                </div>

                <button type="button" @click="mode = 'new'"
                        class="mt-3 text-sm text-blue-600 hover:underline">+ افزودن آدرس جدید</button>
            </div>
        @endif

        {{-- فرم آدرس جدید --}}
        <div x-show="mode === 'new'" class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-4">
            <input type="hidden" name="address_action" value="new">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">آدرس جدید</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs text-gray-500 mb-1">عنوان آدرس <span class="text-red-500">*</span></label>
                    <input type="text" name="title" placeholder="مثلاً: خانه، محل کار"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('title') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">نام گیرنده <span class="text-red-500">*</span></label>
                    <input type="text" name="receiver_name"
                           value="{{ auth()->user()->name }}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">شماره تلفن <span class="text-red-500">*</span></label>
                    <input type="text" name="phone" placeholder="09xxxxxxxxx"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">کد پستی</label>
                    <input type="text" name="postal_code" maxlength="10"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">استان <span class="text-red-500">*</span></label>
                    <input type="text" name="province"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">شهر <span class="text-red-500">*</span></label>
                    <input type="text" name="city"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs text-gray-500 mb-1">آدرس دقیق <span class="text-red-500">*</span></label>
                    <textarea name="address" rows="2"
                              class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"></textarea>
                </div>
            </div>
        </div>

        <button type="submit"
                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-xl transition">
            ادامه — انتخاب روش ارسال
        </button>
    </form>

</div>
@endsection
