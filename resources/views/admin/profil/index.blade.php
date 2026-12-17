@extends('layouts.admin')

@section('title', 'Profil Admin')
@section('crumb', 'Profil Admin')
@section('module', 'Pengaturan Akun dan Keamanan')

@section('content')
@php
    $bln = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
@endphp

<div class="adm-head">
    <h1>Profil Admin</h1>
    <p>Kelola data diri dan keamanan akun administrator Savitri Shop.</p>
</div>

<section class="panel">
    <div class="panel__head"><h2>Informasi Akun</h2></div>
    <div class="panel__body acc-info">
        <div class="avatar-lg"><i class="bi bi-person"></i></div>
        <div class="box"><small>Peran akses</small><b>Administrator</b></div>
        <div class="box"><small>Status akun</small><b style="color:var(--ok)">Aktif</b></div>
        <div class="box"><small>Terdaftar sejak</small><b>{{ $user->created_at ? $user->created_at->format('d') . ' ' . $bln[(int) $user->created_at->format('n')] . ' ' . $user->created_at->format('Y') : '-' }}</b></div>
    </div>
</section>

<div class="grid-2" style="align-items:start">
    <section class="panel">
        <div class="panel__head"><h2>Edit Profil</h2></div>
        <form method="POST" action="{{ route('admin.profil.update') }}" class="panel__body" data-once>
            @csrf
            <div class="field" style="margin-bottom:14px">
                <label for="nama">Nama lengkap <span class="req">*</span></label>
                <input type="text" id="nama" name="nama" maxlength="100" required
                       value="{{ old('nama', $user->nama) }}" class="input @error('nama') is-invalid @enderror">
                @error('nama') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field" style="margin-bottom:14px">
                <label for="email">Email akun</label>
                <input type="email" id="email" value="{{ $user->email }}" class="input" readonly>
                <div class="hint">Email dipakai untuk masuk dan tidak dapat diubah dari halaman ini.</div>
            </div>
            <div class="field" style="margin-bottom:14px">
                <label for="no_telepon">Nomor telepon <span class="req">*</span></label>
                <input type="text" id="no_telepon" name="no_telepon" maxlength="20" required
                       value="{{ old('no_telepon', $user->no_telepon) }}" class="input @error('no_telepon') is-invalid @enderror" placeholder="08xxxxxxxxxx">
                @error('no_telepon') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field" style="margin-bottom:18px">
                <label for="alamat">Alamat</label>
                <textarea id="alamat" name="alamat" rows="3" maxlength="500"
                          class="textarea @error('alamat') is-invalid @enderror">{{ old('alamat', $user->alamat) }}</textarea>
                @error('alamat') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px">
                <a href="{{ route('admin.profil.index') }}" class="btn btn--ghost">Batal</a>
                <button type="submit" class="btn btn--primary"><i class="bi bi-check-lg"></i> Simpan Perubahan</button>
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="panel__head"><h2>Ubah Kata Sandi</h2></div>
        <form method="POST" action="{{ route('admin.profil.password') }}" class="panel__body" data-once>
            @csrf
            @foreach ([
                ['password_lama', 'Kata sandi saat ini', 'current-password'],
                ['password_baru', 'Kata sandi baru', 'new-password'],
                ['password_baru_confirmation', 'Konfirmasi kata sandi baru', 'new-password'],
            ] as [$nama, $label, $ac])
                <div class="field" style="margin-bottom:14px">
                    <label for="{{ $nama }}">{{ $label }} <span class="req">*</span></label>
                    <div class="pw">
                        <input type="password" id="{{ $nama }}" name="{{ $nama }}" autocomplete="{{ $ac }}" required
                               class="input @error($nama, 'password') is-invalid @enderror">
                        <button type="button" data-toggle="{{ $nama }}" aria-label="Tampilkan kata sandi"><i class="bi bi-eye"></i></button>
                    </div>
                    @if ($nama === 'password_baru') <div class="hint">Minimal 8 karakter.</div> @endif
                    @error($nama, 'password') <div class="err">{{ $message }}</div> @enderror
                </div>
            @endforeach
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:18px">
                <button type="submit" class="btn btn--primary"><i class="bi bi-key"></i> Ubah Kata Sandi</button>
            </div>
        </form>
    </section>
</div>

<script>
    document.querySelectorAll('[data-toggle]').forEach(function (b) {
        b.addEventListener('click', function () {
            var i = document.getElementById(b.dataset.toggle);
            var show = i.type === 'password';
            i.type = show ? 'text' : 'password';
            b.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    });
    document.querySelectorAll('form[data-once]').forEach(function (f) {
        f.addEventListener('submit', function () {
            f.querySelectorAll('button[type="submit"]').forEach(function (x) { x.disabled = true; });
        });
    });
</script>
@endsection