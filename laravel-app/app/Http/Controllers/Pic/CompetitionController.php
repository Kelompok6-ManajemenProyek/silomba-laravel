<?php

namespace App\Http\Controllers\Pic;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CompetitionController extends Controller
{
    public function index(Request $request): View
    {
        $competitions = DB::table('lomba as l')
            ->select('l.*')
            ->selectSub(
                DB::table('pendaftaran_lomba as p')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('p.lomba_id', 'l.id'),
                'jumlah_peserta'
            )
            ->where('l.pic_id', $request->user()->id)
            ->orderByDesc('l.created_at')
            ->get();

        return view('pic.competitions.index', compact('competitions'));
    }

    public function show(Request $request, int $competitionId): View
    {
        $competition = DB::table('lomba as l')
            ->select('l.*')
            ->selectSub(
                DB::table('pendaftaran_lomba as p')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('p.lomba_id', 'l.id'),
                'jumlah_peserta'
            )
            ->where('l.id', $competitionId)
            ->where('l.pic_id', $request->user()->id)
            ->first();

        abort_unless($competition, 404);

        $participants = DB::table('pendaftaran_lomba as p')
            ->join('users as u', 'u.id', '=', 'p.mahasiswa_id')
            ->select('p.id', 'p.tanggal_daftar', 'p.status', 'u.nama', 'u.nim', 'u.email')
            ->where('p.lomba_id', $competitionId)
            ->orderByDesc('p.tanggal_daftar')
            ->limit(10)
            ->get();

        $statusLabels = [
            'menunggu' => 'Menunggu Verifikasi',
            'disetujui' => 'Disetujui - Perlu Dilengkapi',
            'ditolak' => 'Ditolak',
            'siap_publikasi' => 'Menunggu Publikasi',
            'dipublikasikan' => 'Dipublikasikan',
            'selesai' => 'Selesai',
        ];

        return view('pic.competitions.show', compact('competition', 'participants', 'statusLabels'));
    }
}
