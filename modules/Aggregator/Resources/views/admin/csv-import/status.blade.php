@extends('admin.layouts.app')
@section('title', 'وضعیت ورود گروهی CSV')

@section('content')
<div class="p-6 space-y-5 max-w-3xl"
     @if ($batch->status === 'processing')
        x-data="{}" x-init="setInterval(() => window.location.reload(), 3000)"
     @endif
>
    <a href="{{ route('admin.aggregator.primary-store.csv-import.create') }}" class="text-sm text-indigo-600">&larr; ورود CSV جدید</a>
    <h1 class="text-xl font-bold text-gray-900">وضعیت — {{ $batch->original_filename }}</h1>

    {{-- session('success')/session('error') قبلاً به‌صورت سراسری توسط
    admin.layouts.app نمایش داده می‌شوند — این‌جا دوباره تکرار نمی‌شود --}}

    <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
        @if ($batch->status === 'processing')
            <div class="flex items-center gap-3 text-amber-700">
                <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>در حال پردازش در پس‌زمینه — این صفحه هر چند ثانیه خودکار به‌روزرسانی می‌شود...</span>
            </div>
        @elseif ($batch->status === 'completed')
            <div class="grid grid-cols-3 gap-4 text-center">
                <div>
                    <p class="text-2xl font-bold text-emerald-600">{{ $batch->created_count }}</p>
                    <p class="text-xs text-gray-500 mt-1">ایجادشده</p>
                </div>
                <div>
                    <p class="text-2xl font-bold text-indigo-600">{{ $batch->updated_count }}</p>
                    <p class="text-xs text-gray-500 mt-1">به‌روزرسانی‌شده</p>
                </div>
                <div>
                    <p class="text-2xl font-bold text-rose-600">{{ $batch->skipped_count }}</p>
                    <p class="text-xs text-gray-500 mt-1">skip‌شده</p>
                </div>
            </div>

            @if ($batch->skipped_count > 0)
                <div class="border-t border-gray-100 pt-4">
                    <h2 class="font-semibold text-rose-700 mb-2 text-sm">دلایل skip</h2>
                    <ul class="text-sm space-y-1">
                        @foreach ($batch->errors_json ?? [] as $error)
                            <li class="text-rose-700">ردیف {{ $error['row'] }}: {{ $error['message'] }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <a href="{{ route('admin.aggregator.primary-store.manual-products') }}" class="inline-block text-sm text-indigo-600">
                مشاهده لیست محصولات فروشگاه اصلی ←
            </a>
        @elseif ($batch->status === 'failed')
            <div class="text-rose-700 text-sm">
                <p class="font-semibold mb-1">پردازش با خطا مواجه شد:</p>
                <p>{{ $batch->failure_message }}</p>
            </div>
        @endif
    </div>
</div>
@endsection
