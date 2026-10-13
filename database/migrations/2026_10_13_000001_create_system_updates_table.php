<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تاریخچه و وضعیت مرحله‌ای آپدیت‌های نصب‌شده از پنل («به‌روزرسانی سیستم»).
     * محافظت‌شده با hasTable — طبق قانون migrationهای قابل‌تکرار (RULES.md ۴.۱۱).
     */
    public function up(): void
    {
        if (Schema::hasTable('system_updates')) {
            return;
        }

        Schema::create('system_updates', function (Blueprint $table) {
            $table->id();
            $table->string('from_version', 20);
            $table->string('to_version', 20);
            $table->string('status', 20)->default('ready');
            $table->json('cursor')->nullable();
            $table->json('notes')->nullable();
            $table->unsignedInteger('file_count')->default(0);
            $table->longText('log')->nullable();
            $table->text('error')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_updates');
    }
};
