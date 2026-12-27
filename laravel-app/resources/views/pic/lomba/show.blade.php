@extends('layouts.app')

@section('title', $lomba->judul)

@section('content')
    @php
        $tayang = in_array($lomba->status, ['dipublikasikan', 'selesai'], true);
    @endphp

    <section class="page-header">
        <div>
            <h1 class="page-title">{{ $lomba->judul }}</h1>
            <p class="page-description">
                <span class="badge {{ $lomba->badgeClass() }}">{{ $lomba->statusLabel() }}</span>
                @if ($lomba->disembunyikan)<span class="badge badge-disembunyikan">Disembunyikan AKAMA</span>@endif
                · {{ $lomba->penyelenggara }}
            </p>
        </div>
        <div class="page-actions">
            <a href="{{ route('pic.lomba.index') }}" class="btn btn-outline">Kembali</a>
            <a href="{{ route('lomba.show', $lomba) }}" class="btn btn-outline" target="_blank" rel="noopener">{{ $tayang && ! $lomba->disembunyikan ? 'Lihat Halaman Publik' : 'Pratinjau' }} ↗</a>
            <a href="{{ route('pic.lomba.edit', $lomba) }}" class="btn btn-primary">{{ $lomba->status === 'disetujui' ? 'Lengkapi Informasi' : ($lomba->status === 'ditolak' ? 'Perbaiki Pengajuan' : 'Ubah Halaman Lomba') }}</a>
        </div>
    </section>

    @if ($lomba->disembunyikan)
        <div class="callout callout-danger" style="margin-bottom:16px">
            <strong>Lomba ini disembunyikan AKAMA dan tidak tampil untuk publik.</strong><br>
            Alasan: {{ $lomba->alasan_disembunyikan ?: '-' }}. Hubungi AKAMA bila perlu dipulihkan.
        </div>
    @endif
    @switch($lomba->status)
        @case('menunggu')
            <div class="callout callout-warning" style="margin-bottom:16px">Pengajuan sedang diverifikasi AKAMA. Anda masih dapat memperbaiki data lewat tombol “Ubah Halaman Lomba”.</div>
            @break
        @case('ditolak')
            <div class="callout callout-danger" style="margin-bottom:16px"><strong>Pengajuan ditolak.</strong> Catatan AKAMA: {{ $lomba->catatan_verifikasi ?: '-' }}</div>
            @break
        @case('disetujui')
            <div class="callout" style="margin-bottom:16px"><strong>Disetujui.</strong> Lengkapi link pendaftaran dan kontak person agar lomba dapat dipublikasikan.</div>
            @break
        @case('siap_publikasi')
            <div class="callout" style="margin-bottom:16px">Informasi sudah lengkap. Menunggu AKAMA mempublikasikan lomba.</div>
            @break
    @endswitch

    <section class="card">
        <div class="card-header"><h2 class="card-title">Ringkasan</h2></div>
        <dl class="dl-grid">
            <div><dt>Tanggal lomba</dt><dd>{{ \App\Support\Format::tgl($lomba->tanggal_mulai) }} – {{ \App\Support\Format::tgl($lomba->tanggal_selesai) }}</dd></div>
            <div><dt>Deadline pendaftaran</dt><dd>{{ \App\Support\Format::tgl($lomba->deadline_pendaftaran) }}</dd></div>
            <div><dt>Tanggal pengumuman hasil</dt><dd>{{ \App\Support\Format::tgl($lomba->tanggal_pengumuman) }}</dd></div>
            <div><dt>Kontak person</dt><dd>{{ $lomba->kontak_person ?: '-' }}</dd></div>
            <div><dt>Link pendaftaran</dt><dd>@if (\App\Support\Format::aman($lomba->link_pendaftaran))<a href="{{ $lomba->link_pendaftaran }}" target="_blank" rel="noopener noreferrer">{{ \Illuminate\Support\Str::limit($lomba->link_pendaftaran, 60) }}</a>@else - @endif</dd></div>
            <div><dt>Link panduan</dt><dd>@if (\App\Support\Format::aman($lomba->link_panduan))<a href="{{ $lomba->link_panduan }}" target="_blank" rel="noopener noreferrer">{{ \Illuminate\Support\Str::limit($lomba->link_panduan, 60) }}</a>@else - @endif</dd></div>
            <div><dt>Lampiran PDF</dt><dd>{{ $lomba->lampiran->count() }} berkas</dd></div>
            <div><dt>Diperbarui</dt><dd>{{ $lomba->diperbarui_at ? \App\Support\Format::tgl($lomba->diperbarui_at, true) : '-' }}</dd></div>
        </dl>
    </section>

    @if ($tayang)
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Linimasa Post</h2>
                    <p class="card-description">Tiap post tampil langsung di halaman lomba. Informasi lama tidak hilang; tambahkan post baru untuk tiap perkembangan.</p>
                </div>
            </div>
            <div class="row-actions" style="margin-bottom:18px">
                @foreach (['hasil_seleksi' => 'Hasil Seleksi', 'pemenang' => 'Pemenang', 'sertifikat' => 'Sertifikat', 'lainnya' => 'Lainnya'] as $kunci => $label)
                    <a class="btn btn-sm {{ $kunci === 'hasil_seleksi' ? 'btn-primary' : 'btn-outline' }}" href="{{ route('pic.post.create', ['lomba' => $lomba, 'jenis' => $kunci]) }}">+ {{ $label }}</a>
                @endforeach
            </div>

            @forelse ($posts as $post)
                <article class="post-card jenis-{{ $post->jenis }} {{ $post->disembunyikan ? 'tersembunyi' : '' }}" style="margin-bottom:14px;{{ $post->trashed() ? 'opacity:.55' : '' }}">
                    <div class="post-head">
                        <span class="badge badge-info">{{ $post->jenisLabel() }}</span>
                        <span class="post-meta">{{ \App\Support\Format::tgl($post->created_at, true) }}</span>
                        @if ($post->diperbarui_at)<span class="badge badge-info">Diperbarui {{ \App\Support\Format::tgl($post->diperbarui_at) }}</span>@endif
                        @if ($post->disembunyikan)<span class="badge badge-disembunyikan">Disembunyikan AKAMA</span>@endif
                        @if ($post->tinjau_diminta)<span class="badge badge-tinjau">Menunggu tinjauan AKAMA</span>@endif
                    </div>
                    <h3 class="post-title">{{ $post->judul }}</h3>
                    <p class="post-meta">
                        @if ($post->items_count) {{ $post->items_count }} nama · @endif
                        {{ $post->lampiran->count() }} lampiran/tautan
                    </p>

                    @if ($post->disembunyikan)
                        <div class="callout callout-danger small" style="margin-top:10px">
                            <strong>Alasan disembunyikan:</strong> {{ $post->alasan_disembunyikan }}
                            @if ($post->jawaban_tinjau)<br><strong>Jawaban AKAMA atas tinjau ulang:</strong> {{ $post->jawaban_tinjau }}@endif
                        </div>
                        @if (! $post->tinjau_diminta)
                            <form class="stack" method="POST" action="{{ route('pic.post.tinjau', $post) }}" style="margin-top:10px">
                                @csrf
                                <label class="form-label" for="tinjau-{{ $post->id }}">Sudah diperbaiki? Jelaskan perbaikan Anda:</label>
                                <textarea class="form-control" id="tinjau-{{ $post->id }}" name="catatan_tinjau" rows="2" maxlength="1000" required></textarea>
                                <div><button class="btn btn-sm btn-primary" type="submit">Minta Tinjau Ulang</button></div>
                            </form>
                        @endif
                    @endif

                    @unless ($post->trashed())
                        <div class="row-actions" style="margin-top:12px">
                            <a class="btn btn-sm btn-outline" href="{{ route('pic.post.edit', $post) }}">Ubah</a>
                            <a class="btn btn-sm btn-outline" href="{{ route('lomba.show', $lomba) }}#post-{{ $post->id }}" target="_blank" rel="noopener">Lihat di halaman publik</a>
                            <form method="POST" action="{{ route('pic.post.destroy', $post) }}" onsubmit="return confirm('Hapus post ini dari halaman lomba?')" style="display:inline">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
                            </form>
                        </div>
                    @else
                        <p class="hint">Post ini sudah dihapus.</p>
                    @endunless
                </article>
            @empty
                <div class="empty-state"><div class="empty-icon">📰</div><p>Belum ada post. Pilih salah satu tombol di atas.</p></div>
            @endforelse
        </section>

        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Tandai Lomba Selesai</h2>
                    <p class="card-description">Setelah selesai, Anda masih bisa menambah post (misalnya sertifikat). AKAMA dapat membuka kembali bila diperlukan.</p>
                </div>
            </div>
            @if ($lomba->status === 'selesai')
                <div class="callout callout-success">Lomba ditandai selesai pada {{ \App\Support\Format::tgl($lomba->selesai_at, true) }}.</div>
            @elseif ($alasanBelumSelesai)
                <div class="callout callout-warning">{{ $alasanBelumSelesai }}</div>
            @else
                <form method="POST" action="{{ route('pic.lomba.selesai', $lomba) }}" onsubmit="return confirm('Tandai lomba ini selesai?')">
                    @csrf
                    <button class="btn btn-success" type="submit">✔ Tandai Selesai</button>
                </form>
            @endif
        </section>
    @endif
@include('partials.peserta')
@endsection