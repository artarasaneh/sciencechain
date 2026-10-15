<?php

use App\Models\Post;
use App\Models\User;
use App\Models\Widget;

/**
 * ابزارک «نوشته‌های تازه» (type=recent_posts) — تعداد از content-JSON (count)،
 * ابزارک‌های قدیمی بدون content همون ۵ نوشته‌ی قبلی.
 */
function wrpPosts(int $n): void
{
    $user = User::first() ?? User::create(['name' => 'wrp', 'email' => 'wrp@example.test', 'password' => bcrypt('x')]);
    foreach (range(1, $n) as $i) {
        $post = Post::create([
            'user_id' => $user->id,
            'title' => 'نوشته ' . $i,
            'slug' => 'wrp-' . $i . '-' . uniqid(),
            'content' => '<p>x</p>',
            'status' => 'published',
            'published_at' => now()->subMinutes($i),
        ]);
        $post->forceFill(['created_at' => now()->subMinutes($i)])->save();
    }
}

function wrpRender(?string $content): string
{
    $widget = Widget::create(['title' => 'نوشته‌های تازه', 'type' => 'recent_posts', 'content' => $content, 'is_active' => true]);

    return view('widgets.types.recent_posts', ['widget' => $widget])->render();
}

test('legacy widgets without content keep showing the latest 5 posts', function () {
    wrpPosts(7);

    expect(substr_count(wrpRender(null), 'footer-links__item'))->toBe(5)
        ->and(substr_count(wrpRender('متن قدیمی غیر JSON'), 'footer-links__item'))->toBe(5);
});

test('count from the customizer controls how many posts are shown, newest first', function () {
    wrpPosts(7);

    $html = wrpRender(json_encode(['count' => 2]));

    expect(substr_count($html, 'footer-links__item'))->toBe(2)
        ->and($html)->toContain('نوشته 1')
        ->and($html)->not->toContain('نوشته 3');
});

test('out-of-range count falls back to 5', function () {
    wrpPosts(7);

    expect(substr_count(wrpRender(json_encode(['count' => 0])), 'footer-links__item'))->toBe(5)
        ->and(substr_count(wrpRender(json_encode(['count' => 999])), 'footer-links__item'))->toBe(5);
});
