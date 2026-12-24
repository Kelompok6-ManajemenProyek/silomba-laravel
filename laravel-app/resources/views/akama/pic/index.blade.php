@extends('layouts.app')

@section('title', 'Akun PIC')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Akun PIC</h1>
            <p class="page-description">Setujui permintaan akun baru, nonaktifkan akun yang tidak dipakai, dan hubungi PIC bila perlu.</p>
        </div>
    </section>

    <nav class="tabs">
        @foreach (['menunggu' => 'Menunggu Persetujuan', 'aktif' => 'Aktif', 'ditolak' => 'Ditolak', 'nonaktif' => 'Nonaktif'] as $kunci => $label)
            <a class="tab {{ $status === $kunci ? 'active' : '' }}" href="{{ route('akama.pic.index', ['status' => $kunci]) }}">{{ $label }} <span class="count">{{ $hitung[$kunci] ?? 0 }}</span></a>
        @endforeach
        <a class="tab {{ $status === 'semua' ? 'active' : '' }}" href="{{ route('akama.pic.index', ['status' => 'semua']) }}">Semua</a>
    </nav>

    <section class="card">
        <form method="GET" class="filter-form">
            <input type="hidden" name="status" value="{{ $status }}">
            <input class="form-control" type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama, email, username, organisasi...">
            <button class="btn btn-primary" type="submit">Cari</button>
        </form>
    </section>

    <section class="stack">
        @forelse ($daftar as $u)
            <article class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">{{ $u->nama }} <span class="badge badge-{{ $u->status }}">{{ ucfirst($u->status) }}</span></h2>
                        <p class="card-description">{{ $u->organisasi }} · {{ $u->lomba_count }} lomba · mendaftar {{ \App\Support\Format::tgl($u->created_at, true) }}</p>
                    </div>
                </div>
                <dl class="dl-grid">
                    <div><dt>Username</dt><dd>{{ $u->username }}</dd></div>
                    <div><dt>Email</dt><dd><a href="mailto:{{ $u->email }}">{{ $u->email }}</a></dd></div>
                    <div><dt>WhatsApp</dt><dd>@if ($wa = \App\Support\Format::waLink($u->no_whatsapp))<a href="{{ $wa }}" target="_blank" rel="noopener">{{ $u->no_whatsapp }} ↗</a>@else - @endif</dd></div>
                    <div><dt>NIM</dt><dd>{{ $u->nim ?: '-' }}</dd></div>
                    <div style="grid-column:1/-1"><dt>Keterangan / alasan</dt><dd class="pre-wrap">{{ $u->alasan ?: '-' }}</dd></div>
                    @if ($u->catatan_status)
                        <div style="grid-column:1/-1"><dt>Catatan status</dt><dd>{{ $u->catatan_status }}</dd></div>
                    @endif
                </dl>

                <div class="row-actions" style="margin-top:16px">
                    @if ($u->status === 'menunggu')
                        <form method="POST" action="{{ route('akama.pic.setujui', $u) }}">@csrf<button class="btn btn-success btn-sm" type="submit">Setujui</button></form>
                        <form method="POST" action="{{ route('akama.pic.tolak', $u) }}" class="inline-form">@csrf
                            <input class="form-control" name="catatan" maxlength="500" placeholder="Alasan penolakan (wajib)" required>
                            <button class="btn btn-danger btn-sm" type="submit">Tolak</button>
                        </form>
                    @elseif ($u->status === 'aktif')
                        <form method="POST" action="{{ route('akama.pic.nonaktifkan', $u) }}" class="inline-form" onsubmit="return confirm('Nonaktifkan akun ini?')">@csrf
                            <input class="form-control" name="catatan" maxlength="500" placeholder="Alasan (opsional)">
                            <button class="btn btn-danger btn-sm" type="submit">Nonaktifkan</button>
                        </form>
                    @elseif ($u->status === 'nonaktif')
                        <form method="POST" action="{{ route('akama.pic.aktifkan', $u) }}">@csrf<button class="btn btn-success btn-sm" type="submit">Aktifkan Kembali</button></form>
                    @endif
                </div>
            </article>
        @empty
            <div class="card empty-state"><div class="empty-icon">👥</div><h3>Tidak ada akun pada tampilan ini</h3></div>
        @endforelse
    </section>
    {{ $daftar->links() }}
@endsection
