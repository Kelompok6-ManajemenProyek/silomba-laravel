@php($fase = $item->fase())
<article class="competition-card">
    <a class="competition-poster" href="{{ route('lomba.show', $item) }}" aria-label="Buka {{ $item->judul }}">
        @if ($item->poster)
            <img src="{{ route('berkas.poster', $item) }}" alt="Poster {{ $item->judul }}" loading="lazy">
        @else
            <span class="competition-poster-placeholder">🏆</span>
        @endif
    </a>
    <div class="competition-content">
        <div class="row-actions" style="margin-bottom:10px">
            <span class="badge badge-{{ ['dibuka' => 'dibuka', 'berlangsung' => 'berlangsung', 'selesai' => 'arsip'][$fase] }}">{{ $item->faseLabel() }}</span>
            @if ($item->kategori)<span class="badge badge-secondary">{{ $item->kategori }}</span>@endif
            @if ($item->tingkat)<span class="badge badge-secondary">{{ $item->tingkat }}</span>@endif
        </div>
        <h2 class="competition-title"><a href="{{ route('lomba.show', $item) }}" style="color:inherit">{{ $item->judul }}</a></h2>
        <p class="competition-description">{{ \Illuminate\Support\Str::limit(strip_tags($item->deskripsi), 120) }}</p>
        <div class="competition-meta">
            <span class="meta-item">🏢 {{ $item->penyelenggara }}</span>
            <span class="meta-item">📅 {{ \App\Support\Format::tgl($item->tanggal_mulai) }} – {{ \App\Support\Format::tgl($item->tanggal_selesai) }}</span>
            <span class="meta-item">⏳ Deadline daftar: {{ \App\Support\Format::tgl($item->deadline_pendaftaran) }}</span>
        </div>
        <div class="competition-footer">
            <a class="btn btn-outline btn-sm" href="{{ route('lomba.show', $item) }}">Lihat Detail</a>
            @if ($item->diperbarui_at && $item->diperbarui_at->gt(now()->subDays(3)))
                <span class="badge badge-info">Diperbarui</span>
            @endif
        </div>
    </div>
</article>
