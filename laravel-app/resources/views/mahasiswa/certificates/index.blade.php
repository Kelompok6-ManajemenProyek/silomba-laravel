@extends('layouts.app')

@section('title', 'Sertifikat')

@section('content')
    <section class="page-header">
        <div><h1 class="page-title">Sertifikat</h1><p class="page-description">Lihat dan unduh sertifikat lomba milik Anda.</p></div>
        @if ($competitionId)
            <a href="{{ route('mahasiswa.certificates.index') }}" class="btn btn-outline">Kembali</a>
        @endif
    </section>

    @if (! $competitionId)
        <section class="card">
            <div class="card-header"><h2 class="card-title">Daftar Sertifikat Lomba</h2></div>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>No.</th><th>Nama Lomba</th><th>Jumlah Sertifikat</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($competitions as $competition)
                            <tr>
                                <td>{{ $loop->iteration }}</td><td>{{ $competition->judul }}</td>
                                <td>{{ number_format($competition->jumlah) }} sertifikat</td>
                                <td><a class="btn btn-sm btn-primary" href="{{ route('mahasiswa.certificates.index', ['lomba_id' => $competition->id]) }}">Lihat Sertifikat</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty-state">Belum ada sertifikat untuk akun Anda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @else
        <section class="card">
            <div class="card-header"><div><h2 class="card-title">{{ $certificates->first()?->judul ?? 'Sertifikat' }}</h2><p class="card-description">Sertifikat yang dapat Anda akses.</p></div></div>
            <form method="GET" action="{{ route('mahasiswa.certificates.index') }}" class="filter-form">
                <input type="hidden" name="lomba_id" value="{{ $competitionId }}">
                <input type="search" class="form-control" name="cari" maxlength="100" placeholder="Cari nama atau NIM..." value="{{ $keyword }}">
                <button class="btn btn-primary" type="submit">Cari</button>
                @if ($keyword !== '')
                    <a class="btn btn-outline" href="{{ route('mahasiswa.certificates.index', ['lomba_id' => $competitionId]) }}">Reset</a>
                @endif
            </form>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>No.</th><th>Nama Peserta</th><th>NIM</th><th>Nomor Sertifikat</th><th>Tanggal Unggah</th><th>File</th></tr></thead>
                    <tbody>
                        @forelse ($certificates as $certificate)
                            <tr>
                                <td>{{ $certificates->firstItem() + $loop->index }}</td><td>{{ $certificate->nama }}</td>
                                <td>{{ $certificate->nim ?: '-' }}</td><td>{{ $certificate->nomor_sertifikat }}</td>
                                <td>{{ $certificate->tanggal_unggah }}</td>
                                <td>
                                    <a class="btn btn-sm btn-primary" href="{{ route('certificates.file', $certificate->id) }}" target="_blank" rel="noopener noreferrer">Buka PDF</a>
                                    <a class="btn btn-sm btn-outline" href="{{ route('certificates.file', ['certificateId' => $certificate->id, 'download' => 1]) }}">Unduh</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty-state">Sertifikat tidak ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $certificates->links() }}
        </section>
    @endif
@endsection
