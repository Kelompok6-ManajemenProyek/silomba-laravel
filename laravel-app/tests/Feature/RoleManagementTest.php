<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    private array $uploadedCertificateFiles = [];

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
            $table->string('foto')->nullable();
            $table->timestamps();
        });

        Schema::create('lomba', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pic_id');
            $table->string('judul', 200);
            $table->string('kategori', 100)->nullable();
            $table->text('deskripsi')->default('Deskripsi');
            $table->string('penyelenggara', 200)->default('Penyelenggara');
            $table->string('tingkat', 50)->nullable();
            $table->string('lokasi')->nullable();
            $table->date('tanggal_mulai')->default('2027-01-10');
            $table->date('tanggal_selesai')->default('2027-01-12');
            $table->date('deadline_pendaftaran')->default('2027-01-05');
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
        foreach ($this->uploadedCertificateFiles as $filename) {
            $path = dirname(base_path())
                .DIRECTORY_SEPARATOR.'uploads'
                .DIRECTORY_SEPARATOR.'sertifikat'
                .DIRECTORY_SEPARATOR.$filename;

            if (File::isFile($path)) {
                File::delete($path);
            }
        }

        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('sertifikat');
        Schema::dropIfExists('pendaftaran_lomba');
        Schema::dropIfExists('lomba');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_pic_can_view_only_owned_competitions_and_manage_published_participants(): void
    {
        $pic = $this->createUser('pic', 'pic_uji');
        $otherPic = $this->createUser('pic', 'pic_lain');
        $student = $this->createUser('mahasiswa', 'mahasiswa_uji');
        $competitionId = $this->createCompetition($pic, 'dipublikasikan');
        $registrationId = $this->createRegistration($competitionId, $student, 'menunggu');

        $this->actingAs($pic)
            ->get(route('pic.competitions.index'))
            ->assertOk()
            ->assertSee('Lomba Uji');

        $this->get(route('pic.competitions.show', $competitionId))
            ->assertOk()
            ->assertSee('Peserta Terbaru');

        $this->get(route('pic.competitions.show', $this->createCompetition($otherPic, 'dipublikasikan')))
            ->assertNotFound();

        $this->post(route('pic.participants.update', $registrationId), [
            'status' => 'diterima',
            'catatan' => 'Data sesuai.',
        ])->assertSessionHas('success');

        $this->assertSame('diterima', DB::table('pendaftaran_lomba')->where('id', $registrationId)->value('status'));
        $this->assertSame('Data sesuai.', DB::table('pendaftaran_lomba')->where('id', $registrationId)->value('catatan'));
    }

    public function test_pic_cannot_process_participants_for_unpublished_or_unowned_competitions(): void
    {
        $pic = $this->createUser('pic', 'pic_uji');
        $otherPic = $this->createUser('pic', 'pic_lain');
        $student = $this->createUser('mahasiswa', 'mahasiswa_uji');
        $pendingCompetition = $this->createCompetition($pic, 'siap_publikasi');
        $foreignCompetition = $this->createCompetition($otherPic, 'dipublikasikan');
        $pendingRegistration = $this->createRegistration($pendingCompetition, $student, 'menunggu');
        $foreignRegistration = $this->createRegistration($foreignCompetition, $student, 'menunggu');

        $this->actingAs($pic)
            ->post(route('pic.participants.update', $pendingRegistration), ['status' => 'diterima'])
            ->assertSessionHas('error');
        $this->post(route('pic.participants.update', $foreignRegistration), ['status' => 'ditolak'])
            ->assertSessionHas('error');

        $this->assertSame('menunggu', DB::table('pendaftaran_lomba')->where('id', $pendingRegistration)->value('status'));
        $this->assertSame('menunggu', DB::table('pendaftaran_lomba')->where('id', $foreignRegistration)->value('status'));
    }

    public function test_pic_can_upload_one_pdf_per_accepted_participant_and_file_access_is_scoped(): void
    {
        $pic = $this->createUser('pic', 'pic_uji');
        $otherPic = $this->createUser('pic', 'pic_lain');
        $student = $this->createUser('mahasiswa', 'mahasiswa_uji');
        $competitionId = $this->createCompetition($pic, 'dipublikasikan');
        $registrationId = $this->createRegistration($competitionId, $student, 'diterima');

        $this->actingAs($pic)
            ->post(route('pic.certificates.store'), [
                'pendaftaran_id' => $registrationId,
                'nomor_sertifikat' => 'SIL-2027-001',
                'file_sertifikat' => UploadedFile::fake()->createWithContent('sertifikat.pdf', "%PDF-1.4\nSILOMBA"),
            ])
            ->assertRedirect(route('pic.certificates.index'));

        $certificate = DB::table('sertifikat')->where('pendaftaran_id', $registrationId)->first();
        $this->assertNotNull($certificate);
        $this->uploadedCertificateFiles[] = $certificate->file_sertifikat;
        $this->assertSame('selesai', DB::table('pendaftaran_lomba')->where('id', $registrationId)->value('status'));

        $this->get(route('certificates.file', $certificate->id))->assertOk();

        $this->actingAs($otherPic)
            ->get(route('certificates.file', $certificate->id))
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('certificates.file', $certificate->id))
            ->assertOk();

        $this->actingAs($pic)
            ->post(route('pic.certificates.store'), [
                'pendaftaran_id' => $registrationId,
                'nomor_sertifikat' => 'SIL-2027-002',
                'file_sertifikat' => UploadedFile::fake()->createWithContent('sertifikat.pdf', "%PDF-1.4\nSILOMBA"),
            ])
            ->assertStatus(409);

        $this->assertSame(1, DB::table('sertifikat')->count());
    }

    public function test_akama_can_view_participant_certificate_and_statistics_reports(): void
    {
        $akama = $this->createUser('akama', 'akama_uji');
        $pic = $this->createUser('pic', 'pic_uji');
        $student = $this->createUser('mahasiswa', 'mahasiswa_uji');
        $competitionId = $this->createCompetition($pic, 'dipublikasikan');
        $this->createRegistration($competitionId, $student, 'diterima');

        $this->actingAs($akama)
            ->get(route('akama.participants.index'))
            ->assertOk()
            ->assertSee('Mahasiswa mahasiswa_uji');

        $this->get(route('akama.certificates.index'))
            ->assertOk()
            ->assertSee('Total Sertifikat');

        $this->get(route('akama.statistics.index'))
            ->assertOk()
            ->assertSee('Statistik Lomba');
    }

    public function test_user_can_update_profile_and_only_mark_their_own_notifications_as_read(): void
    {
        $pic = $this->createUser('pic', 'pic_uji');
        $otherPic = $this->createUser('pic', 'pic_lain');
        $notificationId = DB::table('notifikasi')->insertGetId([
            'user_id' => $pic->id,
            'judul' => 'Info',
            'pesan' => 'Informasi akun.',
            'created_at' => now(),
        ]);
        $otherNotificationId = DB::table('notifikasi')->insertGetId([
            'user_id' => $otherPic->id,
            'judul' => 'Info lain',
            'pesan' => 'Informasi akun lain.',
            'created_at' => now(),
        ]);

        $this->actingAs($pic)
            ->post(route('profile.update'), [
                'action' => 'profile',
                'nama' => 'PIC Diperbarui',
                'email' => $pic->email,
                'no_telpon' => '08123456789',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('PIC Diperbarui', DB::table('users')->where('id', $pic->id)->value('nama'));

        $this->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Informasi akun.')
            ->assertDontSee('Informasi akun lain.');

        $this->post(route('notifications.read', $otherNotificationId))->assertRedirect();
        $this->assertNull(DB::table('notifikasi')->where('id', $otherNotificationId)->value('dibaca_at'));

        $this->post(route('notifications.read', $notificationId))->assertSessionHas('success');
        $this->assertNotNull(DB::table('notifikasi')->where('id', $notificationId)->value('dibaca_at'));
    }

    private function createUser(string $role, string $username): User
    {
        return User::query()->create([
            'nama' => 'Mahasiswa '.$username,
            'nim' => $role === 'mahasiswa' ? 'NIM-'.$username : null,
            'email' => $username.'@example.test',
            'username' => $username,
            'password' => Hash::make('password-123'),
            'role' => $role,
            'status' => 'aktif',
        ]);
    }

    private function createCompetition(User $pic, string $status): int
    {
        return (int) DB::table('lomba')->insertGetId([
            'pic_id' => $pic->id,
            'judul' => 'Lomba Uji',
            'deskripsi' => 'Deskripsi lomba.',
            'penyelenggara' => 'Penyelenggara',
            'tanggal_mulai' => '2027-02-10',
            'tanggal_selesai' => '2027-02-12',
            'deadline_pendaftaran' => '2027-02-05',
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createRegistration(int $competitionId, User $student, string $status): int
    {
        return (int) DB::table('pendaftaran_lomba')->insertGetId([
            'lomba_id' => $competitionId,
            'mahasiswa_id' => $student->id,
            'tanggal_daftar' => now(),
            'status' => $status,
            'created_at' => now(),
        ]);
    }
}
