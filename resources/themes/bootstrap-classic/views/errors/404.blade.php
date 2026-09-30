@extends('frontend.layouts.app')

@section('title', 'صفحه پیدا نشد | ' . bs_site_title())

@php
    // «عمومی ‹ صفحه خطا ۴۰۴» در پنل پیش‌نمایش زنده‌ی قالب — پیش‌فرض‌ها
    // دقیقاً همون متن قبلیِ هاردکدشده‌ی همین فایل‌ان، پس فعال‌سازی این
    // تنظیم چیزی رو عوض نمی‌کنه مگر کاربر واقعاً متن دلخواه تایپ کنه.
    $bs404Description = \App\Models\Setting::get('bootstrap_theme_page_404_description', 'ممکن است آدرس اشتباه باشد یا این صفحه حذف شده باشد.');
    $bs404ButtonText  = \App\Models\Setting::get('bootstrap_theme_page_404_button_text', 'بازگشت به صفحه اصلی');
@endphp

@section('page-content')
<div class="container py-5 text-center" style="max-width:600px;">
    <div class="display-1 fw-bold text-primary mb-3">۴۰۴</div>
    <h1 class="h4 mb-3">صفحه‌ی موردنظر پیدا نشد</h1>
    <p class="text-muted mb-4" id="bs404Description">{{ $bs404Description }}</p>
    <a href="{{ url('/') }}" class="btn btn-primary" id="bs404ButtonText">{{ $bs404ButtonText }}</a>
</div>
@endsection
