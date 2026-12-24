<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Notifier;
use App\Support\Riwayat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register', ['kontak' => LoginController::kontakAkama()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $username = trim((string) $request->input('username'));
        $email = mb_strtolower(trim((string) $request->input('email')));

        // Akun PIC yang ditolak boleh mendaftar ulang memakai akun yang sama (username dan email harus cocok).
        $ulang = User::query()
            ->where('role', 'pic')->where('status', 'ditolak')
            ->where('username', $username)->where('email', $email)
            ->first();

        $data = $request->merge(['email' => $email, 'username' => $username])->validate([
            'nama' => ['required', 'string', 'max:150'],
            'username' => [
                'required', 'string', 'min:4', 'max:50', 'regex:/^[A-Za-z0-9_.-]+$/',
                Rule::unique('users', 'username')->ignore($ulang?->id),
            ],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($ulang?->id)],
            'no_whatsapp' => ['required', 'string', 'max:25', 'regex:/^(\+62|62|0)8[0-9]{7,13}$/'],
            'organisasi' => ['required', 'string', 'max:200'],
            'alasan' => ['required', 'string', 'max:1000'],
            'nim' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'persetujuan' => ['accepted'],
        ], [
            'no_whatsapp.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890 atau +6281234567890.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.',
            'persetujuan.accepted' => 'Anda harus menyetujui pernyataan pendaftaran.',
        ], ['persetujuan' => 'Pernyataan', 'nama' => 'Nama lengkap']);

        $atribut = [
            'nama' => $data['nama'],
            'username' => $data['username'],
            'email' => $data['email'],
            'no_whatsapp' => preg_replace('/\s+/', '', $data['no_whatsapp']),
            'organisasi' => $data['organisasi'],
            'alasan' => $data['alasan'],
            'nim' => ($data['nim'] ?? null) ?: null,
            'password' => $data['password'],
            'status' => 'menunggu',
            'catatan_status' => null,
        ];

        if ($ulang) {
            $ulang->fill($atribut)->save();
            $user = $ulang;
            $aksi = 'akun.daftar_ulang';
        } else {
            // role dan status ditentukan sistem, bukan dari form.
            $user = User::create($atribut + ['role' => 'pic']);
            $aksi = 'akun.daftar';
        }

        Riwayat::catat($aksi, $user, 'Permintaan akun PIC dari '.$user->nama.' ('.$user->organisasi.')', null, $user->id);
        Notifier::keAkama(
            'Permintaan akun PIC baru',
            $user->nama.' ('.$user->organisasi.') meminta akun PIC.',
            route('akama.pic.index', ['status' => 'menunggu'], false)
        );

        $pesan = 'Pendaftaran terkirim. Akun Anda akan aktif setelah disetujui AKAMA.';
        if ($kontak = LoginController::kontakAkama()) {
            $pesan .= ' Untuk mempercepat, hubungi AKAMA: '.$kontak.'.';
        }

        return redirect()->route('login')->with('success', $pesan);
    }
}
