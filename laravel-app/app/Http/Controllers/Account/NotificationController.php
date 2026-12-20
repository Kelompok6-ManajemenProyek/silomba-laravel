<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = DB::table('notifikasi')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get();

        return view('account.notifications.index', compact('notifications'));
    }

    public function markRead(Request $request, int $notificationId): RedirectResponse
    {
        DB::table('notifikasi')
            ->where('id', $notificationId)
            ->where('user_id', $request->user()->id)
            ->whereNull('dibaca_at')
            ->update(['dibaca_at' => now()]);

        return redirect()
            ->route('notifications.index')
            ->with('success', 'Notifikasi diperbarui.');
    }
}
