# ماژول Slideshow

ماژول اسلایدشو داینامیک برای صفحه اصلی — قابل مدیریت از پنل ادمین.

## مراحل نصب

### ۱. نصب ماژول از پنل ادمین

به مسیر **ادمین > ماژول‌ها** بروید، ماژول **Slideshow** را پیدا کنید و آن را نصب و فعال کنید.

### ۲. اجرای دستی (در صورت نیاز)

```bash
php artisan migrate
```

### ۳. لینک storage (در صورت استفاده از storage)

```bash
php artisan storage:link
```

---

## ساختار فایل‌ها

```
modules/Slideshow/
├── Config/config.php
├── Database/Migrations/
│   ├── 2024_01_01_000001_create_slides_table.php
│   └── 2024_01_01_000002_create_slideshow_settings_table.php
├── Http/Controllers/
│   ├── Admin/SlideshowAdminController.php
│   ├── Admin/SlideshowSettingController.php
│   └── Front/SlideshowController.php
├── Models/Slide.php
├── Providers/SlideshowServiceProvider.php
├── Resources/views/
│   ├── admin/index.blade.php
│   ├── admin/create.blade.php
│   ├── admin/edit.blade.php
│   ├── admin/settings.blade.php
│   └── front/slideshow.blade.php
├── Routes/
│   ├── admin.php
│   └── web.php
└── module.json
```

---

## نحوه استفاده در صفحه اصلی

در view صفحه اصلی (`resources/views/frontend/home.blade.php`):

```blade
@php
    $slideshowInstalled = \Modules\Slideshow\Models\Slide::isModuleInstalled();
    $slides   = $slideshowInstalled ? \Modules\Slideshow\Models\Slide::active()->ordered()->get() : collect();
    $ssSettings = \Illuminate\Support\Facades\DB::table('slideshow_settings')->pluck('value', 'key');
@endphp

@if($slideshowInstalled && $slides->isNotEmpty())
    @include('slideshow::front.slideshow', ['slides' => $slides, 'settings' => $ssSettings])
@endif
```

---

## مسیرهای ادمین

| مسیر | نام Route | توضیح |
|------|-----------|-------|
| `GET /admin/slideshow` | `admin.slideshow.index` | لیست اسلایدها |
| `GET /admin/slideshow/create` | `admin.slideshow.create` | فرم ایجاد |
| `POST /admin/slideshow` | `admin.slideshow.store` | ذخیره اسلاید |
| `GET /admin/slideshow/{id}/edit` | `admin.slideshow.edit` | فرم ویرایش |
| `PUT /admin/slideshow/{id}` | `admin.slideshow.update` | به‌روزرسانی |
| `DELETE /admin/slideshow/{id}` | `admin.slideshow.destroy` | حذف |
| `GET /admin/slideshow/settings` | `admin.slideshow.settings` | تنظیمات |
| `POST /admin/slideshow/settings/install` | `admin.slideshow.install` | نصب |
| `POST /admin/slideshow/settings/uninstall` | `admin.slideshow.uninstall` | حذف نصب |
| `POST /admin/slideshow/settings/update` | `admin.slideshow.settings.update` | ذخیره تنظیمات |

---

## تنظیمات موجود

| کلید | پیش‌فرض | توضیح |
|------|---------|-------|
| `is_installed` | `1` | ماژول نصب شده |
| `autoplay` | `1` | پخش خودکار |
| `interval` | `5000` | فاصله (ms) |
| `show_arrows` | `1` | نمایش فلش |
| `show_dots` | `1` | نمایش نقاط |
