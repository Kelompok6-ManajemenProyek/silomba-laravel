<?php

namespace App\Http\Controllers\Pic;

use App\Http\Controllers\Controller;
use App\Models\Lomba;
use App\Support\DaftarNama;
use App\Support\Riwayat;
use App\Support\SpreadsheetReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

/**
 * Unggahan CSV/XLSX dari Google Form.
 * Berkas hanya disimpan sementara; yang dipertahankan hanya jumlah baris atau daftar nama (tanpa data pribadi lain).
 */
class ImporController extends Controller
{
    private function lomba(Request $request, int $id): Lomba
    {
        $lomba = Lomba::query()->findOrFail($id);
        abort_unless($lomba->pic_id === $request->user()->id, 404);

        return $lomba;
    }

    private function sesi(Request $request, string $token): array
    {
        $data = $request->session()->get('impor.'.$token);
        abort_unless(is_array($data) && Storage::disk('local')->exists($data['path']), 404);

        return $data;
    }

    private function hapusSementara(Request $request, string $token): void
    {
        $data = $request->session()->pull('impor.'.$token);
        if (is_array($data)) {
            Storage::disk('local')->delete($data['path']);
        }
    }

    public function unggah(Request $request, Lomba $lomba): RedirectResponse
    {
        abort_unless($lomba->pic_id === $request->user()->id, 404);
        abort_unless(in_array($lomba->status, ['dipublikasikan', 'selesai'], true), 404);

        $data = $request->validate([
            'berkas' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120'],
            'tujuan' => ['required', Rule::in(['hasil_seleksi', 'pemenang'])],
        ], [
            'berkas.mimes' => 'File harus berformat CSV atau Excel (.xlsx).',
            'berkas.max' => 'Ukuran file maksimal 5 MB.',
        ], ['berkas' => 'File']);

        $ext = strtolower($request->file('berkas')->getClientOriginalExtension()) === 'xlsx' ? 'xlsx' : 'csv';
        $token = Str::random(32);
        $request->file('berkas')->storeAs('tmp/impor', $token.'.'.$ext, 'local');

        $request->session()->put('impor.'.$token, [
            'lomba_id' => $lomba->id,
            'path' => 'tmp/impor/'.$token.'.'.$ext,
            'ext' => $ext,
            'tujuan' => $data['tujuan'],
            'nama_asli' => $request->file('berkas')->getClientOriginalName(),
        ]);

        return redirect()->route('pic.impor.pemetaan', $token);
    }

    public function pemetaan(Request $request, string $token): View|RedirectResponse
    {
        $sesi = $this->sesi($request, $token);
        $lomba = $this->lomba($request, $sesi['lomba_id']);
        $path = Storage::disk('local')->path($sesi['path']);

        try {
            $sheets = SpreadsheetReader::namaSheet($path, $sesi['ext']);
            $sheet = min(max((int) $request->query('sheet', 0), 0), count($sheets) - 1);
            $baris = SpreadsheetReader::baca($path, $sesi['ext'], $sheet);
        } catch (RuntimeException $e) {
            $this->hapusSementara($request, $token);

            return redirect()->route('pic.lomba.show', $lomba)->with('error', $e->getMessage());
        }

        if (count($baris) < 2) {
            $this->hapusSementara($request, $token);

            return redirect()->route('pic.lomba.show', $lomba)
                ->with('error', 'File kosong atau hanya berisi judul kolom. Pastikan baris pertama adalah judul kolom dan ada data di bawahnya.');
        }

        $judul = $baris[0];
        $kolom = [];
        foreach ($judul as $i => $nama) {
            $kolom[$i] = $nama !== '' ? $nama : 'Kolom '.($i + 1);
        }

        $tebak = function (array $pola) use ($kolom) {
            foreach ($kolom as $i => $nama) {
                if (preg_match($pola[0], $nama) && ! preg_match($pola[1] ?? '/(?!)/', $nama)) {
                    return $i;
                }
            }

            return null;
        };

        return view('pic.impor.pemetaan', [
            'lomba' => $lomba,
            'token' => $token,
            'sesi' => $sesi,
            'sheets' => $sheets,
            'sheet' => $sheet,
            'kolom' => $kolom,
            'contoh' => array_slice($baris, 1, 5),
            'totalBaris' => count($baris) - 1,
            'tebakNama' => $tebak(['/\bnama\b/i', '/(tim|sekolah|instansi|orang tua|ayah|ibu)/i']),
            'tebakProdi' => $tebak(['/(prodi|program studi|jurusan|instansi|asal)/i']),
            'tebakPeringkat' => $tebak(['/(juara|peringkat|rank)/i']),
            'batas' => SpreadsheetReader::MAKS_BARIS,
        ]);
    }

    public function proses(Request $request, string $token): RedirectResponse
    {
        $sesi = $this->sesi($request, $token);
        $lomba = $this->lomba($request, $sesi['lomba_id']);

        $data = $request->validate([
            'sheet' => ['nullable', 'integer', 'min:0'],
            'kolom_nama' => ['required', 'integer', 'min:0'],
            'kolom_prodi' => ['nullable', 'integer', 'min:0'],
            'kolom_peringkat' => ['nullable', 'integer', 'min:0'],
            'kolom_nim' => ['nullable', 'integer', 'min:0'],
            'kolom_email' => ['nullable', 'integer', 'min:0'],
            'aksi' => ['required', Rule::in(['hitung', 'peserta_semua', 'buat_post'])],
        ], ['kolom_nama.required' => 'Pilih kolom yang berisi nama.'], ['kolom_nama' => 'Kolom nama']);

        $path = Storage::disk('local')->path($sesi['path']);
        try {
            $baris = SpreadsheetReader::baca($path, $sesi['ext'], (int) ($data['sheet'] ?? 0));
        } catch (RuntimeException $e) {
            $this->hapusSementara($request, $token);

            return redirect()->route('pic.lomba.show', $lomba)->with('error', $e->getMessage());
        } finally {
            // Berkas sementara selalu dihapus setelah dibaca.
            $this->hapusSementara($request, $token);
        }

        $kn = (int) $data['kolom_nama'];
        $kp = isset($data['kolom_prodi']) && $data['kolom_prodi'] !== null ? (int) $data['kolom_prodi'] : null;
        $kr = isset($data['kolom_peringkat']) && $data['kolom_peringkat'] !== null ? (int) $data['kolom_peringkat'] : null;

        $item = [];
        $peserta = [];
        $sel = fn (array $row, string $f) => isset($data[$f]) ? mb_substr(trim((string) ($row[(int) $data[$f]] ?? '')), 0, $f === 'kolom_nim' ? 30 : 150) : '';
        $dilewati = 0;
        foreach (array_slice($baris, 1, SpreadsheetReader::MAKS_BARIS) as $row) {
            $nama = trim(str_replace('|', '/', (string) ($row[$kn] ?? '')));
            if ($nama === '') {
                $dilewati++;

                continue;
            }
            $peserta[] = ['lomba_id' => $lomba->id, 'nama' => mb_substr($nama, 0, 200), 'nim' => mb_strtolower($sel($row, 'kolom_nim')) ?: null,
                'email' => mb_strtolower($sel($row, 'kolom_email')) ?: null, 'prodi' => str_contains($sel($row, 'kolom_prodi'), '@') ? null : ($sel($row, 'kolom_prodi') ?: null)];
            $item[] = [
                'nama' => $nama,
                'prodi' => $kp !== null && ! str_contains((string) ($row[$kp] ?? ''), '@') ? trim(str_replace('|', '/', (string) ($row[$kp] ?? ''))) : '',
                'peringkat' => $kr !== null ? trim(str_replace('|', '/', (string) ($row[$kr] ?? ''))) : '',
            ];
        }

        if (! $item) {
            return redirect()->route('pic.lomba.show', $lomba)
                ->with('error', 'Tidak ada baris dengan nama terisi pada kolom yang dipilih. Unggah ulang dan periksa pilihan kolom.');
        }

        $catatan = $dilewati > 0 ? " ({$dilewati} baris tanpa nama dilewati)" : '';

        // Peserta = yang lolos: satu kali unggah mengisi data peserta sekaligus pengumumannya.
        if ($sesi['tujuan'] === 'hasil_seleksi') {
            \Illuminate\Support\Facades\DB::transaction(function () use ($request, $lomba, $peserta, $item) {
                \Illuminate\Support\Facades\DB::table('peserta')->where('lomba_id', $lomba->id)->delete();
                foreach (array_chunk($peserta, 500) as $bagian) {
                    \Illuminate\Support\Facades\DB::table('peserta')->insert($bagian);
                }
                $post = $lomba->posts()->where('jenis', 'hasil_seleksi')->latest('id')->first()
                    ?? $lomba->posts()->create(['jenis' => 'hasil_seleksi', 'judul' => 'Daftar Peserta Lolos', 'dibuat_oleh' => $request->user()->id]);
                $post->items()->delete();
                foreach (array_values($item) as $i => $baris) {
                    $post->items()->create(['urutan' => $i + 1, 'nama' => mb_substr($baris['nama'], 0, 200), 'prodi' => mb_substr($baris['prodi'], 0, 200) ?: null]);
                }
            });
            \App\Support\Notifier::keMahasiswa(array_merge(array_column($peserta, 'nim'), array_column($peserta, 'email')), 'Kamu lolos sebagai peserta', 'Namamu masuk daftar peserta lolos "'.$lomba->judul.'".', route('mahasiswa.lomba', [], false));
            Riwayat::catat('lomba.unggah_peserta', $lomba, count($peserta).' peserta lolos diunggah untuk "'.$lomba->judul.'".');
            $tanpa = count(array_filter($peserta, fn ($p) => ! $p['nim'] && ! $p['email']));

                        return redirect()->route('pic.post.edit', $lomba->posts()->where('jenis', 'hasil_seleksi')->latest('id')->first())
                        ->with($tanpa ? 'error' : 'success', count($peserta).' peserta lolos tersimpan'.$catatan.'. Tambahkan keterangan atau lampiran bila perlu, lalu Simpan Perubahan.'
                        .($tanpa ? " {$tanpa} peserta tanpa NIM/email, sehingga tidak muncul di akun mahasiswa." : ''));
        }

        $request->session()->put('draft_post', [
            'lomba_id' => $lomba->id,
            'jenis' => $sesi['tujuan'],
            'judul' => $sesi['tujuan'] === 'pemenang' ? 'Pemenang Lomba' : 'Hasil Seleksi',
            'daftar' => DaftarNama::keTeks($item),
        ]);

        return redirect()->route('pic.post.create', $lomba)
            ->with('success', count($item).' nama dibaca dari file'.$catatan.'. Periksa daftar di bawah, lalu terbitkan.');
    }

    public function batal(Request $request, string $token): RedirectResponse
    {
        $sesi = $request->session()->get('impor.'.$token);
        $lombaId = is_array($sesi) ? $sesi['lomba_id'] : null;
        $this->hapusSementara($request, $token);

        return $lombaId
            ? redirect()->route('pic.lomba.show', $lombaId)
            : redirect()->route('pic.lomba.index');
    }
}
