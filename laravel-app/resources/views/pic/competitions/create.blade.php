@extends('layouts.app')

@section('title', 'Ajukan Lomba')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Ajukan Lomba</h1>
            <p class="page-description">
                Lengkapi informasi lomba untuk diajukan kepada AKAMA. Pendaftaran mahasiswa nantinya dilakukan melalui SILOMBA.
            </p>
        </div>
    </section>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card">
        <form action="{{ route('pic.competitions.store') }}" method="POST" enctype="multipart/form-data" data-validate>
            @csrf

            <div class="form-group">
                <label for="judul">Nama Lomba *</label>
                <input class="form-control" id="judul" name="judul" maxlength="200" value="{{ old('judul') }}" required>
            </div>

            <div class="form-group">
                <label for="penyelenggara">Penyelenggara *</label>
                <input class="form-control" id="penyelenggara" name="penyelenggara" maxlength="200" value="{{ old('penyelenggara') }}" required>
            </div>

            <div class="form-group">
                <label for="kategori">Kategori</label>
                <input class="form-control" id="kategori" name="kategori" maxlength="100" value="{{ old('kategori') }}" placeholder="Akademik, olahraga, seni, dan sebagainya">
            </div>

            <div class="form-group">
                <label for="tingkat">Tingkat Lomba</label>
                <select class="form-control" id="tingkat" name="tingkat">
                    <option value="">Pilih tingkat</option>
                    @foreach (['Lokal', 'Kampus', 'Kota', 'Provinsi', 'Nasional', 'Internasional'] as $level)
                        <option value="{{ $level }}" @selected(old('tingkat') === $level)>{{ $level }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="deskripsi">Deskripsi Lomba *</label>
                <textarea class="form-control" id="deskripsi" name="deskripsi" rows="5" required>{{ old('deskripsi') }}</textarea>
            </div>

            <div class="form-group">
                <label for="lokasi">Lokasi atau Tautan Pelaksanaan</label>
                <input class="form-control" id="lokasi" name="lokasi" maxlength="255" value="{{ old('lokasi') }}">
            </div>

            <div class="form-group">
                <label for="deadline_pendaftaran">Deadline Pendaftaran *</label>
                <input type="date" class="form-control" id="deadline_pendaftaran" name="deadline_pendaftaran" value="{{ old('deadline_pendaftaran') }}" required>
            </div>

            <div class="form-group">
                <label for="tanggal_mulai">Tanggal Mulai *</label>
                <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" required>
            </div>

            <div class="form-group">
                <label for="tanggal_selesai">Tanggal Selesai *</label>
                <input type="date" class="form-control" id="tanggal_selesai" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" required>
            </div>

            <div class="form-group">
                <label for="poster">Poster</label>
                <input
                    type="file"
                    class="form-control"
                    id="poster"
                    name="poster"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    data-max-size="3"
                    data-allowed-types="jpg,jpeg,png,webp"
                >
                <small class="form-help">Format JPG, PNG, atau WEBP; ukuran maksimal 3 MB.</small>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Kirim Pengajuan</button>
                <a href="{{ route('dashboard') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </section>
@endsection
