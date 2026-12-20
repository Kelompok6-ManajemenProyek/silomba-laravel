<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PicDashboardTest extends TestCase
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
            $table->string('tingkat', 50)->nullable();
            $table->string('status');
            $table->date('deadline_pendaftaran');
            $table->timestamps();
        });

        Schema::create('pendaftaran_lomba', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('lomba_id');
            $table->unsignedBigInteger('mahasiswa_id');
            $table->string('status');
        });

        Schema::create('sertifikat', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pic_id');
        });

        Schema::create('notifikasi', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->dateTime('dibaca_at')->nullable();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('sertifikat');
        Schema::dropIfExists('pendaftaran_lomba');
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('lomba');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_pic_dashboard_shows_counts_and_only_its_own_competitions(): void
    {
        $pic = $this->createUser('pic', 'pic_satu');
        $otherPic = $this->createUser('pic', 'pic_dua');

        $waitingId = $this->createCompetition($pic, 'menunggu', 'Lomba Menunggu');
        $this->createCompetition($pic, 'disetujui', 'Lomba Perlu Dilengkapi');
        $publishedId = $this->createCompetition($pic, 'dipublikasikan', 'Lomba Dipublikasikan');
        $this->createCompetition($otherPic, 'menunggu', 'Lomba PIC Lain');

        DB::table('pendaftaran_lomba')->insert([
            ['lomba_id' => $waitingId, 'mahasiswa_id' => 101, 'status' => 'menunggu'],
            ['lomba_id' => $waitingId, 'mahasiswa_id' => 102, 'status' => 'diterima'],
            ['lomba_id' => $publishedId, 'mahasiswa_id' => 103, 'status' => 'menunggu'],
        ]);
        DB::table('sertifikat')->insert(['pic_id' => $pic->id]);
        DB::table('sertifikat')->insert(['pic_id' => $otherPic->id]);

        $response = $this->actingAs($pic)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Dashboard PIC')
            ->assertSee('Lomba Menunggu')
            ->assertDontSee('Lomba PIC Lain')
            ->assertViewHas('counts', function (array $counts): bool {
                return $counts['lomba'] === 3
                    && $counts['menunggu_verifikasi'] === 1
                    && $counts['perlu_lengkapi'] === 1
                    && $counts['siap_publikasi'] === 0
                    && $counts['dipublikasikan'] === 1
                    && $counts['peserta'] === 3
                    && $counts['peserta_menunggu'] === 2
                    && $counts['sertifikat'] === 1;
            });
    }

    public function test_student_dashboard_shows_student_features(): void
    {
        $student = $this->createUser('mahasiswa', 'mahasiswa_satu');

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Mahasiswa')
            ->assertSee('Cari Lomba');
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

    private function createCompetition(User $pic, string $status, string $title): int
    {
        return (int) DB::table('lomba')->insertGetId([
            'pic_id' => $pic->id,
            'judul' => $title,
            'status' => $status,
            'deadline_pendaftaran' => now()->addDays(7)->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
