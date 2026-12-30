@extends('layouts.app')

@section('title', 'Unggah '.\App\Models\LombaPost::JENIS[$jenis])

@section('content')
<section class="page-header">
    <div><h1 class="page-title">Unggah {{ \App\Models\LombaPost::JENIS[$jenis] }}</h1><p class="page-description">{{ $lomba->judul }}</p></div>
    <div class="page-actions"><a class="btn btn-outline" href="{{ route('pic.lomba.show', $lomba) }}">Kembali</a></div>
</section>

<section class="card">
@if ($jenis === 'sertifikat')
    @php
        $terkunci = array_filter(['peserta', 'pemenang'], fn ($j) => \App\Http\Controllers\MahasiswaController::sudahAda($lomba, $j));
        $sisa = 2 - count($terkunci);
    @endphp
    @foreach ($terkunci as $j)
        <form method="POST" action="{{ route('pic.sertifikat.hapus', [$lomba, $j]) }}" onsubmit="return confirm('Hapus semua sertifikat {{ $j }} lomba ini?')" style="margin-bottom:12px">
            @csrf @method('DELETE')
            ✔ Sertifikat {{ $j }} sudah diunggah.
            <button type="submit" class="btn btn-sm btn-outline">Hapus dan unggah ulang</button>
        </form>
    @endforeach
    @if ($sisa)
        <p class="small text-muted">Nama file harus NIM atau email, mis. 12345.pdf. Bisa PDF (boleh beberapa) atau ZIP, maks. 10 MB per file.</p>
        <form class="stack" method="POST" action="{{ route('pic.sertifikat', $lomba) }}" enctype="multipart/form-data">
            @csrf
            @for ($i = 0; $i < $sisa; $i++)
                <fieldset id="kotak-{{ $i }}" style="border:1px solid #cbd5e1;border-radius:12px;padding:16px" @if ($i) hidden disabled @endif>
                    <label class="form-label">Jenis sertifikat</label>
                    <select class="form-control" name="jenis[{{ $i }}]" required onchange="const f = this.parentElement.querySelector('input[type=file]'); f.disabled = ! this.value; if (! this.value) f.value = '';">
                        <option value="">Pilih jenis</option>
                        @foreach (array_diff(['peserta', 'pemenang'], $terkunci) as $j)
                            <option value="{{ $j }}">{{ ucfirst($j) }}</option>
                        @endforeach
                    </select>
                    <label class="form-label" style="margin-top:10px">File PDF atau ZIP</label>
                    <input type="file" class="form-control" name="berkas[{{ $i }}][]" accept=".pdf,.zip" multiple required disabled>
                    @if ($i)<button type="button" class="btn btn-sm btn-outline" id="hapus" style="margin-top:10px">Hapus kotak ini</button>@endif
                </fieldset>
            @endfor
            @if ($sisa === 2)<button type="button" class="btn btn-outline" id="tambah">+ Tambah jenis sertifikat</button>@endif
            <button type="submit" class="btn btn-primary">Simpan Sertifikat</button>
        </form>
        @if ($sisa === 2)
            <script>
                const kedua = document.getElementById('kotak-1'), tambah = document.getElementById('tambah');
                const atur = (tampil) => { kedua.hidden = kedua.disabled = !tampil; tambah.style.display = tampil ? 'none' : ''; };
                tambah.addEventListener('click', () => atur(true));
                document.getElementById('hapus').addEventListener('click', () => atur(false));
            </script>
        @endif
    @endif
@else
    <p class="small text-muted">Baris pertama berisi judul kolom, contoh: {{ $jenis === 'pemenang' ? 'Nama, Keterangan, Peringkat' : 'Nama, NIM, Email, Keterangan' }}.</p>
    <form class="stack" method="POST" action="{{ route('pic.impor.unggah', $lomba) }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="tujuan" value="{{ $jenis }}">
        <input type="file" class="form-control" name="berkas" accept=".csv,.txt,.xlsx" required>
        <button type="submit" class="btn btn-primary">Unggah CSV / Excel</button>
    </form>
    @if ($jenis === 'pemenang')
        <p style="margin-top:14px"><a href="{{ route('pic.post.create', ['lomba' => $lomba, 'jenis' => 'pemenang', 'manual' => 1]) }}">Atau ketik nama pemenang manual</a></p>
    @endif
@endif
</section>

@push('scripts')
    <script>
        ['change', 'click'].forEach((kejadian) => document.addEventListener(kejadian, () => {
            const semua = [...document.querySelectorAll('select[name^="jenis["]')];
            const aktif = semua.filter((s) => ! s.closest('fieldset').disabled);
            semua.forEach((a) => [...a.options].forEach((o) => {
                o.disabled = o.value !== '' && aktif.some((b) => b !== a && b.value === o.value);
            }));
        }));
    </script>
@endpush
@endsection