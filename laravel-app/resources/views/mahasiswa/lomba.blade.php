@extends('layouts.app')
@section('content')
@foreach (['Lomba yang Diikuti' => $diikuti, 'Lomba Disimpan' => $disimpan] as $judul => $daftar)
<div class="card" style="margin-bottom:16px"><h2 class="card-title">{{ $judul }}</h2>
    @forelse ($daftar as $l)
        <p><a href="{{ route('lomba.show', $l) }}">{{ $l->judul }}</a> <span class="text-muted small">{{ $l->penyelenggara }}</span></p>
    @empty
        <p class="text-muted small">Belum ada.</p>
    @endforelse
</div>
@endforeach
<a class="btn btn-primary" href="{{ route('beranda') }}">Cari Lomba</a>
@endsection
