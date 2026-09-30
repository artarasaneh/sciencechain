@extends('frontend.layouts.app')

@section('title', 'ثبت نظر برای ' . $product->title . ' | ' . bs_site_title())

@section('page-content')
<div class="container py-4 bs-account-container">
    <div class="row g-4">
        <div class="col-lg-3">
            @include('shop::front.account._sidebar')
        </div>
        <div class="col-lg-9 bs-account-content">
            <h1 class="h5 mb-4">ثبت نظر برای {{ $product->title }}</h1>

            <div class="card" style="max-width:650px;">
                <div class="card-body">
                    <form action="{{ route('shop.account.reviews.store', $product) }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label small d-block">امتیاز</label>
                            <div class="bs-rating fs-4 text-warning" style="cursor:pointer;">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="fa-regular fa-star bs-rating-star" data-value="{{ $i }}"></i>
                                @endfor
                            </div>
                            <input type="hidden" name="rating" id="ratingInput" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small">عنوان نظر (اختیاری)</label>
                            <input type="text" name="title" class="form-control" maxlength="150">
                        </div>

                        <div class="mb-3">
                            <label class="form-label small">متن نظر</label>
                            <textarea name="body" class="form-control" rows="5" required minlength="10" maxlength="2000"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">ثبت نظر</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const stars = document.querySelectorAll('.bs-rating-star');
    const input = document.getElementById('ratingInput');
    stars.forEach(function (star) {
        star.addEventListener('click', function () {
            const value = parseInt(star.dataset.value, 10);
            input.value = value;
            stars.forEach(function (s) {
                s.classList.toggle('fa-solid', parseInt(s.dataset.value, 10) <= value);
                s.classList.toggle('fa-regular', parseInt(s.dataset.value, 10) > value);
            });
        });
    });
})();
</script>
@endpush
@endsection
