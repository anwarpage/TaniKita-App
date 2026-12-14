<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Akun Anda sedang dinonaktifkan.'], 403);
            }

            return redirect()->route('login')->with('error', 'Akun Anda sedang dinonaktifkan. Hubungi admin TaniKita.');
        }

        if ($user && $user->isStaff()) {
            $message = 'Akun Tim Internal / Admin tidak dapat melakukan transaksi belanja di katalog utama. Gunakan akun pelanggan terpisah untuk berbelanja.';

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $message,
                ], 403);
            }

            return redirect()->route('admin.dashboard')->with('error', $message);
        }

        return $next($request);
    }
}
