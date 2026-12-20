@extends('layouts.app')

@section('title', 'Statistik Lomba')

@section('content')
    <section class="page-header">
        <div><h1 class="page-title">Statistik Lomba</h1><p class="page-description">Ringkasan lomba, pendaftaran, dan sertifikat.</p></div>
    </section>

    <section class="stats-grid">
        @foreach ([['🏆', 'Total Lomba', 'lomba'], ['👥', 'Total Pendaftaran', 'peserta'], ['📜', 'Total Sertifikat', 'sertifikat']] as [$icon, $label, $key])
            <article class="stat-card"><div class="stat-top"><span class="stat-label">{{ $label }}</span><span class="stat-icon">{{ $icon }}</span></div><div class="stat-value">{{ number_format($totals[$key]) }}</div></article>
        @endforeach
    </section>

    <section class="card">
        <div class="card-header"><div><h2 class="card-title">Jumlah Lomba Berdasarkan Status</h2><p class="card-description">Distribusi status seluruh lomba.</p></div></div>
        <div class="stats-grid">
            @foreach (['menunggu' => 'Menunggu Verifikasi', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'siap_publikasi' => 'Siap Publikasi', 'dipublikasikan' => 'Dipublikasikan', 'selesai' => 'Selesai'] as $key => $label)
                <article class="stat-card"><p>{{ $label }}</p><h2>{{ number_format($statusCounts[$key]) }}</h2></article>
            @endforeach
        </div>
    </section>

    <section class="card">
        <div class="card-header"><div><h2 class="card-title">Lomba dengan Peserta Terbanyak</h2><p class="card-description">Lima lomba dengan jumlah pendaftaran tertinggi.</p></div></div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>No.</th><th>Nama Lomba</th><th>Jumlah Pendaftar</th></tr></thead>
                <tbody>
                    @forelse ($popularCompetitions as $competition)
                        <tr><td>{{ $loop->iteration }}</td><td>{{ $competition->judul }}</td><td>{{ number_format($competition->jumlah_peserta) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="empty-state">Belum ada data lomba.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card-header"><div><h2 class="card-title">Tren Pengajuan Lomba</h2><p class="card-description">Jumlah lomba per bulan dalam enam bulan terakhir.</p></div></div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Bulan</th><th>Jumlah Lomba</th></tr></thead>
                <tbody>
                    @foreach ($monthlyCounts as $month => $count)
                        <tr><td>{{ $month }}</td><td>{{ number_format($count) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
