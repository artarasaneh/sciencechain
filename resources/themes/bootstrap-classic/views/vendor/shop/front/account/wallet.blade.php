@extends('frontend.layouts.app')

@section('title', 'کیف پول | ' . bs_site_title())

@section('page-content')
<div class="container py-4 bs-account-container">
    <div class="row g-4">
        <div class="col-lg-3">
            @include('shop::front.account._sidebar')
        </div>
        <div class="col-lg-9 bs-account-content">
            <h1 class="h5 mb-4">کیف پول</h1>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <div class="card mb-4 bg-primary text-white">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small opacity-75">موجودی فعلی</div>
                        <div class="fs-3 fw-bold">{{ \App\Support\Price::number($wallet->balance) }} تومان</div>
                    </div>
                    <a href="{{ route('shop.account.wallet.charge') }}" class="btn btn-light">شارژ کیف پول</a>
                </div>
            </div>

            <div class="card">
                <div class="card-header fw-bold">تراکنش‌ها</div>
                @if($transactions->isEmpty())
                    <div class="card-body text-center bs-muted py-4">تراکنشی ثبت نشده.</div>
                @else
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr><th>شرح</th><th>مبلغ</th><th>موجودی پس از تراکنش</th><th>تاریخ</th></tr>
                            </thead>
                            <tbody>
                                @foreach($transactions as $tx)
                                    <tr>
                                        <td>{{ $tx->description }}</td>
                                        <td class="{{ $tx->type === 'credit' ? 'text-success' : 'text-danger' }}">
                                            {{ $tx->type === 'credit' ? '+' : '-' }}{{ \App\Support\Price::number($tx->amount) }} تومان
                                        </td>
                                        <td>{{ \App\Support\Price::number($tx->balance_after) }} تومان</td>
                                        <td class="small bs-muted">{{ \Illuminate\Support\Carbon::parse($tx->created_at)->format('Y/m/d H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
