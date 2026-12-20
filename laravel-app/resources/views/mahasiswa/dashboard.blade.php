@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Dashboard Mahasiswa</h1>
            <p class="page-description">Temukan lomba, pantau pendaftaran, dan akses sertifikat Anda.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('mahasiswa.competitions.index') }}">Cari Lomba</a>
    </section>

    <section class="stats-grid">
        @foreach ([['📝', 'Lomba Diikuti', 'registrations'], ['📜', 'Sertifikat', 'certificates'], ['🔔', 'Notifikasi Belum Dibaca', 'unread_notifications']] as [$icon, $label, $key])
            <article class="stat-card">
                <div class="stat-top"><span class="stat-label">{{ $label }}</span><span class="stat-icon">{{ $icon }}</span></div>
                <div class="stat-value">{{ number_format($counts[$key]) }}</div>
            </article>
        @endforeach
    </section>

    <section class="card">
        <div class="card-header">
            <div><h2 class="card-title">Lomba yang Sedang Dibuka</h2><p class="card-description">Lomba dengan pendaftaran yang masih aktif.</p></div>
            <a href="{{ route('mahasiswa.competitions.index') }}" class="btn btn-outline">Lihat Semua</a>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>No.</th><th>Nama Lomba</th><th>Kategori</th><th>Tingkat</th><th>Deadline</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($availableCompetitions as $competition)
                        <tr>
                            <td>{{ $loop->iteration }}</td><td>{{ $competition->judul }}</td>
                            <td>{{ $competition->kategori ?: '-' }}</td><td>{{ $competition->tingkat ?: '-' }}</td>
                            <td>{{ $competition->deadline_pendaftaran }}</td>
                            <td><a class="btn btn-sm btn-primary" href="{{ route('mahasiswa.competitions.show', $competition->id) }}">Lihat</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">Belum ada lomba yang sedang dibuka.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
