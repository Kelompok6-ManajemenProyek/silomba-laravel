<?php

namespace Tests\Feature;

use App\Models\{Lomba,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB,Storage};
use Tests\TestCase;

class MahasiswaTest extends TestCase
{
    use RefreshDatabase;

    public function test_daftar_unggah_zip_dan_unduh_hanya_milik_sendiri(): void
    {
        Storage::fake('local');
        $pic = User::create(['nama' => 'P', 'username' => 'picx', 'email' => 'p@x.id', 'password' => 'rahasia123', 'role' => 'pic', 'status' => 'aktif']);
        $lomba = Lomba::forceCreate(['pic_id' => $pic->id, 'judul' => 'Poster', 'penyelenggara' => 'HMJ', 'deskripsi' => 'd', 'tanggal_mulai' => now(), 'tanggal_selesai' => now(), 'deadline_pendaftaran' => now(), 'status' => 'dipublikasikan']);
        foreach (['111', '222'] as $nim) {
            DB::table('peserta')->insert(['lomba_id' => $lomba->id, 'nim' => $nim, 'nama' => $nim]);
        }
        $file = tempnam(sys_get_temp_dir(), 'z');
        $zip = new \ZipArchive;
        $zip->open($file, \ZipArchive::OVERWRITE);
        foreach (['111.pdf', '222.pdf', 'salah.pdf'] as $n) {
            $zip->addFromString($n, '%PDF-1.4 '.$n);
        }
        $zip->close();
        $this->actingAs($pic)->post(route('pic.sertifikat', $lomba), ['jenis_sertifikat' => 'peserta', 'berkas' => [new UploadedFile($file, 's.zip', 'application/zip', null, true)]])->assertSessionHas('error');
        $this->assertSame(2, DB::table('sertifikat')->count());
        $this->get(route('pic.lomba.show', $lomba))->assertOk();
        $this->post(route('pic.impor.unggah', $lomba), ['tujuan' => 'hasil_seleksi', 'berkas' => UploadedFile::fake()->createWithContent('f.csv', "Nama,NIM,Email\nAni,111,Ani@x.id\nBudi,222,budi@x.id\n")]);
        $token = collect(session('impor'))->keys()->first();
        $this->get(route('pic.impor.pemetaan', $token))->assertOk()->assertSee('Kolom NIM');
        $this->assertTrue(true);
        $this->post(route('pic.impor.proses', $token), ['kolom_nama' => 0, 'kolom_nim' => 1, 'kolom_email' => 2, 'aksi' => 'buat_post'])->assertSessionHas('success');
        $this->assertDatabaseHas('peserta', ['nim' => '111', 'email' => 'ani@x.id']);
        $this->assertSame(2, DB::table('peserta')->count());
        DB::table('sertifikat')->delete();
        foreach (['111.pdf' => 'application/pdf', '222.pdf' => 'application/pdf'] as $n => $mime) {
            $this->post(route('pic.post.store', $lomba), ['jenis' => 'sertifikat', 'judul' => $n, 'lampiran' => [UploadedFile::fake()->createWithContent($n, '%PDF-1.4 x')]])->assertSessionHasNoErrors();
        }
        $this->assertSame(2, DB::table('sertifikat')->count());
        $this->assertSame(0, DB::table('post_lampiran')->count());
        $akama = User::create(['nama' => 'A', 'username' => 'akm', 'email' => 'a@x.id', 'password' => 'rahasia123', 'role' => 'akama', 'status' => 'aktif']);
        $this->actingAs($akama)->get(route('akama.statistik'))->assertOk()->assertSee('Total Peserta');
        $this->get(route('akama.laporan.index'))->assertOk()->assertSee('Unduh Laporan Lomba');
        $this->get(route('akama.laporan.lomba', $lomba))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('akama.laporan.rekap'))->assertOk();
        auth()->logout();

        $this->post('/daftar-mahasiswa', ['nama' => 'Ani', 'nim' => '111', 'email' => 'ani@x.id', 'username' => 'anii', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])->assertRedirect(route('mahasiswa.lomba'));
        $milik = DB::table('sertifikat')->where('kunci', '111')->value('id');
        $lain = DB::table('sertifikat')->where('kunci', '222')->value('id');
        $this->get(route('mahasiswa.lomba'))->assertOk()->assertSee('Poster');
        $ani = User::where('nim', '111')->first();
        foreach ([1, 2] as $ulang) {
            \App\Http\Controllers\MahasiswaController::bagikan($lomba, [UploadedFile::fake()->createWithContent('111.pdf', '%PDF-1.4 x')]);
        }
        $this->assertSame(1, DB::table('notifikasi')->where('user_id', $ani->id)->where('pesan', 'like', 'Sertifikat pesertamu%')->count());
        \App\Http\Controllers\MahasiswaController::bagikan($lomba, [UploadedFile::fake()->createWithContent('111.pdf', '%PDF-1.4 menang')], 'pemenang');
        $this->assertSame(2, DB::table('sertifikat')->where('kunci', '111')->count());
        $this->get(route('mahasiswa.sertifikat'))->assertSee('Sertifikat Peserta')->assertSee('Sertifikat Pemenang');
        $this->get(route('notifications.index'))->assertOk()->assertSee('Sertifikat tersedia');
        $this->get(route('mahasiswa.sertifikat'))->assertOk()->assertSee('Unduh');
        $this->get(route('mahasiswa.unduh', $milik))->assertOk();
        $this->get(route('mahasiswa.unduh', $lain))->assertNotFound();
        $this->post(route('mahasiswa.simpan', $lomba))->assertRedirect();
        $this->get(route('lomba.show', $lomba))->assertOk()->assertSee('Tersimpan');
        $this->get('/profil')->assertOk();
    }
}
