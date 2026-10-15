{{-- «گزارش رضایت کوکی» — ثبت‌های ناشناس رضایت (App\Support\CookieConsent). فقط‌خواندنی؛ ردیف‌های قدیمی‌تر از
     «مدت اعتبار رضایت» خودکار پاک می‌شوند. نقشه‌ی فایل‌ها: بالای admin/themes/bootstrap-customizer/cookie-notice.blade.php --}}
@extends('admin.layouts.app')

@section('title', 'رضایت کوکی')
@section('page-title', 'رضایت کوکی')

@php
    $ccActions = ['accept' => 'پذیرش همه', 'reject' => 'رد همه', 'save' => 'انتخاب دسته‌ها'];
    $ccCats = ['analytics' => 'تحلیلی', 'marketing' => 'بازاریابی', 'functional' => 'عملکردی'];
@endphp

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div class="text-sm text-gray-500">
        اثبات رضایت (GDPR ماده ۷): هر انتخاب بازدیدکننده با یک شناسه‌ی تصادفی و hash ِ IP (نه خود IP) ثبت می‌شود.
    </div>
    <a href="{{ route('admin.cookie-consents.export') }}" class="text-sm px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition">خروجی CSV</a>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
    @foreach($ccActions as $ccKey => $ccLabel)
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm px-5 py-4">
            <div class="text-xs text-gray-500">{{ $ccLabel }}</div>
            <div class="text-2xl font-semibold text-gray-800 mt-1">{{ number_format($summary[$ccKey] ?? 0) }}</div>
        </div>
    @endforeach
</div>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-500 text-xs">
            <tr>
                <th class="px-5 py-3 text-right font-medium">زمان</th>
                <th class="px-5 py-3 text-right font-medium">انتخاب</th>
                <th class="px-5 py-3 text-right font-medium">دسته‌های پذیرفته</th>
                <th class="px-5 py-3 text-right font-medium">نسخه</th>
                <th class="px-5 py-3 text-right font-medium">شناسه</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($logs as $log)
                <tr>
                    <td class="px-5 py-3 text-gray-500 whitespace-nowrap">{{ optional($log->created_at)->format('Y/m/d H:i') }}</td>
                    <td class="px-5 py-3 text-gray-800 whitespace-nowrap">{{ $ccActions[$log->action] ?? $log->action }}</td>
                    <td class="px-5 py-3 text-gray-600">{{ collect($log->categories ?? [])->map(fn ($c) => $ccCats[$c] ?? $c)->implode('، ') ?: '— (فقط ضروری)' }}</td>
                    <td class="px-5 py-3 text-gray-500">{{ $log->version }}</td>
                    <td class="px-5 py-3 text-gray-400 ltr text-left" style="font-family:monospace">{{ $log->consent_id }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-5 py-8 text-center text-gray-400">هنوز هیچ رضایتی ثبت نشده است.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $logs->links() }}
</div>
@endsection
