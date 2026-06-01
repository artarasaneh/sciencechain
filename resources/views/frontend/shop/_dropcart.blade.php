{{-- mini-cart partial — rendered both server-side and refreshed via AJAX --}}
@if($headerItems->isEmpty())
    <div class="dropcart__empty" style="padding:20px;text-align:center;color:#888;">سبد خرید خالی است</div>
    <div class="dropcart__actions">
        <a href="{{ route('shop.cart.index') }}" class="btn btn-secondary btn-sm">مشاهده سبد</a>
    </div>
@else
    <ul class="dropcart__list">
        @foreach($headerItems as $i => $item)
            @if($i > 0)
            <li class="dropcart__divider" role="presentation"></li>
            @endif
            <li class="dropcart__item">
                <div class="dropcart__item-image image image--type--product">
                    <a class="image__body" href="#">
                        @if($item->product->main_image_url ?? null)
                            <img class="image__tag" src="{{ $item->product->main_image_url }}" alt="{{ $item->product->title }}">
                        @else
                            <div style="width:70px;height:70px;background:#f5f5f5;border-radius:4px;"></div>
                        @endif
                    </a>
                </div>
                <div class="dropcart__item-info">
                    <div class="dropcart__item-name">{{ $item->product->title }}</div>
                    <div class="dropcart__item-meta">
                        <div class="dropcart__item-quantity">{{ $item->quantity }}</div>
                        <div class="dropcart__item-price">{{ number_format($item->line_total) }} تومان</div>
                    </div>
                </div>
                <button type="button"
                        class="dropcart__item-remove js-dropcart-remove"
                        data-item-id="{{ $item->id }}">
                    <svg width="10" height="10">
                        <path d="M8.8,8.8L8.8,8.8c-0.4,0.4-1,0.4-1.4,0L5,6.4L2.6,8.8c-0.4,0.4-1,0.4-1.4,0l0,0c-0.4-0.4-0.4-1,0-1.4L3.6,5L1.2,2.6c-0.4-0.4-0.4-1,0-1.4l0,0c0.4-0.4,1-0.4,1.4,0L5,3.6l2.4-2.4c0.4-0.4,1-0.4,1.4,0l0,0c0.4,0.4,0.4,1,0,1.4L6.4,5l2.4,2.4C9.2,7.8,9.2,8.4,8.8,8.8z"/>
                    </svg>
                </button>
            </li>
        @endforeach
    </ul>

    <div class="dropcart__totals">
        <table>
            <tr>
                <th>جمع کل</th>
                <td>{{ number_format($headerSummary['subtotal']) }} تومان</td>
            </tr>
        </table>
    </div>
    <div class="dropcart__actions">
        <a href="{{ route('shop.cart.index') }}" class="btn btn-secondary">مشاهده سبد</a>
        <a href="{{ route('shop.checkout.address') }}" class="btn btn-primary">تسویه‌حساب</a>
    </div>
@endif
