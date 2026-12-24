@extends('layouts.app')

@section('title', 'Dashboard AKAMA')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Dashboard AKAMA</h1>
            <p class="page-description">Ringkasan akun PIC, pengajuan lomba, dan laporan hasil dari para PIC.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('akama.lomba.index') }}" class="btn btn-primary">Pengajuan &amp; Lomba</a>
            <a href="{{ route('akama.laporan.index') }}" class="btn btn-outline">Laporan</a>
        </div>
    </section>

    <section class="stats-grid" aria-label="Ringkasan">
        @foreach ([
            ['👤', 'Akun PIC Menunggu', $stats['akun'], route('akama.pic.index', ['status' => 'menunggu'])],
            ['📥', 'Pengajuan Menunggu', $stats['pengajuan'], route('akama.lomba.index', ['tab' => 'menunggu'])],
            ['🚀', 'Siap Dipublikasikan', $stats['siap'], route('akama.lomba.index', ['tab' => 'siap_publikasi'])],
            ['🌐', 'Lomba Tayang', $stats['tayang'], route('akama.lomba.index', ['tab' => 'semua'])],
            ['🔁', 'Permintaan Tinjau Ulang', $stats['tinjau'], route('akama.post.index', ['tinjau' => 1])],
            ['📑', 'Hasil/Pemenang (7 hari)', $stats['laporan'], route('akama.laporan.index')],
        ] as [$ikon, $label, $nilai, $url])
            <a href="{{ $url }}" class="stat-card" style="color:inherit">
                <div class="stat-top"><span class="stat-label">{{ $label }}</span><span class="stat-icon" aria-hidden="true">{{ $ikon }}</span></div>
                <div class="stat-value">{{ number_format($nilai) }}</div>
            </a>
        @endforeach
    </section>

    <section class="card">
        <div class="card-header">
            <div><h2 class="card-title">Perlu Tindakan</h2><p class="card-description">Pengajuan yang menunggu verifikasi atau publikasi.</p></div>
            <a class="btn btn-outline" href="{{ route('akama.lomba.index') }}">Lihat Semua</a>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Lomba</th><th>PIC</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($perluTindakan as $l)
                        <tr>
                            <td><strong>{{ $l->judul }}</strong><br><span class="small text-muted">{{ $l->penyelenggara }}</span></td>
                            <td>{{ $l->pic?->nama ?? '-' }}</td>
                            <td><span class="badge {{ $l->badgeClass() }}">{{ $l->statusLabel() }}</span></td>
                            <td><a class="btn btn-sm btn-primary" href="{{ route('akama.lomba.show', $l) }}">{{ $l->status === 'menunggu' ? 'Verifikasi' : 'Publikasikan' }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">Tidak ada pengajuan yang menunggu. 🎉</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card-header">
            <div><h2 class="card-title">Laporan Terbaru dari PIC</h2><p class="card-description">Post Hasil Seleksi dan Pemenang muncul di sini otomatis — PIC tidak perlu mengirim laporan terpisah.</p></div>
            <a class="btn btn-outline" href="{{ route('akama.laporan.index') }}">Buka Laporan</a>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Post</th><th>Lomba</th><th>PIC</th><th>Jumlah Nama</th><th>Terbit</th></tr></thead>
                <tbody>
                    @forelse ($laporanTerbaru as $p)
                        <tr>
                            <td><span class="badge badge-info">{{ $p->jenisLabel() }}</span> {{ $p->judul }}</td>
                            <td><a href="{{ route('akama.lomba.show', $p->lomba) }}">{{ $p->lomba->judul }}</a></td>
                            <td>{{ $p->lomba->pic?->nama ?? '-' }}</td>
                            <td>{{ $p->items_count }}</td>
                            <td class="nowrap">{{ \App\Support\Format::tgl($p->created_at, true) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">Belum ada post hasil seleksi atau pemenang.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($terlambat->count())
        <section class="card">
            <div class="card-header"><div><h2 class="card-title">Pengumuman Hasil Terlambat</h2><p class="card-description">Tanggal pengumuman sudah lewat, tetapi belum ada post Hasil Seleksi.</p></div></div>
            @foreach ($terlambat as $l)
                <div class="file-item" style="margin-bottom:8px">
                    <div><strong>{{ $l->judul }}</strong><br><span class="small text-muted">Dijadwalkan {{ \App\Support\Format::tgl($l->tanggal_pengumuman) }} · PIC: {{ $l->pic?->nama }}</span></div>
                    <a class="btn btn-sm btn-outline" href="{{ route('akama.lomba.show', $l) }}">Lihat</a>
                </div>
            @endforeach
        </section>
    @endif
@endsection
