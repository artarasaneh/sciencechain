<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Support\WidgetCategories;

/**
 * ابزارک «دسته‌ها» (App\Support\WidgetCategories) — فهرست واقعی
 * دسته‌بندی‌های دارای نوشته‌ی منتشرشده، تخت/سلسله‌مراتبی.
 */

function wcatCategory(string $name, ?int $parentId = null): Category
{
    return Category::create([
        'name' => $name,
        'is_active' => true,
        'parent_id' => $parentId,
    ]);
}

function wcatPublishedPost(int $categoryId): Post
{
    $user = User::first() ?? User::factory()->create();

    return Post::create([
        'user_id' => $user->id,
        'category_id' => $categoryId,
        'title' => 'نوشته تست',
        'slug' => 'wcat-post-' . uniqid(),
        'content' => '<p>متن</p>',
        'status' => 'published',
        'published_at' => now(),
    ]);
}

test('a category with no published posts never appears, flat or hierarchical', function () {
    $empty = wcatCategory('خالی');

    expect(WidgetCategories::build(false))->toHaveCount(0)
        ->and(WidgetCategories::build(true))->toHaveCount(0);
});

test('a category with published posts appears with its real count', function () {
    $cat = wcatCategory('اخبار');
    wcatPublishedPost($cat->id);
    wcatPublishedPost($cat->id);

    $flat = WidgetCategories::build(false);

    expect($flat)->toHaveCount(1)
        ->and($flat->first()['name'])->toBe('اخبار')
        ->and($flat->first()['count'])->toBe(2)
        ->and($flat->first()['depth'])->toBe(0);
});

test('a draft post never counts toward the category', function () {
    $cat = wcatCategory('پیش‌نویس‌دار');
    $user = User::factory()->create();
    Post::create([
        'user_id' => $user->id,
        'category_id' => $cat->id,
        'title' => 'پیش‌نویس',
        'slug' => 'wcat-draft-' . uniqid(),
        'content' => '<p>x</p>',
        'status' => 'draft',
        'published_at' => now(),
    ]);

    expect(WidgetCategories::build(false))->toHaveCount(0);
});

test('hierarchical mode nests a visible child under its visible parent', function () {
    $parent = wcatCategory('والد');
    $child = wcatCategory('فرزند', $parent->id);
    wcatPublishedPost($parent->id);
    wcatPublishedPost($child->id);

    $tree = WidgetCategories::build(true)->values();

    expect($tree)->toHaveCount(2)
        ->and($tree[0]['name'])->toBe('والد')
        ->and($tree[0]['depth'])->toBe(0)
        ->and($tree[1]['name'])->toBe('فرزند')
        ->and($tree[1]['depth'])->toBe(1);
});

test('an empty parent is skipped and its visible child is promoted to root', function () {
    $parent = wcatCategory('والد خالی');
    $child = wcatCategory('فرزند پر', $parent->id);
    wcatPublishedPost($child->id);

    $tree = WidgetCategories::build(true)->values();

    expect($tree)->toHaveCount(1)
        ->and($tree[0]['name'])->toBe('فرزند پر')
        ->and($tree[0]['depth'])->toBe(0);
});

test('a grandchild re-homes to its nearest visible ancestor when the middle generation is empty', function () {
    $grandparent = wcatCategory('نیای بزرگ');
    $parent = wcatCategory('نسل میانی خالی', $grandparent->id);
    $grandchild = wcatCategory('نوه پر', $parent->id);
    wcatPublishedPost($grandparent->id);
    wcatPublishedPost($grandchild->id);

    $tree = WidgetCategories::build(true)->values();

    expect($tree)->toHaveCount(2)
        ->and($tree[0]['name'])->toBe('نیای بزرگ')
        ->and($tree[0]['depth'])->toBe(0)
        ->and($tree[1]['name'])->toBe('نوه پر')
        ->and($tree[1]['depth'])->toBe(1);
});

test('flat mode ignores hierarchy entirely and lists every visible category at depth zero', function () {
    $parent = wcatCategory('والد فلت');
    $child = wcatCategory('فرزند فلت', $parent->id);
    wcatPublishedPost($parent->id);
    wcatPublishedPost($child->id);

    $flat = WidgetCategories::build(false);

    expect($flat->every(fn ($c) => $c['depth'] === 0))->toBeTrue()
        ->and($flat)->toHaveCount(2);
});

test('an inactive category never appears even with published posts', function () {
    $cat = Category::create(['name' => 'غیرفعال', 'is_active' => false]);
    wcatPublishedPost($cat->id);

    expect(WidgetCategories::build(false))->toHaveCount(0);
});
