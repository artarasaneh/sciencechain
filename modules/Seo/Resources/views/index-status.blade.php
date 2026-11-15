{{--
    «سئو ‹ وضعیت ایندکس» (ماژول سئو — ۲۰۲۶-۱۱-۱۵).

    عمداً دکمه‌ی «ایندکس فوری» ندارد: Indexing API گوگل رسماً فقط JobPosting و BroadcastEvent را می‌پذیرد و برای
    نوشته/برگه API رسمیِ «درخواست ایندکس» وجود ندارد. به‌جایش هر ردیف پیوند مستقیم به ابزار بازرسی سرچ کنسول دارد
    (همان‌جا دکمه‌ی رسمی Request Indexing گوگل هست). فیلدها تک‌خطی‌اند (RULES.md ۲.۱).
--}}
@extends('admin.layouts.app')

@section('title', 'وضعیت ایندکس')
@section('page-title', 'وضعیت ایندکس')

@section('content')
@php
    $isInput = 'border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500';
    $fa = fn ($n) => \Modules\Seo\Support\SeoAnalyzer::fa($n);
    // ⚠️ کلاس‌ها باید «کامل و لفظی» اینجا باشند: Tailwind فایل‌های blade را متن‌کاوی می‌کند و
    // کلاسِ ساخته‌شده در زمان اجرا (مثل bg-{$color}-50) اصلاً تولید نمی‌شود.
    $isColors = [
        'indexed'                => ['num' => 'text-emerald-600', 'chip' => 'bg-emerald-50 text-emerald-700', 'note' => 'bg-emerald-50 border-emerald-100', 'on' => 'border-emerald-400 ring-1 ring-emerald-200'],
        'crawled_not_indexed'    => ['num' => 'text-amber-600',   'chip' => 'bg-amber-50 text-amber-700',     'note' => 'bg-amber-50 border-amber-100',     'on' => 'border-amber-400 ring-1 ring-amber-200'],
        'discovered_not_indexed' => ['num' => 'text-sky-600',     'chip' => 'bg-sky-50 text-sky-700',         'note' => 'bg-sky-50 border-sky-100',         'on' => 'border-sky-400 ring-1 ring-sky-200'],
        'duplicate'              => ['num' => 'text-violet-600',  'chip' => 'bg-violet-50 text-violet-700',   'note' => 'bg-violet-50 border-violet-100',   'on' => 'border-violet-400 ring-1 ring-violet-200'],
        'excluded'               => ['num' => 'text-gray-500',    'chip' => 'bg-gray-100 text-gray-600',      'note' => 'bg-gray-50 border-gray-100',       'on' => 'border-gray-400 ring-1 ring-gray-200'],
        'error'                  => ['num' => 'text-rose-600',    'chip' => 'bg-rose-50 text-rose-700',       'note' => 'bg-rose-50 border-rose-100',       'on' => 'border-rose-400 ring-1 ring-rose-200'],
        'unknown'                => ['num' => 'text-gray-500',    'chip' => 'bg-gray-100 text-gray-600',      'note' => 'bg-gray-50 border-gray-100',       'on' => 'border-gray-400 ring-1 ring-gray-200'],
    ];
@endphp
<div class="max-w-6xl space-y-4" x-data="indexStatus({{ $remaining }})">

    @if(! $configured)
        {{-- اتصال هنوز تنظیم نشده ⇒ راهنمای گام‌به‌گام --}}
        <div class="bg-blue-50 border border-blue-100 rounded-xl p-5 space-y-2 text-sm text-gray-700">
            <p class="font-medium text-blue-800">برای دیدن وضعیت ایندکس، یک «حساب سرویس» گوگل وصل کنید</p>
            <ol class="list-decimal mr-5 space-y-1 text-xs leading-6">
                <li>در <a href="https://console.cloud.google.com/apis/library/searchconsole.googleapis.com" target="_blank" rel="noopener" class="text-blue-600 hover:underline">Google Cloud Console</a> یک پروژه بسازید و «Google Search Console API» را فعال کنید.</li>
                <li>از بخش Service Accounts یک حساب سرویس بسازید و یک کلید <span class="font-mono">JSON</span> برایش دانلود کنید.</li>
                <li>فایل JSON را پایین آپلود کنید؛ ایمیل حساب سرویس اینجا نشان داده می‌شود.</li>
                <li>در <a href="https://search.google.com/search-console/users" target="_blank" rel="noopener" class="text-blue-600 hover:underline">سرچ کنسول ‹ تنظیمات ‹ کاربران و مجوزها</a> همان ایمیل را به‌عنوان کاربر اضافه کنید (در صورت خطای ۴۰۳، سطح «مالک»).</li>
            </ol>
        </div>
    @endif

    {{-- اتصال --}}
    <form method="POST" action="{{ route('admin.seo.index-status.connect') }}" enctype="multipart/form-data"
          class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3" x-data="{ open: {{ $configured ? 'false' : 'true' }} }">
        @csrf
        <div class="flex items-center gap-3">
            <span class="text-sm font-medium text-gray-700">اتصال به سرچ کنسول</span>
            @if($configured)
                <span class="text-xs px-2 py-0.5 rounded bg-emerald-50 text-emerald-700">متصل</span>
                <span class="text-xs text-gray-400 font-mono truncate max-w-[18rem]" dir="ltr" title="{{ \Modules\Seo\Support\GscClient::serviceAccountEmail() }}">{{ \Modules\Seo\Support\GscClient::serviceAccountEmail() }}</span>
            @else
                <span class="text-xs px-2 py-0.5 rounded bg-amber-50 text-amber-700">تنظیم نشده</span>
            @endif
            <button type="button" @click="open = ! open" class="mr-auto text-xs text-blue-600 hover:underline" title="تغییر تنظیمات اتصال" x-text="open ? 'بستن' : 'تغییر'">تغییر</button>
        </div>
        <div x-show="open" x-cloak class="space-y-3 pt-2 border-t border-gray-50">
            <div class="flex items-center gap-3">
                <label for="isSite" class="w-44 shrink-0 text-sm text-gray-600">شناسه‌ی property</label>
                <input id="isSite" name="site_url" dir="ltr" class="{{ $isInput }} flex-1" placeholder="sc-domain:example.com" value="{{ old('site_url', $siteUrl) }}" required>
            </div>
            <div class="flex items-center gap-3">
                <label for="isFile" class="w-44 shrink-0 text-sm text-gray-600">فایل JSON حساب سرویس</label>
                <input id="isFile" type="file" name="file" accept=".json,application/json" class="{{ $isInput }} flex-1">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg whitespace-nowrap" title="ذخیره‌ی اتصال">ذخیره</button>
            </div>
            @if($errors->any())<p class="text-sm text-red-600">{{ $errors->first() }}</p>@endif
            <p class="text-xs text-gray-400">شناسه را دقیقاً مثل سرچ کنسول بنویسید: دامنه‌ای ⇒ <span class="font-mono" dir="ltr">sc-domain:example.com</span>، پیشوند آدرس ⇒ <span class="font-mono" dir="ltr">https://example.com/</span>. فایل JSON رمزگذاری‌شده ذخیره می‌شود.</p>
        </div>
    </form>

    {{-- نوار ابزار اسکن --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3">
        <div class="flex items-center gap-3 flex-wrap">
            <span class="text-sm text-gray-600">{{ $fa($total) }} آدرس در فهرست</span>
            <span class="text-xs text-gray-400">بررسی‌نشده/قدیمی: <span x-text="faNum(remaining)">{{ $fa($remaining) }}</span></span>
            <span class="text-xs text-gray-400">سهمیه‌ی امروز: <span x-text="faNum(quotaLeft)">{{ $fa($quotaLeft) }}</span> از {{ $fa(\Modules\Seo\Support\GscClient::DAILY_QUOTA) }}</span>
            <div class="flex items-center gap-2 mr-auto">
                <form method="POST" action="{{ route('admin.seo.index-status.sync') }}">
                    @csrf
                    <button type="submit" class="border border-gray-200 hover:bg-gray-50 text-gray-600 text-sm font-medium px-4 py-2 rounded-lg whitespace-nowrap" title="فهرست آدرس‌ها را با محتوای فعلی سایت هم‌گام کن">به‌روزرسانی فهرست</button>
                </form>
                <a href="{{ route('admin.seo.index-status.export', request()->only('bucket')) }}" class="border border-gray-200 hover:bg-gray-50 text-gray-600 text-sm font-medium px-4 py-2 rounded-lg whitespace-nowrap" title="خروجی CSV از همین فیلتر">خروجی CSV</a>
                <button type="button" @click="running ? stop() : start()" :disabled="! {{ $configured ? 'true' : 'false' }}"
                        class="bg-blue-600 hover:bg-blue-700 disabled:bg-gray-300 text-white text-sm font-medium px-5 py-2 rounded-lg whitespace-nowrap"
                        :title="running ? 'توقف اسکن' : 'بررسی وضعیت همه‌ی آدرس‌ها از سرچ کنسول'"
                        x-text="running ? 'توقف' : 'شروع بررسی'">شروع بررسی</button>
            </div>
        </div>
        <div x-show="running || progress > 0" x-cloak class="space-y-1">
            <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                <div class="h-full bg-blue-600 transition-all" :style="'width:' + progress + '%'"></div>
            </div>
            <p class="text-xs text-gray-500" x-text="message"></p>
        </div>
    </div>

    {{-- کارت‌های دسته --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        @foreach(\Modules\Seo\Models\SeoIndexStatus::BUCKETS as $bKey => [$bLabel, $bColor, $bHelp])
            @continue($counts[$bKey] === 0 && $bKey !== 'indexed' && $bKey !== 'crawled_not_indexed')
            <a href="{{ route('admin.seo.index-status', $bucket === $bKey ? [] : ['bucket' => $bKey]) }}" title="{{ $bHelp }}"
               class="bg-white rounded-xl shadow-sm border p-4 block hover:shadow transition {{ $bucket === $bKey ? $isColors[$bKey]['on'] : 'border-gray-100' }}">
                <div class="text-2xl font-bold {{ $isColors[$bKey]['num'] }}">{{ $fa($counts[$bKey]) }}</div>
                <div class="text-xs text-gray-600 mt-1 truncate" title="{{ $bLabel }}">{{ $bLabel }}</div>
            </a>
        @endforeach
    </div>

    @if($bucket !== null)
        <div class="{{ $isColors[$bucket]['note'] }} border rounded-xl p-4 text-sm text-gray-700">
            <span class="font-medium">{{ \Modules\Seo\Models\SeoIndexStatus::BUCKETS[$bucket][0] }}:</span>
            {{ \Modules\Seo\Models\SeoIndexStatus::BUCKETS[$bucket][2] }}
        </div>
    @endif

    {{-- جدول --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <form method="GET" class="p-4 flex items-center gap-3 border-b border-gray-100">
            @if($bucket)<input type="hidden" name="bucket" value="{{ $bucket }}">@endif
            <label for="isQ" class="text-sm text-gray-600 shrink-0">جستجو</label>
            <input id="isQ" name="q" value="{{ $q }}" class="{{ $isInput }} w-64" dir="auto">
            <span class="text-xs text-gray-400 mr-auto">{{ $fa($rows->total()) }} ردیف</span>
        </form>
        <table class="w-full text-sm">
            <thead class="text-xs text-gray-500 bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right">آدرس</th>
                    <th class="px-4 py-3 text-right">وضعیت</th>
                    <th class="px-4 py-3 text-right">توضیح گوگل</th>
                    <th class="px-4 py-3 text-right">آخرین کراول</th>
                    <th class="px-4 py-3 w-24"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($rows as $row)
                    <tr>
                        <td class="px-4 py-2 font-mono text-xs max-w-[22rem] truncate" dir="ltr" title="{{ $row->url }}">
                            <a href="{{ $row->url }}" target="_blank" rel="noopener" class="hover:text-blue-600">{{ $row->url }}</a>
                        </td>
                        <td class="px-4 py-2 whitespace-nowrap">
                            <span class="text-xs px-2 py-0.5 rounded {{ $isColors[$row->bucket] ['chip'] ?? 'bg-gray-100 text-gray-600' }}">{{ $row->bucketLabel() }}</span>
                        </td>
                        <td class="px-4 py-2 text-xs text-gray-500 max-w-[16rem] truncate" title="{{ $row->error ?? $row->coverage_state }}">{{ $row->error ?? $row->coverage_state ?? '—' }}</td>
                        <td class="px-4 py-2 text-xs text-gray-500 whitespace-nowrap">{{ $row->last_crawl_at?->format('Y/m/d') ?? '—' }}</td>
                        <td class="px-4 py-2">
                            <div class="flex items-center gap-1">
                                @if($siteUrl !== '')
                                    <a href="{{ $row->inspectUrl($siteUrl) }}" target="_blank" rel="noopener" title="باز کردن در ابزار بازرسی سرچ کنسول (دکمه‌ی رسمی «درخواست ایندکس» همان‌جاست)"
                                       class="p-1.5 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg block">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>
                                @endif
                                <form method="POST" action="{{ route('admin.seo.index-status.recheck', $row) }}">
                                    @csrf
                                    <button type="submit" class="p-1.5 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg" title="بررسی دوباره‌ی همین آدرس">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-gray-400">
                        @if($total === 0)«به‌روزرسانی فهرست» را بزنید تا آدرس‌های سایت جمع شوند.@else ردیفی با این فیلتر نیست.@endif
                    </td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $rows->links() }}</div>
    </div>
</div>

<script>
    // اسکن تدریجی: هر درخواست ۱۰ آدرس. عمداً بدون صف/worker — روی هاست اشتراکی worker فعال نیست
    // و یک درخواست طولانی برای ۱۰۰۰ آدرس timeout می‌خورد.
    function indexStatus(initialRemaining) {
        return {
            running: false,
            remaining: initialRemaining,
            startRemaining: initialRemaining,
            quotaLeft: {{ $quotaLeft }},
            progress: 0,
            message: '',
            faNum(n) {
                return new Intl.NumberFormat('fa-IR').format(n);
            },
            start() {
                this.running = true;
                this.startRemaining = this.remaining || 1;
                this.message = 'در حال بررسی…';
                this.tick();
            },
            stop() {
                this.running = false;
                this.message = 'متوقف شد — دوباره «شروع بررسی» را بزنید تا ادامه دهد.';
            },
            async tick() {
                if (!this.running) return;
                try {
                    const res = await fetch('{{ route('admin.seo.index-status.scan') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                    });
                    const data = await res.json();
                    if (data.error) {
                        this.running = false;
                        this.message = data.error;
                        return;
                    }
                    this.remaining = data.remaining;
                    this.quotaLeft = data.quotaLeft;
                    this.progress = Math.round(100 * (1 - this.remaining / this.startRemaining));
                    this.message = 'بررسی‌شده تا الان: ' + this.faNum(this.startRemaining - this.remaining)
                        + ' از ' + this.faNum(this.startRemaining) + (data.errors ? ' — خطا در این دسته: ' + this.faNum(data.errors) : '');
                    if (data.done) {
                        this.running = false;
                        this.progress = 100;
                        this.message = 'بررسی تمام شد. صفحه را تازه کنید تا گزارش به‌روز شود.';
                        return;
                    }
                    setTimeout(() => this.tick(), 400);
                } catch (e) {
                    this.running = false;
                    this.message = 'ارتباط با سرور قطع شد: ' + e.message;
                }
            },
        };
    }
</script>
@endsection
