@extends('frontend.layouts.app')

@section('title', 'تسویه‌حساب — آدرس تحویل')

@section('content')
<div class="block-header block-header--has-breadcrumb block-header--has-title">
    <div class="container">
        <div class="block-header__body">
            <nav class="breadcrumb block-header__breadcrumb" aria-label="breadcrumb">
                <ol class="breadcrumb__list">
                    <li class="breadcrumb__item breadcrumb__item--parent">
                        <a href="{{ route('home') }}" class="breadcrumb__item-link">خانه</a>
                    </li>
                    <li class="breadcrumb__item breadcrumb__item--parent">
                        <a href="{{ route('shop.cart.index') }}" class="breadcrumb__item-link">سبد خرید</a>
                    </li>
                    <li class="breadcrumb__item breadcrumb__item--active">
                        <a href="{{ route('shop.checkout.address') }}" class="breadcrumb__item-link">تسویه‌حساب</a>
                    </li>
                </ol>
            </nav>
            <h1 class="block-header__title">تسویه‌حساب</h1>
        </div>
    </div>
</div>

<div class="block">
    <div class="container container--max--xl">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-8 col-xl-7">

                @include('shop::front.checkout._progress', ['step' => 1])

                <form method="POST" action="{{ route('shop.checkout.address.post') }}"
                      x-data="{ mode: '{{ $addresses->isEmpty() ? 'new' : 'existing' }}' }">
                    @csrf

                    @if($addresses->isNotEmpty())
                        <div class="card mb-4">
                            <div class="card-header"><h5>آدرس‌های ذخیره‌شده</h5></div>
                            <div class="card-divider"></div>
                            <div class="card-body card-body--padding--2">
                                @foreach($addresses as $address)
                                    <label class="d-flex align-items-start mb-3 pb-3" style="gap:.75rem;cursor:pointer;{{ ! $loop->last ? 'border-bottom:1px solid #f0f0f0' : '' }}">
                                        <span class="input-radio">
                                            <span class="input-radio__body">
                                                <input class="input-radio__input" type="radio" name="address_id"
                                                       value="{{ $address->id }}"
                                                       @click="mode = 'existing'"
                                                       {{ $address->is_default ? 'checked' : '' }}>
                                                <span class="input-radio__circle"></span>
                                            </span>
                                        </span>
                                        <span class="flex-grow-1">
                                            <span class="d-block fw-bold">{{ $address->title }} — {{ $address->receiver_name }}</span>
                                            <span class="d-block text-muted" style="font-size:.85rem">{{ $address->short_address }}</span>
                                            <span class="d-block text-muted" style="font-size:.8rem">{{ $address->phone }}</span>
                                        </span>
                                    </label>
                                @endforeach

                                <button type="button" @click="mode = 'new'" class="btn btn-secondary btn-sm">
                                    + افزودن آدرس جدید
                                </button>
                            </div>
                        </div>
                    @endif

                    <div x-show="mode === 'new'" class="card mb-4">
                        <div class="card-header"><h5>آدرس جدید</h5></div>
                        <div class="card-divider"></div>
                        <div class="card-body card-body--padding--2">
                            <input type="hidden" name="address_action" value="new">

                            <div class="row no-gutters">
                                <div class="col-12 col-md-6">
                                    <div class="form-group">
                                        <label>عنوان آدرس <span class="text-danger">*</span></label>
                                        <input type="text" name="title" placeholder="مثلاً: خانه، محل کار" class="form-control">
                                        @error('title') <div class="text-danger" style="font-size:.8rem">{{ $message }}</div> @enderror
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="form-group">
                                        <label>نام گیرنده <span class="text-danger">*</span></label>
                                        <input type="text" name="receiver_name" value="{{ auth()->user()->name }}" class="form-control">
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="form-group">
                                        <label>شماره تلفن <span class="text-danger">*</span></label>
                                        <input type="text" name="phone" placeholder="09xxxxxxxxx" class="form-control" dir="ltr">
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="form-group">
                                        <label>کد پستی</label>
                                        <input type="text" name="postal_code" maxlength="10" class="form-control" dir="ltr">
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="form-group">
                                        <label>استان <span class="text-danger">*</span></label>
                                        <input type="text" name="province" class="form-control">
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="form-group">
                                        <label>شهر <span class="text-danger">*</span></label>
                                        <input type="text" name="city" class="form-control">
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group mb-0">
                                        <label>آدرس دقیق <span class="text-danger">*</span></label>
                                        <textarea name="address" rows="2" class="form-control"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-xl btn-block">
                        ادامه — انتخاب روش ارسال
                    </button>
                </form>

            </div>
        </div>
    </div>
</div>
<div class="block-space block-space--layout--before-footer"></div>
@endsection
