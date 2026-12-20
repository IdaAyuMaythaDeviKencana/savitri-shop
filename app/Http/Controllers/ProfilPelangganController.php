<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfilPelangganController extends Controller
{
    public function index(Request $request): View
    {
        return view('profil.index', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama'       => ['required', 'string', 'max:100'],
            'no_telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+]{8,20}$/'],
            'alamat'     => ['nullable', 'string', 'max:500'],
        ]);

        // Email dan role tidak dapat diubah dari sini
        $request->user()->update($data);

        return redirect()->route('profil.index')->with('status', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request): RedirectResponse
    {
        $request->validateWithBag('password', [
            'password_lama' => ['required', 'current_password'],
            'password_baru' => ['required', 'string', 'min:8', 'confirmed', 'different:password_lama'],
        ], [
            'password_lama.current_password' => 'Kata sandi saat ini salah.',
            'password_baru.min'              => 'Kata sandi baru minimal 8 karakter.',
            'password_baru.confirmed'        => 'Konfirmasi kata sandi tidak cocok.',
            'password_baru.different'        => 'Kata sandi baru tidak boleh sama dengan yang lama.',
        ]);

        $user = $request->user();
        $user->password = $request->input('password_baru');
        $user->save();
        $request->session()->regenerate();

        return redirect()->route('profil.index')->with('status', 'Kata sandi berhasil diubah.');
    }
}