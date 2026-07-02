<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agg_sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('site_name');
            $table->string('site_url');
            $table->string('site_id')->unique()->comment('شناسه عمومی سایت — در پلاگین TouchVers وارد می‌شود');
            $table->text('secret_key_hash')->comment('کلید مخفی به‌صورت رمزنگاری‌شده (Crypt) — نه plaintext. توجه: باید reversible باشد چون تایید HMAC نیازمند بازیابی کلید خام است، نه صرفاً یک هش یک‌طرفه bcrypt');
            $table->enum('status', [
                'pending_connection',
                'connected_pending_review',
                'active',
                'rejected',
                'disconnected',
            ])->default('pending_connection')->index();
            $table->string('plugin_version')->nullable()->comment('آخرین نسخه پلاگین TouchVers دیده‌شده');
            $table->timestamp('last_synced_at')->nullable();
            $table->text('rejection_reason')->nullable()->comment('دلیل رد سایت توسط ادمین — الزامی هنگام reject (بخش ۷ اسپک)');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agg_sites');
    }
};
