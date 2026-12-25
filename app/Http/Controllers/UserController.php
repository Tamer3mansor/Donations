<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        return view('users.index', [
            'users' => User::query()
                ->where('institution_id', app(\App\Support\TenantContext::class)->requireId())
                ->orderBy('name')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.create', ['roles' => User::roles()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)],
            'role' => ['required', Rule::in(array_keys(User::roles()))],
        ]);

        User::create([
            'institution_id' => app(\App\Support\TenantContext::class)->requireId(),
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'is_active' => true,
        ]);

        return redirect()->route('users.index')->with('status', 'تم إضافة المستخدم.');
    }

    /**
     * "حذف" المستخدم هنا = تعطيل بس: الصف بيفضل موجود عشان الحركات القديمة
     * تفضل مربوطة باسمه، وبيتقفل عليه الدخول من غير ما يتشال أي بيانات.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $user->update(['is_active' => false]);

        return redirect()->route('users.index')->with('status', 'تم إيقاف الحساب (مش محذوف، عشان الحركات القديمة تفضل مربوطة بيه).');
    }

    public function activate(Request $request, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $user->update(['is_active' => true]);

        return redirect()->route('users.index')->with('status', 'تم تنشيط الحساب تاني.');
    }
}
