@extends('frontend.layouts.app')

@section('title', 'برچسب: ' . $tag->name . ' | ' . bs_site_title())

@section('page-content')
@include('frontend.partials._title_bar', ['bsTbTitle' => '#' . $tag->name, 'bsTbCrumbs' => [['خانه', url('/')], ['وبلاگ', route('blog.index')], ['برچسب: ' . $tag->name, null]]])
<div class="container py-4">
    <nav aria-label="breadcrumb" class="mb-3 bs-tb-inline">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none">خانه</a></li>
            <li class="breadcrumb-item"><a href="{{ route('blog.index') }}" class="text-decoration-none">وبلاگ</a></li>
            <li class="breadcrumb-item active">برچسب: {{ $tag->name }}</li>
        </ol>
    </nav>

    <h1 class="h4 mb-4 bs-tb-inline">
        <span class="badge" style="background:{{ $tag->color ?? '#6c757d' }};">#{{ $tag->name }}</span>
    </h1>

    @if($posts->isEmpty())
        <div class="alert alert-light border text-center py-5">مطلبی با این برچسب یافت نشد.</div>
    @else
        <div class="row g-4">
            @foreach($posts as $post)
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            @if($post->category)
                                <span class="badge bg-primary-subtle text-primary mb-2">{{ $post->category->name }}</span>
                            @endif
                            <a href="{{ route('blog.show', $post->slug) }}" class="text-decoration-none text-dark d-block">
                                <h2 class="h6">{{ $post->title }}</h2>
                            </a>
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
