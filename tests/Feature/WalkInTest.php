<?php

namespace Tests\Feature;

use App\Models\Dokter;
use App\Models\JadwalPraktik;
use App\Models\Layanan;
use App\Models\Pasien;
use App\Models\Reservasi;
use App\Models\User;
use App\Support\SlotJadwal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WalkInTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-20 09:00:00', 'Asia/Makassar'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_only_admin_can_access_walk_in_page(): void
    {
        $this->get(route('admin.walk-in.index'))->assertRedirect(route('login'));

        foreach (['pasien', 'dokter'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('admin.walk-in.index'))
                ->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.walk-in.index'))
            ->assertOk()
            ->assertSee('Pendaftaran Walk-in');
    }

    public function test_nik_search_finds_or_does_not_find_a_patient_and_requires_16_digits(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pasien = Pasien::create([
            'nama_lengkap' => 'Pasien Walk-in',
            'nik' => '1234567890123456',
            'no_whatsapp' => '081234567890',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.walk-in.index'))
            ->assertOk()
            ->assertSee('method="GET"', false);

        $this->get(route('admin.walk-in.index', ['nik' => $pasien->nik]))
            ->assertOk()
            ->assertSee('Pasien ditemukan')
            ->assertSee('Pasien Walk-in')
            ->assertSee('Pilih layanan dan jadwal')
            ->assertSee('Tanggal kunjungan: Jumat, 20 November 2026');

        $this->actingAs($admin)
            ->get(route('admin.walk-in.index', ['nik' => '123456789012345']))
            ->assertSessionHasErrors('nik');

        $this->actingAs($admin)
            ->get(route('admin.walk-in.index', ['nik' => '9999999999999999']))
            ->assertOk()
            ->assertSee('Pasien tidak ditemukan')
            ->assertSee('Nama lengkap')
            ->assertSee('name="nik" value="9999999999999999"', false);

        $this->get('/admin/walk-in/cari-nik')->assertNotFound();
    }

    public function test_new_walk_in_patient_is_created_without_account_and_reservation_is_today(): void
    {
        [$layanan, $jadwal] = $this->createSchedule('umum');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.walk-in.index'))
            ->assertOk();

        $this->get(route('admin.walk-in.index', ['nik' => '1234567890123456']))
            ->assertOk()
            ->assertSee('Pasien tidak ditemukan');

        $response = $this->post(route('admin.walk-in.store'), [
            'nik' => '1234567890123456',
            'nama_lengkap' => 'Pasien Baru',
            'no_whatsapp' => '081234567890',
            'id_jadwal' => $jadwal->id_jadwal,
        ]);

        $pasien = Pasien::query()->where('nik', '1234567890123456')->firstOrFail();
        $reservasi = Reservasi::query()->where('id_pasien', $pasien->id_pasien)->firstOrFail();
        $urlHasil = route('admin.walk-in.index', [
            'nik' => $pasien->nik,
            'reservasi' => $reservasi->id_reservasi,
        ]);
        $response->assertRedirect($urlHasil);
        $this->get($urlHasil)
            ->assertOk()
            ->assertSee('Pendaftaran berhasil')
            ->assertSee('Jam / Slot kunjungan: 18.00 WITA');
        $this->get($urlHasil)
            ->assertOk()
            ->assertSee('Pendaftaran berhasil')
            ->assertSee((string) $reservasi->nomor_antrean);

        /*
         * Data walk-in dibuat melalui POST dan hasil selalu ditampilkan lewat GET
         * supaya muat ulang browser tidak mengirim ulang formulir.
         */
        $this->assertDatabaseHas('pasien', [
            'id_pasien' => $pasien->id_pasien,
            'nik' => '1234567890123456',
            'nama_lengkap' => 'Pasien Baru',
        ]);
        $this->assertNull($pasien->id_user);

        $this->assertDatabaseHas('reservasi', [
            'id_pasien' => $pasien->id_pasien,
            'id_jadwal' => $jadwal->id_jadwal,
            'id_layanan' => $layanan->id_layanan,
            'tanggal_kunjungan' => '2026-11-20',
            'jam_kunjungan' => '18:00:00',
            'sumber_pendaftaran' => 'walk_in',
            'status' => 'menunggu',
            'jumlah_dilewati' => 0,
        ]);
    }

    public function test_walk_in_does_not_use_quota_and_continues_online_queue_number(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-20 09:40:00', 'Asia/Makassar'));
        [$layanan, $jadwal] = $this->createSchedule('umum', '09:00:00', '11:00:00', 2);
        $pasienWalkIn = Pasien::create([
            'nama_lengkap' => 'Pasien Walk-in',
            'nik' => '1111111111111111',
            'no_whatsapp' => '0811111111',
        ]);
        $pasienOnline = Pasien::create([
            'nama_lengkap' => 'Pasien Online',
            'nik' => '2222222222222222',
            'no_whatsapp' => '0822222222',
        ]);

        Reservasi::create([
            'id_pasien' => $pasienOnline->id_pasien,
            'id_jadwal' => $jadwal->id_jadwal,
            'id_layanan' => $layanan->id_layanan,
            'tanggal_kunjungan' => '2026-11-20',
            'jam_kunjungan' => '09:30:00',
            'nomor_antrean' => 1,
            'sumber_pendaftaran' => 'online',
            'status' => 'menunggu',
            'jumlah_dilewati' => 0,
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->post(route('admin.walk-in.store'), [
                'nik' => $pasienWalkIn->nik,
                'id_jadwal' => $jadwal->id_jadwal,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('reservasi', [
            'id_pasien' => $pasienWalkIn->id_pasien,
            'jam_kunjungan' => '09:40:00',
            'nomor_antrean' => 2,
            'sumber_pendaftaran' => 'walk_in',
        ]);
        $this->assertSame(1, app(SlotJadwal::class)->kuotaTersisa($jadwal, '2026-11-20', '09:30:00'));
        $this->assertSame(2, app(SlotJadwal::class)->kuotaTersisa($jadwal, '2026-11-20', '10:00:00'));
    }

    public function test_wrong_day_and_finished_schedule_are_rejected(): void
    {
        [$layanan, $jadwal] = $this->createSchedule('umum', '07:00:00', '10:00:00');
        $jadwal->update(['hari_praktik' => 'sabtu']);
        $pasien = Pasien::create([
            'nama_lengkap' => 'Pasien',
            'nik' => '3333333333333333',
            'no_whatsapp' => '0833333333',
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.walk-in.index'))
            ->post(route('admin.walk-in.store'), [
                'nik' => $pasien->nik,
                'id_jadwal' => $jadwal->id_jadwal,
            ])
            ->assertSessionHasErrors('id_jadwal');

        $jadwal->update(['hari_praktik' => 'jumat']);
        Carbon::setTestNow(Carbon::parse('2026-11-20 11:00:00', 'Asia/Makassar'));

        $this->actingAs($admin)
            ->get(route('admin.walk-in.index', ['nik' => $pasien->nik]))
            ->assertOk()
            ->assertSee('Tidak ada jadwal praktik yang masih berlangsung hari ini.')
            ->assertDontSee($layanan->nama_layanan);

        $this->actingAs($admin)
            ->from(route('admin.walk-in.index'))
            ->post(route('admin.walk-in.store'), [
                'nik' => $pasien->nik,
                'id_jadwal' => $jadwal->id_jadwal,
            ])
            ->assertSessionHasErrors([
                'id_jadwal' => 'Pendaftaran ditolak karena waktu praktik jadwal ini sudah selesai.',
            ]);

        $this->assertDatabaseMissing('reservasi', [
            'id_pasien' => $pasien->id_pasien,
            'id_jadwal' => $jadwal->id_jadwal,
            'sumber_pendaftaran' => 'walk_in',
        ]);
    }

    public function test_duplicate_walk_in_reservation_is_rejected(): void
    {
        [$layanan, $jadwal] = $this->createSchedule();
        $pasien = Pasien::create([
            'nama_lengkap' => 'Pasien',
            'nik' => '4444444444444444',
            'no_whatsapp' => '0844444444',
        ]);
        Reservasi::create([
            'id_pasien' => $pasien->id_pasien,
            'id_jadwal' => $jadwal->id_jadwal,
            'id_layanan' => $layanan->id_layanan,
            'tanggal_kunjungan' => '2026-11-20',
            'jam_kunjungan' => '18:00:00',
            'nomor_antrean' => 1,
            'sumber_pendaftaran' => 'walk_in',
            'status' => 'menunggu',
            'jumlah_dilewati' => 0,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->from(route('admin.walk-in.index'))
            ->post(route('admin.walk-in.store'), [
                'nik' => $pasien->nik,
                'id_jadwal' => $jadwal->id_jadwal,
            ])
            ->assertSessionHasErrors('id_jadwal');
    }

    public function test_walk_in_uses_schedule_start_before_start_and_actual_time_during_schedule(): void
    {
        [$layanan, $jadwal] = $this->createSchedule('Umum', '07:00:00', '13:00:00');

        Carbon::setTestNow(Carbon::parse('2026-11-20 06:30:00', 'Asia/Makassar'));
        $pasienPertama = Pasien::create([
            'nama_lengkap' => 'Pasien Pertama',
            'nik' => '5555555555555555',
            'no_whatsapp' => '0855555555',
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('admin.walk-in.store'), [
                'nik' => $pasienPertama->nik,
                'id_jadwal' => $jadwal->id_jadwal,
            ]);
        $this->assertDatabaseHas('reservasi', [
            'id_pasien' => $pasienPertama->id_pasien,
            'jam_kunjungan' => '07:00:00',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-20 11:40:37', 'Asia/Makassar'));
        $pasienKedua = Pasien::create([
            'nama_lengkap' => 'Pasien Kedua',
            'nik' => '6666666666666666',
            'no_whatsapp' => '0866666666',
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('admin.walk-in.store'), [
                'nik' => $pasienKedua->nik,
                'id_jadwal' => $jadwal->id_jadwal,
            ]);
        $this->assertDatabaseHas('reservasi', [
            'id_pasien' => $pasienKedua->id_pasien,
            'jam_kunjungan' => '11:40:37',
        ]);
        $reservasiWalkIn = Reservasi::query()->where('id_pasien', $pasienKedua->id_pasien)->firstOrFail();

        $this->get(route('admin.walk-in.index', [
            'nik' => $pasienKedua->nik,
            'reservasi' => $reservasiWalkIn->id_reservasi,
        ]))
            ->assertOk()
            ->assertSee('Jam / Slot kunjungan: 11.40 WITA');
    }

    public function test_online_reservation_at_eleven_thirty_precedes_walk_in_at_eleven_forty(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-20 11:40:00', 'Asia/Makassar'));
        [$layanan, $jadwal] = $this->createSchedule('Umum', '07:00:00', '13:00:00');
        $pasienOnline = Pasien::create([
            'nama_lengkap' => 'Pasien Online',
            'nik' => '7777777777777777',
            'no_whatsapp' => '0877777777',
        ]);
        $pasienWalkIn = Pasien::create([
            'nama_lengkap' => 'Pasien Walk-in',
            'nik' => '8888888888888888',
            'no_whatsapp' => '0888888888',
        ]);
        Reservasi::create([
            'id_pasien' => $pasienOnline->id_pasien,
            'id_jadwal' => $jadwal->id_jadwal,
            'id_layanan' => $layanan->id_layanan,
            'tanggal_kunjungan' => '2026-11-20',
            'jam_kunjungan' => '11:30:00',
            'nomor_antrean' => 1,
            'sumber_pendaftaran' => 'online',
            'status' => 'menunggu',
            'jumlah_dilewati' => 0,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('admin.walk-in.store'), [
                'nik' => $pasienWalkIn->nik,
                'id_jadwal' => $jadwal->id_jadwal,
            ])
            ->assertRedirect();

        $this->assertSame(
            ['online', 'walk_in'],
            Reservasi::query()
                ->where('id_jadwal', $jadwal->id_jadwal)
                ->urutanPanggil()
                ->pluck('sumber_pendaftaran')
                ->all(),
        );
        $this->assertSame(
            [690, 700],
            Reservasi::query()
                ->where('id_jadwal', $jadwal->id_jadwal)
                ->urutanPanggil()
                ->get()
                ->map(fn (Reservasi $reservasi): int => $reservasi->urutan_efektif)
                ->all(),
        );
    }

    public function test_walk_in_accepts_schedule_extended_to_one_p_m_at_eleven(): void
    {
        [$layanan, $jadwal] = $this->createSchedule('Umum', '07:00:00', '10:00:00', 5, 'sabtu');
        $admin = User::factory()->create(['role' => 'admin']);
        $pasien = Pasien::create([
            'nama_lengkap' => 'Pasien Walk-in',
            'nik' => '1234567890123456',
            'no_whatsapp' => '081234567890',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.jadwal-praktik.update', $jadwal), [
                'id_dokter' => $jadwal->id_dokter,
                'id_layanan' => $layanan->id_layanan,
                'hari_praktik' => 'sabtu',
                'jam_mulai' => '07:00',
                'jam_selesai' => '13:00',
                'kuota_per_slot' => 5,
            ])
            ->assertRedirect(route('admin.jadwal-praktik.index'))
            ->assertSessionHas('success', 'Jadwal praktik berhasil diperbarui.');

        $this->assertDatabaseHas('jadwal_praktik', [
            'id_jadwal' => $jadwal->id_jadwal,
            'jam_selesai' => '13:00',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-21 11:00:00', 'Asia/Makassar'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('07.00–13.00 WITA');
        $this->get(route('jadwal', ['tanggal' => '2026-11-21']))
            ->assertOk()
            ->assertSee('07.00–13.00 WITA');

        $pasienOnlineUser = User::factory()->create(['role' => 'pasien']);
        Pasien::create([
            'id_user' => $pasienOnlineUser->id_user,
            'nama_lengkap' => 'Pasien Online',
            'nik' => '2222222222222222',
            'no_whatsapp' => '082222222222',
        ]);
        $this->actingAs($pasienOnlineUser)
            ->get(route('reservasi.buat', [
                'layanan' => $layanan->id_layanan,
                'tanggal' => '2026-11-21',
            ]))
            ->assertOk()
            ->assertSee('07.00–13.00 WITA');

        $dokterUser = User::query()->findOrFail($jadwal->dokter->id_user);
        $this->actingAs($dokterUser)
            ->get(route('dokter.jadwal-saya'))
            ->assertOk()
            ->assertSee('07.00–13.00 WITA');

        $this->actingAs($admin);
        $this->get(route('admin.walk-in.index', ['nik' => $pasien->nik]))
            ->assertOk()
            ->assertSee('07.00–13.00 WITA')
            ->assertDontSee('Tidak ada jadwal praktik yang masih berlangsung hari ini.');

        $this->post(route('admin.walk-in.store'), [
            'nik' => $pasien->nik,
            'id_jadwal' => $jadwal->id_jadwal,
        ])
            ->assertSessionHas('success', 'Pendaftaran walk-in berhasil dibuat.');

        $this->assertDatabaseHas('reservasi', [
            'id_pasien' => $pasien->id_pasien,
            'id_jadwal' => $jadwal->id_jadwal,
            'id_layanan' => $layanan->id_layanan,
            'jam_kunjungan' => '11:00:00',
            'sumber_pendaftaran' => 'walk_in',
        ]);
    }

    private function createSchedule(
        string $namaLayanan = 'Umum',
        string $jamMulai = '18:00:00',
        string $jamSelesai = '20:00:00',
        int $quota = 5,
        string $hariPraktik = 'jumat',
    ): array {
        $layanan = Layanan::create(['nama_layanan' => $namaLayanan.' '.fake()->unique()->numerify('####')]);
        $userDokter = User::factory()->create(['role' => 'dokter']);
        $dokter = Dokter::create([
            'id_user' => $userDokter->id_user,
            'nama_dokter' => 'Dokter Uji',
            'spesialisasi' => 'Umum',
        ]);

        $jadwal = JadwalPraktik::create([
            'id_dokter' => $dokter->id_dokter,
            'id_layanan' => $layanan->id_layanan,
            'hari_praktik' => $hariPraktik,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'kuota_per_slot' => $quota,
        ]);

        return [$layanan, $jadwal];
    }
}
