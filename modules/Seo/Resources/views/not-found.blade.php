{{--
    «سئو ‹ خطاهای ۴۰۴» (ماژول سئو فاز ۴c). تصمیم کاربر: فقط مسیر، تعداد، اولین/آخرین بازدید و آخرین ارجاع‌دهنده (بدون IP/مرورگر)؛
    حداکثر RedirectService::LOG_LIMIT ردیف. «ایجاد ریدایرکت» فرم صفحه‌ی ریدایرکت‌ها را با همین مسیر پر می‌کند.
    ۲۰۲۶-۱۱-۱۵: دو تب «لینک شکسته‌ی واقعی» و «اسکن ربات» (RedirectService::isProbe) — روی سایت واقعی
    دوسوم ۵۶۴ ردیفِ یک روز، اسکن دنبال فایل بک‌دور بود و ۴۰۴های واقعی را از سقف بیرون می‌انداخت.
--}}
@extends('admin.layouts.app')

@section('title', 'خطاهای ۴۰۴')
@section('page-title', 'خطاهای ۴۰۴')

@section('content')
<div class="max-w-5xl space-y-4">

@if($hasFlag && $tab === 'probe')
    <div class="bg-amber-50 border border-amber-100 rounded-xl p-4 text-sm text-gray-700">
        <span class="font-medium">اینها لینک شکسته نیستند.</span>
        ربات‌ها روی هر سایتی دنبال فایل‌های بک‌دور و پنل‌های آماده می‌گردند (‎<span class="font-mono text-xs" dir="ltr">/llw.php</span>،
        <span class="font-mono text-xs" dir="ltr">/wp-content/…</span>). این آدرس‌ها هیچ‌وقت روی این سایت وجود نداشته‌اند، پس
        <span class="font-medium">نباید ریدایرکت شوند</span> — ۴۰۴ همان پاسخ درست است. ریدایرکت‌کردنشان برای گوگل soft 404 است و بودجه‌ی کراول را هدر می‌دهد.
        حداکثر {{ \Modules\Seo\Support\SeoAnalyzer::fa($probeLimit) }} ردیف از اینها نگه داشته می‌شود تا جای لینک‌های واقعی را نگیرند.
    </div>
@endif

<div class="bg-white rounded-xl shadow-sm border border-gray-100">
    @if($hasFlag)
        <div class="flex items-center gap-1 px-4 pt-3 border-b border-gray-100 text-sm">
            @foreach(['real' => 'لینک شکسته‌ی واقعی', 'probe' => 'اسکن ربات'] as $t => $tLabel)
                <a href="{{ route('admin.seo.404', $t === 'real' ? [] : ['tab' => $t]) }}" title="{{ $tLabel }}"
                   class="px-3 py-2 -mb-px border-b-2 whitespace-nowrap {{ $tab === $t ? 'border-blue-600 text-blue-600 font-medium' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                    {{ $tLabel }}
                    <span class="text-xs text-gray-400">{{ \Modules\Seo\Support\SeoAnalyzer::fa($t === 'real' ? $realCount : $probeCount) }}</span>
                </a>
            @endforeach
        </div>
    @endif
    <div class="p-4 flex items-center gap-3 border-b border-gray-100">
        <span class="text-sm text-gray-600">{{ \Modules\Seo\Support\SeoAnalyzer::fa($logs->total()) }} آدرس (حداکثر {{ \Modules\Seo\Support\SeoAnalyzer::fa($limit) }} ردیف نگه داشته می‌شود)</span>
        <div class="flex items-center gap-2 mr-auto">
            @if($hasFlag && $probeCount > 0)
                <form method="POST" action="{{ route('admin.seo.404.clear') }}" onsubmit="return confirm('فقط اسکن‌های ربات پاک شوند؟ لینک‌های واقعی دست‌نخورده می‌مانند.')">
                    @csrf @method('DELETE')
                    <input type="hidden" name="only" value="probe">
                    <button type="submit" class="text-sm text-gray-600 border border-gray-200 hover:bg-gray-50 px-4 py-1.5 rounded-lg whitespace-nowrap" title="فقط اسکن‌های ربات پاک شوند">پاک‌کردن اسکن‌های ربات</button>
                </form>
            @endif
            @if($realCount + $probeCount > 0)
                <form method="POST" action="{{ route('admin.seo.404.clear') }}" onsubmit="return confirm('کل لاگ خطاهای ۴۰۴ پاک شود؟')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-sm text-red-600 border border-red-200 hover:bg-red-50 px-4 py-1.5 rounded-lg whitespace-nowrap" title="پاک‌کردن همه">پاک‌کردن همه</button>
                </form>
            @endif
        </div>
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
                            @if(! ($hasFlag && $lg->is_probe))
                                <a href="{{ route('admin.seo.redirects', ['source' => $lg->path]) }}" class="text-xs text-blue-600 hover:underline whitespace-nowrap" title="ایجاد ریدایرکت">ایجاد ریدایرکت</a>
                            @endif
                            <form method="POST" action="{{ route('admin.seo.404.destroy', $lg) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-gray-400 hover:text-red-600 whitespace-nowrap" title="حذف">حذف</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-gray-400">
                    @if($tab === 'probe')اسکن رباتی ثبت نشده است.@else هیچ لینک شکسته‌ی واقعی‌ای ثبت نشده است.@endif
                </td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $logs->links() }}</div>
</div>
</div>
@endsection
