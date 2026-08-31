@extends('frontend.layouts.app')

@section('title', 'سوالات متداول | ' . config('app.name'))

@section('page-content')
<div class="block-header block-header--has-breadcrumb block-header--has-title">
    <div class="container">
        <div class="block-header__body">
            <nav class="breadcrumb block-header__breadcrumb" aria-label="breadcrumb">
                <ol class="breadcrumb__list">
                    <li class="breadcrumb__item breadcrumb__item--parent">
                        <a href="{{ route('home') }}" class="breadcrumb__item-link">خانه</a>
                    </li>
                    <li class="breadcrumb__item breadcrumb__item--active">
                        <a href="{{ route('faq') }}" class="breadcrumb__item-link">سوالات متداول</a>
                    </li>
                </ol>
            </nav>
            <h1 class="block-header__title">سوالات متداول</h1>
        </div>
    </div>
</div>

<div class="block faq">
    <div class="container container--max--xl">

        <div class="faq__section">
            <h3 class="faq__section-title">ارسال</h3>
            <div class="faq__section-body">
                <div class="faq__question">
                    <h5 class="faq__question-title">هزینه و روش ارسال چطور مشخص می‌شود؟</h5>
                    <div class="faq__question-answer">
                        <div class="typography">
                            <p>
                                بعد از ثبت آدرس تحویل در مرحله‌ی «روش ارسال» تسویه‌حساب، روش‌های ارسال موجود
                                به‌همراه هزینه‌ی دقیق هر کدام (متناسب با آدرس و سبد خرید شما) نمایش داده می‌شود
                                و پیش از پرداخت می‌توانید یکی را انتخاب کنید.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="faq__question">
                    <h5 class="faq__question-title">وارد کردن کد پستی الزامی است؟</h5>
                    <div class="faq__question-answer">
                        <div class="typography">
                            <p>خیر، کد پستی اختیاری است؛ اما وارد کردن آن به تحویل دقیق‌تر و سریع‌تر مرسوله کمک می‌کند.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="faq__section">
            <h3 class="faq__section-title">پرداخت</h3>
            <div class="faq__section-body">
                <div class="faq__question">
                    <h5 class="faq__question-title">چه روش‌های پرداختی پشتیبانی می‌شود؟</h5>
                    <div class="faq__question-answer">
                        <div class="typography">
                            <p>
                                پرداخت آنلاین از طریق درگاه بانکی، یا پرداخت آفلاین با انتقال بانکی و آپلود تصویر رسید
                                (که پس از بررسی توسط ادمین تأیید می‌شود) — هر دو در مرحله‌ی پایانی تسویه‌حساب قابل انتخاب هستند.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="faq__question">
                    <h5 class="faq__question-title">کد تخفیف را کجا وارد کنم؟</h5>
                    <div class="faq__question-answer">
                        <div class="typography">
                            <p>در مرحله‌ی «کد تخفیف» تسویه‌حساب، یا مستقیماً داخل سبد خرید، می‌توانید کد تخفیف خود را وارد و اعمال کنید.</p>
                        </div>
                    </div>
                </div>
                <div class="faq__question">
                    <h5 class="faq__question-title">اگر پرداخت ناموفق باشد، مبلغ کسر می‌شود؟</h5>
                    <div class="faq__question-answer">
                        <div class="typography">
                            <p>خیر، در صورت ناموفق بودن یا لغو پرداخت، هیچ مبلغی از حساب شما کسر نمی‌شود و می‌توانید دوباره تلاش کنید.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="faq__section">
            <h3 class="faq__section-title">سفارش‌ها و مرجوعی</h3>
            <div class="faq__section-body">
                <div class="faq__question">
                    <h5 class="faq__question-title">چطور وضعیت سفارش خود را پیگیری کنم؟</h5>
                    <div class="faq__question-answer">
                        <div class="typography">
                            <p>
                                پس از ورود به حساب کاربری، از بخش
                                <a href="{{ route('shop.orders.index') }}">سفارش‌های من</a>
                                می‌توانید وضعیت و جزئیات تمام سفارش‌های خود را مشاهده کنید.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="faq__question">
                    <h5 class="faq__question-title">امکان مرجوع کردن کالا وجود دارد؟</h5>
                    <div class="faq__question-answer">
                        <div class="typography">
                            <p>بله، درخواست مرجوعی کالا از بخش «مرجوعی‌ها» در حساب کاربری شما قابل ثبت و پیگیری است.</p>
                        </div>
                    </div>
                </div>
                <div class="faq__question">
                    <h5 class="faq__question-title">اگر سوال دیگری داشته باشم چه کنم؟</h5>
                    <div class="faq__question-answer">
                        <div class="typography">
                            <p>
                                از طریق صفحه‌ی <a href="{{ route('page.show', 'contact') }}">تماس با ما</a>
                                می‌توانید با تیم پشتیبانی در ارتباط باشید.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
<div class="block-space block-space--layout--before-footer"></div>
@endsection
