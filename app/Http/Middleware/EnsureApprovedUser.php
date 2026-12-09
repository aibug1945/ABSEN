<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureApprovedUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if (! $user->isApproved()) {
            $message = $user->isPending()
                ? 'Akun Anda masih menunggu persetujuan Admin.'
                : 'Pendaftaran akun Anda ditolak oleh Admin.' . ($user->rejection_reason ? ' Alasan: ' . $user->rejection_reason : '');

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('warning', $message);
        }

        return $next($request);
    }
}
