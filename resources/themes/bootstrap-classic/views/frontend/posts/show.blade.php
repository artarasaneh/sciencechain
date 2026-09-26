@extends('frontend.layouts.app')

@section('title', ($post->meta_title ?: $post->title) . ' | ' . site_name())

@section('page-content')
<div class="container py-4" style="max-width:900px;">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none">خانه</a></li>
            <li class="breadcrumb-item"><a href="{{ route('blog.index') }}" class="text-decoration-none">وبلاگ</a></li>
            @if($post->category)
                <li class="breadcrumb-item"><a href="{{ route('category.show', $post->category->slug) }}" class="text-decoration-none">{{ $post->category->name }}</a></li>
            @endif
            <li class="breadcrumb-item active">{{ $post->title }}</li>
        </ol>
    </nav>

    <article>
        <h1 class="h3 mb-3">{{ $post->title }}</h1>

        <div class="d-flex align-items-center gap-3 small text-muted mb-4 flex-wrap">
            <span><i class="fa-regular fa-user me-1"></i>{{ $post->user->display_name ?? $post->user->name ?? '' }}</span>
            <span><i class="fa-regular fa-calendar me-1"></i>{{ $post->published_at?->format('Y/m/d') }}</span>
            <span><i class="fa-regular fa-eye me-1"></i>{{ number_format($post->view_count) }} بازدید</span>
            @if($post->category)
                <a href="{{ route('category.show', $post->category->slug) }}" class="badge bg-primary-subtle text-primary text-decoration-none">{{ $post->category->name }}</a>
            @endif
        </div>

        @if($post->featured_image)
            <img src="{{ asset('storage/' . $post->featured_image) }}" class="img-fluid rounded mb-4 w-100" alt="{{ $post->title }}" style="aspect-ratio:16/8;object-fit:cover;">
        @endif

        <div class="fs-6 lh-lg">{!! $post->content !!}</div>

        @if($post->tags->isNotEmpty())
            <div class="d-flex flex-wrap gap-2 mt-4">
                @foreach($post->tags as $tag)
                    <a href="{{ route('tag.show', $tag->slug) }}" class="badge text-decoration-none" style="background:{{ $tag->color ?? '#6c757d' }};">#{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif
    </article>

    {{-- ═══ مطالب مرتبط ═══ --}}
    @if($relatedPosts->isNotEmpty())
        <div class="mt-5">
            <h2 class="h5 border-bottom pb-2 mb-4">مطالب مرتبط</h2>
            <div class="row g-4">
                @foreach($relatedPosts as $related)
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm">
                            @if($related->featured_image)
                                <a href="{{ route('blog.show', $related->slug) }}">
                                    <img src="{{ asset('storage/' . $related->featured_image) }}" class="card-img-top" alt="{{ $related->title }}" style="aspect-ratio:16/9;object-fit:cover;">
                                </a>
                            @endif
                            <div class="card-body">
                                <a href="{{ route('blog.show', $related->slug) }}" class="text-decoration-none text-dark">
                                    <h3 class="h6 mb-0">{{ $related->title }}</h3>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ═══ دیدگاه‌ها ═══ --}}
    <div class="mt-5">
        <h2 class="h5 border-bottom pb-2 mb-4">دیدگاه‌ها ({{ $post->comments->count() }})</h2>

        @forelse($post->comments as $comment)
            <div class="d-flex gap-3 mb-4">
                <img src="{{ $comment->user->avatar_url ?? '' }}" alt="" width="44" height="44" class="rounded-circle" style="object-fit:cover;" onerror="this.style.display='none'">
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <strong>{{ $comment->user->display_name ?? $comment->user->name ?? $comment->author_name }}</strong>
                        <span class="small text-muted">{{ $comment->created_at->format('Y/m/d H:i') }}</span>
                    </div>
                    <p class="mb-0">{{ $comment->content }}</p>

                    @foreach($comment->replies as $reply)
                        <div class="d-flex gap-3 mt-3 ms-4 border-start ps-3">
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <strong class="small">{{ $reply->user->display_name ?? $reply->user->name ?? $reply->author_name }}</strong>
                                    <span class="small text-muted">{{ $reply->created_at->format('Y/m/d H:i') }}</span>
                                </div>
                                <p class="mb-0 small">{{ $reply->content }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <p class="text-muted">هنوز دیدگاهی ثبت نشده — اولین نفر باشید.</p>
        @endforelse

        @if($post->is_commentable)
            @auth
                <form action="{{ route('comments.store') }}" method="POST" class="mt-4">
                    @csrf
                    <input type="hidden" name="post_id" value="{{ $post->id }}">
                    <div class="mb-3">
                        <label class="form-label small">دیدگاه شما</label>
                        <textarea name="content" class="form-control @error('content') is-invalid @enderror" rows="4" required minlength="5"></textarea>
                        @error('content')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-primary">ارسال دیدگاه</button>
                </form>
            @else
                <div class="alert alert-light border small">
                    برای ارسال دیدگاه، ابتدا <a href="{{ route('login') }}">وارد حساب کاربری</a> شوید.
                </div>
            @endauth
        @endif
    </div>
</div>
@endsection
