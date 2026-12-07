<?php

use App\Models\User;
use App\Support\LegacyPasswords;

/**
 * حساب غیرفعال (is_active = false) نه وارد می‌شود، نه نشست بازش ادامه پیدا می‌کند — ۲۰۲۶-۱۲-۰۷.
 */
test('an inactive user cannot log in with the right password', function () {
    $user = User::factory()->create(['is_active' => false]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => __('auth.inactive')]);

    $this->assertGuest();
});

test('a wrong password on an inactive account gets the generic message', function () {
    $user = User::factory()->create(['is_active' => false]);

    $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->assertGuest();
});

test('a refused inactive login still counts toward the rate limit', function () {
    $user = User::factory()->create(['is_active' => false]);

    foreach (range(1, 5) as $_) {
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->not->toBe(__('auth.inactive'));
});

test('an inactive WordPress-hash user is refused and the hash is left alone', function () {
    // بردار آزمون عمومی phpass: رمز test12345
    $wrapped = LegacyPasswords::wrap('$P$9IQRaTwmfeRo7ud9Fh4E2PdI0S3r.L0', 4);
    $user = User::factory()->create(['is_active' => false]);
    User::whereKey($user->id)->update(['password' => $wrapped]);

    $this->post('/login', ['email' => $user->email, 'password' => 'test12345'])
        ->assertSessionHasErrors(['email' => __('auth.inactive')]);

    $this->assertGuest();
    expect(User::whereKey($user->id)->value('password'))->toBe($wrapped);
});

test('a signed-in user who gets deactivated is signed out on the next page', function () {
    $user = User::factory()->create(['remember_token' => 'remember-before']);

    $this->actingAs($user)->get('/')->assertOk();

    $user->forceFill(['is_active' => false])->save();

    $this->get('/')
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => __('auth.inactive')]);

    $this->assertGuest();
    // «مرا به خاطر بسپار» همه‌ی دستگاه‌ها هم باطل شد
    expect($user->fresh()->remember_token)->not->toBe('remember-before');
});

test('a deactivated user gets 401 on a JSON request', function () {
    $user = User::factory()->create(['is_active' => false]);

    $this->actingAs($user)->getJson('/')->assertStatus(401)
        ->assertJson(['message' => __('auth.inactive')]);

    $this->assertGuest();
});

test('an active signed-in user is left alone', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/')->assertOk();
    $this->assertAuthenticatedAs($user);
});
