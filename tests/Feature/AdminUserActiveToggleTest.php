<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

/**
 * تیک «حساب کاربری فعال باشد» در فرم کاربر ادمین — ۲۰۲۶-۱۲-۰۷.
 *
 * چک‌باکس تیک‌نخورده هیچ فیلدی نمی‌فرستد و کنترلر نبودِ فیلد را «فعال» می‌خواند، پس فرم هرگز
 * نمی‌توانست کاربری را غیرفعال کند. حالا فرم یک فیلد پنهان «۰» قبل از چک‌باکس دارد.
 */
function activeToggleAdmin(): User
{
    Role::findOrCreate('admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    return $admin;
}

/**
 * داده‌ی معتبر فرم ویرایش برای کاربر داده‌شده، بدون فیلد is_active.
 *
 * @return array<string, mixed>
 */
function activeToggleForm(User $user): array
{
    Role::findOrCreate('subscriber', 'web');

    return [
        'name'  => $user->name,
        'email' => $user->email,
        'role'  => $user->roles->first()?->name ?? 'subscriber',
    ];
}

test('both user forms send 0 when «active» is unticked', function () {
    $admin = activeToggleAdmin();
    $user = User::factory()->create();

    foreach ([route('admin.users.edit', $user), route('admin.users.create')] as $url) {
        $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();
        expect($html)->toMatch('/<input type="hidden" name="is_active" value="0">\s*<input type="checkbox" name="is_active" value="1"/');
    }
});

test('the edit form deactivates a user when the box is unticked', function () {
    $admin = activeToggleAdmin();
    $user = User::factory()->create();

    $this->actingAs($admin)
        ->put(route('admin.users.update', $user), activeToggleForm($user) + ['is_active' => '0'])
        ->assertRedirect(route('admin.users.index'));

    expect($user->fresh()->is_active)->toBeFalse();
});

test('an update without the field keeps the current state instead of activating', function () {
    $admin = activeToggleAdmin();
    $user = User::factory()->create(['is_active' => false]);

    $this->actingAs($admin)
        ->put(route('admin.users.update', $user), activeToggleForm($user))
        ->assertRedirect(route('admin.users.index'));

    expect($user->fresh()->is_active)->toBeFalse();
});

test('the create form can make an inactive user', function () {
    $admin = activeToggleAdmin();
    Role::findOrCreate('subscriber', 'web');

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'کاربر آزمایشی',
        'email' => 'inactive-new@example.test',
        'password' => 'secret1234',
        'password_confirmation' => 'secret1234',
        'role' => 'subscriber',
        'is_active' => '0',
    ])->assertRedirect(route('admin.users.index'));

    expect(User::where('email', 'inactive-new@example.test')->value('is_active'))->toBeFalsy();
});

test('an admin cannot deactivate their own account', function () {
    $admin = activeToggleAdmin();

    $this->actingAs($admin)
        ->from(route('admin.users.edit', $admin))
        ->put(route('admin.users.update', $admin), activeToggleForm($admin) + ['is_active' => '0'])
        ->assertRedirect(route('admin.users.edit', $admin))
        ->assertSessionHasErrors('is_active');

    expect($admin->fresh()->is_active)->toBeTrue();
});

test('a super-admin cannot be deactivated', function () {
    $admin = activeToggleAdmin();
    Role::findOrCreate('super-admin', 'web');
    $owner = User::factory()->create();
    $owner->assignRole('super-admin');

    $this->actingAs($admin)
        ->from(route('admin.users.edit', $owner))
        ->put(route('admin.users.update', $owner), activeToggleForm($owner) + ['is_active' => '0'])
        ->assertSessionHasErrors('is_active');

    expect($owner->fresh()->is_active)->toBeTrue();
});
