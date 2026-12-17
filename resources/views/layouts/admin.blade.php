<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') | Savitri Shop</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="admin">
<div class="adm">

    <aside class="adm-side">
        <a href="{{ route('admin.dashboard') }}" class="adm-side__brand">
            @if (is_file(public_path('images/logo_savitrishop.png')))
                <img src="{{ asset('images/logo_savitrishop.png') }}" alt="Logo Savitri Shop">
            @endif
            <span>Savitri Shop</span>
        </a>

        <div class="adm-profile">
            <strong>{{ auth()->user()->nama }}</strong>
            <span>Admin</span>
        </div>

        <nav class="adm-menu" aria-label="Menu admin">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                <i class="bi bi-grid"></i> Dashboard
            </a>
            <a href="{{ route('admin.produk.index') }}" class="{{ request()->routeIs('admin.produk.*') ? 'is-active' : '' }}">
                <i class="bi bi-archive"></i> Katalog Produk
            </a>
            <a href="{{ route('admin.pesanan.index') }}" class="{{ request()->routeIs('admin.pesanan.*') ? 'is-active' : '' }}">
                <i class="bi bi-receipt"></i> Pesanan
            </a>
            <a href="{{ route('admin.pembayaran.index') }}" class="{{ request()->routeIs('admin.pembayaran.*') ? 'is-active' : '' }}">
                <i class="bi bi-cash-stack"></i> Pembayaran
            </a>
            <a href="{{ route('admin.pengiriman.index') }}" class="{{ request()->routeIs('admin.pengiriman.*') ? 'is-active' : '' }}">
                <i class="bi bi-truck"></i> Pengiriman
            </a>
            <a href="{{ route('admin.laporan.index') }}" class="{{ request()->routeIs('admin.laporan.*') ? 'is-active' : '' }}">
                <i class="bi bi-bar-chart"></i> Laporan
            </a>
            <a href="{{ route('admin.profil.index') }}" class="{{ request()->routeIs('admin.profil.*') ? 'is-active' : '' }}">
                <i class="bi bi-person-gear"></i> Profil Admin
            </a>
        </nav>

        <div class="adm-side__foot">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="adm-logout"><i class="bi bi-box-arrow-right"></i> Keluar</button>
            </form>
        </div>
    </aside>

    <div class="adm-main">
        <header class="adm-top">
            <div class="adm-crumb">Admin / <strong>@yield('crumb', 'Dashboard')</strong></div>
            <div class="adm-who">
                <span>{{ auth()->user()->nama }}</span>
                <span class="adm-avatar"><i class="bi bi-person"></i></span>
            </div>
        </header>

        <div class="adm-content">
            @if (session('status'))
                <div style="margin-bottom:16px;padding:10px 16px;border-radius:10px;background:#EAF6EE;color:#1E5B34;">{{ session('status') }}</div>
            @endif
            @yield('content')
        </div>

        <footer class="adm-foot">
            <span>Savitri Shop Admin &copy; {{ date('Y') }}</span>
            <span>@yield('module', 'Modul Dashboard')</span>
        </footer>
    </div>
</div>
</body>
</html>