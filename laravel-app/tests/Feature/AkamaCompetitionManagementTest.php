<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AkamaCompetitionManagementTest extends TestCase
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
            $table->string('lokasi', 255)->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->date('deadline_pendaftaran');
            $table->string('poster', 255)->nullable();
            $table->string('link_pendaftaran', 255)->nullable();
            $table->string('link_panduan', 255)->nullable();
            $table->string('kontak_person', 255)->nullable();
            $table->string('status');
            $table->text('catatan_verifikasi')->nullable();
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notifikasi', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('judul', 200);
            $table->text('pesan');
            $table->string('tautan', 255)->nullable();
            $table->dateTime('dibaca_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('lomba');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_akama_can_approve_a_submission_and_notify_the_pic(): void
    {
        $akama = $this->createUser('akama', 'akama_uji');
        $pic = $this->createUser('pic', 'pic_uji');
        $competitionId = $this->createCompetition($pic, 'menunggu');

        $this->actingAs($akama)
            ->post(route('akama.competitions.act', $competitionId), [
                'aksi' => 'setujui',
                'catatan' => 'Lengkapi panduan lomba.',
                'filter' => 'menunggu',
            ])
            ->assertRedirect(route('akama.competitions.index', ['status' => 'menunggu']))
            ->assertSessionHas('success');

        $competition = DB::table('lomba')->find($competitionId);
        $this->assertSame('disetujui', $competition->status);
        $this->assertSame('Lengkapi panduan lomba.', $competition->catatan_verifikasi);
        $this->assertSame($akama->id, $competition->verified_by);
        $this->assertNotNull($competition->verified_at);

        $notification = DB::table('notifikasi')->first();
        $this->assertSame($pic->id, $notification->user_id);
        $this->assertSame('Pengajuan Lomba Disetujui', $notification->judul);
        $this->assertSame('/pic/competitions/'.$competitionId.'/complete', $notification->tautan);
    }

    public function test_akama_can_view_and_reject_pending_submissions(): void
    {
        $akama = $this->createUser('akama', 'akama_uji');
        $pic = $this->createUser('pic', 'pic_uji');
        $competitionId = $this->createCompetition($pic, 'menunggu');

        $this->actingAs($akama)
            ->get(route('akama.competitions.index', ['status' => 'semua']))
            ->assertOk()
            ->assertSee('Lomba Uji')
            ->assertSee('Setujui')
            ->assertSee('Tolak');

        $this->post(route('akama.competitions.act', $competitionId), [
            'aksi' => 'tolak',
            'catatan' => 'Data lomba belum lengkap.',
        ])->assertSessionHas('success');

        $competition = DB::table('lomba')->find($competitionId);
        $this->assertSame('ditolak', $competition->status);
        $this->assertSame('Data lomba belum lengkap.', $competition->catatan_verifikasi);
        $this->assertSame(0, DB::table('notifikasi')->count());
    }

    public function test_akama_can_publish_ready_competitions_and_mark_them_complete(): void
    {
        $akama = $this->createUser('akama', 'akama_uji');
        $pic = $this->createUser('pic', 'pic_uji');
        $competitionId = $this->createCompetition($pic, 'siap_publikasi');

        $this->actingAs($akama)
            ->post(route('akama.competitions.act', $competitionId), [
                'aksi' => 'publikasikan',
            ])
            ->assertSessionHas('success');
        $this->assertSame('dipublikasikan', DB::table('lomba')->find($competitionId)->status);

        $this->post(route('akama.competitions.act', $competitionId), [
            'aksi' => 'selesaikan',
        ])->assertSessionHas('success');
        $this->assertSame('selesai', DB::table('lomba')->find($competitionId)->status);
    }

    public function test_akama_cannot_publish_a_competition_that_is_not_ready(): void
    {
        $akama = $this->createUser('akama', 'akama_uji');
        $pic = $this->createUser('pic', 'pic_uji');
        $competitionId = $this->createCompetition($pic, 'menunggu');

        $this->actingAs($akama)
            ->post(route('akama.competitions.act', $competitionId), [
                'aksi' => 'publikasikan',
            ])
            ->assertSessionHas('error');

        $this->assertSame('menunggu', DB::table('lomba')->find($competitionId)->status);
    }

    public function test_non_akama_users_cannot_access_the_review_list(): void
    {
        $pic = $this->createUser('pic', 'pic_uji');

        $this->actingAs($pic)
            ->get(route('akama.competitions.index'))
            ->assertForbidden();
    }

    private function createUser(string $role, string $username): User
    {
        return User::query()->create([
            'nama' => 'Pengguna '.$username,
            'nim' => null,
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
            'kategori' => 'Akademik',
            'deskripsi' => 'Deskripsi lomba.',
            'penyelenggara' => 'Penyelenggara',
            'tingkat' => 'Nasional',
            'lokasi' => 'Padang',
            'tanggal_mulai' => '2027-02-10',
            'tanggal_selesai' => '2027-02-12',
            'deadline_pendaftaran' => '2027-02-05',
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
