<?php

namespace App\Http\Controllers\Akama;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Support\Riwayat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function index(): View
    {
        return view('akama.pengaturan', [
            'namaSitusNilai' => Pengaturan::ambil('nama_situs', 'SILOMBA'),
            'kontakEmail' => Pengaturan::ambil('kontak_email'),
            'kontakWhatsapp' => Pengaturan::ambil('kontak_whatsapp'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_situs' => ['required', 'string', 'max:60'],
            'kontak_email' => ['required', 'email', 'max:150'],
            'kontak_whatsapp' => ['required', 'string', 'max:25', 'regex:/^(\+62|62|0)8[0-9]{7,13}$/'],
        ], [
            'kontak_whatsapp.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
        ], ['nama_situs' => 'Nama situs', 'kontak_email' => 'Email kontak AKAMA', 'kontak_whatsapp' => 'WhatsApp kontak AKAMA']);

        foreach ($data as $kunci => $nilai) {
            Pengaturan::simpan($kunci, trim($nilai));
        }
        Riwayat::catat('pengaturan.ubah', null, 'Pengaturan situs dan kontak AKAMA diperbarui.');

        return back()->with('success', 'Pengaturan disimpan.');
    }
}
