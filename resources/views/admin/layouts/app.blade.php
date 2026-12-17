<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'پنل مدیریت') — {{ config('app.name') }}</title>

    {{-- فونت Vazirmatn self-hosted از npm (resources/js/app.js — وزن‌های ۳۰۰ تا ۷۰۰، همان وزن‌های لینک قبلی) — قانون
         مطلق CLAUDE.md: CDN برای فونت ممنوع (قبلاً fonts.googleapis.com بود؛ رفع ۲۰۲۶-۱۰-۱۶) --}}

    <!-- Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Vazirmatn', sans-serif; }
        .sidebar-link.active { background-color: #1e40af; color: #fff; }
        .sidebar-link:hover:not(.active) { background-color: #1e3a8a; }

        /* ناحیه‌ی اسکرول سایدبار: هم‌رنگ پنل (آبی) به‌جای سفید پیش‌فرض مرورگر،
           با میله/فلش روشن‌تر تا روی پس‌زمینه‌ی آبی مشخص باشند */
        #sidebar nav {
            scrollbar-width: thin;
            scrollbar-color: #60a5fa #1e3a8a;
        }
        #sidebar nav::-webkit-scrollbar {
            width: 8px;
        }
        #sidebar nav::-webkit-scrollbar-track {
            background: #1e3a8a;
        }
        #sidebar nav::-webkit-scrollbar-thumb {
            background: #60a5fa;
            border-radius: 4px;
        }
        #sidebar nav::-webkit-scrollbar-thumb:hover {
            background: #93c5fd;
        }
        #sidebar nav::-webkit-scrollbar-button {
            background-color: #60a5fa;
        }

        /* نازک‌تر کردن آیکون‌ها و فونت منوی سایدبار (درخواست کاربر) —
           stroke-width روی svg presentation attribute را override می‌کند */
        #sidebar nav svg {
            stroke-width: 1.5;
        }
        #sidebar nav .sidebar-link {
            font-weight: 400;
        }
    </style>

    @stack('styles')
</head>
<body class="bg-gray-100 text-gray-900 antialiased">

<div class="flex h-screen overflow-hidden">

    {{-- ===================== SIDEBAR ===================== --}}
    <aside id="sidebar"
           class="w-64 flex-shrink-0 bg-blue-900 text-white flex flex-col transition-all duration-300">

        {{-- Logo --}}
        <div class="h-16 flex items-center justify-center px-4 border-b border-blue-800">
            {{-- «آیکون منو» — بوت‌استرپ کاستومایزر ‹ عمومی ‹ برچسب سفید (App\Support\WhiteLabel) --}}
            @php $wlMenuIcon = \App\Support\WhiteLabel::menuIcon(); @endphp
            <a href="{{ route('admin.dashboard') }}" class="text-xl font-bold tracking-wide flex items-center gap-2 min-w-0">
                @if ($wlMenuIcon !== '')
                    <img src="{{ $wlMenuIcon }}" alt="" class="h-7 w-auto max-w-[56px] object-contain flex-shrink-0">
                @else
                    🖥
                @endif
                <span class="truncate">{{ config('app.name') }}</span>
            </a>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 overflow-y-auto py-4 px-2 space-y-1">

            {{-- داشبورد --}}
            <a href="{{ route('admin.dashboard') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.dashboard') ? 'active' : 'text-blue-100' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                داشبورد
            </a>

            {{-- وبلاگ (پست‌ها + دسته‌بندی‌ها + برچسب‌ها + کامنت‌ها، همه زیریک منو
                 تا با بقیه‌ی آیتم‌های سایدبار قاطی نشوند) --}}
            @php
                $blogRoutes = ['admin.posts.*', 'admin.categories.*', 'admin.tags.*', 'admin.comments.*'];
                $showBlogMenu = (auth()->user()?->canAny(['create posts', 'edit posts', 'view posts']) ?? false)
                    || (auth()->user()?->hasAnyRole(['admin', 'super-admin', 'editor']) ?? false);
            @endphp
            @if($showBlogMenu)
            <div x-data="{ open: {{ request()->routeIs(...$blogRoutes) ? 'true' : 'false' }} }">
                <button @click="open = !open"
                        class="w-full sidebar-link flex items-center justify-between gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs(...$blogRoutes) ? 'active' : 'text-blue-100' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        وبلاگ
                    </span>
                    <svg class="w-4 h-4 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open" class="mr-8 mt-1 space-y-0.5">
                    {{-- پست‌ها --}}
                    @canany(['create posts', 'edit posts', 'view posts'])
                    <a href="{{ route('admin.posts.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.posts.*') ? 'active' : 'text-blue-200' }}">
                        پست‌ها
                    </a>
                    @endcanany

                    {{-- دسته‌بندی‌ها --}}
                    @hasanyrole(['admin', 'super-admin', 'editor'])
                    <a href="{{ route('admin.categories.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.categories.*') ? 'active' : 'text-blue-200' }}">
                        دسته‌بندی‌ها
                    </a>
                    @endhasanyrole

                    {{-- برچسب‌ها --}}
                    @hasanyrole(['admin', 'super-admin', 'editor'])
                    <a href="{{ route('admin.tags.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.tags.*') ? 'active' : 'text-blue-200' }}">
                        برچسب‌ها
                    </a>
                    @endhasanyrole

                    {{-- پروژه‌ها (نمونه‌کار) --}}
                    @hasanyrole(['admin', 'super-admin', 'editor'])
                    <a href="{{ route('admin.projects.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.projects.*') ? 'active' : 'text-blue-200' }}">
                        پروژه‌ها
                    </a>
                    @endhasanyrole

                    {{-- دسته‌بندی پروژه‌ها — یکسان‌سازی ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر: taxonomy کامل پروژه‌ها) --}}
                    @hasanyrole(['admin', 'super-admin', 'editor'])
                    <a href="{{ route('admin.project-categories.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.project-categories.*') ? 'active' : 'text-blue-200' }}">
                        دسته‌بندی پروژه‌ها
                    </a>
                    @endhasanyrole

                    {{-- برچسب‌های پروژه‌ها --}}
                    @hasanyrole(['admin', 'super-admin', 'editor'])
                    <a href="{{ route('admin.project-tags.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.project-tags.*') ? 'active' : 'text-blue-200' }}">
                        برچسب‌های پروژه‌ها
                    </a>
                    @endhasanyrole

                    {{-- تیم — صفحه‌ی هر عضو در /teams/{slug} (۲۰۲۶-۱۱-۱۴) --}}
                    @hasanyrole(['admin', 'super-admin', 'editor'])
                    <a href="{{ route('admin.teams.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.teams.*') ? 'active' : 'text-blue-200' }}">
                        تیم
                    </a>
                    @endhasanyrole

                    {{-- کامنت‌ها --}}
                    @hasanyrole(['admin', 'super-admin', 'editor'])
                    <a href="{{ route('admin.comments.index') }}"
                       class="sidebar-link flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.comments.*') ? 'active' : 'text-blue-200' }}">
                        <span>کامنت‌ها</span>
                        @if($pendingCommentsCount > 0)
                            <span class="bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full">
                                {{ $pendingCommentsCount }}
                            </span>
                        @endif
                    </a>
                    @endhasanyrole
                </div>
            </div>
            @endif

            {{-- صفحات --}}
            @hasanyrole(['admin', 'super-admin', 'editor'])
            <a href="{{ route('admin.pages.index') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.pages.*') ? 'active' : 'text-blue-100' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                صفحات
            </a>
            @endhasanyrole

            {{-- Header Builder / Footer Builder — فقط وقتی ماژول ArtMentor فعال است.
                 ⚠️ ۲۰۲۶-۱۱-۱۶ — محافظ `Route::has` اضافه شد: `module_active()` از DB
                 می‌خواند، ولی روت‌های ماژول موقع boot ثبت می‌شوند. اگر ماژول در همان
                 درخواست فعال شده باشد، این دو `route()` پرت می‌کنند و **کل پنل ادمین
                 ۵۰۰ می‌دهد** (نه فقط این دو لینک). تست همین را گرفت. --}}
            @if(module_active('art-mentor') && \Illuminate\Support\Facades\Route::has('admin.header-builder') && \Illuminate\Support\Facades\Route::has('admin.footer-builder'))
            {{-- Header Builder --}}
            @hasanyrole(['admin', 'super-admin'])
            <a href="{{ route('admin.header-builder') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.header-builder') ? 'active' : 'text-blue-100' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1v-2z"/>
                </svg>
                Header Builder
            </a>
            @endhasanyrole

            {{-- Footer Builder --}}
            @hasanyrole(['admin', 'super-admin'])
            <a href="{{ route('admin.footer-builder') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.footer-builder') ? 'active' : 'text-blue-100' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/>
                </svg>
                Footer Builder
            </a>
            @endhasanyrole
            @endif

            {{-- رسانه‌ها --}}
            @hasanyrole(['admin', 'super-admin', 'editor', 'author'])
            <a href="{{ route('admin.media.index') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.media.*') ? 'active' : 'text-blue-100' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                رسانه‌ها
            </a>
            @endhasanyrole

            {{-- کاربران --}}
            @hasanyrole(['admin', 'super-admin'])
            <a href="{{ route('admin.users.index') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.users.*') ? 'active' : 'text-blue-100' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                کاربران
            </a>
            @endhasanyrole

            @if(Route::has('admin.academy.courses.index'))
            @hasanyrole(['admin', 'super-admin'])
            <a href="{{ route('admin.academy.courses.index') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.academy.courses.*') ? 'active' : 'text-blue-100' }}">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="m2 9 10-5 10 5-10 5-10-5Zm4 2v5c3 2 9 2 12 0v-5"/>
                </svg>
                دوره‌های آموزشی
            </a>
            <a href="{{ route('admin.academy.instructors.index') }}" class="sidebar-link block px-3 py-2 text-sm {{ request()->routeIs('admin.academy.instructors.*') ? 'active' : 'text-blue-100' }}">استادان آکادمی</a>
            <a href="{{ route('admin.academy.orders.index') }}" class="sidebar-link block px-3 py-2 text-sm {{ request()->routeIs('admin.academy.orders.*') ? 'active' : 'text-blue-100' }}">خریدهای آکادمی</a>
            @endhasanyrole
            @endif

            {{-- فروشگاه (فقط وقتی ماژول Shop فعال است) --}}
            @if(Route::has('admin.shop.products.index'))
            @hasanyrole(['admin', 'super-admin'])
            <div x-data="{ open: {{ request()->routeIs('admin.shop.*', 'admin.bale-pay.*') ? 'true' : 'false' }} }">
                <button @click="open = !open"
                        class="w-full sidebar-link flex items-center justify-between gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.shop.*', 'admin.bale-pay.*') ? 'active' : 'text-blue-100' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                        فروشگاه
                    </span>
                    <svg class="w-4 h-4 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open" class="mr-8 mt-1 space-y-0.5">
                    <a href="{{ route('admin.shop.products.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.shop.products.*') ? 'active' : 'text-blue-200' }}">
                        محصولات
                    </a>
                    <a href="{{ route('admin.shop.categories.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.shop.categories.*') ? 'active' : 'text-blue-200' }}">
                        دسته‌بندی‌ها
                    </a>
                    <a href="{{ route('admin.shop.attributes.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.shop.attributes.*') ? 'active' : 'text-blue-200' }}">
                        ویژگی‌ها
                    </a>
                    <a href="{{ route('admin.shop.coupons.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.shop.coupons.*') ? 'active' : 'text-blue-200' }}">
                        کدهای تخفیف
                    </a>
                    <a href="{{ route('admin.shop.orders.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.shop.orders.*') ? 'active' : 'text-blue-200' }}">
                        سفارشات
                    </a>
                    {{-- فاز ۶ --}}
                    <a href="{{ route('admin.shop.warehouses.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.shop.warehouses.*') ? 'active' : 'text-blue-200' }}">
                        انبارها
                    </a>
                    <a href="{{ route('admin.shop.stock.movements') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.shop.stock.*') ? 'active' : 'text-blue-200' }}">
                        موجودی
                    </a>
                    <a href="{{ route('admin.shop.shipping.zones.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.shop.shipping.*') ? 'active' : 'text-blue-200' }}">
                        ارسال
                    </a>
                    <a href="{{ route('admin.shop.tax.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.shop.tax.*') ? 'active' : 'text-blue-200' }}">
                        مالیات
                    </a>
                    <a href="{{ route('admin.shop.reviews.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.shop.reviews.*') ? 'active' : 'text-blue-200' }}">
                        نظرات
                    </a>
                    <a href="{{ route('admin.shop.brands.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.shop.brands.*') ? 'active' : 'text-blue-200' }}">
                        برندها
                    </a>
                    <a href="{{ route('admin.shop.questions.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.shop.questions.*') ? 'active' : 'text-blue-200' }}">
                        پرسش و پاسخ
                    </a>
                    <a href="{{ route('admin.shop.returns.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.shop.returns.*') ? 'active' : 'text-blue-200' }}">
                        مرجوعی‌ها
                    </a>
                    {{-- تنظیمات درگاه‌ها — ۲۰۲۶-۱۲-۰۷ --}}
                    @if(Route::has('admin.shop.payment-settings.edit'))
                    <a href="{{ route('admin.shop.payment-settings.edit') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.shop.payment-settings.*') ? 'active' : 'text-blue-200' }}">
                        تنظیمات پرداخت
                    </a>
                    @endif
                    @if(Route::has('admin.bale-pay.settings'))
                    <a href="{{ route('admin.bale-pay.settings') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.bale-pay.*') ? 'active' : 'text-blue-200' }}">
                        تنظیمات بله‌پی
                    </a>
                    @endif
                </div>
            </div>
            @endhasanyrole
            @endif

            {{-- چند فروشندگی (فقط وقتی ماژول MultiVendor فعال است) --}}
            @if(Route::has('admin.vendors.index'))
            @hasanyrole(['admin', 'super-admin'])
            <div x-data="{ open: {{ request()->routeIs('admin.vendors.*') || request()->routeIs('admin.commissions.*') || request()->routeIs('admin.payouts.*') ? 'true' : 'false' }} }">
                <button @click="open = !open"
                        class="w-full sidebar-link flex items-center justify-between gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.vendors.*') || request()->routeIs('admin.commissions.*') || request()->routeIs('admin.payouts.*') ? 'active' : 'text-blue-100' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        فروشندگان
                    </span>
                    <svg class="w-4 h-4 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open" class="mr-8 mt-1 space-y-0.5">
                    <a href="{{ route('admin.vendors.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.vendors.*') ? 'active' : 'text-blue-200' }}">
                        فروشندگان
                    </a>
                    <a href="{{ route('admin.commissions.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.commissions.*') ? 'active' : 'text-blue-200' }}">
                        کمیسیون‌ها
                    </a>
                    <a href="{{ route('admin.payouts.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.payouts.*') ? 'active' : 'text-blue-200' }}">
                        تسویه‌ها
                    </a>
                </div>
            </div>
            @endhasanyrole
            @endif

            {{-- تجمیع‌کننده (فقط وقتی ماژول Aggregator فعال است) --}}
            @if(Route::has('admin.aggregator.sites.index'))
            @hasanyrole(['admin', 'super-admin'])
            <div x-data="{ open: {{ request()->routeIs('admin.aggregator.*') ? 'true' : 'false' }} }">
                <button @click="open = !open"
                        class="w-full sidebar-link flex items-center justify-between gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.aggregator.*') ? 'active' : 'text-blue-100' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        سایت‌های تجمیعی
                    </span>
                    <svg class="w-4 h-4 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open" class="mr-8 mt-1 space-y-0.5">
                    <a href="{{ route('admin.aggregator.sites.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.aggregator.sites.*') ? 'active' : 'text-blue-200' }}">
                        سایت‌های متصل‌شده
                    </a>
                    @if(Route::has('admin.aggregator.merge-requests.index'))
                    <a href="{{ route('admin.aggregator.merge-requests.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.aggregator.merge-requests.*') ? 'active' : 'text-blue-200' }}">
                        درخواست‌های اتصال
                    </a>
                    @endif
                </div>
            </div>
            @endhasanyrole
            @endif

            {{-- فروشگاه اصلی (فاز ۴ — تنظیمات + افزودن تکی/گروهی + لیست، فقط
            وقتی ماژول Aggregator فعال باشد و سایت فروشگاه اصلی ساخته شده باشد) --}}
            @if(Route::has('admin.aggregator.primary-store.manual-products'))
            @hasanyrole(['admin', 'super-admin'])
            <div x-data="{ open: {{ request()->routeIs('admin.aggregator.primary-store.*') || request()->routeIs('admin.aggregator.manual-products.*') || request()->routeIs('admin.aggregator.categories.*') ? 'true' : 'false' }} }">
                <button @click="open = !open"
                        class="w-full sidebar-link flex items-center justify-between gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.aggregator.primary-store.*') || request()->routeIs('admin.aggregator.manual-products.*') || request()->routeIs('admin.aggregator.categories.*') ? 'active' : 'text-blue-100' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        فروشگاه اصلی
                    </span>
                    <svg class="w-4 h-4 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open" class="mr-8 mt-1 space-y-0.5">
                    <a href="{{ route('admin.aggregator.primary-store.settings.edit') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.aggregator.primary-store.settings.*') ? 'active' : 'text-blue-200' }}">
                        تنظیمات فروشگاه
                    </a>
                    <a href="{{ route('admin.aggregator.primary-store.manual-products.create') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.aggregator.manual-products.create') ? 'active' : 'text-blue-200' }}">
                        افزودن محصول تکی
                    </a>
                    @if(Route::has('admin.aggregator.primary-store.csv-import.create'))
                    <a href="{{ route('admin.aggregator.primary-store.csv-import.create') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.aggregator.primary-store.csv-import.*') ? 'active' : 'text-blue-200' }}">
                        افزودن محصول گروهی (CSV)
                    </a>
                    @endif
                    <a href="{{ route('admin.aggregator.primary-store.manual-products') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.aggregator.manual-products.index') ? 'active' : 'text-blue-200' }}">
                        لیست محصولات فروشگاه اصلی
                    </a>
                    @if(Route::has('admin.aggregator.categories.index'))
                    <a href="{{ route('admin.aggregator.categories.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.aggregator.categories.*') ? 'active' : 'text-blue-200' }}">
                        دسته‌بندی‌ها
                    </a>
                    @endif
                </div>
            </div>
            @endhasanyrole
            @endif

            {{-- آنالیتیک فروشگاه (فقط وقتی ماژول ShopAnalytics فعال است) --}}
            @if(Route::has('admin.analytics.dashboard'))
            @hasanyrole(['admin', 'super-admin'])
            <div x-data="{ open: {{ request()->routeIs('admin.analytics.*') ? 'true' : 'false' }} }">
                <button @click="open = !open"
                        class="w-full sidebar-link flex items-center justify-between gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.analytics.*') ? 'active' : 'text-blue-100' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                        آنالیتیک
                    </span>
                    <svg class="w-4 h-4 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open" class="mr-8 mt-1 space-y-0.5">
                    <a href="{{ route('admin.analytics.dashboard') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.analytics.dashboard') ? 'active' : 'text-blue-200' }}">
                        داشبورد
                    </a>
                    <a href="{{ route('admin.analytics.sales') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.analytics.sales') ? 'active' : 'text-blue-200' }}">
                        گزارش فروش
                    </a>
                    <a href="{{ route('admin.analytics.products') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.analytics.products') ? 'active' : 'text-blue-200' }}">
                        محصولات
                    </a>
                    <a href="{{ route('admin.analytics.inventory') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.analytics.inventory') ? 'active' : 'text-blue-200' }}">
                        موجودی
                    </a>
                    <a href="{{ route('admin.analytics.customers') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.analytics.customers') ? 'active' : 'text-blue-200' }}">
                        مشتریان
                    </a>
                    <a href="{{ route('admin.analytics.abandoned-carts') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.analytics.abandoned-carts') ? 'active' : 'text-blue-200' }}">
                        سبدهای رها شده
                    </a>
                    <a href="{{ route('admin.analytics.roi') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.analytics.roi') ? 'active' : 'text-blue-200' }}">
                        ROI و کوپن
                    </a>
                </div>
            </div>
            @endhasanyrole
            @endif

            {{-- اسلایدشو (فقط وقتی ماژول Slideshow فعال است) --}}
            @if(Route::has('admin.slideshow.index'))
            @hasanyrole(['admin', 'super-admin'])
            <div x-data="{ open: {{ request()->routeIs('admin.slideshow.*') ? 'true' : 'false' }} }">
                <button @click="open = !open"
                        class="w-full sidebar-link flex items-center justify-between gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.slideshow.*') ? 'active' : 'text-blue-100' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        اسلایدشو
                    </span>
                    <svg class="w-4 h-4 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open" class="mr-8 mt-1 space-y-0.5">
                    <a href="{{ route('admin.slideshow.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.slideshow.index') || request()->routeIs('admin.slideshow.edit') ? 'active' : 'text-blue-200' }}">
                        لیست اسلایدها
                    </a>
                    <a href="{{ route('admin.slideshow.create') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.slideshow.create') ? 'active' : 'text-blue-200' }}">
                        + افزودن اسلاید
                    </a>
                    <a href="{{ route('admin.slideshow.settings') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.slideshow.settings') ? 'active' : 'text-blue-200' }}">
                        تنظیمات
                    </a>
                </div>
            </div>
            @endhasanyrole
            @endif

            {{-- حراج ویژه (فقط وقتی ماژول FlashSale فعال است) --}}
            @if(Route::has('admin.flash-sale.index'))
            @hasanyrole(['admin', 'super-admin'])
            <div x-data="{ open: {{ request()->routeIs('admin.flash-sale.*') ? 'true' : 'false' }} }">
                <button @click="open = !open"
                        class="w-full sidebar-link flex items-center justify-between gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.flash-sale.*') ? 'active' : 'text-blue-100' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/>
                        </svg>
                        حراج ویژه
                    </span>
                    <svg class="w-4 h-4 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open" class="mr-8 mt-1 space-y-0.5">
                    <a href="{{ route('admin.flash-sale.index') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.flash-sale.index') || request()->routeIs('admin.flash-sale.edit') ? 'active' : 'text-blue-200' }}">
                        لیست حراج‌ها
                    </a>
                    <a href="{{ route('admin.flash-sale.create') }}"
                       class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.flash-sale.create') ? 'active' : 'text-blue-200' }}">
                        + حراج جدید
                    </a>
                </div>
            </div>
            @endhasanyrole
            @endif


            {{-- دستیار هوشمند صفحه‌ساز (ماژول ai-builder) --}}
            @if(module_active('ai-builder'))
            @hasanyrole(['admin', 'super-admin'])
            <a href="{{ route('admin.ai-builder.index') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.ai-builder.*') ? 'active' : 'text-blue-100' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z"/>
                </svg>
                دستیار هوشمند
            </a>
            @endhasanyrole
            @endif

            {{-- سئو (ماژول seo) — گروه: تنظیمات (۴b) / ریدایرکت‌ها و خطاهای ۴۰۴ (۴c، تصمیم کاربر) --}}
            @if(module_active('seo') && \Illuminate\Support\Facades\Route::has('admin.seo.settings'))
            @hasanyrole(['admin', 'super-admin'])
            <div x-data="{ open: {{ request()->routeIs('admin.seo.*') ? 'true' : 'false' }} }">
                <button @click="open = !open"
                        class="w-full sidebar-link flex items-center justify-between gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.seo.*') ? 'active' : 'text-blue-100' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                        </svg>
                        سئو
                    </span>
                    <svg class="w-4 h-4 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open" class="mr-8 mt-1 space-y-0.5">
                    @foreach(['admin.seo.settings' => 'تنظیمات', 'admin.seo.bulk' => 'ویرایش گروهی', 'admin.seo.index-status' => 'وضعیت ایندکس', 'admin.seo.redirects' => 'ریدایرکت‌ها', 'admin.seo.404' => 'خطاهای ۴۰۴', 'admin.seo.import' => 'درون‌ریزی از وردپرس'] as $seoNavRoute => $seoNavLabel)
                        @if(\Illuminate\Support\Facades\Route::has($seoNavRoute))
                        <a href="{{ route($seoNavRoute) }}"
                           class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs($seoNavRoute) ? 'active' : 'text-blue-200' }}">
                            {{ $seoNavLabel }}
                        </a>
                        @endif
                    @endforeach
                </div>
            </div>
            @endhasanyrole
            @endif

            {{-- چندزبانگی (ماژول translation) — زبان‌ها + ترجمه‌ی رشته‌ها --}}
            @if(module_active('translation') && \Illuminate\Support\Facades\Route::has('admin.languages.index'))
            @hasanyrole(['admin', 'super-admin'])
            <div x-data="{ open: {{ request()->routeIs('admin.languages.*') ? 'true' : 'false' }} }">
                <button @click="open = !open"
                        class="w-full sidebar-link flex items-center justify-between gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.languages.*') ? 'active' : 'text-blue-100' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7m-6 3h5m-2.5-3l2.5 6 2.5-6"/>
                        </svg>
                        چندزبانگی
                    </span>
                    <svg class="w-4 h-4 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open" class="mr-8 mt-1 space-y-0.5">
                    @foreach(['admin.languages.index' => 'زبان‌ها', 'admin.languages.content' => 'وضعیت ترجمه‌ها', 'admin.languages.strings' => 'ترجمه‌ی رشته‌ها'] as $lngNavRoute => $lngNavLabel)
                        @if(\Illuminate\Support\Facades\Route::has($lngNavRoute))
                        <a href="{{ route($lngNavRoute) }}"
                           class="sidebar-link flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs($lngNavRoute) ? 'active' : 'text-blue-200' }}">
                            {{ $lngNavLabel }}
                        </a>
                        @endif
                    @endforeach
                </div>
            </div>
            @endhasanyrole
            @endif

            {{-- ماژول‌ها --}}
            @hasanyrole(['admin', 'super-admin'])
            <a href="{{ route('admin.modules.index') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.modules.*') ? 'active' : 'text-blue-100' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                ماژول‌ها
            </a>
            @endhasanyrole

            {{-- به‌روزرسانی سیستم (فقط super-admin) --}}
            @role('super-admin')
            <a href="{{ route('admin.system-update.index') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.system-update.*') ? 'active' : 'text-blue-100' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                به‌روزرسانی سیستم
            </a>
            @endrole

            {{-- قالب‌ها --}}
            @hasanyrole(['admin', 'super-admin'])
            <a href="{{ route('admin.themes.index') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.themes.*') ? 'active' : 'text-blue-100' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/>
                </svg>
                قالب‌ها
            </a>
            @endhasanyrole

            {{-- تنظیمات --}}
            @hasanyrole(['admin', 'super-admin'])
            <a href="{{ route('admin.settings.index') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.settings.index') || request()->routeIs('admin.settings.update') ? 'active' : 'text-blue-100' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                تنظیمات
            </a>

            {{-- لوگو و فوتر --}}
            <a href="{{ route('admin.settings.footer') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.settings.footer*') ? 'active' : 'text-blue-100' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 6h16M4 12h16M4 18h7"/>
                </svg>
                لوگو و فوتر
            </a>

            {{-- ویجت‌ها --}}
            <a href="{{ route('admin.widgets.index') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.widgets.*') || request()->routeIs('admin.widget-zones.*') || request()->routeIs('admin.widget-assignments.*') ? 'active' : 'text-blue-100' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/>
                </svg>
                ویجت‌ها
            </a>

            {{-- خبرنامه --}}
            <a href="{{ route('admin.newsletter.index') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.newsletter.*') ? 'active' : 'text-blue-100' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
                خبرنامه
            </a>

            {{-- گزارش رضایت کوکی (عمومی ‹ پیغام کوکی) --}}
            <a href="{{ route('admin.cookie-consents.index') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.cookie-consents.*') ? 'active' : 'text-blue-100' }}">
                <i class="fa-solid fa-cookie-bite w-5 text-center" aria-hidden="true"></i>
                رضایت کوکی
            </a>

            {{-- منوها --}}
            <a href="{{ route('admin.menus.index') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.menus.*') ? 'active' : 'text-blue-100' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                منوها
            </a>

            {{-- کش --}}
            <a href="{{ route('admin.cache.index') }}"
               class="sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.cache.*') ? 'active' : 'text-blue-100' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                کش
            </a>
            @endhasanyrole

        </nav>

        {{-- User info bottom --}}
        <div class="px-4 py-[4.5px] border-t border-blue-800">
            <div class="flex items-center gap-3">
                <img src="{{ auth()->user()->avatar_url }}" alt="avatar"
                     class="w-9 h-9 rounded-full object-cover flex-shrink-0">
                <div class="flex-1 min-w-0">
                    <p class="truncate">
                        <span class="text-sm font-medium">{{ auth()->user()->display_name ?? auth()->user()->name }}</span>
                        <span class="text-xs text-blue-300">: ({{ auth()->user()->roles->first()?->name }})</span>
                    </p>
                </div>
            </div>
        </div>
    </aside>

    {{-- ===================== MAIN AREA ===================== --}}
    <div class="flex-1 flex flex-col overflow-hidden">

        {{-- TOPBAR --}}
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-6 flex-shrink-0">

            {{-- Toggle sidebar + breadcrumb --}}
            <div class="flex items-center gap-4">
                <button id="sidebarToggle" class="text-gray-500 hover:text-gray-700 focus:outline-none">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <h1 class="text-lg font-semibold text-gray-800">@yield('page-title', 'پنل مدیریت')</h1>
            </div>

            {{-- Topbar actions --}}
            <div class="flex items-center gap-4">

                {{-- جستجوی سریع --}}
                <form action="{{ route('admin.posts.index') }}" method="GET" class="hidden md:block">
                    <div class="relative">
                        <input type="text" name="search" placeholder="جستجو در پست‌ها..."
                               value="{{ request('search') }}"
                               class="w-56 pl-4 pr-10 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-gray-50">
                        <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </form>

                {{-- اعلان‌ها --}}
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open"
                            class="relative text-gray-500 hover:text-gray-700 focus:outline-none">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        @if($pendingCommentsCount > 0)
                            <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs w-4 h-4 rounded-full flex items-center justify-center">
                                {{ $pendingCommentsCount > 9 ? '9+' : $pendingCommentsCount }}
                            </span>
                        @endif
                    </button>
                    <div x-show="open" @click.away="open = false"
                         class="absolute left-0 mt-2 w-72 bg-white rounded-xl shadow-lg border border-gray-200 z-50 overflow-hidden">
                        <div class="px-4 py-3 border-b border-gray-100 font-semibold text-sm">اعلان‌ها</div>
                        @if($pendingCommentsCount > 0)
                            <a href="{{ route('admin.comments.index', ['status' => 'pending']) }}"
                               class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50 text-sm">
                                <span class="w-2 h-2 bg-red-500 rounded-full flex-shrink-0"></span>
                                {{ $pendingCommentsCount }} کامنت در انتظار تأیید
                            </a>
                        @else
                            <p class="px-4 py-6 text-center text-sm text-gray-400">اعلانی وجود ندارد</p>
                        @endif
                    </div>
                </div>

                {{-- منوی پروفایل --}}
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open"
                            class="flex items-center gap-2 focus:outline-none">
                        <img src="{{ auth()->user()->avatar_url }}" alt="avatar"
                             class="w-9 h-9 rounded-full object-cover border-2 border-gray-200">
                        <span class="hidden md:block text-sm font-medium text-gray-700">
                            {{ auth()->user()->display_name ?? auth()->user()->name }}
                        </span>
                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="open" @click.away="open = false"
                         class="absolute left-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-gray-200 z-50 overflow-hidden">
                        <a href="{{ route('admin.profile.edit') }}"
                           class="flex items-center gap-2 px-4 py-3 text-sm hover:bg-gray-50">
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            پروفایل
                        </a>
                        <a href="{{ route('admin.settings.index') }}"
                           class="flex items-center gap-2 px-4 py-3 text-sm hover:bg-gray-50">
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            </svg>
                            تنظیمات
                        </a>
                        <a href="{{ route('admin.settings.footer') }}"
                           class="flex items-center gap-2 px-4 py-3 text-sm hover:bg-gray-50">
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/>
                            </svg>
                            لوگو و فوتر
                        </a>
                        <div class="border-t border-gray-100"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="w-full flex items-center gap-2 px-4 py-3 text-sm text-red-600 hover:bg-red-50">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                </svg>
                                خروج
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        {{-- ===================== CONTENT ===================== --}}
        <main class="flex-1 overflow-y-auto p-6">

            {{-- Flash messages --}}
            @if(session('success'))
                <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
                     class="mb-4 flex items-center gap-3 bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 text-sm">
                    <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    {{ session('success') }}
                    <button @click="show = false" class="mr-auto text-green-600 hover:text-green-800">✕</button>
                </div>
            @endif

            @if(session('error'))
                <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)"
                     class="mb-4 flex items-center gap-3 bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 text-sm">
                    <svg class="w-5 h-5 text-red-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    {{ session('error') }}
                    <button @click="show = false" class="mr-auto text-red-600 hover:text-red-800">✕</button>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 text-sm">
                    <p class="font-semibold mb-1">لطفاً خطاهای زیر را برطرف کنید:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Page content --}}
            @yield('content')

        </main>
    </div>
</div>

{{-- Alpine.js is bundled via Vite (resources/js/app.js) --}}

@include('admin.partials._media-picker')

{{-- Sidebar toggle --}}
<script>
    document.getElementById('sidebarToggle')?.addEventListener('click', function () {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('w-64');
        sidebar.classList.toggle('w-0');
        sidebar.classList.toggle('overflow-hidden');
    });
</script>

@stack('scripts')
</body>
</html>
