<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** ساخت قیمت و سفارش مستقل و انتقال یک‌باره‌ی داده‌های فروشگاه قدیم. */
    public function up(): void
    {
        if (! Schema::hasColumn('courses', 'price')) {
            Schema::table('courses', function (Blueprint $table): void {
                $table->unsignedBigInteger('price')->nullable();
                $table->unsignedBigInteger('compare_price')->nullable();
            });
        }
        if (! Schema::hasTable('academy_instructors')) {
            Schema::create('academy_instructors', function (Blueprint $table): void {
                $table->foreignId('team_member_id')->primary()->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            });
        }
        if (! Schema::hasTable('academy_orders')) {
            Schema::create('academy_orders', function (Blueprint $table): void {
                $table->id();
                $table->uuid('reference')->unique();
                $table->foreignId('course_id')->constrained('courses')->restrictOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->unsignedBigInteger('amount');
                $table->string('currency', 3);
                $table->string('status', 30);
                $table->string('receipt')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('paid_at')->nullable();
                $table->unsignedBigInteger('legacy_item_id')->nullable()->unique();
                $table->unsignedBigInteger('legacy_order_id')->nullable()->index();
                $table->string('legacy_number', 30)->nullable();
                $table->string('legacy_status', 64)->nullable();
                $table->timestamps();
                $table->index(['user_id', 'course_id', 'status']);
            });
        }
        if (! Schema::hasColumn('course_enrollments', 'academy_order_id')) {
            Schema::table('course_enrollments', function (Blueprint $table): void {
                $table->foreignId('academy_order_id')->nullable()->constrained('academy_orders')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('products')) {
            return;
        }

        $currency = config('academy-commerce.currency', 'IRT');
        $shopCurrency = config('shop.currency', env('SHOP_CURRENCY', 'IRT'));
        if (DB::table('courses')->whereNotNull('product_id')->exists()
            && (! in_array($currency, ['IRR', 'IRT'], true) || $currency !== $shopCurrency)) {
            throw new \RuntimeException('واحد پول آکادمی و فروشگاه قبلی باید برای انتقال سوابق یکسان باشد.');
        }

        DB::transaction(function () use ($currency): void {
            DB::table('courses')->whereNotNull('product_id')->whereNull('price')
                ->select('id', 'product_id')->chunkById(250, function ($courses): void {
                    $products = DB::table('products')->whereIn('id', $courses->pluck('product_id'))->get()->keyBy('id');
                    foreach ($courses as $course) {
                        $product = $products->get($course->product_id);
                        if ($product !== null) {
                            DB::table('courses')->where('id', $course->id)->update([
                                'price' => $product->price, 'compare_price' => $product->compare_price,
                            ]);
                        }
                    }
                });

            if (! Schema::hasTable('orders') || ! Schema::hasTable('order_items')) {
                return;
            }

            DB::table('order_items as item')->join('courses', 'courses.product_id', '=', 'item.product_id')
                ->join('orders as sale', 'sale.id', '=', 'item.order_id')
                ->select('item.id as item_id', 'courses.id as course_id', 'sale.id as order_id',
                    'sale.order_number', 'sale.status', 'sale.payment_status', 'sale.user_id', 'item.total',
                    'sale.created_at', 'sale.updated_at')
                ->chunkById(250, function ($items) use ($currency): void {
                    foreach ($items as $item) {
                        DB::table('academy_orders')->upsert([[
                            'reference' => (string) \Illuminate\Support\Str::uuid(),
                            'course_id' => $item->course_id,
                            'user_id' => $item->user_id,
                            'amount' => $item->total,
                            'currency' => $currency,
                            'status' => 'legacy',
                            'legacy_item_id' => $item->item_id,
                            'legacy_order_id' => $item->order_id,
                            'legacy_number' => $item->order_number,
                            'legacy_status' => $item->status.'/'.$item->payment_status,
                            'created_at' => $item->created_at,
                            'updated_at' => $item->updated_at,
                        ]], ['legacy_item_id'], ['legacy_item_id']);
                    }
                }, 'item.id', 'item_id');
        });
    }

    /** این داده‌ها بخشی از سابقه خریدند و با بازگشت نسخه حفظ می‌شوند. */
    public function down(): void {}
};
