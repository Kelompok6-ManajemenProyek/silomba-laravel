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
                    <h2 class="card-title">Data Pendaftar</h2>
                    <p class="card-description">Pendaftaran berlangsung di Google Form Anda. Unggah ekspor spreadsheet-nya (CSV/Excel) untuk memproses data di sini.</p>
                </div>
            </div>

            <div class="stats-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))">
                <article class="stat-card">
                    <div class="stat-top"><span class="stat-label">Peserta Lolos</span><span class="stat-icon">👥</span></div>
                    <div class="stat-value">{{ \Illuminate\Support\Facades\DB::table('peserta')->where('lomba_id', $lomba->id)->count() }}</div>
                </article>
                <article class="stat-card">
                    <div class="stat-top"><span class="stat-label">Pengumuman Hasil</span><span class="stat-icon">📢</span></div>
                    <div class="stat-value" style="font-size:18px">
                        @if ($kondisiPengumuman === 'tersedia') Sudah terbit
                        @elseif ($kondisiPengumuman === 'menunggu') {{ \App\Support\Format::tgl($lomba->tanggal_pengumuman) }}
                        @elseif ($kondisiPengumuman === 'terlambat') <span class="text-danger">Terlambat</span>
                        @else Tidak dijadwalkan @endif
                    </div>
                    <div class="stat-note">
                        @if ($kondisiPengumuman === 'terlambat') Jadwal {{ \App\Support\Format::tgl($lomba->tanggal_pengumuman) }} sudah lewat — terbitkan post Hasil Seleksi.
                        @elseif ($kondisiPengumuman === 'menunggu') Terbitkan post Hasil Seleksi pada tanggal ini.
                        @elseif ($kondisiPengumuman === 'tersedia') Post Hasil Seleksi sudah tampil di halaman lomba.
                        @else Isi tanggal lewat “Ubah Halaman Lomba” bila ada seleksi. @endif
                    </div>
                </article>
            </div>

            <div class="grid-2" style="margin-top:20px;align-items:start">
                <form class="stack" method="POST" action="{{ route('pic.impor.unggah', $lomba) }}" enctype="multipart/form-data" data-validate>
                    @csrf
                    <h3 class="card-title" style="font-size:14px">Unggah File CSV / Excel</h3>
                    <div class="form-group">
                        <label class="form-label" for="tujuan">Untuk apa file ini?</label>
                        <select class="form-control" id="tujuan" name="tujuan" required>
                                                        <option value="hasil_seleksi">Peserta yang lolos (nama, NIM/email, keterangan)</option>
                            <option value="pemenang">File pemenang → buat post Pemenang</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <input type="file" class="form-control" name="berkas" accept=".csv,.txt,.xlsx" data-max-size="5" data-allowed-types="csv,txt,xlsx" required>
                        <small class="form-help">Baris pertama harus judul kolom. Maks. 5 MB / 5.000 baris. Di Google Sheets: File → Download → CSV atau Excel.</small>
                    </div>
                    <button class="btn btn-primary" type="submit">Lanjut: Pilih Kolom</button>
                    <div class="callout small">Untuk peserta lolos, NIM atau email disimpan untuk mencocokkan akun mahasiswa. Unggahan baru mengganti daftar lama. Lomba tanpa seleksi: unggah semua pendaftar.</div>
                </form>

                
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Linimasa Post</h2>
                    <p class="card-description">Tiap post tampil langsung di halaman lomba. Informasi lama tidak hilang; tambahkan post baru untuk tiap perkembangan.</p>
                </div>
            </div>
            <div class="row-actions" style="margin-bottom:18px">
                @foreach (\App\Models\LombaPost::JENIS as $kunci => $label)
                    <a class="btn btn-sm {{ $kunci === 'pengumuman' ? 'btn-primary' : 'btn-outline' }}" href="{{ route('pic.post.create', ['lomba' => $lomba, 'jenis' => $kunci]) }}">+ {{ $label }}</a>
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
                <div class="empty-state"><div class="empty-icon">📰</div><p>Belum ada post. Mulai dengan pengumuman pertama Anda.</p></div>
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
@if (in_array($lomba->status, ['dipublikasikan', 'selesai']))
<div class="card" style="margin-top:16px"><h3 class="card-title">Unggah Sertifikat (PDF atau ZIP)</h3>
    <p class="small text-muted">Nama tiap file = NIM atau email peserta, mis. 12345.pdf. Maks. 10 MB per file yang dipilih.</p>
    <form method="POST" action="{{ route('pic.sertifikat', $lomba) }}" enctype="multipart/form-data">@csrf
        <label class="form-label" for="jenis_sertifikat">Jenis sertifikat</label>
        <select class="form-control" id="jenis_sertifikat" name="jenis_sertifikat" style="margin-bottom:10px"><option value="peserta">Peserta</option><option value="pemenang">Pemenang</option></select>
        <input type="file" name="berkas[]" accept=".pdf,.zip" multiple required> <button class="btn btn-primary btn-sm">Unggah</button></form>
</div>
@endif
@endsection
