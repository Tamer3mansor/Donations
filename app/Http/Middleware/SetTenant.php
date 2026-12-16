<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * بعد تسجيل الدخول بنحدد الجهة الحالية مرة واحدة لكل طلب،
 * والـ Global Scope بيستخدمها في كل استعلام.
 */
class SetTenant
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null) {
            if (! $user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'الحساب موقوف. كلّم مدير الجهة.',
                ]);
            }

            $this->tenant->set((int) $user->institution_id);
        }

        return $next($request);
    }
}
