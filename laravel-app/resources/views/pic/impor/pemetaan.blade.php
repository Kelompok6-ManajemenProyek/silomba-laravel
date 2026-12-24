@extends('layouts.app')

@section('title', 'Pilih Kolom')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Pilih Kolom dari File</h1>
            <p class="page-description">{{ $lomba->judul }} · {{ $sesi['nama_asli'] }} · {{ number_format($totalBaris) }} baris data</p>
        </div>
    </section>

    <div class="callout" style="margin-bottom:18px">
        @if ($sesi['tujuan'] === 'hasil_seleksi')
            Pilih kolom <strong>nama</strong> (dan keterangan bila ada). Pilih juga kolom <strong>NIM</strong> atau <strong>Email</strong>. Daftar ini menjadi data peserta dan langsung tampil di halaman lomba (NIM dan email tidak ditampilkan).
        @else
            Pilih kolom <strong>nama</strong>, <strong>peringkat/juara</strong>, dan keterangan bila ada. Hasilnya menjadi draf post <strong>Pemenang</strong>.
        @endif
        
    </div>

    @if (count($sheets) > 1)
        <section class="card">
            <form method="GET" action="{{ route('pic.impor.pemetaan', $token) }}" class="filter-form">
                <label class="form-label" for="sheet" style="margin:0">Sheet:</label>
                <select class="form-control" id="sheet" name="sheet" onchange="this.form.submit()" style="max-width:320px">
                    @foreach ($sheets as $i => $nama)
                        <option value="{{ $i }}" @selected($sheet === $i)>{{ $nama }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn btn-outline" type="submit">Ganti</button></noscript>
            </form>
        </section>
    @endif

    <section class="card">
        <h2 class="card-title" style="margin-bottom:12px">Pratinjau 5 baris pertama</h2>
        <div class="table-wrapper">
            <table>
                <thead><tr>@foreach ($kolom as $i => $nama)<th>{{ $nama }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($contoh as $row)
                        <tr>@foreach ($kolom as $i => $nama)<td>{{ \Illuminate\Support\Str::limit($row[$i] ?? '', 40) }}</td>@endforeach</tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <form method="POST" action="{{ route('pic.impor.proses', $token) }}" data-validate>
            @csrf
            <input type="hidden" name="sheet" value="{{ $sheet }}">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="kolom_nama">Kolom Nama <span class="required">*</span></label>
                    <select class="form-control" id="kolom_nama" name="kolom_nama" required>
                        <option value="">— pilih —</option>
                        @foreach ($kolom as $i => $nama)
                            <option value="{{ $i }}" @selected(old('kolom_nama', $tebakNama) === $i)>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($sesi['tujuan'] === 'hasil_seleksi')
                    @foreach (['kolom_nim' => ['Kolom NIM', 'nim'], 'kolom_email' => ['Kolom Email', 'mail']] as $f => [$label, $cari])
                        <div class="form-group"><label class="form-label" for="{{ $f }}">{{ $label }}</label>
                            <select class="form-control" id="{{ $f }}" name="{{ $f }}"><option value="">— tidak ada —</option>
                                @foreach ($kolom as $i => $nama)<option value="{{ $i }}" @selected(str_contains(mb_strtolower($nama), $cari))>{{ $nama }}</option>@endforeach
                            </select></div>
                    @endforeach
                @endif
                @if (true)
                    <div class="form-group">
                        <label class="form-label" for="kolom_prodi">Kolom Keterangan <span class="text-muted">(opsional)</span></label>
                        <select class="form-control" id="kolom_prodi" name="kolom_prodi">
                            <option value="">— tidak dipakai —</option>
                            @foreach ($kolom as $i => $nama)
                                <option value="{{ $i }}" @selected(old('kolom_prodi', $tebakProdi) === $i)>{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($sesi['tujuan'] === 'pemenang')
                    <div class="form-group">
                        <label class="form-label" for="kolom_peringkat">Kolom Peringkat / Juara <span class="text-muted">(opsional)</span></label>
                        <select class="form-control" id="kolom_peringkat" name="kolom_peringkat">
                            <option value="">— tidak dipakai —</option>
                            @foreach ($kolom as $i => $nama)
                                <option value="{{ $i }}" @selected(old('kolom_peringkat', $tebakPeringkat) === $i)>{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit" name="aksi" value="buat_post">{{ $sesi['tujuan'] === 'hasil_seleksi' ? 'Simpan Peserta Lolos' : 'Buat Draf Post' }}</button>
                <button class="btn btn-outline" type="submit" form="batal-impor">Batal</button>
            </div>
        </form>
        <form id="batal-impor" method="POST" action="{{ route('pic.impor.batal', $token) }}">@csrf</form>
    </section>
@endsection
