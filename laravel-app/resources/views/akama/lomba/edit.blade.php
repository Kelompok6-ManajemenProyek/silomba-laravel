@extends('layouts.app')

@section('title', 'Ubah Lomba')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Ubah Halaman Lomba</h1>
            <p class="page-description">{{ $lomba->judul }} · <span class="badge {{ $lomba->badgeClass() }}">{{ $lomba->statusLabel() }}</span></p>
        </div>
        <div class="page-actions"><a href="{{ route('akama.lomba.show', $lomba) }}" class="btn btn-outline">Kembali</a></div>
    </section>

    <div class="callout callout-warning" style="margin-bottom:18px">
        Setiap perubahan dicatat di riwayat (nilai sebelum &amp; sesudah). Bila lomba sudah tayang, halaman diberi tanda “diperbarui” dan PIC diberi tahu. Isi post milik PIC tidak dapat diubah dari sini.
    </div>

    <section class="card">
        <form action="{{ route('akama.lomba.update', $lomba) }}" method="POST" enctype="multipart/form-data" data-validate>
            @csrf @method('PUT')
            @include('partials.lomba-form', ['lomba' => $lomba, 'tingkatList' => $tingkatList, 'butuhLink' => true])
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="{{ route('akama.lomba.show', $lomba) }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </section>
@endsection
