@extends('frontend.layouts.app')

@section('page-content')
<div class="block-header block-header--has-breadcrumb block-header--has-title">
    <div class="container">
        <div class="block-header__body">
            <nav class="breadcrumb block-header__breadcrumb" aria-label="breadcrumb">
                <ol class="breadcrumb__list">
                    <li class="breadcrumb__item breadcrumb__item--parent">
                        <a href="{{ route('home') }}" class="breadcrumb__item-link">خانه</a>
                    </li>
                    <li class="breadcrumb__item breadcrumb__item--active">
                        <a href="{{ route('page.show', $page->slug) }}" class="breadcrumb__item-link">{{ $page->title }}</a>
                    </li>
                </ol>
            </nav>
            <h1 class="block-header__title">{{ $page->title }}</h1>
        </div>
    </div>
</div>

<div class="block">
    <div class="container container--max--lg">
        <div class="card">
            <div class="card-body card-body--padding--2">
                {!! $page->content !!}
                <p class="text-muted mt-4 mb-0" style="font-size:.8rem">
                    آخرین به‌روزرسانی: {{ $page->updated_at->format('Y/m/d') }}
                </p>
            </div>
        </div>
    </div>
</div>
<div class="block-space block-space--layout--before-footer"></div>
@endsection
