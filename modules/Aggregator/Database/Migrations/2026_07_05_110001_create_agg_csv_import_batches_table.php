<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * فاز ۴، بخش ۲.C — وضعیت هر آپلود CSV (پیش‌نمایش → تأیید → پردازش/اتمام) را
 * نگه می‌دارد. فایل خام تا پایان پردازش روی دیسک (disk=local) باقی می‌ماند
 * تا commit بتواند دوباره همان ردیف‌های معتبرشده در preview را بخواند، بدون
 * نیاز به ذخیره‌سازی آرایه‌ی کامل ردیف‌ها در دیتابیس یا session.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agg_csv_import_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agg_site_id')->constrained('agg_sites')->cascadeOnDelete();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_filename');
            $table->string('stored_path')->comment('مسیر فایل روی disk=local — بعد از commit موفق/ناموفق حذف می‌شود');
            $table->enum('status', ['pending_preview', 'processing', 'completed', 'failed'])
                ->default('pending_preview')->index();
            $table->unsignedInteger('total_rows')->nullable();
            $table->unsignedInteger('valid_rows')->nullable();
            $table->unsignedInteger('invalid_rows')->nullable();
            $table->unsignedInteger('created_count')->nullable();
            $table->unsignedInteger('updated_count')->nullable();
            $table->unsignedInteger('skipped_count')->nullable();
            $table->json('errors_json')->nullable()->comment('لیست خطاهای ردیف‌به‌ردیف: [{row, message}]');
            $table->text('failure_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agg_csv_import_batches');
    }
};
