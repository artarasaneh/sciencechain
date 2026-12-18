<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academy_course_comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('author_name');
            $table->text('body');
            $table->string('status', 20)->default('pending');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['course_id', 'status', 'id']);
            $table->index(['status', 'id']);
        });

        DB::table('modules')->where('slug', 'academy')->update(['name' => 'آرتاآکادمی']);
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_course_comments');
        DB::table('modules')->where('slug', 'academy')->where('name', 'آرتاآکادمی')
            ->update(['name' => 'آموزش آنلاین (آرتا آکادمی)']);
    }
};
