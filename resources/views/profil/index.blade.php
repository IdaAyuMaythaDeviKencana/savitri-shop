@extends('layouts.site')
@section('title', 'Profil | Savitri Shop')
@push('styles') <link href="{{ asset('css/keranjang.css') }}" rel="stylesheet"> @endpush
@push('head') <meta name="robots" content="noindex, nofollow"> @endpush

@section('content')
<div class="container kt-head"><h1>Profil Saya</h1><p>Kelola data diri dan keamanan akun.</p></div>
<div class="container" style="max-width:720px;margin:0 auto 24px">
    <section class="kr-box">
        <h2>Data Diri</h2>
        <form method="POST" action="{{ route('profil.update') }}" class="kr-form">
            @csrf
            <div class="full"><label for="email">Email (tidak dapat diubah)</label>
                <input id="email" value="{{ $user->email }}" readonly style="background:#FEF6F4"></div>
            <div><label for="nama">Nama lengkap</label>
                <input id="nama" name="nama" maxlength="100" required value="{{ old('nama', $user->nama) }}" class="@error('nama') is-invalid @enderror">
                @error('nama') <div class="err">{{ $message }}</div> @enderror</div>
            <div><label for="no_telepon">Nomor telepon</label>
                <input id="no_telepon" name="no_telepon" maxlength="20" required value="{{ old('no_telepon', $user->no_telepon) }}" class="@error('no_telepon') is-invalid @enderror">
                @error('no_telepon') <div class="err">{{ $message }}</div> @enderror</div>
            <div class="full"><label for="alamat">Alamat</label>
                <textarea id="alamat" name="alamat" maxlength="500" class="@error('alamat') is-invalid @enderror">{{ old('alamat', $user->alamat) }}</textarea>
                @error('alamat') <div class="err">{{ $message }}</div> @enderror</div>
            <div class="full" style="text-align:right"><button class="btn btn--primary">Simpan Perubahan</button></div>
        </form>
    </section>

    <section class="kr-box">
        <h2>Ubah Kata Sandi</h2>
        <form method="POST" action="{{ route('profil.password') }}" class="kr-form">
            @csrf
            @foreach ([['password_lama', 'Kata sandi saat ini', 'current-password'], ['password_baru', 'Kata sandi baru (minimal 8 karakter)', 'new-password'], ['password_baru_confirmation', 'Konfirmasi kata sandi baru', 'new-password']] as [$n, $label, $ac])
                <div class="full"><label for="{{ $n }}">{{ $label }}</label>
                    <input type="password" id="{{ $n }}" name="{{ $n }}" autocomplete="{{ $ac }}" required class="@error($n, 'password') is-invalid @enderror">
                    @error($n, 'password') <div class="err">{{ $message }}</div> @enderror</div>
            @endforeach
            <div class="full" style="text-align:right"><button class="btn btn--primary">Ubah Kata Sandi</button></div>
        </form>
    </section>
</div>
@endsection