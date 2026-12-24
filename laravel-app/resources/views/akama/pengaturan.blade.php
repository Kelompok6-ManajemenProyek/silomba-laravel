@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Pengaturan</h1>
            <p class="page-description">Nama situs dan kontak resmi AKAMA. Kontak ditampilkan di halaman masuk/daftar agar PIC yang menunggu persetujuan dapat menghubungi Anda.</p>
        </div>
    </section>

    <section class="card">
        <form method="POST" action="{{ route('akama.pengaturan.update') }}" data-validate>
            @csrf
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="nama_situs">Nama Situs <span class="required">*</span></label>
                    <input class="form-control" id="nama_situs" name="nama_situs" maxlength="60" value="{{ old('nama_situs', $namaSitusNilai) }}" required>
                </div>
                <div class="form-group"></div>
                <div class="form-group">
                    <label class="form-label" for="kontak_email">Email Kontak AKAMA <span class="required">*</span></label>
                    <input type="email" class="form-control" id="kontak_email" name="kontak_email" maxlength="150" value="{{ old('kontak_email', $kontakEmail) }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="kontak_whatsapp">WhatsApp Kontak AKAMA <span class="required">*</span></label>
                    <input class="form-control" id="kontak_whatsapp" name="kontak_whatsapp" maxlength="25" value="{{ old('kontak_whatsapp', $kontakWhatsapp) }}" pattern="(\+62|62|0)8[0-9]{7,13}" required>
                </div>
            </div>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Simpan Pengaturan</button></div>
        </form>
    </section>
    <p class="hint">Untuk mengubah data akun dan kata sandi AKAMA, buka menu <a href="{{ route('profile.show') }}">Profil &amp; Kata Sandi</a>.</p>
@endsection
