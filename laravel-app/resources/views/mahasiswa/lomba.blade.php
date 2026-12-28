@extends('layouts.app')

@section('title', 'Lomba Saya')

@section('content')
    @php
        $u = auth()->user();
        $jumlahSertifikat = \Illuminate\Support\Facades\DB::table('sertifikat')
            ->whereIn('kunci', array_filter([mb_strtolower((string) $u->nim), mb_strtolower($u->email)]))
            ->count();
    @endphp

    <section class="page-header">
        <div>
            <h1 class="page-title">Halo, {{ $u->nama }}</h1>
            <p class="page-description">Pantau lomba yang kamu ikuti dan simpan.</p>
        </div>
        <div class="page-actions"><a class="btn btn-primary" href="{{ route('beranda') }}">Cari Lomba</a></div>
    </section>

    <section class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:16px">
        <article class="stat-card">
            <div class="stat-top"><span class="stat-label">Lomba Diikuti</span><span class="stat-icon">🏆</span></div>
            <div class="stat-value">{{ $diikuti->count() }}</div>
        </article>
        <article class="stat-card">
            <div class="stat-top"><span class="stat-label">Lomba Disimpan</span><span class="stat-icon">⭐</span></div>
            <div class="stat-value">{{ $disimpan->count() }}</div>
        </article>
        <a class="stat-card" href="{{ route('mahasiswa.sertifikat') }}">
            <div class="stat-top"><span class="stat-label">Sertifikat</span><span class="stat-icon">🎓</span></div>
            <div class="stat-value">{{ $jumlahSertifikat }}</div>
        </a>
    </section>

    @foreach (['Lomba yang Diikuti' => $diikuti, 'Lomba Disimpan' => $disimpan] as $judul => $daftar)
        <section class="card" style="margin-bottom:16px">
            <div class="card-header"><h2 class="card-title">{{ $judul }} ({{ $daftar->count() }})</h2></div>

            @if ($daftar->isEmpty())
                <div class="empty-state"><p>Belum ada lomba.</p></div>
            @else
                @foreach ([$daftar->take(6), $daftar->slice(6)] as $bagian => $isi)
                    @continue($isi->isEmpty())
                    @if ($bagian)
                        <details style="margin-top:14px">
                            <summary style="cursor:pointer;margin-bottom:14px">Tampilkan {{ $isi->count() }} lomba lainnya</summary>
                    @endif

                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px">
                        @foreach ($isi as $l)
                            <article style="display:flex;flex-direction:column;gap:8px;border:1px solid rgba(148,163,184,.35);border-radius:14px;padding:16px">
                                <div><span class="badge {{ $l->badgeClass() }}">{{ $l->statusLabel() }}</span></div>
                                <strong style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:3em;line-height:1.5">{{ $l->judul }}</strong>
                                <div class="small text-muted" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $l->penyelenggara }}</div>
                                <div class="small text-muted">📅 {{ \App\Support\Format::tgl($l->tanggal_mulai) }} – {{ \App\Support\Format::tgl($l->tanggal_selesai) }}</div>
                                <a class="btn btn-sm btn-outline" style="margin-top:auto;text-align:center" href="{{ route('lomba.show', $l) }}">Lihat Detail</a>
                            </article>
                        @endforeach
                    </div>

                    @if ($bagian)
                        </details>
                    @endif
                @endforeach
            @endif
        </section>
    @endforeach
@endsection