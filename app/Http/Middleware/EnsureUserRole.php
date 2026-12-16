<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Handle an incoming request by verifying active status and user role.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if ($user->is_active !== true) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Akaun anda telah dinyahaktifkan. Sila hubungi guru anda.',
                ]);
        }

        if ($roles !== [] && ! in_array($user->role, $roles, true)) {
            if ($user->isStudent()) {
                return redirect()->route('modul1.index');
            }

            if ($user->isTeacher()) {
                return redirect()->route('guru.dashboard');
            }

            abort(403, 'Anda tidak mempunyai kebenaran untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}
