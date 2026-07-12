@extends('admin.layouts.app')

@section('title', 'کش')
@section('page-title', 'مدیریت کش')

@section('content')

<div class="max-w-lg">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <p class="text-sm font-semibold text-gray-800 mb-1">پاک کردن کش سایت</p>
        <p class="text-xs text-gray-500 mb-4">
            این کار کش‌های view، config، route و application را پاک می‌کند —
            بعد از هر تغییر در فایل‌های سایت (مثل آپلود دستی از طریق File Manager) از این دکمه استفاده کنید.
        </p>

        <form method="POST" action="{{ route('admin.cache.clear') }}">
            @csrf
            <button type="submit"
                    class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                پاک کردن کش
            </button>
        </form>
    </div>
</div>

@endsection
