<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifikasi = Notifikasi::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->paginate(20);

        return view('account.notifications', compact('notifikasi'));
    }

    public function baca(Request $request, Notifikasi $notifikasi): RedirectResponse
    {
        abort_unless($notifikasi->user_id === $request->user()->id, 404);
        $notifikasi->update(['dibaca_at' => now()]);

        // Membuka tautan notifikasi sekaligus menandainya dibaca.
        if ($request->boolean('buka') && $notifikasi->tautan) {
            return redirect($notifikasi->tautan);
        }

        return back();
    }

    public function bacaSemua(Request $request): RedirectResponse
    {
        Notifikasi::query()->where('user_id', $request->user()->id)->whereNull('dibaca_at')
            ->update(['dibaca_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai dibaca.');
    }
}
