@extends('layouts.app')

@section('title', 'Riwayat Tindakan')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Riwayat Tindakan</h1>
            <p class="page-description">Catatan siapa melakukan apa dan kapan: persetujuan, perubahan, penyembunyian, dan penghapusan.</p>
        </div>
    </section>

    <nav class="tabs">
        <a class="tab {{ ! $kelompok ? 'active' : '' }}" href="{{ route('akama.riwayat.index') }}">Semua</a>
        @foreach (\App\Http\Controllers\Akama\RiwayatController::KELOMPOK as $k => $label)
            <a class="tab {{ $kelompok === $k ? 'active' : '' }}" href="{{ route('akama.riwayat.index', ['kelompok' => $k]) }}">{{ $label }}</a>
        @endforeach
    </nav>

    <section class="card">
        <form method="GET" class="filter-form">
            <input type="hidden" name="kelompok" value="{{ $kelompok }}">
            <input class="form-control" type="search" name="cari" value="{{ $cari }}" placeholder="Cari keterangan...">
            <button class="btn btn-primary" type="submit">Cari</button>
        </form>
    </section>

    <section class="card">
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Waktu</th><th>Pelaku</th><th>Aksi</th><th>Keterangan</th></tr></thead>
                <tbody>
                    @forelse ($riwayat as $r)
                        <tr>
                            <td class="nowrap">{{ \App\Support\Format::tgl($r->created_at, true) }}</td>
                            <td>{{ $r->pelaku?->nama ?? 'Sistem' }}@if ($r->pelaku)<br><span class="small text-muted">{{ strtoupper($r->pelaku->role) }}</span>@endif</td>
                            <td><span class="badge badge-secondary">{{ $r->aksi }}</span></td>
                            <td>
                                {{ $r->keterangan }}
                                @if (! empty($r->data['sebelum']))
                                    <details style="margin-top:6px"><summary class="small">Nilai sebelum &amp; sesudah</summary>
                                        <table class="name-table" style="margin-top:6px"><thead><tr><th>Kolom</th><th>Sebelum</th><th>Sesudah</th></tr></thead><tbody>
                                        @foreach ($r->data['sebelum'] as $kolom => $nilai)
                                            <tr><td>{{ $kolom }}</td><td class="pre-wrap">{{ \Illuminate\Support\Str::limit($nilai ?: '-', 160) }}</td><td class="pre-wrap">{{ \Illuminate\Support\Str::limit(($r->data['sesudah'][$kolom] ?? '') ?: '-', 160) }}</td></tr>
                                        @endforeach
                                        </tbody></table>
                                    </details>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">Belum ada riwayat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    {{ $riwayat->links() }}
@endsection
