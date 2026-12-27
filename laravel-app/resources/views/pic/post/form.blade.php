@extends('layouts.app')

@section('title', $post ? 'Ubah Post' : 'Buat Post')

@section('content')
    @php
        $jenis = old('jenis', $post->jenis ?? $jenisAwal);
        $daftarAwal = old('daftar', $draft['daftar'] ?? ($post ? \App\Support\DaftarNama::keTeks($post->items) : ''));
        $judulAwal = old('judul', $post->judul ?? ($draft['judul'] ?? ''));
        $tautanAwal = old('tautan', '');
        $seleksi = $jenis === 'hasil_seleksi';
        $pdfSaja = in_array($jenis, ['hasil_seleksi', 'pemenang'], true);
    @endphp
    <section class="page-header">
        <div>
            <h1 class="page-title">{{ $post ? 'Ubah Post' : 'Buat Post Baru' }}</h1>
            <p class="page-description">{{ $lomba->judul }} — post langsung tampil di halaman lomba setelah disimpan.</p>
        </div>
        <div class="page-actions"><a class="btn btn-outline" href="{{ route('pic.lomba.show', $lomba) }}">Kembali</a></div>
    </section>

    @if ($post && $post->disembunyikan)
        <div class="callout callout-danger" style="margin-bottom:16px">
            Post ini disembunyikan AKAMA ({{ $post->alasan_disembunyikan }}). Setelah memperbaiki, kembali ke halaman lomba dan tekan <strong>Minta Tinjau Ulang</strong>.
        </div>
   


    @endif

    <section class="card">
        <form method="POST" enctype="multipart/form-data" data-validate
              action="{{ $post ? route('pic.post.update', $post) : route('pic.post.store', $lomba) }}">
            @csrf
            @if ($post) @method('PUT') @endif

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="jenis">Jenis Post <span class="required">*</span></label>
                    <select class="form-control" id="jenis" name="jenis" required>
                        @foreach ($jenisList as $kunci => $label)
                            <option value="{{ $kunci }}" @selected($jenis === $kunci)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="judul">Judul <span class="required">*</span></label>
                    <input class="form-control" id="judul" name="judul" maxlength="200" value="{{ $judulAwal }}" required>
                </div>
                <div class="form-group" style="grid-column:1/-1">
                    <label class="form-label" for="isi">Isi / Keterangan</label>
                    <textarea class="form-control" id="isi" name="isi" rows="5" maxlength="10000">{{ old('isi', $post->isi ?? '') }}</textarea>
                </div>

                <div class="form-group" style="grid-column:1/-1" id="blok-daftar">
                    <label class="form-label" for="daftar">Daftar Nama <span class="text-muted">(untuk Hasil Seleksi / Pemenang)</span></label>
                    <textarea class="form-control mono" id="daftar" name="daftar" rows="10" spellcheck="false" @readonly($seleksi) placeholder="Satu orang per baris:&#10;Nama | Keterangan | Peringkat&#10;Contoh: Siti Aminah | Sistem Informasi | Juara 1">{{ $daftarAwal }}</textarea>
                    <small class="form-help">
                        Format <code>Nama | Keterangan | Peringkat</code>. Keterangan dan peringkat boleh dikosongkan; yang wajib hanya nama.
                        <strong>Jangan cantumkan NIM, email, atau nomor telepon</strong>, karena daftar ini tampil publik.
                        @if (in_array($jenis, ['hasil_seleksi', 'pemenang'], true))
                            Atau <a href="{{ route('pic.post.create', ['lomba' => $lomba, 'jenis' => $jenis]) }}">unggah file CSV/Excel</a>.
                        @endif
                    </small>
                </div>

                <div class="form-group" style="grid-column:1/-1">
                    <label class="form-label" for="lampiran">Lampiran File <span class="text-muted">({{ $pdfSaja ? 'PDF' : 'PDF' }})</span></label>
                    @if ($post && $post->lampiran->where('tipe', 'file')->count())
                        <div class="file-list" style="margin-bottom:8px">
                            @foreach ($post->lampiran->where('tipe', 'file') as $lampiran)
                                <div class="file-item">
                                    <a href="{{ route('berkas.post', $lampiran) }}" target="_blank" rel="noopener">📄 {{ $lampiran->judul }}</a>
                                    <label class="check-row"><input type="checkbox" name="hapus_lampiran[]" value="{{ $lampiran->id }}"> Hapus</label>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <input type="file" class="form-control" id="lampiran" name="lampiran[]" accept="{{ $seleksi ? '.pdf' : '.pdf,.zip' }}" multiple data-max-size="10" data-allowed-types="{{ $seleksi ? 'pdf' : 'pdf,zip' }}">
                    <small class="form-help">Maksimal 20 file per unggahan, 10 MB per file.</small>
                </div>

                @include('pic.post.sertifikat-pemenang')
                <div class="form-group" style="grid-column:1/-1">
                    <label class="form-label" for="tautan">Tautan Tambahan <span class="text-muted">(opsional)</span></label>
                    @if ($post && $post->lampiran->where('tipe', 'link')->count())
                        <div class="file-list" style="margin-bottom:8px">
                            @foreach ($post->lampiran->where('tipe', 'link') as $lampiran)
                                <div class="file-item">
                                    <a href="{{ \App\Support\Format::aman($lampiran->url) }}" target="_blank" rel="noopener noreferrer">🔗 {{ $lampiran->judul }}</a>
                                    <label class="check-row"><input type="checkbox" name="hapus_lampiran[]" value="{{ $lampiran->id }}"> Hapus</label>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <textarea class="form-control mono" id="tautan" name="tautan" rows="3" spellcheck="false" placeholder="Satu tautan per baris:&#10;Folder Sertifikat | https://drive.google.com/...">{{ $tautanAwal }}</textarea>
                    <small class="form-help">Format <code>Judul | https://alamat</code> atau hanya alamatnya. Pastikan tautan (Drive, dan sebagainya) dapat dibuka siapa saja.</small>
                </div>

                                @include('pic.post.sertifikat-pemenang')
                <div id="blok-sertifikat" class="form-group" style="grid-column:1/-1;display:none">
                    <label class="form-label" for="jenis_sertifikat">Jenis sertifikat</label>
                    <select class="form-control" id="jenis_sertifikat" name="jenis_sertifikat" style="margin-bottom:10px"><option value="peserta">Peserta</option><option value="pemenang">Pemenang</option></select>
                    <p class="small">Unggah PDF atau ZIP dengan nama file NIM atau email (mis. 12345.pdf).</p>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">{{ $post ? 'Simpan Perubahan' : 'Terbitkan Post' }}</button>
                <a class="btn btn-outline" href="{{ route('pic.lomba.show', $lomba) }}">Batal</a>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const jenis = document.getElementById('jenis');
        const sertifikat = document.getElementById('blok-sertifikat');
        const daftar = document.getElementById('blok-daftar');
        function ubah() {
            sertifikat.style.display = jenis.value === 'sertifikat' ? '' : 'none';
            daftar.style.display = ['hasil_seleksi', 'pemenang'].includes(jenis.value) || document.getElementById('daftar').value.trim() !== '' ? '' : 'none';
        }
        jenis.addEventListener('change', ubah);
        ubah();
    });
</script>
@endpush