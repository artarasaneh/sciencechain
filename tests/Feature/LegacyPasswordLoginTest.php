<?php

use App\Models\User;
use App\Support\LegacyPasswords;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// ورود کاربران منتقل‌شده از وردپرس با هش قبلی‌شان — App\Support\LegacyPasswords + App\Auth\LegacyAwareUserProvider.
// بردارهای آزمون از منبع مستقل آمده‌اند، نه از پیاده‌سازی خودمان:
// - Openwall phpass (test.php): هش قابل‌حمل درست برای 'test12345'
// - نمونه‌هش‌های hashcat (حالت ۴۰۰، phpass): 'hashcat'
// - passlib 1.7.4 با rounds=13 (یعنی 'B'، پیش‌فرض وردپرس) و نمک دلخواه: lpwPassword()

/**
 * رمز کاربر آزمایشی وردپرسی (فاصله‌ی وسطش عمدی است؛ trim فقط دو سر را برمی‌دارد).
 *
 * @return string
 */
function lpwPassword(): string
{
    return 'Ch@in-pass 2024';
}

/**
 * هش phpass وردپرس ('B' = ۲^۱۳ تکرار) برای lpwPassword()، ساخته‌شده با passlib.
 *
 * @return string
 */
function lpwPhpassHash(): string
{
    return '$P$BSc1enceCOZCX3eKu7bclhFlBJA/yd1';
}

/**
 * هش قالب وردپرس ۶.۸ به بعد، دقیقاً مثل wp_hash_password(): '$wp' + bcrypt(base64(HMAC-SHA384)).
 *
 * @param  string  $password
 * @return string
 */
function lpwWpBcryptHash(string $password): string
{
    $prehashed = base64_encode(hash_hmac('sha384', trim($password), 'wp-sha384', true));

    return '$wp' . password_hash($prehashed, PASSWORD_BCRYPT, ['cost' => 4]);
}

/**
 * کاربری با هش قدیمی؛ با کوئری خام، چون cast `hashed` رشته‌ی `$P$` را دوباره هش می‌کرد.
 *
 * @param  string  $hash
 * @return \App\Models\User
 */
function lpwUser(string $hash): User
{
    $user = User::factory()->create();
    DB::table('users')->where('id', $user->id)->update(['password' => $hash]);

    return $user->fresh();
}

test('known phpass vectors verify and wrong passwords do not', function () {
    expect(LegacyPasswords::check('test12345', '$P$9IQRaTwmfeRo7ud9Fh4E2PdI0S3r.L0'))->toBeTrue()
        ->and(LegacyPasswords::check('test12346', '$P$9IQRaTwmfeRo7ud9Fh4E2PdI0S3r.L0'))->toBeFalse()
        ->and(LegacyPasswords::check('hashcat', '$P$984478476IagS59wHZvyQMArzfx58u.'))->toBeTrue()
        ->and(LegacyPasswords::check('Hashcat', '$P$984478476IagS59wHZvyQMArzfx58u.'))->toBeFalse()
        ->and(LegacyPasswords::check(lpwPassword(), lpwPhpassHash()))->toBeTrue()
        ->and(LegacyPasswords::check('Ch@in-pass2024', lpwPhpassHash()))->toBeFalse();
});

test('surrounding spaces are trimmed like WordPress, inner ones are not', function () {
    expect(LegacyPasswords::check('  ' . lpwPassword() . "\t", lpwPhpassHash()))->toBeTrue()
        ->and(LegacyPasswords::normalize(' a b '))->toBe('a b');
});

test('WordPress 6.8 $wp$ hashes verify', function () {
    $hash = lpwWpBcryptHash(lpwPassword());

    expect(LegacyPasswords::isLegacy($hash))->toBeTrue()
        ->and(LegacyPasswords::check(lpwPassword(), $hash))->toBeTrue()
        ->and(LegacyPasswords::check('wrong', $hash))->toBeFalse();
});

test('malformed and foreign hashes fail closed without throwing', function () {
    expect(LegacyPasswords::isLegacy(Hash::make('x')))->toBeFalse()
        ->and(LegacyPasswords::isLegacy(null))->toBeFalse()
        ->and(LegacyPasswords::check('x', '$P$'))->toBeFalse()
        // نویسه‌ی تکرار بیرون از بازه‌ی ۷ تا ۳۰ ('Z' = ۳۷، '!' اصلاً در الفبا نیست)
        ->and(LegacyPasswords::check('x', '$P$Z' . str_repeat('a', 30)))->toBeFalse()
        ->and(LegacyPasswords::check('x', '$P$!' . str_repeat('a', 30)))->toBeFalse()
        ->and(LegacyPasswords::check('x', '$wp$not-a-hash'))->toBeFalse()
        ->and(LegacyPasswords::check(str_repeat('a', LegacyPasswords::MAX_PASSWORD_BYTES + 1), lpwPhpassHash()))->toBeFalse();
});

test('a WordPress user logs in with the old password and the hash becomes bcrypt', function () {
    $user = lpwUser(lpwPhpassHash());

    $this->post('/login', ['email' => $user->email, 'password' => lpwPassword()])
        ->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
    $stored = DB::table('users')->where('id', $user->id)->value('password');
    expect($stored)->toStartWith('$2y$')
        ->and(Hash::check(lpwPassword(), $stored))->toBeTrue();

    // ورود دوم از مسیر عادی bcrypt
    $this->post('/logout');
    $this->post('/login', ['email' => $user->email, 'password' => lpwPassword()]);
    $this->assertAuthenticatedAs($user);
});

test('a wrong password for a WordPress user is a normal failure, not a 500', function () {
    $user = lpwUser(lpwPhpassHash());

    $this->post('/login', ['email' => $user->email, 'password' => 'not-the-password'])
        ->assertStatus(302)
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(DB::table('users')->where('id', $user->id)->value('password'))->toBe(lpwPhpassHash());
});

test('spaces typed on the first login are not baked into the new hash', function () {
    $user = lpwUser(lpwPhpassHash());

    $this->post('/login', ['email' => $user->email, 'password' => ' ' . lpwPassword() . ' ']);

    $this->assertAuthenticatedAs($user);
    expect(Hash::check(lpwPassword(), DB::table('users')->where('id', $user->id)->value('password')))->toBeTrue();
});

test('a WordPress 6.8 user logs in and is upgraded to plain bcrypt', function () {
    $user = lpwUser(lpwWpBcryptHash(lpwPassword()));

    $this->post('/login', ['email' => $user->email, 'password' => lpwPassword()])
        ->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
    expect(DB::table('users')->where('id', $user->id)->value('password'))->toStartWith('$2y$');
});

test('password confirmation accepts a WordPress hash', function () {
    $user = lpwUser(lpwPhpassHash());

    $this->actingAs($user)
        ->post('/confirm-password', ['password' => lpwPassword()])
        ->assertRedirect()
        ->assertSessionHasNoErrors();
});

test('wrapping keeps the password but removes the weak MD5 digest', function () {
    $wrapped = LegacyPasswords::wrap(lpwPhpassHash(), 4);

    expect($wrapped)->toStartWith(LegacyPasswords::WRAPPED_PREFIX . substr(lpwPhpassHash(), 0, 12))
        ->and(strlen($wrapped))->toBe(77)
        // چکیده‌ی ۲۲ نویسه‌ای phpass (بخشی که با آن رمز حدس زده می‌شود) نباید در هش تازه بماند
        ->and($wrapped)->not->toContain(substr(lpwPhpassHash(), 12))
        ->and(LegacyPasswords::isLegacy($wrapped))->toBeTrue()
        ->and(LegacyPasswords::check(lpwPassword(), $wrapped))->toBeTrue()
        ->and(LegacyPasswords::check(' ' . lpwPassword() . ' ', $wrapped))->toBeTrue()
        ->and(LegacyPasswords::check('Ch@in-pass2024', $wrapped))->toBeFalse()
        ->and(LegacyPasswords::check('test12345', LegacyPasswords::wrap('$P$9IQRaTwmfeRo7ud9Fh4E2PdI0S3r.L0', 4)))->toBeTrue();
});

test('wrap refuses anything but a WordPress phpass hash', function (string $notPhpass) {
    expect(fn () => LegacyPasswords::wrap($notPhpass, 4))->toThrow(InvalidArgumentException::class);
})->with([
    'bcrypt' => ['$2y$04$abcdefghijklmnopqrstuuZ6nC5DMFsJ0g5yGk7d0Ce3mS2C0Wq6.'],
    'already wrapped' => ['$wpb$$P$BSc1enceC$2y$04$abcdefghijklmnopqrstuu'],
    'count out of range' => ['$P$Z' . str_repeat('a', 30)],
    'not in the alphabet' => ['$P$B' . str_repeat('a', 29) . '!'],
    'too short' => ['$P$BSc1enceC'],
]);

test('malformed wrapped hashes fail closed without throwing', function () {
    expect(LegacyPasswords::check('x', LegacyPasswords::WRAPPED_PREFIX))->toBeFalse()
        ->and(LegacyPasswords::check('x', LegacyPasswords::WRAPPED_PREFIX . '$P$BSc1enceC' . 'not-bcrypt'))->toBeFalse()
        // لایه‌ی داخلی باید phpass باشد، نه چیز دیگری
        ->and(LegacyPasswords::check('x', LegacyPasswords::WRAPPED_PREFIX . '$2y$04$abcdefg' . password_hash('x', PASSWORD_BCRYPT, ['cost' => 4])))->toBeFalse();
});

test('a user with a wrapped hash logs in and is upgraded to plain bcrypt', function () {
    $user = lpwUser(LegacyPasswords::wrap(lpwPhpassHash(), 4));

    $this->post('/login', ['email' => $user->email, 'password' => lpwPassword()])
        ->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
    $stored = DB::table('users')->where('id', $user->id)->value('password');
    expect($stored)->toStartWith('$2y$')
        ->and(Hash::check(lpwPassword(), $stored))->toBeTrue();
});
