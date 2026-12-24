<?php

namespace App\Http\Controllers\Akama;

use App\Http\Controllers\Controller;
use App\Models\RiwayatTindakan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RiwayatController extends Controller
{
    public const KELOMPOK = [
        'akun' => 'Akun',
        'lomba' => 'Lomba',
        'post' => 'Post',
    ];

    public function index(Request $request): View
    {
        $query = RiwayatTindakan::query()->with('pelaku')->orderByDesc('id');

        $kelompok = $request->query('kelompok');
        if (array_key_exists((string) $kelompok, self::KELOMPOK)) {
            $query->where('aksi', 'like', $kelompok.'.%');
        }
        if ($cari = trim((string) $request->query('cari'))) {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $cari).'%';
            $query->where('keterangan', 'like', $like);
        }

        return view('akama.riwayat', [
            'riwayat' => $query->paginate(30)->withQueryString(),
            'kelompok' => $kelompok,
            'cari' => $cari,
        ]);
    }
}
