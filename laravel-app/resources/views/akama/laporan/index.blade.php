@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Laporan Lomba</h1>
            <p class="page-description">Pendaftar, peserta lolos, dan pemenang dari tiap lomba — bersumber dari data dan post yang diterbitkan PIC.</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-primary" href="{{ route('akama.laporan.rekap', array_filter(['tahun' => $tahun, 'status' => $status])) }}">⬇ Unduh Rekap PDF</a>
        </div>
    </section>

    <section class="card">
        <form method="GET" class="filter-form">
            <select class="form-control" name="tahun" style="flex:0 1 180px">
                <option value="">Semua tahun</option>
                @foreach ($tahunList as $t)<option value="{{ $t }}" @selected((string) $tahun === (string) $t)>{{ $t }}</option>@endforeach
            </select>
            <select class="form-control" name="status" style="flex:0 1 200px">
                <option value="">Semua status tayang</option>
                <option value="dipublikasikan" @selected($status === 'dipublikasikan')>Dipublikasikan</option>
                <option value="selesai" @selected($status === 'selesai')>Selesai</option>
            </select>
            <button class="btn btn-primary" type="submit">Terapkan</button>
        </form>
    </section>

    <section class="stack">
        @forelse ($lomba as $l)
            @php($r = $ringkasan[$l->id])
            <article class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title"><a href="{{ route('akama.lomba.show', $l) }}">{{ $l->judul }}</a> <span class="badge {{ $l->badgeClass() }}">{{ $l->statusLabel() }}</span></h2>
                        <p class="card-description">{{ $l->penyelenggara }} · PIC {{ $l->pic?->nama ?? '-' }} · {{ \App\Support\Format::tgl($l->tanggal_mulai) }} – {{ \App\Support\Format::tgl($l->tanggal_selesai) }}</p>
                    </div>
                </div>
                <dl class="dl-grid">
                    <div><dt>Peserta lolos</dt><dd>{{ \Illuminate\Support\Facades\DB::table('peserta')->where('lomba_id', $l->id)->count() }} orang</dd></div>
                    <div><a class="btn btn-outline btn-sm" href="{{ route('akama.laporan.lomba', $l) }}">⬇ Unduh Laporan Lomba</a></div>
                </dl>
                @if ($r['pemenang']->count())
                    <details style="margin-top:14px" open>
                        <summary class="fw-bold">Pemenang ({{ $r['pemenang']->count() }})</summary>
                        <div class="name-list-scroll" style="margin-top:8px">
                            <table class="name-table">
                                <thead><tr><th>Peringkat</th><th>Nama</th><th>Keterangan</th></tr></thead>
                                <tbody>
                                    @foreach ($r['pemenang'] as $item)
                                        <tr><td>{{ $item->peringkat ?: '-' }}</td><td>{{ $item->nama }}</td><td>{{ $item->prodi ?: '-' }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                @else
                    <p class="hint" style="margin-top:10px">Belum ada post pemenang yang tampil.</p>
                @endif
            </article>
        @empty
            <div class="card empty-state"><div class="empty-icon">📑</div><h3>Belum ada data untuk filter ini</h3></div>
        @endforelse
    </section>
    {{ $lomba->links() }}
@endsection
