@extends('frontend.layouts.app')
@section('title', 'آدرس‌های من')

@section('content')
<div class="block-space block-space--layout--after-header"></div>
<div class="block">
    <div class="container container--max--xl" dir="rtl">
        <div class="row">
            @include('shop::front.account._sidebar')

            <div class="col-12 col-lg-9 mt-4 mt-lg-0">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h1 class="h5 mb-0">آدرس‌های من</h1>
                    <button type="button" onclick="document.getElementById('add-form').classList.toggle('d-none')" class="btn btn-primary btn-sm">
                        + آدرس جدید
                    </button>
                </div>

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                {{-- فرم آدرس جدید --}}
                <div id="add-form" class="card d-none mb-4">
                    <div class="card-header"><h5>آدرس جدید</h5></div>
                    <div class="card-divider"></div>
                    <div class="card-body card-body--padding--2">
                        <form method="POST" action="{{ route('shop.account.addresses.store') }}">
                            @csrf
                            <div class="row no-gutters">
                                <div class="col-12 col-lg-7 col-xl-6">
                                    <div class="form-group">
                                        <label>عنوان</label>
                                        <input type="text" name="title" placeholder="مثلاً: خانه" required class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label>نام دریافت‌کننده</label>
                                        <input type="text" name="receiver_name" required class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label>تلفن</label>
                                        <input type="text" name="phone" required class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label>استان</label>
                                        <input type="text" name="province" required class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label>شهر</label>
                                        <input type="text" name="city" required class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label>کد پستی</label>
                                        <input type="text" name="postal_code" class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label>آدرس کامل</label>
                                        <textarea name="address" rows="2" required class="form-control"></textarea>
                                    </div>
                                    <div class="form-group form-check">
                                        <input type="checkbox" name="is_default" value="1" id="is_default" class="form-check-input">
                                        <label for="is_default" class="form-check-label">تنظیم به‌عنوان آدرس پیش‌فرض</label>
                                    </div>
                                    <div class="form-group mb-0">
                                        <button type="submit" class="btn btn-primary mt-3">ذخیره آدرس</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- لیست آدرس‌ها --}}
                <div class="row">
                    @forelse($addresses as $address)
                    <div class="col-12 col-md-6 mb-4">
                        <div class="addresses-list__item card address-card h-100">
                            @if($address->is_default)
                                <div class="address-card__badge tag-badge tag-badge--theme">پیش‌فرض</div>
                            @endif
                            <div class="address-card__body">
                                <div class="address-card__name">{{ $address->title }}</div>
                                <div class="address-card__row">
                                    {{ $address->province }}، {{ $address->city }}<br>
                                    {{ $address->address }}
                                    @if($address->postal_code)<br>کد پستی: {{ $address->postal_code }}@endif
                                </div>
                                <div class="address-card__row">
                                    <div class="address-card__row-title">گیرنده</div>
                                    <div class="address-card__row-content">{{ $address->receiver_name }}</div>
                                </div>
                                <div class="address-card__row">
                                    <div class="address-card__row-title">تلفن</div>
                                    <div class="address-card__row-content">{{ $address->phone }}</div>
                                </div>
                                <div class="address-card__footer d-flex" style="gap:1rem">
                                    <a href="#" onclick="event.preventDefault(); document.getElementById('edit-form-{{ $address->id }}').classList.toggle('d-none')">ویرایش</a>
                                    @if(!$address->is_default)
                                    <a href="#" onclick="event.preventDefault(); document.getElementById('default-form-{{ $address->id }}').submit()">تنظیم پیش‌فرض</a>
                                    @endif
                                    <a href="#" onclick="event.preventDefault(); document.getElementById('destroy-form-{{ $address->id }}').submit()">حذف</a>
                                </div>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('shop.account.addresses.default', $address) }}" id="default-form-{{ $address->id }}" class="d-none">@csrf</form>
                        <form method="POST" action="{{ route('shop.account.addresses.destroy', $address) }}" id="destroy-form-{{ $address->id }}" class="d-none">@csrf @method('DELETE')</form>

                        {{-- فرم ویرایش --}}
                        <div id="edit-form-{{ $address->id }}" class="card d-none mt-2">
                            <div class="card-body card-body--padding--2">
                                <form method="POST" action="{{ route('shop.account.addresses.update', $address) }}">
                                    @csrf @method('PATCH')
                                    <div class="form-group">
                                        <label>عنوان</label>
                                        <input type="text" name="title" value="{{ $address->title }}" required class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label>نام دریافت‌کننده</label>
                                        <input type="text" name="receiver_name" value="{{ $address->receiver_name }}" required class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label>تلفن</label>
                                        <input type="text" name="phone" value="{{ $address->phone }}" required class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label>استان</label>
                                        <input type="text" name="province" value="{{ $address->province }}" required class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label>شهر</label>
                                        <input type="text" name="city" value="{{ $address->city }}" required class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label>کد پستی</label>
                                        <input type="text" name="postal_code" value="{{ $address->postal_code }}" class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label>آدرس کامل</label>
                                        <textarea name="address" rows="2" required class="form-control">{{ $address->address }}</textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm mt-2">ذخیره ویرایش</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body text-center text-muted py-5">هیچ آدرسی ثبت نشده است.</div>
                        </div>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
<div class="block-space block-space--layout--before-footer"></div>
@endsection
