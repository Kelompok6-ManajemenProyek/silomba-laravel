@extends('layouts.app')

@section('title', 'Data Sertifikat')

@section('content')
    <section class="page-header">
        <div><h1 class="page-title">Data Sertifikat</h1><p class="page-description">Daftar sertifikat lomba yang telah diunggah ke SILOMBA.</p></div>
    </section>

    <section class="stats-grid">
        <article class="stat-card"><div class="stat-top"><span class="stat-label">Total Sertifikat</span><span class="stat-icon">📜</span></div><div class="stat-value">{{ number_format($totalCertificates) }}</div></article>
    </section>

    <section class="card">
        <div class="card-header"><div><h2 class="card-title">Daftar Sertifikat</h2><p class="card-description">Cari berdasarkan peserta, lomba, atau nomor sertifikat.</p></div></div>
        <form method="GET" action="{{ route('akama.certificates.index') }}" class="filter-form">
            <input type="search" name="cari" class="form-control" placeholder="Cari nama, NIM, lomba, atau nomor sertifikat..." value="{{ $keyword }}">
            <button type="submit" class="btn btn-primary">Cari</button>
            <a href="{{ route('akama.certificates.index') }}" class="btn btn-outline">Reset</a>
        </form>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>No.</th><th>Nomor Sertifikat</th><th>Mahasiswa</th><th>NIM</th><th>Lomba</th><th>Tanggal Unggah</th><th>File</th></tr></thead>
                <tbody>
                    @forelse ($certificates as $certificate)
                        <tr>
                            <td>{{ $certificates->firstItem() + $loop->index }}</td>
                            <td>{{ $certificate->nomor_sertifikat }}</td>
                            <td>{{ $certificate->nama_mahasiswa }}</td>
                            <td>{{ $certificate->nim ?: '-' }}</td>
                            <td>{{ $certificate->judul_lomba }}</td>
                            <td>{{ $certificate->tanggal_unggah }}</td>
                            <td><a class="btn btn-sm btn-outline" target="_blank" rel="noopener" href="{{ route('certificates.file', $certificate->id) }}">Lihat File</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">Belum ada sertifikat atau data tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $certificates->links() }}
    </section>
@endsection
