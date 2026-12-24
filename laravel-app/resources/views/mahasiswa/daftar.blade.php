@extends('layouts.auth')

@section('title', 'Daftar Mahasiswa')

@section('hero')
    <h1>Mulai Perjalanan <span>Prestasi</span> Anda</h1>
    <p>Buat akun SILOMBA untuk menyimpan lomba, melihat riwayat keikutsertaan, dan mengunduh sertifikat.</p>
    <div class="auth-features">
        <div class="auth-feature"><div class="auth-feature-icon">✓</div><span>Temukan informasi lomba mahasiswa</span></div>
        <div class="auth-feature"><div class="auth-feature-icon">✓</div><span>Simpan lomba dan lihat riwayat keikutsertaan</span></div>
        <div class="auth-feature"><div class="auth-feature-icon">✓</div><span>Akses sertifikat lomba</span></div>
    </div>
@endsection

@section('heading', 'Buat Akun Mahasiswa')
@section('description', 'Gunakan NIM dan email yang sama dengan yang Anda isi di formulir lomba.')

@section('form')
    <form class="auth-form" method="POST" action="{{ route('mahasiswa.daftar') }}">
        @csrf
        <div class="form-group"><label class="form-label" for="nama">Nama Lengkap</label>
            <input class="auth-input no-icon" type="text" id="nama" name="nama" value="{{ old('nama') }}" required></div>
        <div class="form-group"><label class="form-label" for="nim">NIM</label>
            <input class="auth-input no-icon" type="text" id="nim" name="nim" value="{{ old('nim') }}" required></div>
        <div class="form-group"><label class="form-label" for="email">Email</label>
            <input class="auth-input no-icon" type="email" id="email" name="email" value="{{ old('email') }}" required></div>
        <div class="form-group"><label class="form-label" for="username">Username</label>
            <input class="auth-input no-icon" type="text" id="username" name="username" value="{{ old('username') }}" required></div>
        <div class="form-group"><label class="form-label" for="password">Kata Sandi (min. 8)</label>
            <input class="auth-input no-icon" type="password" id="password" name="password"  required></div>
        <div class="form-group"><label class="form-label" for="password_confirmation">Ulangi Kata Sandi</label>
            <input class="auth-input no-icon" type="password" id="password_confirmation" name="password_confirmation"  required></div>
        <button class="auth-button" type="submit">Daftar</button>
    </form>
    <p style="margin-top:14px">Sudah punya akun? <a class="auth-link" href="{{ route('login') }}">Masuk</a></p>
@endsection
