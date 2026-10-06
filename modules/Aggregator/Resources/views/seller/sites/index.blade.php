@extends('aggregator::seller.layouts.app')

@section('seller-content')
<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('aggregator.sites.create') }}" class="btn btn-primary btn-sm">+ معرفی سایت جدید</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>نام سایت</th>
                    <th>آدرس</th>
                    <th>site_id</th>
                    <th>وضعیت</th>
                    <th>آخرین sync</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sites as $site)
                <tr>
                    <td>{{ $site->site_name }}</td>
                    <td class="text-muted">{{ $site->site_url }}</td>
                    <td><code>{{ $site->site_id }}</code></td>
                    <td><span class="badge badge-light">{{ $site->status }}</span></td>
                    <td class="text-muted">{{ $site->last_synced_at?->diffForHumans() ?? '—' }}</td>
                    <td class="d-flex align-items-center" style="gap:.75rem">
                        <a href="{{ route('aggregator.sites.products.index', $site) }}" class="small">مدیریت محصولات</a>
                        <form method="POST" action="{{ route('aggregator.sites.regenerate-key', $site) }}"
                              onsubmit="return confirm('کلید فعلی بلافاصله غیرفعال می‌شود. ادامه می‌دهید؟')">
                            @csrf
                            <button type="submit" class="btn btn-link btn-sm p-0 small">چرخش کلید</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">هنوز سایتی معرفی نکرده‌اید.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
