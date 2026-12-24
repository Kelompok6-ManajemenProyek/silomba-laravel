<?php

namespace App\Http\Controllers\Akama;

use App\Http\Controllers\Concerns\MengelolaLomba;
use App\Http\Controllers\Controller;
use App\Models\Lomba;
use App\Models\RiwayatTindakan;
use App\Models\User;
use App\Support\Berkas;
use App\Support\Notifier;
use App\Support\Riwayat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LombaController extends Controller
{
    use MengelolaLomba;

    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'perlu');
        $query = Lomba::query()->with('pic')->withCount('posts');

        match (true) {
            $tab === 'perlu' => $query->whereIn('status', ['menunggu', 'siap_publikasi'])->orderBy('updated_at'),
            $tab === 'disembunyikan' => $query->where('disembunyikan', true)->orderByDesc('updated_at'),
            array_key_exists((string) $tab, Lomba::STATUS) => $query->where('status', $tab)->orderByDesc('updated_at'),
            default => $query->orderByDesc('created_at'),
        };

        if ($cari = trim((string) $request->query('cari'))) {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $cari).'%';
            $query->where(fn ($q) => $q->where('judul', 'like', $like)->orWhere('penyelenggara', 'like', $like));
        }

        $hitung = Lomba::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('akama.lomba.index', [
            'lomba' => $query->paginate(12)->withQueryString(),
            'tab' => $tab,
            'cari' => $cari,
            'hitung' => $hitung,
            'perlu' => ($hitung['menunggu'] ?? 0) + ($hitung['siap_publikasi'] ?? 0),
            'disembunyikan' => Lomba::query()->where('disembunyikan', true)->count(),
        ]);
    }

    public function show(Lomba $lomba): View
    {
        return view('akama.lomba.show', [
            'lomba' => $lomba->load(['pic', 'lampiran']),
            'posts' => $lomba->posts()->withTrashed()->withCount('items')->orderByDesc('created_at')->get(),
            'riwayat' => RiwayatTindakan::query()->with('pelaku')
                ->where('objek_tipe', 'Lomba')->where('objek_id', $lomba->id)->orderByDesc('id')->limit(15)->get(),
            'picAktif' => User::query()->where('role', 'pic')->where('status', 'aktif')->where('id', '!=', $lomba->pic_id)->orderBy('nama')->get(['id', 'nama', 'organisasi']),
            'kondisiPengumuman' => $lomba->kondisiPengumuman(),
        ]);
    }

    public function edit(Lomba $lomba): View
    {
        return view('akama.lomba.edit', [
            'lomba' => $lomba->load('lampiran'),
            'tingkatList' => self::TINGKAT,
            'butuhLink' => $this->statusButuhLink($lomba),
        ]);
    }

    public function update(Request $request, Lomba $lomba): RedirectResponse
    {
        if ($galat = $this->bentrokVersi($request, $lomba)) {
            return back()->withInput()->withErrors(['versi' => $galat]);
        }

        // AKAMA boleh menyimpan walau link belum lengkap (misalnya mengoreksi salah ketik pada pengajuan).
        $rules = $this->aturanLomba(false);
        $data = $request->validate($rules, $this->pesanLomba());

        $lama = $lomba->only(array_keys(Lomba::FIELD_ISI));
        $berkas = DB::transaction(function () use ($request, $lomba, $data) {
            $lomba->fill($this->atributIsi($data));
            $berkas = $this->simpanBerkasLomba($request, $lomba);
            $lomba->save();

            return $berkas;
        });

        $lomba->refresh();
        $ubah = $this->bandingkan($lama, $lomba->only(array_keys(Lomba::FIELD_ISI)));
        $this->laporkanPerubahan($lomba, $request->user(), $ubah, $berkas);

        return redirect()->route('akama.lomba.show', $lomba)->with('success', $ubah || $berkas ? 'Perubahan disimpan dan dicatat di riwayat.' : 'Tidak ada perubahan.');
    }

    public function setujui(Lomba $lomba): RedirectResponse
    {
        abort_unless($lomba->status === 'menunggu', 422);

        $lomba->update(['status' => 'disetujui', 'catatan_verifikasi' => null]);
        Riwayat::catat('lomba.setujui', $lomba, 'Pengajuan "'.$lomba->judul.'" disetujui.');
        Notifier::ke($lomba->pic_id, 'Pengajuan disetujui', 'Pengajuan "'.$lomba->judul.'" disetujui. Lengkapi link pendaftaran dan kontak person.', route('pic.lomba.edit', $lomba, false));

        return back()->with('success', 'Pengajuan disetujui. PIC diminta melengkapi informasi.');
    }

    public function tolak(Request $request, Lomba $lomba): RedirectResponse
    {
        abort_unless($lomba->status === 'menunggu', 422);
        $data = $request->validate(['catatan' => ['required', 'string', 'max:1000']], [], ['catatan' => 'Catatan penolakan']);

        $lomba->update(['status' => 'ditolak', 'catatan_verifikasi' => $data['catatan']]);
        Riwayat::catat('lomba.tolak', $lomba, 'Pengajuan "'.$lomba->judul.'" ditolak: '.$data['catatan']);
        Notifier::ke($lomba->pic_id, 'Pengajuan ditolak', 'Pengajuan "'.$lomba->judul.'" ditolak. Catatan: '.$data['catatan'], route('pic.lomba.edit', $lomba, false));

        return back()->with('success', 'Pengajuan ditolak dan PIC diberi tahu.');
    }

    public function publikasi(Lomba $lomba): RedirectResponse
    {
        abort_unless($lomba->status === 'siap_publikasi', 422);

        $lomba->update(['status' => 'dipublikasikan', 'dipublikasikan_at' => now()]);
        Notifier::keMahasiswa(null, 'Lomba baru', '"'.$lomba->judul.'" sudah dibuka. Lihat persyaratan dan jadwalnya.', route('lomba.show', $lomba, false));
        Riwayat::catat('lomba.publikasi', $lomba, 'Lomba "'.$lomba->judul.'" dipublikasikan.');
        Notifier::ke($lomba->pic_id, 'Lomba dipublikasikan', '"'.$lomba->judul.'" kini tampil untuk publik.', route('pic.lomba.show', $lomba, false));

        return back()->with('success', 'Lomba dipublikasikan dan tampil di halaman publik.');
    }

    public function bukaKembali(Lomba $lomba): RedirectResponse
    {
        abort_unless($lomba->status === 'selesai', 422);

        $lomba->update(['status' => 'dipublikasikan', 'selesai_at' => null]);
        Riwayat::catat('lomba.buka_kembali', $lomba, 'Status lomba "'.$lomba->judul.'" dikoreksi dari selesai menjadi dipublikasikan.');
        Notifier::ke($lomba->pic_id, 'Lomba dibuka kembali', 'AKAMA membuka kembali "'.$lomba->judul.'". Lengkapi data lalu tandai selesai kembali.', route('pic.lomba.show', $lomba, false));

        return back()->with('success', 'Lomba dibuka kembali (status: dipublikasikan).');
    }

    public function sembunyikan(Request $request, Lomba $lomba): RedirectResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:500']], [], ['alasan' => 'Alasan']);

        $lomba->update(['disembunyikan' => true, 'alasan_disembunyikan' => $data['alasan'], 'disembunyikan_oleh' => $request->user()->id]);
        Riwayat::catat('lomba.sembunyikan', $lomba, 'Lomba "'.$lomba->judul.'" disembunyikan: '.$data['alasan']);
        Notifier::ke($lomba->pic_id, 'Lomba disembunyikan', '"'.$lomba->judul.'" disembunyikan AKAMA. Alasan: '.$data['alasan'], route('pic.lomba.show', $lomba, false));

        return back()->with('success', 'Lomba disembunyikan dari publik.');
    }

    public function pulihkan(Lomba $lomba): RedirectResponse
    {
        $lomba->update(['disembunyikan' => false, 'alasan_disembunyikan' => null, 'disembunyikan_oleh' => null]);
        Riwayat::catat('lomba.pulihkan', $lomba, 'Lomba "'.$lomba->judul.'" dipulihkan ke publik.');
        Notifier::ke($lomba->pic_id, 'Lomba dipulihkan', '"'.$lomba->judul.'" kembali tampil untuk publik.', route('pic.lomba.show', $lomba, false));

        return back()->with('success', 'Lomba dipulihkan.');
    }

    public function pindahPemilik(Request $request, Lomba $lomba): RedirectResponse
    {
        $data = $request->validate(['pic_id' => ['required', 'integer']], [], ['pic_id' => 'PIC tujuan']);
        $baru = User::query()->where('role', 'pic')->where('status', 'aktif')->findOrFail($data['pic_id']);
        $lama = $lomba->pic;

        $lomba->update(['pic_id' => $baru->id]);
        Riwayat::catat('lomba.pindah_pemilik', $lomba, 'Kepemilikan "'.$lomba->judul.'" dipindahkan dari '.$lama?->nama.' ke '.$baru->nama.'.');
        Notifier::ke($baru, 'Anda ditunjuk sebagai PIC lomba', 'AKAMA memindahkan pengelolaan "'.$lomba->judul.'" kepada Anda.', route('pic.lomba.show', $lomba, false));
        Notifier::ke($lama, 'Kepemilikan lomba dipindahkan', 'Pengelolaan "'.$lomba->judul.'" dipindahkan ke PIC lain oleh AKAMA.');

        return back()->with('success', 'Kepemilikan lomba dipindahkan ke '.$baru->nama.'.');
    }

    public function destroy(Lomba $lomba): RedirectResponse
    {
        // Lomba yang pernah tayang cukup disembunyikan agar riwayat dan arsipnya tetap ada.
        abort_unless(in_array($lomba->status, ['menunggu', 'ditolak'], true), 422);

        $judul = $lomba->judul;
        $pic = $lomba->pic_id;
        Berkas::hapus($lomba->poster);
        foreach ($lomba->lampiran as $lampiran) {
            Berkas::hapus($lampiran->path);
        }
        Riwayat::catat('lomba.hapus', $lomba, 'Pengajuan "'.$judul.'" dihapus permanen oleh AKAMA.');
        $lomba->delete();
        Notifier::ke($pic, 'Pengajuan dihapus', 'Pengajuan "'.$judul.'" dihapus oleh AKAMA.');

        return redirect()->route('akama.lomba.index')->with('success', 'Pengajuan dihapus permanen.');
    }
}
