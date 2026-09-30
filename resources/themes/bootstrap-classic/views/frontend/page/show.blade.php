@extends('frontend.layouts.app')

@section('title', ($page->meta_title ?: $page->title) . ' | ' . site_name())

@section('page-content')
<div class="container py-4" style="max-width:900px;">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none">خانه</a></li>
            <li class="breadcrumb-item active">{{ $page->title }}</li>
        </ol>
    </nav>

    <h1 class="h3 mb-4">{{ $page->title }}</h1>

    <div class="fs-6 lh-lg">{!! $page->content !!}</div>

    @include('frontend.partials._share_icons', ['bsShareType' => 'page', 'bsShareTitle' => $page->title])
</div>
@endsection
