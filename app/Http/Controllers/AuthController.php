<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Proses login karyawan menggunakan guard 'karyawan'.
     * Karyawan login menggunakan NIK + Password (bukan email).
     */
    public function proseslogin(Request $request)
    {
        $request->validate([
            'nik' => 'required|string',
            'password' => 'required|string',
        ]);

        $credentials = [
            'nik' => $request->nik,
            'password' => $request->password,
        ];

        if (Auth::guard('karyawan')->attempt($credentials)) {
            $request->session()->regenerate(); // Cegah session fixation attack

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'nik' => 'NIM atau Password yang Anda masukkan salah.',
        ])->withInput($request->only('nik'));
    }

    /**
     * Proses logout karyawan.
     * Menghapus session dan redirect ke halaman login.
     */
    public function logout(Request $request)
    {
        Auth::guard('karyawan')->logout();

        $request->session()->invalidate();    // Hapus semua data session
        $request->session()->regenerateToken(); // Regenerasi CSRF token

        return redirect('/')->with('success', 'Anda berhasil logout.');
    }

    public function formLoginAdmin()
    {
        if (Auth::guard('web')->check()) {
            return redirect('/panel');
        }

        return view('auth.loginadmin');
    }

    public function prosesLoginAdmin(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended('/panel');
        }

        return back()
            ->withErrors(['email' => 'Email atau password yang Anda masukkan salah.'])
            ->withInput($request->only('email'));
    }

    public function logoutAdmin(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Anda berhasil logout.');
    }
}
