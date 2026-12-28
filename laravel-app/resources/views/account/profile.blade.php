@extends('layouts.app')

@section('title', 'Profil')

@section('content')
    @php
        $mhs = $user->role === 'mahasiswa';
        $sedangEdit = $errors->hasAny(['nama', 'email', 'no_whatsapp', 'organisasi', 'nim']);
    @endphp

    <section class="page-header">
        <div>
            <h1 class="page-title">Profil &amp; Kata Sandi</h1>
            <p class="page-description">Perbarui data diri dan keamanan akun Anda.</p>
        </div>
    </section>

    <section class="card">
        <div class="card-header">
            <div><h2 class="card-title">Profil</h2><p class="card-description">Peran: {{ strtoupper($user->role) }} · Username: {{ $user->username }}</p></div>
        </div>

        <div class="page-actions" style="margin-bottom:18px">
            @if ($user->foto)
                <img src="{{ route('profile.photo') }}" alt="Foto profil" class="avatar" style="object-fit:cover">
            @else
                <span class="avatar">{{ strtoupper(substr($user->nama, 0, 1)) }}</span>
            @endif
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="inline-form">
                @csrf
                <input type="hidden" name="action" value="photo">
                <input type="file" name="foto" accept="image/png,image/jpeg" data-max-size="2" data-allowed-types="jpg,jpeg,png" required>
                <button class="btn btn-sm btn-outline" type="submit">Ubah Foto (JPG/PNG, maks 2 MB)</button>
            </form>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" data-validate id="form-profil">
            @csrf
            <input type="hidden" name="action" value="profile">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="nama">Nama Lengkap</label>
                    <input class="form-control" id="nama" name="nama" maxlength="150" value="{{ old('nama', $user->nama) }}" data-edit @readonly(! $sedangEdit) required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" maxlength="150" value="{{ old('email', $user->email) }}" @if (! $mhs) data-edit @endif @readonly($mhs || ! $sedangEdit) required>
                    @if ($mhs)<small class="form-help">Email tidak bisa diubah karena dipakai untuk mencocokkan sertifikat.</small>@endif
                </div>
                <div class="form-group">
                    <label class="form-label" for="no_whatsapp">Nomor WhatsApp</label>
                    <input class="form-control" id="no_whatsapp" name="no_whatsapp" maxlength="25" value="{{ old('no_whatsapp', $user->no_whatsapp) }}" pattern="(\+62|62|0)8[0-9]{7,13}" placeholder="081234567890" data-edit @readonly(! $sedangEdit) @required(! $mhs)>
                </div>
                @if ($user->isPic())
                    <div class="form-group">
                        <label class="form-label" for="organisasi">Asal Organisasi / Unit</label>
                        <input class="form-control" id="organisasi" name="organisasi" maxlength="200" value="{{ old('organisasi', $user->organisasi) }}" data-edit @readonly(! $sedangEdit) required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="nim">NIM <span class="text-muted">(opsional)</span></label>
                        <input class="form-control" id="nim" name="nim" maxlength="30" value="{{ old('nim', $user->nim) }}" data-edit @readonly(! $sedangEdit)>
                    </div>
                @endif
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="button" id="tombol-edit" @if ($sedangEdit) style="display:none" @endif>Edit Profil</button>
                <button class="btn btn-primary" type="submit" data-mode-edit @if (! $sedangEdit) style="display:none" @endif>Simpan Profil</button>
                <a class="btn btn-outline" href="{{ url()->current() }}" data-mode-edit @if (! $sedangEdit) style="display:none" @endif>Batal</a>
            </div>
        </form>
    </section>

    <section class="card">
        <h2 class="card-title" style="margin-bottom:14px">Ubah Kata Sandi</h2>
        <form method="POST" action="{{ route('profile.update') }}" data-validate>
            @csrf
            <input type="hidden" name="action" value="password">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px">
                <div class="form-group">
                    <label class="form-label" for="current_password">Kata Sandi Saat Ini</label>
                    <input type="password" class="form-control" id="current_password" name="current_password" autocomplete="current-password" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="new_password">Kata Sandi Baru</label>
                    <input type="password" class="form-control" id="new_password" name="new_password" minlength="8" autocomplete="new-password" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="confirm_password">Konfirmasi Kata Sandi</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" autocomplete="new-password" required>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Ubah Kata Sandi</button>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
<script>
    document.getElementById('tombol-edit').addEventListener('click', function () {
        document.querySelectorAll('#form-profil [data-edit]').forEach((el) => el.readOnly = false);
        document.querySelectorAll('#form-profil [data-mode-edit]').forEach((el) => el.style.display = '');
        this.style.display = 'none';
        document.getElementById('nama').focus();
    });
</script>
@endpush