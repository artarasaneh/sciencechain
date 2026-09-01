@extends('frontend.layouts.theme')

@section('title', 'پیگیری سفارش')

@section('content')
    <div class="block-space block-space--layout--after-header"></div>

    <div class="block">
        <div class="container container--max--sm">
            <div class="card">
                <div class="card-body card-body--padding--2">
                    <h1 class="card-title card-title--lg">پیگیری سفارش</h1>
                    <p class="mb-4 text-muted">
                        شماره سفارش و ایمیلی که با آن سفارش ثبت کرده‌اید را وارد کنید تا وضعیت سفارش را ببینید.
                    </p>

                    @if(session('error') || $errors->any())
                        <div class="alert alert-danger mb-4">{{ session('error') ?? $errors->first() }}</div>
                    @endif

                    <form method="POST" action="{{ route('shop.track-order.track') }}">
                        @csrf
                        <div class="form-group">
                            <label for="track-order-number">شماره سفارش</label>
                            <input id="track-order-number"
                                   type="text"
                                   name="order_number"
                                   class="form-control"
                                   placeholder="مثلاً: ORD-10023"
                                   value="{{ old('order_number') }}"
                                   required>
                        </div>
                        <div class="form-group">
                            <label for="track-email">ایمیل</label>
                            <input id="track-email"
                                   type="email"
                                   name="email"
                                   class="form-control"
                                   placeholder="example@email.com"
                                   value="{{ old('email') }}"
                                   required>
                        </div>
                        <div class="form-group pt-2 mb-1">
                            <button type="submit" class="btn btn-primary btn-lg btn-block">پیگیری</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @isset($order)
    <div class="block">
        <div class="container container--max--lg">
            <div class="card">
                <div class="order-header">
                    <h5 class="order-header__title">سفارش {{ $order->order_number }}</h5>
                    <div class="order-header__subtitle">
                        ثبت‌شده در <mark>{{ $order->created_at->format('Y/m/d') }}</mark> — وضعیت فعلی:
                        <mark>{{ \Modules\Shop\Models\Order::statusLabel($order->status) }}</mark>
                    </div>
                </div>
                <div class="card-divider"></div>

                @if($order->tracking_code)
                <div class="card-body pt-3 pb-0">
                    <div class="alert alert-info mb-0">
                        کد رهگیری مرسوله: <strong>{{ $order->tracking_code }}</strong>
                        @if($order->carrier) — {{ $order->carrier }} @endif
                    </div>
                </div>
                @endif

                <div class="card-table">
                    <div class="table-responsive-sm">
                        <table>
                            <thead>
                                <tr>
                                    <th>محصول</th>
                                    <th>جمع</th>
                                </tr>
                            </thead>
                            <tbody class="card-table__body card-table__body--merge-rows">
                                @foreach($order->items as $item)
                                <tr>
                                    <td>{{ $item->product_title }} × {{ $item->quantity }}</td>
                                    <td>{{ number_format($item->total) }} تومان</td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tbody class="card-table__body card-table__body--merge-rows">
                                <tr>
                                    <th>جمع کالاها</th>
                                    <td>{{ number_format($order->subtotal) }} تومان</td>
                                </tr>
                                @if($order->coupon_discount > 0)
                                <tr>
                                    <th>تخفیف</th>
                                    <td>−{{ number_format($order->coupon_discount) }} تومان</td>
                                </tr>
                                @endif
                                @if($order->shipping_cost > 0)
                                <tr>
                                    <th>هزینه ارسال</th>
                                    <td>{{ number_format($order->shipping_cost) }} تومان</td>
                                </tr>
                                @endif
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th>جمع نهایی</th>
                                    <td>{{ number_format($order->total) }} تومان</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                @if($order->shipping_address)
                <div class="card-divider"></div>
                <div class="card-body">
                    <div class="card address-card address-card--featured mb-0">
                        <div class="address-card__badge tag-badge tag-badge--theme">آدرس ارسال</div>
                        <div class="address-card__body">
                            <div class="address-card__name">{{ $order->shipping_address['receiver_name'] ?? '' }}</div>
                            <div class="address-card__row">
                                {{ $order->shipping_address['province'] ?? '' }}، {{ $order->shipping_address['city'] ?? '' }}<br>
                                {{ $order->shipping_address['address'] ?? '' }}
                            </div>
                            <div class="address-card__row">
                                <div class="address-card__row-title">شماره تماس</div>
                                <div class="address-card__row-content">{{ $order->shipping_address['phone'] ?? '' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
    @endisset

    <div class="block-space block-space--layout--before-footer"></div>
@endsection
