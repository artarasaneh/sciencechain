@extends('frontend.layouts.app')

@section('title', 'وبلاگ | ' . site_name())

@section('page-content')
<div class="container py-4">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none">خانه</a></li>
            <li class="breadcrumb-item active">وبلاگ</li>
        </ol>
    </nav>

    <h1 class="h4 mb-4">وبلاگ</h1>

    @if($posts->isEmpty())
        <div class="alert alert-light border text-center py-5">مطلبی یافت نشد.</div>
    @else
        <div class="row g-4">
            @foreach($posts as $post)
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm">
                        @if($post->featured_image)
                            <a href="{{ route('blog.show', $post->slug) }}">
                                <img src="{{ asset('storage/' . $post->featured_image) }}" class="card-img-top" alt="{{ $post->title }}" style="aspect-ratio:16/9;object-fit:cover;">
                            </a>
                        @endif
                        <div class="card-body d-flex flex-column">
                            @if($post->category)
                                <a href="{{ route('category.show', $post->category->slug) }}" class="badge bg-primary-subtle text-primary text-decoration-none mb-2 align-self-start">{{ $post->category->name }}</a>
                            @endif
                            <a href="{{ route('blog.show', $post->slug) }}" class="text-decoration-none text-dark">
                                <h2 class="h6">{{ $post->title }}</h2>
                            </a>
                            @if($post->excerpt)
                                <p class="small text-muted flex-grow-1">{{ \Illuminate\Support\Str::limit($post->excerpt, 100) }}</p>
                            @endif
                            <div class="small text-muted mt-2">
                                <i class="fa-regular fa-user me-1"></i>{{ $post->user->display_name ?? $post->user->name ?? '' }}
                                <span class="mx-1">·</span>
                                <i class="fa-regular fa-calendar me-1"></i>{{ $post->published_at?->format('Y/m/d') }}
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $posts->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
