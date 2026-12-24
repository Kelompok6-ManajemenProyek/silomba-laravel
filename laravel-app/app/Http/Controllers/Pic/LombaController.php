<?php

namespace App\Http\Controllers\Pic;

use App\Http\Controllers\Concerns\MengelolaLomba;
use App\Http\Controllers\Controller;
use App\Models\Lomba;
use App\Support\Notifier;
use App\Support\Riwayat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LombaController extends Controller
{
    use MengelolaLomba;

    private function milik(Request $request, Lomba $lomba): Lomba
    {
        abort_unless($lomba->pic_id === $request->user()->id, 404);

        return $lomba;
    }

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $query = Lomba::query()->where('pic_id', $request->user()->id)->orderByDesc('created_at');
        if (array_key_exists((string) $status, Lomba::STATUS)) {
            $query->where('status', $status);
        }

        return view('pic.lomba.index', [
            'lomba' => $query->paginate(10)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('pic.lomba.create', ['tingkatList' => self::TINGKAT]);
    }

    public function store(Request $request): RedirectResponse
    {
        $rules = $this->aturanLomba(false);
        unset($rules['link_pendaftaran'], $rules['link_panduan'], $rules['kontak_person']);
        $data = $request->validate($rules, $this->pesanLomba());

        $lomba = DB::transaction(function () use ($request, $data) {
            $lomba = new Lomba($this->atributIsi($data));
            $lomba->pic_id = $request->user()->id;
            $lomba->status = 'menunggu';
            $lomba->save();
            $this->simpanBerkasLomba($request, $lomba);
            $lomba->save();

            return $lomba;
        });

        Riwayat::catat('lomba.ajukan', $lomba, 'Pengajuan lomba "'.$lomba->judul.'".');
        Notifier::keAkama(
            'Pengajuan lomba baru',
            $request->user()->nama.' mengajukan lomba "'.$lomba->judul.'".',
            route('akama.lomba.show', $lomba, false)
        );

        return redirect()->route('pic.lomba.show', $lomba)
            ->with('success', 'Pengajuan terkirim. AKAMA akan memverifikasi lomba Anda.');
    }

    public function show(Request $request, Lomba $lomba): View
    {
        $this->milik($request, $lomba);

        return view('pic.lomba.show', [
            'lomba' => $lomba->load(['lampiran']),
            'posts' => $lomba->posts()->withCount('items')->with('lampiran')->orderByDesc('created_at')->get(),
            'alasanBelumSelesai' => $lomba->bisaDitandaiSelesai(),
            'kondisiPengumuman' => $lomba->kondisiPengumuman(),
        ]);
    }

    public function edit(Request $request, Lomba $lomba): View
    {
        $this->milik($request, $lomba);

        return view('pic.lomba.edit', [
            'lomba' => $lomba->load('lampiran'),
            'tingkatList' => self::TINGKAT,
            'butuhLink' => $this->statusButuhLink($lomba),
        ]);
    }

    public function update(Request $request, Lomba $lomba): RedirectResponse
    {
        $this->milik($request, $lomba);

        if ($galat = $this->bentrokVersi($request, $lomba)) {
            return back()->withInput()->withErrors(['versi' => $galat]);
        }

        $butuhLink = $this->statusButuhLink($lomba);
        $rules = $this->aturanLomba($butuhLink);
        if (! $butuhLink) {
            unset($rules['link_pendaftaran'], $rules['link_panduan'], $rules['kontak_person']);
        }
        $data = $request->validate($rules, $this->pesanLomba());

        $lama = $lomba->only(array_keys(Lomba::FIELD_ISI));
        $statusLama = $lomba->status;

        $berkas = DB::transaction(function () use ($request, $lomba, $data) {
            $lomba->fill($this->atributIsi($data));
            $berkas = $this->simpanBerkasLomba($request, $lomba);
            $lomba->save();

            return $berkas;
        });

        $lomba->refresh();
        $ubah = $this->bandingkan($lama, $lomba->only(array_keys(Lomba::FIELD_ISI)));
        $this->laporkanPerubahan($lomba, $request->user(), $ubah, $berkas);

        $pesan = 'Perubahan disimpan.';
        if ($statusLama === 'ditolak') {
            $lomba->update(['status' => 'menunggu', 'catatan_verifikasi' => null]);
            Riwayat::catat('lomba.ajukan_ulang', $lomba, 'Pengajuan "'.$lomba->judul.'" diajukan ulang setelah perbaikan.');
            Notifier::keAkama('Pengajuan diajukan ulang', 'PIC memperbaiki pengajuan "'.$lomba->judul.'".', route('akama.lomba.show', $lomba, false));
            $pesan = 'Pengajuan diperbaiki dan dikirim ulang ke AKAMA.';
        } elseif ($statusLama === 'disetujui') {
            $lomba->update(['status' => 'siap_publikasi']);
            Riwayat::catat('lomba.lengkapi', $lomba, 'Lomba "'.$lomba->judul.'" dilengkapi dan siap dipublikasikan.');
            Notifier::keAkama('Lomba siap dipublikasikan', '"'.$lomba->judul.'" sudah dilengkapi PIC.', route('akama.lomba.show', $lomba, false));
            $pesan = 'Informasi dilengkapi. Menunggu AKAMA mempublikasikan lomba Anda.';
        }

        return redirect()->route('pic.lomba.show', $lomba)->with('success', $pesan);
    }

    public function selesai(Request $request, Lomba $lomba): RedirectResponse
    {
        $this->milik($request, $lomba);

        if ($alasan = $lomba->bisaDitandaiSelesai()) {
            return back()->with('error', $alasan);
        }

        $lomba->update(['status' => 'selesai', 'selesai_at' => now()]);
        Riwayat::catat('lomba.selesai', $lomba, 'Lomba "'.$lomba->judul.'" ditandai selesai oleh PIC.');
        Notifier::keAkama('Lomba ditandai selesai', '"'.$lomba->judul.'" ditandai selesai oleh '.$request->user()->nama.'.', route('akama.lomba.show', $lomba, false));

        return back()->with('success', 'Lomba ditandai selesai. Anda masih dapat menambah post, misalnya sertifikat.');
    }

}
