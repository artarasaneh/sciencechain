@extends('frontend.layouts.app')

@section('title', 'درخواست‌های مرجوعی | ' . bs_site_title())

@section('page-content')
<div class="container py-4 bs-account-container">
    <div class="row g-4">
        <div class="col-lg-3">
            @include('shop::front.account._sidebar')
        </div>
        <div class="col-lg-9 bs-account-content">
            <h1 class="h5 mb-4">درخواست‌های مرجوعی</h1>

            @if($returns->isEmpty())
                <div class="alert alert-light border text-center py-5">درخواست مرجوعی‌ای ثبت نکرده‌اید.</div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr><th>شماره پیگیری</th><th>سفارش</th><th>دلیل</th><th>وضعیت</th><th>تاریخ</th><th></th></tr>
                        </thead>
                        <tbody>
                            @foreach($returns as $return)
                                <tr>
                                    <td>{{ $return->return_number }}</td>
                                    <td>{{ $return->order->order_number ?? '' }}</td>
                                    <td>{{ \Modules\Shop\Models\ReturnRequest::reasonLabel($return->reason) }}</td>
                                    <td><span class="badge bg-secondary">{{ \Modules\Shop\Models\ReturnRequest::statusLabel($return->status) }}</span></td>
                                    <td>{{ $return->created_at->format('Y/m/d') }}</td>
                                    <td><a href="{{ route('shop.account.returns.show', $return) }}" class="small">جزئیات</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    {{ $returns->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
