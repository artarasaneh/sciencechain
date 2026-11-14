<?php

use App\Models\Post;
use App\Models\User;

/**
 * «نویسنده»ی نوشته در فرم ادمین (۲۰۲۶-۱۱-۱۴): مدیر نویسنده را انتخاب/عوض می‌کند
 * (پنل ادمین فقط برای admin/super-admin باز است — AdminMiddleware؛ حذف user_id برای بقیه‌ی نقش‌ها در *PostRequest دفاعی است).
 */

function pasUser(string $role): User
{
    $u = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate($role, 'web');
    $u->assignRole($role);

    return $u;
}

function pasPost(User $owner): Post
{
    return Post::create(['user_id' => $owner->id, 'title' => 'نوشته‌ی آزمایشی نویسنده', 'slug' => 'author-test',
        'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
}

test('admin sees the author select and can change the author; empty keeps the current one', function () {
    $admin = pasUser('admin');
    $writer = User::factory()->create(['name' => 'ملیکا اسمعیلی']);
    $post = pasPost($admin);

    $this->actingAs($admin)->get(route('admin.posts.edit', $post))->assertOk()
        ->assertSee('name="user_id"', false)->assertSee('ملیکا اسمعیلی');

    $base = ['title' => $post->title, 'slug' => $post->slug, 'content' => '<p>متن</p>', 'status' => 'published'];
    $this->actingAs($admin)->put(route('admin.posts.update', $post), $base + ['user_id' => $writer->id])->assertSessionHasNoErrors();
    expect($post->fresh()->user_id)->toBe($writer->id);

    $this->actingAs($admin)->put(route('admin.posts.update', $post), $base + ['user_id' => ''])->assertSessionHasNoErrors();
    expect($post->fresh()->user_id)->toBe($writer->id);
});

test('admin can create a post for another author', function () {
    $admin = pasUser('admin');
    $writer = User::factory()->create();

    $this->actingAs($admin)->post(route('admin.posts.store'), ['title' => 'نوشته برای دیگری', 'content' => '<p>متن</p>',
        'status' => 'draft', 'user_id' => $writer->id])->assertSessionHasNoErrors();

    expect(Post::where('title', 'نوشته برای دیگری')->value('user_id'))->toBe($writer->id);
});
