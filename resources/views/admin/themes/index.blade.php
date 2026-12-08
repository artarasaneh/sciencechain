@extends('admin.layouts.app')

@section('title', 'مدیریت قالب‌ها')
@section('page-title', 'قالب‌ها')

@section('content')

    @if ($themes->isEmpty())
        <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-lg px-4 py-3 text-sm">
            هیچ قالبی ثبت نشده است. دستور <code class="bg-amber-100 px-1.5 py-0.5 rounded">php artisan db:seed --class=ThemeSeeder</code> را اجرا کنید.
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach ($themes as $theme)
                @php
                    // فقط قالب پایه پنل سفارشی‌سازی دارد (کاستومایزر RedShop با خود قالب حذف شد — ۲۰۲۶-۱۲-۰۸)
                    $themeCustomizeRoute = 'admin.themes.bootstrap.customizer';
                    $canCustomize = $theme->slug === 'bootstrap-classic'
                        && \Illuminate\Support\Facades\Route::has($themeCustomizeRoute);
                    // «برچسب سفید» (بوت‌استرپ کاستومایزر ‹ عمومی) — نام/توضیح/تصویر/سازنده‌ی نمایشی
                    $card = \App\Support\WhiteLabel::themeCard($theme);
                @endphp
                <div class="bg-white rounded-2xl border {{ $theme->is_active ? 'border-[#1967d2]/50 ring-1 ring-[#1967d2]/20' : 'border-gray-200' }} overflow-hidden hover:shadow-md transition-shadow duration-200 flex flex-col">

                    {{-- پیش‌نمایش — کادر نازک آبی دور خودِ تصویر --}}
                    <div class="p-3 pb-0">
                        <div class="rounded-lg overflow-hidden border border-[#1967d2] bg-gray-50">
                            @if ($card['image'] !== '')
                                <img src="{{ $card['image'] }}" alt="{{ $card['name'] }}"
                                     class="w-full h-40 object-cover">
                            @else
                                <div class="w-full h-40 flex items-center justify-center text-gray-300">
                                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                              d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="p-4 flex flex-col flex-1">

                        {{-- نام قالب — یک خط، بج «فعال» سمت دیگه --}}
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <h3 class="font-semibold text-gray-800 text-sm truncate" title="{{ $card['name'] }}">{{ $card['name'] }}</h3>
                            @if ($theme->is_active)
                                <span class="shrink-0 inline-flex items-center gap-1 bg-green-50 text-green-700 text-[11px] font-medium px-2 py-0.5 rounded-full">
                                    <span class="w-1.5 h-1.5 bg-green-500 rounded-full"></span>
                                    فعال
                                </span>
                            @endif
                        </div>

                        <p class="text-xs text-gray-400 mb-3">
                            نسخه {{ $theme->version ?: '—' }}
                            @if ($card['author'] !== '')
                                · {{ $card['author'] }}
                            @endif
                        </p>

                        {{-- توضیحات قالب — دکمه‌ی تک‌خطی، کلیک = نمایش/مخفی‌سازی --}}
                        <div x-data="{ open: false }" class="mb-3">
                            <button type="button" @click="open = !open"
                                    class="w-full flex items-center justify-between gap-2 text-xs text-gray-500 border border-gray-200 rounded-lg px-3 py-2 hover:border-[#1967d2]/40 hover:text-[#1967d2] transition-colors">
                                <span>توضیحات قالب</span>
                                <svg class="w-3.5 h-3.5 shrink-0 transition-transform" :class="open ? 'rotate-180' : ''"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                            <div x-show="open" x-transition x-cloak
                                 class="mt-2 text-xs text-gray-500 leading-6 px-3">
                                {{ $card['description'] !== '' ? $card['description'] : 'توضیحاتی برای این قالب ثبت نشده است.' }}
                            </div>
                        </div>

                        <div class="flex-1"></div>

                        {{-- دکمه‌های اقدام — همیشه هر دو، یک ردیف، هم‌عرض و هم‌تراز --}}
                        <div class="flex items-center gap-2">
                            @if ($theme->is_active)
                                <span class="flex-1 inline-flex items-center justify-center gap-1.5 bg-green-50 text-green-700 text-xs font-medium rounded-lg py-2 cursor-default">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    فعال‌سازی
                                </span>
                            @else
                                <form action="{{ route('admin.themes.activate', $theme) }}" method="POST" class="flex-1">
                                    @csrf
                                    <button type="submit"
                                            onclick="return confirm({{ \Illuminate\Support\Js::from('آیا از فعال‌سازی قالب «' . $card['name'] . '» مطمئن هستید؟') }})"
                                            class="w-full inline-flex items-center justify-center gap-1.5 border border-[#1967d2] text-[#1967d2] text-xs font-medium rounded-lg py-2 hover:bg-[#1967d2] hover:text-white transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                        </svg>
                                        فعال‌سازی
                                    </button>
                                </form>
                            @endif

                            @if ($canCustomize)
                                <a href="{{ route($themeCustomizeRoute) }}"
                                   class="flex-1 inline-flex items-center justify-center gap-1.5 bg-[#1967d2] text-white text-xs font-medium rounded-lg py-2 hover:bg-[#14559f] transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    سفارشی‌سازی
                                </a>
                            @else
                                <span title="سفارشی‌سازی برای این قالب هنوز موجود نیست"
                                      class="flex-1 inline-flex items-center justify-center gap-1.5 bg-gray-100 text-gray-400 text-xs font-medium rounded-lg py-2 cursor-not-allowed">
                                    سفارشی‌سازی
                                </span>
                            @endif
                        </div>

                    </div>
                </div>
            @endforeach
        </div>
    @endif

@endsection
