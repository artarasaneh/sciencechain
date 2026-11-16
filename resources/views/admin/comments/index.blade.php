@extends('admin.layouts.app')

@section('title', 'دیدگاه‌ها')
@section('page-title', 'دیدگاه‌ها')

@section('content')

<div class="flex items-center justify-between mb-5">
    <div class="flex items-center gap-2">
        <p class="text-sm text-gray-500">مجموع {{ $comments->total() }} دیدگاه</p>
        @if($pendingCount > 0)
            <span class="bg-red-100 text-red-700 text-xs font-bold px-2 py-0.5 rounded-full">
                {{ $pendingCount }} در انتظار تأیید
            </span>
        @endif
    </div>
</div>

{{-- تب‌های وضعیت --}}
@php
    $statuses = [
        ''         => 'همه',
        'pending'  => 'در انتظار',
        'approved' => 'تأییدشده',
        'spam'     => 'اسپم',
    ];
@endphp

<div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-4">
    <div class="flex border-b border-gray-100 overflow-x-auto">
        @foreach($statuses as $value => $label)
            <a href="{{ request()->fullUrlWithQuery(['status' => $value, 'page' => 1]) }}"
               class="px-5 py-3.5 text-sm font-medium whitespace-nowrap border-b-2 transition
                      {{ request('status', '') === $value
                         ? 'border-blue-600 text-blue-600'
                         : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                {{ $label }}
                @if($value === 'pending' && $pendingCount > 0)
                    <span class="mr-1 bg-red-500 text-white text-xs px-1.5 py-0.5 rounded-full">{{ $pendingCount }}</span>
                @endif
            </a>
        @endforeach
    </div>

    {{-- فیلترها --}}
    <form method="GET" action="{{ route('admin.comments.index') }}" class="flex flex-wrap gap-3 p-4">
        @if(request('status'))
            <input type="hidden" name="status" value="{{ request('status') }}">
        @endif

        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="جستجو در محتوا، نام یا ایمیل..."
               class="flex-1 min-w-[180px] border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">

        <select name="type"
                class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">نوشته و برگه</option>
            <option value="posts" {{ request('type') === 'posts' ? 'selected' : '' }}>فقط نوشته‌ها</option>
            <option value="pages" {{ request('type') === 'pages' ? 'selected' : '' }}>فقط برگه‌ها</option>
        </select>

        <select name="post_id"
                class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">همه پست‌ها</option>
            @foreach($posts as $post)
                <option value="{{ $post->id }}" {{ request('post_id') == $post->id ? 'selected' : '' }}>
                    {{ mb_substr($post->title, 0, 50) }}
                </option>
            @endforeach
        </select>

        <button type="submit"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg transition">
            فیلتر
        </button>
        <a href="{{ route('admin.comments.index') }}"
           class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-4 py-2 rounded-lg transition">
            پاک کردن
        </a>
    </form>
</div>

{{-- عملیات گروهی (۲۰۲۶-۱۱-۱۶): بدون این، تأیید یک دسته‌ی بزرگ عملاً ممکن نبود —
     هر صفحه ۲۰ ردیف است و پنل فقط دکمه‌ی تک‌تک داشت. --}}
<form method="POST" action="{{ route('admin.comments.bulk') }}" id="cmBulkForm" class="hidden">
    @csrf
    @foreach(['status' => request('status'), 'post_id' => request('post_id'), 'type' => request('type'), 'search' => request('search')] as $k => $v)
        @if($v !== null && $v !== '')<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
    @endforeach
</form>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-3 mb-3 flex flex-wrap items-center gap-3">
        <label class="flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" id="cmCheckAll" class="rounded border-gray-300">
            انتخاب همه‌ی این صفحه
        </label>

        <select name="action" form="cmBulkForm" required
                class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">عملیات…</option>
            <option value="approve">تأیید</option>
            <option value="pending">بازگرداندن به «در انتظار»</option>
            <option value="spam">علامت‌گذاری اسپم</option>
            <option value="delete">حذف</option>
        </select>

        <label class="flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="all" value="1" id="cmAll" form="cmBulkForm" class="rounded border-gray-300">
            روی همه‌ی <strong>{{ number_format($comments->total()) }}</strong> نتیجه‌ی این فیلتر (نه فقط این صفحه)
        </label>

        <button type="submit" form="cmBulkForm"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg transition"
                onclick="return confirm('مطمئنی؟ این عملیات روی دیدگاه‌های انتخاب‌شده اجرا می‌شود.')">
            اجرا
        </button>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 divide-y divide-gray-50">
    @forelse($comments as $comment)
        <div class="flex items-start gap-4 px-5 py-4 hover:bg-gray-50 transition">

            <input type="checkbox" name="ids[]" value="{{ $comment->id }}" form="cmBulkForm"
                   class="cm-row-check mt-2 rounded border-gray-300">

            {{-- آواتار --}}
            <div class="flex-shrink-0 w-9 h-9 rounded-full bg-gray-200 flex items-center justify-center text-sm font-bold text-gray-600">
                {{ mb_substr($comment->author_name ?? $comment->user?->name ?? '؟', 0, 1) }}
            </div>

            {{-- محتوا --}}
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 flex-wrap mb-1">
                    <span class="text-sm font-medium text-gray-800">
                        {{ $comment->author_name ?? $comment->user?->name ?? 'مهمان' }}
                    </span>
                    @if($comment->author_email)
                        <span class="text-xs text-gray-400">{{ $comment->author_email }}</span>
                    @endif
                    @if($comment->post)
                        <span class="text-gray-300 text-xs">در نوشته</span>
                        <a href="{{ route('admin.posts.show', $comment->post) }}"
                           class="text-xs text-blue-600 hover:underline truncate max-w-[200px]">
                            {{ $comment->post->title }}
                        </a>
                    @elseif($comment->page)
                        <span class="text-gray-300 text-xs">در برگه</span>
                        <a href="{{ route('admin.pages.edit', $comment->page) }}"
                           class="text-xs text-blue-600 hover:underline truncate max-w-[200px]">
                            {{ $comment->page->title }}
                        </a>
                    @endif
                    <span class="mr-auto text-xs text-gray-400">{{ $comment->created_at->diffForHumans() }}</span>
                </div>
                <p class="text-sm text-gray-600 line-clamp-2">{{ $comment->content }}</p>
                @if($comment->parent_id)
                    <p class="text-xs text-gray-400 mt-0.5">← پاسخ به دیدگاه دیگری</p>
                @endif
            </div>

            {{-- وضعیت + عملیات --}}
            <div class="flex-shrink-0 flex flex-col items-end gap-2">
                @php
                    $badge = match($comment->status) {
                        'approved' => 'bg-green-100 text-green-700',
                        'pending'  => 'bg-yellow-100 text-yellow-700',
                        'spam'     => 'bg-red-100 text-red-600',
                        default    => 'bg-gray-100 text-gray-600',
                    };
                    $label = match($comment->status) {
                        'approved' => 'تأییدشده',
                        'pending'  => 'در انتظار',
                        'spam'     => 'اسپم',
                        default    => $comment->status,
                    };
                @endphp
                <span class="text-xs font-medium px-2 py-0.5 rounded-full {{ $badge }}">{{ $label }}</span>

                <div class="flex items-center gap-1">
                    @if($comment->status !== 'approved')
                        <form method="POST" action="{{ route('admin.comments.approve', $comment) }}">
                            @csrf
                            <button type="submit"
                                    class="text-xs bg-green-100 text-green-700 hover:bg-green-200 px-2.5 py-1 rounded-lg transition font-medium">
                                تأیید
                            </button>
                        </form>
                    @endif
                    @if($comment->status !== 'spam')
                        <form method="POST" action="{{ route('admin.comments.spam', $comment) }}">
                            @csrf
                            <button type="submit"
                                    class="text-xs bg-red-100 text-red-600 hover:bg-red-200 px-2.5 py-1 rounded-lg transition font-medium">
                                اسپم
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('admin.comments.show', $comment) }}"
                       class="p-1.5 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition"
                       title="جزئیات">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                    </a>
                    <form method="POST" action="{{ route('admin.comments.destroy', $comment) }}"
                          onsubmit="return confirm('این دیدگاه حذف شود؟')">
                        @csrf @method('DELETE')
                        <button type="submit"
                                class="p-1.5 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition"
                                title="حذف">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="px-5 py-12 text-center text-sm text-gray-400">
            <svg class="w-12 h-12 mx-auto mb-3 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
            </svg>
            دیدگاهی یافت نشد
        </div>
    @endforelse
</div>

@if($comments->hasPages())
    <div class="mt-4">
        {{ $comments->links() }}
    </div>
@endif

<script>
    // تیک «انتخاب همه‌ی این صفحه» + وقتی «همه‌ی نتایج فیلتر» فعال است، تیک‌های
    // تکی بی‌معنا می‌شوند (سمت سرور هم نادیده گرفته می‌شوند) پس غیرفعال می‌شوند.
    (function () {
        var all  = document.getElementById('cmAll');
        var head = document.getElementById('cmCheckAll');
        var rows = function () { return document.querySelectorAll('.cm-row-check'); };

        if (head) {
            head.addEventListener('change', function () {
                rows().forEach(function (c) { c.checked = head.checked; });
            });
        }
        if (all) {
            all.addEventListener('change', function () {
                rows().forEach(function (c) { c.disabled = all.checked; });
                if (head) head.disabled = all.checked;
            });
        }
    })();
</script>

@endsection
