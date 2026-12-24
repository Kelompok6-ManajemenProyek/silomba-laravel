<?php

namespace App\Http\Controllers\Akama;

use App\Http\Controllers\Controller;
use App\Models\Lomba;
use App\Models\LombaPost;
use App\Support\Notifier;
use App\Support\Riwayat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(Request $request): View
    {
        $query = LombaPost::query()->with(['lomba.pic'])->withCount('items')->orderByDesc('created_at');

        $tampil = $request->query('tampil');
        if ($request->boolean('tinjau')) {
            $tampil = 'tinjau';
        }
        match ($tampil) {
            'tersembunyi' => $query->where('disembunyikan', true),
            'tinjau' => $query->where('tinjau_diminta', true),
            'terhapus' => $query->onlyTrashed(),
            default => $query->withTrashed(),
        };

        if ($jenis = $request->query('jenis')) {
            if (array_key_exists($jenis, LombaPost::JENIS)) {
                $query->where('jenis', $jenis);
            }
        }
        if ($lombaId = (int) $request->query('lomba_id')) {
            $query->where('lomba_id', $lombaId);
        }
        if ($cari = trim((string) $request->query('cari'))) {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $cari).'%';
            $query->where('judul', 'like', $like);
        }

        return view('akama.post.index', [
            'posts' => $query->paginate(15)->withQueryString(),
            'tampil' => $tampil,
            'jenis' => $jenis,
            'lombaFilter' => $lombaId ? Lomba::query()->find($lombaId) : null,
            'cari' => $cari,
            'jumlahTinjau' => LombaPost::query()->where('tinjau_diminta', true)->count(),
        ]);
    }

    public function sembunyikan(Request $request, LombaPost $post): RedirectResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:500']], [], ['alasan' => 'Alasan']);

        $post->update([
            'disembunyikan' => true,
            'alasan_disembunyikan' => $data['alasan'],
            'disembunyikan_oleh' => $request->user()->id,
            'disembunyikan_at' => now(),
            'tinjau_diminta' => false,
        ]);
        Riwayat::catat('post.sembunyikan', $post, 'Post "'.$post->judul.'" ('.$post->lomba->judul.') disembunyikan: '.$data['alasan']);
        Notifier::ke(
            $post->lomba->pic_id,
            'Post disembunyikan AKAMA',
            'Post "'.$post->judul.'" disembunyikan. Alasan: '.$data['alasan'].' Perbaiki post lalu tekan "Minta tinjau ulang".',
            route('pic.post.edit', $post, false)
        );

        return back()->with('success', 'Post disembunyikan dari publik.');
    }

    public function pulihkan(Request $request, LombaPost $post): RedirectResponse
    {
        $post->update([
            'disembunyikan' => false, 'alasan_disembunyikan' => null, 'disembunyikan_oleh' => null,
            'disembunyikan_at' => null, 'tinjau_diminta' => false,
            'jawaban_tinjau' => $request->input('jawaban') ? mb_substr((string) $request->input('jawaban'), 0, 500) : null,
        ]);
        Riwayat::catat('post.pulihkan', $post, 'Post "'.$post->judul.'" ('.$post->lomba->judul.') dipulihkan.');
        Notifier::ke($post->lomba->pic_id, 'Post dipulihkan', 'Post "'.$post->judul.'" kembali tampil untuk publik.', route('pic.lomba.show', $post->lomba_id, false));

        return back()->with('success', 'Post dipulihkan.');
    }

    public function tolakTinjau(Request $request, LombaPost $post): RedirectResponse
    {
        abort_unless($post->tinjau_diminta, 422);
        $data = $request->validate(['jawaban' => ['required', 'string', 'max:500']], [], ['jawaban' => 'Alasan penolakan']);

        $post->update(['tinjau_diminta' => false, 'jawaban_tinjau' => $data['jawaban']]);
        Riwayat::catat('post.tolak_tinjau', $post, 'Tinjau ulang post "'.$post->judul.'" ditolak: '.$data['jawaban']);
        Notifier::ke($post->lomba->pic_id, 'Tinjau ulang ditolak', 'Post "'.$post->judul.'" tetap disembunyikan. Alasan: '.$data['jawaban'], route('pic.post.edit', $post, false));

        return back()->with('success', 'Permintaan tinjau ulang ditolak.');
    }
}
