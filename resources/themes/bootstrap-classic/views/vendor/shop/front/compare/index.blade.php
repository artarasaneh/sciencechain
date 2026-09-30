@extends('frontend.layouts.theme')

@section('title', 'مقایسه محصولات | ' . bs_site_title())

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h5 mb-0">مقایسه محصولات</h1>
        @if($products->isNotEmpty())
            <form action="{{ route('shop.compare.clear') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger">پاک‌کردن لیست</button>
            </form>
        @endif
    </div>

    @if($products->isEmpty())
        <div class="alert alert-light border text-center py-5">
            هنوز محصولی برای مقایسه انتخاب نکرده‌اید.
            <div class="mt-3"><a href="{{ route('shop.index') }}" class="btn btn-primary btn-sm">مشاهده فروشگاه</a></div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table align-middle text-center">
                <tbody>
                    <tr>
                        <th class="text-start" style="width:140px;">تصویر</th>
                        @foreach($products as $product)
                            <td>
                                <img src="{{ $product->main_image_url }}" alt="{{ $product->title }}" width="100" height="100" style="object-fit:cover;border-radius:6px;">
                                <div class="mt-2">
                                    <form action="{{ route('shop.compare.remove', $product) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger">حذف</button>
                                    </form>
                                </div>
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="text-start">نام محصول</th>
                        @foreach($products as $product)
                            <td><a href="{{ route('shop.show', $product->slug) }}" class="text-decoration-none">{{ $product->title }}</a></td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="text-start">قیمت</th>
                        @foreach($products as $product)
                            <td class="fw-bold text-primary">{{ $product->formatted_price }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="text-start">دسته‌بندی</th>
                        @foreach($products as $product)
                            <td>{{ $product->categories->pluck('name')->join('، ') }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="text-start">موجودی</th>
                        @foreach($products as $product)
                            <td>
                                @if($product->isInStock())
                                    <span class="badge bg-success">موجود</span>
                                @else
                                    <span class="badge bg-danger">ناموجود</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="text-start"></th>
                        @foreach($products as $product)
                            <td>
                                <a href="{{ route('shop.show', $product->slug) }}" class="btn btn-sm btn-primary">مشاهده محصول</a>
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
