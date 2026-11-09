{{--
    «سئو ‹ خطاهای ۴۰۴» (ماژول سئو فاز ۴c). تصمیم کاربر: فقط مسیر، تعداد، اولین/آخرین بازدید و آخرین ارجاع‌دهنده (بدون IP/مرورگر)؛
    حداکثر RedirectService::LOG_LIMIT ردیف. «ایجاد ریدایرکت» فرم صفحه‌ی ریدایرکت‌ها را با همین مسیر پر می‌کند.
--}}
@extends('admin.layouts.app')

@section('title', 'خطاهای ۴۰۴')
@section('page-title', 'خطاهای ۴۰۴')

@section('content')
<div class="max-w-5xl bg-white rounded-xl shadow-sm border border-gray-100">
    <div class="p-4 flex items-center gap-3 border-b border-gray-100">
        <span class="text-sm text-gray-600">{{ \Modules\Seo\Support\SeoAnalyzer::fa($logs->total()) }} آدرس شکسته (حداکثر {{ \Modules\Seo\Support\SeoAnalyzer::fa($limit) }} ردیف نگه داشته می‌شود)</span>
        @if($logs->total() > 0)
            <form method="POST" action="{{ route('admin.seo.404.clear') }}" class="mr-auto" onsubmit="return confirm('کل لاگ خطاهای ۴۰۴ پاک شود؟')">
                @csrf @method('DELETE')
                <button type="submit" class="text-sm text-red-600 border border-red-200 hover:bg-red-50 px-4 py-1.5 rounded-lg whitespace-nowrap" title="پاک‌کردن همه">پاک‌کردن همه</button>
            </form>
        @endif
    </div>
    <table class="w-full text-sm">
        <thead class="text-xs text-gray-500 bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-right">آدرس</th>
                <th class="px-4 py-3 text-right">بازدید</th>
                <th class="px-4 py-3 text-right">آخرین بازدید</th>
                <th class="px-4 py-3 text-right">ارجاع‌دهنده</th>
                <th class="px-4 py-3 w-40"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($logs as $lg)
                <tr data-404="{{ $lg->id }}">
                    <td class="px-4 py-2 font-mono text-xs max-w-[18rem] truncate" dir="ltr" title="{{ $lg->path }}">{{ $lg->path }}</td>
                    <td class="px-4 py-2 text-xs">{{ \Modules\Seo\Support\SeoAnalyzer::fa($lg->hits) }}</td>
                    <td class="px-4 py-2 text-xs whitespace-nowrap" dir="ltr">{{ $lg->last_seen_at?->format('Y/m/d H:i') }}</td>
                    <td class="px-4 py-2 text-xs max-w-[12rem] truncate" dir="ltr" title="{{ $lg->last_referrer }}">{{ $lg->last_referrer ?? '—' }}</td>
                    <td class="px-4 py-2">
                        <div class="flex items-center gap-2 justify-end">
                            <a href="{{ route('admin.seo.redirects', ['source' => $lg->path]) }}" class="text-xs text-blue-600 hover:underline whitespace-nowrap" title="ایجاد ریدایرکت">ایجاد ریدایرکت</a>
                            <form method="POST" action="{{ route('admin.seo.404.destroy', $lg) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-gray-400 hover:text-red-600 whitespace-nowrap" title="حذف">حذف</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-gray-400">هنوز خطای ۴۰۴ی ثبت نشده است.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $logs->links() }}</div>
</div>
@endsection
