@extends('frontend.layouts.app')

@section('title', 'شارژ کیف پول | ' . bs_site_title())

@section('page-content')
<div class="container py-4 bs-account-container">
    <div class="row g-4">
        <div class="col-lg-3">
            @include('shop::front.account._sidebar')
        </div>
        <div class="col-lg-9 bs-account-content">
            <h1 class="h5 mb-4">شارژ کیف پول</h1>

            <div class="card" style="max-width:500px;">
                <div class="card-body">
                    <form action="{{ route('shop.account.wallet.charge.post') }}" method="POST">
                        @csrf
                        <label class="form-label small">مبلغ شارژ (تومان)</label>
                        <input type="number" name="amount" class="form-control @error('amount') is-invalid @enderror" min="10000" max="50000000" step="1000" required>
                        @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror

                        <div class="d-flex gap-2 mt-3">
                            @foreach([50000, 100000, 200000, 500000] as $amount)
                                <button type="button" class="btn btn-outline-secondary btn-sm bs-charge-amount" data-amount="{{ $amount }}">{{ \App\Support\Price::number($amount) }}</button>
                            @endforeach
                        </div>

                        <button type="submit" class="btn btn-primary mt-4 w-100">شارژ کیف پول</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.querySelectorAll('.bs-charge-amount').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.querySelector('input[name="amount"]').value = btn.dataset.amount;
    });
});
</script>
@endpush
@endsection
