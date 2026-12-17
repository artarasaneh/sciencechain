@extends('frontend.layouts.theme')

@section('title', 'خریدهای آموزشی من')
@section('content')
<div class="container py-4">
    <h1 class="h4">خریدهای آموزشی من</h1>
    <div class="list-group">
        @forelse($orders as $order)
            <a class="list-group-item list-group-item-action" href="{{ route('academy.orders.show', $order) }}">
                {{ $order->course->title }} · {{ \Modules\Academy\Support\CoursePrice::format($order->amount, $order->currency) }}
                · {{ __('academy::orders.' . $order->status) }}
            </a>
        @empty
            <div class="list-group-item">خریدی ثبت نشده است.</div>
        @endforelse
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
</div>
@endsection
