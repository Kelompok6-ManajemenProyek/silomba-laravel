<?php

namespace App\Http\Controllers\Pic;

use App\Http\Controllers\Controller;
use App\Models\Lomba;
use App\Models\LombaPost;
use App\Models\PostLampiran;
use App\Support\Berkas;
use App\Support\DaftarNama;
use App\Support\Notifier;
use App\Support\Riwayat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PostController extends Controller
{
    private function milikLomba(Request $request, Lomba $lomba): Lomba
    {
        abort_unless($lomba->pic_id === $request->user()->id, 404);

        return $lomba;
    }

    private function milikPost(Request $request, LombaPost $post): LombaPost
    {
        abort_unless($post->lomba->pic_id === $request->user()->id, 404);

        return $post;
    }

    private function harusTayang(Lomba $lomba): void
    {
        abort_unless(in_array($lomba->status, ['dipublikasikan', 'selesai'], true), 404);
    }

    public function create(Request $request, Lomba $lomba): View
    {
        $this->milikLomba($request, $lomba);
        $this->harusTayang($lomba);

        $draft = $request->session()->pull('draft_post');
        if (! is_array($draft) || ($draft['lomba_id'] ?? null) !== $lomba->id) {
            $draft = [];
        }

        $jenis = $request->old('jenis', $request->query('jenis', $draft['jenis'] ?? 'lainnya'));
        if (! $draft && ! $request->old('jenis')) {
            $request->session()->forget('draft_peserta.'.$lomba->id);
        }
        if (! $draft && ! $request->old('jenis') && ! $request->boolean('manual') && in_array($jenis, ['hasil_seleksi', 'pemenang', 'sertifikat'], true)) {
            return view('pic.post.unggah', compact('lomba', 'jenis'));
        }

        return view('pic.post.form', [
            'lomba' => $lomba,
            'post' => null,
            'draft' => $draft,
            'jenisList' => array_intersect_key(LombaPost::JENIS, [$jenis => 0]) ?: ['lainnya' => 'Lainnya'],
            'jenisAwal' => $jenis,
        ]);
    }

        /** Peserta lolos dari CSV: menggantikan daftar dan post lama, lalu memberi tahu mahasiswa. */
    private function simpanPeserta(Lomba $lomba, LombaPost $post, array $peserta): void
    {
        DB::transaction(function () use ($lomba, $post, $peserta) {
            DB::table('peserta')->where('lomba_id', $lomba->id)->delete();
            foreach (array_chunk($peserta, 500) as $bagian) {
                DB::table('peserta')->insert($bagian);
            }
            $lomba->posts()->where('jenis', 'hasil_seleksi')->where('id', '!=', $post->id)->get()->each->delete();
        });
        Notifier::keMahasiswa(array_merge(array_column($peserta, 'nim'), array_column($peserta, 'email')), 'Kamu lolos sebagai peserta', 'Namamu masuk daftar peserta lolos "'.$lomba->judul.'".', route('mahasiswa.lomba', [], false));
    }

    public function store(Request $request, Lomba $lomba): RedirectResponse
    {
        $this->milikLomba($request, $lomba);
        $this->harusTayang($lomba);

        [$data, $items, $links] = $this->validasi($request, null);

        $post = DB::transaction(function () use ($request, $lomba, $data, $items, $links) {
            $post = $lomba->posts()->create([
                'jenis' => $data['jenis'],
                'judul' => $data['judul'],
                'isi' => $data['isi'] ?? null,
                'dibuat_oleh' => $request->user()->id,
            ]);
            $this->simpanItem($post, $items);
            $this->simpanLampiran($request, $post, $links);

            return $post;
        });

                if ($post->jenis === 'hasil_seleksi' && ($peserta = $request->session()->pull('draft_peserta.'.$lomba->id))) {
            $this->simpanPeserta($lomba, $post, $peserta);
        }

        Riwayat::catat('post.buat', $post, 'Post "'.$post->judul.'" ('.$post->jenisLabel().') pada lomba "'.$lomba->judul.'".');
        if (in_array($post->jenis, ['hasil_seleksi', 'pemenang'], true)) {
            Notifier::keAkama(
                'Post '.$post->jenisLabel().' baru',
                $request->user()->nama.' menerbitkan "'.$post->judul.'" pada lomba "'.$lomba->judul.'".',
                route('akama.post.index', ['lomba_id' => $lomba->id], false)
            );
        }

        return redirect()->route('pic.lomba.show', $lomba)->with('success', 'Post diterbitkan dan langsung tampil di halaman lomba.');
    }

    public function edit(Request $request, LombaPost $post): View
    {
        $this->milikPost($request, $post);

        return view('pic.post.form', [
            'lomba' => $post->lomba,
            'post' => $post->load(['items', 'lampiran']),
            'draft' => [],
            'jenisList' => LombaPost::JENIS,
            'jenisAwal' => $post->jenis,
        ]);
    }

    public function update(Request $request, LombaPost $post): RedirectResponse
    {
        $this->milikPost($request, $post);

        [$data, $items, $links] = $this->validasi($request, $post);

        DB::transaction(function () use ($request, $post, $data, $items, $links) {
            $post->update([
                'jenis' => $data['jenis'],
                'judul' => $data['judul'],
                'isi' => $data['isi'] ?? null,
                'diperbarui_at' => now(),
            ]);

            $post->items()->delete();
            $this->simpanItem($post, $items);

            $hapus = array_filter((array) $request->input('hapus_lampiran', []), 'is_numeric');
            if ($hapus) {
                foreach ($post->lampiran()->whereIn('id', $hapus)->get() as $lampiran) {
                    Berkas::hapus($lampiran->path);
                    $lampiran->delete();
                }
            }
            $this->simpanLampiran($request, $post, $links);
        });

        Riwayat::catat('post.ubah', $post, 'Post "'.$post->judul.'" diperbarui pada lomba "'.$post->lomba->judul.'".');

        return redirect()->route('pic.lomba.show', $post->lomba)->with('success', 'Post diperbarui. Halaman lomba menampilkan tanda "diperbarui".');
    }

    public function destroy(Request $request, LombaPost $post): RedirectResponse
    {
        $this->milikPost($request, $post);
        $lomba = $post->lomba;

        // Soft delete: jejak tetap ada untuk AKAMA; berkas tetap disimpan.
        $post->delete();
                // Sertifikat ikut dihapus bersama post-nya.
        $jenisHapus = match (true) {
            $post->jenis === 'sertifikat' => ['peserta', 'pemenang'],
            $post->jenis === 'pemenang' && ! $lomba->posts()->where('jenis', 'pemenang')->exists() => ['pemenang'],
            default => [],
        };
        if ($jenisHapus) {
            $sertifikat = DB::table('sertifikat')->where('lomba_id', $lomba->id)->whereIn('jenis', $jenisHapus);
            \Illuminate\Support\Facades\Storage::disk('local')->delete((clone $sertifikat)->pluck('path')->all());
            $sertifikat->delete();
        }
        Riwayat::catat('post.hapus', $post, 'Post "'.$post->judul.'" ('.$post->jenisLabel().') dihapus PIC dari lomba "'.$lomba->judul.'".');

        return redirect()->route('pic.lomba.show', $lomba)->with('success', 'Post dihapus dari halaman lomba.');
    }

    public function tinjau(Request $request, LombaPost $post): RedirectResponse
    {
        $this->milikPost($request, $post);
        abort_unless($post->disembunyikan, 404);

        $data = $request->validate([
            'catatan_tinjau' => ['required', 'string', 'max:1000'],
        ], [], ['catatan_tinjau' => 'Catatan perbaikan']);

        $post->update(['tinjau_diminta' => true, 'catatan_tinjau' => $data['catatan_tinjau'], 'jawaban_tinjau' => null]);
        Riwayat::catat('post.minta_tinjau', $post, 'PIC meminta tinjau ulang post "'.$post->judul.'".');
        Notifier::keAkama(
            'Permintaan tinjau ulang post',
            $request->user()->nama.' meminta tinjau ulang post "'.$post->judul.'" ('.$post->lomba->judul.').',
            route('akama.post.index', ['tinjau' => 1], false)
        );

        return back()->with('success', 'Permintaan tinjau ulang dikirim ke AKAMA.');
    }

    /** @return array{0: array, 1: array, 2: array} data tervalidasi, daftar nama, daftar link */
    private function validasi(Request $request, ?LombaPost $post): array
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(LombaPost::JENIS))],
            'judul' => ['required', 'string', 'max:200'],
            'isi' => ['nullable', 'string', 'max:10000'],
            'daftar' => ['nullable', 'string', 'max:300000'],
            'tautan' => ['nullable', 'string', 'max:5000'],
            'lampiran' => ['nullable', 'array', 'max:20'],
            'lampiran.*' => ['file', in_array($request->input('jenis'), ['hasil_seleksi', 'pemenang'], true) ? 'mimes:pdf' : 'mimes:pdf,zip', 'max:10240'],
            'sertifikat' => ['nullable', 'array', 'max:2'],
            'sertifikat.*' => ['array', 'max:20'],
            'sertifikat.*.*' => ['file', 'mimes:pdf,zip', 'max:10240'],
            'jenis_sert.0' => ['nullable', 'required_with:sertifikat.0', Rule::in(['peserta', 'pemenang'])],
            'jenis_sert.1' => ['nullable', 'required_with:sertifikat.1', 'different:jenis_sert.0', Rule::in(['peserta', 'pemenang'])],
            'pernyataan_publik' => ['nullable', 'boolean'],
        ], [
            'lampiran.max' => 'Maksimal 20 file per unggahan. Untuk sertifikat yang banyak, gunakan satu file ZIP atau satu link folder.',
            'lampiran.*.mimes' => 'Lampiran harus berformat PDF atau ZIP.',
            'lampiran.*.max' => 'Ukuran tiap file maksimal 10 MB.',
        ], ['tautan' => 'Tautan']);

        $items = DaftarNama::parse($data['daftar'] ?? null);
        if (count($items) > 5000) {
            throw ValidationException::withMessages(['daftar' => 'Daftar nama maksimal 5.000 baris.']);
        }
        $links = $this->parseLinks($data['tautan'] ?? null);

        $adaLampiran = $request->hasFile('lampiran')
            || $links
            || ($post && $post->lampiran()->count() > count((array) $request->input('hapus_lampiran', [])));

        if (in_array($data['jenis'], ['hasil_seleksi', 'pemenang'], true) && ! $items && ! $adaLampiran) {
            throw ValidationException::withMessages(['daftar' => 'Isi daftar nama, atau lampirkan file/tautan daftar.']);
        }

        if ($data['jenis'] === 'sertifikat') {
            if (! $adaLampiran && ! $post) {
                throw ValidationException::withMessages(['lampiran' => 'Lampirkan file sertifikat (PDF/ZIP) atau tautan folder sertifikat.']);
            }
        }

        return [$data, $items, $links];
    }

    /** Baris "Judul | https://..." atau hanya URL. */
    private function parseLinks(?string $teks): array
    {
        $hasil = [];
        foreach (preg_split('/\R/u', (string) $teks) as $baris) {
            $baris = trim($baris);
            if ($baris === '') {
                continue;
            }
            $bagian = array_map('trim', explode('|', $baris, 2));
            [$judul, $url] = count($bagian) === 2 ? $bagian : [null, $bagian[0]];

            $skema = strtolower((string) parse_url($url, PHP_URL_SCHEME));
            if (! in_array($skema, ['http', 'https'], true) || ! filter_var($url, FILTER_VALIDATE_URL) || mb_strlen($url) > 500) {
                throw ValidationException::withMessages([
                    'tautan' => 'Tautan tidak valid: "'.mb_substr($baris, 0, 80).'". Gunakan format "Judul | https://alamat".',
                ]);
            }
            $hasil[] = ['judul' => mb_substr($judul ?: parse_url($url, PHP_URL_HOST), 0, 200), 'url' => $url];
        }
        if (count($hasil) > 20) {
            throw ValidationException::withMessages(['tautan' => 'Maksimal 20 tautan per post.']);
        }

        return $hasil;
    }

    private function simpanItem(LombaPost $post, array $items): void
    {
        $baris = [];
        foreach ($items as $i => $item) {
            $baris[] = $item + ['post_id' => $post->id, 'urutan' => $i];
        }
        foreach (array_chunk($baris, 500) as $bagian) {
            DB::table('post_item')->insert($bagian);
        }
    }

    private function simpanLampiran(Request $request, LombaPost $post, array $links): void
    {
                // File sertifikat dibagikan ke pemiliknya, bukan dipasang sebagai lampiran publik.
        $bagikan = $post->jenis === 'sertifikat' && $request->hasFile('lampiran');
        $kirim = [];
        if ($bagikan) {
            $kirim[$request->input('jenis_sertifikat') === 'pemenang' ? 'pemenang' : 'peserta'] = $request->file('lampiran');
        } elseif ($post->jenis === 'pemenang') {
            foreach ((array) $request->file('sertifikat', []) as $i => $files) {
                $kirim[$request->input("jenis_sert.$i")] = $files;
            }
        }
        $masuk = 0;
        $asing = [];
        $pesan = '';
        foreach ($kirim as $jenis => $files) {
            if (\App\Http\Controllers\MahasiswaController::sudahAda($post->lomba, $jenis)) {
                $pesan .= " Sertifikat $jenis sudah diunggah, file baru tidak dipakai.";

                continue;
            }
            [$m, $a] = \App\Http\Controllers\MahasiswaController::bagikan($post->lomba, $files, $jenis);
            $masuk += $m;
            $asing = array_merge($asing, $a);
        }
        if ($kirim) {
            session()->flash($asing || $pesan ? 'error' : 'success', \App\Http\Controllers\MahasiswaController::ringkasan($masuk, $asing).$pesan);
        }
        foreach ($bagikan ? [] : (array) $request->file('lampiran', []) as $file) {
            $simpan = Berkas::simpan($file, 'lomba/post');
            $post->lampiran()->create([
                'tipe' => 'file',
                'judul' => pathinfo($simpan['nama_asli'], PATHINFO_FILENAME),
                'path' => $simpan['path'],
                'ukuran' => $simpan['ukuran'],
            ]);
        }
        foreach ($links as $link) {
            $post->lampiran()->create(['tipe' => 'link', 'judul' => $link['judul'], 'url' => $link['url']]);
        }
    }
}
