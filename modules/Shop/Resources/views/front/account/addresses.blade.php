@extends('frontend.layouts.app')
@section('title', 'آدرس‌های من')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8 flex gap-6" dir="rtl">
    @include('shop::front.account._sidebar')

    <main class="flex-1 min-w-0 space-y-4">
        <div class="flex items-center justify-between">
            <h1 class="text-lg font-bold text-gray-800">آدرس‌های من</h1>
            <button onclick="document.getElementById('add-form').classList.toggle('hidden')"
                    class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm px-4 py-2 rounded-xl transition">
                + آدرس جدید
            </button>
        </div>

        @if(session('success'))
            <div class="bg-green-50 border border-green-200 text-green-800 rounded-xl px-4 py-3 text-sm">{{ session('success') }}</div>
        @endif

        {{-- فرم آدرس جدید --}}
        <div id="add-form" class="hidden bg-white rounded-2xl border border-indigo-100 shadow-sm p-5">
            <h2 class="text-sm font-semibold text-gray-700 mb-4">آدرس جدید</h2>
            <form method="POST" action="{{ route('shop.account.addresses.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs text-gray-600 mb-1 block">عنوان <span class="text-red-500">*</span></label>
                        <input type="text" name="title" placeholder="مثلاً: خانه" required
                               class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                    </div>
                    <div>
                        <label class="text-xs text-gray-600 mb-1 block">نام دریافت‌کننده <span class="text-red-500">*</span></label>
                        <input type="text" name="receiver_name" required
                               class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                    </div>
                    <div>
                        <label class="text-xs text-gray-600 mb-1 block">تلفن <span class="text-red-500">*</span></label>
                        <input type="text" name="phone" required
                               class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                    </div>
                    <div>
                        <label class="text-xs text-gray-600 mb-1 block">استان <span class="text-red-500">*</span></label>
                        <input type="text" name="province" required
                               class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                    </div>
                    <div>
                        <label class="text-xs text-gray-600 mb-1 block">شهر <span class="text-red-500">*</span></label>
                        <input type="text" name="city" required
                               class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                    </div>
                    <div>
                        <label class="text-xs text-gray-600 mb-1 block">کد پستی</label>
                        <input type="text" name="postal_code"
                               class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="text-xs text-gray-600 mb-1 block">آدرس کامل <span class="text-red-500">*</span></label>
                    <textarea name="address" rows="2" required
                              class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none"></textarea>
                </div>
                <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
                    <input type="checkbox" name="is_default" value="1" class="rounded text-indigo-600">
                    تنظیم به‌عنوان آدرس پیش‌فرض
                </label>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm px-5 py-2 rounded-xl transition">ذخیره آدرس</button>
            </form>
        </div>

        {{-- لیست آدرس‌ها --}}
        @forelse($addresses as $address)
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 {{ $address->is_default ? 'ring-2 ring-indigo-200' : '' }}">
            <div class="flex items-start justify-between">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="font-semibold text-gray-800 text-sm">{{ $address->title }}</span>
                        @if($address->is_default)
                            <span class="text-xs bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded-full">پیش‌فرض</span>
                        @endif
                    </div>
                    <p class="text-sm text-gray-600">{{ $address->receiver_name }} | {{ $address->phone }}</p>
                    <p class="text-sm text-gray-500 mt-1">{{ $address->short_address }}</p>
                    @if($address->postal_code)
                        <p class="text-xs text-gray-400 mt-0.5">کد پستی: {{ $address->postal_code }}</p>
                    @endif
                </div>
                <div class="flex gap-2">
                    @if(!$address->is_default)
                    <form method="POST" action="{{ route('shop.account.addresses.default', $address) }}">
                        @csrf
                        <button class="text-xs text-gray-500 hover:text-indigo-600 border border-gray-200 px-2 py-1 rounded-lg transition">پیش‌فرض</button>
                    </form>
                    @endif
                    <form method="POST" action="{{ route('shop.account.addresses.destroy', $address) }}">
                        @csrf @method('DELETE')
                        <button class="text-xs text-red-500 hover:text-red-700 border border-red-100 px-2 py-1 rounded-lg transition">حذف</button>
                    </form>
                </div>
            </div>
        </div>
        @empty
        <div class="bg-white rounded-2xl border border-gray-100 p-12 text-center text-gray-400 text-sm">هیچ آدرسی ثبت نشده است.</div>
        @endforelse
    </main>
</div>
@endsection
