<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Informasi Lomba') | {{ $namaSitus ?? 'SILOMBA' }}</title>
    <meta name="description" content="@yield('description', 'Informasi lomba mahasiswa UIN Imam Bonjol Padang: persyaratan, pendaftaran, hasil seleksi, pemenang, dan sertifikat.')">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <script>
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark-mode');
        }
    </script>
    <style>
        html.dark-mode body, html.dark-mode h1, html.dark-mode h2, html.dark-mode h3, html.dark-mode p,
        html.dark-mode span, html.dark-mode td, html.dark-mode th, html.dark-mode dd { color: #f1f5f9; }
        html.dark-mode body { background: #0f172a; }
        html.dark-mode .card, html.dark-mode table, html.dark-mode th, html.dark-mode td, html.dark-mode .table-wrapper { background: #1e293b; border-color: #334155; }
        html.dark-mode .public-hero h1, html.dark-mode .public-hero p { color: #fff; }
    </style>
</head>
<body class="public-body">
<header class="public-header">
    <div class="public-header-inner">
        <a class="public-brand" href="{{ route('landing') }}">
            <span class="brand-icon"><img src="{{ asset('picture/logo silomba.png') }}" alt="Logo SILOMBA"></span>
            <span>
                <strong>{{ $namaSitus ?? 'SILOMBA' }}</strong>
                <small>Sistem Informasi Lomba · UIN Imam Bonjol Padang</small>
            </span>
        </a>
        <nav class="public-nav" aria-label="Navigasi publik">
            <button type="button" class="theme-toggle" id="themeToggle" aria-label="Ganti tema">🌙</button>
            @auth
                <a class="btn btn-primary btn-sm" href="{{ route('dashboard') }}">Dashboard</a>
            @else
                <a class="btn btn-outline btn-sm" href="{{ route('login') }}">Masuk</a>
                <a class="btn btn-outline btn-sm" href="{{ route('mahasiswa.daftar') }}">Daftar Mahasiswa</a>
                <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Daftar PIC</a>
            @endauth
        </nav>
    </div>
</header>

<main class="public-main">
    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @yield('content')
</main>

<footer class="public-footer">
    <p>&copy; {{ date('Y') }} <strong>{{ $namaSitus ?? 'SILOMBA' }}</strong> — Sistem Informasi Lomba · UIN Imam Bonjol Padang</p>
    <p class="small">Pendaftaran lomba dilakukan melalui tautan resmi yang dicantumkan penyelenggara pada tiap halaman lomba.</p>
</footer>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggle = document.getElementById('themeToggle');
        toggle.textContent = localStorage.getItem('theme') === 'dark' ? '☀️' : '🌙';
        toggle.addEventListener('click', function () {
            const dark = !document.documentElement.classList.contains('dark-mode');
            document.documentElement.classList.toggle('dark-mode', dark);
            localStorage.setItem('theme', dark ? 'dark' : 'light');
            toggle.textContent = dark ? '☀️' : '🌙';
        });
    });
</script>
@stack('scripts')
</body>
</html>
