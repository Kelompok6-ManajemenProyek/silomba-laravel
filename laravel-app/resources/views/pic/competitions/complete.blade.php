@extends('layouts.app')

@section('title', 'Lengkapi Detail Lomba')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Lengkapi Detail Lomba</h1>
            <p class="page-description">Isi panduan lomba sebelum informasi diajukan untuk publikasi AKAMA.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('dashboard') }}" class="btn btn-outline">Kembali</a>
        </div>
    </section>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">{{ $competition->judul }}</h2>
                <p class="card-description">Status: <span class="badge badge-disetujui">Disetujui AKAMA</span></p>
            </div>
        </div>

        <form action="{{ route('pic.competitions.complete.store', $competition->id) }}" method="POST" data-validate>
            @csrf
            <div class="form-group">
                <label for="link_panduan">Link Panduan Lomba *</label>
                <input
                    type="url"
                    class="form-control"
                    id="link_panduan"
                    name="link_panduan"
                    value="{{ old('link_panduan', $competition->link_panduan) }}"
                    placeholder="https://contoh.com/panduan-lomba"
                    required
                >
                <small class="form-help">Masukkan tautan panduan atau petunjuk teknis yang dapat diakses mahasiswa.</small>
            </div>

            <div class="form-group">
                <label for="kontak_person">Kontak Person (opsional)</label>
                <input
                    type="text"
                    class="form-control"
                    id="kontak_person"
                    name="kontak_person"
                    maxlength="255"
                    value="{{ old('kontak_person', $competition->kontak_person) }}"
                    placeholder="Nama dan nomor kontak"
                >
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Kirim untuk Publikasi</button>
                <a href="{{ route('dashboard') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </section>
@endsection
