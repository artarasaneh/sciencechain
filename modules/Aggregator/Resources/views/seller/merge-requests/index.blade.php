@extends('aggregator::seller.layouts.app')

@section('seller-content')
<h2 class="h5 mb-1">درخواست‌های اتصال</h2>
<p class="small text-muted mb-3">
    درخواست‌هایی که فروشندگان دیگر برای اتصال محصولشان به یکی از محصولات شما فرستاده‌اند.
</p>

@if (session('success'))
<div class="alert alert-success mb-3">{{ session('success') }}</div>
@endif

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>محصول درخواست‌دهنده</th>
                    <th>فروشنده</th>
                    <th>محصول شما</th>
                    <th>وضعیت</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($mergeRequests as $mr)
                <tr>
                    <td>{{ $mr->rawProduct->title }}</td>
                    <td class="text-muted">{{ $mr->rawProduct->site->site_name }}</td>
                    <td>{{ $mr->canonicalProduct->title }}</td>
                    <td><span class="badge badge-light">{{ $mr->status }}</span></td>
                    <td>
                        @if ($mr->status === 'pending_owner_approval')
                        <div class="d-flex" style="gap:.5rem">
                            <form method="POST" action="{{ route('aggregator.merge-requests.approve', $mr) }}">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm">تایید</button>
                            </form>
                            <form method="POST" action="{{ route('aggregator.merge-requests.reject', $mr) }}">
                                @csrf
                                <button type="submit" class="btn btn-danger btn-sm">رد</button>
                            </form>
                        </div>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center text-muted py-4">درخواستی وجود ندارد.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    {{ $mergeRequests->links() }}
</div>
@endsection
