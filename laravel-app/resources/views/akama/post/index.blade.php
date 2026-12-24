@extends('layouts.app')

@section('title', 'Post & Moderasi')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Post &amp; Moderasi</h1>
            <p class="page-description">Semua post dari PIC. Post langsung tampil publik; AKAMA dapat menyembunyikan bila perlu. Isi post tidak diubah oleh AKAMA.</p>
        </div>
    </section>

    @if ($lombaFilter)
        <div class="callout" style="margin-bottom:16px">Menampilkan post untuk lomba <strong>{{ $lombaFilter->judul }}</strong>. <a href="{{ route('akama.post.index') }}">Hapus filter</a></div>
    @endif

    <nav class="tabs">
        @php($baseQ = array_filter(['lomba_id' => $lombaFilter?->id, 'jenis' => $jenis]))
        <a class="tab {{ ! $tampil ? 'active' : '' }}" href="{{ route('akama.post.index', $baseQ) }}">Semua</a>
        <a class="tab {{ $tampil === 'tersembunyi' ? 'active' : '' }}" href="{{ route('akama.post.index', $baseQ + ['tampil' => 'tersembunyi']) }}">Disembunyikan</a>
        <a class="tab {{ $tampil === 'tinjau' ? 'active' : '' }}" href="{{ route('akama.post.index', $baseQ + ['tampil' => 'tinjau']) }}">Minta Tinjau Ulang <span class="count">{{ $jumlahTinjau }}</span></a>
        <a class="tab {{ $tampil === 'terhapus' ? 'active' : '' }}" href="{{ route('akama.post.index', $baseQ + ['tampil' => 'terhapus']) }}">Dihapus PIC</a>
    </nav>

    <section class="card">
        <form method="GET" class="filter-form">
            <input type="hidden" name="tampil" value="{{ $tampil }}">
            @if ($lombaFilter)<input type="hidden" name="lomba_id" value="{{ $lombaFilter->id }}">@endif
            <select class="form-control" name="jenis" style="flex:0 1 200px">
                <option value="">Semua jenis</option>
                @foreach (\App\Models\LombaPost::JENIS as $k => $l)<option value="{{ $k }}" @selected($jenis === $k)>{{ $l }}</option>@endforeach
            </select>
            <input class="form-control" type="search" name="cari" value="{{ $cari }}" placeholder="Cari judul post...">
            <button class="btn btn-primary" type="submit">Terapkan</button>
        </form>
    </section>

    <section class="stack">
        @forelse ($posts as $p)
            <article class="card" style="{{ $p->trashed() ? 'opacity:.7' : '' }}">
                <div class="post-head">
                    <span class="badge badge-info">{{ $p->jenisLabel() }}</span>
                    @if ($p->trashed())<span class="badge badge-secondary">Dihapus PIC</span>
                    @elseif ($p->disembunyikan)<span class="badge badge-disembunyikan">Disembunyikan</span>
                    @else<span class="badge badge-success">Tampil</span>@endif
                    @if ($p->tinjau_diminta)<span class="badge badge-tinjau">Minta tinjau ulang</span>@endif
                    <span class="post-meta">{{ \App\Support\Format::tgl($p->created_at, true) }}</span>
                    @if ($p->diperbarui_at)<span class="post-meta">· diperbarui {{ \App\Support\Format::tgl($p->diperbarui_at) }}</span>@endif
                </div>
                <h2 class="post-title">{{ $p->judul }}</h2>
                <p class="post-meta">
                    Lomba: <a href="{{ route('akama.lomba.show', $p->lomba) }}">{{ $p->lomba->judul }}</a> · PIC: {{ $p->lomba->pic?->nama ?? '-' }}
                    @if ($p->items_count) · {{ $p->items_count }} nama @endif
                </p>

                @if ($p->disembunyikan)
                    <div class="callout callout-danger small" style="margin-top:10px">
                        Alasan disembunyikan: {{ $p->alasan_disembunyikan }}
                        @if ($p->tinjau_diminta)<br><strong>Catatan PIC:</strong> {{ $p->catatan_tinjau }}@endif
                        @if ($p->jawaban_tinjau)<br><strong>Jawaban AKAMA sebelumnya:</strong> {{ $p->jawaban_tinjau }}@endif
                    </div>
                @endif

                @unless ($p->trashed())
                    <div class="row-actions" style="margin-top:12px">
                        <a class="btn btn-sm btn-outline" href="{{ route('lomba.show', $p->lomba) }}#post-{{ $p->id }}" target="_blank" rel="noopener">Lihat di halaman publik ↗</a>
                        @if (! $p->disembunyikan)
                            <form method="POST" action="{{ route('akama.post.sembunyikan', $p) }}" class="inline-form">@csrf
                                <input class="form-control" name="alasan" maxlength="500" placeholder="Alasan (wajib)" required>
                                <button class="btn btn-danger btn-sm" type="submit">Sembunyikan</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('akama.post.pulihkan', $p) }}" class="inline-form">@csrf
                                <input class="form-control" name="jawaban" maxlength="500" placeholder="Pesan untuk PIC (opsional)">
                                <button class="btn btn-success btn-sm" type="submit">Pulihkan</button>
                            </form>
                            @if ($p->tinjau_diminta)
                                <form method="POST" action="{{ route('akama.post.tolak_tinjau', $p) }}" class="inline-form">@csrf
                                    <input class="form-control" name="jawaban" maxlength="500" placeholder="Alasan menolak (wajib)" required>
                                    <button class="btn btn-outline btn-sm" type="submit">Tolak Tinjau Ulang</button>
                                </form>
                            @endif
                        @endif
                    </div>
                @endunless
            </article>
        @empty
            <div class="card empty-state"><div class="empty-icon">📰</div><h3>Tidak ada post pada tampilan ini</h3></div>
        @endforelse
    </section>
    {{ $posts->links() }}
@endsection
