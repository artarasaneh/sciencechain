@extends('aggregator::seller.layouts.app')

@section('content')
<div class="flex justify-end mb-4">
    <a href="{{ route('aggregator.sites.create') }}"
       class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">+ معرفی سایت جدید</a>
</div>

<div class="bg-white rounded-xl shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-right font-medium text-gray-600">نام سایت</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">آدرس</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">site_id</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">آخرین sync</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($sites as $site)
            <tr>
                <td class="px-4 py-3">{{ $site->site_name }}</td>
                <td class="px-4 py-3 text-gray-500">{{ $site->site_url }}</td>
                <td class="px-4 py-3 font-mono text-xs">{{ $site->site_id }}</td>
                <td class="px-4 py-3">
                    <span class="px-2 py-1 rounded text-xs bg-gray-100">{{ $site->status }}</span>
                </td>
                <td class="px-4 py-3 text-gray-500">{{ $site->last_synced_at?->diffForHumans() ?? '—' }}</td>
                <td class="px-4 py-3 flex gap-3 items-center">
                    <a href="{{ route('aggregator.sites.products.index', $site) }}" class="text-xs text-indigo-600">مدیریت محصولات</a>
                    <form method="POST" action="{{ route('aggregator.sites.regenerate-key', $site) }}"
                          onsubmit="return confirm('کلید فعلی بلافاصله غیرفعال می‌شود. ادامه می‌دهید؟')">
                        @csrf
                        <button class="text-xs text-indigo-600">چرخش کلید</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-400">هنوز سایتی معرفی نکرده‌اید.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
