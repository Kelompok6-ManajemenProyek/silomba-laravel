<?php

namespace App\Http\Controllers\Akama;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompetitionController extends Controller
{
    private const STATUSES = [
        'menunggu',
        'disetujui',
        'ditolak',
        'siap_publikasi',
        'dipublikasikan',
        'selesai',
    ];

    public function index(Request $request): View
    {
        $filter = $request->query('status', 'menunggu');

        if (! in_array($filter, ['semua', ...self::STATUSES], true)) {
            $filter = 'menunggu';
        }

        $competitions = DB::table('lomba as l')
            ->leftJoin('users as u', 'u.id', '=', 'l.pic_id')
            ->select('l.*', 'u.nama as nama_pic', 'u.email as email_pic')
            ->when($filter !== 'semua', fn ($query) => $query->where('l.status', $filter))
            ->orderByDesc('l.created_at')
            ->get();

        return view('akama.competitions.index', [
            'competitions' => $competitions,
            'filter' => $filter,
            'statuses' => ['semua', ...self::STATUSES],
        ]);
    }

    public function act(Request $request, int $competitionId): RedirectResponse
    {
        $validated = $request->validate([
            'aksi' => ['required', Rule::in(['setujui', 'tolak', 'publikasikan', 'selesaikan', 'hapus'])],
            'catatan' => ['nullable', 'string'],
            'filter' => ['nullable', Rule::in(['semua', ...self::STATUSES])],
        ]);

        $action = $validated['aksi'];
        $filter = $validated['filter'] ?? 'menunggu';

        $updated = DB::transaction(function () use ($request, $competitionId, $validated, $action): bool {
            $competition = DB::table('lomba')
                ->where('id', $competitionId)
                ->lockForUpdate()
                ->first();

            if (! $competition) {
                return false;
            }

            if (in_array($action, ['setujui', 'tolak'], true)) {
                if ($competition->status !== 'menunggu') {
                    return false;
                }

                DB::table('lomba')
                    ->where('id', $competitionId)
                    ->update([
                        'status' => $action === 'setujui' ? 'disetujui' : 'ditolak',
                        'catatan_verifikasi' => filled($validated['catatan'] ?? null)
                            ? trim($validated['catatan'])
                            : null,
                        'verified_by' => $request->user()->id,
                        'verified_at' => now(),
                        'updated_at' => now(),
                    ]);

                if ($action === 'setujui') {
                    DB::table('notifikasi')->insert([
                        'user_id' => $competition->pic_id,
                        'judul' => 'Pengajuan Lomba Disetujui',
                        'pesan' => 'Pengajuan lomba "'.$competition->judul.'" telah disetujui. Silakan lengkapi informasi detail lomba.',
                        'tautan' => '/pic/competitions/'.$competitionId.'/complete',
                        'created_at' => now(),
                    ]);
                }

                return true;
            }

            if ($action === 'publikasikan' && $competition->status === 'siap_publikasi') {
                DB::table('lomba')
                    ->where('id', $competitionId)
                    ->update(['status' => 'dipublikasikan', 'updated_at' => now()]);

                return true;
            }

            if ($action === 'selesaikan' && $competition->status === 'dipublikasikan') {
                DB::table('lomba')
                    ->where('id', $competitionId)
                    ->update(['status' => 'selesai', 'updated_at' => now()]);

                return true;
            }

            if (
                $action === 'hapus'
                && in_array($competition->status, ['menunggu', 'ditolak', 'selesai'], true)
            ) {
                DB::table('lomba')->where('id', $competitionId)->delete();

                return true;
            }

            return false;
        });

        $messages = [
            'setujui' => 'Pengajuan lomba berhasil disetujui.',
            'tolak' => 'Pengajuan lomba berhasil ditolak.',
            'publikasikan' => 'Lomba berhasil dipublikasikan.',
            'selesaikan' => 'Lomba berhasil ditandai selesai.',
            'hapus' => 'Lomba berhasil dihapus.',
        ];

        return redirect()
            ->route('akama.competitions.index', ['status' => $filter])
            ->with(
                $updated ? 'success' : 'error',
                $updated ? $messages[$action] : 'Lomba tidak ditemukan atau statusnya tidak sesuai untuk tindakan tersebut.'
            );
    }
}
