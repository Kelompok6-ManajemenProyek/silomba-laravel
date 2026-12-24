@extends('layouts.app')

@section('title', 'Dashboard PIC')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Dashboard PIC</h1>
            <p class="page-description">Halo, {{ Auth::user()->nama }}. Ringkasan lomba yang Anda kelola.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('pic.lomba.create') }}" class="btn btn-primary">+ Ajukan Lomba</a>
            <a href="{{ route('pic.lomba.index') }}" class="btn btn-outline">Lomba Saya</a>
        </div>
    </section>

    <section class="stats-grid" aria-label="Ringkasan">
        @foreach ([
            ['🏆', 'Total Lomba', $stats['total']],
            ['⏳', 'Menunggu Verifikasi', $stats['menunggu']],
            ['✍️', 'Perlu Dilengkapi/Diperbaiki', $stats['lengkapi']],
            ['🌐', 'Sedang Tayang', $stats['tayang']],
            ['✅', 'Selesai', $stats['selesai']],
            ['🔔', 'Notifikasi Baru', $stats['notifikasi']],
        ] as [$ikon, $label, $nilai])
            <article class="stat-card">
                <div class="stat-top"><span class="stat-label">{{ $label }}</span><span class="stat-icon" aria-hidden="true">{{ $ikon }}</span></div>
                <div class="stat-value">{{ number_format($nilai) }}</div>
            </article>
        @endforeach
    </section>

    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Perlu Tindakan Anda</h2>
                <p class="card-description">Hal-hal yang menunggu Anda agar lomba berjalan lancar.</p>
            </div>
        </div>
        @forelse ($perluTindakan as [$lomba, $teks, $url])
            <div class="file-item" style="margin-bottom:8px">
                <div>
                    <strong>{{ $lomba->judul }}</strong><br>
                    <span class="small text-muted">{{ $teks }}</span>
                </div>
                <a class="btn btn-sm btn-primary" href="{{ $url }}">Buka</a>
            </div>
        @empty
            <div class="empty-state"><div class="empty-icon">🎉</div><p>Tidak ada yang perlu ditindaklanjuti saat ini.</p></div>
        @endforelse
    </section>

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Lomba Terbaru</h2>
            <a class="btn btn-outline" href="{{ route('pic.lomba.index') }}">Lihat Semua</a>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Nama Lomba</th><th>Deadline</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($terbaru as $item)
                        <tr>
                            <td>{{ $item->judul }}</td>
                            <td class="nowrap">{{ \App\Support\Format::tgl($item->deadline_pendaftaran) }}</td>
                            <td><span class="badge {{ $item->badgeClass() }}">{{ $item->statusLabel() }}</span></td>
                            <td><a class="btn btn-sm btn-outline" href="{{ route('pic.lomba.show', $item) }}">Kelola</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">Belum ada lomba yang diajukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
