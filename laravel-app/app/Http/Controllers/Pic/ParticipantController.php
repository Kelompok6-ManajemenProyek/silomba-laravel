<?php

namespace App\Http\Controllers\Pic;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ParticipantController extends Controller
{
    private const STATUSES = ['', 'menunggu', 'diterima', 'ditolak', 'selesai'];

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'lomba_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ]);

        $competitionId = $validated['lomba_id'] ?? null;
        $status = $validated['status'] ?? '';
        $userId = $request->user()->id;

        $competitions = DB::table('lomba')
            ->select('id', 'judul')
            ->where('pic_id', $userId)
            ->orderBy('judul')
            ->get();

        if ($competitionId && ! $competitions->contains('id', (int) $competitionId)) {
            abort(404);
        }

        $participants = DB::table('pendaftaran_lomba as p')
            ->join('lomba as l', 'l.id', '=', 'p.lomba_id')
            ->join('users as u', 'u.id', '=', 'p.mahasiswa_id')
            ->select(
                'p.id',
                'p.lomba_id',
                'p.tanggal_daftar',
                'p.status',
                'p.catatan',
                'u.nama as nama_mahasiswa',
                'u.nim',
                'u.email',
                'l.judul as judul_lomba',
                'l.status as status_lomba'
            )
            ->where('l.pic_id', $userId)
            ->when($competitionId, fn ($query) => $query->where('l.id', $competitionId))
            ->when($status !== '', fn ($query) => $query->where('p.status', $status))
            ->orderByDesc('p.tanggal_daftar')
            ->get();

        return view('pic.participants.index', compact('participants', 'competitions', 'competitionId', 'status'));
    }

    public function update(Request $request, int $registrationId): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['diterima', 'ditolak'])],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'lomba_id' => ['nullable', 'integer'],
            'filter_status' => ['nullable', Rule::in(self::STATUSES)],
        ]);

        $updated = DB::transaction(function () use ($request, $registrationId, $validated): int {
            $participant = DB::table('pendaftaran_lomba as p')
                ->join('lomba as l', 'l.id', '=', 'p.lomba_id')
                ->select('p.id')
                ->where('p.id', $registrationId)
                ->where('l.pic_id', $request->user()->id)
                ->where('l.status', 'dipublikasikan')
                ->where('p.status', 'menunggu')
                ->lockForUpdate()
                ->first();

            if (! $participant) {
                return 0;
            }

            return DB::table('pendaftaran_lomba')
                ->where('id', $participant->id)
                ->where('status', 'menunggu')
                ->update([
                    'status' => $validated['status'],
                    'catatan' => filled($validated['catatan'] ?? null)
                        ? trim($validated['catatan'])
                        : null,
                ]);
        });

        $query = array_filter([
            'lomba_id' => $validated['lomba_id'] ?? null,
            'status' => $validated['filter_status'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');

        return redirect()
            ->route('pic.participants.index', $query)
            ->with(
                $updated > 0 ? 'success' : 'error',
                $updated > 0
                    ? 'Status pendaftaran mahasiswa berhasil diperbarui.'
                    : 'Pendaftaran tidak ditemukan, lomba belum dipublikasikan, atau sudah diproses.'
            );
    }
}
