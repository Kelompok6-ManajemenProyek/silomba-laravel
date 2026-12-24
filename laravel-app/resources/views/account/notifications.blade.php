@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Notifikasi</h1>
            <p class="page-description">Kabar terbaru tentang akun, pengajuan, dan lomba Anda.</p>
        </div>
        <div class="page-actions">
            <form method="POST" action="{{ route('notifications.read_all') }}">@csrf
                <button class="btn btn-outline" type="submit">Tandai Semua Dibaca</button>
            </form>
        </div>
    </section>

    <section class="card">
        @forelse ($notifikasi as $n)
            <article class="notification-item" style="{{ $n->dibaca_at ? 'opacity:.7' : '' }}">
                <div>
                    <h3>{{ $n->judul }} @unless ($n->dibaca_at)<span class="badge badge-menunggu">Baru</span>@endunless</h3>
                    <p>{{ $n->pesan }}</p>
                    <small>{{ \App\Support\Format::tgl($n->created_at, true) }}</small>
                </div>
                <div class="row-actions">
                    @if ($n->tautan)
                        <form method="POST" action="{{ route('notifications.read', $n) }}">@csrf
                            <input type="hidden" name="buka" value="1">
                            <button class="btn btn-sm btn-primary" type="submit">Buka</button>
                        </form>
                    @endif
                    @unless ($n->dibaca_at)
                        <form method="POST" action="{{ route('notifications.read', $n) }}">@csrf
                            <button class="btn btn-sm btn-outline" type="submit">Tandai Dibaca</button>
                        </form>
                    @endunless
                </div>
            </article>
        @empty
            <p class="empty-state">Belum ada notifikasi.</p>
        @endforelse
    </section>
    {{ $notifikasi->links() }}
@endsection
