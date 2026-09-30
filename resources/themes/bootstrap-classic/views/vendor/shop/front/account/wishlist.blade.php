@extends('frontend.layouts.app')

@section('title', 'لیست علاقه‌مندی‌ها | ' . site_name())

@section('page-content')
<div class="container py-4 bs-account-container">
    <div class="row g-4">
        <div class="col-lg-3">
            @include('shop::front.account._sidebar')
        </div>
        <div class="col-lg-9 bs-account-content">
            <h1 class="h5 mb-4">لیست علاقه‌مندی‌ها</h1>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            @if($items->isEmpty())
                <div class="alert alert-light border text-center py-5">لیست علاقه‌مندی‌های شما خالی است.</div>
            @else
                <div class="row g-4">
                    @foreach($items as $item)
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 border-0 shadow-sm">
                                <a href="{{ route('shop.show', $item->product->slug) }}">
                                    <img src="{{ $item->product->main_image_url }}" class="card-img-top" alt="{{ $item->product->title }}" style="aspect-ratio:1/1;object-fit:cover;">
                                </a>
                                <div class="card-body">
                                    <a href="{{ route('shop.show', $item->product->slug) }}" class="text-decoration-none text-dark">
                                        <h2 class="h6">{{ $item->product->title }}</h2>
                                    </a>
                                    <div class="fw-bold text-primary mb-2">{{ $item->product->formatted_price }}</div>
                                    <div class="d-flex gap-2">
                                        <form action="{{ route('shop.account.wishlist.move', $item) }}" method="POST" class="flex-grow-1">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary w-100">افزودن به سبد</button>
                                        </form>
                                        <form action="{{ route('shop.account.wishlist.destroy', $item) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4">
                    {{ $items->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
