<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Lomba;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LombaController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari'));
        $kategori = trim((string) $request->query('kategori'));
        $hariIni = today()->toDateString();

        $dasar = Lomba::query()->tampil();

        $fase = $request->query('fase');
        if (! in_array($fase, ['dibuka', 'berlangsung', 'selesai', 'semua'], true)) {
            $adaDibuka = (clone $dasar)->where('status', 'dipublikasikan')->where('deadline_pendaftaran', '>=', $hariIni)->exists();
            $fase = $adaDibuka ? 'dibuka' : 'semua';
        }

        $hitung = [
            'dibuka' => (clone $dasar)->where('status', 'dipublikasikan')->where('deadline_pendaftaran', '>=', $hariIni)->count(),
            'berlangsung' => (clone $dasar)->where('status', 'dipublikasikan')->where('deadline_pendaftaran', '<', $hariIni)->count(),
            'selesai' => (clone $dasar)->where('status', 'selesai')->count(),
        ];
        $hitung['semua'] = array_sum($hitung);

        $query = clone $dasar;
        match ($fase) {
            'dibuka' => $query->where('status', 'dipublikasikan')->where('deadline_pendaftaran', '>=', $hariIni)->orderBy('deadline_pendaftaran'),
            'berlangsung' => $query->where('status', 'dipublikasikan')->where('deadline_pendaftaran', '<', $hariIni)->orderByDesc('deadline_pendaftaran'),
            'selesai' => $query->where('status', 'selesai')->orderByDesc('tanggal_selesai'),
            default => $query->orderByDesc('tanggal_mulai'),
        };

        if ($cari !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $cari).'%';
            $query->where(fn ($q) => $q->where('judul', 'like', $like)->orWhere('penyelenggara', 'like', $like));
        }
        if ($kategori !== '') {
            $query->where('kategori', $kategori);
        }

        return view('public.index', [
            'lomba' => $query->paginate(9)->withQueryString(),
            'kategoriList' => Lomba::query()->tampil()->whereNotNull('kategori')->where('kategori', '!=', '')
                ->distinct()->orderBy('kategori')->pluck('kategori'),
            'fase' => $fase,
            'hitung' => $hitung,
            'cari' => $cari,
            'kategori' => $kategori,
        ]);
    }

    public function show(Request $request, Lomba $lomba): View
    {
        abort_unless($lomba->bisaDilihatOleh($request->user()), 404);

        $lomba->load(['lampiran', 'pic']);
        $posts = $lomba->posts()->publik()->with(['items', 'lampiran'])
            ->orderByDesc('created_at')->orderByDesc('id')->get();

        return view('public.show', [
            'lomba' => $lomba,
            'posts' => $posts,
            'pratinjau' => ! $lomba->isTampil(),
            'kondisiPengumuman' => $lomba->kondisiPengumuman(),
            'postHasil' => $posts->firstWhere('jenis', 'hasil_seleksi'),
        ]);
    }
}
