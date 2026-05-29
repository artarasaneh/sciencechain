@extends('admin.layouts.app')

@section('title', 'جزئیات دیدگاه')
@section('page-title', 'جزئیات دیدگاه')

@section('content')

<div class="flex items-center justify-between mb-5">
    <div class="flex items-center gap-2 text-sm text-gray-500">
        <a href="{{ route('admin.comments.index') }}" class="hover:text-blue-600">دیدگاه‌ها</a>
        <span>/</span>
        <span class="text-gray-700">#{{ $comment->id }}</span>
    </div>
    <div class="flex items-center gap-2">
        @if($comment->status !== 'approved')
            <form method="POST" action="{{ route('admin.comments.approve', $comment) }}">
                @csrf
                <button type="submit"
                        class="bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                    تأیید دیدگاه
                </button>
            </form>
        @endif
        @if($comment->status !== 'spam')
            <form method="POST" action="{{ route('admin.comments.spam', $comment) }}">
                @csrf
                <button type="submit"
                        class="bg-orange-500 hover:bg-orange-600 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                    علامت اسپم
                </button>
            </form>
        @endif
        <a href="{{ route('admin.comments.edit', $comment) }}"
           class="border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium px-4 py-2 rounded-lg transition">
            ویرایش
        </a>
        <form method="POST" action="{{ route('admin.comments.destroy', $comment) }}"
              onsubmit="return confirm('این دیدگاه حذف شود؟')">
            @csrf @method('DELETE')
            <button type="submit"
                    class="border border-red-200 hover:bg-red-50 text-red-600 text-sm font-medium px-4 py-2 rounded-lg transition">
                حذف
            </button>
        </form>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">

    {{-- دیدگاه اصلی --}}
    <div class="xl:col-span-2 space-y-4">

        {{-- اطلاعات نویسنده --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-full bg-gray-200 flex items-center justify-center text-lg font-bold text-gray-600 flex-shrink-0">
                    {{ mb_substr($comment->author_name ?? $comment->user?->name ?? '؟', 0, 1) }}
                </div>
                <div class="flex-1">
                    <div class="flex items-center gap-3 flex-wrap">
                        <h2 class="font-semibold text-gray-800">
                            {{ $comment->author_name ?? $comment->user?->name ?? 'مهمان' }}
                        </h2>
                        @php
                            $badge = match($comment->status) {
                                'approved' => ['bg-green-100 text-green-700', 'تأییدشده'],
                                'pending'  => ['bg-yellow-100 text-yellow-700', 'در انتظار'],
                                'spam'     => ['bg-red-100 text-red-600', 'اسپم'],
                                default    => ['bg-gray-100 text-gray-600', $comment->status],
                            };
                        @endphp
                        <span class="text-xs font-medium px-2 py-0.5 rounded-full {{ $badge[0] }}">
                            {{ $badge[1] }}
                        </span>
                        @if($comment->parent_id)
                            <span class="text-xs bg-blue-50 text-blue-600 px-2 py-0.5 rounded-full">پاسخ</span>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-3 mt-1 text-sm text-gray-500">
                        @if($comment->author_email)
                            <span>{{ $comment->author_email }}</span>
                        @endif
                        @if($comment->ip_address)
                            <span class="font-mono text-xs">IP: {{ $comment->ip_address }}</span>
                        @endif
                        <span>{{ $comment->created_at->format('Y/m/d H:i') }}</span>
                        <span>{{ $comment->created_at->diffForHumans() }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- محتوای دیدگاه --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">متن دیدگاه</h3>
            <p class="text-gray-700 leading-relaxed whitespace-pre-wrap">{{ $comment->content }}</p>
        </div>

        {{-- دیدگاه والد (در صورت پاسخ بودن) --}}
        @if($comment->parent)
            <div class="bg-blue-50 rounded-xl border border-blue-100 p-5">
                <h3 class="text-sm font-semibold text-blue-800 mb-3">در پاسخ به:</h3>
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-full bg-blue-200 flex items-center justify-center text-sm font-bold text-blue-700 flex-shrink-0">
                        {{ mb_substr($comment->parent->author_name ?? $comment->parent->user?->name ?? '؟', 0, 1) }}
                    </div>
                    <div>
                        <p class="text-sm font-medium text-blue-800">
                            {{ $comment->parent->author_name ?? $comment->parent->user?->name ?? 'مهمان' }}
                        </p>
                        <p class="text-sm text-blue-700 mt-1 line-clamp-3">{{ $comment->parent->content }}</p>
                    </div>
                </div>
            </div>
        @endif

        {{-- پاسخ‌ها --}}
        @if($comment->replies->isNotEmpty())
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-4">
                    پاسخ‌ها ({{ $comment->replies->count() }})
                </h3>
                <div class="space-y-4">
                    @foreach($comment->replies as $reply)
                        <div class="flex items-start gap-3 p-3 bg-gray-50 rounded-lg">
                            <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center text-sm font-bold text-gray-600 flex-shrink-0">
                                {{ mb_substr($reply->author_name ?? $reply->user?->name ?? '؟', 0, 1) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="text-sm font-medium text-gray-800">
                                        {{ $reply->author_name ?? $reply->user?->name ?? 'مهمان' }}
                                    </span>
                                    @php
                                        $rb = match($reply->status) {
                                            'approved' => 'bg-green-100 text-green-700',
                                            'pending'  => 'bg-yellow-100 text-yellow-700',
                                            'spam'     => 'bg-red-100 text-red-600',
                                            default    => 'bg-gray-100 text-gray-600',
                                        };
                                    @endphp
                                    <span class="text-xs px-1.5 py-0.5 rounded-full {{ $rb }}">
                                        {{ match($reply->status) { 'approved' => 'تأییدشده', 'pending' => 'در انتظار', 'spam' => 'اسپم', default => $reply->status } }}
                                    </span>
                                    <span class="text-xs text-gray-400 mr-auto">{{ $reply->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-sm text-gray-600">{{ $reply->content }}</p>
                            </div>
                            <a href="{{ route('admin.comments.show', $reply) }}"
                               class="text-xs text-blue-600 hover:underline flex-shrink-0">مشاهده</a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

    </div>

    {{-- سایدبار: اطلاعات پست --}}
    <div class="space-y-4">
        @if($comment->post)
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">پست مرتبط</h3>
                <a href="{{ route('admin.posts.edit', $comment->post) }}"
                   class="text-sm font-medium text-blue-600 hover:underline block leading-snug">
                    {{ $comment->post->title }}
                </a>
                <p class="text-xs text-gray-400 mt-1 font-mono">/{{ $comment->post->slug }}</p>
            </div>
        @endif

        @if($comment->user)
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">کاربر ثبت‌نام‌شده</h3>
                <div class="flex items-center gap-3">
                    <img src="{{ $comment->user->avatar_url }}" alt="{{ $comment->user->name }}"
                         class="w-9 h-9 rounded-full object-cover flex-shrink-0">
                    <div class="min-w-0">
                        <a href="{{ route('admin.users.show', $comment->user) }}"
                           class="text-sm font-medium text-gray-800 hover:text-blue-600 block truncate">
                            {{ $comment->user->name }}
                        </a>
                        <p class="text-xs text-gray-400 truncate">{{ $comment->user->email }}</p>
                    </div>
                </div>
            </div>
        @endif

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-2">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">عملیات</h3>
            @if($comment->status !== 'approved')
                <form method="POST" action="{{ route('admin.comments.approve', $comment) }}">
                    @csrf
                    <button type="submit"
                            class="w-full bg-green-600 hover:bg-green-700 text-white text-sm py-2 rounded-lg transition">
                        تأیید دیدگاه
                    </button>
                </form>
            @endif
            @if($comment->status !== 'spam')
                <form method="POST" action="{{ route('admin.comments.spam', $comment) }}">
                    @csrf
                    <button type="submit"
                            class="w-full border border-orange-300 hover:bg-orange-50 text-orange-600 text-sm py-2 rounded-lg transition">
                        علامت اسپم
                    </button>
                </form>
            @endif
            <a href="{{ route('admin.comments.edit', $comment) }}"
               class="block w-full text-center border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm py-2 rounded-lg transition">
                ویرایش محتوا
            </a>
            <form method="POST" action="{{ route('admin.comments.destroy', $comment) }}"
                  onsubmit="return confirm('این دیدگاه حذف شود؟')">
                @csrf @method('DELETE')
                <button type="submit"
                        class="w-full text-red-500 hover:bg-red-50 text-sm py-2 rounded-lg transition">
                    حذف دیدگاه
                </button>
            </form>
        </div>
    </div>

</div>

@endsection
