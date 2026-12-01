<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Savitri Shop')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/auth.css') }}" rel="stylesheet">
</head>
<body class="auth">

    <header class="auth-header">
        <a href="{{ url('/') }}" class="auth-brand">
            @if (is_file(public_path('images/logo_savitrishop.png')))
                <img src="{{ asset('images/logo_savitrishop.png') }}" alt="Logo Savitri Shop" class="auth-brand__logo">
            @endif
            <span>Savitri Shop</span>
        </a>
        <a href="{{ url('/') }}" class="auth-back">
            <i class="bi bi-arrow-left"></i> Kembali ke Beranda
        </a>
    </header>

    @if (session('status'))
        <div class="auth-alert" role="status">{{ session('status') }}</div>
    @endif

    <main class="auth-main">
        @yield('content')
    </main>

    <footer class="auth-footer">
        &copy; {{ date('Y') }} Savitri Shop. Seluruh hak cipta dilindungi.
    </footer>

    <script>
        document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.dataset.togglePassword);
                var icon = btn.querySelector('i');
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                icon.classList.toggle('bi-eye', !show);
                icon.classList.toggle('bi-eye-slash', show);
                btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            });
        });
    </script>
</body>
</html>