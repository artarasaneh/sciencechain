@extends('shop::front.account.layout')
@section('title', 'علاقه‌مندی‌ها')

@section('account-content')
<div class="card">
    <div class="card-header"><h5>علاقه‌مندی‌ها</h5></div>
    <div class="card-divider"></div>
    <div class="card-body card-body--padding--2">
        @if($items->isEmpty())
            <div class="text-center text-muted py-5">
                <p class="mb-2">هیچ محصولی در علاقه‌مندی‌ها وجود ندارد.</p>
                <a href="{{ route('shop.index') }}" class="btn btn-primary btn-sm">رفتن به فروشگاه</a>
            </div>
        @else
        <div class="row">
            @foreach($items as $item)
            <div class="col-6 col-md-4 col-lg-3 mb-4">
                <div class="card h-100">
                    <a href="{{ route('shop.show', $item->product->slug) }}">
                        <img src="{{ $item->product->main_image_url }}" alt="{{ $item->product->title }}"
                             class="card-img-top" style="aspect-ratio:1/1;object-fit:cover">
                    </a>
                    <div class="card-body">
                        <a href="{{ route('shop.show', $item->product->slug) }}" class="d-block small mb-1" style="min-height:2.5em">
                            {{ $item->product->title }}
                        </a>
                        <p class="font-weight-bold mb-2">{{ $item->product->formatted_price }}</p>
                        <div class="d-flex" style="gap:.5rem">
                            <form method="POST" action="{{ route('shop.account.wishlist.move', $item) }}" class="flex-grow-1">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-sm btn-block">افزودن به سبد</button>
                            </form>
                            <form method="POST" action="{{ route('shop.account.wishlist.destroy', $item) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">حذف</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        <div class="mt-2">{{ $items->links() }}</div>
        @endif
    </div>
</div>
@endsection
