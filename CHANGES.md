# CHANGES.md

## [Footer Dynamic Settings] - 2026-06-11

### Added
- Controller: `App\Http\Controllers\Admin\FooterSettingController` (index, update)
- Request: `App\Http\Requests\FooterSettingRequest` with validation rules
- View: `resources/views/admin/settings/footer.blade.php`
- Routes: GET/POST `admin/settings/footer` → `admin.settings.footer` / `admin.settings.footer.update`
- AppServiceProvider: shared `$footerSettings` variable to all views via `View::share`

### Modified
- `resources/views/frontend/partials/_footer.blade.php` — replaced static contact block with dynamic `$footerSettings` variables
- `app/Providers/AppServiceProvider.php` — added footer settings share in `boot()`, guarded with `Schema::hasTable` to survive fresh migrations
- `routes/web.php` — added footer settings routes inside the `admin` prefix group

### Reused (no new files needed)
- Migration: `settings` table already existed (`2026_05_28_000007_create_settings_table.php`)
- Model: `App\Models\Setting` already had `get()`/`set()` helpers — used directly instead of creating a separate `SiteSetting` model

### Storage
- Logo stored in: `storage/app/public/footer/`
- Access via: `Storage::url($path)`
- `php artisan storage:link` was already done

### Notes
- Settings keys used: `footer_logo`, `footer_description`, `footer_email`, `footer_phone`, `footer_working_hours`
- Admin panel URL: `/admin/settings/footer`
