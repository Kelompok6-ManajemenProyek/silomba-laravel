@extends('layouts.app')

@section('title', 'Data Peserta')

@section('content')
    <section class="page-header">
        <div><h1 class="page-title">Data Peserta</h1><p class="page-description">Informasi mahasiswa yang mendaftarkan diri pada lomba.</p></div>
    </section>

    <section class="stats-grid">
        <article class="stat-card"><div class="stat-top"><span class="stat-label">Total Pendaftaran</span><span class="stat-icon">👥</span></div><div class="stat-value">{{ number_format($totalParticipants) }}</div></article>
    </section>

    <section class="card">
        <div class="card-header">
            <div><h2 class="card-title">Daftar Peserta Lomba</h2><p class="card-description">Cari berdasarkan nama mahasiswa, NIM, atau nama lomba.</p></div>
        </div>
        <form method="GET" action="{{ route('akama.participants.index') }}" class="filter-form">
            <input type="search" name="cari" class="form-control" placeholder="Cari nama, NIM, atau lomba..." value="{{ $keyword }}">
            <select name="status" class="form-control">
                @foreach (['semua', 'menunggu', 'diterima', 'ditolak', 'selesai'] as $option)
                    <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst($option) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary">Cari</button>
            <a href="{{ route('akama.participants.index') }}" class="btn btn-outline">Reset</a>
        </form>

        <div class="table-wrapper">
            <table>
                <thead><tr><th>No.</th><th>Nama Mahasiswa</th><th>NIM</th><th>Nama Lomba</th><th>Tanggal Daftar</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($participants as $participant)
                        <tr>
                            <td>{{ $participants->firstItem() + $loop->index }}</td>
                            <td>{{ $participant->nama_mahasiswa }}</td>
                            <td>{{ $participant->nim ?: '-' }}</td>
                            <td>{{ $participant->judul_lomba }}</td>
                            <td>{{ $participant->tanggal_daftar }}</td>
                            <td><span class="badge badge-{{ $participant->status === 'ditolak' ? 'ditolak' : ($participant->status === 'diterima' || $participant->status === 'selesai' ? 'success' : 'menunggu') }}">{{ ucfirst($participant->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">Data peserta tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $participants->links() }}
    </section>
@endsection
