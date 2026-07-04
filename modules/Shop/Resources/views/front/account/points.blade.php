@extends('shop::front.account.layout')
@section('title', 'امتیازات من')

@section('account-content')
<div class="card mb-4">
    <div class="card-body card-body--padding--2">
        <p class="text-muted small mb-1">امتیاز فعلی</p>
        <p class="mb-1" style="font-size:1.75rem;font-weight:700">
            {{ number_format($loyalty->points) }} <span class="small text-muted" style="font-weight:400">امتیاز</span>
        </p>
        <p class="text-muted small mb-0">
            کل کسب‌شده: {{ number_format($loyalty->total_earned) }} — استفاده‌شده: {{ number_format($loyalty->total_redeemed) }}
        </p>
        <p class="mt-3 mb-0 small">ارزش امتیاز شما: <span class="font-weight-bold">{{ number_format($pointsValue) }} تومان</span></p>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header"><h5>نحوه کسب امتیاز</h5></div>
    <div class="card-divider"></div>
    <div class="card-body card-body--padding--2">
        <div class="row">
            <div class="col-12 col-md-6 d-flex align-items-center mb-2" style="gap:.5rem">
                <span class="badge badge-light" style="width:1.5rem;height:1.5rem;border-radius:50%;display:inline-flex;align-items:center;justify-content:center">۱</span>
                <span class="small">به ازای هر ۱,۰۰۰ تومان خرید، ۱ امتیاز کسب کنید</span>
            </div>
            <div class="col-12 col-md-6 d-flex align-items-center mb-2" style="gap:.5rem">
                <span class="badge badge-light" style="width:1.5rem;height:1.5rem;border-radius:50%;display:inline-flex;align-items:center;justify-content:center">۲</span>
                <span class="small">هر ۱۰ امتیاز = ۱,۰۰۰ تومان تخفیف</span>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5>تاریخچه امتیازات</h5></div>
    <div class="card-divider"></div>
    <div class="card-table">
        <div class="table-responsive-sm">
            <table>
                <thead>
                    <tr>
                        <th>شرح</th>
                        <th>تاریخ</th>
                        <th>امتیاز</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $tx)
                    <tr>
                        <td>
                            {{ $tx->typeLabel() }}
                            @if($tx->note)<br><span class="text-muted" style="font-size:.75rem">{{ $tx->note }}</span>@endif
                        </td>
                        <td dir="ltr">{{ $tx->created_at->format('Y-m-d') }}</td>
                        <td>{{ $tx->points >= 0 ? '+' : '' }}{{ number_format($tx->points) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="text-center text-muted">هیچ تراکنش امتیازی ثبت نشده است.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="mt-3">{{ $transactions->links() }}</div>
@endsection
