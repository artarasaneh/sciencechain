@extends('frontend.layouts.app')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-10">
    <div class="flex flex-col lg:flex-row gap-10">

        {{-- =================== ARTICLE =================== --}}
        <article class="flex-1 min-w-0">

            {{-- breadcrumb --}}
            <nav class="text-xs text-gray-400 mb-5 flex items-center gap-1.5 flex-wrap">
                <a href="{{ route('home') }}" class="hover:text-blue-600">خانه</a>
                <span>/</span>
                <a href="{{ route('blog.index') }}" class="hover:text-blue-600">وبلاگ</a>
                @if($post->category)
                    <span>/</span>
                    <a href="{{ route('category.show', $post->category->slug) }}"
                       class="hover:text-blue-600">{{ $post->category->name }}</a>
                @endif
                <span>/</span>
                <span class="text-gray-600 truncate max-w-xs">{{ $post->title }}</span>
            </nav>

            {{-- Header --}}
            <header class="mb-7">
                <h1 class="text-2xl md:text-3xl font-bold text-gray-900 leading-relaxed mb-4">
                    {{ $post->title }}
                </h1>
                <div class="flex items-center gap-4 flex-wrap text-sm text-gray-500 pb-5 border-b border-gray-100">
                    <div class="flex items-center gap-2">
                        <img src="{{ $post->user?->avatar_url }}" alt=""
                             class="w-8 h-8 rounded-full object-cover">
                        <span class="font-medium text-gray-700">{{ $post->user?->display_name ?? $post->user?->name }}</span>
                    </div>
                    <span>{{ $post->published_at?->format('Y/m/d') }}</span>
                    <span>{{ $post->reading_time }}</span>
                    <span class="flex items-center gap-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        {{ number_format($post->view_count) }}
                    </span>
                </div>
            </header>

            {{-- تصویر شاخص --}}
            @if($post->featured_image)
                <img src="{{ Storage::url($post->featured_image) }}" alt="{{ $post->title }}"
                     class="w-full rounded-2xl mb-8 max-h-96 object-cover shadow-sm">
            @endif

            {{-- محتوا --}}
            <div class="prose max-w-none text-gray-800">
                {!! $post->content !!}
            </div>

            {{-- تگ‌ها --}}
            @if($post->tags->isNotEmpty())
                <div class="mt-8 pt-6 border-t border-gray-100">
                    <div class="flex flex-wrap gap-2 items-center">
                        <span class="text-xs text-gray-400 font-medium">برچسب‌ها:</span>
                        @foreach($post->tags as $tag)
                            <a href="{{ route('tag.show', $tag->slug) }}"
                               class="text-xs px-3 py-1 rounded-full border border-gray-200 text-gray-600 hover:bg-blue-50 hover:border-blue-200 hover:text-blue-600 transition"
                               @if($tag->color) style="border-color:{{ $tag->color }};color:{{ $tag->color }}" @endif>
                                #{{ $tag->name }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- نویسنده --}}
            <div class="mt-8 bg-gray-50 rounded-2xl p-5 flex items-start gap-4 border border-gray-100">
                <img src="{{ $post->user?->avatar_url }}" alt=""
                     class="w-14 h-14 rounded-full object-cover flex-shrink-0">
                <div>
                    <p class="font-bold text-gray-800">{{ $post->user?->display_name ?? $post->user?->name }}</p>
                    @if($post->user?->bio)
                        <p class="text-sm text-gray-500 mt-1 leading-relaxed">{{ $post->user->bio }}</p>
                    @endif
                </div>
            </div>

            {{-- پست‌های مرتبط --}}
            @if($relatedPosts->isNotEmpty())
                <section class="mt-10">
                    <h2 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                        <span class="w-1 h-5 bg-blue-600 rounded-full inline-block"></span>
                        مطالب مرتبط
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach($relatedPosts as $related)
                            <a href="{{ route('blog.show', $related->slug) }}"
                               class="group flex gap-3 bg-white rounded-xl border border-gray-100 p-3 hover:shadow-sm transition">
                                @if($related->featured_image)
                                    <img src="{{ Storage::url($related->featured_image) }}" alt=""
                                         class="w-16 h-16 rounded-lg object-cover flex-shrink-0 group-hover:scale-105 transition duration-300">
                                @endif
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-800 line-clamp-2 group-hover:text-blue-600 transition">
                                        {{ $related->title }}
                                    </p>
                                    <p class="text-xs text-gray-400 mt-1">{{ $related->published_at?->diffForHumans() }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- =================== کامنت‌ها =================== --}}
            <section id="comments" class="mt-12">
                <h2 class="text-lg font-bold text-gray-800 mb-6 flex items-center gap-2">
                    <span class="w-1 h-5 bg-green-500 rounded-full inline-block"></span>
                    دیدگاه‌ها
                    <span class="text-sm font-normal text-gray-400">({{ $post->comments->count() }})</span>
                </h2>

                @if(session('success'))
                    <div class="bg-green-50 border border-green-200 text-green-800 rounded-xl px-4 py-3 text-sm mb-5 flex items-center gap-2">
                        <svg class="w-4 h-4 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        {{ session('success') }}
                    </div>
                @endif

                {{-- فرم ارسال دیدگاه --}}
                @auth
                    @if($post->is_commentable)
                        <div class="bg-white rounded-2xl border border-gray-100 p-5 mb-8 shadow-sm">
                            <div class="flex items-center gap-3 mb-4">
                                <img src="{{ auth()->user()->avatar_url }}" alt=""
                                     class="w-9 h-9 rounded-full object-cover">
                                <span class="text-sm font-medium text-gray-700">
                                    {{ auth()->user()->display_name ?? auth()->user()->name }}
                                </span>
                            </div>
                            <form method="POST" action="{{ route('comments.store') }}" id="commentForm">
                                @csrf
                                <input type="hidden" name="post_id" value="{{ $post->id }}">
                                <input type="hidden" name="parent_id" id="parentId" value="">
                                <div id="replyNotice"
                                     class="hidden text-xs text-blue-600 bg-blue-50 rounded-lg px-3 py-2 mb-3 flex items-center justify-between">
                                    <span id="replyNoticeText"></span>
                                    <button type="button" id="cancelReply" class="text-gray-400 hover:text-gray-600">✕</button>
                                </div>
                                <textarea name="content" rows="4" required
                                          placeholder="دیدگاه خود را بنویسید..."
                                          class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none @error('content') border-red-400 @enderror">{{ old('content') }}</textarea>
                                @error('content')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                                <div class="flex justify-end mt-3">
                                    <button type="submit"
                                            class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-6 py-2.5 rounded-xl transition">
                                        ارسال دیدگاه
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif
                @else
                    <div class="bg-blue-50 border border-blue-200 rounded-xl px-5 py-4 text-sm text-blue-700 mb-8 text-center">
                        برای ارسال دیدگاه
                        <a href="{{ route('login') }}" class="font-bold underline hover:text-blue-900">وارد شوید</a>.
                    </div>
                @endauth

                {{-- لیست دیدگاه‌ها --}}
                <div class="space-y-4">
                    @forelse($post->comments as $comment)
                        <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
                            <div class="flex items-start gap-3">
                                <img src="{{ $comment->user?->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($comment->author_name ?? '؟') . '&size=40&background=e5e7eb&color=6b7280' }}"
                                     alt="" class="w-9 h-9 rounded-full object-cover flex-shrink-0">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2 flex-wrap">
                                        <span class="text-sm font-semibold text-gray-800">{{ $comment->author_name }}</span>
                                        <span class="text-xs text-gray-400">{{ $comment->created_at->diffForHumans() }}</span>
                                    </div>
                                    <p class="text-sm text-gray-700 mt-2 leading-relaxed">{{ $comment->content }}</p>
                                    @auth
                                        @if($post->is_commentable)
                                            <button type="button"
                                                    onclick="setReply({{ $comment->id }}, '{{ addslashes($comment->author_name) }}')"
                                                    class="text-xs text-blue-500 hover:text-blue-700 mt-2 transition">
                                                پاسخ
                                            </button>
                                        @endif
                                    @endauth
                                </div>
                            </div>

                            {{-- پاسخ‌ها --}}
                            @if($comment->replies->isNotEmpty())
                                <div class="mr-10 mt-4 space-y-3 border-r-2 border-blue-50 pr-4">
                                    @foreach($comment->replies as $reply)
                                        <div class="flex items-start gap-3">
                                            <img src="{{ $reply->user?->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($reply->author_name ?? '؟') . '&size=32&background=dbeafe&color=2563eb' }}"
                                                 alt="" class="w-7 h-7 rounded-full object-cover flex-shrink-0">
                                            <div class="flex-1">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-sm font-semibold text-gray-700">{{ $reply->author_name }}</span>
                                                    <span class="text-xs text-gray-400">{{ $reply->created_at->diffForHumans() }}</span>
                                                </div>
                                                <p class="text-sm text-gray-600 mt-1 leading-relaxed">{{ $reply->content }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-10 text-gray-400 text-sm">
                            هنوز دیدگاهی ثبت نشده. اولین نفر باشید! 💬
                        </div>
                    @endforelse
                </div>
            </section>

        </article>

        {{-- =================== SIDEBAR =================== --}}
        <aside class="w-full lg:w-64 flex-shrink-0 space-y-5">

            {{-- اطلاعات نویسنده --}}
            <div class="bg-white rounded-xl border border-gray-100 p-4 shadow-sm text-center">
                <img src="{{ $post->user?->avatar_url }}" alt=""
                     class="w-16 h-16 rounded-full object-cover mx-auto mb-3">
                <p class="font-bold text-gray-800 text-sm">{{ $post->user?->display_name ?? $post->user?->name }}</p>
                @if($post->user?->bio)
                    <p class="text-xs text-gray-500 mt-1.5 leading-relaxed line-clamp-3">{{ $post->user->bio }}</p>
                @endif
                <a href="{{ route('blog.index', ['author_id' => $post->user?->id]) }}"
                   class="mt-3 inline-block text-xs text-blue-600 hover:underline">
                    سایر مطالب نویسنده ←
                </a>
            </div>

            {{-- دسته‌بندی‌ها --}}
            @php($categories = \App\Models\Category::active()->withCount('posts')->orderBy('order_column')->limit(8)->get())
            @if($categories->isNotEmpty())
                <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                    <h3 class="px-4 py-3 text-sm font-semibold text-gray-800 border-b border-gray-100">دسته‌بندی‌ها</h3>
                    <div class="divide-y divide-gray-50">
                        @foreach($categories as $cat)
                            <a href="{{ route('category.show', $cat->slug) }}"
                               class="flex items-center justify-between px-4 py-2.5 text-xs hover:bg-gray-50 transition group">
                                <span class="text-gray-700 group-hover:text-blue-600 transition">{{ $cat->name }}</span>
                                <span class="text-gray-400 bg-gray-100 px-2 py-0.5 rounded-full">{{ $cat->posts_count }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- تگ‌ها --}}
            @if($post->tags->isNotEmpty())
                <div class="bg-white rounded-xl border border-gray-100 p-4 shadow-sm">
                    <h3 class="text-sm font-semibold text-gray-800 mb-3">برچسب‌های این مطلب</h3>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($post->tags as $tag)
                            <a href="{{ route('tag.show', $tag->slug) }}"
                               class="text-xs px-2.5 py-1 rounded-full border border-gray-200 text-gray-600 hover:bg-blue-50 hover:border-blue-300 hover:text-blue-600 transition"
                               @if($tag->color) style="border-color:{{ $tag->color }};color:{{ $tag->color }}" @endif>
                                #{{ $tag->name }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

        </aside>
    </div>
</div>

@push('scripts')
<script>
function setReply(id, name) {
    document.getElementById('parentId').value = id;
    document.getElementById('replyNoticeText').textContent = 'پاسخ به: ' + name;
    document.getElementById('replyNotice').classList.remove('hidden');
    document.getElementById('replyNotice').classList.add('flex');
    document.querySelector('textarea[name=content]').focus();
    document.getElementById('commentForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
}

document.getElementById('cancelReply')?.addEventListener('click', function () {
    document.getElementById('parentId').value = '';
    document.getElementById('replyNotice').classList.add('hidden');
    document.getElementById('replyNotice').classList.remove('flex');
});
</script>
@endpush

@endsection
