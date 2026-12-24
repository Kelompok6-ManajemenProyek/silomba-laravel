<?php

namespace Database\Seeders;

use App\Models\Lomba;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk mencoba alur (opsional): php artisan db:seed --class=DemoSeeder
 * Semua akun contoh memakai kata sandi: Demo#12345
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $pic1 = User::firstOrCreate(['username' => 'pic_hmj'], [
            'nama' => 'Rani Putri', 'email' => 'rani@silomba.test', 'no_whatsapp' => '081311112222',
            'organisasi' => 'HMJ Sistem Informasi', 'alasan' => 'Ketua panitia lomba HMJ SI.',
            'password' => 'Demo#12345', 'role' => 'pic', 'status' => 'aktif',
        ]);
        $pic2 = User::firstOrCreate(['username' => 'pic_ukm'], [
            'nama' => 'Dimas Saputra', 'email' => 'dimas@silomba.test', 'no_whatsapp' => '081322223333',
            'organisasi' => 'UKM Debat', 'alasan' => 'Mengelola lomba debat tahunan.',
            'password' => 'Demo#12345', 'role' => 'pic', 'status' => 'aktif',
        ]);
        User::firstOrCreate(['username' => 'pic_baru'], [
            'nama' => 'Nadia Salsabila', 'email' => 'nadia@silomba.test', 'no_whatsapp' => '081333334444',
            'organisasi' => 'Fakultas Tarbiyah', 'alasan' => 'Akan mengelola lomba kaligrafi tingkat fakultas.',
            'password' => 'Demo#12345', 'role' => 'pic', 'status' => 'menunggu',
        ]);

        $dasar = fn (array $o) => $o + [
            'deskripsi' => "Lomba ini terbuka untuk seluruh mahasiswa aktif.\nPeserta akan mendapat sertifikat dan hadiah menarik.",
            'persyaratan' => "1. Mahasiswa aktif UIN Imam Bonjol Padang.\n2. Mengisi formulir pendaftaran.\n3. Mengikuti seluruh rangkaian lomba.",
        ];

        $buka = Lomba::firstOrCreate(['judul' => 'Lomba Debat Konstitusi Mahasiswa'], $dasar([
            'pic_id' => $pic2->id, 'penyelenggara' => 'UKM Debat', 'kategori' => 'Akademik', 'tingkat' => 'Kampus',
            'lokasi' => 'Aula Rektorat', 'tanggal_mulai' => now()->addDays(20), 'tanggal_selesai' => now()->addDays(22),
            'deadline_pendaftaran' => now()->addDays(10), 'tanggal_pengumuman' => now()->addDays(14),
            'link_pendaftaran' => 'https://forms.gle/contoh-debat', 'kontak_person' => 'Dimas – 0813 2222 3333',
            'status' => 'dipublikasikan', 'dipublikasikan_at' => now(),
        ]));
        $buka->posts()->firstOrCreate(['judul' => 'Technical Meeting dijadwalkan'], [
            'jenis' => 'pengumuman', 'dibuat_oleh' => $pic2->id,
            'isi' => 'Technical meeting dilaksanakan daring lewat Zoom. Tautan dikirim ke peserta yang lolos seleksi.',
        ]);

        $selesai = Lomba::firstOrCreate(['judul' => 'Kompetisi Desain Poster Digital'], $dasar([
            'pic_id' => $pic1->id, 'penyelenggara' => 'HMJ Sistem Informasi', 'kategori' => 'Seni & Desain', 'tingkat' => 'Nasional',
            'lokasi' => 'Daring', 'tanggal_mulai' => now()->subDays(40), 'tanggal_selesai' => now()->subDays(30),
            'deadline_pendaftaran' => now()->subDays(45), 'tanggal_pengumuman' => now()->subDays(38),
            'link_pendaftaran' => 'https://forms.gle/contoh-poster', 'kontak_person' => 'Rani – 0813 1111 2222',
            'status' => 'selesai', 'jumlah_pendaftar' => 87, 'dipublikasikan_at' => now()->subDays(60), 'selesai_at' => now()->subDays(29),
        ]));
        if ($selesai->posts()->count() === 0) {
            $seleksi = $selesai->posts()->create(['jenis' => 'hasil_seleksi', 'judul' => 'Finalis Lolos Seleksi', 'dibuat_oleh' => $pic1->id, 'isi' => 'Berikut peserta yang lolos ke tahap final.']);
            foreach ([['Siti Aminah', 'Sistem Informasi'], ['Andi Pratama', 'Teknik Informatika'], ['Putri Maharani', 'Pendidikan Agama Islam']] as $i => [$n, $p]) {
                $seleksi->items()->create(['nama' => $n, 'prodi' => $p, 'urutan' => $i]);
            }
            $menang = $selesai->posts()->create(['jenis' => 'pemenang', 'judul' => 'Pemenang Kompetisi', 'dibuat_oleh' => $pic1->id]);
            foreach ([['Juara 1', 'Siti Aminah', 'Sistem Informasi'], ['Juara 2', 'Andi Pratama', 'Teknik Informatika'], ['Juara 3', 'Putri Maharani', 'Pendidikan Agama Islam']] as $i => [$r, $n, $p]) {
                $menang->items()->create(['peringkat' => $r, 'nama' => $n, 'prodi' => $p, 'urutan' => $i]);
            }
            $selesai->posts()->create([
                'jenis' => 'sertifikat', 'judul' => 'Sertifikat Peserta', 'dibuat_oleh' => $pic1->id,
                'isi' => 'Sertifikat seluruh peserta dapat diunduh dari folder berikut.',
            ])->lampiran()->create(['tipe' => 'link', 'judul' => 'Folder Sertifikat (Google Drive)', 'url' => 'https://drive.google.com/drive/folders/contoh']);
        }

        Lomba::firstOrCreate(['judul' => 'Olimpiade Sains Terapan'], $dasar([
            'pic_id' => $pic1->id, 'penyelenggara' => 'HMJ Sistem Informasi', 'kategori' => 'Akademik', 'tingkat' => 'Provinsi',
            'tanggal_mulai' => now()->addDays(40), 'tanggal_selesai' => now()->addDays(42), 'deadline_pendaftaran' => now()->addDays(30),
            'status' => 'menunggu',
        ]));
        Lomba::firstOrCreate(['judul' => 'Festival Film Pendek Kampus'], $dasar([
            'pic_id' => $pic1->id, 'penyelenggara' => 'HMJ Sistem Informasi', 'kategori' => 'Seni & Desain', 'tingkat' => 'Kampus',
            'tanggal_mulai' => now()->addDays(50), 'tanggal_selesai' => now()->addDays(52), 'deadline_pendaftaran' => now()->addDays(35),
            'status' => 'disetujui',
        ]));
    }
}
