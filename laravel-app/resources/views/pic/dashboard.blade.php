@extends('layouts.app')

@section('title', 'Dashboard PIC')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Dashboard PIC</h1>
            <p class="page-description">Ringkasan pengajuan lomba, peserta, dan sertifikat yang Anda kelola.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('pic.competitions.index') }}" class="btn btn-outline">Kelola Lomba</a>
            <a href="{{ route('pic.participants.index') }}" class="btn btn-outline">Kelola Peserta</a>
            <a href="{{ route('pic.certificates.index') }}" class="btn btn-outline">Sertifikat</a>
            <a href="{{ route('pic.competitions.create') }}" class="btn btn-primary">+ Ajukan Lomba</a>
        </div>
    </section>

    <section class="stats-grid" aria-label="Ringkasan statistik">
        @foreach ([
            ['🏆', 'Total Lomba', 'lomba'],
            ['⏳', 'Menunggu Verifikasi', 'menunggu_verifikasi'],
            ['📝', 'Perlu Dilengkapi', 'perlu_lengkapi'],
            ['📢', 'Siap Publikasi', 'siap_publikasi'],
            ['👥', 'Total Pendaftar', 'peserta'],
            ['🔔', 'Pendaftar Menunggu', 'peserta_menunggu'],
            ['📜', 'Sertifikat Diunggah', 'sertifikat'],
            ['🌐', 'Lomba Dipublikasikan', 'dipublikasikan'],
        ] as [$icon, $label, $key])
            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">{{ $label }}</span>
                    <span class="stat-icon" aria-hidden="true">{{ $icon }}</span>
                </div>
                <div class="stat-value">{{ number_format($counts[$key]) }}</div>
            </article>
        @endforeach
    </section>

    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Lomba Terbaru</h2>
                <p class="card-description">Daftar lomba yang pernah Anda ajukan.</p>
            </div>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Lomba</th>
                        <th>Deadline</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentCompetitions as $competition)
                        @php
                            $statusClass = match ($competition->status) {
                                'menunggu' => 'badge-menunggu',
                                'disetujui' => 'badge-disetujui',
                                'ditolak' => 'badge-ditolak',
                                'siap_publikasi' => 'badge-siap-publikasi',
                                'dipublikasikan' => 'badge-dipublikasikan',
                                'selesai' => 'badge-selesai',
                                default => 'badge-secondary',
                            };
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $competition->judul }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($competition->deadline_pendaftaran)->format('d-m-Y') }}</td>
                            <td>
                                <span class="badge {{ $statusClass }}">
                                    {{ ucfirst(str_replace('_', ' ', $competition->status)) }}
                                </span>
                            </td>
                            <td>
                                @if ($competition->status === 'disetujui')
                                    <a class="btn btn-sm btn-primary" href="{{ route('pic.competitions.complete', $competition->id) }}">
                                        Lengkapi Detail
                                    </a>
                                @else
                                    <a class="btn btn-sm btn-outline" href="{{ route('pic.competitions.show', $competition->id) }}">Detail</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">Anda belum mengajukan lomba.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

@endsection
