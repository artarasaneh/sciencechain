<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'پنل تجمیع‌کننده') — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 font-sans antialiased" dir="rtl">
<div class="max-w-4xl mx-auto py-8 px-4">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-xl font-bold text-gray-900">سایت‌های متصل من</h1>
        <span class="text-sm text-gray-500">{{ auth()->user()->name }}</span>
    </div>

    @if (session('success'))
        <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm rounded-lg px-4 py-3">
            {{ session('success') }}
        </div>
    @endif

    @if (session('secret_key'))
        <div class="mb-4 bg-amber-50 border border-amber-200 text-amber-800 text-sm rounded-lg px-4 py-3">
            <p class="font-semibold mb-1">کلید مخفی — همین حالا کپی کنید، دیگر نمایش داده نخواهد شد:</p>
            <code class="block bg-white border border-amber-300 rounded px-3 py-2 select-all break-all">{{ session('secret_key') }}</code>
        </div>
    @endif

    @yield('content')
</div>
</body>
</html>
