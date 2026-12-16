<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModul1Enabled
{
    /**
     * Handle an incoming request by verifying that Modul 1 is enabled for the student.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if ($user->isStudent()) {
            $permission = $user->permission;

            if ($permission !== null && $permission->modul1_enabled === false) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Akses ke Modul 1 telah disekat buat sementara waktu oleh guru anda.',
                    ], 403);
                }

                return response()->view('modul1.disabled', [], 403);
            }
        }

        return $next($request);
    }
}
