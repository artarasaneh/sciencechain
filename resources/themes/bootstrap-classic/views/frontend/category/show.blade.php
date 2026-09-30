@extends('frontend.layouts.app')

@section('title', $category->name . ' | ' . bs_site_title())

@section('page-content')
@include('frontend.partials._title_bar', ['bsTbTitle' => $category->name, 'bsTbCrumbs' => [['خانه', url('/')], ['وبلاگ', route('blog.index')], [$category->name, null]]])
<div class="container py-4">
    <nav aria-label="breadcrumb" class="mb-3 bs-tb-inline">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none">خانه</a></li>
            <li class="breadcrumb-item"><a href="{{ route('blog.index') }}" class="text-decoration-none">وبلاگ</a></li>
            <li class="breadcrumb-item active">{{ $category->name }}</li>
        </ol>
    </nav>

    <h1 class="h4 mb-2 bs-tb-inline">{{ $category->name }}</h1>
    @if($category->description)
        <p class="text-muted mb-4">{{ $category->description }}</p>
    @endif

    @if($posts->isEmpty())
        <div class="alert alert-light border text-center py-5">مطلبی در این دسته‌بندی یافت نشد.</div>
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
                        <div class="card-body">
                            <a href="{{ route('blog.show', $post->slug) }}" class="text-decoration-none text-dark">
                                <h2 class="h6">{{ $post->title }}</h2>
                            </a>
                            <div class="small text-muted mt-2">{{ $post->published_at?->format('Y/m/d') }}</div>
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
