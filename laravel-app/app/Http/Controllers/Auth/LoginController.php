<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login', ['kontak' => self::kontakAkama()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ], [], ['username' => 'Username atau email', 'password' => 'Kata sandi']);

        $identitas = trim($data['username']);
        $user = User::query()
            ->where('username', $identitas)
            ->orWhere('email', mb_strtolower($identitas))
            ->first();

        // Kata sandi diperiksa lebih dulu agar status akun tidak bocor ke pihak yang menebak.
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['username' => 'Username/email atau kata sandi salah.']);
        }

        if ($user->status !== 'aktif') {
            $kontak = self::kontakAkama();
            $pesan = match ($user->status) {
                'menunggu' => 'Akun Anda masih menunggu persetujuan AKAMA.',
                'ditolak' => 'Pendaftaran akun Anda ditolak.'
                    .($user->catatan_status ? ' Alasan: '.$user->catatan_status : '')
                    .' Anda dapat mendaftar ulang dengan data yang diperbaiki.',
                default => 'Akun Anda dinonaktifkan.'.($user->catatan_status ? ' Alasan: '.$user->catatan_status : ''),
            };
            if ($kontak) {
                $pesan .= ' Hubungi AKAMA: '.$kontak.'.';
            }

            throw ValidationException::withMessages(['username' => $pesan]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda berhasil keluar.');
    }

    public static function kontakAkama(): ?string
    {
        $bagian = array_filter([
            Pengaturan::ambil('kontak_email') ? 'email '.Pengaturan::ambil('kontak_email') : null,
            Pengaturan::ambil('kontak_whatsapp') ? 'WhatsApp '.Pengaturan::ambil('kontak_whatsapp') : null,
        ]);

        return $bagian ? implode(' / ', $bagian) : null;
    }
}
