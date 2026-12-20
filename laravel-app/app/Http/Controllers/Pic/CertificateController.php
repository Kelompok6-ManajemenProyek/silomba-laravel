<?php

namespace App\Http\Controllers\Pic;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class CertificateController extends Controller
{
    public function index(Request $request): View
    {
        $records = DB::table('pendaftaran_lomba as p')
            ->join('lomba as l', 'l.id', '=', 'p.lomba_id')
            ->join('users as u', 'u.id', '=', 'p.mahasiswa_id')
            ->leftJoin('sertifikat as s', 's.pendaftaran_id', '=', 'p.id')
            ->select(
                'p.id as pendaftaran_id',
                'p.status as status_pendaftaran',
                'u.nama',
                'u.nim',
                'l.judul',
                's.id as sertifikat_id',
                's.nomor_sertifikat',
                's.file_sertifikat'
            )
            ->where('l.pic_id', $request->user()->id)
            ->whereIn('p.status', ['diterima', 'selesai'])
            ->orderBy('l.judul')
            ->orderBy('u.nama')
            ->get();

        return view('pic.certificates.index', compact('records'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pendaftaran_id' => ['required', 'integer'],
            'nomor_sertifikat' => ['required', 'string', 'max:100', 'unique:sertifikat,nomor_sertifikat'],
            'file_sertifikat' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:5120'],
        ], [
            'nomor_sertifikat.unique' => 'Nomor sertifikat sudah digunakan.',
            'file_sertifikat.mimes' => 'File sertifikat harus berupa PDF.',
            'file_sertifikat.max' => 'Ukuran sertifikat maksimal 5 MB.',
        ]);

        $file = $request->file('file_sertifikat');
        $mime = $file->getMimeType();

        if ($mime !== 'application/pdf') {
            return back()
                ->withErrors(['file_sertifikat' => 'File sertifikat harus berupa PDF yang valid.'])
                ->withInput();
        }

        $directory = dirname(base_path())
            .DIRECTORY_SEPARATOR.'uploads'
            .DIRECTORY_SEPARATOR.'sertifikat';
        File::ensureDirectoryExists($directory, 0755, true);
        $filename = Str::random(32).'.pdf';

        try {
            $file->move($directory, $filename);

            DB::transaction(function () use ($request, $validated, $filename): void {
                $participant = DB::table('pendaftaran_lomba as p')
                    ->join('lomba as l', 'l.id', '=', 'p.lomba_id')
                    ->select('p.id', 'p.lomba_id', 'p.mahasiswa_id', 'p.status')
                    ->where('p.id', $validated['pendaftaran_id'])
                    ->where('l.pic_id', $request->user()->id)
                    ->whereIn('p.status', ['diterima', 'selesai'])
                    ->lockForUpdate()
                    ->first();

                abort_unless($participant, 404, 'Peserta tidak ditemukan atau belum diterima.');

                if (DB::table('sertifikat')->where('pendaftaran_id', $participant->id)->exists()) {
                    abort(409, 'Sertifikat untuk peserta ini sudah diunggah.');
                }

                DB::table('sertifikat')->insert([
                    'pendaftaran_id' => $participant->id,
                    'lomba_id' => $participant->lomba_id,
                    'mahasiswa_id' => $participant->mahasiswa_id,
                    'pic_id' => $request->user()->id,
                    'nomor_sertifikat' => $validated['nomor_sertifikat'],
                    'file_sertifikat' => $filename,
                    'tanggal_unggah' => now()->toDateString(),
                    'created_at' => now(),
                ]);

                DB::table('pendaftaran_lomba')
                    ->where('id', $participant->id)
                    ->whereIn('status', ['diterima', 'selesai'])
                    ->update(['status' => 'selesai']);
            });
        } catch (Throwable $exception) {
            $path = $directory.DIRECTORY_SEPARATOR.$filename;

            if (File::exists($path)) {
                File::delete($path);
            }

            throw $exception;
        }

        return redirect()
            ->route('pic.certificates.index')
            ->with('success', 'Sertifikat berhasil diunggah dan status peserta menjadi selesai.');
    }

    public function file(Request $request, int $certificateId): BinaryFileResponse
    {
        $certificate = DB::table('sertifikat')->where('id', $certificateId)->first();
        abort_unless($certificate, 404);
        $user = $request->user();
        $canView = match ($user->role) {
            'akama' => true,
            'pic' => (int) $certificate->pic_id === (int) $user->id,
            'mahasiswa' => (int) $certificate->mahasiswa_id === (int) $user->id,
            default => false,
        };
        abort_unless($canView, 403);

        $filename = basename($certificate->file_sertifikat);
        abort_unless($filename === $certificate->file_sertifikat, 404);

        $path = dirname(base_path())
            .DIRECTORY_SEPARATOR.'uploads'
            .DIRECTORY_SEPARATOR.'sertifikat'
            .DIRECTORY_SEPARATOR.$filename;
        abort_unless(File::isFile($path), 404);

        $headers = [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ];

        return $request->boolean('download')
            ? response()->download($path, $filename, $headers)
            : response()->file($path, $headers);
    }
}
