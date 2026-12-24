@extends('layouts.auth')

@section('title', 'Masuk')

@section('hero')
    <h1>Raih <span>Prestasi</span> Bersama SILOMBA</h1>
    <p>Satu pintu masuk untuk mahasiswa, PIC, dan AKAMA.</p>
    <div class="auth-features">
        <div class="auth-feature"><div class="auth-feature-icon">✓</div><span>Temukan informasi lomba mahasiswa</span></div>
        <div class="auth-feature"><div class="auth-feature-icon">✓</div><span>Simpan lomba dan lihat riwayat keikutsertaan</span></div>
        <div class="auth-feature"><div class="auth-feature-icon">✓</div><span>Akses sertifikat lomba</span></div>
    </div>
@endsection

@section('heading', 'Selamat Datang!')
@section('description', 'Masuk menggunakan akun SILOMBA Anda.')

@section('form')
    <form class="auth-form" action="{{ route('login.store') }}" method="POST" data-validate>
        @csrf
        <div class="form-group">
            <label class="form-label" for="username">Username atau Email</label>
            <div class="auth-input-wrapper">
                <span class="auth-input-icon">✉</span>
                <input class="auth-input" type="text" id="username" name="username" value="{{ old('username') }}"
                       placeholder="Masukkan username atau email" autocomplete="username" required autofocus>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Kata Sandi</label>
            <div class="auth-input-wrapper">
                <span class="auth-input-icon">●</span>
                <input class="auth-input" type="password" id="password" name="password"
                       placeholder="Masukkan kata sandi" autocomplete="current-password" data-password-field required>
                <button class="auth-password-toggle" type="button" data-toggle-password="#password">Lihat</button>
            </div>
        </div>

        <button class="auth-button" type="submit">Masuk ke SILOMBA →</button>
    </form>

    <div class="auth-divider">Belum memiliki akun?</div>
    <div class="auth-switch">
        Pengelola lomba (PIC)? <a href="{{ route('register') }}">Ajukan akun PIC</a>
    </div>
    <div class="auth-switch" style="margin-top:8px">
        Mahasiswa belum punya akun? <a class="auth-link" href="{{ route('mahasiswa.daftar') }}">Daftar di sini</a><br><a class="auth-link" href="{{ route('landing') }}">← Kembali ke beranda</a>
    </div>
    @if (! empty($kontak))
        <p class="hint" style="text-align:center;margin-top:14px">Kendala akun? Hubungi AKAMA: {{ $kontak }}</p>
    @endif
@endsection
