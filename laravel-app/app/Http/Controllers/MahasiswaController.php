<?php

namespace App\Http\Controllers;

use App\Models\{Lomba,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB,Storage};
use Illuminate\Validation\Rule;

class MahasiswaController extends Controller
{
    private function kunci(User $u): array
    {
        return array_values(array_filter([mb_strtolower((string) $u->nim), mb_strtolower($u->email)]));
    }

    public function form()
    {
        return view('mahasiswa.daftar');
    }

    public function daftar(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'nim' => ['required', 'alpha_num', 'max:30', Rule::unique('users', 'nim')->where('role', 'mahasiswa')],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'username' => ['required', 'alpha_dash', 'min:4', 'max:50', 'unique:users,username'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);
        Auth::login(User::create($data + ['role' => 'mahasiswa', 'status' => 'aktif']));
        $request->session()->regenerate();

        return redirect()->route('mahasiswa.lomba');
    }

    public function lomba(Request $request)
    {
        $u = $request->user();
        $ambil = fn ($ids) => Lomba::whereIn('id', $ids)->where('disembunyikan', false)
            ->whereIn('status', ['dipublikasikan', 'selesai'])->latest()->get();
        $ikut = DB::table('peserta')->where(fn ($q) => $q->whereIn('nim', $this->kunci($u))->orWhereIn('email', $this->kunci($u)))->pluck('lomba_id');

        return view('mahasiswa.lomba', [
            'diikuti' => $ambil($ikut),
            'disimpan' => $ambil(DB::table('lomba_simpan')->where('user_id', $u->id)->pluck('lomba_id')),
        ]);
    }

    public function sertifikat(Request $request)
    {
        $daftar = DB::table('sertifikat')->join('lomba', 'lomba.id', '=', 'sertifikat.lomba_id')
            ->where('disembunyikan', false)->whereIn('kunci', $this->kunci($request->user()))
            ->get(['sertifikat.id', 'sertifikat.jenis', 'lomba.judul']);

        return view('mahasiswa.sertifikat', compact('daftar'));
    }

    public function unduh(Request $request, int $id)
    {
        $s = DB::table('sertifikat')->where('id', $id)->whereIn('kunci', $this->kunci($request->user()))->first();
        abort_unless($s && Lomba::whereKey($s->lomba_id)->where('disembunyikan', false)->exists(), 404);

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk->download($s->path, 'sertifikat-'.$s->jenis.'-'.$s->kunci.'.pdf');
    }

    public function simpan(Request $request, Lomba $lomba)
    {
        abort_unless($lomba->isTampil(), 404);
        $baris = ['lomba_id' => $lomba->id, 'user_id' => $request->user()->id];
        if (! DB::table('lomba_simpan')->where($baris)->delete()) {
            DB::table('lomba_simpan')->insert($baris);
        }

        return back();
    }

       /** PIC mengunggah ZIP atau PDF; nama file = NIM atau email */
    public function unggah(Request $request, Lomba $lomba)
    {
        abort_unless($lomba->pic_id === $request->user()->id && in_array($lomba->status, ['dipublikasikan', 'selesai'], true), 404);
        $request->validate([
            'jenis' => ['required', 'array', 'max:2'],
            'jenis.*' => ['required', 'distinct', Rule::in(['peserta', 'pemenang'])],
            'berkas' => ['required', 'array'],
            'berkas.*' => ['array', 'max:20'],
            'berkas.*.*' => ['file', 'mimes:pdf,zip', 'max:10240'],
        ], ['jenis.*.distinct' => 'Jenis sertifikat di kedua kotak tidak boleh sama.']);


                foreach ($request->input('jenis') as $jenis) {
            if (self::sudahAda($lomba, $jenis)) {
                return back()->with('error', "Sertifikat $jenis sudah diunggah. Hapus dulu untuk mengunggah ulang.");
            }
        }
        
        $masuk = 0;
        $asing = [];
        foreach ($request->input('jenis') as $i => $jenis) {
            [$m, $a] = self::bagikan($lomba, $request->file("berkas.$i", []), $jenis);
            $masuk += $m;
            $asing = array_merge($asing, $a);
        }
        if ($masuk) {
            $lomba->posts()->firstOrCreate(['jenis' => 'sertifikat'], ['judul' => 'Sertifikat tersedia', 'dibuat_oleh' => $request->user()->id]);
        }

        return redirect()->route('pic.lomba.show', $lomba)->with($asing ? 'error' : 'success', self::ringkasan($masuk, $asing));
    }

        public static function sudahAda(Lomba $lomba, string $jenis): bool
    {
        return DB::table('sertifikat')->where('lomba_id', $lomba->id)->where('jenis', $jenis)->exists();
    }

    /** Menghapus sertifikat satu jenis agar PIC bisa mengunggah ulang. */
    public function hapusSertifikat(Request $request, Lomba $lomba, string $jenis)
    {
        abort_unless($lomba->pic_id === $request->user()->id, 404);
        $query = DB::table('sertifikat')->where('lomba_id', $lomba->id)->where('jenis', $jenis);
        Storage::disk('local')->delete((clone $query)->pluck('path')->all());
        $query->delete();
        if (! DB::table('sertifikat')->where('lomba_id', $lomba->id)->exists()) {
            $lomba->posts()->where('jenis', 'sertifikat')->get()->each->delete();
        }

        return back()->with('success', "Sertifikat $jenis dihapus. Silakan unggah ulang.");
    }


    public static function ringkasan(int $masuk, array $asing): string
    {
        return "$masuk sertifikat masuk ke akun mahasiswa."
            .($asing ? ' Tidak cocok/ditolak ('.count($asing).'): '.implode(', ', array_slice($asing, 0, 10)).'. Nama file harus NIM atau email.' : '');
    }

    /** @return array{0:int,1:string[]} jumlah tersimpan dan nama file yang ditolak */
    public static function bagikan(Lomba $lomba, array $files, string $jenis = 'peserta'): array
    {
        $peserta = DB::table('peserta')->where('lomba_id', $lomba->id)->get();
        $dikenal = $peserta->pluck('nim')->merge($peserta->pluck('email'))
            ->merge(User::where('role', 'mahasiswa')->pluck('nim'))
            ->merge(User::where('role', 'mahasiswa')->pluck('email'))
            ->filter()->map(fn ($k) => mb_strtolower($k))->flip();
        $masuk = 0;
        $penerima = [];
        $asing = [];
        $simpan = function (string $nama, string|false $isi) use ($lomba, $jenis, $dikenal, &$masuk, &$asing, &$penerima) {
            $kunci = mb_strtolower(trim(pathinfo($nama, PATHINFO_FILENAME)));
            if (! $dikenal->has($kunci) || $isi === false || ! str_starts_with($isi, '%PDF')) {
                $asing[] = $nama;

                return;
            }
            $path = 'sertifikat/'.$lomba->id.'/'.sha1($kunci).'-'.$jenis.'.pdf';
            Storage::disk('local')->put($path, $isi);
            DB::table('sertifikat')->updateOrInsert(['lomba_id' => $lomba->id, 'kunci' => $kunci, 'jenis' => $jenis], ['path' => $path]);
            $masuk++;
            $penerima[] = $kunci;
        };

        foreach ($files as $file) {
            if (strtolower($file->getClientOriginalExtension()) !== 'zip') {
                $simpan(basename($file->getClientOriginalName()), file_get_contents($file->getRealPath()));

                continue;
            }
            $zip = new \ZipArchive;
            if ($zip->open($file->getRealPath()) !== true || $zip->numFiles > 1000) {
                $asing[] = $file->getClientOriginalName();

                continue;
            }
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $info = $zip->statIndex($i);
                $nama = basename($info['name']);
                if (! str_ends_with($info['name'], '/') && ! str_starts_with($nama, '.')) {
                    $simpan($nama, $info['size'] <= 5 * 1024 * 1024 ? $zip->getFromIndex($i) : false);
                }
            }
            $zip->close();
        }

        // Pemilik bisa dikenali lewat NIM maupun email yang tercatat di data peserta.
        foreach ($peserta as $p) {
            if (in_array((string) $p->nim, $penerima, true) || in_array((string) $p->email, $penerima, true)) {
                array_push($penerima, (string) $p->nim, (string) $p->email);
            }
        }
        \App\Support\Notifier::keMahasiswa($penerima, 'Sertifikat tersedia', 'Sertifikat '.$jenis.'mu untuk "'.$lomba->judul.'" sudah bisa diunduh.', route('mahasiswa.sertifikat', [], false));

        return [$masuk, $asing];
    }
}
