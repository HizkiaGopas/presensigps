<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DosenAuthController extends Controller
{
    public function formLogin()
    {
        if (Auth::guard('dosen')->check()) {
            return redirect()->route('dosen.dashboard');
        }

        return view('dosen.auth.login');
    }

    public function prosesLogin(Request $request)
    {
        $credentials = $request->validate([
            'nidn_nip' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::guard('dosen')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('dosen.dashboard'));
        }

        return back()
            ->withErrors(['nidn_nip' => 'NIDN/NIP atau password yang Anda masukkan salah.'])
            ->withInput($request->only('nidn_nip'));
    }

    public function logout(Request $request)
    {
        Auth::guard('dosen')->logout();

        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('dosen.login')->with('success', 'Anda berhasil keluar dari Portal Dosen.');
    }
}
