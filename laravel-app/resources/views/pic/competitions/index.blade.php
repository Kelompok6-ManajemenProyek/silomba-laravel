@extends('layouts.app')

@section('title', 'Kelola Informasi Lomba')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Kelola Informasi Lomba</h1>
            <p class="page-description">Pantau status pengajuan, publikasi, dan jumlah mahasiswa yang mendaftar.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('pic.competitions.create') }}" class="btn btn-primary">+ Ajukan Lomba</a>
        </div>
    </section>

    <section class="card">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Lomba</th>
                        <th>Deadline</th>
                        <th>Peserta</th>
                        <th>Status</th>
                        <th>Catatan AKAMA</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($competitions as $competition)
                        @php
                            $statusLabel = [
                                'menunggu' => 'Menunggu Verifikasi',
                                'disetujui' => 'Disetujui - Perlu Dilengkapi',
                                'ditolak' => 'Ditolak',
                                'siap_publikasi' => 'Menunggu Publikasi AKAMA',
                                'dipublikasikan' => 'Dipublikasikan',
                                'selesai' => 'Selesai',
                            ][$competition->status] ?? $competition->status;
                            $badgeClass = match ($competition->status) {
                                'ditolak' => 'badge-ditolak',
                                'dipublikasikan', 'selesai' => 'badge-success',
                                default => 'badge-menunggu',
                            };
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $competition->judul }}</td>
                            <td>{{ $competition->deadline_pendaftaran }}</td>
                            <td>{{ number_format($competition->jumlah_peserta) }}</td>
                            <td><span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span></td>
                            <td>{{ $competition->catatan_verifikasi ?: '-' }}</td>
                            <td>
                                <div class="page-actions">
                                    <a class="btn btn-sm btn-outline" href="{{ route('pic.competitions.show', $competition->id) }}">Detail</a>
                                    @if ($competition->status === 'disetujui')
                                        <a class="btn btn-sm btn-primary" href="{{ route('pic.competitions.complete', $competition->id) }}">Lengkapi</a>
                                    @elseif ($competition->status === 'dipublikasikan')
                                        <a class="btn btn-sm btn-outline" href="{{ route('pic.participants.index', ['lomba_id' => $competition->id]) }}">Peserta</a>
                                    @elseif ($competition->status === 'siap_publikasi')
                                        <span>Menunggu AKAMA</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">Belum ada lomba yang diajukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
