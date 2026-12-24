@extends('layouts.app')

@section('title', 'Statistik')

@section('content')
<section class="page-header"><div><h1 class="page-title">Statistik Lomba</h1><p class="page-description">Ringkasan data lomba, peserta, dan sertifikat.</p></div></section>
<section class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
    <article class="stat-card"><div class="stat-top"><span class="stat-label">Total Lomba</span><span class="stat-icon">🏆</span></div><div class="stat-value">{{ $totalLomba }}</div></article>
    <article class="stat-card"><div class="stat-top"><span class="stat-label">Total Peserta</span><span class="stat-icon">👥</span></div><div class="stat-value">{{ $totalPeserta }}</div></article>
    <article class="stat-card"><div class="stat-top"><span class="stat-label">Total Sertifikat</span><span class="stat-icon">📜</span></div><div class="stat-value">{{ $totalSertifikat }}</div></article>
</section>
<section class="card" style="margin-top:16px"><h2 class="card-title">Jumlah Lomba Berdasarkan Status</h2>
    <div style="height:240px"><canvas id="statusChart"></canvas></div>
    <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr));margin-top:14px">
        @foreach ($perStatus as $nama => $total)
            <article class="stat-card"><span class="stat-label">{{ $nama }}</span><div class="stat-value">{{ $total }}</div></article>
        @endforeach
    </div>
</section>
<section class="card" style="margin-top:16px"><h2 class="card-title">Lomba dengan Peserta Terbanyak</h2>
    @if ($populer->isEmpty())
        <p class="text-muted">Belum ada data peserta.</p>
    @else
        <table class="table" style="width:100%"><tr><th align="left">No.</th><th align="left">Nama Lomba</th><th align="left">Peserta</th></tr>
            @foreach ($populer as $i => $p)<tr><td>{{ $i + 1 }}</td><td>{{ $p->judul }}</td><td>{{ $p->total }}</td></tr>@endforeach
        </table>
        <div style="height:240px;margin-top:14px"><canvas id="pesertaChart"></canvas></div>
    @endif
</section>
<section class="card" style="margin-top:16px"><h2 class="card-title">Tren Pengajuan Lomba</h2>
    <div style="height:240px"><canvas id="trendChart"></canvas></div>
</section>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js"></script>
<script>
if (window.Chart) {
    const buat = (id, type, labels, data, warna) => {
        const el = document.getElementById(id);
        if (el) new Chart(el, { type, data: { labels, datasets: [{ label: 'Jumlah', data, backgroundColor: warna, borderColor: '#4f46e5', fill: true }] },
            options: { maintainAspectRatio: false, plugins: { legend: { display: type === 'doughnut' } } } });
    };
    buat('statusChart', 'doughnut', @json($perStatus->keys()), @json($perStatus->values()), ['#4f46e5', '#10b981', '#f59e0b', '#ef4444', '#64748b']);
    buat('pesertaChart', 'bar', @json($populer->pluck('judul')), @json($populer->pluck('total')), '#10b981');
    buat('trendChart', 'line', @json($tren->keys()), @json($tren->values()), 'rgba(79,70,229,.2)');
}
</script>
@endsection
