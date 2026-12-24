<?php

namespace App\Http\Controllers\Akama;

use App\Http\Controllers\Controller;
use App\Models\Lomba;
use App\Support\Format;
use App\Support\SimplePdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LaporanController extends Controller
{
    /** Lomba (dengan post hasil seleksi dan pemenang yang tampil) sesuai filter tahun/status. */
    private function dasar(Request $request)
    {
        $query = Lomba::query()
            ->whereIn('status', ['dipublikasikan', 'selesai'])
            ->with([
                'pic',
                'posts' => fn ($q) => $q->whereIn('jenis', ['hasil_seleksi', 'pemenang'])->where('disembunyikan', false)->orderBy('id')->with('items'),
            ])
            ->latest()->orderByDesc('id');

        if ($tahun = (int) $request->query('tahun')) {
            $query->whereYear('tanggal_mulai', $tahun);
        }
        if (in_array($request->query('status'), ['dipublikasikan', 'selesai'], true)) {
            $query->where('status', $request->query('status'));
        }

        return $query;
    }

    private function ringkas(object $lomba): array
    {
        $seleksi = $lomba->posts->where('jenis', 'hasil_seleksi')->last();
        $pemenang = $lomba->posts->where('jenis', 'pemenang');

        return [
            'lolos' => $seleksi ? $seleksi->items->count() : null,
            'pemenang' => $pemenang->flatMap->items,
        ];
    }

    public function index(Request $request): View
    {
        $lomba = $this->dasar($request)->paginate(10)->withQueryString();
        $ringkasan = $lomba->getCollection()->mapWithKeys(fn ($l) => [$l->id => $this->ringkas($l)]);

        return view('akama.laporan.index', [
            'lomba' => $lomba,
            'ringkasan' => $ringkasan,
            'tahun' => $request->query('tahun'),
            'status' => $request->query('status'),
            'tahunList' => Lomba::query()->whereIn('status', ['dipublikasikan', 'selesai'])->orderByDesc('tanggal_mulai')
                ->pluck('tanggal_mulai')->map(fn ($t) => $t->year)->unique()->values(),
        ]);
    }

    public function statistik(): View
    {
        $bulan = collect(range(5, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));

        return view('akama.laporan.statistik', [
            'totalLomba' => Lomba::query()->count(),
            'totalPeserta' => DB::table('peserta')->count(),
            'totalSertifikat' => DB::table('sertifikat')->count(),
            'perStatus' => Lomba::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')
                ->mapWithKeys(fn ($total, $s) => [Lomba::STATUS[$s] ?? $s => $total]),
            'populer' => DB::table('peserta')->join('lomba', 'lomba.id', '=', 'peserta.lomba_id')
                ->selectRaw('lomba.judul as judul, count(*) as total')->groupBy('lomba.id', 'lomba.judul')->orderByDesc('total')->limit(5)->get(),
            'tren' => $bulan->mapWithKeys(fn ($b) => [$b->format('m/Y') => Lomba::query()->whereBetween('created_at', [$b, $b->copy()->endOfMonth()])->count()]),
        ]);
    }

    public function lomba(Request $request, Lomba $lomba): Response
    {
        abort_unless(in_array($lomba->status, ['dipublikasikan', 'selesai'], true), 404);
        $lomba->load(['pic', 'posts' => fn ($q) => $q->where('jenis', 'pemenang')->where('disembunyikan', false)->with('items')]);
        $peserta = DB::table('peserta')->where('lomba_id', $lomba->id)->orderBy('nama')->get();

        $pdf = new SimplePdf('Laporan Lomba');
        $pdf->judul('Laporan Lomba', 18);
        $pdf->paragraf($lomba->judul, 12, true);
        foreach ([
            'Penyelenggara' => $lomba->penyelenggara,
            'PIC' => $lomba->pic?->nama ?? '-',
            'Tanggal' => Format::tgl($lomba->tanggal_mulai).' - '.Format::tgl($lomba->tanggal_selesai),
            'Status' => Lomba::STATUS[$lomba->status] ?? $lomba->status,
            'Jumlah peserta' => $peserta->count(),
        ] as $label => $nilai) {
            $pdf->paragraf($label.': '.$nilai);
        }
        $pdf->jarak(10);
        $pdf->paragraf('Daftar Peserta', 12, true);
        $lebar = [0.7, 4, 2.3, 3.5];
        $pdf->barisTabel(['No', 'Nama', 'NIM', 'Keterangan'], $lebar, true, true);
        foreach ($peserta as $i => $p) {
            $pdf->barisTabel([$i + 1, $p->nama, $p->nim ?: '-', $p->prodi ?: '-'], $lebar);
        }
        if ($peserta->isEmpty()) {
            $pdf->paragraf('Belum ada data peserta.');
        }
        $pdf->jarak(10);
        $pdf->paragraf('Daftar Pemenang', 12, true);
        $pemenang = $lomba->posts->flatMap->items;
        $pdf->barisTabel(['Peringkat', 'Nama', 'Keterangan'], [2, 4, 3.5], true, true);
        foreach ($pemenang as $item) {
            $pdf->barisTabel([$item->peringkat ?: '-', $item->nama, str_contains((string) $item->prodi, '@') ? '-' : ($item->prodi ?: '-')], [2, 4, 3.5]);
        }
        if ($pemenang->isEmpty()) {
            $pdf->paragraf('Belum ada pemenang.');
        }

        $namaFile = 'Laporan Lomba '.trim(preg_replace('/[^A-Za-z0-9 _-]+/', '', Str::ascii($lomba->judul)));

        return response($pdf->keluaran(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$namaFile.'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function rekap(Request $request): Response
    {
        $daftar = $this->dasar($request)->get();
        $pdf = new SimplePdf('Rekap Lomba');
        $lebar = [0.6, 4.4, 3.2, 2.4, 2.2, 1.3];
        $pdf->kepalaHalaman(function (SimplePdf $p) {
            $p->judul('Rekap Lomba SILOMBA', 11);
        });

        $pdf->judul('Rekap Lomba SILOMBA', 18);
        $filter = [];
        if ($request->query('tahun')) {
            $filter[] = 'Tahun '.(int) $request->query('tahun');
        }
        if (in_array($request->query('status'), ['dipublikasikan', 'selesai'], true)) {
            $filter[] = 'Status '.Lomba::STATUS[$request->query('status')];
        }
        $pdf->paragraf('Dibuat '.Format::tgl(now(), true).' | '.($filter ? implode(', ', $filter) : 'Semua lomba tayang').' | Disusun oleh '.$request->user()->nama, 9);
        $pdf->jarak(8);

        $pdf->paragraf('Ringkasan', 12, true);
        $pdf->paragraf('Jumlah lomba: '.$daftar->count().'   |   Total peserta: '.DB::table('peserta')->whereIn('lomba_id', $daftar->pluck('id'))->count()
            .'   |   Lomba selesai: '.$daftar->where('status', 'selesai')->count());
        $pdf->jarak(8);

        $pdf->paragraf('Daftar Lomba', 12, true);
        $pdf->jarak(2);
        $pdf->barisTabel(['No', 'Lomba', 'Penyelenggara / PIC', 'Tanggal', 'Status', 'Peserta'], $lebar, true, true);
        foreach ($daftar as $i => $lomba) {
            $pdf->barisTabel([
                $i + 1,
                $lomba->judul,
                $lomba->penyelenggara.' / '.($lomba->pic?->nama ?? '-'),
                Format::tgl($lomba->tanggal_mulai).' - '.Format::tgl($lomba->tanggal_selesai),
                Lomba::STATUS[$lomba->status] ?? $lomba->status,
                DB::table('peserta')->where('lomba_id', $lomba->id)->count(),
            ], $lebar);
        }
        if ($daftar->isEmpty()) {
            $pdf->paragraf('Tidak ada data untuk filter ini.');
        }

        $adaPemenang = $daftar->filter(fn ($l) => $this->ringkas($l)['pemenang']->isNotEmpty());
        if ($adaPemenang->isNotEmpty()) {
            $pdf->jarak(14);
            $pdf->paragraf('Daftar Pemenang', 12, true);
            foreach ($adaPemenang as $lomba) {
                $pdf->jarak(6);
                $pdf->paragraf($lomba->judul.' ('.$lomba->penyelenggara.')', 10, true);
                $pdf->barisTabel(['Peringkat', 'Nama', 'Keterangan'], [2, 5, 4], true, true, 8.5);
                foreach ($this->ringkas($lomba)['pemenang'] as $item) {
                    $pdf->barisTabel([$item->peringkat ?: '-', $item->nama, str_contains((string) $item->prodi, '@') ? '-' : ($item->prodi ?: '-')], [2, 5, 4], false, false, 8.5);
                }
            }
        }

        return response($pdf->keluaran(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="rekap-lomba-'.now()->format('Ymd').'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}