<?php

namespace Tests\Feature;

use App\Models\Dokter;
use App\Models\Pasien;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_links_to_login_and_patient_registration(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false);
    }

    public function test_patient_registration_creates_a_linked_user_and_patient(): void
    {
        $response = $this->post(route('register.store'), $this->registrationData());

        $response->assertRedirect(route('pasien.reservasi-saya'));
        $this->assertDatabaseHas('users', ['username' => 'pasienbaru', 'role' => 'pasien']);
        $this->assertDatabaseHas('pasien', [
            'nama_lengkap' => 'Pasien Baru',
            'nik' => '1234567890123456',
            'no_whatsapp' => '+628123456789',
        ]);

        $user = User::query()->where('username', 'pasienbaru')->firstOrFail();
        $pasien = Pasien::query()->where('nik', '1234567890123456')->firstOrFail();

        $this->assertSame($user->id_user, $pasien->id_user);
        $this->assertTrue(Hash::check('rahasia123', $user->getAuthPassword()));
        $this->assertSame('Pasien Baru', $user->nama_tampil);
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_links_an_existing_walk_in_patient_without_overwriting_identity(): void
    {
        $walkIn = Pasien::create([
            'nama_lengkap' => 'Nama Lama',
            'nik' => '1234567890123456',
            'no_whatsapp' => '0811111111',
        ]);

        $response = $this->post(route('register.store'), $this->registrationData());

        $response->assertRedirect(route('pasien.reservasi-saya'));
        $this->assertDatabaseCount('pasien', 1);
        $this->assertDatabaseHas('pasien', [
            'id_pasien' => $walkIn->id_pasien,
            'nama_lengkap' => 'Nama Lama',
            'nik' => '1234567890123456',
            'no_whatsapp' => '0811111111',
        ]);
        $this->assertNotNull($walkIn->fresh()->id_user);
    }

    public function test_registration_rejects_a_nik_already_linked_to_an_account(): void
    {
        $user = User::factory()->create(['username' => 'pasienlama', 'role' => 'pasien']);
        Pasien::create([
            'id_user' => $user->id_user,
            'nama_lengkap' => 'Pasien Lama',
            'nik' => '1234567890123456',
            'no_whatsapp' => '0811111111',
        ]);

        $this->from(route('register'))
            ->post(route('register.store'), $this->registrationData())
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['nik' => 'NIK sudah terdaftar']);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('pasien', 1);
    }

    public function test_each_role_is_redirected_to_its_own_start_page_after_login(): void
    {
        $admin = User::factory()->create(['username' => 'admin', 'role' => 'admin']);
        $patient = User::factory()->create(['username' => 'pasien', 'role' => 'pasien']);
        Pasien::create([
            'id_user' => $patient->id_user,
            'nama_lengkap' => 'Nama Pasien',
            'nik' => '1234567890123456',
            'no_whatsapp' => '0811111111',
        ]);
        $doctor = User::factory()->create(['username' => 'dokter1', 'role' => 'dokter']);
        Dokter::create(['id_user' => $doctor->id_user, 'nama_dokter' => 'Dokter Satu']);

        foreach ([
            ['username' => 'admin', 'path' => route('admin.dashboard'), 'greeting' => 'Selamat datang, admin'],
            ['username' => 'pasien', 'path' => route('pasien.reservasi-saya'), 'greeting' => 'Selamat datang, Nama Pasien'],
            ['username' => 'dokter1', 'path' => route('dokter.jadwal-saya'), 'greeting' => 'Selamat datang, Dokter Satu'],
        ] as $login) {
            $this->post(route('login.store'), ['username' => $login['username'], 'password' => 'password'])
                ->assertRedirect($login['path']);
            $this->get($login['path'])->assertOk()->assertSee($login['greeting']);
            $this->post(route('logout'));
        }
    }

    public function test_invalid_login_uses_the_same_generic_error_for_unknown_username_and_wrong_password(): void
    {
        User::factory()->create(['username' => 'akunada']);

        $this->from(route('login'))
            ->post(route('login.store'), ['username' => 'akunada', 'password' => 'salah'])
            ->assertSessionHasErrors(['username' => 'Username atau kata sandi salah']);

        $this->from(route('login'))
            ->post(route('login.store'), ['username' => 'tidakada', 'password' => 'salah'])
            ->assertSessionHasErrors(['username' => 'Username atau kata sandi salah']);
    }

    public function test_authenticated_users_are_redirected_away_from_login_and_registration(): void
    {
        $user = User::factory()->create(['username' => 'admin', 'role' => 'admin']);

        $this->actingAs($user)
            ->get(route('login'))
            ->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));

        $this->get(route('register'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        User::factory()->create(['username' => 'akunada']);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.store'), ['username' => 'akunada', 'password' => 'salah']);
        }

        $this->post(route('login.store'), ['username' => 'akunada', 'password' => 'password'])
            ->assertSessionHasErrors(['username' => 'Username atau kata sandi salah']);
    }

    public function test_user_with_the_wrong_role_receives_a_friendly_forbidden_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('pasien.reservasi-saya'))
            ->assertForbidden()
            ->assertSee('Anda tidak memiliki izin untuk membuka halaman ini.');
    }

    public function test_logout_ends_the_authenticated_session(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    private function registrationData(): array
    {
        return [
            'nama_lengkap' => 'Pasien Baru',
            'nik' => '1234567890123456',
            'no_whatsapp' => '+628123456789',
            'username' => 'pasienbaru',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ];
    }
}
