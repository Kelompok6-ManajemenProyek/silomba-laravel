{{-- Variabel: $lomba (boleh null), $tingkatList, $butuhLink (bool) --}}
@php($ada = isset($lomba) && $lomba)
@if ($ada)
    <input type="hidden" name="versi" value="{{ old('versi', $lomba->updated_at->format('Y-m-d H:i:s')) }}">
@endif

<div class="form-grid">
    <div class="form-group" style="grid-column:1/-1">
        <label class="form-label" for="judul">Nama Lomba <span class="required">*</span></label>
        <input class="form-control" id="judul" name="judul" maxlength="200" value="{{ old('judul', $lomba->judul ?? '') }}" required>
    </div>

    <div class="form-group">
        <label class="form-label" for="penyelenggara">Penyelenggara <span class="required">*</span></label>
        <input class="form-control" id="penyelenggara" name="penyelenggara" maxlength="200" value="{{ old('penyelenggara', $lomba->penyelenggara ?? '') }}" required>
    </div>

    <div class="form-group">
        <label class="form-label" for="kategori">Kategori</label>
        <input class="form-control" id="kategori" name="kategori" maxlength="100" value="{{ old('kategori', $lomba->kategori ?? '') }}" placeholder="Akademik, olahraga, seni, dan sebagainya">
    </div>

    <div class="form-group">
        <label class="form-label" for="tingkat">Tingkat Lomba</label>
        <select class="form-control" id="tingkat" name="tingkat">
            <option value="">Pilih tingkat</option>
            @foreach ($tingkatList as $level)
                <option value="{{ $level }}" @selected(old('tingkat', $lomba->tingkat ?? '') === $level)>{{ $level }}</option>
            @endforeach
        </select>
    </div>

    <div class="form-group">
        <label class="form-label" for="lokasi">Lokasi atau Tautan Pelaksanaan</label>
        <input class="form-control" id="lokasi" name="lokasi" maxlength="255" value="{{ old('lokasi', $lomba->lokasi ?? '') }}">
    </div>

    <div class="form-group" style="grid-column:1/-1">
        <label class="form-label" for="deskripsi">Informasi / Deskripsi Lomba <span class="required">*</span></label>
        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="6" maxlength="10000" required>{{ old('deskripsi', $lomba->deskripsi ?? '') }}</textarea>
    </div>

    <div class="form-group" style="grid-column:1/-1">
        <label class="form-label" for="persyaratan">Persyaratan Lomba <span class="required">*</span></label>
        <textarea class="form-control" id="persyaratan" name="persyaratan" rows="6" maxlength="10000" required
                  placeholder="Siapa yang boleh ikut, berkas yang harus disiapkan, ketentuan karya, dan sebagainya.">{{ old('persyaratan', $lomba->persyaratan ?? '') }}</textarea>
    </div>

    <div class="form-group">
        <label class="form-label" for="tanggal_mulai">Tanggal Mulai <span class="required">*</span></label>
        <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai', optional($lomba->tanggal_mulai ?? null)->format('Y-m-d')) }}" required>
    </div>

    <div class="form-group">
        <label class="form-label" for="tanggal_selesai">Tanggal Selesai <span class="required">*</span></label>
        <input type="date" class="form-control" id="tanggal_selesai" name="tanggal_selesai" value="{{ old('tanggal_selesai', optional($lomba->tanggal_selesai ?? null)->format('Y-m-d')) }}" required>
    </div>

    <div class="form-group">
        <label class="form-label" for="deadline_pendaftaran">Deadline Pendaftaran <span class="required">*</span></label>
        <input type="date" class="form-control" id="deadline_pendaftaran" name="deadline_pendaftaran" value="{{ old('deadline_pendaftaran', optional($lomba->deadline_pendaftaran ?? null)->format('Y-m-d')) }}" required>
    </div>

    <div class="form-group">
        <label class="form-label" for="tanggal_pengumuman">Tanggal Pengumuman Hasil <span class="text-muted">(opsional)</span></label>
        <input type="date" class="form-control" id="tanggal_pengumuman" name="tanggal_pengumuman" value="{{ old('tanggal_pengumuman', optional($lomba->tanggal_pengumuman ?? null)->format('Y-m-d')) }}">
        <small class="form-help">Ditampilkan ke mahasiswa agar tahu kapan harus kembali membuka halaman lomba. Kosongkan bila tidak ada seleksi.</small>
    </div>

    @if ($butuhLink ?? false)
        <div class="form-group" style="grid-column:1/-1">
            <label class="form-label" for="link_pendaftaran">Link Pendaftaran (Google Form) <span class="required">*</span></label>
            <input type="url" class="form-control" id="link_pendaftaran" name="link_pendaftaran" maxlength="500" placeholder="https://forms.gle/..." value="{{ old('link_pendaftaran', $lomba->link_pendaftaran ?? '') }}" required>
            <small class="form-help">Pastikan formulir dapat diisi siapa saja yang memiliki tautan (tidak dibatasi akun tertentu).</small>
        </div>

        <div class="form-group">
            <label class="form-label" for="link_panduan">Link Panduan <span class="text-muted">(opsional)</span></label>
            <input type="url" class="form-control" id="link_panduan" name="link_panduan" maxlength="500" placeholder="https://..." value="{{ old('link_panduan', $lomba->link_panduan ?? '') }}">
        </div>

        <div class="form-group">
            <label class="form-label" for="kontak_person">Kontak Person Lomba <span class="required">*</span></label>
            <input class="form-control" id="kontak_person" name="kontak_person" maxlength="255" placeholder="Nama – 08xxxxxxxxxx" value="{{ old('kontak_person', $lomba->kontak_person ?? '') }}" required>
            <small class="form-help">Tampil di halaman publik.</small>
        </div>
    @endif

    <div class="form-group" style="grid-column:1/-1">
        <label class="form-label" for="poster">Poster</label>
        @if ($ada && $lomba->poster)
            <div class="file-item" style="margin-bottom:8px">
                <a href="{{ route('berkas.poster', $lomba) }}" target="_blank" rel="noopener">🖼️ Poster saat ini</a>
                <label class="check-row"><input type="checkbox" name="hapus_poster" value="1"> Hapus poster</label>
            </div>
        @endif
        <input type="file" class="form-control" id="poster" name="poster" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-max-size="3" data-allowed-types="jpg,jpeg,png,webp">
        <small class="form-help">JPG, PNG, atau WEBP; maksimal 3 MB. {{ $ada && $lomba->poster ? 'Pilih file baru untuk mengganti.' : '' }}</small>
    </div>

    <div class="form-group" style="grid-column:1/-1">
        <label class="form-label" for="lampiran">Lampiran PDF Tambahan</label>
        @if ($ada && $lomba->lampiran->count())
            <div class="file-list" style="margin-bottom:8px">
                @foreach ($lomba->lampiran as $lampiran)
                    <div class="file-item">
                        <a href="{{ route('berkas.lampiran', $lampiran) }}" target="_blank" rel="noopener">📄 {{ $lampiran->nama_asli }}</a>
                        <label class="check-row"><input type="checkbox" name="hapus_lampiran[]" value="{{ $lampiran->id }}"> Hapus</label>
                    </div>
                @endforeach
            </div>
        @endif
        <input type="file" class="form-control" id="lampiran" name="lampiran[]" accept=".pdf,application/pdf" multiple data-max-size="10" data-allowed-types="pdf">
        <small class="form-help">Buku panduan, surat edaran, dan sejenisnya. PDF, maksimal 10 MB per file, sampai 10 file.</small>
    </div>
</div>
