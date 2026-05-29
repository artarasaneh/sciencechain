<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PostPolicy
{
    use HandlesAuthorization;

    /**
     * super-admin و admin به تمام عملیات دسترسی دارند
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasAnyRole(['super-admin', 'admin'])) {
            return true;
        }

        return null;
    }

    /**
     * مشاهده لیست پست‌ها در پنل ادمین
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['editor', 'author']);
    }

    /**
     * مشاهده یک پست مشخص
     */
    public function view(User $user, Post $post): bool
    {
        if ($user->hasRole('editor')) {
            return true;
        }

        return $post->user_id === $user->id;
    }

    /**
     * ایجاد پست جدید
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['editor', 'author']);
    }

    /**
     * ویرایش پست:
     * editor می‌تواند همه پست‌ها را ویرایش کند
     * author فقط پست‌های خودش را
     */
    public function update(User $user, Post $post): bool
    {
        if ($user->hasRole('editor')) {
            return true;
        }

        return $user->hasRole('author') && $post->user_id === $user->id;
    }

    /**
     * حذف پست:
     * editor می‌تواند همه پست‌ها را حذف کند
     * author فقط پست‌های خودش و فقط در صورتی که draft باشد
     */
    public function delete(User $user, Post $post): bool
    {
        if ($user->hasRole('editor')) {
            return true;
        }

        return $user->hasRole('author')
            && $post->user_id === $user->id
            && $post->status === 'draft';
    }

    /**
     * بازیابی پست حذف‌شده (restore از soft delete)
     */
    public function restore(User $user, Post $post): bool
    {
        return $user->hasRole('editor');
    }

    /**
     * حذف دائمی
     */
    public function forceDelete(User $user, Post $post): bool
    {
        return false; // فقط super-admin (از طریق before)
    }

    /**
     * انتشار پست:
     * editor می‌تواند هر پستی را منتشر کند
     * author فقط پست‌های خودش را
     */
    public function publish(User $user, Post $post): bool
    {
        if ($user->hasRole('editor')) {
            return true;
        }

        return $user->hasRole('author') && $post->user_id === $user->id;
    }
}
