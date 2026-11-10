<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Support\Permalinks;
use Illuminate\Support\Facades\Cache;

/**
 * «حذف پیشوند دسته‌بندی» — مقدار ذخیره‌شده‌ی خالی برای permalink_post_category_base
 * یعنی دسته‌بندی در /{slug} (لازم برای انتقال سایت‌های Botble/وردپرس بدون تغییر آدرس).
 */
function setCategoryBase(?string $value): void
{
    Setting::where('key', Permalinks::KEY_POST_CATEGORY_BASE)->delete();
    if ($value !== null) {
        Setting::create(['key' => Permalinks::KEY_POST_CATEGORY_BASE, 'value' => $value, 'type' => 'string', 'group' => 'permalinks']);
    }
    Cache::flush();
    app()->forgetInstance(\App\Support\SettingsMemo::class);
}

it('keeps the category prefix by default and for a custom value', function () {
    setCategoryBase(null);
    expect(Permalinks::postCategoryBase())->toBe('category');

    setCategoryBase('topics');
    expect(Permalinks::postCategoryBase())->toBe('topics');
});

it('drops the prefix when the stored value is empty', function () {
    setCategoryBase('');
    expect(Permalinks::postCategoryBase())->toBe('')
        ->and(Permalinks::contentModels())->toContain(Category::class);
});

it('shares the slug namespace with posts only when prefix-less', function () {
    $user = User::factory()->create();

    setCategoryBase('');
    Post::create(['user_id' => $user->id, 'title' => 'a', 'slug' => 'blockchain', 'content' => 'x', 'status' => 'published']);
    $cat = Category::create(['name' => 'بلاکچین', 'slug' => 'blockchain', 'is_active' => true]);
    expect($cat->slug)->toBe('blockchain-2');

    setCategoryBase(null);
    $cat2 = Category::create(['name' => 'سئو', 'slug' => 'blockchain', 'is_active' => true]);
    expect($cat2->slug)->not->toBe('blockchain-2');
});
