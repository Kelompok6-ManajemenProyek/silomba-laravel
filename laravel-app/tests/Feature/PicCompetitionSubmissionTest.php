<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PicCompetitionSubmissionTest extends TestCase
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
            $table->string('link_panduan', 255)->nullable();
            $table->string('kontak_person', 255)->nullable();
            $table->string('status');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('lomba');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_pic_can_submit_a_competition_without_a_poster(): void
    {
        $pic = $this->createUser('pic');

        $this->actingAs($pic)
            ->post(route('pic.competitions.store'), $this->validSubmission())
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success', 'Pengajuan lomba berhasil dikirim ke AKAMA.');

        $competition = DB::table('lomba')->first();

        $this->assertNotNull($competition);
        $this->assertSame($pic->id, $competition->pic_id);
        $this->assertSame('Lomba Uji', $competition->judul);
        $this->assertSame('menunggu', $competition->status);
        $this->assertNull($competition->poster);
    }

    public function test_pic_can_open_the_submission_form(): void
    {
        $this->actingAs($this->createUser('pic'))
            ->get(route('pic.competitions.create'))
            ->assertOk()
            ->assertSee('Ajukan Lomba')
            ->assertSee(route('pic.competitions.store'), false)
            ->assertSee('Kirim Pengajuan');
    }

    public function test_pic_can_complete_an_approved_competition(): void
    {
        $pic = $this->createUser('pic');
        $competitionId = $this->createApprovedCompetition($pic);

        $this->actingAs($pic)
            ->get(route('pic.competitions.complete', $competitionId))
            ->assertOk()
            ->assertSee('Lengkapi Detail Lomba')
            ->assertSee(route('pic.competitions.complete.store', $competitionId), false);

        $this->post(route('pic.competitions.complete.store', $competitionId), [
            'link_panduan' => 'https://example.test/panduan',
            'kontak_person' => 'Panitia Uji',
        ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success', 'Detail lomba tersimpan dan menunggu publikasi AKAMA.');

        $competition = DB::table('lomba')->find($competitionId);
        $this->assertSame('https://example.test/panduan', $competition->link_panduan);
        $this->assertSame('Panitia Uji', $competition->kontak_person);
        $this->assertSame('siap_publikasi', $competition->status);
    }

    public function test_pic_cannot_complete_another_pics_competition(): void
    {
        $owner = $this->createUser('pic');
        $otherPic = User::query()->create([
            'nama' => 'PIC Lain',
            'nim' => null,
            'email' => 'pic_lain@example.test',
            'username' => 'pic_lain',
            'password' => Hash::make('password-123'),
            'role' => 'pic',
            'status' => 'aktif',
        ]);
        $competitionId = $this->createApprovedCompetition($owner);

        $this->actingAs($otherPic)
            ->get(route('pic.competitions.complete', $competitionId))
            ->assertNotFound();
    }

    public function test_completion_requires_a_valid_http_or_https_guide_url(): void
    {
        $pic = $this->createUser('pic');
        $competitionId = $this->createApprovedCompetition($pic);

        $this->actingAs($pic)
            ->from(route('pic.competitions.complete', $competitionId))
            ->post(route('pic.competitions.complete.store', $competitionId), [
                'link_panduan' => 'javascript:alert(1)',
                'kontak_person' => '',
            ])
            ->assertRedirect(route('pic.competitions.complete', $competitionId))
            ->assertSessionHasErrors('link_panduan');

        $this->assertSame('disetujui', DB::table('lomba')->find($competitionId)->status);
    }

    public function test_invalid_competition_dates_are_rejected(): void
    {
        $pic = $this->createUser('pic');

        $this->actingAs($pic)
            ->from(route('pic.competitions.create'))
            ->post(route('pic.competitions.store'), array_merge(
                $this->validSubmission(),
                [
                    'deadline_pendaftaran' => '2027-02-02',
                    'tanggal_mulai' => '2027-02-01',
                    'tanggal_selesai' => '2027-01-31',
                ]
            ))
            ->assertRedirect(route('pic.competitions.create'))
            ->assertSessionHasErrors(['deadline_pendaftaran', 'tanggal_selesai']);

        $this->assertSame(0, DB::table('lomba')->count());
    }

    public function test_non_pic_users_cannot_open_the_submission_form(): void
    {
        $student = $this->createUser('mahasiswa');

        $this->actingAs($student)
            ->get(route('pic.competitions.create'))
            ->assertForbidden();
    }

    private function createUser(string $role): User
    {
        return User::query()->create([
            'nama' => 'Pengguna Uji',
            'nim' => null,
            'email' => $role.'@example.test',
            'username' => $role.'_uji',
            'password' => Hash::make('password-123'),
            'role' => $role,
            'status' => 'aktif',
        ]);
    }

    private function validSubmission(): array
    {
        return [
            'judul' => 'Lomba Uji',
            'kategori' => 'Akademik',
            'deskripsi' => 'Deskripsi lomba untuk pengujian.',
            'penyelenggara' => 'Penyelenggara Uji',
            'tingkat' => 'Nasional',
            'lokasi' => 'Padang',
            'tanggal_mulai' => '2027-02-10',
            'tanggal_selesai' => '2027-02-12',
            'deadline_pendaftaran' => '2027-02-05',
        ];
    }

    private function createApprovedCompetition(User $pic): int
    {
        return (int) DB::table('lomba')->insertGetId([
            'pic_id' => $pic->id,
            'judul' => 'Lomba Disetujui',
            'deskripsi' => 'Deskripsi lomba.',
            'penyelenggara' => 'Penyelenggara',
            'tanggal_mulai' => '2027-02-10',
            'tanggal_selesai' => '2027-02-12',
            'deadline_pendaftaran' => '2027-02-05',
            'status' => 'disetujui',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
