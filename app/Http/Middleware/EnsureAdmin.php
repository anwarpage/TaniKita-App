<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isStaff()) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Akses khusus tim internal TaniKita.'], 403);
            }

            return redirect()->route('login')->with('error', 'Silakan masuk menggunakan akun Tim / Admin TaniKita.');
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Akun staff Anda sedang dinonaktifkan.'], 403);
            }

            return redirect()->route('login')->with('error', 'Akun staff Anda sedang dinonaktifkan oleh Super Admin.');
        }

        if ($permission !== null && ! $user->hasPermission($permission)) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Role Anda tidak memiliki izin untuk aksi ini.'], 403);
            }

            abort(403, 'Role Anda tidak memiliki akses ke modul ini.');
        }

        return $next($request);
    }
}
