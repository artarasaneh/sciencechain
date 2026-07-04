@extends('shop::front.account.layout')
@section('title', 'کیف پول')

@section('account-content')
<div class="card mb-4">
    <div class="card-body card-body--padding--2">
        <p class="text-muted small mb-1">موجودی کیف پول</p>
        <p class="mb-1" style="font-size:1.75rem;font-weight:700">
            {{ number_format($wallet->balance) }} <span class="small text-muted" style="font-weight:400">تومان</span>
        </p>
        <p class="text-muted small mb-0">
            واریز کل: {{ number_format($wallet->total_earned) }} — برداشت کل: {{ number_format($wallet->total_spent) }}
        </p>
        <a href="{{ route('shop.account.wallet.charge') }}" class="btn btn-primary btn-sm mt-3">+ شارژ کیف پول</a>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5>تاریخچه تراکنش‌ها</h5></div>
    <div class="card-divider"></div>
    <div class="card-table">
        <div class="table-responsive-sm">
            <table>
                <thead>
                    <tr>
                        <th>شرح</th>
                        <th>تاریخ</th>
                        <th>مبلغ</th>
                        <th>مانده</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $tx)
                    <tr>
                        <td>{{ $tx->description }}</td>
                        <td dir="ltr">{{ $tx->created_at->format('Y-m-d H:i') }}</td>
                        <td>{{ $tx->type === 'credit' ? '+' : '-' }}{{ number_format($tx->amount) }}</td>
                        <td>{{ number_format($tx->balance_after) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-center text-muted">هیچ تراکنشی انجام نشده است.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="mt-3">{{ $transactions->links() }}</div>
@endsection
