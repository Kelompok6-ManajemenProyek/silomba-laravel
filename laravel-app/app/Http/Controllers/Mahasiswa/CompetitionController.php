<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CompetitionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:100'],
        ]);
        $keyword = trim($filters['cari'] ?? '');
        $category = trim($filters['kategori'] ?? '');
        $studentId = $request->user()->id;

        $competitions = DB::table('lomba as l')
            ->leftJoin('pendaftaran_lomba as p', function ($join) use ($studentId): void {
                $join->on('p.lomba_id', '=', 'l.id')
                    ->where('p.mahasiswa_id', '=', $studentId);
            })
            ->select('l.*', DB::raw('CASE WHEN p.id IS NULL THEN 0 ELSE 1 END as sudah_daftar'))
            ->where('l.status', 'dipublikasikan')
            ->where('l.deadline_pendaftaran', '>=', today()->toDateString())
            ->when($keyword !== '', function ($query) use ($keyword): void {
                $query->where(function ($query) use ($keyword): void {
                    $query->where('l.judul', 'like', '%'.$keyword.'%')
                        ->orWhere('l.penyelenggara', 'like', '%'.$keyword.'%');
                });
            })
            ->when($category !== '', fn ($query) => $query->where('l.kategori', $category))
            ->orderBy('l.deadline_pendaftaran')
            ->paginate(12)
            ->withQueryString();

        $categories = DB::table('lomba')
            ->where('status', 'dipublikasikan')
            ->where('deadline_pendaftaran', '>=', today()->toDateString())
            ->whereNotNull('kategori')
            ->where('kategori', '<>', '')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        return view('mahasiswa.competitions.index', compact('competitions', 'categories', 'keyword', 'category'));
    }

    public function show(Request $request, int $competitionId): View
    {
        $competition = DB::table('lomba as l')
            ->leftJoin('pendaftaran_lomba as p', function ($join) use ($request): void {
                $join->on('p.lomba_id', '=', 'l.id')
                    ->where('p.mahasiswa_id', '=', $request->user()->id);
            })
            ->select('l.*', DB::raw('CASE WHEN p.id IS NULL THEN 0 ELSE 1 END as sudah_daftar'))
            ->where('l.id', $competitionId)
            ->whereIn('l.status', ['dipublikasikan', 'selesai'])
            ->first();

        abort_unless($competition, 404);

        $registrationOpen = $competition->status === 'dipublikasikan'
            && $competition->deadline_pendaftaran >= today()->toDateString();

        return view('mahasiswa.competitions.show', compact('competition', 'registrationOpen'));
    }

    public function registerForm(Request $request, int $competitionId): View
    {
        $competition = DB::table('lomba')
            ->where('id', $competitionId)
            ->where('status', 'dipublikasikan')
            ->where('deadline_pendaftaran', '>=', today()->toDateString())
            ->first();

        return view('mahasiswa.competitions.register', [
            'competition' => $competition,
            'alreadyRegistered' => $competition
                ? DB::table('pendaftaran_lomba')
                    ->where('lomba_id', $competitionId)
                    ->where('mahasiswa_id', $request->user()->id)
                    ->exists()
                : false,
        ]);
    }

    public function register(Request $request, int $competitionId): RedirectResponse
    {
        $request->validate(['persetujuan' => ['accepted']]);
        $result = DB::transaction(function () use ($request, $competitionId): string {
            $competition = DB::table('lomba')
                ->where('id', $competitionId)
                ->where('status', 'dipublikasikan')
                ->where('deadline_pendaftaran', '>=', today()->toDateString())
                ->lockForUpdate()
                ->first();

            if (! $competition) {
                return 'closed';
            }

            $alreadyRegistered = DB::table('pendaftaran_lomba')
                ->where('lomba_id', $competitionId)
                ->where('mahasiswa_id', $request->user()->id)
                ->exists();

            if ($alreadyRegistered) {
                return 'duplicate';
            }

            DB::table('pendaftaran_lomba')->insert([
                'lomba_id' => $competitionId,
                'mahasiswa_id' => $request->user()->id,
                'tanggal_daftar' => now(),
                'status' => 'menunggu',
                'created_at' => now(),
            ]);

            return 'created';
        });

        if ($result === 'created') {
            return redirect()
                ->route('mahasiswa.registrations.index')
                ->with('success', 'Pendaftaran lomba berhasil dikirim.');
        }

        return redirect()
            ->route('mahasiswa.competitions.register', $competitionId)
            ->with('error', $result === 'duplicate'
                ? 'Anda sudah mendaftar lomba ini.'
                : 'Lomba tidak tersedia atau pendaftaran sudah ditutup.');
    }

    public function registrations(Request $request): View
    {
        $registrations = DB::table('pendaftaran_lomba as p')
            ->join('lomba as l', 'l.id', '=', 'p.lomba_id')
            ->select('p.id', 'p.tanggal_daftar', 'p.status', 'l.id as competition_id', 'l.judul', 'l.penyelenggara', 'l.tanggal_mulai', 'l.deadline_pendaftaran')
            ->where('p.mahasiswa_id', $request->user()->id)
            ->orderByDesc('p.tanggal_daftar')
            ->paginate(20)
            ->withQueryString();

        return view('mahasiswa.registrations.index', compact('registrations'));
    }

    public function certificates(Request $request): View
    {
        $filters = $request->validate([
            'lomba_id' => ['nullable', 'integer'],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);
        $competitionId = $filters['lomba_id'] ?? null;
        $keyword = trim($filters['cari'] ?? '');
        $studentId = $request->user()->id;

        $competitions = DB::table('sertifikat as s')
            ->join('lomba as l', 'l.id', '=', 's.lomba_id')
            ->where('s.mahasiswa_id', $studentId)
            ->select('l.id', 'l.judul')
            ->selectRaw('COUNT(s.id) as jumlah')
            ->groupBy('l.id', 'l.judul')
            ->orderBy('l.judul')
            ->get();

        if ($competitionId && ! $competitions->contains('id', (int) $competitionId)) {
            abort(404);
        }

        $certificates = DB::table('sertifikat as s')
            ->join('lomba as l', 'l.id', '=', 's.lomba_id')
            ->join('users as u', 'u.id', '=', 's.mahasiswa_id')
            ->select('s.id', 's.nomor_sertifikat', 's.file_sertifikat', 's.tanggal_unggah', 'u.nama', 'u.nim', 'l.id as competition_id', 'l.judul')
            ->where('s.mahasiswa_id', $studentId)
            ->when($competitionId, fn ($query) => $query->where('l.id', $competitionId))
            ->when($keyword !== '', function ($query) use ($keyword): void {
                $query->where(function ($query) use ($keyword): void {
                    $query->where('u.nama', 'like', '%'.$keyword.'%')
                        ->orWhere('u.nim', 'like', '%'.$keyword.'%');
                });
            })
            ->orderBy('u.nama')
            ->paginate(20)
            ->withQueryString();

        return view('mahasiswa.certificates.index', compact(
            'competitions',
            'certificates',
            'competitionId',
            'keyword'
        ));
    }
}
