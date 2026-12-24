<?php

namespace Tests\Feature;

use App\Models\Lomba;
use App\Models\LombaPost;
use App\Models\Notifikasi;
use App\Models\Pengaturan;
use App\Models\RiwayatTindakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AlurSilombaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Carbon::setTestNow('2026-12-21 10:00:00');
        Pengaturan::simpan('kontak_email', 'akama@kampus.test');
        Pengaturan::simpan('kontak_whatsapp', '081200000000');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function akama(): User
    {
        return User::create([
            'nama' => 'Akama', 'username' => 'akama', 'email' => 'akama@kampus.test', 'password' => 'rahasia123',
            'role' => 'akama', 'status' => 'aktif', 'no_whatsapp' => '081200000000',
        ]);
    }

    private function pic(string $nama = 'Budi', string $status = 'aktif'): User
    {
        $kode = strtolower($nama);

        return User::create([
            'nama' => $nama, 'username' => $kode, 'email' => $kode.'@kampus.test', 'password' => 'rahasia123',
            'role' => 'pic', 'status' => $status, 'no_whatsapp' => '081211112222', 'organisasi' => 'HMJ '.$nama,
        ]);
    }

    private function lomba(User $pic, array $o = []): Lomba
    {
        return Lomba::create($o + [
            'pic_id' => $pic->id, 'judul' => 'Lomba Debat', 'penyelenggara' => 'HMJ SI', 'kategori' => 'Akademik',
            'tingkat' => 'Nasional', 'deskripsi' => 'Deskripsi lomba', 'persyaratan' => 'Mahasiswa aktif',
            'tanggal_mulai' => '2027-01-10', 'tanggal_selesai' => '2027-01-12', 'deadline_pendaftaran' => '2027-01-05',
            'status' => 'dipublikasikan', 'link_pendaftaran' => 'https://forms.gle/abc', 'kontak_person' => 'Budi 0812',
        ]);
    }

    private function dataLomba(array $o = []): array
    {
        return $o + [
            'judul' => 'Lomba Esai', 'penyelenggara' => 'BEM', 'kategori' => 'Akademik', 'tingkat' => 'Kampus',
            'deskripsi' => 'Lomba menulis esai', 'persyaratan' => 'Mahasiswa aktif',
            'tanggal_mulai' => '2027-02-01', 'tanggal_selesai' => '2027-02-03', 'deadline_pendaftaran' => '2027-01-25',
        ];
    }

    public function test_halaman_publik_hanya_menampilkan_lomba_tayang_tanpa_login(): void
    {
        $pic = $this->pic();
        $this->lomba($pic, ['judul' => 'Lomba Tayang']);
        $this->lomba($pic, ['judul' => 'Lomba Draf', 'status' => 'menunggu']);
        $this->lomba($pic, ['judul' => 'Lomba Tersembunyi', 'disembunyikan' => true]);

        $this->get('/')->assertOk()->assertSee('Temukan, Daftar');
        $this->get('/lomba')->assertOk()->assertSee('Lomba Tayang')->assertDontSee('Lomba Draf')->assertDontSee('Lomba Tersembunyi');

        $draf = Lomba::where('judul', 'Lomba Draf')->first();
        $this->get(route('lomba.show', $draf))->assertNotFound();
        $this->get(route('lomba.show', Lomba::where('judul', 'Lomba Tayang')->first()))->assertOk()->assertSee('Daftar Sekarang');
    }

    public function test_pendaftaran_pic_menunggu_persetujuan_dan_status_tidak_bocor(): void
    {
        $akama = $this->akama();

        $this->post('/daftar', [
            'nama' => 'Siti', 'username' => 'siti', 'email' => 'siti@kampus.test', 'no_whatsapp' => '081234567890',
            'organisasi' => 'UKM Debat', 'alasan' => 'Ketua panitia', 'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123', 'persetujuan' => '1', 'role' => 'akama', 'status' => 'aktif',
        ])->assertRedirect(route('login'));

        $siti = User::where('username', 'siti')->first();
        $this->assertSame('pic', $siti->role);
        $this->assertSame('menunggu', $siti->status);
        $this->assertSame(1, Notifikasi::where('user_id', $akama->id)->count());

        // kata sandi salah: pesan generik, tanpa status akun
        $this->from('/login')->post('/login', ['username' => 'siti', 'password' => 'salah'])
            ->assertSessionHasErrors('username');
        $this->assertStringNotContainsString('menunggu', session('errors')->first('username'));

        // kata sandi benar tetapi belum disetujui
        $this->post('/login', ['username' => 'siti', 'password' => 'rahasia123'])->assertSessionHasErrors('username');
        $this->assertStringContainsString('menunggu persetujuan', session('errors')->first('username'));
        $this->assertStringContainsString('akama@kampus.test', session('errors')->first('username'));
        $this->assertGuest();

        $this->actingAs($akama)->post(route('akama.pic.setujui', $siti))->assertRedirect();
        auth()->logout();

        $this->post('/login', ['username' => 'siti', 'password' => 'rahasia123'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($siti->fresh());
    }

    public function test_pic_ditolak_dapat_mendaftar_ulang_dengan_akun_yang_sama(): void
    {
        $akama = $this->akama();
        $pic = $this->pic('Siti', 'menunggu');

        $this->actingAs($akama)->post(route('akama.pic.tolak', $pic), ['catatan' => 'Data kurang jelas'])->assertRedirect();
        $this->assertSame('ditolak', $pic->fresh()->status);
        auth()->logout();

        $this->post('/login', ['username' => 'siti', 'password' => 'rahasia123'])->assertSessionHasErrors('username');
        $this->assertStringContainsString('Data kurang jelas', session('errors')->first('username'));

        $this->post('/daftar', [
            'nama' => 'Siti Aminah', 'username' => 'siti', 'email' => 'siti@kampus.test', 'no_whatsapp' => '081234567890',
            'organisasi' => 'UKM Debat Kampus', 'alasan' => 'Ketua panitia Debat', 'password' => 'baru12345',
            'password_confirmation' => 'baru12345', 'persetujuan' => '1',
        ])->assertRedirect(route('login'));

        $this->assertSame(1, User::where('username', 'siti')->count());
        $this->assertSame('menunggu', $pic->fresh()->status);
        $this->assertSame('Siti Aminah', $pic->fresh()->nama);
    }

    public function test_alur_lengkap_pengajuan_sampai_tayang(): void
    {
        $akama = $this->akama();
        $pic = $this->pic();

        $this->actingAs($pic)->post(route('pic.lomba.store'), $this->dataLomba([
            'poster' => UploadedFile::fake()->createWithContent('poster.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')),
            'lampiran' => [UploadedFile::fake()->create('panduan.pdf', 100, 'application/pdf')],
        ]))->assertRedirect();

        $lomba = Lomba::first();
        $this->assertSame('menunggu', $lomba->status);
        $this->assertSame($pic->id, $lomba->pic_id);
        $this->assertCount(1, $lomba->lampiran);
        Storage::disk('local')->assertExists($lomba->poster);

        // belum tayang: publik tidak boleh melihat halaman maupun berkas
        auth()->logout();
        $this->get(route('lomba.show', $lomba))->assertNotFound();
        $this->get(route('berkas.poster', $lomba))->assertNotFound();
        $this->get(route('berkas.lampiran', $lomba->lampiran->first()))->assertNotFound();

        // AKAMA menyetujui
        $this->actingAs($akama)->post(route('akama.lomba.setujui', $lomba))->assertRedirect();
        $this->assertSame('disetujui', $lomba->fresh()->status);

        // PIC belum mengisi link: ditolak validasi
        $this->actingAs($pic);
        $payload = $this->dataLomba(['versi' => $lomba->fresh()->updated_at->format('Y-m-d H:i:s')]);
        $this->put(route('pic.lomba.update', $lomba), $payload)->assertSessionHasErrors(['link_pendaftaran', 'kontak_person']);

        $this->put(route('pic.lomba.update', $lomba), $payload + [
            'link_pendaftaran' => 'https://forms.gle/xyz', 'kontak_person' => 'Budi 0812',
        ])->assertRedirect();
        $this->assertSame('siap_publikasi', $lomba->fresh()->status);

        // PIC tidak boleh mempublikasikan sendiri
        $this->post(route('akama.lomba.publikasi', $lomba))->assertForbidden();

        $this->actingAs($akama)->post(route('akama.lomba.publikasi', $lomba))->assertRedirect();
        $this->assertSame('dipublikasikan', $lomba->fresh()->status);
        auth()->logout();

        $this->get(route('lomba.show', $lomba))->assertOk()->assertSee('Lomba Esai')->assertSee('https://forms.gle/xyz');
        $this->get(route('berkas.poster', $lomba))->assertOk();
        $this->get(route('berkas.lampiran', $lomba->lampiran->first()))->assertOk();
    }

    public function test_link_berbahaya_ditolak(): void
    {
        $pic = $this->pic();
        $lomba = $this->lomba($pic, ['status' => 'disetujui', 'link_pendaftaran' => null]);

        $this->actingAs($pic)->put(route('pic.lomba.update', $lomba), $this->dataLomba([
            'versi' => $lomba->updated_at->format('Y-m-d H:i:s'),
            'link_pendaftaran' => 'javascript:alert(1)', 'kontak_person' => 'x',
        ]))->assertSessionHasErrors('link_pendaftaran');
    }

    public function test_pic_tidak_bisa_mengakses_lomba_pic_lain(): void
    {
        $a = $this->pic('Andi');
        $b = $this->pic('Budi');
        $lomba = $this->lomba($a);

        $this->actingAs($b)->get(route('pic.lomba.show', $lomba))->assertNotFound();
        $this->actingAs($b)->get(route('pic.lomba.edit', $lomba))->assertNotFound();
        $this->actingAs($b)->post(route('pic.post.store', $lomba), ['jenis' => 'pengumuman', 'judul' => 'x'])->assertNotFound();
        $this->actingAs($b)->post(route('pic.lomba.selesai', $lomba))->assertNotFound();
    }

    public function test_post_hasil_seleksi_tampil_publik_dan_dapat_disembunyikan_lalu_ditinjau_ulang(): void
    {
        $akama = $this->akama();
        $pic = $this->pic();
        $lomba = $this->lomba($pic, ['tanggal_pengumuman' => '2027-01-08']);

        $this->actingAs($pic)->post(route('pic.post.store', $lomba), [
            'jenis' => 'hasil_seleksi', 'judul' => 'Finalis',
            'daftar' => "Siti Aminah | Sistem Informasi\nAndi Pratama\n\nRudi | Hukum | Juara 1",
        ])->assertRedirect();

        $post = LombaPost::first();
        $this->assertCount(3, $post->items);
        $this->assertSame('Sistem Informasi', $post->items[0]->prodi);
        $this->assertNull($post->items[1]->prodi);
        $this->assertSame(1, Notifikasi::where('user_id', $akama->id)->where('judul', 'like', 'Post Hasil Seleksi%')->count());

        auth()->logout();
        $this->get(route('lomba.show', $lomba))->assertSee('Finalis')->assertSee('Siti Aminah')->assertSee('Hasil seleksi sudah terbit');

        // AKAMA menyembunyikan
        $this->actingAs($akama)->post(route('akama.post.sembunyikan', $post), ['alasan' => 'Memuat data pribadi'])->assertRedirect();
        auth()->logout();
        $this->get(route('lomba.show', $lomba))->assertDontSee('Siti Aminah');

        // PIC minta tinjau ulang, AKAMA menolak lalu memulihkan
        $this->actingAs($pic)->post(route('pic.post.tinjau', $post), ['catatan_tinjau' => 'Sudah dihapus'])->assertRedirect();
        $this->assertTrue($post->fresh()->tinjau_diminta);
        $this->actingAs($akama)->post(route('akama.post.tolak_tinjau', $post), ['jawaban' => 'Masih ada data'])->assertRedirect();
        $this->assertFalse($post->fresh()->tinjau_diminta);
        $this->assertTrue($post->fresh()->disembunyikan);
        $this->post(route('akama.post.pulihkan', $post))->assertRedirect();
        $this->assertFalse($post->fresh()->disembunyikan);

        $this->assertGreaterThanOrEqual(3, RiwayatTindakan::where('objek_tipe', 'LombaPost')->count());
    }

    public function test_pic_tidak_bisa_memulihkan_post_yang_disembunyikan(): void
    {
        $pic = $this->pic();
        $lomba = $this->lomba($pic);
        $post = $lomba->posts()->create(['jenis' => 'pengumuman', 'judul' => 'Info', 'disembunyikan' => true, 'alasan_disembunyikan' => 'x']);

        $this->actingAs($pic)->post(route('akama.post.pulihkan', $post))->assertForbidden();
    }

    public function test_post_sertifikat_wajib_lampiran_dan_file_tidak_publik(): void
    {
        $pic = $this->pic();
        $lomba = $this->lomba($pic);
        $this->actingAs($pic);

        $this->post(route('pic.post.store', $lomba), ['jenis' => 'sertifikat', 'judul' => 'Sertifikat'])->assertSessionHasErrors('lampiran');
        $this->post(route('pic.post.store', $lomba), [
            'jenis' => 'sertifikat', 'judul' => 'Sertifikat',
            'lampiran' => [UploadedFile::fake()->create('sert1.pdf', 50, 'application/pdf')],
        ])->assertRedirect();
        $this->assertCount(0, LombaPost::first()->lampiran);

        // tautan non-http ditolak
        $this->actingAs($pic)->post(route('pic.post.store', $lomba), [
            'jenis' => 'pengumuman', 'judul' => 'X', 'tautan' => 'file:///etc/passwd',
        ])->assertSessionHasErrors('tautan');
    }

    public function test_unggah_peserta_lolos_sekali_jalan(): void
    {
        $pic = $this->pic();
        $lomba = $this->lomba($pic);
        $csv = "Nama,NIM,Email,Prodi\nSiti,111,siti@x.id,SI\nAndi,222,andi@x.id,TI\n";

        foreach ([1, 2] as $ulang) {   // unggah ulang tidak menggandakan data
            $this->actingAs($pic)->post(route('pic.impor.unggah', $lomba), [
                'tujuan' => 'hasil_seleksi', 'berkas' => UploadedFile::fake()->createWithContent('lolos.csv', $csv),
            ]);
            $token = collect(session('impor'))->keys()->last();
            $this->post(route('pic.impor.proses', $token), ['kolom_nama' => 0, 'kolom_nim' => 1, 'kolom_email' => 2, 'kolom_prodi' => 3, 'aksi' => 'buat_post'])
                ->assertRedirect(route('pic.lomba.show', $lomba));
        }

        $this->assertSame(2, \DB::table('peserta')->count());
        $this->assertSame(2, \DB::table('post_item')->count());
        $this->get(route('lomba.show', $lomba))->assertSee('Siti')->assertDontSee('siti@x.id');
    }

    public function test_tandai_selesai_mengikuti_aturan(): void
    {
        $pic = $this->pic();
        $lomba = $this->lomba($pic, ['tanggal_mulai' => '2027-01-10', 'tanggal_selesai' => '2027-01-12']);
        $this->actingAs($pic);

        $this->post(route('pic.lomba.selesai', $lomba))->assertSessionHas('error');
        $this->assertSame('dipublikasikan', $lomba->fresh()->status);

        Carbon::setTestNow('2027-01-13 09:00:00');
        $this->post(route('pic.lomba.selesai', $lomba))->assertSessionHas('error'); // jumlah pendaftar belum terisi

        \DB::table('peserta')->insert(['lomba_id' => $lomba->id, 'nama' => 'Siti']);
        $this->post(route('pic.lomba.selesai', $lomba))->assertSessionHas('success');
        $this->assertSame('selesai', $lomba->fresh()->status);

        // AKAMA dapat membuka kembali
        $akama = $this->akama();
        $this->actingAs($akama)->post(route('akama.lomba.buka_kembali', $lomba))->assertRedirect();
        $this->assertSame('dipublikasikan', $lomba->fresh()->status);
    }

    public function test_pengingat_selesai_dikirim_sekali(): void
    {
        $pic = $this->pic();
        $this->lomba($pic, ['tanggal_selesai' => '2026-12-01', 'tanggal_mulai' => '2026-11-20', 'deadline_pendaftaran' => '2026-11-15']);

        $this->artisan('lomba:pemeliharaan')->assertSuccessful();
        $this->artisan('lomba:pemeliharaan')->assertSuccessful();

        $this->assertSame(1, Notifikasi::where('user_id', $pic->id)->count());
    }

    public function test_akama_mengedit_lomba_dicatat_dan_pic_diberi_tahu_serta_bentrok_versi_ditolak(): void
    {
        $akama = $this->akama();
        $pic = $this->pic();
        $lomba = $this->lomba($pic);
        $versi = $lomba->updated_at->format('Y-m-d H:i:s');

        $data = $this->dataLomba(['judul' => 'Judul Baru', 'versi' => $versi, 'link_pendaftaran' => 'https://forms.gle/abc', 'kontak_person' => 'Budi 0812']);

        Carbon::setTestNow('2026-12-21 10:05:00');
        $this->actingAs($akama)->put(route('akama.lomba.update', $lomba), $data)->assertRedirect();
        $lomba->refresh();
        $this->assertSame('Judul Baru', $lomba->judul);
        $this->assertNotNull($lomba->diperbarui_at);
        $this->assertSame(1, Notifikasi::where('user_id', $pic->id)->where('judul', 'Halaman lomba diubah AKAMA')->count());

        $riwayat = RiwayatTindakan::where('aksi', 'lomba.ubah')->first();
        $this->assertSame('Lomba Debat', $riwayat->data['sebelum']['Judul']);
        $this->assertSame('Judul Baru', $riwayat->data['sesudah']['Judul']);

        // formulir lama (versi basi) ditolak
        $this->actingAs($pic)->put(route('pic.lomba.update', $lomba), $data + ['judul' => 'Tabrakan'])
            ->assertSessionHasErrors('versi');
        $this->assertSame('Judul Baru', $lomba->fresh()->judul);
    }

    public function test_pic_mengubah_lomba_tayang_memberi_tahu_akama(): void
    {
        $akama = $this->akama();
        $pic = $this->pic();
        $lomba = $this->lomba($pic);

        $this->actingAs($pic)->put(route('pic.lomba.update', $lomba), $this->dataLomba([
            'versi' => $lomba->updated_at->format('Y-m-d H:i:s'), 'deadline_pendaftaran' => '2027-02-02',
            'link_pendaftaran' => 'https://forms.gle/baru', 'kontak_person' => 'Budi',
        ]))->assertRedirect();

        $this->assertSame(1, Notifikasi::where('user_id', $akama->id)->where('judul', 'Halaman lomba diperbarui PIC')->count());
        $this->assertSame('dipublikasikan', $lomba->fresh()->status);
    }

    public function test_pengajuan_ditolak_diperbaiki_dan_diajukan_ulang(): void
    {
        $akama = $this->akama();
        $pic = $this->pic();
        $this->actingAs($pic)->post(route('pic.lomba.store'), $this->dataLomba());
        $lomba = Lomba::first();

        $this->actingAs($akama)->post(route('akama.lomba.tolak', $lomba), ['catatan' => 'Tanggal tidak jelas'])->assertRedirect();
        $this->assertSame('ditolak', $lomba->fresh()->status);

        $this->actingAs($pic)->put(route('pic.lomba.update', $lomba), $this->dataLomba([
            'versi' => $lomba->fresh()->updated_at->format('Y-m-d H:i:s'), 'judul' => 'Lomba Esai Revisi',
        ]))->assertRedirect();

        $lomba->refresh();
        $this->assertSame('menunggu', $lomba->status);
        $this->assertNull($lomba->catatan_verifikasi);
        $this->assertSame(1, Lomba::count());
    }

    public function test_penghapusan_permanen_hanya_untuk_pengajuan_menunggu_atau_ditolak(): void
    {
        $akama = $this->akama();
        $pic = $this->pic();
        $tayang = $this->lomba($pic);
        $menunggu = $this->lomba($pic, ['status' => 'menunggu', 'judul' => 'Draf']);

        $this->actingAs($akama);
        $this->delete(route('akama.lomba.destroy', $tayang))->assertStatus(422);
        $this->delete(route('akama.lomba.destroy', $menunggu))->assertRedirect();

        $this->assertNull(Lomba::find($menunggu->id));
        $this->assertNotNull(Lomba::find($tayang->id));
    }

    public function test_menyembunyikan_dan_memindahkan_kepemilikan_lomba(): void
    {
        $akama = $this->akama();
        $a = $this->pic('Andi');
        $b = $this->pic('Budi');
        $lomba = $this->lomba($a);

        $this->actingAs($akama);
        $this->post(route('akama.lomba.sembunyikan', $lomba), ['alasan' => 'Melanggar'])->assertRedirect();
        auth()->logout();
        $this->get(route('lomba.show', $lomba))->assertNotFound();

        $this->actingAs($akama)->post(route('akama.lomba.pindah', $lomba), ['pic_id' => $b->id])->assertRedirect();
        $this->assertSame($b->id, $lomba->fresh()->pic_id);
        $this->actingAs($a)->get(route('pic.lomba.show', $lomba))->assertNotFound();
        $this->actingAs($b)->get(route('pic.lomba.show', $lomba))->assertOk();
    }

    public function test_akun_dinonaktifkan_langsung_dikeluarkan(): void
    {
        $akama = $this->akama();
        $pic = $this->pic();

        $this->actingAs($pic)->get('/dashboard')->assertOk();
        $this->actingAs($akama)->post(route('akama.pic.nonaktifkan', $pic), ['catatan' => 'Tidak aktif'])->assertRedirect();
        $this->actingAs($pic->fresh())->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_hak_akses_per_peran(): void
    {
        $akama = $this->akama();
        $pic = $this->pic();

        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->actingAs($pic)->get(route('akama.pic.index'))->assertForbidden();
        $this->actingAs($pic)->get(route('akama.laporan.rekap'))->assertForbidden();
        $this->actingAs($akama)->get(route('pic.lomba.index'))->assertForbidden();
        $this->actingAs($akama)->get(route('akama.riwayat.index'))->assertOk();
    }

    public function test_dasbor_dan_halaman_utama_dapat_dibuka(): void
    {
        $akama = $this->akama();
        $pic = $this->pic();
        $lomba = $this->lomba($pic);
        $lomba->posts()->create(['jenis' => 'pemenang', 'judul' => 'Juara', 'dibuat_oleh' => $pic->id])
            ->items()->create(['nama' => 'Siti', 'peringkat' => 'Juara 1', 'urutan' => 0]);

        $this->actingAs($pic);
        foreach (['/dashboard', route('pic.lomba.index'), route('pic.lomba.show', $lomba), route('pic.lomba.edit', $lomba),
            route('pic.lomba.create'), route('pic.post.create', $lomba), '/profil', '/notifikasi'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs($akama);
        foreach (['/dashboard', route('akama.pic.index'), route('akama.lomba.index'), route('akama.lomba.show', $lomba),
            route('akama.lomba.edit', $lomba), route('akama.post.index'), route('akama.laporan.index'), route('akama.statistik'),
            route('akama.riwayat.index'), route('akama.pengaturan.index'), '/profil'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_rekap_pdf_valid(): void
    {
        $akama = $this->akama();
        $pic = $this->pic();
        $lomba = $this->lomba($pic, ['jumlah_pendaftar' => 40]);
        $lomba->posts()->create(['jenis' => 'pemenang', 'judul' => 'Juara', 'dibuat_oleh' => $pic->id])
            ->items()->create(['nama' => 'Siti Aminah', 'peringkat' => 'Juara 1', 'prodi' => 'SI', 'urutan' => 0]);

        $res = $this->actingAs($akama)->get(route('akama.laporan.rekap'));
        $res->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $isi = $res->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $isi);
        $this->assertStringEndsWith('%%EOF', $isi);
    }

    public function test_pembaca_xlsx(): void
    {
        $path = sys_get_temp_dir().'/uji_'.uniqid().'.xlsx';
        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::CREATE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Respon" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="x" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>Nama</t></si><si><t>Prodi</t></si><si><t>Siti</t></si></sst>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .'<row r="1"><c r="A1" t="s"><v>0</v></c><c r="C1" t="s"><v>1</v></c></row>'
            .'<row r="2"><c r="A2" t="s"><v>2</v></c><c r="B2"><v>42</v></c><c r="C2" t="inlineStr"><is><t>SI</t></is></c></row>'
            .'</sheetData></worksheet>');
        $zip->close();

        $this->assertSame(['Respon'], \App\Support\SpreadsheetReader::namaSheet($path, 'xlsx'));
        $baris = \App\Support\SpreadsheetReader::baca($path, 'xlsx');
        $this->assertSame([['Nama', '', 'Prodi'], ['Siti', '42', 'SI']], $baris);
        unlink($path);
    }

    public function test_pembaca_csv_titik_koma_dan_windows_1252(): void
    {
        $path = sys_get_temp_dir().'/uji_'.uniqid().'.csv';
        file_put_contents($path, "\xEF\xBB\xBFNama;Prodi\n\"Mu'ti, Ahmad\";SI\n");
        $this->assertSame([['Nama', 'Prodi'], ["Mu'ti, Ahmad", 'SI']], \App\Support\SpreadsheetReader::baca($path, 'csv'));
        file_put_contents($path, "Nama,Prodi\nJos\xE9,SI\n");
        $this->assertSame('José', \App\Support\SpreadsheetReader::baca($path, 'csv')[1][0]);
        unlink($path);
    }
}
