<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * ساخت نقش‌ها، دسترسی‌ها و کاربر super-admin اولیه
     */
    public function run(): void
    {
        // پاک‌سازی cache permission قبل از هر تغییر
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // -------------------------------------------------------------------------
        // دسترسی‌ها
        // -------------------------------------------------------------------------
        $permissions = [
            // پست‌ها
            'view posts',
            'create posts',
            'edit posts',
            'delete posts',
            'publish posts',

            // دسته‌بندی‌ها
            'view categories',
            'create categories',
            'edit categories',
            'delete categories',

            // تگ‌ها
            'view tags',
            'create tags',
            'edit tags',
            'delete tags',

            // کامنت‌ها
            'view comments',
            'approve comments',
            'delete comments',

            // صفحات
            'view pages',
            'create pages',
            'edit pages',
            'delete pages',

            // رسانه
            'upload media',
            'delete media',

            // کاربران
            'view users',
            'create users',
            'edit users',
            'delete users',

            // تنظیمات
            'manage settings',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // -------------------------------------------------------------------------
        // نقش‌ها و دسترسی‌های هر نقش
        // -------------------------------------------------------------------------

        // super-admin: همه دسترسی‌ها بدون محدودیت
        $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions(Permission::all());

        // admin: همه دسترسی‌ها
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->syncPermissions(Permission::all());

        // editor: پست، دسته، تگ، کامنت، صفحه، رسانه — بدون مدیریت کاربر و تنظیمات
        $editor = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);
        $editor->syncPermissions([
            'view posts', 'create posts', 'edit posts', 'delete posts', 'publish posts',
            'view categories', 'create categories', 'edit categories', 'delete categories',
            'view tags', 'create tags', 'edit tags', 'delete tags',
            'view comments', 'approve comments', 'delete comments',
            'view pages', 'create pages', 'edit pages', 'delete pages',
            'upload media', 'delete media',
        ]);

        // author: فقط پست‌های خودش و رسانه
        $author = Role::firstOrCreate(['name' => 'author', 'guard_name' => 'web']);
        $author->syncPermissions([
            'view posts', 'create posts', 'edit posts', 'delete posts',
            'upload media',
        ]);

        // subscriber: فقط خواندن (ارسال کامنت از طریق route انجام می‌شود، نه permission)
        $subscriber = Role::firstOrCreate(['name' => 'subscriber', 'guard_name' => 'web']);
        $subscriber->syncPermissions([
            'view posts',
        ]);

        // -------------------------------------------------------------------------
        // کاربر super-admin اولیه (فقط اگر وجود نداشت)
        // -------------------------------------------------------------------------
        if (! User::where('email', 'admin@example.com')->exists()) {
            $user = User::create([
                'name'         => 'Super Admin',
                'display_name' => 'مدیر ارشد',
                'email'        => 'admin@example.com',
                'password'     => Hash::make('password'),
                'is_active'    => true,
            ]);

            $user->assignRole('super-admin');

            $this->command->info('کاربر super-admin ساخته شد: admin@example.com / password');
        } else {
            $this->command->info('کاربر super-admin از قبل موجود است.');
        }

        $this->command->info('نقش‌ها و دسترسی‌ها با موفقیت ساخته شدند.');
        $this->command->table(
            ['نقش', 'تعداد دسترسی'],
            Role::with('permissions')->get()->map(fn ($r) => [
                $r->name,
                $r->permissions->count(),
            ])->toArray()
        );
    }
}
