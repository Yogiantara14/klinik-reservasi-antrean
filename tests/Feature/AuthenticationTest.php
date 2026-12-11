<?php

namespace Tests\Feature;

use App\Models\Dokter;
use App\Models\JadwalPraktik;
use App\Models\Layanan;
use App\Models\Pasien;
use App\Models\Reservasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_links_to_login_and_patient_registration(): void
    {
        $this->seed();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false)
            ->assertSee(route('reservasi.buat'), false)
            ->assertSee('Reservasi Sekarang')
            ->assertSee('Umum')
            ->assertSee('Spesialis Gigi')
            ->assertSee('Spesialis Mata')
            ->assertSee('Spesialis Kulit')
            ->assertSee('Dokter Umum')
            ->assertSee('Dokter Spesialis Gigi')
            ->assertSee('Dokter Spesialis Mata')
            ->assertSee('Dokter Spesialis Kulit')
            ->assertSee('Setiap hari')
            ->assertSee('Senin–Jumat')
            ->assertSee('07.00–10.00 WITA')
            ->assertSee('Pilih layanan, dokter, tanggal, dan jam kunjungan per slot 30 menit.')
            ->assertSee('Bisa. Pendaftaran langsung di klinik tetap dilayani; tidak menggunakan kuota reservasi online, dan nomor antrean berlanjut dari urutan yang sama.')
            ->assertSee('Ya. Reservasi dapat dibatalkan dari menu Reservasi Saya selama statusnya masih Menunggu. Setelah dipanggil, reservasi tidak dapat dibatalkan.')
            ->assertDontSee('mengubah jadwal');
    }

    public function test_patient_can_view_home_and_guest_reservation_redirects_back_after_login(): void
    {
        $user = User::factory()->create([
            'username' => 'pasien-beranda',
            'password_hash' => Hash::make('kata-sandi'),
            'role' => 'pasien',
        ]);

        $this->get(route('reservasi.buat'))
            ->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'kata-sandi',
        ])->assertRedirect(route('reservasi.buat'));

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('reservasi.buat').'"', false);
    }

    public function test_home_hides_null_clinic_details_and_only_embeds_approved_google_maps_urls(): void
    {
        config(['klinik' => [
            'alamat' => null,
            'telepon' => null,
            'jam_buka' => null,
            'maps_url' => null,
            'maps_embed_url' => null,
        ]]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('[ALAMAT KLINIK]')
            ->assertDontSee('Petunjuk Arah')
            ->assertDontSee('<iframe', false);

        $mapsEmbedUrl = 'https://www.google.com/maps/embed?pb=contoh';
        config(['klinik.maps_embed_url' => $mapsEmbedUrl]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('src="'.$mapsEmbedUrl.'"', false)
            ->assertSee('referrerpolicy="no-referrer-when-downgrade"', false)
            ->assertSee('title="Lokasi Klinik Dr. Wayan Budiana, M.Kes"', false);

        config(['klinik.maps_embed_url' => 'https://maps.google.com/embed?pb=contoh']);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('<iframe', false);
    }

    public function test_guests_can_view_the_schedule_page(): void
    {
        $this->get(route('jadwal'))
            ->assertOk()
            ->assertSee('Jadwal & Dokter');
    }

    public function test_guest_and_patient_pages_render_with_the_responsive_navigation(): void
    {
        $this->seed();

        foreach (['home', 'jadwal', 'login', 'register'] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }

        $user = User::factory()->create(['role' => 'pasien']);
        Pasien::create([
            'id_user' => $user->id_user,
            'nama_lengkap' => 'Pasien Uji',
            'nik' => '1234567890123456',
            'no_whatsapp' => '0811111111',
        ]);

        foreach (['home', 'jadwal', 'reservasi.buat', 'reservasi.saya', 'reservasi.riwayat'] as $routeName) {
            $this->actingAs($user)->get(route($routeName))->assertOk();
        }

        $response = $this->actingAs($user)->get(route('home'))->assertOk();
        $content = $response->getContent();

        $this->assertStringContainsString('data-public-menu-toggle', $content);
        $this->assertStringContainsString('aria-controls="menu-publik"', $content);
        $this->assertStringContainsString('id="menu-publik" data-public-menu', $content);
        $this->assertSame(1, preg_match('/<div id="menu-publik" data-public-menu\b[^>]*>(.*?)<\/div>\s*<\/header>/s', $content, $drawer));

        foreach (['reservasi.saya', 'reservasi.riwayat', 'reservasi.buat'] as $routeName) {
            $this->assertStringContainsString('href="'.route($routeName).'"', $drawer[1]);
        }
        $this->assertStringContainsString('Keluar', $drawer[1]);
        $this->assertStringContainsString('method="POST" action="'.route('logout').'"', $drawer[1]);
        $this->assertStringContainsString('name="_token"', $drawer[1]);
    }

    public function test_schedule_page_shows_available_quota_for_online_non_cancelled_reservations(): void
    {
        $layanan = Layanan::create(['nama_layanan' => 'Umum']);
        $userDokter = User::factory()->create(['role' => 'dokter']);
        $dokter = Dokter::create([
            'id_user' => $userDokter->id_user,
            'nama_dokter' => 'Dokter Uji',
            'spesialisasi' => 'Umum',
        ]);
        $tanggal = today()->addDay()->toDateString();
        $hari = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'][Carbon::parse($tanggal)->dayOfWeekIso - 1];
        $jadwal = JadwalPraktik::create([
            'id_dokter' => $dokter->id_dokter,
            'id_layanan' => $layanan->id_layanan,
            'hari_praktik' => $hari,
            'jam_mulai' => '18:00:00',
            'jam_selesai' => '20:00:00',
            'kuota_per_slot' => 2,
        ]);
        $pasien = Pasien::create([
            'nama_lengkap' => 'Pasien Uji',
            'nik' => '1234567890123456',
            'no_whatsapp' => '0811111111',
        ]);

        foreach ([
            ['sumber_pendaftaran' => 'online', 'status' => 'menunggu'],
            ['sumber_pendaftaran' => 'online', 'status' => 'dibatalkan'],
            ['sumber_pendaftaran' => 'walk_in', 'status' => 'menunggu'],
        ] as $index => $data) {
            Reservasi::create([
                'id_pasien' => $pasien->id_pasien,
                'id_jadwal' => $jadwal->id_jadwal,
                'id_layanan' => $layanan->id_layanan,
                'tanggal_kunjungan' => $tanggal,
                'jam_kunjungan' => '18:00:00',
                'nomor_antrean' => $index + 1,
                'sumber_pendaftaran' => $data['sumber_pendaftaran'],
                'status' => $data['status'],
                'jumlah_dilewati' => 0,
            ]);
        }

        $this->get(route('jadwal', ['tanggal' => $tanggal]))
            ->assertOk()
            ->assertSee('18.00')
            ->assertSee('sisa 1')
            ->assertSee(route('reservasi.buat', ['jadwal' => $jadwal->id_jadwal, 'tanggal' => $tanggal]));
    }

    public function test_registration_form_limits_nik_to_16_numeric_digits(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('inputmode="numeric"', false)
            ->assertSee('pattern="[0-9]{16}"', false)
            ->assertSee('maxlength="16"', false);
    }

    public function test_registration_rejects_a_nik_that_is_not_exactly_16_digits(): void
    {
        foreach (['123456789012345', '12345678901234567'] as $nik) {
            $this->from(route('register'))
                ->post(route('register.store'), [...$this->registrationData(), 'nik' => $nik])
                ->assertRedirect(route('register'))
                ->assertSessionHasErrors('nik');
        }
    }

    public function test_patient_registration_creates_a_linked_user_and_patient(): void
    {
        $response = $this->post(route('register.store'), $this->registrationData());

        $response->assertRedirect(route('home'));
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

    public function test_registration_links_an_existing_walk_in_patient_and_updates_identity(): void
    {
        $walkIn = Pasien::create([
            'nama_lengkap' => 'Nama Lama',
            'nik' => '1234567890123456',
            'no_whatsapp' => '0811111111',
        ]);

        $response = $this->post(route('register.store'), $this->registrationData());

        $response->assertRedirect(route('home'));
        $this->assertDatabaseCount('pasien', 1);
        $this->assertDatabaseHas('pasien', [
            'id_pasien' => $walkIn->id_pasien,
            'nama_lengkap' => 'Pasien Baru',
            'nik' => '1234567890123456',
            'no_whatsapp' => '+628123456789',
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
        Dokter::create([
            'id_user' => $doctor->id_user,
            'nama_dokter' => 'Dokter Satu',
            'spesialisasi' => 'Umum',
        ]);

        foreach ([
            ['username' => 'admin', 'path' => route('admin.dashboard'), 'greeting' => 'Selamat datang, admin'],
            ['username' => 'pasien', 'path' => route('home'), 'greeting' => 'Reservasi Klinik'],
            ['username' => 'dokter1', 'path' => route('dokter.jadwal-saya'), 'greeting' => 'Jadwal Saya'],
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

    public function test_patient_is_returned_to_requested_reservation_page_after_login(): void
    {
        $user = User::factory()->create(['username' => 'pasien', 'role' => 'pasien']);
        Pasien::create([
            'id_user' => $user->id_user,
            'nama_lengkap' => 'Nama Pasien',
            'nik' => '1234567890123456',
            'no_whatsapp' => '0811111111',
        ]);
        $layanan = Layanan::create(['nama_layanan' => 'Umum']);
        $userDokter = User::factory()->create(['role' => 'dokter']);
        $dokter = Dokter::create([
            'id_user' => $userDokter->id_user,
            'nama_dokter' => 'Dokter Uji',
            'spesialisasi' => 'Umum',
        ]);
        $tanggal = today()->addDay()->toDateString();
        $jadwal = JadwalPraktik::create([
            'id_dokter' => $dokter->id_dokter,
            'id_layanan' => $layanan->id_layanan,
            'hari_praktik' => ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'][Carbon::parse($tanggal)->dayOfWeekIso - 1],
            'jam_mulai' => '18:00:00',
            'jam_selesai' => '20:00:00',
            'kuota_per_slot' => 2,
        ]);
        $tujuan = route('reservasi.buat', ['jadwal' => $jadwal->id_jadwal, 'tanggal' => $tanggal]);

        $this->get($tujuan)->assertRedirect(route('login'));
        $this->post(route('login.store'), ['username' => 'pasien', 'password' => 'password'])
            ->assertRedirect($tujuan);
        $this->get($tujuan)->assertOk()->assertSee('Buat Reservasi');
    }

    public function test_patient_registration_returns_to_the_intended_page(): void
    {
        $tujuan = route('reservasi.buat', ['jadwal' => 8, 'tanggal' => '2026-11-23']);

        $this->withSession(['url.intended' => $tujuan])
            ->post(route('register.store'), $this->registrationData())
            ->assertRedirect($tujuan);
    }

    public function test_admin_and_doctor_login_ignore_a_patient_destination(): void
    {
        foreach ([
            ['username' => 'admin', 'role' => 'admin', 'tujuan' => route('admin.dashboard')],
            ['username' => 'dokter1', 'role' => 'dokter', 'tujuan' => route('dokter.jadwal-saya')],
        ] as $login) {
            User::factory()->create(['username' => $login['username'], 'role' => $login['role']]);
            $this->withSession(['url.intended' => route('reservasi.buat', ['jadwal' => 3, 'tanggal' => '2026-11-23'])])
                ->post(route('login.store'), ['username' => $login['username'], 'password' => 'password'])
                ->assertRedirect($login['tujuan']);
            $this->post(route('logout'));
        }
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

    public function test_admin_and_doctor_receive_forbidden_on_patient_pages(): void
    {
        foreach (['admin', 'dokter'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            foreach (['reservasi.buat', 'reservasi.saya', 'reservasi.riwayat'] as $routeName) {
                $this->actingAs($user)
                    ->get(route($routeName))
                    ->assertForbidden()
                    ->assertSee('Anda tidak memiliki izin untuk membuka halaman ini.');
            }
        }
    }

    public function test_logout_ends_the_authenticated_session(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('home'));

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
