@extends('layouts.app')

@section('title', 'Ubah Lomba')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">
                @if ($lomba->status === 'ditolak') Perbaiki Pengajuan
                @elseif ($lomba->status === 'disetujui') Lengkapi Informasi Lomba
                @else Ubah Halaman Lomba @endif
            </h1>
            <p class="page-description">{{ $lomba->judul }} · <span class="badge {{ $lomba->badgeClass() }}">{{ $lomba->statusLabel() }}</span></p>
        </div>
        <div class="page-actions">
            <a href="{{ route('pic.lomba.show', $lomba) }}" class="btn btn-outline">Kembali</a>
        </div>
    </section>

    @if ($lomba->status === 'ditolak')
        <div class="callout callout-danger" style="margin-bottom:18px">
            <strong>Catatan AKAMA:</strong> {{ $lomba->catatan_verifikasi ?: '-' }}<br>
            Perbaiki data di bawah, lalu kirim ulang. Pengajuan yang sama akan diperiksa kembali.
        </div>
    @elseif ($lomba->status === 'disetujui')
        <div class="callout" style="margin-bottom:18px">
            Pengajuan Anda disetujui. Isi <strong>link pendaftaran</strong> dan <strong>kontak person</strong>, lalu kirim agar AKAMA dapat mempublikasikan lomba.
        </div>
    @elseif (in_array($lomba->status, ['dipublikasikan', 'selesai'], true))
        <div class="callout callout-warning" style="margin-bottom:18px">
            Lomba ini sudah tampil untuk publik. Perubahan langsung berlaku, halaman diberi tanda “diperbarui”, dan AKAMA diberi tahu.
        </div>
    @endif

    <section class="card">
        <form action="{{ route('pic.lomba.update', $lomba) }}" method="POST" enctype="multipart/form-data" data-validate>
            @csrf
            @method('PUT')
            @include('partials.lomba-form', ['lomba' => $lomba, 'tingkatList' => $tingkatList, 'butuhLink' => $butuhLink])

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    @if ($lomba->status === 'ditolak') Kirim Ulang Pengajuan
                    @elseif ($lomba->status === 'disetujui') Simpan &amp; Kirim untuk Publikasi
                    @else Simpan Perubahan @endif
                </button>
                <a href="{{ route('pic.lomba.show', $lomba) }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </section>
@endsection
