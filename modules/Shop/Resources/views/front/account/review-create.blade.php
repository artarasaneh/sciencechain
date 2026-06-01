@extends('frontend.layouts.app')
@section('title', 'ثبت نظر')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8 flex gap-6" dir="rtl">
    @include('shop::front.account._sidebar')

    <main class="flex-1 min-w-0">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="flex items-center gap-4 mb-6 pb-4 border-b border-gray-100">
                <img src="{{ $product->main_image_url }}" class="w-16 h-16 object-cover rounded-xl">
                <div>
                    <p class="text-xs text-gray-400 mb-1">ثبت نظر برای</p>
                    <h1 class="font-bold text-gray-800">{{ $product->title }}</h1>
                </div>
            </div>

            <form method="POST" action="{{ route('shop.account.reviews.store', $product) }}" class="space-y-5"
                  x-data="{ rating: 5, pros: [''], cons: [''] }">
                @csrf

                {{-- امتیاز --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">امتیاز شما <span class="text-red-500">*</span></label>
                    <div class="flex gap-1">
                        @for($i = 5; $i >= 1; $i--)
                        <label class="cursor-pointer">
                            <input type="radio" name="rating" value="{{ $i }}" class="sr-only" x-model="rating">
                            <svg class="w-8 h-8 transition" :class="rating >= {{ $i }} ? 'text-amber-400' : 'text-gray-200'"
                                 fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                            </svg>
                        </label>
                        @endfor
                    </div>
                </div>

                {{-- عنوان --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">عنوان نظر</label>
                    <input type="text" name="title" value="{{ old('title') }}"
                           class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                           placeholder="خلاصه‌ای از تجربه شما">
                </div>

                {{-- متن نظر --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">متن نظر <span class="text-red-500">*</span></label>
                    <textarea name="body" rows="4" required
                              class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none"
                              placeholder="تجربه خود را با دیگران به اشتراک بگذارید (حداقل ۱۰ کاراکتر)">{{ old('body') }}</textarea>
                    @error('body') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- نقاط مثبت --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">نقاط مثبت</label>
                    <template x-for="(pro, i) in pros" :key="i">
                        <div class="flex gap-2 mb-2">
                            <input type="text" :name="'pros[]'" x-model="pros[i]" placeholder="مثلاً: کیفیت عالی"
                                   class="flex-1 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                            <button type="button" @click="pros.splice(i,1)" x-show="pros.length > 1"
                                    class="text-red-400 hover:text-red-600 px-2">×</button>
                        </div>
                    </template>
                    <button type="button" @click="pros.push('')" x-show="pros.length < 5"
                            class="text-sm text-indigo-600 hover:underline">+ افزودن</button>
                </div>

                {{-- نقاط منفی --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">نقاط منفی</label>
                    <template x-for="(con, i) in cons" :key="i">
                        <div class="flex gap-2 mb-2">
                            <input type="text" :name="'cons[]'" x-model="cons[i]" placeholder="مثلاً: بسته‌بندی ضعیف"
                                   class="flex-1 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                            <button type="button" @click="cons.splice(i,1)" x-show="cons.length > 1"
                                    class="text-red-400 hover:text-red-600 px-2">×</button>
                        </div>
                    </template>
                    <button type="button" @click="cons.push('')" x-show="cons.length < 5"
                            class="text-sm text-indigo-600 hover:underline">+ افزودن</button>
                </div>

                <div class="flex gap-3">
                    <button type="submit"
                            class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm px-6 py-2.5 rounded-xl transition">
                        ثبت نظر
                    </button>
                    <a href="{{ route('shop.account.reviews') }}"
                       class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-5 py-2.5 rounded-xl transition">
                        انصراف
                    </a>
                </div>
            </form>
        </div>
    </main>
</div>
@endsection
