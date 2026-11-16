<?php

use App\Models\Comment;
use App\Models\NewsletterSubscriber;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Support\SpamGuard;
use Illuminate\Support\Facades\Mail;

/**
 * ضد اسپم فرم‌های عمومی — ۲۰۲۶-۱۱-۱۶.
 *
 * سه لایه: honeypot، تله‌ی زمانی امضاشده، و کپچای ریاضیِ اختیاری.
 * محدودیت نرخ لایه‌ی چهارم است و در تعریف مسیر اعمال می‌شود.
 */
function sgPost(): Post
{
    return Post::create([
        'user_id' => User::factory()->create()->id, 'title' => 'ن', 'slug' => 'sg-' . uniqid(),
        'content' => 'x', 'status' => 'published', 'is_commentable' => true, 'published_at' => now()->subDay(),
    ]);
}

/** مُهر زمانِ معتبرِ «به‌اندازه‌ی کافی قدیمی» (فرم چند ثانیه پیش باز شده) */
function sgGoodTs(): string
{
    return SpamGuard::timestampFor(time() - 30);
}

function sgPayload(Post $post, array $extra = []): array
{
    return array_merge([
        'post_id'             => $post->id,
        'content'             => 'یک دیدگاه کاملاً عادی و به‌اندازه‌ی کافی بلند',
        SpamGuard::TIMESTAMP  => sgGoodTs(),
    ], $extra);
}

// ─── لایه‌ی ۱: honeypot ─────────────────────────────────────────────────────

test('a normal submission goes through', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('comments.store'), sgPayload(sgPost()))
        ->assertSessionHasNoErrors();

    expect(Comment::count())->toBe(1);
});

test('a filled honeypot blocks the comment', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('comments.store'), sgPayload(sgPost(), [SpamGuard::HONEYPOT => 'http://spam.example']))
        ->assertSessionHasErrors('content');

    expect(Comment::count())->toBe(0);
});

// ─── لایه‌ی ۲: تله‌ی زمانی ──────────────────────────────────────────────────

test('a form submitted within a second of opening is treated as a bot', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('comments.store'), sgPayload(sgPost(), [SpamGuard::TIMESTAMP => SpamGuard::timestamp()]))
        ->assertSessionHasErrors('content');

    expect(Comment::count())->toBe(0);
});

test('a tampered or unsigned timestamp is rejected', function () {
    $user = User::factory()->create();

    foreach ([(string) (time() - 60), (time() - 60) . '.deadbeef'] as $bad) {
        $this->actingAs($user)
            ->post(route('comments.store'), sgPayload(sgPost(), [SpamGuard::TIMESTAMP => $bad]))
            ->assertSessionHasErrors('content');
    }

    expect(Comment::count())->toBe(0);
});

test('a timestamp older than a day is rejected so a stamp cannot be replayed forever', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('comments.store'), sgPayload(sgPost(), [SpamGuard::TIMESTAMP => SpamGuard::timestampFor(time() - 90000)]))
        ->assertSessionHasErrors('content');

    expect(Comment::count())->toBe(0);
});

test('a missing timestamp is tolerated so old cached forms keep working', function () {
    $payload = sgPayload(sgPost());
    unset($payload[SpamGuard::TIMESTAMP]);

    $this->actingAs(User::factory()->create())->post(route('comments.store'), $payload)
        ->assertSessionHasNoErrors();

    expect(Comment::count())->toBe(1);
});

// ─── لایه‌ی ۳: کپچا ────────────────────────────────────────────────────────

test('with the captcha off no answer is needed', function () {
    expect(SpamGuard::captchaEnabled())->toBeFalse();

    $this->actingAs(User::factory()->create())
        ->post(route('comments.store'), sgPayload(sgPost()))
        ->assertSessionHasNoErrors();
});

test('with the captcha on a wrong answer is refused and the right one passes', function () {
    Setting::set('form_captcha_enabled', '1');

    $c = SpamGuard::issueCaptcha();
    [$a, $b] = array_map('intval', explode('+', SpamGuard::toLatinDigits(str_replace(['=', '؟', ' '], '', $c['question']))));

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('comments.store'), sgPayload(sgPost(), ['captcha_id' => $c['id'], 'captcha_answer' => $a + $b + 1]))
        ->assertSessionHasErrors('captcha_answer');
    expect(Comment::count())->toBe(0);

    $c2 = SpamGuard::issueCaptcha();
    [$x, $y] = array_map('intval', explode('+', SpamGuard::toLatinDigits(str_replace(['=', '؟', ' '], '', $c2['question']))));

    $this->actingAs($user)
        ->post(route('comments.store'), sgPayload(sgPost(), ['captcha_id' => $c2['id'], 'captcha_answer' => $x + $y]))
        ->assertSessionHasNoErrors();
    expect(Comment::count())->toBe(1);
});

test('a captcha answer typed with Persian digits is accepted', function () {
    Setting::set('form_captcha_enabled', '1');

    $c = SpamGuard::issueCaptcha();
    [$a, $b] = array_map('intval', explode('+', SpamGuard::toLatinDigits(str_replace(['=', '؟', ' '], '', $c['question']))));
    $fa = \App\Support\JalaliDate::faDigits((string) ($a + $b));

    $this->actingAs(User::factory()->create())
        ->post(route('comments.store'), sgPayload(sgPost(), ['captcha_id' => $c['id'], 'captcha_answer' => $fa]))
        ->assertSessionHasNoErrors();

    expect(Comment::count())->toBe(1);
});

test('each captcha works only once', function () {
    Setting::set('form_captcha_enabled', '1');

    $c = SpamGuard::issueCaptcha();
    [$a, $b] = array_map('intval', explode('+', SpamGuard::toLatinDigits(str_replace(['=', '؟', ' '], '', $c['question']))));
    $user = User::factory()->create();
    $answer = ['captcha_id' => $c['id'], 'captcha_answer' => $a + $b];

    $this->actingAs($user)->post(route('comments.store'), sgPayload(sgPost(), $answer))->assertSessionHasNoErrors();
    $this->actingAs($user)->post(route('comments.store'), sgPayload(sgPost(), $answer))->assertSessionHasErrors('captcha_answer');

    expect(Comment::count())->toBe(1);
});

// ─── بقیه‌ی فرم‌ها ─────────────────────────────────────────────────────────

test('a honeypotted newsletter signup looks successful but stores nothing', function () {
    $this->postJson(route('newsletter.subscribe'), [
        'email' => 'bot@example.com', SpamGuard::HONEYPOT => 'x', SpamGuard::TIMESTAMP => sgGoodTs(),
    ])->assertOk()->assertJson(['success' => true]);

    expect(NewsletterSubscriber::count())->toBe(0);
});

test('a real newsletter signup is stored', function () {
    $this->postJson(route('newsletter.subscribe'), ['email' => 'real@example.com', SpamGuard::TIMESTAMP => sgGoodTs()])
        ->assertOk();

    expect(NewsletterSubscriber::count())->toBe(1);
});

test('a honeypotted registration creates no user', function () {
    $this->post(route('register'), [
        'name' => 'ربات', 'email' => 'bot@example.com',
        'password' => 'Password!234', 'password_confirmation' => 'Password!234',
        SpamGuard::HONEYPOT => 'x', SpamGuard::TIMESTAMP => sgGoodTs(),
    ]);

    expect(User::where('email', 'bot@example.com')->exists())->toBeFalse();
});

test('a honeypotted ArtMentor contact form sends no mail', function () {
    Mail::fake();

    $this->postJson('/form-submit', [
        '_to_email' => 'to@example.com', 'name' => 'ربات', 'message' => 'اسپم',
        SpamGuard::HONEYPOT => 'x', SpamGuard::TIMESTAMP => sgGoodTs(),
    ])->assertOk()->assertJson(['success' => true]);

    Mail::assertNothingSent();
})->skip(fn () => ! module_active('art-mentor'), 'ماژول آرت‌منتور فعال نیست');

// ─── لایه‌ی ۴: محدودیت نرخ ─────────────────────────────────────────────────

test('the public routes carry a rate limit', function () {
    $throttled = fn (string $name) => collect(app('router')->getRoutes()->getByName($name)?->gatherMiddleware() ?? [])
        ->contains(fn ($m) => str_starts_with((string) $m, 'throttle:'));

    expect($throttled('comments.store'))->toBeTrue()
        ->and($throttled('newsletter.subscribe'))->toBeTrue();
});
