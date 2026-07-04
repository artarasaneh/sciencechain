@extends('shop::front.account.layout')
@section('title', 'درخواست‌های مرجوعی')

@section('account-content')
<div class="card">
    <div class="card-header"><h5>مرجوعی‌ها</h5></div>
    <div class="card-divider"></div>
    <div class="card-body card-body--padding--2">
        @if($returns->isEmpty())
            <p class="text-center text-muted py-5 mb-0">هیچ درخواست مرجوعی‌ای ثبت نشده است.</p>
        @else
            @foreach($returns as $r)
            <div class="d-flex align-items-start justify-content-between flex-wrap py-3 border-bottom">
                <div>
                    <p class="mb-0 font-weight-bold small">{{ $r->return_number }}</p>
                    <p class="mb-0 text-muted small">سفارش {{ $r->order?->order_number }}</p>
                    <p class="mb-0 text-muted small">{{ \Modules\Shop\Models\ReturnRequest::reasonLabel($r->reason) }}</p>
                    @if($r->admin_note)
                        <p class="mb-0 small mt-2"><span class="font-weight-bold">یادداشت ادمین: </span>{{ $r->admin_note }}</p>
                    @endif
                </div>
                <div class="text-left">
                    <span class="badge badge-light">{{ \Modules\Shop\Models\ReturnRequest::statusLabel($r->status) }}</span>
                    <p class="mb-0 text-muted small mt-1">{{ $r->created_at->diffForHumans() }}</p>
                    <a href="{{ route('shop.account.returns.show', $r) }}" class="small">جزئیات</a>
                </div>
            </div>
            @endforeach
            <div class="mt-3">{{ $returns->links() }}</div>
        @endif
    </div>
</div>
@endsection
