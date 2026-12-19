<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Savitri Shop')</title>
    <meta name="description" content="@yield('meta_description', 'Savitri Shop, toko kebaya dan kain kebaya di Denpasar, Bali. Tersedia kebaya ready stock dan kebaya custom.')">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/site.css') }}" rel="stylesheet">
    @stack('styles')
    @stack('head')
</head>
<body class="site">

    <header class="site-header">
        <div class="container site-header__inner">
            <a href="{{ url('/') }}" class="site-brand">
                @if (is_file(public_path('images/logo_savitrishop.png')))
                    <img src="{{ asset('images/logo_savitrishop.png') }}" alt="Logo Savitri Shop" class="site-brand__logo">
                @endif
                <span>Savitri Shop</span>
            </a>

            <nav class="site-nav" aria-label="Navigasi utama">
                <a href="{{ url('/') }}" class="{{ request()->is('/') ? 'is-active' : '' }}">Beranda</a>
                <a href="{{ url('/kebaya') }}" class="{{ request()->is('kebaya*') ? 'is-active' : '' }}">Kebaya</a>
                <a href="{{ url('/kain-kebaya') }}" class="{{ request()->is('kain-kebaya*') ? 'is-active' : '' }}">Kain Kebaya</a>
            </nav>

            <div class="site-actions">
                @auth
                    @if (! auth()->user()->isAdmin())
                        <a href="{{ route('keranjang.index') }}" class="btn btn--ghost btn--sm"><i class="bi bi-bag"></i> {{ count(session('keranjang', [])) }}</a>
                    @endif
                    
                    <span class="site-user">Halo, <strong>{{ auth()->user()->nama }}</strong></span>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="btn btn--ghost btn--sm">Dashboard</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn--ghost btn--sm">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn--ghost btn--sm">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn--primary btn--sm">Daftar</a>
                @endauth
                
            </div>
        </div>
    </header>

    @if (session('status'))
        <div class="container"><div class="site-alert" role="status">{{ session('status') }}</div></div>
    @endif

    <main>
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container site-footer__inner">
            <div>
                <h2>Savitri Shop</h2>
                <p>Kebaya dan kain kebaya, Denpasar Utara, Bali.</p>
                <p>Melayani sejak 2016.</p>
            </div>
            <div>
                <h2>Belanja</h2>
                <ul>
                    <li><a href="{{ url('/kebaya') }}">Kebaya</a></li>
                    <li><a href="{{ url('/kain-kebaya') }}">Kain Kebaya</a></li>
                    <li><a href="{{ url('/custom') }}">Pesan Custom</a></li>
                </ul>
            </div>
                        <div>
                <h2>Hubungi Kami</h2>
                @php
                    $wa = config('services.toko.whatsapp');
                    $ig = config('services.toko.instagram');
                @endphp
                <div class="site-cta">
                    @if ($wa)
                        <a href="https://wa.me/{{ preg_replace('/\D/', '', $wa) }}?text={{ rawurlencode('Halo Savitri Shop, saya ingin bertanya tentang kebaya.') }}"
                           target="_blank" rel="noopener" class="btn btn--primary btn--sm"><i class="bi bi-whatsapp"></i> Chat WhatsApp</a>
                    @endif
                    @if ($ig && str_starts_with($ig, 'https://'))
                        <a href="{{ $ig }}" target="_blank" rel="noopener" class="btn btn--ghost btn--sm"><i class="bi bi-instagram"></i> Instagram</a>
                    @endif
                </div>
            </div>
        </div>
        <div class="site-copy">&copy; {{ date('Y') }} Savitri Shop. Seluruh hak cipta dilindungi.</div>
    </footer>
</body>
</html>