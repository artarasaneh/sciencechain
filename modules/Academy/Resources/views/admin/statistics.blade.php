@extends('admin.layouts.app')

@section('title', 'آمار '.$course->title)
@section('page-title', 'آمار '.$course->title)

@section('content')
    <a class="text-sm text-blue-700 hover:underline" href="{{ route('admin.academy.courses.index') }}">همهٔ دوره‌ها</a>
    <dl class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach([
            'دانشجویان' => $course->students_count,
            'تکمیل دوره با دسترسی فعال' => $completed,
            'سفارش‌های پرداخت‌شده' => $course->sales_count,
            'درآمد سفارش‌های پرداخت‌شده' => \Modules\Academy\Support\CoursePrice::format($course->revenue_rials, 'IRR'),
        ] as $label => $value)
            <div class="rounded-xl border border-gray-200 bg-white p-4">
                <dt class="text-sm text-gray-600">{{ $label }}</dt>
                <dd class="mt-2 text-lg font-semibold">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
    <a class="mt-4 inline-block text-sm text-blue-700 hover:underline" href="{{ route('admin.academy.orders.index', ['course' => $course->id]) }}">مشاهدهٔ سفارش‌های دوره</a>
@endsection
