<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'پنل فروشنده') — {{ $currentVendor->shop_name ?? config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if(class_exists(\Livewire\Livewire::class))
        @livewireStyles
    @endif
    @stack('styles')
</head>
<body class="bg-gray-100 font-sans antialiased" x-data="{ sidebarOpen: true }">

<div class="flex min-h-screen">

    {{-- Sidebar --}}
    <aside class="w-64 bg-indigo-900 text-white flex flex-col transition-all duration-200"
           :class="sidebarOpen ? 'w-64' : 'w-0 overflow-hidden'">

        {{-- Logo --}}
        <div class="px-5 py-4 border-b border-indigo-800">
            @if(isset($currentVendor) && $currentVendor->logo)
                <img src="{{ Storage::url($currentVendor->logo) }}" alt="" class="h-10 rounded object-cover">
            @else
                <span class="text-lg font-bold">{{ $currentVendor->shop_name ?? 'پنل فروشنده' }}</span>
            @endif
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 overflow-y-auto py-4 space-y-0.5 px-2">
            @php
            $links = [
                ['route' => 'vendor.dashboard',        'icon' => 'chart-pie',          'label' => 'داشبورد'],
                ['route' => 'vendor.products.index',    'icon' => 'cube',               'label' => 'محصولات'],
                ['route' => 'vendor.orders.index',      'icon' => 'shopping-bag',       'label' => 'سفارشات'],
                ['route' => 'vendor.earnings.index',    'icon' => 'banknotes',          'label' => 'درآمدها'],
                ['route' => 'vendor.payouts.index',     'icon' => 'credit-card',        'label' => 'تسویه حساب'],
                ['route' => 'vendor.reviews.index',     'icon' => 'star',               'label' => 'نظرات'],
                ['route' => 'vendor.settings.index',    'icon' => 'cog-6-tooth',        'label' => 'تنظیمات'],
            ];
            @endphp

            @foreach($links as $link)
            <a href="{{ route($link['route']) }}"
               class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition
                       {{ request()->routeIs($link['route']) ? 'bg-indigo-700 text-white' : 'text-indigo-200 hover:bg-indigo-800 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                {{ $link['label'] }}
            </a>
            @endforeach
        </nav>

        {{-- User --}}
        <div class="px-4 py-3 border-t border-indigo-800 flex items-center gap-2">
            <div class="w-8 h-8 bg-indigo-600 rounded-full flex items-center justify-center text-xs font-bold">
                {{ substr(auth()->user()->name, 0, 1) }}
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm text-white truncate">{{ auth()->user()->name }}</p>
                <a href="{{ route('admin.dashboard') }}" class="text-xs text-indigo-300 hover:text-white">پنل ادمین</a>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="text-indigo-300 hover:text-white text-xs">خروج</button>
            </form>
        </div>
    </aside>

    {{-- Main Content --}}
    <div class="flex-1 flex flex-col min-w-0">

        {{-- Topbar --}}
        <header class="bg-white border-b border-gray-200 px-6 py-3 flex items-center gap-4">
            <button @click="sidebarOpen = !sidebarOpen" class="text-gray-500 hover:text-gray-700">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
            <h1 class="text-gray-800 font-semibold text-sm">@yield('title', 'پنل فروشنده')</h1>
            <div class="flex-1"></div>
            <a href="{{ $currentVendor->shopUrl() }}" target="_blank"
               class="text-xs text-indigo-600 hover:underline flex items-center gap-1">
                مشاهده فروشگاه
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                </svg>
            </a>
        </header>

        {{-- Flash Messages --}}
        <div class="px-6 pt-4">
            @foreach(['success' => 'emerald', 'error' => 'rose', 'warning' => 'amber', 'info' => 'blue'] as $type => $color)
            @if(session($type))
            <div class="mb-3 px-4 py-3 rounded-lg bg-{{ $color }}-50 border border-{{ $color }}-200 text-{{ $color }}-800 text-sm">
                {{ session($type) }}
            </div>
            @endif
            @endforeach
        </div>

        {{-- Page Content --}}
        <main class="flex-1 overflow-y-auto">
            @yield('content')
        </main>
    </div>

</div>

@if(class_exists(\Livewire\Livewire::class))
    @livewireScripts
@endif
@stack('scripts')
</body>
</html>
