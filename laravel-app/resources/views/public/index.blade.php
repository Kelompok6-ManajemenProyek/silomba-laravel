@extends('layouts.public')

@section('title', 'Informasi Lomba')

@section('content')
    <section class="public-hero">
        <h1>Temukan Lomba, Baca Persyaratan, Lalu Daftar</h1>
        <p>
            Semua informasi lomba mahasiswa dalam satu tempat — tanpa perlu membuat akun.
            Buka halaman lomba, baca persyaratannya, lalu daftar lewat tautan resmi penyelenggara.
        </p>
        <form class="search-row" method="GET" action="{{ route('beranda') }}">
            <input type="hidden" name="fase" value="{{ $fase }}">
            <input class="form-control" type="search" name="cari" maxlength="100" value="{{ $cari }}" placeholder="Cari nama lomba atau penyelenggara...">
            <select class="form-control" name="kategori" style="flex:0 1 200px">
                <option value="">Semua kategori</option>
                @foreach ($kategoriList as $item)
                    <option value="{{ $item }}" @selected($kategori === $item)>{{ $item }}</option>
                @endforeach
            </select>
            <button class="btn btn-secondary" type="submit">Cari</button>
        </form>
    </section>

    @php($q = array_filter(['cari' => $cari, 'kategori' => $kategori]))
    <nav class="tabs" aria-label="Filter tahap lomba">
        @foreach (['dibuka' => 'Pendaftaran Dibuka', 'berlangsung' => 'Berlangsung', 'selesai' => 'Selesai', 'semua' => 'Semua'] as $kunci => $label)
            <a class="tab {{ $fase === $kunci ? 'active' : '' }}" href="{{ route('beranda', $q + ['fase' => $kunci]) }}">
                {{ $label }} <span class="count">{{ $hitung[$kunci] }}</span>
            </a>
        @endforeach
    </nav>

    @if ($lomba->count())
        <section class="public-grid">
            @foreach ($lomba as $item)
                @include('partials.kartu-lomba', ['item' => $item])
            @endforeach
        </section>
        {{ $lomba->links() }}
    @else
        <div class="card empty-state">
            <div class="empty-icon">🔎</div>
            <h3>Belum ada lomba pada tampilan ini</h3>
            <p>
                @if ($cari !== '' || $kategori !== '')
                    Tidak ada lomba yang cocok dengan pencarian Anda. Coba kata kunci lain atau pilih tab “Semua”.
                @else
                    Coba tab lain, atau kembali lagi nanti saat ada lomba baru dipublikasikan.
                @endif
            </p>
        </div>
    @endif
@endsection
