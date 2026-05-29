@extends('admin.layouts.app')

@section('title', 'داشبورد')
@section('page-title', 'داشبورد')

@push('styles')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
@endpush

@section('content')

{{-- ======= کارت‌های آمار ======= --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-6">

    {{-- کل پست‌ها --}}
    <div class="bg-white rounded-xl shadow-sm p-5 flex items-center gap-4 border border-gray-100">
        <div class="w-12 h-12 rounded-xl bg-blue-100 flex items-center justify-center flex-shrink-0">
            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
        </div>
        <div>
            <p class="text-2xl font-bold text-gray-800">{{ number_format($postCounts['total']) }}</p>
            <p class="text-sm text-gray-500 mt-0.5">کل پست‌ها</p>
            <p class="text-xs text-green-600 mt-1">{{ $postCounts['published'] }} منتشرشده</p>
        </div>
    </div>

    {{-- پست‌های منتشرشده --}}
    <div class="bg-white rounded-xl shadow-sm p-5 flex items-center gap-4 border border-gray-100">
        <div class="w-12 h-12 rounded-xl bg-green-100 flex items-center justify-center flex-shrink-0">
            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div>
            <p class="text-2xl font-bold text-gray-800">{{ number_format($postCounts['published']) }}</p>
            <p class="text-sm text-gray-500 mt-0.5">منتشرشده</p>
            <p class="text-xs text-yellow-600 mt-1">{{ $postCounts['draft'] }} پیش‌نویس</p>
        </div>
    </div>

    {{-- کامنت‌های pending --}}
    <div class="bg-white rounded-xl shadow-sm p-5 flex items-center gap-4 border border-gray-100">
        <div class="w-12 h-12 rounded-xl bg-yellow-100 flex items-center justify-center flex-shrink-0">
            <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
            </svg>
        </div>
        <div>
            <p class="text-2xl font-bold text-gray-800">{{ number_format($pendingComments) }}</p>
            <p class="text-sm text-gray-500 mt-0.5">کامنت pending</p>
            @if($pendingComments > 0)
                <a href="{{ route('admin.comments.index', ['status' => 'pending']) }}"
                   class="text-xs text-blue-600 hover:underline mt-1 block">بررسی کنید ←</a>
            @endif
        </div>
    </div>

    {{-- کاربران فعال --}}
    <div class="bg-white rounded-xl shadow-sm p-5 flex items-center gap-4 border border-gray-100">
        <div class="w-12 h-12 rounded-xl bg-purple-100 flex items-center justify-center flex-shrink-0">
            <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
        </div>
        <div>
            <p class="text-2xl font-bold text-gray-800">{{ number_format($activeUsers) }}</p>
            <p class="text-sm text-gray-500 mt-0.5">کاربران فعال</p>
            <p class="text-xs text-gray-400 mt-1">فضا: {{ $storageUsage['human'] }}</p>
        </div>
    </div>

</div>

{{-- ======= نمودار + پست‌های پربازدید ======= --}}
<div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-6">

    {{-- نمودار ۳۰ روز --}}
    <div class="xl:col-span-2 bg-white rounded-xl shadow-sm p-5 border border-gray-100">
        <h2 class="text-base font-semibold text-gray-800 mb-4">پست‌های ۳۰ روز اخیر</h2>
        <canvas id="postsChart" height="100"></canvas>
    </div>

    {{-- پست‌های پربازدید --}}
    <div class="bg-white rounded-xl shadow-sm p-5 border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-semibold text-gray-800">پربازدیدترین پست‌ها</h2>
            <a href="{{ route('admin.posts.index', ['sort_by' => 'view_count', 'sort_dir' => 'desc']) }}"
               class="text-xs text-blue-600 hover:underline">همه</a>
        </div>
        <div class="space-y-3">
            @forelse($popularPosts as $index => $post)
                <div class="flex items-start gap-3">
                    <span class="flex-shrink-0 w-6 h-6 rounded-full bg-gray-100 text-gray-500 text-xs flex items-center justify-center font-bold">
                        {{ $index + 1 }}
                    </span>
                    <div class="flex-1 min-w-0">
                        <a href="{{ route('admin.posts.edit', $post) }}"
                           class="text-sm font-medium text-gray-800 hover:text-blue-600 line-clamp-1">
                            {{ $post->title }}
                        </a>
                        <p class="text-xs text-gray-400 mt-0.5">
                            {{ number_format($post->view_count) }} بازدید
                            @if($post->category)
                                · {{ $post->category->name }}
                            @endif
                        </p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-400 text-center py-4">پستی یافت نشد</p>
            @endforelse
        </div>
    </div>

</div>

{{-- ======= کامنت‌های pending ======= --}}
<div class="bg-white rounded-xl shadow-sm border border-gray-100">
    <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
        <h2 class="text-base font-semibold text-gray-800">کامنت‌های در انتظار تأیید</h2>
        <a href="{{ route('admin.comments.index', ['status' => 'pending']) }}"
           class="text-xs text-blue-600 hover:underline">مشاهده همه</a>
    </div>

    @forelse($recentComments as $comment)
        <div class="flex items-start gap-4 px-5 py-4 border-b border-gray-50 last:border-0 hover:bg-gray-50 transition">
            <div class="flex-shrink-0 w-9 h-9 rounded-full bg-gray-200 flex items-center justify-center text-sm font-bold text-gray-600">
                {{ mb_substr($comment->author_name ?? $comment->user?->name ?? '؟', 0, 1) }}
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-sm font-medium text-gray-800">
                        {{ $comment->author_name ?? $comment->user?->name ?? 'مهمان' }}
                    </span>
                    @if($comment->post)
                        <span class="text-gray-400 text-xs">در</span>
                        <a href="{{ route('admin.posts.show', $comment->post) }}"
                           class="text-xs text-blue-600 hover:underline truncate max-w-[150px]">
                            {{ $comment->post->title }}
                        </a>
                    @endif
                    <span class="text-xs text-gray-400 mr-auto">
                        {{ $comment->created_at->diffForHumans() }}
                    </span>
                </div>
                <p class="text-sm text-gray-600 mt-1 line-clamp-1">{{ $comment->content }}</p>
            </div>
            <div class="flex items-center gap-2 flex-shrink-0">
                {{-- تأیید سریع --}}
                <form method="POST" action="{{ route('admin.comments.approve', $comment) }}">
                    @csrf
                    <button type="submit"
                            class="text-xs bg-green-100 text-green-700 hover:bg-green-200 px-3 py-1.5 rounded-lg transition font-medium">
                        تأیید
                    </button>
                </form>
                {{-- اسپم --}}
                <form method="POST" action="{{ route('admin.comments.spam', $comment) }}">
                    @csrf
                    <button type="submit"
                            class="text-xs bg-red-100 text-red-600 hover:bg-red-200 px-3 py-1.5 rounded-lg transition font-medium">
                        اسپم
                    </button>
                </form>
            </div>
        </div>
    @empty
        <div class="px-5 py-10 text-center text-sm text-gray-400">
            هیچ کامنت در انتظار تأییدی وجود ندارد 🎉
        </div>
    @endforelse
</div>

@endsection

@push('scripts')
<script>
const ctx = document.getElementById('postsChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: @json($postChart['labels']),
        datasets: [{
            label: 'پست‌های منتشرشده',
            data: @json($postChart['data']),
            borderColor: '#2563eb',
            backgroundColor: 'rgba(37,99,235,0.08)',
            borderWidth: 2,
            pointRadius: 3,
            pointBackgroundColor: '#2563eb',
            fill: true,
            tension: 0.4,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 } },
            x: { grid: { display: false } }
        }
    }
});
</script>
@endpush
