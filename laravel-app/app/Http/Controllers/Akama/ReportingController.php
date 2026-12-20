<?php

namespace App\Http\Controllers\Akama;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportingController extends Controller
{
    private const STATUSES = [
        'menunggu',
        'disetujui',
        'ditolak',
        'siap_publikasi',
        'dipublikasikan',
        'selesai',
    ];

    public function participants(Request $request): View
    {
        $filters = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:semua,menunggu,diterima,ditolak,selesai'],
        ]);
        $keyword = trim($filters['cari'] ?? '');
        $status = $filters['status'] ?? 'semua';

        $query = DB::table('pendaftaran_lomba as p')
            ->join('users as u', 'u.id', '=', 'p.mahasiswa_id')
            ->join('lomba as l', 'l.id', '=', 'p.lomba_id')
            ->select('p.id', 'p.tanggal_daftar', 'p.status', 'u.nama as nama_mahasiswa', 'u.nim', 'l.judul as judul_lomba');

        if ($keyword !== '') {
            $query->where(function ($query) use ($keyword): void {
                $query->where('u.nama', 'like', '%'.$keyword.'%')
                    ->orWhere('u.nim', 'like', '%'.$keyword.'%')
                    ->orWhere('l.judul', 'like', '%'.$keyword.'%');
            });
        }

        $participants = $query
            ->when($status !== 'semua', fn ($query) => $query->where('p.status', $status))
            ->orderByDesc('p.tanggal_daftar')
            ->paginate(25)
            ->withQueryString();

        $totalParticipants = DB::table('pendaftaran_lomba')->count();

        return view('akama.participants.index', compact('participants', 'totalParticipants', 'keyword', 'status'));
    }

    public function certificates(Request $request): View
    {
        $filters = $request->validate(['cari' => ['nullable', 'string', 'max:100']]);
        $keyword = trim($filters['cari'] ?? '');

        $query = DB::table('sertifikat as s')
            ->join('users as u', 'u.id', '=', 's.mahasiswa_id')
            ->join('lomba as l', 'l.id', '=', 's.lomba_id')
            ->select('s.*', 'u.nama as nama_mahasiswa', 'u.nim', 'l.judul as judul_lomba');

        if ($keyword !== '') {
            $query->where(function ($query) use ($keyword): void {
                $query->where('u.nama', 'like', '%'.$keyword.'%')
                    ->orWhere('u.nim', 'like', '%'.$keyword.'%')
                    ->orWhere('l.judul', 'like', '%'.$keyword.'%')
                    ->orWhere('s.nomor_sertifikat', 'like', '%'.$keyword.'%');
            });
        }

        $certificates = $query
            ->orderByDesc('s.created_at')
            ->paginate(25)
            ->withQueryString();
        $totalCertificates = DB::table('sertifikat')->count();

        return view('akama.certificates.index', compact('certificates', 'totalCertificates', 'keyword'));
    }

    public function statistics(): View
    {
        $totals = [
            'lomba' => DB::table('lomba')->count(),
            'peserta' => DB::table('pendaftaran_lomba')->count(),
            'sertifikat' => DB::table('sertifikat')->count(),
        ];

        $statusCounts = array_fill_keys(self::STATUSES, 0);
        foreach (DB::table('lomba')->select('status')->selectRaw('COUNT(*) as jumlah')->groupBy('status')->get() as $row) {
            $statusCounts[$row->status] = (int) $row->jumlah;
        }

        $popularCompetitions = DB::table('lomba as l')
            ->leftJoin('pendaftaran_lomba as p', 'p.lomba_id', '=', 'l.id')
            ->select('l.id', 'l.judul')
            ->selectRaw('COUNT(p.id) as jumlah_peserta')
            ->groupBy('l.id', 'l.judul')
            ->orderByDesc('jumlah_peserta')
            ->limit(5)
            ->get();

        $firstMonth = now()->startOfMonth()->subMonths(5);
        $monthlyCounts = [];
        for ($offset = 0; $offset < 6; $offset++) {
            $month = $firstMonth->copy()->addMonths($offset);
            $monthlyCounts[$month->format('Y-m')] = 0;
        }

        foreach (
            DB::table('lomba')
                ->where('created_at', '>=', $firstMonth)
                ->select('created_at')
                ->get() as $competition
        ) {
            $month = Carbon::parse($competition->created_at)->format('Y-m');

            if (array_key_exists($month, $monthlyCounts)) {
                $monthlyCounts[$month]++;
            }
        }

        return view('akama.statistics.index', compact(
            'totals',
            'statusCounts',
            'popularCompetitions',
            'monthlyCounts'
        ));
    }
}
