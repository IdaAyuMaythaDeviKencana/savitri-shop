@extends('layouts.auth')

@section('title', 'Daftar | Savitri Shop')

@section('content')
    <div class="auth-visual">
        @if (is_file(public_path('images/produk/PD-XL-50RB/PD50_Hijau.jpg')))
            <img src="{{ asset('images/produk/PD-XL-50RB/PD50_Hijau.jpg') }}"
                 alt="Koleksi kebaya Savitri Shop" class="auth-visual__img">
        @else
            <div class="auth-visual__icon"><i class="bi bi-image"></i></div>
            <p class="auth-visual__label">Area Visual Produk (1:1)</p>
            <p class="auth-visual__size">360 × 360 px</p>
        @endif
    </div>

    <section class="auth-card">
        <h1>Buat Akun</h1>
        <p class="auth-card__sub">Daftar untuk mulai berbelanja di Savitri Shop.</p>

        <form method="POST" action="{{ route('register') }}" novalidate>
            @csrf

            <div class="auth-field">
                <label for="nama">Nama Lengkap</label>
                <input type="text" id="nama" name="nama" value="{{ old('nama') }}"
                       placeholder="Nama lengkap Anda" autocomplete="name" required autofocus
                       class="@error('nama') is-invalid @enderror">
                @error('nama') <div class="auth-error">{{ $message }}</div> @enderror
            </div>

            <div class="auth-field">
                <label for="email">Alamat Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       placeholder="nama@email.com" autocomplete="email" required
                       class="@error('email') is-invalid @enderror">
                @error('email') <div class="auth-error">{{ $message }}</div> @enderror
            </div>

            <div class="auth-field">
                <label for="no_telepon">Nomor Telepon</label>
                <input type="text" id="no_telepon" name="no_telepon" value="{{ old('no_telepon') }}"
                       placeholder="Contoh: 08123456789" inputmode="tel" autocomplete="tel" required
                       class="@error('no_telepon') is-invalid @enderror">
                @error('no_telepon') <div class="auth-error">{{ $message }}</div> @enderror
            </div>

            <div class="auth-field">
                <label for="password">Kata Sandi</label>
                <div class="auth-field__control">
                    <input type="password" id="password" name="password"
                           placeholder="Buat kata sandi aman" autocomplete="new-password" required
                           class="@error('password') is-invalid @enderror">
                    <button type="button" class="auth-toggle" data-toggle-password="password"
                            aria-label="Tampilkan kata sandi"><i class="bi bi-eye"></i></button>
                </div>
                @error('password') <div class="auth-error">{{ $message }}</div> @enderror
            </div>

            <div class="auth-field">
                <label for="password_confirmation">Konfirmasi Kata Sandi</label>
                <div class="auth-field__control">
                    <input type="password" id="password_confirmation" name="password_confirmation"
                           placeholder="Ulangi kata sandi Anda" autocomplete="new-password" required>
                    <button type="button" class="auth-toggle" data-toggle-password="password_confirmation"
                            aria-label="Tampilkan kata sandi"><i class="bi bi-eye"></i></button>
                </div>
            </div>

            <button type="submit" class="auth-btn">Daftar</button>

            <p class="auth-switch">
                Sudah punya akun? <a href="{{ route('login') }}" class="auth-link">Masuk</a>
            </p>
        </form>
    </section>
@endsection