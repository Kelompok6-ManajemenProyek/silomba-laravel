<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase as BaseTestCase;

class AuthenticationTest extends BaseTestCase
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
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_login_and_registration_pages_render(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Selamat Datang!');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Buat Akun');
    }

    public function test_login_accepts_a_hashed_password(): void
    {
        $user = $this->createUser(Hash::make('password-123'));

        $response = $this->post(route('login.store'), [
            'username' => $user->email,
            'password' => 'password-123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_rehashes_a_legacy_plaintext_password(): void
    {
        $user = $this->createUser('legacy-password');

        $response = $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'legacy-password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame('legacy-password', $user->fresh()->password);
        $this->assertTrue(Hash::check('legacy-password', $user->fresh()->password));
    }

    public function test_inactive_accounts_cannot_login(): void
    {
        $user = $this->createUser(Hash::make('password-123'), 'nonaktif');

        $this->from(route('login'))
            ->post(route('login.store'), [
                'username' => $user->username,
                'password' => 'password-123',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_registration_stores_a_hashed_password(): void
    {
        $this->post(route('register.store'), [
            'role' => 'mahasiswa',
            'nama' => 'Mahasiswa Uji',
            'nim' => '230099',
            'email' => 'uji@example.test',
            'username' => 'mahasiswa_uji',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
            'persetujuan' => '1',
        ])->assertRedirect(route('login'));

        $user = User::query()->where('username', 'mahasiswa_uji')->firstOrFail();

        $this->assertSame('mahasiswa', $user->role);
        $this->assertSame('aktif', $user->status);
        $this->assertTrue(Hash::check('password-123', $user->password));
    }

    private function createUser(string $password, string $status = 'aktif'): User
    {
        return User::query()->create([
            'nama' => 'Pengguna Uji',
            'nim' => '230001',
            'email' => 'uji@example.test',
            'username' => 'pengguna_uji',
            'password' => $password,
            'role' => 'mahasiswa',
            'status' => $status,
        ]);
    }
}
