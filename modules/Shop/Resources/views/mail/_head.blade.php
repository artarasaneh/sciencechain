{{-- سر و استایل مشترک ایمیل‌های فروشگاه. جهت و زبان از زبان جاریِ ارسال می‌آید (نه ثابت rtl/fa)،
     چون ایمیل در زبان خودِ مشتری فرستاده می‌شود. --}}
@php
    $mailLocale = $locale ?? app()->getLocale();
    $mailDir = $dir ?? 'rtl';
@endphp
<!DOCTYPE html><html dir="{{ $mailDir }}" lang="{{ $mailLocale }}"><head><meta charset="UTF-8">
<style>body{font-family:Tahoma,Arial,sans-serif;background:#f4f4f4;margin:0;padding:20px;direction:{{ $mailDir }}}.container{max-width:560px;margin:0 auto;background:white;border-radius:12px;overflow:hidden}.header{background:#4f46e5;color:white;padding:28px 32px;text-align:center}.body{padding:32px}.row{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f0f0f0;font-size:13px}.label{color:#6b7280}.value{font-weight:600;color:#111827}.footer{background:#f9fafb;padding:16px 32px;text-align:center;font-size:12px;color:#9ca3af}.tracking{background:#ecfeff;border-radius:10px;padding:16px;text-align:center;margin:16px 0}.badge{display:inline-block;background:#eef2ff;color:#4338ca;border-radius:999px;padding:6px 14px;font-size:13px;font-weight:600}.btn{display:inline-block;margin-top:16px;background:#4f46e5;color:#fff;text-decoration:none;padding:10px 20px;border-radius:8px;font-size:14px}</style>
</head><body>
