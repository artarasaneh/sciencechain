@extends('frontend.layouts.app')

@section('title', 'امتیاز وفاداری | ' . bs_site_title())

@section('page-content')
<div class="container py-4 bs-account-container">
    <div class="row g-4">
        <div class="col-lg-3">
            @include('shop::front.account._sidebar')
        </div>
        <div class="col-lg-9 bs-account-content">
            <h1 class="h5 mb-4">امتیاز وفاداری</h1>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card text-center border-0 shadow-sm">
                        <div class="card-body">
                            <div class="fs-3 fw-bold text-primary">{{ \App\Support\Price::number($loyalty->points) }}</div>
                            <div class="small bs-muted">امتیاز فعلی (معادل {{ \App\Support\Price::number($pointsValue) }} تومان)</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-center border-0 shadow-sm">
                        <div class="card-body">
                            <div class="fs-3 fw-bold text-success">{{ \App\Support\Price::number($loyalty->total_earned) }}</div>
                            <div class="small bs-muted">مجموع کسب‌شده</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-center border-0 shadow-sm">
                        <div class="card-body">
                            <div class="fs-3 fw-bold text-danger">{{ \App\Support\Price::number($loyalty->total_redeemed) }}</div>
                            <div class="small bs-muted">مجموع استفاده‌شده</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header fw-bold">تاریخچه امتیازها</div>
                @if($transactions->isEmpty())
                    <div class="card-body text-center bs-muted py-4">تراکنشی ثبت نشده.</div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach($transactions as $tx)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <div>{{ $tx->note }}</div>
                                    <div class="small bs-muted">{{ \Illuminate\Support\Carbon::parse($tx->created_at)->format('Y/m/d H:i') }}</div>
                                </div>
                                <span class="{{ $tx->type === 'earn' ? 'text-success' : 'text-danger' }} fw-bold">
                                    {{ $tx->type === 'earn' ? '+' : '-' }}{{ \App\Support\Price::number($tx->points) }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="card-footer">
                        {{ $transactions->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
