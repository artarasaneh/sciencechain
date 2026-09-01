@extends('frontend.layouts.theme')

@section('title', 'مقایسه محصولات')

@section('content')
    <div class="block-header block-header--has-breadcrumb block-header--has-title">
        <div class="container">
            <div class="block-header__body">
                <nav class="breadcrumb block-header__breadcrumb" aria-label="breadcrumb">
                    <ol class="breadcrumb__list">
                        <li class="breadcrumb__item breadcrumb__item--parent">
                            <a href="{{ route('home') }}" class="breadcrumb__item-link">خانه</a>
                        </li>
                        <li class="breadcrumb__item breadcrumb__item--parent">
                            <a href="{{ route('shop.index') }}" class="breadcrumb__item-link">فروشگاه</a>
                        </li>
                        <li class="breadcrumb__item breadcrumb__item--active">
                            <a href="{{ route('shop.compare.index') }}" class="breadcrumb__item-link">مقایسه محصولات</a>
                        </li>
                    </ol>
                </nav>
                <h1 class="block-header__title">مقایسه محصولات</h1>
            </div>
        </div>
    </div>

    <div class="block">
        <div class="container">

            @if(session('success'))
                <div class="alert alert-success mb-4">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger mb-4">{{ session('error') }}</div>
            @endif

            @if($products->isEmpty())
                <div class="cart__empty">
                    <svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100" fill="none">
                        <rect x="10" y="20" width="35" height="60" rx="4" stroke="#ccc" stroke-width="4"/>
                        <rect x="55" y="20" width="35" height="60" rx="4" stroke="#ccc" stroke-width="4"/>
                        <path d="M40 50h20" stroke="#ccc" stroke-width="4" stroke-linecap="round"/>
                    </svg>
                    <h3 class="mt-4 mb-2" style="color:#999;">لیست مقایسه خالی است</h3>
                    <p class="text-muted mb-4">هنوز محصولی برای مقایسه اضافه نکرده‌اید.</p>
                    <a href="{{ route('shop.index') }}" class="btn btn-primary">بازگشت به فروشگاه</a>
                </div>
            @else
                <div class="compare card">
                    <div class="compare__options-list">
                        <div class="compare__option">
                            <div class="compare__option-control">
                                <form action="{{ route('shop.compare.clear') }}" method="POST" onsubmit="return confirm('لیست مقایسه پاک شود؟')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-secondary btn-xs">پاک کردن لیست</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="compare__table compare-table">
                            <tbody>
                                <tr class="compare-table__row">
                                    <th class="compare-table__column compare-table__column--header">محصول</th>
                                    @foreach($products as $product)
                                    <td class="compare-table__column compare-table__column--product">
                                        <a href="{{ route('shop.show', $product->slug) }}" class="compare-table__product">
                                            <div class="compare-table__product-image image image--type--product">
                                                <div class="image__body">
                                                    <img class="image__tag" src="{{ $product->main_image_url }}" alt="{{ $product->title }}">
                                                </div>
                                            </div>
                                            <div class="compare-table__product-name">{{ $product->title }}</div>
                                        </a>
                                    </td>
                                    @endforeach
                                    <td class="compare-table__column compare-table__column--fake"></td>
                                </tr>
                                <tr class="compare-table__row">
                                    <th class="compare-table__column compare-table__column--header">دسته‌بندی</th>
                                    @foreach($products as $product)
                                    <td class="compare-table__column compare-table__column--product">
                                        {{ $product->categories->pluck('name')->implode('، ') ?: '—' }}
                                    </td>
                                    @endforeach
                                    <td class="compare-table__column compare-table__column--fake"></td>
                                </tr>
                                <tr class="compare-table__row">
                                    <th class="compare-table__column compare-table__column--header">موجودی</th>
                                    @foreach($products as $product)
                                    <td class="compare-table__column compare-table__column--product">
                                        @if($product->stock_status === 'in_stock')
                                            <div class="status-badge status-badge--style--success status-badge--has-text">
                                                <div class="status-badge__body"><div class="status-badge__text">موجود</div></div>
                                            </div>
                                        @else
                                            <div class="status-badge status-badge--style--failure status-badge--has-text">
                                                <div class="status-badge__body"><div class="status-badge__text">ناموجود</div></div>
                                            </div>
                                        @endif
                                    </td>
                                    @endforeach
                                    <td class="compare-table__column compare-table__column--fake"></td>
                                </tr>
                                <tr class="compare-table__row">
                                    <th class="compare-table__column compare-table__column--header">قیمت</th>
                                    @foreach($products as $product)
                                    <td class="compare-table__column compare-table__column--product">
                                        {{ number_format($product->price) }} تومان
                                    </td>
                                    @endforeach
                                    <td class="compare-table__column compare-table__column--fake"></td>
                                </tr>
                                <tr class="compare-table__row">
                                    <th class="compare-table__column compare-table__column--header">کد محصول</th>
                                    @foreach($products as $product)
                                    <td class="compare-table__column compare-table__column--product">{{ $product->sku ?: '—' }}</td>
                                    @endforeach
                                    <td class="compare-table__column compare-table__column--fake"></td>
                                </tr>
                                <tr class="compare-table__row">
                                    <th class="compare-table__column compare-table__column--header">افزودن به سبد</th>
                                    @foreach($products as $product)
                                    <td class="compare-table__column compare-table__column--product">
                                        <form action="{{ route('shop.cart.add') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                                            <input type="hidden" name="quantity" value="1">
                                            <button type="submit" class="btn btn-sm btn-primary" {{ $product->stock_status === 'in_stock' ? '' : 'disabled' }}>
                                                افزودن به سبد
                                            </button>
                                        </form>
                                    </td>
                                    @endforeach
                                    <td class="compare-table__column compare-table__column--fake"></td>
                                </tr>
                                <tr class="compare-table__row">
                                    <th class="compare-table__column compare-table__column--header"></th>
                                    @foreach($products as $product)
                                    <td class="compare-table__column compare-table__column--product">
                                        <form action="{{ route('shop.compare.remove', $product) }}" method="POST">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-secondary">حذف</button>
                                        </form>
                                    </td>
                                    @endforeach
                                    <td class="compare-table__column compare-table__column--fake"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @push('styles')
        <style>.cart__empty { text-align:center; padding:80px 0; }</style>
    @endpush
@endsection
