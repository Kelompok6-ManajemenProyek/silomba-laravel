@extends('layouts.app')

@section('title', 'Riwayat Lomba')

@section('content')
    <section class="page-header">
        <div><h1 class="page-title">Riwayat Lomba</h1><p class="page-description">Pantau status pendaftaran lomba yang pernah Anda ikuti.</p></div>
    </section>

    <section class="card">
        <div class="table-wrapper">
            <table>
                <thead><tr><th>No.</th><th>Nama Lomba</th><th>Penyelenggara</th><th>Tanggal Daftar</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($registrations as $registration)
                        <tr>
                            <td>{{ $registrations->firstItem() + $loop->index }}</td>
                            <td><a href="{{ route('mahasiswa.competitions.show', $registration->competition_id) }}">{{ $registration->judul }}</a></td>
                            <td>{{ $registration->penyelenggara }}</td>
                            <td>{{ $registration->tanggal_daftar }}</td>
                            <td><span class="badge badge-info">{{ ucfirst($registration->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">Anda belum mendaftar lomba.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $registrations->links() }}
    </section>
@endsection
