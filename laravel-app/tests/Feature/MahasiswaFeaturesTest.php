<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MahasiswaFeaturesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 150);
            $table->string('nim', 30)->nullable()->unique();
            $table->string('email', 150)->unique();
            $table->string('username', 50)->unique();
            $table->string('password');
            $table->string('role');
            $table->string('status')->default('aktif');
            $table->string('no_telpon', 25)->nullable();
            $table->string('fakultas', 150)->nullable();
            $table->string('program_studi', 150)->nullable();
            $table->string('foto')->nullable();
            $table->timestamps();
        });

        Schema::create('lomba', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pic_id');
            $table->string('judul', 200);
            $table->string('kategori', 100)->nullable();
            $table->text('deskripsi');
            $table->string('penyelenggara', 200);
            $table->string('tingkat', 50)->nullable();
            $table->string('lokasi')->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->date('deadline_pendaftaran');
            $table->string('poster')->nullable();
            $table->string('link_pendaftaran')->nullable();
            $table->string('link_panduan')->nullable();
            $table->string('kontak_person')->nullable();
            $table->string('status');
            $table->text('catatan_verifikasi')->nullable();
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pendaftaran_lomba', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('lomba_id');
            $table->unsignedBigInteger('mahasiswa_id');
            $table->dateTime('tanggal_daftar');
            $table->string('status');
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['lomba_id', 'mahasiswa_id']);
        });

        Schema::create('sertifikat', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pendaftaran_id')->unique();
            $table->unsignedBigInteger('lomba_id');
            $table->unsignedBigInteger('mahasiswa_id');
            $table->unsignedBigInteger('pic_id');
            $table->string('nomor_sertifikat', 100)->unique();
            $table->string('file_sertifikat');
            $table->date('tanggal_unggah');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('notifikasi', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('judul', 200);
            $table->text('pesan');
            $table->string('tautan')->nullable();
            $table->dateTime('dibaca_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('sertifikat');
        Schema::dropIfExists('pendaftaran_lomba');
        Schema::dropIfExists('lomba');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_student_can_find_open_competitions_and_view_public_details(): void
    {
        $student = $this->createUser('mahasiswa', 'student_one');
        $pic = $this->createUser('pic', 'pic_one');
        $openId = $this->createCompetition($pic, 'dipublikasikan', 'Lomba Nasional', 'Teknologi', 10);
        $this->createCompetition($pic, 'dipublikasikan', 'Lomba Kedaluwarsa', 'Teknologi', -2);
        $this->createCompetition($pic, 'menunggu', 'Lomba Belum Publikasi', 'Teknologi', 10);

        $this->actingAs($student)
            ->get(route('mahasiswa.competitions.index', ['cari' => 'Nasional', 'kategori' => 'Teknologi']))
            ->assertOk()
            ->assertSee('Lomba Nasional')
            ->assertDontSee('Lomba Kedaluwarsa')
            ->assertDontSee('Lomba Belum Publikasi');

        $this->get(route('mahasiswa.competitions.show', $openId))
            ->assertOk()
            ->assertSee('Penyelenggara Uji')
            ->assertSee('Daftar Sekarang');
    }

    public function test_student_must_agree_to_register_and_duplicate_or_closed_registration_is_rejected(): void
    {
        $student = $this->createUser('mahasiswa', 'student_one');
        $pic = $this->createUser('pic', 'pic_one');
        $openId = $this->createCompetition($pic, 'dipublikasikan', 'Lomba Terbuka', 'Akademik', 10);
        $closedId = $this->createCompetition($pic, 'dipublikasikan', 'Lomba Ditutup', 'Akademik', -1);

        $this->actingAs($student)
            ->get(route('mahasiswa.competitions.register', $openId))
            ->assertOk()
            ->assertSee('Konfirmasi Pendaftaran');

        $this->from(route('mahasiswa.competitions.register', $openId))
            ->post(route('mahasiswa.competitions.register.store', $openId))
            ->assertSessionHasErrors('persetujuan');

        $this->post(route('mahasiswa.competitions.register.store', $openId), ['persetujuan' => '1'])
            ->assertRedirect(route('mahasiswa.registrations.index'))
            ->assertSessionHas('success');

        $this->assertSame(1, DB::table('pendaftaran_lomba')->where('mahasiswa_id', $student->id)->count());

        $this->post(route('mahasiswa.competitions.register.store', $openId), ['persetujuan' => '1'])
            ->assertSessionHas('error', 'Anda sudah mendaftar lomba ini.');

        $this->post(route('mahasiswa.competitions.register.store', $closedId), ['persetujuan' => '1'])
            ->assertSessionHas('error', 'Lomba tidak tersedia atau pendaftaran sudah ditutup.');

        $this->assertSame(1, DB::table('pendaftaran_lomba')->count());
    }

    public function test_student_history_and_certificates_show_only_their_own_records(): void
    {
        $student = $this->createUser('mahasiswa', 'student_one');
        $otherStudent = $this->createUser('mahasiswa', 'student_two');
        $pic = $this->createUser('pic', 'pic_one');
        $competitionId = $this->createCompetition($pic, 'dipublikasikan', 'Lomba Milik Peserta', 'Akademik', 10);
        $otherCompetitionId = $this->createCompetition($pic, 'dipublikasikan', 'Lomba Peserta Lain', 'Akademik', 10);
        $registrationId = $this->createRegistration($competitionId, $student);
        $otherRegistrationId = $this->createRegistration($otherCompetitionId, $otherStudent);
        $this->createCertificate($registrationId, $competitionId, $student, $pic, 'SIL-001');
        $this->createCertificate($otherRegistrationId, $otherCompetitionId, $otherStudent, $pic, 'SIL-002');

        $this->actingAs($student)
            ->get(route('mahasiswa.registrations.index'))
            ->assertOk()
            ->assertSee('Lomba Milik Peserta')
            ->assertDontSee('Lomba Peserta Lain');

        $this->get(route('mahasiswa.certificates.index'))
            ->assertOk()
            ->assertSee('Lomba Milik Peserta')
            ->assertDontSee('Lomba Peserta Lain');

        $this->get(route('mahasiswa.certificates.index', ['lomba_id' => $competitionId]))
            ->assertOk()
            ->assertSee('SIL-001')
            ->assertDontSee('SIL-002');

        $this->get(route('mahasiswa.certificates.index', ['lomba_id' => $otherCompetitionId]))
            ->assertNotFound();
    }

    public function test_student_can_update_academic_profile_fields(): void
    {
        $student = $this->createUser('mahasiswa', 'student_one');

        $this->actingAs($student)
            ->post(route('profile.update'), [
                'action' => 'profile',
                'nama' => 'Nama Mahasiswa Baru',
                'nim' => 'NIM-BARU-001',
                'email' => $student->email,
                'no_telpon' => '08123456789',
                'fakultas' => 'Fakultas Sains',
                'program_studi' => 'Informatika',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $updated = DB::table('users')->where('id', $student->id)->first();
        $this->assertSame('NIM-BARU-001', $updated->nim);
        $this->assertSame('Fakultas Sains', $updated->fakultas);
        $this->assertSame('Informatika', $updated->program_studi);
    }

    private function createUser(string $role, string $username): User
    {
        return User::query()->create([
            'nama' => 'Pengguna '.$username,
            'nim' => $role === 'mahasiswa' ? 'NIM-'.$username : null,
            'email' => $username.'@example.test',
            'username' => $username,
            'password' => Hash::make('password-123'),
            'role' => $role,
            'status' => 'aktif',
        ]);
    }

    private function createCompetition(User $pic, string $status, string $title, string $category, int $deadlineOffset): int
    {
        $deadline = today()->addDays($deadlineOffset);

        return (int) DB::table('lomba')->insertGetId([
            'pic_id' => $pic->id,
            'judul' => $title,
            'kategori' => $category,
            'deskripsi' => 'Deskripsi lomba lengkap.',
            'penyelenggara' => 'Penyelenggara Uji',
            'tingkat' => 'Nasional',
            'lokasi' => 'Padang',
            'tanggal_mulai' => $deadline->copy()->addDays(5)->toDateString(),
            'tanggal_selesai' => $deadline->copy()->addDays(7)->toDateString(),
            'deadline_pendaftaran' => $deadline->toDateString(),
            'link_panduan' => 'https://example.test/panduan',
            'kontak_person' => 'Panitia Uji',
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createRegistration(int $competitionId, User $student): int
    {
        return (int) DB::table('pendaftaran_lomba')->insertGetId([
            'lomba_id' => $competitionId,
            'mahasiswa_id' => $student->id,
            'tanggal_daftar' => now(),
            'status' => 'selesai',
            'created_at' => now(),
        ]);
    }

    private function createCertificate(int $registrationId, int $competitionId, User $student, User $pic, string $number): void
    {
        DB::table('sertifikat')->insert([
            'pendaftaran_id' => $registrationId,
            'lomba_id' => $competitionId,
            'mahasiswa_id' => $student->id,
            'pic_id' => $pic->id,
            'nomor_sertifikat' => $number,
            'file_sertifikat' => $number.'.pdf',
            'tanggal_unggah' => today()->toDateString(),
            'created_at' => now(),
        ]);
    }
}
