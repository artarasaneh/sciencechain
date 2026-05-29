<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** مدت نگهداری cache آمار داشبورد: ۱۰ دقیقه */
    private const STATS_TTL = 600;

    /**
     * نمایش داشبورد مدیریت با آمار کامل
     */
    public function index(Request $request): View
    {
        $stats = Cache::remember('admin.dashboard.stats', self::STATS_TTL, function () {
            return $this->gatherStats();
        });

        return view('admin.dashboard', $stats);
    }

    /**
     * جمع‌آوری تمام آمار مورد نیاز داشبورد
     *
     * @return array<string, mixed>
     */
    private function gatherStats(): array
    {
        return [
            'postCounts'       => $this->postCounts(),
            'pendingComments'  => $this->pendingCommentsCount(),
            'activeUsers'      => $this->activeUsersCount(),
            'popularPosts'     => $this->popularPosts(),
            'recentComments'   => $this->recentPendingComments(),
            'postChart'        => $this->postChartData(),
            'storageUsage'     => $this->storageUsage(),
        ];
    }

    /**
     * تعداد کل پست‌ها به تفکیک status
     *
     * @return array{total: int, draft: int, published: int, archived: int, scheduled: int}
     */
    private function postCounts(): array
    {
        $counts = Post::withTrashed(false)
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $statuses = ['draft', 'published', 'archived', 'scheduled'];

        $breakdown = array_fill_keys($statuses, 0);

        foreach ($counts as $status => $count) {
            if (array_key_exists($status, $breakdown)) {
                $breakdown[$status] = (int) $count;
            }
        }

        return array_merge(['total' => array_sum($breakdown)], $breakdown);
    }

    /**
     * تعداد کامنت‌های در انتظار تأیید
     */
    private function pendingCommentsCount(): int
    {
        return Comment::pending()->count();
    }

    /**
     * تعداد کاربران فعال (is_active = true)
     */
    private function activeUsersCount(): int
    {
        return User::active()->count();
    }

    /**
     * ۵ پست پربازدید منتشرشده با نویسنده و دسته‌بندی
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Post>
     */
    private function popularPosts(): \Illuminate\Database\Eloquent\Collection
    {
        return Post::with(['user', 'category'])
            ->published()
            ->orderByDesc('view_count')
            ->limit(5)
            ->get(['id', 'title', 'slug', 'view_count', 'published_at', 'user_id', 'category_id']);
    }

    /**
     * ۵ کامنت اخیر در انتظار تأیید با اطلاعات پست
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Comment>
     */
    private function recentPendingComments(): \Illuminate\Database\Eloquent\Collection
    {
        return Comment::with(['post:id,title,slug', 'user:id,name,email'])
            ->pending()
            ->latest()
            ->limit(5)
            ->get(['id', 'post_id', 'user_id', 'author_name', 'content', 'created_at']);
    }

    /**
     * تعداد پست‌های منتشرشده به تفکیک روز برای ۳۰ روز اخیر
     * داده برای رسم نمودار خطی آماده می‌شود
     *
     * @return array{labels: array<string>, data: array<int>}
     */
    private function postChartData(): array
    {
        $rows = Post::select(
                DB::raw('DATE(published_at) as date'),
                DB::raw('COUNT(*) as count')
            )
            ->where('status', 'published')
            ->where('published_at', '>=', now()->subDays(30)->startOfDay())
            ->groupBy(DB::raw('DATE(published_at)'))
            ->orderBy('date')
            ->pluck('count', 'date')
            ->toArray();

        // ساخت آرایه کامل ۳۰ روز (روزهای بدون پست = ۰)
        $labels = [];
        $data   = [];

        for ($i = 29; $i >= 0; $i--) {
            $date     = now()->subDays($i)->format('Y-m-d');
            $labels[] = now()->subDays($i)->format('m/d');
            $data[]   = (int) ($rows[$date] ?? 0);
        }

        return compact('labels', 'data');
    }

    /**
     * فضای استفاده‌شده توسط فایل‌های آپلودشده در storage/app/public/uploads
     *
     * @return array{bytes: int, human: string, file_count: int}
     */
    private function storageUsage(): array
    {
        $disk      = Storage::disk('public');
        $files     = $disk->allFiles('uploads');
        $totalSize = 0;

        foreach ($files as $file) {
            $totalSize += $disk->size($file);
        }

        return [
            'bytes'      => $totalSize,
            'human'      => $this->formatBytes($totalSize),
            'file_count' => count($files),
        ];
    }

    /**
     * تبدیل byte به فرمت خوانا (KB، MB، GB)
     */
    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return "{$bytes} B";
        }

        if ($bytes < 1_048_576) {
            return round($bytes / 1024, 1) . ' KB';
        }

        if ($bytes < 1_073_741_824) {
            return round($bytes / 1_048_576, 1) . ' MB';
        }

        return round($bytes / 1_073_741_824, 2) . ' GB';
    }
}
