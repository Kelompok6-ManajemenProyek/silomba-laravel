@extends('layouts.auth')

@section('title', 'Ajukan Akun PIC')

@section('hero')
    <h1>Jadi <span>PIC</span> Lomba di SILOMBA</h1>
    <p>
        Akun PIC dipakai untuk mengajukan lomba, mencantumkan tautan pendaftaran, dan menerbitkan
        hasil seleksi, pemenang, serta sertifikat. Setiap akun diverifikasi oleh AKAMA.
    </p>
    <div class="auth-features">
        <div class="auth-feature">
            <div class="auth-feature-icon">1</div>
            <span>Isi data diri dan asal organisasi Anda</span>
        </div>
        <div class="auth-feature">
            <div class="auth-feature-icon">2</div>
            <span>AKAMA memeriksa dan menyetujui akun</span>
        </div>
        <div class="auth-feature">
            <div class="auth-feature-icon">3</div>
            <span>Login lalu ajukan lomba Anda</span>
        </div>
    </div>
@endsection

@section('heading', 'Ajukan Akun PIC')
@section('description', 'Lengkapi data berikut. Akun aktif setelah disetujui AKAMA.')

@section('form')
    <form class="auth-form" action="{{ route('register.store') }}" method="POST" data-validate>
        @csrf
        <div class="form-group">
            <label class="form-label" for="nama">Nama Lengkap</label>
            <input class="auth-input no-icon" type="text" id="nama" name="nama" value="{{ old('nama') }}"
                   placeholder="Masukkan nama lengkap" maxlength="150" autocomplete="name" required>
        </div>

        <div class="form-group">
            <label class="form-label" for="organisasi">Asal Organisasi / Unit</label>
            <input class="auth-input no-icon" type="text" id="organisasi" name="organisasi" value="{{ old('organisasi') }}"
                   placeholder="Contoh: HMJ Sistem Informasi, UKM Debat, Fakultas Tarbiyah" maxlength="200" required>
        </div>

        <div class="form-group">
            <label class="form-label" for="email">Email</label>
            <input class="auth-input no-icon" type="email" id="email" name="email" value="{{ old('email') }}"
                   placeholder="nama@email.com" maxlength="150" autocomplete="email" required>
        </div>

        <div class="form-group">
            <label class="form-label" for="no_whatsapp">Nomor WhatsApp</label>
            <input class="auth-input no-icon" type="tel" id="no_whatsapp" name="no_whatsapp" value="{{ old('no_whatsapp') }}"
                   placeholder="081234567890" maxlength="25" pattern="(\+62|62|0)8[0-9]{7,13}"
                   title="Contoh: 081234567890 atau +6281234567890" autocomplete="tel" required>
            <small class="hint">Dipakai AKAMA untuk menghubungi Anda. Tidak ditampilkan di halaman publik.</small>
        </div>

        <div class="form-group">
            <label class="form-label" for="alasan">Keterangan: lomba apa yang akan Anda kelola?</label>
            <textarea class="auth-input no-icon" id="alasan" name="alasan" rows="3" maxlength="1000"
                      placeholder="Contoh: Saya ketua panitia Lomba Debat Nasional yang diselenggarakan HMJ kami." required>{{ old('alasan') }}</textarea>
        </div>

        <div class="form-group">
            <label class="form-label" for="nim">NIM <span class="text-muted">(opsional, bila Anda mahasiswa)</span></label>
            <input class="auth-input no-icon" type="text" id="nim" name="nim" value="{{ old('nim') }}" maxlength="30" placeholder="Masukkan NIM">
        </div>

        <div class="form-group">
            <label class="form-label" for="username">Username</label>
            <input class="auth-input no-icon" type="text" id="username" name="username" value="{{ old('username') }}"
                   placeholder="Buat username" minlength="4" maxlength="50" pattern="[A-Za-z0-9_.-]+"
                   title="Gunakan huruf, angka, titik, garis bawah, atau tanda hubung." autocomplete="username" required>
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Kata Sandi</label>
            <div class="auth-input-wrapper">
                <input class="auth-input no-icon" type="password" id="password" name="password"
                       placeholder="Minimal 8 karakter" minlength="8" autocomplete="new-password" required>
                <button class="auth-password-toggle" type="button" data-toggle-password="#password">Lihat</button>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="password_confirmation">Konfirmasi Kata Sandi</label>
            <input class="auth-input no-icon" type="password" id="password_confirmation" name="password_confirmation"
                   placeholder="Ulangi kata sandi" minlength="8" autocomplete="new-password" data-password-confirm required>
        </div>

        <label class="auth-terms">
            <input type="checkbox" name="persetujuan" value="1" required>
            <span>Saya menyatakan data yang dimasukkan benar dan bersedia diverifikasi oleh AKAMA.</span>
        </label>

        <button class="auth-button" type="submit">Kirim Permintaan Akun →</button>
    </form>

    <div class="auth-divider">Sudah memiliki akun?</div>
    <div class="auth-switch"><a href="{{ route('login') }}">Masuk di sini</a></div>
    @if (! empty($kontak))
        <p class="hint" style="text-align:center;margin-top:14px">Butuh bantuan? Hubungi AKAMA: {{ $kontak }}</p>
    @endif
@endsection
