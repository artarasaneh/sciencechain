@extends('frontend.layouts.app')

@section('title', 'تسویه‌حساب — آدرس تحویل | ' . site_name())

@section('page-content')
<div class="container py-4" style="max-width:700px;">
    @php($bsCurrentStep = 1)
    @include('shop::front.checkout._steps')

    <h1 class="h5 mb-4">آدرس تحویل سفارش</h1>

    @if($addresses->isNotEmpty())
        <form action="{{ route('shop.checkout.address.post') }}" method="POST" class="mb-4">
            @csrf
            <input type="hidden" name="address_action" value="existing">
            @foreach($addresses as $address)
                <label class="card mb-2" style="cursor:pointer;">
                    <div class="card-body d-flex gap-3">
                        <input type="radio" name="address_id" value="{{ $address->id }}" class="form-check-input mt-1" {{ $loop->first ? 'checked' : '' }} required>
                        <div>
                            <div class="fw-bold">{{ $address->title }} — {{ $address->receiver_name }}</div>
                            <div class="small text-muted">{{ $address->province }}، {{ $address->city }}، {{ $address->address }}</div>
                            <div class="small text-muted">{{ $address->phone }}</div>
                        </div>
                    </div>
                </label>
            @endforeach
            <button type="submit" class="btn btn-primary mt-2">ادامه با این آدرس</button>
        </form>
        <hr class="my-4">
        <p class="text-muted small">یا یک آدرس جدید ثبت کنید:</p>
    @endif

    <form action="{{ route('shop.checkout.address.post') }}" method="POST">
        @csrf
        <input type="hidden" name="address_action" value="new">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small">عنوان آدرس (مثلاً خانه)</label>
                <input type="text" name="title" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small">نام تحویل‌گیرنده</label>
                <input type="text" name="receiver_name" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small">شماره تماس</label>
                <input type="text" name="phone" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small">استان</label>
                <input type="text" name="province" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small">شهر</label>
                <input type="text" name="city" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small">کد پستی</label>
                <input type="text" name="postal_code" class="form-control">
            </div>
            <div class="col-12">
                <label class="form-label small">آدرس کامل</label>
                <textarea name="address" class="form-control" rows="3" required></textarea>
            </div>
        </div>
        <button type="submit" class="btn btn-primary mt-3">ثبت آدرس و ادامه</button>
    </form>
</div>
@endsection
