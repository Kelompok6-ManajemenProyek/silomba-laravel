<?php

namespace App\Http\Controllers;

use App\Models\Lomba;
use App\Models\LombaPost;
use App\Models\Notifikasi;
use App\Models\User;
use App\Support\Pemeliharaan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        if ($request->user()->role === 'mahasiswa') {
            return redirect()->route('mahasiswa.lomba');
        }

        Pemeliharaan::jalankanBerkala();

        return $request->user()->isAkama() ? $this->akama() : $this->pic($request->user());
    }

    private function pic(User $user): View
    {
        $milik = Lomba::query()->where('pic_id', $user->id);
        $hitung = fn (string $status) => (clone $milik)->where('status', $status)->count();

        $stats = [
            'total' => (clone $milik)->count(),
            'menunggu' => $hitung('menunggu'),
            'lengkapi' => $hitung('disetujui') + $hitung('ditolak'),
            'tayang' => $hitung('dipublikasikan'),
            'selesai' => $hitung('selesai'),
            'notifikasi' => Notifikasi::query()->where('user_id', $user->id)->whereNull('dibaca_at')->count(),
        ];

        $perluTindakan = [];
        foreach ((clone $milik)->whereIn('status', ['ditolak', 'disetujui', 'dipublikasikan'])->orderBy('deadline_pendaftaran')->get() as $lomba) {
            if ($lomba->status === 'ditolak') {
                $perluTindakan[] = [$lomba, 'Pengajuan ditolak — perbaiki dan ajukan ulang', route('pic.lomba.edit', $lomba)];
            } elseif ($lomba->status === 'disetujui') {
                $perluTindakan[] = [$lomba, 'Disetujui — lengkapi link pendaftaran dan kontak', route('pic.lomba.edit', $lomba)];
            } elseif ($lomba->bisaDitandaiSelesai() === null) {
                $perluTindakan[] = [$lomba, 'Sudah melewati tanggal selesai — siap ditandai selesai', route('pic.lomba.show', $lomba)];
            } elseif (today()->gt($lomba->tanggal_selesai) && ! \Illuminate\Support\Facades\DB::table('peserta')->where('lomba_id', $lomba->id)->exists()) {
                $perluTindakan[] = [$lomba, 'Unggah daftar peserta lolos sebelum menandai selesai', route('pic.lomba.show', $lomba)];
            }
        }
        $tersembunyi = LombaPost::query()
            ->whereHas('lomba', fn ($q) => $q->where('pic_id', $user->id))
            ->where('disembunyikan', true)->where('tinjau_diminta', false)
            ->with('lomba')->get();
        foreach ($tersembunyi as $post) {
            $perluTindakan[] = [$post->lomba, 'Post "'.$post->judul.'" disembunyikan AKAMA — perbaiki lalu minta tinjau ulang', route('pic.post.edit', $post)];
        }

        return view('pic.dashboard', [
            'stats' => $stats,
            'perluTindakan' => $perluTindakan,
            'terbaru' => (clone $milik)->orderByDesc('created_at')->limit(6)->get(),
        ]);
    }

    private function akama(): View
    {
        $stats = [
            'akun' => User::query()->where('role', 'pic')->where('status', 'menunggu')->count(),
            'pengajuan' => Lomba::query()->where('status', 'menunggu')->count(),
            'siap' => Lomba::query()->where('status', 'siap_publikasi')->count(),
            'tayang' => Lomba::query()->tampil()->count(),
            'tinjau' => LombaPost::query()->where('tinjau_diminta', true)->count(),
            'laporan' => LombaPost::query()->whereIn('jenis', ['hasil_seleksi', 'pemenang'])
                ->where('created_at', '>=', now()->subDays(7))->count(),
        ];

        $terlambat = Lomba::query()->tampil()->whereNotNull('tanggal_pengumuman')
            ->whereDate('tanggal_pengumuman', '<', today())->with('pic')->get()
            ->filter(fn (Lomba $l) => $l->kondisiPengumuman() === 'terlambat');

        return view('akama.dashboard', [
            'stats' => $stats,
            'perluTindakan' => Lomba::query()->whereIn('status', ['menunggu', 'siap_publikasi'])->with('pic')->orderBy('updated_at')->limit(8)->get(),
            'laporanTerbaru' => LombaPost::query()->whereIn('jenis', ['hasil_seleksi', 'pemenang'])
                ->where('disembunyikan', false)->with('lomba.pic')->withCount('items')->latest()->limit(6)->get(),
            'terlambat' => $terlambat,
        ]);
    }
}
