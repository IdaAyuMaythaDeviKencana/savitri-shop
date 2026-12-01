@extends('layouts.auth')

@section('title', 'Masuk | Savitri Shop')

@section('content')
    <div class="auth-visual">
        @if (is_file(public_path('images/produk/PD-XL-50RB/PD50_BiruTua.jpg')))
            <img src="{{ asset('images/produk/PD-XL-50RB/PD50_BiruTua.jpg') }}"
                 alt="Koleksi kebaya Savitri Shop" class="auth-visual__img">
        @else
            <div class="auth-visual__icon"><i class="bi bi-image"></i></div>
            <p class="auth-visual__label">Area Visual Produk (1:1)</p>
            <p class="auth-visual__size">360 × 360 px</p>
        @endif
    </div>

    <section class="auth-card">
        <h1>Selamat Datang di Savitri Shop</h1>
        <p class="auth-card__sub">Silakan masuk ke akun Anda untuk melanjutkan.</p>

        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf

            <div class="auth-field">
                <label for="email">Alamat Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       placeholder="nama@email.com" autocomplete="email" required autofocus
                       class="@error('email') is-invalid @enderror">
                @error('email') <div class="auth-error">{{ $message }}</div> @enderror
            </div>

            <div class="auth-field">
                <label for="password">Kata Sandi</label>
                <div class="auth-field__control">
                    <input type="password" id="password" name="password"
                           placeholder="••••••••" autocomplete="current-password" required
                           class="@error('password') is-invalid @enderror">
                    <button type="button" class="auth-toggle" data-toggle-password="password"
                            aria-label="Tampilkan kata sandi"><i class="bi bi-eye"></i></button>
                </div>
                @error('password') <div class="auth-error">{{ $message }}</div> @enderror
            </div>

            <div class="auth-row">
                <label class="auth-check">
                    <input type="checkbox" name="remember" value="1"> Ingat saya
                </label>
            </div>

            <button type="submit" class="auth-btn">Masuk</button>

            <p class="auth-switch">
                Belum punya akun? <a href="{{ route('register') }}" class="auth-link">Daftar sekarang.</a>
            </p>
        </form>
    </section>
@endsection