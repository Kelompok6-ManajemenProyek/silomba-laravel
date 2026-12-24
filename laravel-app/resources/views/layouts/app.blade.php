<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | {{ $namaSitus ?? 'SILOMBA' }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <script>
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark-mode');
        }
    </script>
    <style>
        html.dark-mode body,
        html.dark-mode h1,
        html.dark-mode h2,
        html.dark-mode h3,
        html.dark-mode p,
        html.dark-mode span,
        html.dark-mode td,
        html.dark-mode th {
            color: #f1f5f9;
        }

        html.dark-mode body {
            background: #0f172a;
        }

        html.dark-mode .card,
        html.dark-mode .stat-card,
        html.dark-mode table,
        html.dark-mode th,
        html.dark-mode td,
        html.dark-mode .table-wrapper {
            background: #1e293b;
            border-color: #334155;
        }

        .sidebar-logout {
            padding: 0;
            border: 0;
            color: var(--surface);
            background: transparent;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
        }
    </style>
</head>
<body>
<div class="app-layout">
    <aside class="sidebar" data-sidebar>
        <div class="sidebar-brand">
            <span class="brand-icon">
                <img src="{{ asset('picture/logo silomba.png') }}" alt="Logo SILOMBA">
            </span>
            <div class="sidebar-brand-text">
                <strong>{{ $namaSitus ?? 'SILOMBA' }}</strong>
                <small>{{ strtoupper(Auth::user()->role) }}</small>
            </div>
        </div>

        <div class="sidebar-profile">
            @if (Auth::user()->foto)
                <img class="avatar" src="{{ route('profile.photo') }}" alt="Foto {{ Auth::user()->nama }}" style="object-fit:cover">
            @else
                <span class="avatar">{{ strtoupper(substr(Auth::user()->nama, 0, 1)) }}</span>
            @endif
            <div class="sidebar-profile-info">
                <strong>{{ Auth::user()->nama }}</strong>
                <span>{{ strtoupper(Auth::user()->role) }}</span>
            </div>
        </div>

        <nav class="sidebar-nav sidebar-menu" aria-label="Navigasi utama">
            <p class="sidebar-label">Menu</p>
            <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                <span class="menu-icon">📊</span> Dashboard
            </a>
            @if (Auth::user()->role === 'akama')
                <a class="{{ request()->routeIs('akama.pic.*') ? 'active' : '' }}" href="{{ route('akama.pic.index') }}">
                    <span class="menu-icon">👥</span> Akun PIC
                    @if ($menuHitung['akun'] > 0)<span class="nav-count">{{ $menuHitung['akun'] }}</span>@endif
                </a>
                <a class="{{ request()->routeIs('akama.lomba.*') ? 'active' : '' }}" href="{{ route('akama.lomba.index') }}">
                    <span class="menu-icon">🏆</span> Pengajuan &amp; Lomba
                    @if ($menuHitung['lomba'] > 0)<span class="nav-count">{{ $menuHitung['lomba'] }}</span>@endif
                </a>
                <a class="{{ request()->routeIs('akama.post.*') ? 'active' : '' }}" href="{{ route('akama.post.index') }}">
                    <span class="menu-icon">📰</span> Post &amp; Moderasi
                    @if ($menuHitung['post'] > 0)<span class="nav-count">{{ $menuHitung['post'] }}</span>@endif
                </a>
                <a class="{{ request()->routeIs('akama.laporan.*') ? 'active' : '' }}" href="{{ route('akama.laporan.index') }}">
                    <span class="menu-icon">📑</span> Laporan
                </a>
                <a class="{{ request()->routeIs('akama.statistik') ? 'active' : '' }}" href="{{ route('akama.statistik') }}">
                    <span class="menu-icon">📈</span> Statistik
                </a>
                <a class="{{ request()->routeIs('akama.riwayat.*') ? 'active' : '' }}" href="{{ route('akama.riwayat.index') }}">
                    <span class="menu-icon">🕘</span> Riwayat Tindakan
                </a>
            @elseif (Auth::user()->role === 'mahasiswa')
                <a href="{{ route('mahasiswa.lomba') }}"><span class="menu-icon">🏆</span> Lomba Saya</a>
                <a href="{{ route('mahasiswa.sertifikat') }}"><span class="menu-icon">🎓</span> Sertifikat</a>
            @else
                <a class="{{ request()->routeIs('pic.lomba.index', 'pic.lomba.show', 'pic.lomba.edit', 'pic.post.*', 'pic.impor.*') ? 'active' : '' }}" href="{{ route('pic.lomba.index') }}">
                    <span class="menu-icon">🏆</span> Lomba Saya
                    @if ($menuHitung['lengkapi'] > 0)<span class="nav-count">{{ $menuHitung['lengkapi'] }}</span>@endif
                </a>
                <a class="{{ request()->routeIs('pic.lomba.create') ? 'active' : '' }}" href="{{ route('pic.lomba.create') }}">
                    <span class="menu-icon">📝</span> Ajukan Lomba
                </a>
            @endif
            <a href="{{ route('beranda') }}" target="_blank" rel="noopener">
                <span class="menu-icon">🌐</span> Lihat Halaman Publik
            </a>
            <a class="{{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}">
                <span class="menu-icon">🔔</span> Notifikasi
                @if ($menuHitung['notifikasi'] > 0)<span class="nav-count">{{ $menuHitung['notifikasi'] }}</span>@endif
            </a>
            @if (Auth::user()->role === 'akama')
                <a class="{{ request()->routeIs('akama.pengaturan.*') ? 'active' : '' }}" href="{{ route('akama.pengaturan.index') }}">
                    <span class="menu-icon">⚙️</span> Pengaturan
                </a>
            @endif
            <a class="{{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.show') }}">
                <span class="menu-icon">👤</span> Profil &amp; Kata Sandi
            </a>
        </nav>

        <div class="sidebar-footer">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="sidebar-logout" type="submit">
                    <span class="menu-icon">🚪</span> Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="sidebar-overlay" data-sidebar-overlay></div>

    <header class="topbar">
        <div class="topbar-brand">
            <span class="brand-icon">
                <img src="{{ asset('picture/logo silomba.png') }}" alt="">
            </span>
            <div class="topbar-brand-text">
                <strong>{{ $namaSitus ?? 'SILOMBA' }}</strong>
                <span>Sistem Informasi Lomba</span>
            </div>
        </div>

        <div class="topbar-user">
            <div class="topbar-user-info">
                <span class="topbar-user-name">{{ Auth::user()->nama }}</span>
                <span class="topbar-user-role">{{ strtoupper(Auth::user()->role) }}</span>
            </div>
            <button type="button" class="theme-toggle" id="themeToggle" aria-label="Ganti tema">🌙</button>
            <button class="menu-toggle" type="button" aria-label="Buka navigasi" data-menu-toggle>☰</button>
        </div>
    </header>

    <main class="main-content">
        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="app-footer">
        <p>&copy; {{ date('Y') }} <strong>SILOMBA</strong> — Sistem Informasi Lomba</p>
        <p>UIN Imam Bonjol Padang</p>
    </footer>
</div>

<script src="{{ asset('assets/js/form.js') }}" defer></script>
@stack('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const sidebar = document.querySelector('[data-sidebar]');
        const overlay = document.querySelector('[data-sidebar-overlay]');
        const menuToggle = document.querySelector('[data-menu-toggle]');
        const themeToggle = document.getElementById('themeToggle');

        function setSidebarOpen(isOpen) {
            sidebar.classList.toggle('open', isOpen);
            overlay.classList.toggle('active', isOpen);
        }

        menuToggle.addEventListener('click', function () {
            setSidebarOpen(!sidebar.classList.contains('open'));
        });
        overlay.addEventListener('click', function () {
            setSidebarOpen(false);
        });

        const isDark = localStorage.getItem('theme') === 'dark';
        themeToggle.textContent = isDark ? '☀️' : '🌙';
        themeToggle.addEventListener('click', function () {
            const enableDark = !document.documentElement.classList.contains('dark-mode');
            document.documentElement.classList.toggle('dark-mode', enableDark);
            document.body.classList.toggle('dark-mode', enableDark);
            localStorage.setItem('theme', enableDark ? 'dark' : 'light');
            themeToggle.textContent = enableDark ? '☀️' : '🌙';
        });
    });
</script>
</body>
</html>
