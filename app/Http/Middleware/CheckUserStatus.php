<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckUserStatus
{
    /** Akun yang dinonaktifkan langsung dikeluarkan, termasuk yang sedang login. */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            $peran = $user->role;

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $tujuan = match ($peran) {
                'admin' => '/admin',
                'owner' => '/owner',
                default => '/login',
            };

            return redirect($tujuan)->withErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi atasan Anda.']);
        }

        return $next($request);
    }
}