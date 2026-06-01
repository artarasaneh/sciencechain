<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- SEO Tools --}}
    {!! SEOMeta::generate() !!}
    {!! OpenGraph::generate() !!}

    {{-- Tailwind CDN --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Vazirmatn', 'sans-serif'] },
                    colors: {
                        primary: { DEFAULT: '#2563eb', hover: '#1d4ed8', light: '#eff6ff' }
                    }
                }
            }
        }
    </script>

    {{-- فونت فارسی --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Vazirmatn', sans-serif; }
        .prose { line-height: 2; }
        .prose p { margin-bottom: 1.25rem; }
        .prose h2 { font-size: 1.25rem; font-weight: 700; margin: 2rem 0 1rem; color: #1f2937; }
        .prose h3 { font-size: 1.1rem; font-weight: 600; margin: 1.5rem 0 0.75rem; }
        .prose img { border-radius: .5rem; max-width: 100%; }
        .prose blockquote { border-right: 4px solid #2563eb; padding-right: 1rem; color: #6b7280; font-style: italic; }
        .prose ul { list-style: disc; padding-right: 1.5rem; margin-bottom: 1rem; }
        .prose ol { list-style: decimal; padding-right: 1.5rem; margin-bottom: 1rem; }
        .prose a { color: #2563eb; text-decoration: underline; }
        .line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .line-clamp-3 { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
        mark { background-color: #fef08a; border-radius: 2px; padding: 0 2px; }
    </style>

    {{-- Alpine.js --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    @stack('styles')
</head>
<body class="bg-gray-50 text-gray-900 antialiased">

{{-- =================== HEADER =================== --}}
<header class="bg-white border-b border-gray-200 sticky top-0 z-50 shadow-sm">
    <div class="max-w-6xl mx-auto px-4">
        <div class="flex items-center justify-between h-16 gap-4">

            {{-- لوگو --}}
            <a href="{{ route('home') }}" class="flex items-center gap-2 flex-shrink-0">
                <span class="text-xl font-bold text-blue-600">{{ config('app.name') }}</span>
            </a>

            {{-- منوی navigation از جدول menus --}}
            @php
                $mainMenu = \App\Models\Menu::where('location', 'header')->first();
                $menuItems = $mainMenu?->items ?? [];
            @endphp
            <nav class="hidden md:flex items-center gap-1">
                <a href="{{ route('home') }}"
                   class="px-3 py-2 rounded-lg text-sm font-medium transition
                          {{ request()->routeIs('home') ? 'bg-blue-50 text-blue-600' : 'text-gray-600 hover:text-blue-600 hover:bg-gray-50' }}">
                    خانه
                </a>
                <a href="{{ route('blog.index') }}"
                   class="px-3 py-2 rounded-lg text-sm font-medium transition
                          {{ request()->routeIs('blog.*') ? 'bg-blue-50 text-blue-600' : 'text-gray-600 hover:text-blue-600 hover:bg-gray-50' }}">
                    وبلاگ
                </a>
                @if(class_exists(\Modules\Shop\Models\Product::class))
                <a href="{{ route('shop.index') }}"
                   class="px-3 py-2 rounded-lg text-sm font-medium transition
                          {{ request()->routeIs('shop.*') ? 'bg-blue-50 text-blue-600' : 'text-gray-600 hover:text-blue-600 hover:bg-gray-50' }}">
                    فروشگاه
                </a>
                @endif
                @foreach($menuItems as $item)
                    <a href="{{ $item['url'] ?? '#' }}"
                       class="px-3 py-2 rounded-lg text-sm font-medium text-gray-600 hover:text-blue-600 hover:bg-gray-50 transition"
                       @if(!empty($item['target'])) target="{{ $item['target'] }}" @endif>
                        {{ $item['label'] ?? '' }}
                    </a>
                @endforeach
            </nav>

            {{-- جستجو و ورود --}}
            <div class="flex items-center gap-3">
                {{-- آیکون سبد خرید --}}
                @if(class_exists(\Modules\Shop\Models\Cart::class))
                <a href="{{ route('shop.cart.index') }}"
                   class="relative p-2 text-gray-500 hover:text-blue-600 transition"
                   title="سبد خرید">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    @php
                        try {
                            $cartCount = app(\Modules\Shop\Services\CartService::class)->count();
                        } catch (\Throwable) { $cartCount = 0; }
                    @endphp
                    @if($cartCount > 0)
                    <span id="cart-count"
                          class="absolute -top-0.5 -right-0.5 bg-red-500 text-white text-xs font-bold w-4 h-4 flex items-center justify-center rounded-full leading-none">
                        {{ $cartCount }}
                    </span>
                    @else
                    <span id="cart-count"
                          class="absolute -top-0.5 -right-0.5 bg-red-500 text-white text-xs font-bold w-4 h-4 items-center justify-center rounded-full leading-none hidden">
                        0
                    </span>
                    @endif
                </a>
                @endif
                <form action="{{ route('search') }}" method="GET" class="relative hidden sm:block">
                    <input type="text" name="q"
                           value="{{ request('q') }}"
                           placeholder="جستجو..."
                           class="w-44 lg:w-56 border border-gray-200 rounded-lg pr-3 pl-8 py-1.5 text-sm bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-400 focus:bg-white transition">
                    <button type="submit" class="absolute left-2.5 top-2 text-gray-400 hover:text-blue-600">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </button>
                </form>

                @auth
                    <a href="{{ route('admin.dashboard') }}"
                       class="hidden sm:inline-flex items-center gap-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium px-3 py-2 rounded-lg transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        مدیریت
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="text-sm text-gray-600 hover:text-blue-600 transition font-medium">
                        ورود
                    </a>
                @endauth

                {{-- منوی موبایل --}}
                <button id="mobileMenuBtn" class="md:hidden p-2 text-gray-500 hover:text-gray-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- منوی موبایل --}}
        <div id="mobileMenu" class="hidden md:hidden border-t border-gray-100 py-3 space-y-1">
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">خانه</a>
            <a href="{{ route('blog.index') }}" class="block px-3 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">وبلاگ</a>
            @if(class_exists(\Modules\Shop\Models\Product::class))
            <a href="{{ route('shop.index') }}" class="block px-3 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">فروشگاه</a>
            <a href="{{ route('shop.cart.index') }}" class="block px-3 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">سبد خرید</a>
            @endif
            @foreach($menuItems as $item)
                <a href="{{ $item['url'] ?? '#' }}" class="block px-3 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">
                    {{ $item['label'] ?? '' }}
                </a>
            @endforeach
            <form action="{{ route('search') }}" method="GET" class="px-3 pt-2">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="جستجو..."
                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            </form>
        </div>
    </div>
</header>

{{-- Flash messages --}}
@if(session('success'))
    <div class="max-w-6xl mx-auto px-4 pt-4">
        <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 text-sm flex items-center gap-2">
            <svg class="w-4 h-4 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            {{ session('success') }}
        </div>
    </div>
@endif

{{-- =================== CONTENT =================== --}}
<main>
    @yield('content')
</main>

{{-- =================== FOOTER =================== --}}
@php
    $footerMenu = \App\Models\Menu::where('location', 'footer')->first();
    $footerItems = $footerMenu?->items ?? [];
    $footerCategories = \App\Models\Category::active()->withCount('posts')->orderBy('order_column')->limit(8)->get();
@endphp
<footer class="bg-gray-900 text-gray-300 mt-16">
    <div class="max-w-6xl mx-auto px-4 py-12">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">

            {{-- درباره سایت --}}
            <div>
                <h3 class="text-white font-bold text-base mb-4">{{ config('app.name') }}</h3>
                <p class="text-sm text-gray-400 leading-relaxed">
                    {{ \App\Services\SettingService::class && class_exists(\App\Services\SettingService::class)
                        ? app(\App\Services\SettingService::class)->get('site_description', 'وبسایت محتوا و مقالات')
                        : 'وبسایت محتوا و مقالات' }}
                </p>
                <div class="flex gap-3 mt-4">
                    @php($twitter  = app(\App\Services\SettingService::class)->get('social_twitter'))
                    @php($telegram = app(\App\Services\SettingService::class)->get('social_telegram'))
                    @php($instagram = app(\App\Services\SettingService::class)->get('social_instagram'))
                    @if($twitter)
                        <a href="{{ $twitter }}" target="_blank" class="text-gray-400 hover:text-white transition">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-4.714-6.231-5.401 6.231H2.744l7.73-8.835L1.254 2.25H8.08l4.253 5.622zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        </a>
                    @endif
                    @if($telegram)
                        <a href="{{ $telegram }}" target="_blank" class="text-gray-400 hover:text-white transition">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 0C5.373 0 0 5.373 0 12s5.373 12 12 12 12-5.373 12-12S18.627 0 12 0zm5.562 8.248l-2.012 9.483c-.145.658-.537.818-1.084.508l-3-2.21-1.447 1.394c-.16.16-.295.295-.605.295l.213-3.053 5.56-5.023c.242-.213-.054-.333-.373-.12l-6.871 4.326-2.962-.924c-.643-.204-.657-.643.136-.953l11.57-4.461c.537-.194 1.006.131.875.738z"/></svg>
                        </a>
                    @endif
                    @if($instagram)
                        <a href="{{ $instagram }}" target="_blank" class="text-gray-400 hover:text-white transition">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg>
                        </a>
                    @endif
                </div>
            </div>

            {{-- لینک‌های مهم --}}
            <div>
                <h3 class="text-white font-bold text-base mb-4">لینک‌های سریع</h3>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('home') }}" class="hover:text-white transition">خانه</a></li>
                    <li><a href="{{ route('blog.index') }}" class="hover:text-white transition">وبلاگ</a></li>
                    @foreach($footerItems as $item)
                        <li>
                            <a href="{{ $item['url'] ?? '#' }}" class="hover:text-white transition">
                                {{ $item['label'] ?? '' }}
                            </a>
                        </li>
                    @endforeach
                    <li><a href="{{ route('sitemap') }}" class="hover:text-white transition">نقشه سایت</a></li>
                </ul>
            </div>

            {{-- دسته‌بندی‌ها --}}
            <div>
                <h3 class="text-white font-bold text-base mb-4">دسته‌بندی‌ها</h3>
                <ul class="space-y-2 text-sm">
                    @foreach($footerCategories as $cat)
                        <li>
                            <a href="{{ route('category.show', $cat->slug) }}"
                               class="hover:text-white transition flex items-center justify-between">
                                <span>{{ $cat->name }}</span>
                                <span class="text-xs text-gray-500">{{ $cat->posts_count }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- اطلاعات تماس --}}
            <div>
                <h3 class="text-white font-bold text-base mb-4">تماس با ما</h3>
                <ul class="space-y-3 text-sm">
                    @php($adminEmail = app(\App\Services\SettingService::class)->get('admin_email'))
                    @if($adminEmail)
                        <li class="flex items-center gap-2 text-gray-400">
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            <a href="mailto:{{ $adminEmail }}" class="hover:text-white transition">{{ $adminEmail }}</a>
                        </li>
                    @endif
                    @auth
                        <li class="mt-4">
                            <a href="{{ route('admin.dashboard') }}"
                               class="inline-block bg-blue-600 hover:bg-blue-700 text-white text-xs px-3 py-2 rounded-lg transition">
                                پنل مدیریت
                            </a>
                        </li>
                    @endauth
                </ul>
            </div>

        </div>
    </div>

    {{-- کپی‌رایت --}}
    <div class="border-t border-gray-800">
        <div class="max-w-6xl mx-auto px-4 py-4 flex items-center justify-between text-xs text-gray-500 flex-wrap gap-2">
            <span>© {{ date('Y') }} {{ config('app.name') }} — تمامی حقوق محفوظ است.</span>
            <a href="{{ route('feed') }}" class="hover:text-gray-300 transition flex items-center gap-1">
                <svg class="w-3.5 h-3.5 text-orange-400" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M6.18 15.64a2.18 2.18 0 012.18 2.18C8.36 19.01 7.38 20 6.18 20C4.98 20 4 19.01 4 17.82a2.18 2.18 0 012.18-2.18M4 4.44A15.56 15.56 0 0119.56 20h-2.83A12.73 12.73 0 004 7.27V4.44m0 5.66a9.9 9.9 0 019.9 9.9h-2.83A7.07 7.07 0 004 12.93V10.1z"/>
                </svg>
                RSS
            </a>
        </div>
    </div>
</footer>

<script>
    document.getElementById('mobileMenuBtn')?.addEventListener('click', function () {
        document.getElementById('mobileMenu').classList.toggle('hidden');
    });
</script>

@stack('scripts')
</body>
</html>
