<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Lomba;
use App\Models\LombaLampiran;
use App\Models\User;
use App\Support\Berkas;
use App\Support\Notifier;
use App\Support\Riwayat;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Logika penyuntingan halaman utama lomba, dipakai bersama oleh PIC dan AKAMA. */
trait MengelolaLomba
{
    public const TINGKAT = ['Lokal', 'Kampus', 'Kota', 'Provinsi', 'Nasional', 'Internasional'];

    protected function statusButuhLink(Lomba $lomba): bool
    {
        return in_array($lomba->status, ['disetujui', 'siap_publikasi', 'dipublikasikan', 'selesai'], true);
    }

    protected function aturanLomba(bool $perluLink): array
    {
        return [
            'judul' => ['required', 'string', 'max:200'],
            'penyelenggara' => ['required', 'string', 'max:200'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'tingkat' => ['nullable', Rule::in(self::TINGKAT)],
            'deskripsi' => ['required', 'string', 'max:10000'],
            'persyaratan' => ['required', 'string', 'max:10000'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'deadline_pendaftaran' => ['required', 'date', 'before_or_equal:tanggal_selesai'],
            'tanggal_pengumuman' => ['nullable', 'date', 'after_or_equal:deadline_pendaftaran'],
            'link_pendaftaran' => [$perluLink ? 'required' : 'nullable', 'url:http,https', 'max:500'],
            'link_panduan' => ['nullable', 'url:http,https', 'max:500'],
            'kontak_person' => [$perluLink ? 'required' : 'nullable', 'string', 'max:255'],
            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'lampiran' => ['nullable', 'array', 'max:10'],
            'lampiran.*' => ['file', 'mimes:pdf', 'max:10240'],
        ];
    }

    protected function pesanLomba(): array
    {
        return [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'deadline_pendaftaran.before_or_equal' => 'Deadline pendaftaran tidak boleh melewati tanggal selesai lomba.',
            'tanggal_pengumuman.after_or_equal' => 'Tanggal pengumuman tidak boleh sebelum deadline pendaftaran.',
            'link_pendaftaran.url' => 'Link pendaftaran harus diawali http:// atau https://.',
            'link_panduan.url' => 'Link panduan harus diawali http:// atau https://.',
            'poster.max' => 'Ukuran poster maksimal 3 MB.',
            'lampiran.*.max' => 'Ukuran tiap lampiran PDF maksimal 10 MB.',
            'lampiran.*.mimes' => 'Lampiran harus berformat PDF.',
        ];
    }

    /** Hanya kolom isi halaman utama; teks kosong menjadi null. */
    protected function atributIsi(array $data): array
    {
        $hasil = [];
        foreach (array_keys(Lomba::FIELD_ISI) as $kolom) {
            if (array_key_exists($kolom, $data)) {
                $nilai = is_string($data[$kolom]) ? trim($data[$kolom]) : $data[$kolom];
                $hasil[$kolom] = $nilai === '' ? null : $nilai;
            }
        }

        return $hasil;
    }

    /** Mengembalikan pesan galat bila halaman sudah diubah pihak lain sejak formulir dibuka. */
    protected function bentrokVersi(Request $request, Lomba $lomba): ?string
    {
        if ((string) $request->input('versi') !== $lomba->updated_at->format('Y-m-d H:i:s')) {
            return 'Halaman lomba ini sudah diubah pihak lain sejak formulir Anda dibuka. '
                .'Salin perubahan Anda bila perlu, muat ulang halaman, lalu simpan kembali.';
        }

        return null;
    }

    /** Menyimpan poster dan lampiran; mengembalikan daftar perubahan berkas untuk riwayat. */
    protected function simpanBerkasLomba(Request $request, Lomba $lomba): array
    {
        $perubahan = [];

        if ($request->boolean('hapus_poster') && $lomba->poster && ! $request->hasFile('poster')) {
            Berkas::hapus($lomba->poster);
            $lomba->poster = null;
            $perubahan[] = 'Poster dihapus';
        }
        if ($request->hasFile('poster')) {
            $lama = $lomba->poster;
            $lomba->poster = Berkas::simpan($request->file('poster'), 'lomba/poster')['path'];
            Berkas::hapus($lama);
            $perubahan[] = 'Poster diganti';
        }

        $hapus = array_filter((array) $request->input('hapus_lampiran', []), 'is_numeric');
        if ($hapus) {
            foreach (LombaLampiran::query()->where('lomba_id', $lomba->id)->whereIn('id', $hapus)->get() as $lampiran) {
                Berkas::hapus($lampiran->path);
                $lampiran->delete();
                $perubahan[] = 'Lampiran dihapus: '.$lampiran->nama_asli;
            }
        }

        foreach ((array) $request->file('lampiran', []) as $file) {
            $simpan = Berkas::simpan($file, 'lomba/lampiran');
            $lomba->lampiran()->create($simpan);
            $perubahan[] = 'Lampiran ditambah: '.$simpan['nama_asli'];
        }

        return $perubahan;
    }

    /** Daftar kolom isi yang berubah: [label => [lama, baru]]. */
    protected function bandingkan(array $lama, array $baru): array
    {
        $ubah = [];
        foreach (Lomba::FIELD_ISI as $kolom => $label) {
            $a = $this->teksNilai($lama[$kolom] ?? null);
            $b = $this->teksNilai($baru[$kolom] ?? null);
            if ($a !== $b) {
                $ubah[$label] = [$a, $b];
            }
        }

        return $ubah;
    }

    private function teksNilai(mixed $nilai): string
    {
        if ($nilai instanceof \DateTimeInterface) {
            return $nilai->format('Y-m-d');
        }

        return trim((string) $nilai);
    }

    /** Mencatat riwayat dan memberi tahu pihak lain bila lomba sudah tayang. */
    protected function laporkanPerubahan(Lomba $lomba, User $pelaku, array $ubah, array $berkas): void
    {
        if (! $ubah && ! $berkas) {
            return;
        }

        $ringkas = array_merge(
            array_map(fn ($label, $v) => $label, array_keys($ubah), $ubah),
            $berkas
        );

        Riwayat::catat(
            'lomba.ubah',
            $lomba,
            'Halaman lomba "'.$lomba->judul.'" diubah: '.implode(', ', $ringkas).'.',
            ['sebelum' => array_map(fn ($v) => $v[0], $ubah), 'sesudah' => array_map(fn ($v) => $v[1], $ubah), 'berkas' => $berkas]
        );

        if (! in_array($lomba->status, ['dipublikasikan', 'selesai'], true)) {
            return;
        }

        $lomba->diperbarui_at = now();
        $lomba->saveQuietly();

        $pesan = 'Halaman lomba "'.$lomba->judul.'" diperbarui oleh '.$pelaku->nama.': '.implode(', ', $ringkas).'.';
        if ($pelaku->isAkama()) {
            Notifier::ke($lomba->pic_id, 'Halaman lomba diubah AKAMA', $pesan, route('pic.lomba.show', $lomba, false));
        } else {
            Notifier::keAkama('Halaman lomba diperbarui PIC', $pesan, route('akama.lomba.show', $lomba, false));
        }
    }
}
