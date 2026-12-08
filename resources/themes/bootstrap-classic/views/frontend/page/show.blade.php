@extends('frontend.layouts.app')

@section('title', \App\Support\PageSeo::title($page))

@section('page-content')
@include('frontend.partials._title_bar', ['bsTbTitle' => $page->title, 'bsTbCrumbs' => [['خانه', url('/')], [$page->title, null]]])
<div class="container py-4" style="max-width:900px;">
    <nav aria-label="breadcrumb" class="mb-3 bs-tb-inline">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none">خانه</a></li>
            <li class="breadcrumb-item active">{{ $page->title }}</li>
        </ol>
    </nav>

@php $bsInlineH1Tag = \App\Support\TitleBreadcrumb::inlineTitleTag(); @endphp{{-- سئو: یک h1 در صفحه — TitleBreadcrumb::barHoldsH1() --}}
    <{{ $bsInlineH1Tag }} class="h3 mb-4 bs-tb-inline">{{ $page->title }}</{{ $bsInlineH1Tag }}>

    <div class="fs-6 lh-lg ar-content">{!! \App\Support\ContentImages::optimize($page->content) !!}</div>
    {!! \App\Support\SeoExtension::get()?->faqHtml($page) !!}{{-- ماژول سئو ‹ «اسکیما»: سؤالات متداول --}}

    @include('frontend.partials._share_icons', ['bsShareType' => 'page', 'bsShareTitle' => $page->title])
</div>
@endsection
