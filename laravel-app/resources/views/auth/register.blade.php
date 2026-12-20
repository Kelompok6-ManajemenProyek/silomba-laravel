@extends('layouts.auth')

@section('title', 'Daftar Akun')

@section('hero')
    <h1>Mulai Perjalanan <span>Prestasi</span> Anda</h1>
    <p>
        Buat akun SILOMBA untuk menemukan informasi perlombaan, memantau
        keikutsertaan, dan mengakses sertifikat lomba.
    </p>
    <div class="auth-features">
        <div class="auth-feature">
            <div class="auth-feature-icon">✓</div>
            <span>Temukan informasi lomba mahasiswa</span>
        </div>
        <div class="auth-feature">
            <div class="auth-feature-icon">✓</div>
            <span>Pantau status pendaftaran lomba</span>
        </div>
        <div class="auth-feature">
            <div class="auth-feature-icon">✓</div>
            <span>Akses riwayat dan sertifikat lomba</span>
        </div>
    </div>
@endsection

@section('heading', 'Buat Akun')
@section('description', 'Lengkapi data berikut untuk mendaftar sebagai pengguna SILOMBA.')

@section('form')
    <form class="auth-form" action="{{ route('register.store') }}" method="POST" data-validate>
        @csrf
        <div class="form-group">
            <label class="form-label" for="role">Daftar Sebagai</label>
            <select class="auth-input no-icon" id="role" name="role" required>
                <option value="mahasiswa" @selected(old('role') === 'mahasiswa')>Mahasiswa</option>
                <option value="pic" @selected(old('role') === 'pic')>PIC</option>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label" for="nama">Nama Lengkap</label>
            <input
                class="auth-input no-icon"
                type="text"
                id="nama"
                name="nama"
                value="{{ old('nama') }}"
                placeholder="Masukkan nama lengkap"
                maxlength="100"
                autocomplete="name"
                required
            >
        </div>

        <div class="form-group">
            <label class="form-label" for="nim">NIM</label>
            <input
                class="auth-input no-icon"
                type="text"
                id="nim"
                name="nim"
                value="{{ old('nim') }}"
                placeholder="Masukkan NIM"
                maxlength="30"
                required
            >
        </div>

        <div class="form-group">
            <label class="form-label" for="email">Email</label>
            <input
                class="auth-input no-icon"
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
                placeholder="nama@email.com"
                maxlength="150"
                autocomplete="email"
                required
            >
        </div>

        <div class="form-group">
            <label class="form-label" for="username">Username</label>
            <input
                class="auth-input no-icon"
                type="text"
                id="username"
                name="username"
                value="{{ old('username') }}"
                placeholder="Buat username"
                minlength="4"
                maxlength="50"
                pattern="[A-Za-z0-9_.-]+"
                title="Gunakan huruf, angka, titik, garis bawah, atau tanda hubung."
                autocomplete="username"
                required
            >
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Kata Sandi</label>
            <div class="auth-input-wrapper">
                <input
                    class="auth-input no-icon"
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Minimal 8 karakter"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >
                <button class="auth-password-toggle" type="button" data-toggle-password="#password">
                    Lihat
                </button>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="password_confirmation">Konfirmasi Kata Sandi</label>
            <div class="auth-input-wrapper">
                <input
                    class="auth-input no-icon"
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    placeholder="Ulangi kata sandi"
                    minlength="8"
                    autocomplete="new-password"
                    data-password-confirm
                    required
                >
            </div>
        </div>

        <label class="auth-terms">
            <input type="checkbox" name="persetujuan" value="1" required>
            <span>Saya menyatakan data yang dimasukkan benar dan bersedia menggunakan SILOMBA sesuai ketentuan.</span>
        </label>

        <button class="auth-button" type="submit">Daftar Akun →</button>
    </form>

    <div class="auth-divider">Sudah memiliki akun?</div>
    <div class="auth-switch"><a href="{{ route('login') }}">Masuk di sini</a></div>
@endsection
