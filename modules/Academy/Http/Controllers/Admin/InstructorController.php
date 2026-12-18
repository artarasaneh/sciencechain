<?php

namespace Modules\Academy\Http\Controllers\Admin;

use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Modules\Academy\Http\Controllers\Instructor\ImpersonationController;
use Modules\Academy\Support\InstructorAccess;
use Modules\Academy\Support\InstructorDirectory;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InstructorController
{
    public function index(Request $request): View
    {
        $filters = InstructorDirectory::filters($request);
        $members = InstructorDirectory::query($filters)->paginate(25)->withQueryString();

        $accounts = User::query()->with('roles')
            ->whereKey($members->getCollection()->pluck('account_id')->filter()->all())->get();
        $impersonationAccounts = $accounts->filter(fn (User $account) => ImpersonationController::eligible($account))->keyBy('id');

        return view('academy::admin.instructors', [
            'members' => $members,
            'filters' => $filters,
            'counts' => InstructorDirectory::counts(),
            'impersonationAccounts' => $impersonationAccounts,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = InstructorDirectory::query(InstructorDirectory::filters($request));

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['شناسه', 'نام', 'ایمیل تماس', 'تلفن', 'حساب متصل', 'تعداد دوره‌ها', 'تعداد فروش', 'درآمد (ریال)',
                'تعداد خرید دوره', 'مبلغ خرید (ریال)', 'تاریخ ثبت', 'وضعیت دسترسی'], escape: '');
            foreach ($query->cursor() as $member) {
                fputcsv($out, [
                    $member->id,
                    self::csvText($member->name),
                    self::csvText($member->email),
                    self::csvText($member->phone ?: $member->account_phone),
                    self::csvText($member->account_email),
                    $member->courses_count,
                    $member->sales_count,
                    $member->sales_rials,
                    $member->purchases_count,
                    $member->purchases_rials,
                    $member->registered_at?->toDateTimeString(),
                    InstructorDirectory::STATES[InstructorDirectory::state($member)],
                ], escape: '');
            }
            fclose($out);
        }, 'academy-instructors.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function access(TeamMember $member): View
    {
        $account = InstructorAccess::account($member);

        return view('academy::admin.instructor-access', [
            'member' => $member,
            'email' => $account?->email,
            'canImpersonate' => ImpersonationController::eligible($account),
        ]);
    }

    private static function csvText(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^(?:\s*[=+@-]|[\t\r\n]|0[0-9])/u', $value) ? "'".$value : $value;
    }

    /** اتصال یا قطع دسترسی حساب کاربری به پنل مدرس. */
    public function update(Request $request, TeamMember $member): RedirectResponse
    {
        $data = $request->validate(['email' => ['nullable', 'email', Rule::exists('users', 'email')]]);
        $email = $data['email'] ?? null;

        if ($email === null) {
            DB::table('academy_instructors')->where('team_member_id', $member->id)->delete();
        } else {
            $user = User::query()->where('email', $email)->firstOrFail();
            DB::transaction(function () use ($member, $user): void {
                User::query()->lockForUpdate()->findOrFail($user->id);
                $table = DB::table('academy_instructors');
                if ((clone $table)->where('user_id', $user->id)->where('team_member_id', '!=', $member->id)->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['email' => 'این حساب به مدرس دیگری وصل است.']);
                }
                $table->updateOrInsert(['team_member_id' => $member->id], ['user_id' => $user->id]);
            });
        }

        return back()->with('success', 'دسترسی مدرس ذخیره شد.');
    }
}
