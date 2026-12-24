<article class="post-card jenis-{{ $post->jenis }} {{ ($tampilkanStatus ?? false) && $post->disembunyikan ? 'tersembunyi' : '' }}" id="post-{{ $post->id }}">
    <div class="post-head">
        <span class="badge badge-{{ ['pengumuman' => 'info', 'hasil_seleksi' => 'berlangsung', 'pemenang' => 'menunggu', 'sertifikat' => 'dibuka', 'lainnya' => 'arsip'][$post->jenis] ?? 'arsip' }}">{{ $post->jenisLabel() }}</span>
        <span class="post-meta">{{ \App\Support\Format::tgl($post->created_at, true) }}</span>
        @if ($post->diperbarui_at)
            <span class="badge badge-info" title="{{ \App\Support\Format::tgl($post->diperbarui_at, true) }}">Diperbarui {{ \App\Support\Format::tgl($post->diperbarui_at) }}</span>
        @endif
        @if (($tampilkanStatus ?? false) && $post->disembunyikan)
            <span class="badge badge-disembunyikan">Disembunyikan AKAMA</span>
        @endif
    </div>
    <h3 class="post-title">{{ $post->judul }}</h3>

    @if ($post->isi)
        <div class="post-body pre-wrap">{{ $post->isi }}</div>
    @endif

    @if ($post->items->count())
        <div class="name-list-scroll" style="margin-top:14px">
            <table class="name-table">
                <thead>
                    <tr>
                        <th style="width:48px">No</th>
                        @if ($post->items->whereNotNull('peringkat')->count())<th>Peringkat</th>@endif
                        <th>Nama</th>
                        @if ($post->items->whereNotNull('prodi')->count())<th>Keterangan</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($post->items as $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            @if ($post->items->whereNotNull('peringkat')->count())<td>{{ $item->peringkat ?: '-' }}</td>@endif
                            <td>{{ $item->nama }}</td>
                            @if ($post->items->whereNotNull('prodi')->count())<td>{{ $item->prodi ?: '-' }}</td>@endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="hint">{{ $post->items->count() }} nama</p>
    @endif

    @if ($post->lampiran->count())
        <div class="file-list" style="margin-top:14px">
            @foreach ($post->lampiran as $lampiran)
                <div class="file-item">
                    @if ($lampiran->tipe === 'file')
                        <a href="{{ route('berkas.post', $lampiran) }}" target="_blank" rel="noopener">📄 {{ $lampiran->judul }}</a>
                        <span class="text-muted small">{{ strtoupper(pathinfo($lampiran->path, PATHINFO_EXTENSION)) }} · {{ \App\Support\Berkas::ukuranTeks($lampiran->ukuran) }}</span>
                    @else
                        <a href="{{ \App\Support\Format::aman($lampiran->url) }}" target="_blank" rel="noopener noreferrer nofollow">🔗 {{ $lampiran->judul }}</a>
                        <span class="text-muted small">Tautan eksternal</span>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</article>
