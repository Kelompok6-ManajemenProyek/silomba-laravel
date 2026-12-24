@extends('layouts.app')
@section('content')
<div class="card"><h2 class="card-title">Sertifikat Saya</h2>
    @forelse ($daftar as $s)
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; padding:16px 20px; margin-top:12px; border:1px solid rgba(128,128,128,.25); border-radius:12px;">
            <div>
                <div>{{ $s->judul }}</div>
                <strong>Sertifikat {{ ucfirst($s->jenis) }}</strong>
            </div>
            <a class="btn btn-primary btn-sm" href="{{ route('mahasiswa.unduh', $s->id) }}">Unduh</a>
        </div>
    @empty
        <p class="text-muted small">Belum ada sertifikat yang tersedia.</p>
    @endforelse
</div>
@endsection