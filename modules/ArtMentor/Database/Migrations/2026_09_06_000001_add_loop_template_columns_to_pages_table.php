<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * ادامه ۱۷۱ — بازسازی «شبکه حلقه» (Loop Grid) با معماری الگوی جدا: هر
     * الگوی «Loop Item» یک رکورد معمولی جدول pages است (که از قبل ستون
     * config JSON دارد — دقیقاً همان چیزی که یک الگو لازم دارد)، فقط با
     * این دو ستون جدید مشخص می‌شود. template_type=null یعنی صفحه‌ی عادی؛
     * 'loop-item' یعنی یک الگوی شبکه حلقه. loop_source همان مقادیر
     * container.loopGrid.source ('posts'|'products'|'post-categories'|
     * 'product-categories') را نگه می‌دارد تا الگو فقط برای همان نوع
     * محتوا قابل‌انتخاب باشد (دقیقاً رفتار واقعی المنتور).
     */
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->string('template_type')->nullable()->after('config');
            $table->string('loop_source')->nullable()->after('template_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn(['template_type', 'loop_source']);
        });
    }
};
