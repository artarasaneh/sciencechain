@extends('aggregator::seller.layouts.app')

@section('seller-content')
<div class="card" style="max-width: 32rem">
    <div class="card-body">
        <h2 class="card-title">معرفی سایت ووکامرس</h2>

        @if ($errors->any())
            <div class="alert alert-danger mb-3">
                <ul class="mb-0 pr-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('aggregator.sites.store') }}">
            @csrf
            <div class="form-group">
                <label>نام سایت</label>
                <input type="text" name="site_name" value="{{ old('site_name') }}" class="form-control" required>
            </div>
            <div class="form-group">
                <label>آدرس سایت (URL)</label>
                <input type="url" name="site_url" value="{{ old('site_url') }}" placeholder="https://example.com" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">معرفی سایت</button>
        </form>
    </div>
</div>
@endsection
