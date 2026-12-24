@extends('layouts.app')

@section('title', 'Pengajuan & Lomba')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Pengajuan &amp; Lomba</h1>
            <p class="page-description">Verifikasi pengajuan, publikasikan lomba, dan pantau seluruh lomba.</p>
        </div>
    </section>

    <nav class="tabs">
        <a class="tab {{ $tab === 'perlu' ? 'active' : '' }}" href="{{ route('akama.lomba.index', ['tab' => 'perlu']) }}">Perlu Tindakan <span class="count">{{ $perlu }}</span></a>
        @foreach (\App\Models\Lomba::STATUS as $kunci => $label)
            <a class="tab {{ $tab === $kunci ? 'active' : '' }}" href="{{ route('akama.lomba.index', ['tab' => $kunci]) }}">{{ $label }} <span class="count">{{ $hitung[$kunci] ?? 0 }}</span></a>
        @endforeach
        <a class="tab {{ $tab === 'disembunyikan' ? 'active' : '' }}" href="{{ route('akama.lomba.index', ['tab' => 'disembunyikan']) }}">Disembunyikan <span class="count">{{ $disembunyikan }}</span></a>
        <a class="tab {{ $tab === 'semua' ? 'active' : '' }}" href="{{ route('akama.lomba.index', ['tab' => 'semua']) }}">Semua</a>
    </nav>

    <section class="card">
        <form method="GET" class="filter-form">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input class="form-control" type="search" name="cari" value="{{ $cari }}" placeholder="Cari judul atau penyelenggara...">
            <button class="btn btn-primary" type="submit">Cari</button>
        </form>
    </section>

    <section class="card">
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Lomba</th><th>PIC</th><th>Deadline</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($lomba as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->judul }}</strong><br><span class="small text-muted">{{ $item->penyelenggara }}</span>
                                @if ($item->disembunyikan)<br><span class="badge badge-disembunyikan">Disembunyikan</span>@endif
                            </td>
                            <td>{{ $item->pic?->nama ?? '-' }}</td>
                            <td class="nowrap">{{ \App\Support\Format::tgl($item->deadline_pendaftaran) }}</td>
                            <td><span class="badge {{ $item->badgeClass() }}">{{ $item->statusLabel() }}</span></td>
                            <td>
                                <a class="btn btn-sm {{ in_array($item->status, ['menunggu', 'siap_publikasi'], true) ? 'btn-primary' : 'btn-outline' }}" href="{{ route('akama.lomba.show', $item) }}">
                                    {{ $item->status === 'menunggu' ? 'Verifikasi' : ($item->status === 'siap_publikasi' ? 'Publikasikan' : 'Detail') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">Tidak ada lomba pada tampilan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    {{ $lomba->links() }}
@endsection
