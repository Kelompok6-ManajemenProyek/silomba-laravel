@extends('layouts.app')

@section('title', 'Dashboard AKAMA')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Dashboard AKAMA</h1>
            <p class="page-description">Ringkasan pengelolaan informasi dan pengajuan lomba.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('akama.competitions.index') }}" class="btn btn-primary">Lihat Pengajuan</a>
            <a href="{{ route('akama.statistics.index') }}" class="btn btn-outline">Lihat Statistik</a>
        </div>
    </section>

    <section class="page-actions">
        <a href="{{ route('akama.participants.index') }}" class="btn btn-outline">Data Peserta</a>
        <a href="{{ route('akama.certificates.index') }}" class="btn btn-outline">Data Sertifikat</a>
    </section>

    <section class="stats-grid" aria-label="Ringkasan statistik">
        @foreach ([
            ['📩', 'Pengajuan Menunggu', 'pengajuan'],
            ['🏆', 'Total Lomba Aktif/Selesai', 'lomba'],
            ['👥', 'Total Pendaftaran', 'peserta'],
            ['📜', 'Sertifikat Diunggah', 'sertifikat'],
        ] as [$icon, $label, $key])
            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">{{ $label }}</span>
                    <span class="stat-icon" aria-hidden="true">{{ $icon }}</span>
                </div>
                <div class="stat-value">{{ number_format($stats[$key]) }}</div>
            </article>
        @endforeach
    </section>

    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Pengajuan Lomba Terbaru</h2>
                <p class="card-description">Daftar pengajuan yang terakhir masuk ke sistem.</p>
            </div>
            <a class="btn btn-outline" href="{{ route('akama.competitions.index') }}">Lihat Semua</a>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Lomba</th>
                        <th>Penyelenggara</th>
                        <th>PIC</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentCompetitions as $competition)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $competition->judul }}</td>
                            <td>{{ $competition->penyelenggara }}</td>
                            <td>{{ $competition->nama_pic ?? '-' }}</td>
                            <td>
                                <span class="badge badge-{{ str_replace('_', '-', $competition->status) }}">
                                    {{ ucfirst(str_replace('_', ' ', $competition->status)) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">Belum ada pengajuan lomba.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
