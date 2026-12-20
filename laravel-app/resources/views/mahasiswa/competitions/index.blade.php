@extends('layouts.app')

@section('title', 'Informasi Lomba')

@section('content')
    <section class="page-header">
        <div><h1 class="page-title">Informasi Lomba</h1><p class="page-description">Jelajahi lomba yang tersedia dan daftarkan diri Anda.</p></div>
    </section>

    <section class="card">
        <form method="GET" action="{{ route('mahasiswa.competitions.index') }}" class="filter-form">
            <input class="form-control" type="search" name="cari" maxlength="100" placeholder="Cari nama lomba atau penyelenggara..." value="{{ $keyword }}">
            <select class="form-control" name="kategori">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $item)
                    <option value="{{ $item }}" @selected($category === $item)>{{ $item }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary" type="submit">Cari</button>
            <a class="btn btn-outline" href="{{ route('mahasiswa.competitions.index') }}">Reset</a>
        </form>
    </section>

    <section class="competition-grid" style="display:flex;flex-direction:column;gap:16px">
        @forelse ($competitions as $competition)
            <article class="card competition-card" style="display:flex;gap:16px;align-items:flex-start">
                @if ($competition->poster)
                    <a href="{{ route('mahasiswa.competitions.show', $competition->id) }}" style="flex:0 0 160px">
                        <img class="competition-poster" src="{{ route('posters.show', basename($competition->poster)) }}" alt="Poster {{ $competition->judul }}" style="width:160px;height:120px;object-fit:cover">
                    </a>
                @endif
                <div class="competition-content" style="flex:1">
                    <span class="badge badge-info">{{ $competition->kategori ?: 'Lomba' }}</span>
                    <h2>{{ $competition->judul }}</h2>
                    <p>{{ \Illuminate\Support\Str::limit($competition->deskripsi, 150) }}</p>
                    <p><strong>Penyelenggara:</strong> {{ $competition->penyelenggara }}</p>
                    <p><strong>Tingkat:</strong> {{ $competition->tingkat ?: '-' }}</p>
                    <p><strong>Deadline:</strong> {{ $competition->deadline_pendaftaran }}</p>
                    <div class="page-actions">
                        <a class="btn btn-outline" href="{{ route('mahasiswa.competitions.show', $competition->id) }}">Detail</a>
                        @if ($competition->sudah_daftar)
                            <span class="badge badge-success">Sudah Mendaftar</span>
                        @else
                            <a class="btn btn-primary" href="{{ route('mahasiswa.competitions.register', $competition->id) }}">Daftar</a>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="card empty-state">Tidak ada lomba yang cocok dengan pencarian Anda.</div>
        @endforelse
    </section>
    {{ $competitions->links() }}
@endsection
