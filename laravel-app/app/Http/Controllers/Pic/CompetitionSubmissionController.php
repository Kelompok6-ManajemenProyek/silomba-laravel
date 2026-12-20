<?php

namespace App\Http\Controllers\Pic;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class CompetitionSubmissionController extends Controller
{
    public function create(): View
    {
        return view('pic.competitions.create');
    }

    public function edit(Request $request, int $competitionId): View
    {
        $competition = DB::table('lomba')
            ->where('id', $competitionId)
            ->where('pic_id', $request->user()->id)
            ->where('status', 'disetujui')
            ->first();

        abort_unless($competition, 404);

        return view('pic.competitions.complete', compact('competition'));
    }

    public function complete(Request $request, int $competitionId): RedirectResponse
    {
        $validated = $request->validate([
            'link_panduan' => ['required', 'url:http,https', 'max:255'],
            'kontak_person' => ['nullable', 'string', 'max:255'],
        ], [
            'link_panduan.required' => 'Link panduan lomba wajib diisi.',
            'link_panduan.url' => 'Link panduan harus berupa URL HTTP atau HTTPS yang valid.',
            'link_panduan.max' => 'Link panduan maksimal 255 karakter.',
            'kontak_person.max' => 'Kontak person maksimal 255 karakter.',
        ]);

        $affected = DB::table('lomba')
            ->where('id', $competitionId)
            ->where('pic_id', $request->user()->id)
            ->where('status', 'disetujui')
            ->update([
                'link_panduan' => $validated['link_panduan'],
                'kontak_person' => $validated['kontak_person'] ?: null,
                'status' => 'siap_publikasi',
                'updated_at' => now(),
            ]);

        if ($affected === 0) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'Lomba tidak ditemukan, bukan milik Anda, atau sudah diproses.');
        }

        return redirect()
            ->route('dashboard')
            ->with('success', 'Detail lomba tersimpan dan menunggu publikasi AKAMA.');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:200'],
            'penyelenggara' => ['required', 'string', 'max:200'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'tingkat' => ['nullable', Rule::in([
                'Lokal',
                'Kampus',
                'Kota',
                'Provinsi',
                'Nasional',
                'Internasional',
            ])],
            'deskripsi' => ['required', 'string'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'deadline_pendaftaran' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:tanggal_mulai',
            ],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:tanggal_mulai',
            ],
            'poster' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'judul.required' => 'Nama lomba wajib diisi.',
            'judul.max' => 'Nama lomba maksimal 200 karakter.',
            'penyelenggara.required' => 'Penyelenggara wajib diisi.',
            'deadline_pendaftaran.before_or_equal' => 'Deadline pendaftaran harus sebelum atau sama dengan tanggal mulai.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'poster.mimes' => 'Poster harus berformat JPG, PNG, atau WEBP.',
            'poster.max' => 'Ukuran poster maksimal 3 MB.',
        ]);

        $posterName = null;
        $posterDirectory = dirname(base_path())
            .DIRECTORY_SEPARATOR.'uploads'
            .DIRECTORY_SEPARATOR.'poster';

        if ($request->hasFile('poster')) {
            $poster = $request->file('poster');
            $extensionByMime = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ];
            $extension = $extensionByMime[$poster->getMimeType()] ?? null;

            if ($extension === null) {
                return back()
                    ->withErrors(['poster' => 'Format poster tidak didukung.'])
                    ->withInput();
            }

            File::ensureDirectoryExists($posterDirectory, 0755, true);
            $posterName = Str::random(32).'.'.$extension;
        }

        try {
            if ($posterName !== null) {
                $request->file('poster')->move($posterDirectory, $posterName);
            }

            DB::table('lomba')->insert([
                'pic_id' => $request->user()->id,
                'judul' => $validated['judul'],
                'kategori' => $validated['kategori'] ?: null,
                'deskripsi' => $validated['deskripsi'],
                'penyelenggara' => $validated['penyelenggara'],
                'tingkat' => $validated['tingkat'] ?: null,
                'lokasi' => $validated['lokasi'] ?: null,
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'deadline_pendaftaran' => $validated['deadline_pendaftaran'],
                'poster' => $posterName,
                'status' => 'menunggu',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (Throwable $exception) {
            if ($posterName !== null) {
                $posterPath = $posterDirectory.DIRECTORY_SEPARATOR.$posterName;

                if (File::exists($posterPath)) {
                    File::delete($posterPath);
                }
            }

            throw $exception;
        }

        return redirect()
            ->route('dashboard')
            ->with('success', 'Pengajuan lomba berhasil dikirim ke AKAMA.');
    }
}
