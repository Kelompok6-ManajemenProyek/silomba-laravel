<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        if ($user->role !== 'pic') {
            if ($user->role === 'akama') {
                $stats = [
                    'pengajuan' => DB::table('lomba')->where('status', 'menunggu')->count(),
                    'lomba' => DB::table('lomba')
                        ->whereIn('status', ['disetujui', 'siap_publikasi', 'dipublikasikan', 'selesai'])
                        ->count(),
                    'peserta' => DB::table('pendaftaran_lomba')->count(),
                    'sertifikat' => DB::table('sertifikat')->count(),
                ];
                $recentCompetitions = DB::table('lomba as l')
                    ->leftJoin('users as u', 'u.id', '=', 'l.pic_id')
                    ->select('l.id', 'l.judul', 'l.penyelenggara', 'l.status', 'u.nama as nama_pic')
                    ->orderByDesc('l.created_at')
                    ->limit(5)
                    ->get();

                return view('akama.dashboard', compact('stats', 'recentCompetitions'));
            }

            $studentId = (int) $user->getKey();
            $counts = [
                'registrations' => DB::table('pendaftaran_lomba')->where('mahasiswa_id', $studentId)->count(),
                'certificates' => DB::table('sertifikat')->where('mahasiswa_id', $studentId)->count(),
                'unread_notifications' => DB::table('notifikasi')
                    ->where('user_id', $studentId)
                    ->whereNull('dibaca_at')
                    ->count(),
            ];
            $availableCompetitions = DB::table('lomba')
                ->select('id', 'judul', 'kategori', 'tingkat', 'deadline_pendaftaran')
                ->where('status', 'dipublikasikan')
                ->where('deadline_pendaftaran', '>=', today()->toDateString())
                ->orderBy('deadline_pendaftaran')
                ->limit(5)
                ->get();

            return view('mahasiswa.dashboard', compact('counts', 'availableCompetitions'));
        }

        $userId = (int) $user->getKey();

        $counts = [
            'lomba' => DB::table('lomba')->where('pic_id', $userId)->count(),
            'menunggu_verifikasi' => DB::table('lomba')
                ->where('pic_id', $userId)
                ->where('status', 'menunggu')
                ->count(),
            'perlu_lengkapi' => DB::table('lomba')
                ->where('pic_id', $userId)
                ->where('status', 'disetujui')
                ->count(),
            'siap_publikasi' => DB::table('lomba')
                ->where('pic_id', $userId)
                ->where('status', 'siap_publikasi')
                ->count(),
            'dipublikasikan' => DB::table('lomba')
                ->where('pic_id', $userId)
                ->where('status', 'dipublikasikan')
                ->count(),
            'peserta' => DB::table('pendaftaran_lomba as p')
                ->join('lomba as l', 'l.id', '=', 'p.lomba_id')
                ->where('l.pic_id', $userId)
                ->count(),
            'peserta_menunggu' => DB::table('pendaftaran_lomba as p')
                ->join('lomba as l', 'l.id', '=', 'p.lomba_id')
                ->where('l.pic_id', $userId)
                ->where('p.status', 'menunggu')
                ->count(),
            'sertifikat' => DB::table('sertifikat')
                ->where('pic_id', $userId)
                ->count(),
        ];

        $recentCompetitions = DB::table('lomba')
            ->select('id', 'judul', 'status', 'deadline_pendaftaran', 'created_at')
            ->where('pic_id', $userId)
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        return view('pic.dashboard', compact('counts', 'recentCompetitions'));
    }
}
