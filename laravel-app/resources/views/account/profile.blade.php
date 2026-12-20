@extends('layouts.app')

@section('title', Auth::user()->role === 'akama' ? 'Pengaturan' : 'Profil')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">{{ Auth::user()->role === 'akama' ? 'Pengaturan Akun' : 'Profil '.ucfirst($user->role) }}</h1>
            <p class="page-description">Perbarui informasi profil dan keamanan akun Anda.</p>
        </div>
    </section>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card">
        <div class="card-header">
            <div><h2 class="card-title">Profil</h2><p class="card-description">Role: {{ strtoupper($user->role) }}</p></div>
        </div>
        <div class="page-actions">
            @if ($user->foto)
                <img src="{{ route('profile.photo') }}" alt="Foto profil" class="avatar" style="object-fit:cover">
            @else
                <span class="avatar">{{ strtoupper(substr($user->nama, 0, 1)) }}</span>
            @endif
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="action" value="photo">
                <input type="file" name="foto" accept="image/png,image/jpeg" required>
                <button class="btn btn-sm btn-outline" type="submit">Ubah Foto (JPG/PNG, maks 2 MB)</button>
            </form>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" data-validate>
            @csrf
            <input type="hidden" name="action" value="profile">
            <div class="form-group">
                <label for="nama">Nama Lengkap</label>
                <input class="form-control" id="nama" name="nama" maxlength="150" value="{{ old('nama', $user->nama) }}" required>
            </div>
            <div class="form-group">
                <label for="username">Username</label>
                <input class="form-control" id="username" value="{{ $user->username }}" disabled>
            </div>
            @if ($user->role === 'mahasiswa')
                <div class="form-group">
                    <label for="nim">NIM</label>
                    <input class="form-control" id="nim" name="nim" maxlength="30" value="{{ old('nim', $user->nim) }}" required>
                </div>
            @endif
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" class="form-control" id="email" name="email" maxlength="150" value="{{ old('email', $user->email) }}" required>
            </div>
            <div class="form-group">
                <label for="no_telpon">Nomor Telepon</label>
                <input class="form-control" id="no_telpon" name="no_telpon" maxlength="25" value="{{ old('no_telpon', $user->no_telpon) }}">
            </div>
            @if ($user->role === 'mahasiswa')
                <div class="form-group">
                    <label for="fakultas">Fakultas</label>
                    <input class="form-control" id="fakultas" name="fakultas" maxlength="150" value="{{ old('fakultas', $user->fakultas) }}">
                </div>
                <div class="form-group">
                    <label for="program_studi">Program Studi</label>
                    <input class="form-control" id="program_studi" name="program_studi" maxlength="150" value="{{ old('program_studi', $user->program_studi) }}">
                </div>
            @endif
            <button class="btn btn-primary" type="submit">Simpan Profil</button>
        </form>
    </section>

    <section class="card">
        <h2 class="card-title">Ubah Kata Sandi</h2>
        <form method="POST" action="{{ route('profile.update') }}" data-validate>
            @csrf
            <input type="hidden" name="action" value="password">
            <div class="form-group">
                <label for="current_password">Kata Sandi Saat Ini</label>
                <input type="password" class="form-control" id="current_password" name="current_password" autocomplete="current-password" required>
            </div>
            <div class="form-group">
                <label for="new_password">Kata Sandi Baru</label>
                <input type="password" class="form-control" id="new_password" name="new_password" minlength="8" autocomplete="new-password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Konfirmasi Kata Sandi</label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary" type="submit">Ubah Kata Sandi</button>
        </form>
    </section>
@endsection
