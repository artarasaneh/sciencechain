<?php

namespace App\View\Composers;

use App\Models\Comment;
use Illuminate\View\View;

class AdminComposer
{
    /**
     * تعداد کامنت‌های در انتظار را یک بار محاسبه و در layout به اشتراک می‌گذارد
     */
    public function compose(View $view): void
    {
        $view->with('pendingCommentsCount', Comment::pending()->count());
    }
}
