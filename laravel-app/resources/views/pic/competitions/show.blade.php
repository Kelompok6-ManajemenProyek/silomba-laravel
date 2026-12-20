@extends('layouts.app')

@section('title', 'Detail Lomba')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Detail Lomba</h1>
            <p class="page-description">Informasi lengkap lomba yang Anda kelola.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('pic.competitions.index') }}" class="btn btn-outline">Kembali</a>
        </div>
    </section>

    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">{{ $competition->judul }}</h2>
                <p><span class="badge badge-info">{{ $statusLabels[$competition->status] ?? $competition->status }}</span></p>
            </div>
        </div>

        @if ($competition->poster)
            <p><img src="{{ route('posters.show', basename($competition->poster)) }}" alt="Poster lomba {{ $competition->judul }}" style="max-width:260px;height:auto"></p>
        @endif

        <div class="table-wrapper">
            <table>
                <tbody>
                    @foreach ([
                        'Penyelenggara' => 'penyelenggara',
                        'Kategori' => 'kategori',
                        'Tingkat' => 'tingkat',
                        'Lokasi' => 'lokasi',
                        'Tanggal Mulai' => 'tanggal_mulai',
                        'Tanggal Selesai' => 'tanggal_selesai',
                        'Deadline Pendaftaran' => 'deadline_pendaftaran',
                        'Kontak Person' => 'kontak_person',
                    ] as $label => $field)
                        <tr><th>{{ $label }}</th><td>{{ $competition->{$field} ?: '-' }}</td></tr>
                    @endforeach
                    <tr><th>Deskripsi</th><td>{!! nl2br(e($competition->deskripsi)) !!}</td></tr>
                    <tr>
                        <th>Link Panduan</th>
                        <td>
                            @if ($competition->link_panduan && in_array(parse_url($competition->link_panduan, PHP_URL_SCHEME), ['http', 'https'], true))
                                <a href="{{ $competition->link_panduan }}" target="_blank" rel="noopener noreferrer">Buka Panduan</a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                    <tr><th>Jumlah Pendaftar</th><td>{{ number_format($competition->jumlah_peserta) }}</td></tr>
                    <tr><th>Catatan AKAMA</th><td>{!! nl2br(e($competition->catatan_verifikasi ?: '-')) !!}</td></tr>
                </tbody>
            </table>
        </div>

        <div class="form-actions">
            @if ($competition->status === 'disetujui')
                <a class="btn btn-primary" href="{{ route('pic.competitions.complete', $competition->id) }}">Lengkapi Detail</a>
            @endif
            @if (in_array($competition->status, ['dipublikasikan', 'selesai'], true))
                <a class="btn btn-primary" href="{{ route('pic.participants.index', ['lomba_id' => $competition->id]) }}">Kelola Peserta</a>
            @endif
        </div>
    </section>

    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Peserta Terbaru</h2>
                <p class="card-description">Maksimal 10 pendaftar terbaru pada lomba ini.</p>
            </div>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>No.</th><th>Nama</th><th>NIM</th><th>Email</th><th>Tanggal Daftar</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($participants as $participant)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $participant->nama }}</td>
                            <td>{{ $participant->nim ?: '-' }}</td>
                            <td>{{ $participant->email }}</td>
                            <td>{{ $participant->tanggal_daftar }}</td>
                            <td>{{ ucfirst($participant->status) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">Belum ada mahasiswa yang mendaftar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
