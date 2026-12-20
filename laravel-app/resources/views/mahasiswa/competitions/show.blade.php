@extends('layouts.app')

@section('title', 'Detail Lomba')

@section('content')
    <section class="page-header">
        <div><h1 class="page-title">{{ $competition->judul }}</h1><p class="page-description">Informasi lengkap mengenai lomba.</p></div>
        <a href="{{ route('mahasiswa.competitions.index') }}" class="btn btn-outline">Kembali</a>
    </section>

    <section class="card">
        @if ($competition->poster)
            <p><img src="{{ route('posters.show', basename($competition->poster)) }}" alt="Poster {{ $competition->judul }}" style="max-width:100%;max-height:350px;object-fit:contain"></p>
        @endif
        <div class="table-wrapper">
            <table><tbody>
                @foreach ([
                    'Penyelenggara' => 'penyelenggara',
                    'Kategori' => 'kategori',
                    'Tingkat' => 'tingkat',
                    'Lokasi' => 'lokasi',
                    'Tanggal Mulai' => 'tanggal_mulai',
                    'Tanggal Selesai' => 'tanggal_selesai',
                    'Deadline Pendaftaran' => 'deadline_pendaftaran',
                    'Kontak Person' => 'kontak_person',
                ] as $label => $field)
                    <tr><th>{{ $label }}</th><td>{{ $competition->{$field} ?: '-' }}</td></tr>
                @endforeach
                <tr><th>Deskripsi</th><td>{!! nl2br(e($competition->deskripsi)) !!}</td></tr>
                @php($guideScheme = parse_url($competition->link_panduan ?? '', PHP_URL_SCHEME))
                <tr><th>Panduan</th><td>
                    @if ($competition->link_panduan && in_array($guideScheme, ['http', 'https'], true))
                        <a href="{{ $competition->link_panduan }}" target="_blank" rel="noopener noreferrer">Baca Panduan Lomba</a>
                    @else
                        -
                    @endif
                </td></tr>
            </tbody></table>
        </div>
        <div class="page-actions">
            @if ($competition->sudah_daftar)
                <span class="badge badge-success">Anda Sudah Terdaftar</span>
            @elseif ($registrationOpen)
                <a href="{{ route('mahasiswa.competitions.register', $competition->id) }}" class="btn btn-primary">Daftar Sekarang</a>
            @else
                <span class="badge">Pendaftaran Ditutup</span>
            @endif
        </div>
    </section>
@endsection
