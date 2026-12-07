<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct(private readonly MediaService $mediaService) {}

    /**
     * لیست کاربران با نقش‌هایشان و فیلتر
     */
    public function index(Request $request): View
    {
        $query = User::with('roles')
            ->withCount(['posts', 'comments'])
            ->latest();

        if ($request->filled('role')) {
            $query->role($request->get('role'));
        }

        if ($request->filled('status')) {
            $isActive = $request->get('status') === 'active';
            $query->where('is_active', $isActive);
        }

        if ($request->filled('search')) {
            $keyword = $request->get('search');
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'LIKE', "%{$keyword}%")
                  ->orWhere('email', 'LIKE', "%{$keyword}%")
                  ->orWhere('display_name', 'LIKE', "%{$keyword}%");
            });
        }

        $users = $query->paginate(20)->withQueryString();
        $roles = Role::orderBy('name')->get();

        return view('admin.users.index', compact('users', 'roles'));
    }

    /**
     * فرم ایجاد کاربر جدید
     */
    public function create(): View
    {
        $roles = Role::orderBy('name')->get();

        return view('admin.users.create', compact('roles'));
    }

    /**
     * ذخیره کاربر جدید با انتخاب نقش
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:100'],
            'display_name' => ['nullable', 'string', 'max:100'],
            'email'        => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'     => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'role'         => ['required', 'string', 'exists:roles,name'],
            'phone'        => ['nullable', 'string', 'max:20'],
            'bio'          => ['nullable', 'string', 'max:500'],
            'is_active'    => ['nullable', 'boolean'],
        ], $this->messages());

        $user = User::create([
            'name'         => $data['name'],
            'display_name' => $data['display_name'] ?? null,
            'email'        => $data['email'],
            'password'     => Hash::make($data['password']),
            'phone'        => $data['phone'] ?? null,
            'bio'          => $data['bio'] ?? null,
            'is_active'    => $request->boolean('is_active', true),
        ]);

        $user->assignRole($data['role']);

        return redirect()
            ->route('admin.users.index')
            ->with('success', "کاربر {$user->name} با موفقیت ایجاد شد.");
    }

    /**
     * نمایش جزئیات کاربر
     */
    public function show(User $user): View
    {
        $user->load('roles');
        $user->loadCount(['posts', 'comments']);

        return view('admin.users.show', compact('user'));
    }

    /**
     * فرم ویرایش کاربر
     */
    public function edit(User $user): View
    {
        $user->load('roles');
        $roles       = Role::orderBy('name')->get();
        $currentRole = $user->roles->first()?->name;

        return view('admin.users.edit', compact('user', 'roles', 'currentRole'));
    }

    /**
     * به‌روزرسانی کاربر (رمز اختیاری، نقش قابل تغییر)
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:100'],
            'display_name' => ['nullable', 'string', 'max:100'],
            'email'        => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password'     => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
            'role'         => ['required', 'string', 'exists:roles,name'],
            'phone'        => ['nullable', 'string', 'max:20'],
            'bio'          => ['nullable', 'string', 'max:500'],
            'is_active'    => ['nullable', 'boolean'],
            'avatar'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], $this->messages());

        // نبودِ فیلد (فراخوان دیگری جز فرم) وضعیت فعلی را نگه می‌دارد، نه اینکه کاربر را فعال کند
        $isActive = $request->boolean('is_active', $user->is_active ?? true);

        // غیرفعال‌کردن خود یا super-admin یعنی قفل‌شدن پنل — همان دو استثنای destroy()
        if (! $isActive && ($user->id === auth()->id() || $user->hasRole('super-admin'))) {
            return back()->withInput()->withErrors([
                'is_active' => $user->id === auth()->id()
                    ? 'نمی‌توانید حساب کاربری خودتان را غیرفعال کنید.'
                    : 'کاربر super-admin قابل غیرفعال‌شدن نیست.',
            ]);
        }

        $updateData = [
            'name'         => $data['name'],
            'display_name' => $data['display_name'] ?? null,
            'email'        => $data['email'],
            'phone'        => $data['phone'] ?? null,
            'bio'          => $data['bio'] ?? null,
            'is_active'    => $isActive,
        ];

        // رمز فقط در صورتی تغییر می‌کند که فیلد پر شده باشد
        if (! empty($data['password'])) {
            $updateData['password'] = Hash::make($data['password']);
        }

        // آپلود آواتار جدید
        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                $this->mediaService->deleteImage($user->avatar);
            }
            $uploaded               = $this->mediaService->uploadImage($request->file('avatar'), 'avatars');
            $updateData['avatar']   = $uploaded['original'];
        }

        $user->update($updateData);

        // به‌روزرسانی نقش: sync کامل
        $user->syncRoles([$data['role']]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', "کاربر {$user->name} با موفقیت به‌روزرسانی شد.");
    }

    /**
     * حذف کاربر — super-admin قابل حذف نیست
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->hasRole('super-admin')) {
            return back()->withErrors([
                'delete' => 'کاربر super-admin قابل حذف نیست.',
            ]);
        }

        // جلوگیری از حذف کاربر جاری
        if ($user->id === auth()->id()) {
            return back()->withErrors([
                'delete' => 'نمی‌توانید حساب کاربری خودتان را حذف کنید.',
            ]);
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', "کاربر {$name} با موفقیت حذف شد.");
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'name.required'          => 'نام کاربر الزامی است.',
            'email.required'         => 'ایمیل کاربر الزامی است.',
            'email.email'            => 'فرمت ایمیل صحیح نیست.',
            'email.unique'           => 'این ایمیل قبلاً ثبت شده است.',
            'password.required'      => 'رمز عبور الزامی است.',
            'password.confirmed'     => 'تکرار رمز عبور مطابقت ندارد.',
            'role.required'          => 'انتخاب نقش الزامی است.',
            'role.exists'            => 'نقش انتخاب‌شده معتبر نیست.',
            'avatar.image'           => 'فایل آپلودی باید تصویر باشد.',
            'avatar.max'             => 'حجم تصویر نباید بیشتر از ۲ مگابایت باشد.',
        ];
    }
}
