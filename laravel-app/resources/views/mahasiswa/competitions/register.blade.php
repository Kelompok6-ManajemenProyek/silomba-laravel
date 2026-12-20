@extends('layouts.app')

@section('title', 'Daftar Lomba')

@section('content')
    <section class="page-header">
        <div><h1 class="page-title">Daftar Lomba</h1><p class="page-description">Pastikan informasi lomba benar sebelum mendaftar.</p></div>
    </section>

    <section class="card">
        @if (! $competition)
            <p>Lomba tidak ditemukan, belum dipublikasikan, atau sudah melewati deadline.</p>
            <a class="btn btn-primary" href="{{ route('mahasiswa.competitions.index') }}">Kembali ke Informasi Lomba</a>
        @elseif ($alreadyRegistered)
            <p>Anda sudah terdaftar pada lomba ini.</p>
            <a class="btn btn-primary" href="{{ route('mahasiswa.registrations.index') }}">Lihat Riwayat Pendaftaran</a>
        @else
            <h2>{{ $competition->judul }}</h2>
            <p><strong>Penyelenggara:</strong> {{ $competition->penyelenggara }}</p>
            <p><strong>Kategori:</strong> {{ $competition->kategori ?: '-' }}</p>
            <p><strong>Deadline:</strong> {{ $competition->deadline_pendaftaran }}</p>
            <p>{!! nl2br(e($competition->deskripsi)) !!}</p>
            @php($guideScheme = parse_url($competition->link_panduan ?? '', PHP_URL_SCHEME))
            @if ($competition->link_panduan && in_array($guideScheme, ['http', 'https'], true))
                <p><strong>Panduan Lomba:</strong> <a href="{{ $competition->link_panduan }}" target="_blank" rel="noopener noreferrer">Baca Panduan Lomba</a></p>
            @endif
            <hr>
            <form method="POST" action="{{ route('mahasiswa.competitions.register.store', $competition->id) }}">
                @csrf
                <label class="checkbox-label">
                    <input type="checkbox" name="persetujuan" value="1" required @checked(old('persetujuan'))>
                    Saya telah membaca informasi dan panduan lomba, serta menyetujui untuk mendaftar pada lomba ini.
                </label>
                @error('persetujuan')<p class="field-error">{{ $message }}</p>@enderror
                <div class="page-actions">
                    <button class="btn btn-primary" type="submit">Konfirmasi Pendaftaran</button>
                    <a class="btn btn-outline" href="{{ route('mahasiswa.competitions.show', $competition->id) }}">Batal</a>
                </div>
            </form>
        @endif
    </section>
@endsection
