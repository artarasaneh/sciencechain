<?php

namespace Modules\Shop\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductQuestion;

/**
 * ثبت پرسش مشتری روی صفحه‌ی محصول (تا تأیید ادمین نمایش داده نمی‌شود).
 */
class QuestionController extends Controller
{
    /** ثبت پرسش جدید */
    public function store(Request $request, Product $product): RedirectResponse
    {
        // honeypot ضد اسپم: فیلد مخفی «website» باید خالی بماند (ربات‌ها معمولاً پرش می‌کنند)
        if ($request->filled('website')) {
            return back();
        }

        $data = $request->validate([
            'name'     => [auth()->check() ? 'nullable' : 'required', 'string', 'max:100'],
            'question' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'name.required'     => 'نام خود را وارد کنید.',
            'question.required' => 'متن پرسش را وارد کنید.',
            'question.min'      => 'پرسش خیلی کوتاه است.',
        ]);

        abort_unless($product->status === 'published', 404);

        ProductQuestion::create([
            'product_id' => $product->id,
            'user_id'    => auth()->id(),
            'name'       => trim((string) (auth()->user()?->name ?? $data['name'])),
            'question'   => trim($data['question']),
            'status'     => ProductQuestion::STATUS_PENDING,
        ]);

        return redirect(route('shop.show', $product->slug) . '#bsTabFaq')
            ->with('bs_question_ok', 'پرسش شما ثبت شد و پس از تأیید نمایش داده می‌شود.');
    }
}
