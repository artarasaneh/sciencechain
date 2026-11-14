<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «معرفی» عضو تیم بدون سقف ۴۰۰ حرف (درخواست کاربر ۲۰۲۶-۱۱-۱۴: معرفی پروفایل طولانی).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_members', function (Blueprint $table) {
            $table->text('description')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('team_members', function (Blueprint $table) {
            $table->string('description', 400)->nullable()->change();
        });
    }
};
