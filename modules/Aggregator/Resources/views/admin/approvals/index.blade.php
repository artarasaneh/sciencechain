@extends('admin.layouts.app')
@section('title', 'سایت‌های Aggregator')

@section('content')
<div class="p-6 space-y-5">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">سایت‌های متصل‌شده</h1>
        <a href="{{ route('admin.aggregator.merge-requests.index') }}" class="text-sm text-indigo-600">
            درخواست‌های اتصال محصول (تطبیق فروشندگان) &larr;
        </a>
    </div>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm rounded-lg px-4 py-3">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-700 text-sm rounded-lg px-4 py-3">
            {{ session('error') }}
        </div>
    @endif

    {{-- تب‌های وضعیت --}}
    <div class="flex gap-2 text-sm flex-wrap">
        @foreach([
            'pending_connection'       => ['label' => 'در انتظار اتصال', 'color' => 'gray'],
            'connected_pending_review' => ['label' => 'در انتظار بررسی', 'color' => 'amber'],
            'active'                   => ['label' => 'فعال', 'color' => 'emerald'],
            'rejected'                 => ['label' => 'رد شده', 'color' => 'rose'],
            'disconnected'             => ['label' => 'قطع‌شده', 'color' => 'gray'],
        ] as $s => $meta)
        <a href="{{ request()->fullUrlWithQuery(['status' => $s]) }}"
           class="px-4 py-2 rounded-lg {{ request('status') === $s ? "bg-{$meta['color']}-600 text-white" : 'bg-white text-gray-600 border border-gray-200' }}">
            {{ $meta['label'] }}
            <span class="text-xs">({{ $counts[$s] ?? 0 }})</span>
        </a>
        @endforeach
        <a href="{{ route('admin.aggregator.sites.index') }}"
           class="px-4 py-2 rounded-lg {{ !request('status') ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600 border border-gray-200' }}">
            همه
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">سایت</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">فروشنده</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">نسخه پلاگین</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">آخرین sync</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($sites as $site)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3">
                        <p class="font-medium text-gray-900">
                            {{ $site->site_name }}
                            @if ($site->is_primary_store)
                                <span class="px-2 py-0.5 rounded-full text-xs bg-indigo-100 text-indigo-700">فروشگاه اصلی</span>
                            @endif
                        </p>
                        <p class="text-xs text-gray-500">{{ $site->site_url }}</p>
                    </td>
                    <td class="px-4 py-3">
                        @if ($site->connection_type === 'manual')
                            <span class="text-xs text-gray-400">— مدیریت مستقیم توسط ادمین —</span>
                        @else
                            {{ $site->user->name }} ({{ $site->user->email }})
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 rounded text-xs bg-gray-100">{{ $site->status }}</span>
                    </td>
                    <td class="px-4 py-3">{{ $site->plugin_version ?? '—' }}</td>
                    <td class="px-4 py-3 text-gray-500">{{ $site->last_synced_at?->diffForHumans() ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.aggregator.sites.show', $site) }}"
                           class="text-indigo-600 text-xs font-medium">مشاهده محصولات</a>
                        @if ($site->connection_type === 'manual')
                            <a href="{{ route('admin.aggregator.manual-products.index', $site) }}"
                               class="text-indigo-600 text-xs font-medium block mt-1">مدیریت محصولات (دستی)</a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-6 text-center text-gray-400">سایتی یافت نشد.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $sites->links() }}
</div>
@endsection
