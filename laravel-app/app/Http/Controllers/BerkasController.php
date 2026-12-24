<?php

namespace App\Http\Controllers;

use App\Models\Lomba;
use App\Models\LombaLampiran;
use App\Models\PostLampiran;
use App\Support\Berkas;
use Illuminate\Http\Request;

/** Satu-satunya pintu untuk berkas lomba: memeriksa status tayang sebelum berkas dikirim. */
class BerkasController extends Controller
{
    public function poster(Request $request, Lomba $lomba)
    {
        abort_unless($lomba->poster && $lomba->bisaDilihatOleh($request->user()), 404);

        return Berkas::kirim($lomba->poster);
    }

    public function lampiranLomba(Request $request, LombaLampiran $lampiran)
    {
        abort_unless($lampiran->lomba->bisaDilihatOleh($request->user()), 404);

        return Berkas::kirim($lampiran->path, $lampiran->nama_asli);
    }

    public function lampiranPost(Request $request, PostLampiran $lampiran)
    {
        $post = $lampiran->post()->withTrashed()->first();
        abort_unless($post && $lampiran->tipe === 'file' && $lampiran->path, 404);

        $user = $request->user();
        $kelola = $user && ($user->isAkama() || $user->id === $post->lomba->pic_id);
        $publik = $post->lomba->isTampil() && ! $post->disembunyikan && ! $post->trashed();
        abort_unless($publik || $kelola, 404);

        return Berkas::kirim($lampiran->path, $lampiran->judul.'.'.pathinfo($lampiran->path, PATHINFO_EXTENSION));
    }
}
