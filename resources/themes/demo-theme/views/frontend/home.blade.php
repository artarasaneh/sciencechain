{{--
    این فایل عمداً همان مسیر نسبی `frontend/home.blade.php` را دارد که
    resources/views/frontend/home.blade.php دارد — چون ThemeService::applyToViewFinder()
    مسیر resources/themes/{slug}/views را به ابتدای مسیرهای جست‌وجوی Blade اضافه
    می‌کند، وقتی قالب demo-theme فعال باشد، لاراول همین فایل را به‌جای نسخه‌ی
    اصلی resources/views/frontend/home.blade.php پیدا و رندر می‌کند — بدون
    هیچ تغییری در کد کنترلر/روت. این دقیقاً همان چیزی است که «تعویض کامل قالب»
    باید انجام دهد.
--}}
@extends('frontend.layouts.theme')

@section('title', 'قالب نمایشی فعال است | ' . config('app.name'))

@section('content')
<div class="block">
    <div class="container">
        <div style="padding:80px 20px;text-align:center;background:#1a1a2e;color:#fff;border-radius:16px;margin:40px 0;">
            <h1 style="font-size:32px;margin-bottom:16px;">🎨 قالب نمایشی فعال است</h1>
            <p style="font-size:16px;opacity:0.85;max-width:600px;margin:0 auto 24px;">
                این صفحه از یک قالب کاملاً جدا (<code>demo-theme</code>) رندر می‌شود —
                نه از <code>resources/views/frontend/home.blade.php</code> (قالب RedShop).
                این اثبات می‌کند مکانیزم «فعال/غیرفعال‌سازی قالب» از
                <a href="{{ route('admin.themes.index') }}" style="color:#ffd166;">admin/themes</a>
                واقعاً کل صفحه را عوض می‌کند، نه فقط رنگ یا CSS.
            </p>
            <a href="{{ route('shop.index') }}" class="btn btn-primary">مشاهده‌ی فروشگاه</a>
        </div>
    </div>
</div>
@endsection
