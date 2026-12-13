<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->is_active) {
            return redirect()->to(Auth::user()->dashboardRoute());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'portal' => ['nullable', 'in:karyawan,atasan,finance,admin'],
            'identity' => ['required', 'string', 'max:80'],
            'password' => ['required', 'string'],
        ], [
            'identity.required' => 'Masukkan NIK (Karyawan) atau Username akun Anda.',
            'password.required' => 'Masukkan password akun Anda.',
        ]);

        $portal = $data['portal'] ?? null;
        $identity = trim($data['identity']);
        $throttleKey = Str::lower($identity) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()
                ->withInput($request->only('identity', 'portal'))
                ->withErrors(['identity' => "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$seconds} detik."]);
        }

        // Indexed lookup without whereRaw() so MySQL/SQLite use UNIQUE INDEX on nik / username
        $query = User::query()->select([
            'id', 'username', 'nik', 'name', 'password', 'role', 'permissions',
            'division_code', 'division_name', 'supervisor_id', 'is_active',
        ]);

        if ($portal === 'karyawan') {
            $user = $query->where('nik', strtoupper($identity))->first();
            if (!$user) {
                // Allow username fallback only if it matches a karyawan
                $user = User::query()
                    ->select(['id', 'username', 'nik', 'name', 'password', 'role', 'permissions', 'division_code', 'division_name', 'supervisor_id', 'is_active'])
                    ->where('username', strtolower($identity))
                    ->where('role', 'karyawan')
                    ->first();
            }
        } elseif (in_array($portal, ['atasan', 'finance', 'admin'], true)) {
            $user = $query->where('username', strtolower($identity))->first();
        } else {
            $user = $query->where('username', strtolower($identity))
                ->orWhere('nik', strtoupper($identity))
                ->first();
        }

        if (!$user || !Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            return back()
                ->withInput($request->only('identity', 'portal'))
                ->withErrors(['identity' => 'Identitas atau password yang Anda masukkan tidak sesuai.']);
        }

        if (!$user->is_active) {
            RateLimiter::hit($throttleKey, 60);
            return back()
                ->withInput($request->only('identity', 'portal'))
                ->withErrors(['identity' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Admin.']);
        }

        if ($portal && $user->role !== $portal) {
            return back()
                ->withInput($request->only('identity', 'portal'))
                ->withErrors(['portal' => 'Akun Anda terdaftar sebagai ' . $user->roleLabel() . '. Silakan pilih portal ' . $user->roleLabel() . '.']);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user);
        $request->session()->regenerate();

        UserAuditLog::record(
            'auth',
            'Login Portal',
            $user->username,
            "Login berhasil ke portal {$user->roleLabel()} ({$user->division_code}).",
            $user,
            $user->id,
            $request->ip()
        );

        return redirect()->to($user->dashboardRoute())
            ->with('status', 'Selamat datang, ' . $user->name . ' (' . $user->roleLabel() . ' · ' . $user->division_code . ').');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            UserAuditLog::record(
                'auth',
                'Logout Portal',
                $user->username,
                "Keluar dari portal {$user->roleLabel()}.",
                $user,
                $user->id,
                $request->ip()
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah berhasil keluar dari sistem.');
    }
}
