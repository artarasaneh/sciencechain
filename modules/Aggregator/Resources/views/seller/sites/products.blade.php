@extends('aggregator::seller.layouts.app')

@section('seller-content')
<a href="{{ route('aggregator.sites.index') }}" class="small d-inline-block mb-3">&larr; بازگشت به سایت‌ها</a>

<h2 class="h5 mb-1">محصولات {{ $site->site_name }}</h2>
<p class="small text-muted mb-2">
    فقط محصولاتی که «نمایش عمومی» آن‌ها فعال باشد، در فروشگاه TouchVitrine (
    <a href="{{ route('aggregator.products.index') }}" target="_blank">/products</a>
    ) دیده می‌شوند — البته فقط وقتی وضعیت کل سایت هم «فعال» باشد.
</p>
@if ($site->status !== 'active')
<div class="alert alert-warning mb-3">
    توجه: وضعیت سایت شما در حال حاضر «{{ $site->status }}» است، نه «فعال». حتی اگر محصولات را
    نمایان کنید، تا زمانی که سایت توسط ادمین تایید و فعال نشود، در {{ '/products' }} دیده نمی‌شوند.
</div>
@endif

@if (session('success'))
<div class="alert alert-success mb-3">{{ session('success') }}</div>
@endif

<form method="POST" action="{{ route('aggregator.sites.products.bulk-visibility', $site) }}" id="bulk-form">
    @csrf
    <input type="hidden" name="visible" id="bulk-visible-input" value="1">

    <div class="d-flex align-items-center mb-3" style="gap:.75rem">
        <button type="submit" formaction="{{ route('aggregator.sites.products.bulk-visibility', $site) }}"
                onclick="document.getElementById('bulk-visible-input').value='1'"
                id="bulk-show-btn" disabled class="btn btn-success btn-sm">
            نمایش گروهی
        </button>
        <button type="submit" formaction="{{ route('aggregator.sites.products.bulk-visibility', $site) }}"
                onclick="document.getElementById('bulk-visible-input').value='0'"
                id="bulk-hide-btn" disabled class="btn btn-secondary btn-sm">
            پنهان‌سازی گروهی
        </button>
        <span class="small text-muted" id="bulk-selected-count"></span>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="select-all"></th>
                        <th>تصویر</th>
                        <th>عنوان</th>
                        <th>قیمت</th>
                        <th>نمایش عمومی</th>
                        <th>تطبیق با فروشندگان دیگر</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                    <tr>
                        <td><input type="checkbox" name="product_ids[]" value="{{ $product->id }}" class="row-checkbox"></td>
                        <td>
                            @if ($product->image_url)
                                <img src="{{ $product->image_url }}" style="width:40px;height:40px;object-fit:cover;border-radius:.25rem">
                            @endif
                        </td>
                        <td>{{ $product->title }}</td>
                        <td>{{ number_format($product->price) }} تومان</td>
                        <td>
                            <button type="submit" form="single-toggle-{{ $product->id }}"
                                    class="badge {{ $product->is_visible ? 'badge-success' : 'badge-light' }}" style="border:0;cursor:pointer">
                                {{ $product->is_visible ? '✓ نمایش داده می‌شود' : 'پنهان است' }}
                            </button>
                        </td>
                        <td>
                            @if ($product->canonical_product_id)
                                <span class="small text-muted">متصل است</span>
                            @else
                                <a href="{{ route('aggregator.sites.products.matching.show', [$site, $product]) }}" class="small">بررسی تطبیق</a>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">هنوز محصولی وارد نشده.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</form>

@foreach ($products as $product)
<form method="POST" id="single-toggle-{{ $product->id }}"
      action="{{ route('aggregator.sites.products.toggle-visibility', [$site, $product]) }}" class="d-none">
    @csrf
</form>
@endforeach

<div class="mt-3">
    {{ $products->links() }}
</div>

<script>
    (function () {
        const selectAll = document.getElementById('select-all');
        const rowCheckboxes = () => Array.from(document.querySelectorAll('.row-checkbox'));
        const showBtn = document.getElementById('bulk-show-btn');
        const hideBtn = document.getElementById('bulk-hide-btn');
        const countLabel = document.getElementById('bulk-selected-count');

        function refresh() {
            const checked = rowCheckboxes().filter((c) => c.checked).length;
            showBtn.disabled = checked === 0;
            hideBtn.disabled = checked === 0;
            countLabel.textContent = checked > 0 ? checked + ' محصول انتخاب شده' : '';
        }

        selectAll?.addEventListener('change', () => {
            rowCheckboxes().forEach((c) => { c.checked = selectAll.checked; });
            refresh();
        });

        rowCheckboxes().forEach((c) => c.addEventListener('change', refresh));
        refresh();
    })();
</script>
@endsection
