<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\ProductQuestion;

/**
 * مدیریت پرسش و پاسخ مشتریان محصولات (تأیید، پاسخ، رد، حذف).
 */
class QuestionController extends Controller
{
    /** لیست پرسش‌ها با فیلتر وضعیت */
    public function index(Request $request): View
    {
        $query = ProductQuestion::with(['product', 'user'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $questions = $query->paginate(25)->withQueryString();

        return view('shop::admin.questions.index', compact('questions'));
    }

    /** ثبت/ویرایش پاسخ؛ با پاسخ‌دادن پرسش خودکار تأیید می‌شود */
    public function answer(Request $request, ProductQuestion $question): RedirectResponse
    {
        $data = $request->validate(['answer' => ['required', 'string', 'max:2000']]);

        $question->update([
            'answer'      => trim($data['answer']),
            'status'      => ProductQuestion::STATUS_APPROVED,
            'answered_at' => now(),
        ]);

        return back()->with('success', 'پاسخ ثبت و پرسش تأیید شد.');
    }

    /** تأیید بدون پاسخ */
    public function approve(ProductQuestion $question): RedirectResponse
    {
        $question->update(['status' => ProductQuestion::STATUS_APPROVED]);

        return back()->with('success', 'پرسش تأیید شد.');
    }

    /** رد پرسش */
    public function reject(ProductQuestion $question): RedirectResponse
    {
        $question->update(['status' => ProductQuestion::STATUS_REJECTED]);

        return back()->with('success', 'پرسش رد شد.');
    }

    /** حذف پرسش */
    public function destroy(ProductQuestion $question): RedirectResponse
    {
        $question->delete();

        return back()->with('success', 'پرسش حذف شد.');
    }
}
