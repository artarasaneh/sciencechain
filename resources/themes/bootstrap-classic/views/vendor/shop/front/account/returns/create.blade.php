@extends('frontend.layouts.app')

@section('title', 'ثبت درخواست مرجوعی | ' . bs_site_title())

@section('page-content')
<div class="container py-4 bs-account-container">
    <div class="row g-4">
        <div class="col-lg-3">
            @include('shop::front.account._sidebar')
        </div>
        <div class="col-lg-9 bs-account-content">
            <h1 class="h5 mb-4">ثبت درخواست مرجوعی</h1>

            <div class="card mb-4">
                <div class="card-body d-flex align-items-center gap-3">
                    @if($item->product_snapshot['image'] ?? null)
                        <img src="{{ asset('storage/' . $item->product_snapshot['image']) }}" alt="" width="56" height="56" style="object-fit:cover;border-radius:4px;">
                    @endif
                    <div>
                        <div class="fw-bold">{{ $item->product_snapshot['title'] ?? '' }}</div>
                        <div class="small bs-muted">سفارش {{ $item->order->order_number ?? '' }}</div>
                    </div>
                </div>
            </div>

            <div class="card" style="max-width:600px;">
                <div class="card-body">
                    <form action="{{ route('shop.account.returns.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="order_item_id" value="{{ $item->id }}">

                        <div class="mb-3">
                            <label class="form-label small">دلیل مرجوعی</label>
                            <select name="reason" class="form-select" required>
                                <option value="defective">معیوب/خراب</option>
                                <option value="wrong_item">کالای اشتباه</option>
                                <option value="not_as_described">عدم تطابق با توضیحات</option>
                                <option value="changed_mind">پشیمانی از خرید</option>
                                <option value="other">سایر</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small">توضیحات (اختیاری)</label>
                            <textarea name="description" class="form-control" rows="4" maxlength="1000"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">ثبت درخواست</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
