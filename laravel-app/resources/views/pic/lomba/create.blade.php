@extends('layouts.app')

@section('title', 'Ajukan Lomba')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Ajukan Lomba</h1>
            <p class="page-description">
                Isi informasi lomba untuk diverifikasi AKAMA. Setelah disetujui, Anda akan diminta melengkapi
                <strong>link pendaftaran (Google Form)</strong> dan kontak person.
            </p>
        </div>
    </section>

    <section class="card">
        <form action="{{ route('pic.lomba.store') }}" method="POST" enctype="multipart/form-data" data-validate>
            @csrf
            @include('partials.lomba-form', ['lomba' => null, 'tingkatList' => $tingkatList, 'butuhLink' => false])

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Kirim Pengajuan</button>
                <a href="{{ route('pic.lomba.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </section>
@endsection
