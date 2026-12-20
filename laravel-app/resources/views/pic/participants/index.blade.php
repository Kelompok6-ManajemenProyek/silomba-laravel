@extends('layouts.app')

@section('title', 'Kelola Data Peserta')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Kelola Data Peserta</h1>
            <p class="page-description">Proses pendaftaran mahasiswa untuk lomba yang sudah dipublikasikan.</p>
        </div>
    </section>

    <section class="card">
        <form method="GET" action="{{ route('pic.participants.index') }}" class="filter-form">
            <div class="form-group">
                <label for="lomba_id">Filter Lomba</label>
                <select class="form-control" id="lomba_id" name="lomba_id">
                    <option value="">Semua Lomba</option>
                    @foreach ($competitions as $competition)
                        <option value="{{ $competition->id }}" @selected((int) $competitionId === (int) $competition->id)>{{ $competition->judul }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select class="form-control" id="status" name="status">
                    @foreach (['' => 'Semua Status', 'menunggu' => 'Menunggu', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak', 'selesai' => 'Selesai'] as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="page-actions">
                <button class="btn btn-primary" type="submit">Terapkan</button>
                <a class="btn btn-outline" href="{{ route('pic.participants.index') }}">Reset</a>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="table-wrapper">
            <table>
                <thead><tr><th>No.</th><th>Mahasiswa</th><th>NIM</th><th>Lomba</th><th>Tanggal Daftar</th><th>Status</th><th>Catatan</th><th>Tindakan</th></tr></thead>
                <tbody>
                    @forelse ($participants as $participant)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $participant->nama_mahasiswa }}<br><small>{{ $participant->email }}</small></td>
                            <td>{{ $participant->nim ?: '-' }}</td>
                            <td>{{ $participant->judul_lomba }}</td>
                            <td>{{ $participant->tanggal_daftar }}</td>
                            <td><span class="badge badge-{{ $participant->status === 'ditolak' ? 'ditolak' : ($participant->status === 'menunggu' ? 'menunggu' : 'success') }}">{{ ucfirst($participant->status) }}</span></td>
                            <td>{{ $participant->catatan ?: '-' }}</td>
                            <td>
                                @if ($participant->status === 'menunggu' && $participant->status_lomba === 'dipublikasikan')
                                    <form method="POST" action="{{ route('pic.participants.update', $participant->id) }}">
                                        @csrf
                                        <input type="hidden" name="lomba_id" value="{{ $participant->lomba_id }}">
                                        <input type="hidden" name="filter_status" value="{{ $status }}">
                                        <div class="form-group">
                                            <label class="sr-only" for="catatan-{{ $participant->id }}">Catatan</label>
                                            <input id="catatan-{{ $participant->id }}" type="text" name="catatan" class="form-control" maxlength="2000" placeholder="Catatan (opsional)">
                                        </div>
                                        <div class="page-actions">
                                            <button class="btn btn-sm btn-primary" name="status" value="diterima">Terima</button>
                                            <button class="btn btn-sm btn-danger" name="status" value="ditolak">Tolak</button>
                                        </div>
                                    </form>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-state">Belum ada peserta sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
