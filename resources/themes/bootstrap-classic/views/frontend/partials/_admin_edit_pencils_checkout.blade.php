{{-- دکمه‌ی مداد ویرایش مراحل «تسویه‌حساب» (فقط ادمین) — تنظیمات فرم در صفحه‌ی shop-checkout، «مراحل» در تنظیمات بایگانی --}}
@include('frontend.partials._admin_edit_pencils', [
    'bsEditSettingsPage' => 'shop-checkout',
    'bsEditMap' => [
        ['#bsCheckoutSteps', 'مراحل تسویه', 'pbcShopCheckoutSteps', null, 'shop-archive-settings'],
        ['#bsFieldCompany', 'نام شرکت', 'pbcShopCheckoutCompanyBtn', null],
        ['#bsFieldPhone', 'شماره تماس', 'pbcShopCheckoutPhoneBtn', null],
        ['#bsFieldAddress2', 'ادامه‌ی آدرس', 'pbcShopCheckoutAddress2Btn', null],
        ['.bs-req-star', 'ستاره‌ی فیلد اجباری', 'pbcShopCheckoutHighlightRequired', null],
        ['#bsPrivacyBlock', 'حریم خصوصی', 'pbcShopCheckoutPrivacyText', null],
        ['#bsTermsBlock', 'قوانین و شرایط', 'pbcShopCheckoutTermsText', null],
        ['.bs-pay-coupon', 'کد تخفیف', null, 'shop-more-payment-coupon'],
        ['.bs-msg', 'پیام', null, 'shop-more-message']
    ],
])
