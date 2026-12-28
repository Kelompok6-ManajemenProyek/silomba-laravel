<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Support\Berkas;
use App\Support\Riwayat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        switch ($request->input('action')) {
            case 'profile':
                $rules = [
                    'nama' => ['required', 'string', 'max:150'],
                    'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
                    'no_whatsapp' => ['required', 'string', 'max:25', 'regex:/^(\+62|62|0)8[0-9]{7,13}$/'],
                ];
                if ($user->role === 'mahasiswa') {
                    // NIM dan email dikunci: dipakai untuk mencocokkan sertifikat.
                    $data = $request->validate([
                        'nama' => $rules['nama'],
                        'no_whatsapp' => ['nullable', 'string', 'max:25', 'regex:/^(\+62|62|0)8[0-9]{7,13}$/'],
                    ], ['no_whatsapp.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.']);
                    $user->fill($data)->save();

                    return back()->with('success', 'Profil berhasil diperbarui.');
                }
                if ($user->isPic()) {
                    $rules += [
                        'organisasi' => ['required', 'string', 'max:200'],
                        'nim' => ['nullable', 'string', 'max:30'],
                    ];
                }
                $data = $request->validate($rules, [
                    'no_whatsapp.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
                ], ['nama' => 'Nama lengkap']);

                $data['email'] = mb_strtolower($data['email']);
                $data['no_whatsapp'] = preg_replace('/\s+/', '', $data['no_whatsapp']);
                $user->fill($data)->save();

                return back()->with('success', 'Profil berhasil diperbarui.');

            case 'password':
                $data = $request->validate([
                    'current_password' => ['required', 'string'],
                    'new_password' => ['required', 'string', 'min:8'],
                    'confirm_password' => ['required', 'same:new_password'],
                ], [
                    'confirm_password.same' => 'Konfirmasi kata sandi tidak sama.',
                ], ['current_password' => 'Kata sandi saat ini', 'new_password' => 'Kata sandi baru', 'confirm_password' => 'Konfirmasi kata sandi']);

                if (! Hash::check($data['current_password'], $user->password)) {
                    return back()->withErrors(['current_password' => 'Kata sandi saat ini salah.']);
                }
                $user->password = $data['new_password'];
                $user->save();
                Riwayat::catat('akun.ganti_sandi', $user, 'Kata sandi diubah oleh pemilik akun.');

                return back()->with('success', 'Kata sandi berhasil diubah.');

            case 'photo':
                $request->validate([
                    'foto' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
                ], [
                    'foto.max' => 'Ukuran foto maksimal 2 MB.',
                    'foto.mimes' => 'Foto harus berformat JPG atau PNG.',
                ]);

                $lama = $user->foto;
                $baru = Berkas::simpan($request->file('foto'), 'profil');
                $user->foto = $baru['path'];
                $user->save();
                Berkas::hapus($lama);

                return back()->with('success', 'Foto profil diperbarui.');
        }

        abort(422, 'Tindakan profil tidak valid.');
    }

    public function foto(Request $request)
    {
        abort_unless($request->user()->foto, 404);

        return Berkas::kirim($request->user()->foto);
    }
}
