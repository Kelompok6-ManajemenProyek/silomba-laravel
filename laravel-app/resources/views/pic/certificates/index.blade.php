@extends('layouts.app')

@section('title', 'Unggah Sertifikat')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Unggah Sertifikat</h1>
            <p class="page-description">Unggah satu file PDF untuk setiap peserta yang telah diterima.</p>
        </div>
    </section>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card">
        <form method="POST" action="{{ route('pic.certificates.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label for="pendaftaran_id">Peserta *</label>
                <select class="form-control" id="pendaftaran_id" name="pendaftaran_id" required>
                    <option value="">Pilih peserta</option>
                    @foreach ($records->whereNull('sertifikat_id') as $record)
                        <option value="{{ $record->pendaftaran_id }}" @selected((string) old('pendaftaran_id') === (string) $record->pendaftaran_id)>
                            {{ $record->nama }} - {{ $record->nim ?: 'Tanpa NIM' }} | {{ $record->judul }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="nomor_sertifikat">Nomor Sertifikat *</label>
                <input class="form-control" type="text" id="nomor_sertifikat" name="nomor_sertifikat" maxlength="100" value="{{ old('nomor_sertifikat') }}" required>
            </div>
            <div class="form-group">
                <label for="file_sertifikat">File Sertifikat (PDF, maksimal 5 MB) *</label>
                <input class="form-control" type="file" id="file_sertifikat" name="file_sertifikat" accept="application/pdf,.pdf" required>
            </div>
            <button class="btn btn-primary" type="submit">Unggah Sertifikat</button>
        </form>
    </section>

    <section class="card">
        <div class="card-header">
            <div><h2 class="card-title">Riwayat Sertifikat</h2><p class="card-description">Sertifikat yang sudah diunggah oleh Anda.</p></div>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>No.</th><th>Mahasiswa</th><th>Lomba</th><th>Nomor Sertifikat</th><th>File</th></tr></thead>
                <tbody>
                    @forelse ($records->whereNotNull('sertifikat_id') as $record)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $record->nama }} ({{ $record->nim ?: '-' }})</td>
                            <td>{{ $record->judul }}</td>
                            <td>{{ $record->nomor_sertifikat }}</td>
                            <td><a href="{{ route('certificates.file', $record->sertifikat_id) }}" target="_blank" rel="noopener noreferrer">Lihat PDF</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">Belum ada sertifikat yang diunggah.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
