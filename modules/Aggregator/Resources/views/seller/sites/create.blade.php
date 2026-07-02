@extends('aggregator::seller.layouts.app')

@section('content')
<div class="bg-white rounded-xl shadow-sm p-6 max-w-lg">
    <h2 class="text-lg font-semibold text-gray-900 mb-4">معرفی سایت ووکامرس</h2>

    @if ($errors->any())
        <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-700 text-sm rounded-lg px-4 py-3">
            <ul class="list-disc pr-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('aggregator.sites.store') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm text-gray-600 mb-1">نام سایت</label>
            <input type="text" name="site_name" value="{{ old('site_name') }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required>
        </div>
        <div>
            <label class="block text-sm text-gray-600 mb-1">آدرس سایت (URL)</label>
            <input type="url" name="site_url" value="{{ old('site_url') }}" placeholder="https://example.com"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required>
        </div>
        <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">معرفی سایت</button>
    </form>
</div>
@endsection
