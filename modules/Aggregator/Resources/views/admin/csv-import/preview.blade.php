@extends('admin.layouts.app')
@section('title', 'پیش‌نمایش ورود گروهی CSV')

@section('content')
<div class="p-6 space-y-5 max-w-4xl">
    <a href="{{ route('admin.aggregator.primary-store.csv-import.create') }}" class="text-sm text-indigo-600">&larr; بازگشت</a>
    <h1 class="text-xl font-bold text-gray-900">پیش‌نمایش — {{ $batch->original_filename }}</h1>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl shadow-sm p-4 text-center">
            <p class="text-2xl font-bold text-gray-900">{{ $batch->total_rows }}</p>
            <p class="text-xs text-gray-500 mt-1">کل ردیف‌ها</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-4 text-center">
            <p class="text-2xl font-bold text-emerald-600">{{ $createCount }}</p>
            <p class="text-xs text-gray-500 mt-1">محصول جدید</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-4 text-center">
            <p class="text-2xl font-bold text-indigo-600">{{ $updateCount }}</p>
            <p class="text-xs text-gray-500 mt-1">به‌روزرسانی</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-4 text-center">
            <p class="text-2xl font-bold text-rose-600">{{ $batch->invalid_rows }}</p>
            <p class="text-xs text-gray-500 mt-1">ردیف نامعتبر (skip می‌شود)</p>
        </div>
    </div>

    @if ($batch->invalid_rows > 0)
        <div class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="font-semibold text-rose-700 mb-3">ردیف‌های نامعتبر — این‌ها import نمی‌شوند</h2>
            <ul class="text-sm space-y-1 max-h-64 overflow-y-auto">
                @foreach ($batch->errors_json as $error)
                    <li class="text-rose-700">ردیف {{ $error['row'] }}: {{ $error['message'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($batch->valid_rows > $threshold)
        <div class="bg-amber-50 border border-amber-200 text-amber-800 text-sm rounded-lg px-4 py-3">
            تعداد ردیف‌های معتبر ({{ $batch->valid_rows }}) بیشتر از {{ $threshold }} است —
            پردازش در پس‌زمینه (صف) انجام می‌شود و می‌توانید وضعیت آن را در همان صفحه بعدی پیگیری کنید.
        </div>
    @endif

    <form method="POST" action="{{ route('admin.aggregator.primary-store.csv-import.commit', $batch) }}">
        @csrf
        <button type="submit" @if($batch->valid_rows === 0) disabled @endif
                class="px-5 py-2 bg-indigo-600 text-white rounded-lg text-sm disabled:opacity-50 disabled:cursor-not-allowed">
            تأیید و اعمال {{ $batch->valid_rows }} ردیف معتبر
        </button>
    </form>
</div>
@endsection
