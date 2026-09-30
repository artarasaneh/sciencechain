@extends('frontend.layouts.app')

@section('title', 'آدرس‌های من | ' . bs_site_title())

@section('page-content')
<div class="container py-4 bs-account-container">
    <div class="row g-4">
        <div class="col-lg-3">
            @include('shop::front.account._sidebar')
        </div>
        <div class="col-lg-9 bs-account-content">
            <h1 class="h5 mb-4">آدرس‌های من</h1>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <div class="row g-3 mb-4">
                @foreach($addresses as $address)
                    <div class="col-md-6">
                        <div class="card h-100 {{ $address->is_default ? 'border-primary' : '' }}">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h2 class="h6 mb-0">{{ $address->title }}</h2>
                                    @if($address->is_default)
                                        <span class="badge bg-primary">پیش‌فرض</span>
                                    @endif
                                </div>
                                <p class="small bs-muted mb-2">
                                    {{ $address->receiver_name }} — {{ $address->phone }}<br>
                                    @if($address->company){{ $address->company }}<br>@endif
                                    {{ $address->province }}، {{ $address->city }}، {{ $address->address }}@if($address->address2)، {{ $address->address2 }}@endif
                                </p>
                                <div class="d-flex gap-2">
                                    @if(!$address->is_default)
                                        <form action="{{ route('shop.account.addresses.default', $address) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-primary">تنظیم پیش‌فرض</button>
                                        </form>
                                    @endif
                                    <form action="{{ route('shop.account.addresses.destroy', $address) }}" method="POST" onsubmit="return confirm('حذف شود؟');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">حذف</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="card">
                <div class="card-header fw-bold">افزودن آدرس جدید</div>
                <div class="card-body">
                    <form action="{{ route('shop.account.addresses.store') }}" method="POST">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small">عنوان آدرس</label>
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
                            <div class="col-12">
                                <div class="form-check">
                                    <input type="checkbox" name="is_default" value="1" class="form-check-input" id="isDefaultAddr">
                                    <label class="form-check-label small" for="isDefaultAddr">تنظیم به‌عنوان آدرس پیش‌فرض</label>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary mt-3">ثبت آدرس</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
