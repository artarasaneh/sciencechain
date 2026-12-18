<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', fn (Blueprint $table) => $table->string('featured_image')->nullable());
        Schema::table('course_sections', fn (Blueprint $table) => $table->longText('body')->nullable());
        Schema::table('course_lessons', fn (Blueprint $table) => $table->boolean('body_is_html')->default(false));
    }

    public function down(): void
    {
        Schema::table('course_lessons', fn (Blueprint $table) => $table->dropColumn('body_is_html'));
        Schema::table('course_sections', fn (Blueprint $table) => $table->dropColumn('body'));
        Schema::table('courses', fn (Blueprint $table) => $table->dropColumn('featured_image'));
    }
};
