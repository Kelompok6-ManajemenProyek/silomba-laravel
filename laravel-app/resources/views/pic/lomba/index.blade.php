@extends('layouts.app')

@section('title', 'Lomba Saya')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Lomba Saya</h1>
            <p class="page-description">Pantau status pengajuan dan kelola halaman lomba yang Anda tangani.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('pic.lomba.create') }}" class="btn btn-primary">+ Ajukan Lomba</a>
        </div>
    </section>

    <nav class="tabs">
        <a class="tab {{ ! $status ? 'active' : '' }}" href="{{ route('pic.lomba.index') }}">Semua</a>
        @foreach (\App\Models\Lomba::STATUS as $kunci => $label)
            <a class="tab {{ $status === $kunci ? 'active' : '' }}" href="{{ route('pic.lomba.index', ['status' => $kunci]) }}">{{ $label }}</a>
        @endforeach
    </nav>

    <section class="card">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Nama Lomba</th>
                        <th>Deadline</th>
                        <th>Peserta</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lomba as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->judul }}</strong>
                                @if ($item->disembunyikan)<br><span class="badge badge-disembunyikan">Disembunyikan AKAMA</span>@endif
                                @if ($item->status === 'ditolak' && $item->catatan_verifikasi)
                                    <br><span class="small text-danger">Catatan: {{ \Illuminate\Support\Str::limit($item->catatan_verifikasi, 90) }}</span>
                                @endif
                            </td>
                            <td class="nowrap">{{ \App\Support\Format::tgl($item->deadline_pendaftaran) }}</td>
                            <td>{{ \Illuminate\Support\Facades\DB::table('peserta')->where('lomba_id', $item->id)->count() }}</td>
                            <td><span class="badge {{ $item->badgeClass() }}">{{ $item->statusLabel() }}</span></td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-sm btn-outline" href="{{ route('pic.lomba.show', $item) }}">Kelola</a>
                                    @if (in_array($item->status, ['ditolak', 'disetujui'], true))
                                        <a class="btn btn-sm btn-primary" href="{{ route('pic.lomba.edit', $item) }}">{{ $item->status === 'ditolak' ? 'Perbaiki' : 'Lengkapi' }}</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">Belum ada lomba. Mulai dengan mengajukan lomba pertama Anda.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    {{ $lomba->links() }}
@endsection
