<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function proseslogin(Request $request)
    {
        $request->validate([
            'password' => ['required', 'string'],
            'nim' => ['required_without_all:nik,email', 'nullable', 'string'],
            'nik' => ['required_without_all:nim,email', 'nullable', 'string'],
            'email' => ['required_without_all:nim,nik', 'nullable', 'string'],
        ]);

        $loginInput = trim((string) ($request->input('nim') ?? $request->input('nik') ?? $request->input('email') ?? ''));
        $errorField = $request->filled('nim') ? 'nim' : ($request->filled('email') ? 'email' : 'nik');
        $throttleKey = Str::lower($loginInput).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                $errorField => 'Terlalu banyak percobaan login. Silakan coba lagi dalam '.$seconds.' detik.',
            ])->withInput($request->only('nim', 'nik', 'email'));
        }

        $user = User::where('nim', $loginInput)
            ->orWhere('email', $loginInput)
            ->first();

        if ($user !== null) {
            if (Hash::check($request->string('password')->toString(), $user->password)) {
                RateLimiter::clear($throttleKey);
                Auth::guard('web')->login($user, $request->boolean('remember'));
                $request->session()->regenerate();

                if ($user->role === 'dosen') {
                    return redirect()->intended(route('dosen.dashboard'));
                }

                return redirect()->intended(route('admin.dashboard'));
            }

            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                $errorField => 'NIM/Email atau kata sandi yang Anda masukkan salah.',
            ])->withInput($request->only('nim', 'nik', 'email'));
        }

        $karyawan = Karyawan::where('nik', $loginInput)->first();

        if ($karyawan !== null && Hash::check($request->string('password')->toString(), $karyawan->password)) {
            RateLimiter::clear($throttleKey);
            Auth::guard('karyawan')->login($karyawan, $request->boolean('remember'));
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            $errorField => 'NIM/Email atau kata sandi yang Anda masukkan salah.',
        ])->withInput($request->only('nim', 'nik', 'email'));
    }

    public function logout(Request $request)
    {
        Auth::guard('karyawan')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Anda berhasil logout.');
    }

    public function formLoginAdmin()
    {
        if (Auth::guard('web')->check()) {
            $user = Auth::guard('web')->user();

            if ($user !== null && $user->role === 'dosen') {
                return redirect()->route('dosen.dashboard');
            }

            return redirect()->route('admin.dashboard');
        }

        return redirect('/');
    }

    public function prosesLoginAdmin(Request $request)
    {
        return $this->proseslogin($request);
    }

    public function logoutAdmin(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Anda berhasil logout.');
    }
}
