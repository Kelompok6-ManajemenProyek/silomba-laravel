@extends('layouts.app')

@section('title', $lomba->judul)

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">{{ $lomba->judul }}</h1>
            <p class="page-description">
                <span class="badge {{ $lomba->badgeClass() }}">{{ $lomba->statusLabel() }}</span>
                @if ($lomba->disembunyikan)<span class="badge badge-disembunyikan">Disembunyikan</span>@endif
                · {{ $lomba->penyelenggara }}
            </p>
        </div>
        <div class="page-actions">
            <a href="{{ route('akama.lomba.index') }}" class="btn btn-outline">Kembali</a>
            <a href="{{ route('lomba.show', $lomba) }}" class="btn btn-outline" target="_blank" rel="noopener">{{ $lomba->isTampil() ? 'Halaman Publik' : 'Pratinjau' }} ↗</a>
            <a href="{{ route('akama.lomba.edit', $lomba) }}" class="btn btn-primary">Ubah Halaman</a>
        </div>
    </section>

    @if ($lomba->status === 'menunggu')
        <section class="card">
            <div class="card-header"><div><h2 class="card-title">Verifikasi Pengajuan</h2><p class="card-description">Periksa data di bawah, lalu setujui atau tolak dengan catatan.</p></div></div>
            <div class="row-actions">
                <form method="POST" action="{{ route('akama.lomba.setujui', $lomba) }}">@csrf<button class="btn btn-success" type="submit">✔ Setujui</button></form>
                <form method="POST" action="{{ route('akama.lomba.tolak', $lomba) }}" class="inline-form">@csrf
                    <input class="form-control" name="catatan" maxlength="1000" placeholder="Catatan penolakan (wajib)" style="min-width:280px" required>
                    <button class="btn btn-danger" type="submit">✖ Tolak</button>
                </form>
            </div>
        </section>
    @elseif ($lomba->status === 'siap_publikasi')
        <section class="card">
            <div class="card-header"><div><h2 class="card-title">Siap Dipublikasikan</h2><p class="card-description">PIC sudah melengkapi link pendaftaran dan kontak. Periksa sebelum tayang.</p></div></div>
            <form method="POST" action="{{ route('akama.lomba.publikasi', $lomba) }}" onsubmit="return confirm('Publikasikan lomba ini ke halaman publik?')">@csrf
                <button class="btn btn-primary" type="submit">🚀 Publikasikan</button>
            </form>
        </section>
    @elseif ($lomba->status === 'ditolak')
        <div class="callout callout-danger" style="margin-bottom:16px"><strong>Ditolak.</strong> Catatan: {{ $lomba->catatan_verifikasi }}. Menunggu perbaikan dari PIC.</div>
    @elseif ($lomba->status === 'disetujui')
        <div class="callout" style="margin-bottom:16px">Disetujui. Menunggu PIC melengkapi link pendaftaran dan kontak person.</div>
    @endif

    <section class="card">
        <div class="card-header"><h2 class="card-title">Data Lomba</h2></div>
        <dl class="dl-grid">
            <div><dt>Kategori / tingkat</dt><dd>{{ $lomba->kategori ?: '-' }} / {{ $lomba->tingkat ?: '-' }}</dd></div>
            <div><dt>Lokasi</dt><dd>{{ $lomba->lokasi ?: '-' }}</dd></div>
            <div><dt>Tanggal lomba</dt><dd>{{ \App\Support\Format::tgl($lomba->tanggal_mulai) }} – {{ \App\Support\Format::tgl($lomba->tanggal_selesai) }}</dd></div>
            <div><dt>Deadline pendaftaran</dt><dd>{{ \App\Support\Format::tgl($lomba->deadline_pendaftaran) }}</dd></div>
            <div><dt>Tanggal pengumuman hasil</dt><dd>{{ \App\Support\Format::tgl($lomba->tanggal_pengumuman) }}
                @if ($kondisiPengumuman === 'terlambat') <span class="badge badge-ditolak">Terlambat</span>@endif</dd></div>
            <div><dt>Link pendaftaran</dt><dd>@if (\App\Support\Format::aman($lomba->link_pendaftaran))<a href="{{ $lomba->link_pendaftaran }}" target="_blank" rel="noopener noreferrer">{{ \Illuminate\Support\Str::limit($lomba->link_pendaftaran, 60) }}</a>@else - @endif</dd></div>
            <div><dt>Link panduan</dt><dd>@if (\App\Support\Format::aman($lomba->link_panduan))<a href="{{ $lomba->link_panduan }}" target="_blank" rel="noopener noreferrer">{{ \Illuminate\Support\Str::limit($lomba->link_panduan, 60) }}</a>@else - @endif</dd></div>
            <div><dt>Kontak person</dt><dd>{{ $lomba->kontak_person ?: '-' }}</dd></div>
            <div><dt>Lampiran PDF</dt><dd>
                @forelse ($lomba->lampiran as $l)<a href="{{ route('berkas.lampiran', $l) }}" target="_blank" rel="noopener">{{ $l->nama_asli }}</a><br>@empty - @endforelse
            </dd></div>
            <div style="grid-column:1/-1"><dt>Deskripsi</dt><dd class="pre-wrap">{{ $lomba->deskripsi }}</dd></div>
            <div style="grid-column:1/-1"><dt>Persyaratan</dt><dd class="pre-wrap">{{ $lomba->persyaratan ?: '-' }}</dd></div>
        </dl>
    </section>

    <section class="card">
        <div class="card-header"><h2 class="card-title">PIC Pemilik</h2></div>
        <dl class="dl-grid">
            <div><dt>Nama</dt><dd>{{ $lomba->pic?->nama }} <span class="badge badge-{{ $lomba->pic?->status }}">{{ $lomba->pic?->status }}</span></dd></div>
            <div><dt>Organisasi</dt><dd>{{ $lomba->pic?->organisasi ?: '-' }}</dd></div>
            <div><dt>Email</dt><dd>@if ($lomba->pic)<a href="mailto:{{ $lomba->pic->email }}">{{ $lomba->pic->email }}</a>@endif</dd></div>
            <div><dt>WhatsApp</dt><dd>@if ($wa = \App\Support\Format::waLink($lomba->pic?->no_whatsapp))<a href="{{ $wa }}" target="_blank" rel="noopener">{{ $lomba->pic->no_whatsapp }} ↗</a>@else - @endif</dd></div>
        </dl>
        @if ($picAktif->count())
            <form method="POST" action="{{ route('akama.lomba.pindah', $lomba) }}" class="inline-form" style="margin-top:16px" onsubmit="return confirm('Pindahkan kepemilikan lomba ke PIC ini?')">@csrf
                <select class="form-control" name="pic_id" required>
                    <option value="">Pindahkan kepemilikan ke…</option>
                    @foreach ($picAktif as $p)<option value="{{ $p->id }}">{{ $p->nama }} — {{ $p->organisasi }}</option>@endforeach
                </select>
                <button class="btn btn-outline btn-sm" type="submit">Pindahkan</button>
            </form>
        @endif
    </section>

    <section class="card">
        <div class="card-header"><h2 class="card-title">Tindakan Lain</h2></div>
        <div class="stack">
            @if ($lomba->status === 'selesai')
                <form method="POST" action="{{ route('akama.lomba.buka_kembali', $lomba) }}" onsubmit="return confirm('Buka kembali lomba ini?')">@csrf
                    <button class="btn btn-outline" type="submit">↩ Buka Kembali (koreksi status selesai)</button>
                </form>
            @endif

            @if ($lomba->disembunyikan)
                <div class="callout callout-danger">Disembunyikan: {{ $lomba->alasan_disembunyikan }}</div>
                <form method="POST" action="{{ route('akama.lomba.pulihkan', $lomba) }}">@csrf<button class="btn btn-success" type="submit">Pulihkan ke Publik</button></form>
            @else
                <form method="POST" action="{{ route('akama.lomba.sembunyikan', $lomba) }}" class="inline-form">@csrf
                    <input class="form-control" name="alasan" maxlength="500" placeholder="Alasan menyembunyikan (wajib)" style="min-width:280px" required>
                    <button class="btn btn-danger btn-sm" type="submit">Sembunyikan dari Publik</button>
                </form>
            @endif

            @if (in_array($lomba->status, ['menunggu', 'ditolak'], true))
                <form method="POST" action="{{ route('akama.lomba.destroy', $lomba) }}" onsubmit="return confirm('Hapus pengajuan ini PERMANEN? Tindakan tidak dapat dibatalkan.')">@csrf @method('DELETE')
                    <button class="btn btn-danger btn-sm" type="submit">🗑 Hapus Pengajuan Permanen</button>
                </form>
            @else
                <p class="hint">Lomba yang pernah diproses/tayang tidak dihapus permanen; cukup disembunyikan agar riwayatnya tetap ada.</p>
            @endif
        </div>
    </section>

    <section class="card">
        <div class="card-header"><div><h2 class="card-title">Post pada Lomba Ini</h2><p class="card-description">Isi post adalah tanggung jawab PIC. AKAMA hanya dapat menyembunyikan.</p></div>
            <a class="btn btn-outline btn-sm" href="{{ route('akama.post.index', ['lomba_id' => $lomba->id]) }}">Moderasi Post</a></div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Post</th><th>Terbit</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($posts as $p)
                        <tr>
                            <td><span class="badge badge-info">{{ $p->jenisLabel() }}</span> {{ $p->judul }} @if ($p->items_count)<span class="small text-muted">({{ $p->items_count }} nama)</span>@endif</td>
                            <td class="nowrap">{{ \App\Support\Format::tgl($p->created_at, true) }}</td>
                            <td>
                                @if ($p->trashed()) <span class="badge badge-secondary">Dihapus PIC</span>
                                @elseif ($p->disembunyikan) <span class="badge badge-disembunyikan">Disembunyikan</span>
                                @else <span class="badge badge-success">Tampil</span> @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty-state">Belum ada post.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card-header"><h2 class="card-title">Riwayat Lomba Ini</h2></div>
        @forelse ($riwayat as $r)
            <div class="file-item" style="margin-bottom:8px;align-items:flex-start">
                <div>
                    <strong>{{ $r->keterangan }}</strong>
                    @if (! empty($r->data['sebelum']))
                        <details style="margin-top:6px"><summary class="small">Lihat nilai sebelum &amp; sesudah</summary>
                            <table class="name-table" style="margin-top:6px"><thead><tr><th>Kolom</th><th>Sebelum</th><th>Sesudah</th></tr></thead><tbody>
                            @foreach ($r->data['sebelum'] as $kolom => $nilai)
                                <tr><td>{{ $kolom }}</td><td class="pre-wrap">{{ \Illuminate\Support\Str::limit($nilai ?: '-', 160) }}</td><td class="pre-wrap">{{ \Illuminate\Support\Str::limit(($r->data['sesudah'][$kolom] ?? '') ?: '-', 160) }}</td></tr>
                            @endforeach
                            </tbody></table>
                        </details>
                    @endif
                </div>
                <span class="small text-muted nowrap">{{ $r->pelaku?->nama ?? 'Sistem' }} · {{ \App\Support\Format::tgl($r->created_at, true) }}</span>
            </div>
        @empty
            <p class="empty-state">Belum ada riwayat.</p>
        @endforelse
    </section>
@include('partials.peserta')
@endsection
