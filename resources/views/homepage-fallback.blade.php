{{--
    فاز ۰۸، بخش C — جایگزین موقت homepage برای وقتی که هیچ‌کدام از Shop و
    Aggregator فعال نیستند. صاحب سایت بعداً یک طرح واقعی «صفحه شرکتی»
    می‌دهد — تعویض آن فقط با جایگزین کردن محتوای همین یک فایل انجام
    می‌شود؛ به هیچ تغییری در HomepageResolver، routing، یا منطق Shop/
    Aggregator نیاز نیست.
--}}
@extends('frontend.layouts.theme')

@section('title', config('app.name'))

@section('content')
            <div class="block">
                <div class="container">
                    <div class="text-center py-10">
                        <h1 class="block-header__title">{{ config('app.name') }}</h1>
                        <p class="text-gray-500 mt-4">
                            در حال حاضر محصولی برای نمایش پیکربندی نشده است.
                        </p>
                    </div>
                </div>
            </div>
@endsection
