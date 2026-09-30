{{-- دکمه‌ی مداد ویرایش صفحات «حساب کاربری» (فقط ادمین) — صفحه‌ی پنل: shop-account-page (فقط کاشی‌های استایل) --}}
@include('frontend.partials._admin_edit_pencils', [
    'bsEditSettingsPage' => 'shop-account-page',
    'bsEditMap' => [
        ['.bs-account-container', 'کانتینر', null, 'shop-account-container'],
        ['.bs-account-content', 'محتوا', null, 'shop-account-content'],
        ['.bs-account-userinfo', 'اطلاعات کاربر', null, 'shop-account-user-info'],
        ['.bs-account-menu .list-group-item', 'منوها', null, 'shop-account-menus'],
        ['.bs-account-icon', 'آیکون‌ها', null, 'shop-account-icons'],
        ['.bs-account-content .pagination .page-link', 'صفحه‌بندی', null, 'shop-account-pagination']
    ],
])
