<?php

namespace App\Http\Controllers\Akama;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Notifier;
use App\Support\Riwayat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PicController extends Controller
{
    private function pic(User $user): User
    {
        abort_unless($user->role === 'pic', 404);

        return $user;
    }

    public function index(Request $request): View
    {
        $dasar = User::query()->where('role', 'pic');
        $hitung = (clone $dasar)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $status = $request->query('status');
        if (! in_array($status, ['menunggu', 'aktif', 'ditolak', 'nonaktif', 'semua'], true)) {
            $status = ($hitung['menunggu'] ?? 0) > 0 ? 'menunggu' : 'semua';
        }

        $query = (clone $dasar)->withCount('lomba')->orderByRaw("case status when 'menunggu' then 0 else 1 end")->orderByDesc('created_at');
        if ($status !== 'semua') {
            $query->where('status', $status);
        }
        if ($cari = trim((string) $request->query('cari'))) {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $cari).'%';
            $query->where(fn ($q) => $q->where('nama', 'like', $like)->orWhere('email', 'like', $like)
                ->orWhere('organisasi', 'like', $like)->orWhere('username', 'like', $like));
        }

        return view('akama.pic.index', [
            'daftar' => $query->paginate(15)->withQueryString(),
            'status' => $status,
            'cari' => $cari,
            'hitung' => $hitung,
        ]);
    }

    public function setujui(User $user): RedirectResponse
    {
        $this->pic($user);
        abort_unless(in_array($user->status, ['menunggu'], true), 422);

        $user->update(['status' => 'aktif', 'catatan_status' => null]);
        Riwayat::catat('akun.setujui', $user, 'Akun PIC '.$user->nama.' ('.$user->organisasi.') disetujui.');
        Notifier::ke($user, 'Akun disetujui', 'Akun PIC Anda telah disetujui AKAMA. Silakan ajukan lomba.', route('pic.lomba.create', [], false));

        return back()->with('success', 'Akun '.$user->nama.' disetujui. Beri tahu yang bersangkutan lewat WhatsApp/email agar dapat login.');
    }

    public function tolak(Request $request, User $user): RedirectResponse
    {
        $this->pic($user);
        abort_unless($user->status === 'menunggu', 422);
        $data = $request->validate(['catatan' => ['required', 'string', 'max:500']], [], ['catatan' => 'Alasan penolakan']);

        $user->update(['status' => 'ditolak', 'catatan_status' => $data['catatan']]);
        Riwayat::catat('akun.tolak', $user, 'Akun PIC '.$user->nama.' ditolak: '.$data['catatan']);

        return back()->with('success', 'Permintaan akun ditolak. Yang bersangkutan dapat mendaftar ulang dengan data yang diperbaiki.');
    }

    public function nonaktifkan(Request $request, User $user): RedirectResponse
    {
        $this->pic($user);
        abort_unless($user->status === 'aktif', 422);
        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:500']]);

        $user->update(['status' => 'nonaktif', 'catatan_status' => $data['catatan'] ?? null]);
        Riwayat::catat('akun.nonaktifkan', $user, 'Akun PIC '.$user->nama.' dinonaktifkan.'.(! empty($data['catatan']) ? ' Alasan: '.$data['catatan'] : ''));

        return back()->with('success', 'Akun dinonaktifkan. Lomba miliknya tetap tampil; Anda dapat memindahkan kepemilikannya bila perlu.');
    }

    public function aktifkan(User $user): RedirectResponse
    {
        $this->pic($user);
        abort_unless($user->status === 'nonaktif', 422);

        $user->update(['status' => 'aktif', 'catatan_status' => null]);
        Riwayat::catat('akun.aktifkan', $user, 'Akun PIC '.$user->nama.' diaktifkan kembali.');

        return back()->with('success', 'Akun diaktifkan kembali.');
    }
}
