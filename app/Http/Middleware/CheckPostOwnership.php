<?php

namespace App\Http\Middleware;

use App\Models\Post;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckPostOwnership
{
    /**
     * نقش‌هایی که به تمام پست‌ها دسترسی دارند (نه فقط پست خودشان)
     */
    private const PRIVILEGED_ROLES = ['admin', 'super-admin', 'editor'];

    /**
     * بررسی می‌کند author فقط به پست‌های خودش دسترسی دارد
     * admin و editor به همه پست‌ها دسترسی دارند
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $this->deny($request, 'برای دسترسی به این بخش باید وارد شوید.', Response::HTTP_UNAUTHORIZED);
        }

        $user = $request->user();

        // کاربران با نقش ممتاز بدون بررسی عبور می‌کنند
        if ($user->hasAnyRole(self::PRIVILEGED_ROLES)) {
            return $next($request);
        }

        // پست را از پارامتر route می‌گیریم (route model binding یا ID مستقیم)
        $post = $request->route('post');

        if ($post instanceof Post) {
            $postUserId = $post->user_id;
        } elseif (is_numeric($post)) {
            $postUserId = Post::withTrashed()->where('id', $post)->value('user_id');
        } else {
            // اگر post در route نبود، اجازه می‌دهیم request ادامه یابد
            return $next($request);
        }

        if ($postUserId !== $user->id) {
            return $this->deny($request, 'شما فقط می‌توانید به پست‌های خودتان دسترسی داشته باشید.', Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }

    /**
     * پاسخ رد دسترسی برای AJAX و web
     */
    private function deny(Request $request, string $message, int $status): Response
    {
        if ($request->expectsJson()) {
            return new JsonResponse(['message' => $message], $status);
        }

        $redirectTo = $status === Response::HTTP_UNAUTHORIZED
            ? redirect()->route('login')
            : redirect()->back();

        return $redirectTo->with('error', $message);
    }
}
