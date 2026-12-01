<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama'       => ['required', 'string', 'max:100'],
            'email'      => ['required', 'email', 'max:100', 'unique:users,email'],
            'password'   => ['required', 'string', 'min:8', 'confirmed'],
            'no_telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+]{8,20}$/'],
            'alamat'     => ['nullable', 'string', 'max:500'],
        ]);

        // Role ditetapkan oleh aplikasi, bukan dari input form atau pola email.
        // Registrasi publik hanya menghasilkan akun pelanggan.
        $user = new User();

        $user->forceFill([
            'nama'       => $data['nama'],
            'email'      => $data['email'],
            'password'   => $data['password'],
            'no_telepon' => $data['no_telepon'],
            'alamat'     => $data['alamat'] ?? null,
            'role'       => 'pelanggan',
        ])->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/')->with('status', 'Registrasi berhasil. Selamat datang!');
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau password salah.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        if (Auth::user()->isAdmin()) {
            return redirect('/admin/dashboard');
        }

        return redirect()->intended('/');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}