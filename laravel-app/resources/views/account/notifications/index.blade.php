@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Notifikasi</h1>
            <p class="page-description">Informasi terbaru mengenai pengajuan dan pengelolaan lomba.</p>
        </div>
    </section>

    <section class="card">
        @forelse ($notifications as $notification)
            @php
                $notificationUrl = null;
                if (preg_match('#\Apic/lengkapi_lomba\.php\?id=(\d+)\z#', ltrim($notification->tautan ?? '', '/'), $matches)) {
                    $notificationUrl = route('pic.competitions.complete', $matches[1]);
                } elseif (preg_match('#\A/pic/competitions/(\d+)/complete\z#', $notification->tautan ?? '', $matches)) {
                    $notificationUrl = route('pic.competitions.complete', $matches[1]);
                } elseif ($notification->tautan) {
                    $notificationUrl = url(ltrim($notification->tautan, '/'));
                }
            @endphp
            <article class="notification-item">
                <div>
                    <h3>{{ $notification->judul }}</h3>
                    <p>{!! nl2br(e($notification->pesan)) !!}</p>
                    <small>{{ $notification->created_at }}</small>
                    @if ($notificationUrl)
                        <p><a href="{{ $notificationUrl }}">Lihat detail</a></p>
                    @endif
                </div>
                @if (! $notification->dibaca_at)
                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                        @csrf
                        <button class="btn btn-sm btn-outline" type="submit">Tandai Dibaca</button>
                    </form>
                @else
                    <span class="badge badge-success">Dibaca</span>
                @endif
            </article>
        @empty
            <p class="empty-state">Belum ada notifikasi.</p>
        @endforelse
    </section>
@endsection
