@extends('admin.layouts.app')
@section('title', 'ویرایش محصول — ' . $site->site_name)

@section('content')
<div class="p-6 space-y-5 max-w-3xl">
    <a href="{{ route('admin.aggregator.manual-products.index', $site) }}" class="text-sm text-indigo-600">&larr; بازگشت</a>
    <h1 class="text-xl font-bold text-gray-900">ویرایش محصول — {{ $product->title }}</h1>

    <form method="POST" action="{{ route('admin.aggregator.manual-products.update', [$site, $product]) }}">
        @csrf
        @method('PUT')
        @include('aggregator::admin.manual-products._form')
    </form>
</div>
@endsection
