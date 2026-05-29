<?php

namespace App\Jobs;

use App\Models\Post;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class PublishScheduledPost implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    /** تعداد دفعات تلاش مجدد در صورت خطا */
    public int $tries = 3;

    /**
     * @param  Post  $post  پستی که باید منتشر شود
     */
    public function __construct(public readonly Post $post) {}

    /**
     * بررسی می‌کند پست هنوز scheduled است، سپس آن را published می‌کند
     */
    public function handle(): void
    {
        // اگر پست در این فاصله دستی تغییر کرده باشد، job را لغو می‌کنیم
        $post = $this->post->fresh();

        if ($post === null || $post->status !== 'scheduled') {
            return;
        }

        $post->timestamps = false;
        $post->update([
            'status'       => 'published',
            'published_at' => $post->scheduled_at ?? now(),
        ]);
        $post->timestamps = true;
    }
}
