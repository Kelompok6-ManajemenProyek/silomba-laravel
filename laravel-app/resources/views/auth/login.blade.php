@extends('layouts.auth')

@section('title', 'Login')

@section('hero')
    <h1>Temukan dan Kelola <span>Prestasi</span> Bersama SILOMBA</h1>
    <p>
        Platform informasi dan pengelolaan lomba yang membantu mahasiswa
        menemukan kesempatan berprestasi serta memudahkan pengelola mengatur kegiatan.
    </p>
    <div class="auth-features">
        <div class="auth-feature">
            <div class="auth-feature-icon">✓</div>
            <span>Informasi lomba terpusat dan mudah diakses</span>
        </div>
        <div class="auth-feature">
            <div class="auth-feature-icon">✓</div>
            <span>Pengajuan dan pengelolaan lomba lebih teratur</span>
        </div>
        <div class="auth-feature">
            <div class="auth-feature-icon">✓</div>
            <span>Pemantauan peserta dan sertifikat secara digital</span>
        </div>
    </div>
@endsection

@section('heading', 'Selamat Datang!')
@section('description', 'Silakan masuk menggunakan akun SILOMBA Anda.')

@section('form')
    <form class="auth-form" action="{{ route('login.store') }}" method="POST" data-validate>
        @csrf
        <div class="form-group">
            <label class="form-label" for="username">Username atau Email</label>
            <div class="auth-input-wrapper">
                <span class="auth-input-icon">✉</span>
                <input
                    class="auth-input"
                    type="text"
                    id="username"
                    name="username"
                    value="{{ old('username') }}"
                    placeholder="Masukkan username atau email"
                    autocomplete="username"
                    required
                    autofocus
                >
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Kata Sandi</label>
            <div class="auth-input-wrapper">
                <span class="auth-input-icon">●</span>
                <input
                    class="auth-input"
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan kata sandi"
                    autocomplete="current-password"
                    data-password-field
                    required
                >
                <button class="auth-password-toggle" type="button" data-toggle-password="#password">
                    Lihat
                </button>
            </div>
        </div>

        <button class="auth-button" type="submit">Masuk ke SILOMBA →</button>
    </form>

    <div class="auth-divider">Belum memiliki akun?</div>
    <div class="auth-switch">
        Mahasiswa baru? <a href="{{ route('register') }}">Daftar sekarang</a>
    </div>
@endsection
