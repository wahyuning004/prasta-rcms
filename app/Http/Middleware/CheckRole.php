<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // 1. Pastikan pengguna sudah login
        $user = $request->user();
        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
            }

            return redirect()->route('login')
                ->with('error', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
        }

        $userRole = strtolower(trim($user->role ?? ''));

        // 2. Normalisasi daftar role yang diizinkan (mendukung parameter dipisah koma)
        $allowedRoles = [];
        foreach ($roles as $roleGroup) {
            foreach (explode(',', $roleGroup) as $r) {
                $roleClean = strtolower(trim($r));
                $allowedRoles[] = $roleClean;

                // Pemetaan alias peran
                if ($roleClean === 'admin') {
                    $allowedRoles[] = 'direktur';
                } elseif ($roleClean === 'klien') {
                    $allowedRoles[] = 'klient';
                    $allowedRoles[] = 'client';
                } elseif ($roleClean === 'legal') {
                    $allowedRoles[] = 'konsultan';
                } elseif ($roleClean === 'officer' || $roleClean === 'petugas') {
                    $allowedRoles[] = 'officer';
                    $allowedRoles[] = 'petugas';
                } elseif (in_array($roleClean, ['staff', 'staf'])) {
                    $allowedRoles = array_merge($allowedRoles, [
                        'marketing', 'legal', 'finance', 'officer', 'konsultan', 'petugas',
                    ]);
                }
            }
        }

        // 3. Verifikasi apakah role pengguna termasuk yang diizinkan (RBAC ketat)
        if (! in_array($userRole, $allowedRoles)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Akses ditolak. Akun Anda tidak memiliki izin untuk membuka halaman tersebut.',
                ], 403);
            }

            $dashboardRoute = $user->getDashboardRoute();

            return redirect()->route($dashboardRoute)
                ->with('error', 'Akses ditolak (RBAC). Akun Anda ('.$user->getRoleLabel().') tidak memiliki izin untuk membuka halaman tersebut.');
        }

        // 4. Pembatasan akses dashboard pelanggan berdasarkan status verifikasi akun (backend-enforced)
        if ($user->isKlien() && ! $user->isAccountApproved()) {
            $isRejected = $user->isAccountRejected();
            $userId = $user->id;

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $isRejected
                        ? 'Akun Anda ditolak oleh tim marketing.'
                        : 'Akun Anda sedang dalam proses verifikasi oleh tim marketing PRasta Solusi Indonesia. Silakan tunggu konfirmasi sebelum mengakses dashboard.',
                    'status' => $user->getNormalizedAccountStatus(),
                    'rejection_reason' => $isRejected ? $user->rejection_reason : null,
                ], 403);
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($isRejected) {
                $request->session()->put('rejected_user_id', $userId);

                return redirect()->route('verification.rejected')
                    ->with('error', 'Akun Anda ditolak oleh tim marketing. Anda tidak dapat mengakses dashboard pelanggan.');
            }

            $request->session()->put('pending_verification_user_id', $userId);

            return redirect()->route('verification.pending')
                ->with('warning', 'Registrasi berhasil! Akun Anda sedang dalam proses verifikasi oleh tim marketing PRasta Solusi Indonesia. Silakan tunggu konfirmasi sebelum mengakses dashboard.');
        }

        return $next($request);
    }
}
