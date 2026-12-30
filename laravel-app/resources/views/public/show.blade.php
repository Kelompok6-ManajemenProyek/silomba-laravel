@extends('layouts.public')

@section('title', $lomba->judul)
@section('description', \Illuminate\Support\Str::limit(strip_tags($lomba->deskripsi), 150))

@section('content')
    @php($fase = $lomba->fase())
    <p style="margin-bottom:14px"><a href="{{ route('beranda') }}">← Semua lomba</a></p>

    @if ($pratinjau)
        <div class="callout callout-warning" style="margin-bottom:18px">
            <strong>Pratinjau.</strong> Lomba ini belum tampil untuk publik
            ({{ $lomba->disembunyikan ? 'disembunyikan AKAMA' : 'status: '.$lomba->statusLabel() }}). Hanya Anda sebagai pengelola yang dapat melihat halaman ini.
        </div>
    @endif

    <div class="detail-layout">
        <div class="stack">
            <section class="card">
                <div class="row-actions" style="margin-bottom:12px">
                    <span class="badge badge-{{ ['dibuka' => 'dibuka', 'berlangsung' => 'berlangsung', 'selesai' => 'arsip'][$fase] }}">{{ $lomba->faseLabel() }}</span>
                    @if ($lomba->kategori)<span class="badge badge-secondary">{{ $lomba->kategori }}</span>@endif
                    @if ($lomba->tingkat)<span class="badge badge-secondary">{{ $lomba->tingkat }}</span>@endif
                    @if ($lomba->diperbarui_at)
                        <span class="badge badge-info">Diperbarui {{ \App\Support\Format::tgl($lomba->diperbarui_at) }}</span>
                    @endif
                </div>
                <h1 class="page-title" style="margin-bottom:6px">{{ $lomba->judul }}</h1>
                <p class="text-muted">Diselenggarakan oleh <strong>{{ $lomba->penyelenggara }}</strong></p>

                <dl class="dl-grid" style="margin-top:20px">
                    <div><dt>Tanggal lomba</dt><dd>{{ \App\Support\Format::tgl($lomba->tanggal_mulai) }} – {{ \App\Support\Format::tgl($lomba->tanggal_selesai) }}</dd></div>
                    <div><dt>Deadline pendaftaran</dt><dd>{{ \App\Support\Format::tgl($lomba->deadline_pendaftaran) }}</dd></div>
                    <div><dt>Lokasi / pelaksanaan</dt><dd>{{ $lomba->lokasi ?: '-' }}</dd></div>
                    <div><dt>Kontak person</dt><dd>{{ $lomba->kontak_person ?: '-' }}</dd></div>
                </dl>
            </section>

            <section class="card">
                <h2 class="card-title" style="margin-bottom:10px">Informasi Lomba</h2>
                <div class="post-body pre-wrap">{{ $lomba->deskripsi }}</div>
            </section>

            @if ($lomba->persyaratan)
                <section class="card">
                    <h2 class="card-title" style="margin-bottom:10px">Persyaratan</h2>
                    <div class="post-body pre-wrap">{{ $lomba->persyaratan }}</div>
                </section>
            @endif

            @if ($lomba->lampiran->count() || \App\Support\Format::aman($lomba->link_panduan))
                <section class="card">
                    <h2 class="card-title" style="margin-bottom:10px">Berkas &amp; Panduan</h2>
                    <div class="file-list">
                        @if (\App\Support\Format::aman($lomba->link_panduan))
                            <div class="file-item">
                                <a href="{{ $lomba->link_panduan }}" target="_blank" rel="noopener noreferrer nofollow">📘 Buka panduan lomba</a>
                                <span class="text-muted small">Tautan eksternal</span>
                            </div>
                        @endif
                        @foreach ($lomba->lampiran as $lampiran)
                            <div class="file-item">
                                <a href="{{ route('berkas.lampiran', $lampiran) }}" target="_blank" rel="noopener">📄 {{ $lampiran->nama_asli }}</a>
                                <span class="text-muted small">PDF · {{ \App\Support\Berkas::ukuranTeks($lampiran->ukuran) }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <section>
                <h2 class="section-title">Kabar Terbaru</h2>
                <p class="section-subtitle">Pengumuman, hasil seleksi, pemenang, dan sertifikat dari penyelenggara. Informasi lama tetap tersimpan di sini.</p>

                @if ($kondisiPengumuman === 'menunggu')
                    <div class="callout" style="margin-bottom:16px">📢 Hasil seleksi dijadwalkan diumumkan pada <strong>{{ \App\Support\Format::tgl($lomba->tanggal_pengumuman) }}</strong>. Kembali ke halaman ini pada tanggal tersebut.</div>
                @elseif ($kondisiPengumuman === 'terlambat')
                    <div class="callout callout-warning" style="margin-bottom:16px">⏳ Jadwal pengumuman ({{ \App\Support\Format::tgl($lomba->tanggal_pengumuman) }}) sudah lewat dan penyelenggara belum menerbitkan hasil seleksi. Hubungi kontak person lomba untuk kepastian.</div>
                @elseif ($kondisiPengumuman === 'tersedia' && $postHasil)
                    <div class="callout callout-success" style="margin-bottom:16px">✅ Hasil seleksi sudah terbit — <a href="#post-{{ $postHasil->id }}">lihat daftar nama</a>.</div>
                @endif

                @if ($posts->count())
                    <div class="timeline">
                        @foreach ($posts as $post)
                            @include('partials.post-publik', ['post' => $post])
                        @endforeach
                    </div>
                @else
                    <div class="card empty-state">
                        <div class="empty-icon">📰</div>
                        <h3>Belum ada kabar</h3>
                        <p>Pengumuman dari penyelenggara akan muncul di sini.</p>
                    </div>
                @endif
            </section>
        </div>

        <aside class="detail-side">
            @if ($lomba->poster)
                <div class="poster-box"><img src="{{ route('berkas.poster', $lomba) }}" alt="Poster {{ $lomba->judul }}"></div>
            @endif

            @if (auth()->user()?->role === 'mahasiswa')
                <form method="POST" action="{{ route('mahasiswa.simpan', $lomba) }}">@csrf
                    <button class="btn btn-outline">{{ \Illuminate\Support\Facades\DB::table('lomba_simpan')->where(['lomba_id' => $lomba->id, 'user_id' => auth()->id()])->exists() ? '★ Tersimpan (batalkan)' : '☆ Simpan Lomba' }}</button>
                </form>
            @endif
                @if (\Illuminate\Support\Facades\DB::table('sertifikat')->where('lomba_id', $lomba->id)->exists())
                    <div class="cta-box"><p class="small">Sertifikat sudah tersedia.</p>
                        @if (! auth()->check() || auth()->user()->role === 'mahasiswa')
                            <a class="btn btn-primary" href="{{ route('mahasiswa.sertifikat') }}">{{ auth()->check() ? 'Sertifikat Saya' : 'Login untuk mengunduh' }}</a>
                        @endif
                    </div>
                @endif

            <div class="cta-box">
                <h3 class="card-title" style="margin-bottom:8px">Pendaftaran</h3>
                @if ($lomba->pendaftaranDibuka() && \App\Support\Format::aman($lomba->link_pendaftaran))
                    <p class="small text-muted" style="margin-bottom:12px">
                        Pendaftaran dilakukan di luar SILOMBA, melalui formulir resmi penyelenggara. Ditutup {{ \App\Support\Format::tgl($lomba->deadline_pendaftaran) }}.
                    </p>
                    <a class="btn btn-primary" href="{{ $lomba->link_pendaftaran }}" target="_blank" rel="noopener noreferrer nofollow">Daftar Sekarang ↗</a>
                @elseif ($lomba->status === 'selesai')
                    <p class="small text-muted">Lomba ini sudah selesai.</p>
                @else
                    <p class="small text-muted"><strong>Pendaftaran ditutup</strong> sejak {{ \App\Support\Format::tgl($lomba->deadline_pendaftaran) }}.</p>
                @endif
            </div>

            <div class="card">
                <h3 class="card-title" style="margin-bottom:8px">Diterbitkan oleh</h3>
                <p class="small">{{ $lomba->pic?->organisasi ?: $lomba->penyelenggara }}</p>
                @if ($lomba->dipublikasikan_at)
                    <p class="hint">Tayang sejak {{ \App\Support\Format::tgl($lomba->dipublikasikan_at) }}</p>
                @endif
            </div>
        </aside>
    </div>
@endsection
