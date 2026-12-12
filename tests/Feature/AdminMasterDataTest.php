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
use Tests\TestCase;

class AdminMasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_can_create_update_and_delete_a_service(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.layanan.store'), ['nama_layanan' => 'Layanan Baru'])
            ->assertRedirect(route('admin.layanan.index'));

        $layanan = Layanan::query()->where('nama_layanan', 'Layanan Baru')->firstOrFail();
        $this->assertDatabaseHas('layanan', ['id_layanan' => $layanan->id_layanan]);

        $this->put(route('admin.layanan.update', $layanan), ['nama_layanan' => 'Layanan Diperbarui'])
            ->assertRedirect(route('admin.layanan.index'));
        $this->assertDatabaseHas('layanan', ['id_layanan' => $layanan->id_layanan, 'nama_layanan' => 'Layanan Diperbarui']);

        $this->delete(route('admin.layanan.destroy', $layanan))
            ->assertRedirect(route('admin.layanan.index'));
        $this->assertDatabaseMissing('layanan', ['id_layanan' => $layanan->id_layanan]);
    }

    public function test_service_cannot_be_deleted_when_used_by_a_practice_schedule(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $layanan = $this->createLayanan();
        $this->createJadwal($layanan);

        $this->actingAs($admin)
            ->from(route('admin.layanan.index'))
            ->delete(route('admin.layanan.destroy', $layanan))
            ->assertRedirect(route('admin.layanan.index'))
            ->assertSessionHas('error', 'Layanan tidak dapat dihapus karena sudah digunakan pada jadwal praktik atau reservasi.');

        $this->assertDatabaseHas('layanan', ['id_layanan' => $layanan->id_layanan]);
    }

    public function test_service_name_must_be_unique(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->createLayanan('Layanan Tetap');

        $this->actingAs($admin)
            ->from(route('admin.layanan.create'))
            ->post(route('admin.layanan.store'), ['nama_layanan' => 'Layanan Tetap'])
            ->assertRedirect(route('admin.layanan.create'))
            ->assertSessionHasErrors(['nama_layanan' => 'Nama layanan tersebut sudah digunakan.']);
    }

    public function test_admin_can_create_and_update_a_practice_schedule(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $layanan = $this->createLayanan();
        $dokter = $this->createDokter();

        $this->actingAs($admin)
            ->post(route('admin.jadwal-praktik.store'), $this->scheduleData($dokter, $layanan))
            ->assertRedirect(route('admin.jadwal-praktik.index'));

        $jadwal = JadwalPraktik::query()->firstOrFail();
        $this->assertDatabaseHas('jadwal_praktik', [
            'id_jadwal' => $jadwal->id_jadwal,
            'kuota_per_slot' => 3,
        ]);

        $this->put(route('admin.jadwal-praktik.update', $jadwal), [
            ...$this->scheduleData($dokter, $layanan),
            'jam_mulai' => '19:00',
            'jam_selesai' => '21:00',
            'kuota_per_slot' => 20,
        ])->assertRedirect(route('admin.jadwal-praktik.index'));

        $this->assertDatabaseHas('jadwal_praktik', [
            'id_jadwal' => $jadwal->id_jadwal,
            'jam_mulai' => '19:00',
            'jam_selesai' => '21:00',
            'kuota_per_slot' => 20,
        ]);
    }

    public function test_admin_can_extend_practice_schedule_end_time_through_put_form(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-20 08:00:00', 'Asia/Makassar'));
        $admin = User::factory()->create(['role' => 'admin']);
        $layanan = $this->createLayanan();
        $dokter = $this->createDokter();
        $jadwal = $this->createJadwal($layanan, $dokter, '07:00', '10:00', 'sabtu');
        $this->createReservasi($jadwal, '1111111111111111', '2026-11-21', '09:30:00', 1);

        $this->actingAs($admin)
            ->get(route('admin.jadwal-praktik.edit', $jadwal))
            ->assertOk()
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="jam_selesai"', false);

        $this->followingRedirects()
            ->post(route('admin.jadwal-praktik.update', $jadwal), [
                '_method' => 'PUT',
                ...$this->scheduleData($dokter, $layanan),
                'hari_praktik' => 'sabtu',
                'jam_mulai' => '07:00',
                'jam_selesai' => '13:00',
            ])
            ->assertOk()
            ->assertSee('Jadwal praktik berhasil diperbarui.');

        $this->assertDatabaseHas('jadwal_praktik', [
            'id_jadwal' => $jadwal->id_jadwal,
            'hari_praktik' => 'sabtu',
            'jam_mulai' => '07:00',
            'jam_selesai' => '13:00',
        ]);
    }

    public function test_cancelled_reservation_does_not_block_schedule_shortening(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-12 08:00:00', 'Asia/Makassar'));
        $admin = User::factory()->create(['role' => 'admin']);
        $layanan = $this->createLayanan();
        $dokter = $this->createDokter();
        $jadwal = $this->createJadwal($layanan, $dokter, '07:00', '13:00', 'sabtu');
        $this->createReservasi($jadwal, '9999999999999999', '2026-12-19', '12:30:00', 1, status: 'dibatalkan');

        $this->actingAs($admin)
            ->put(route('admin.jadwal-praktik.update', $jadwal), [
                ...$this->scheduleData($dokter, $layanan),
                'hari_praktik' => 'sabtu',
                'jam_mulai' => '07:00',
                'jam_selesai' => '12:00',
                'kuota_per_slot' => 3,
            ])
            ->assertRedirect(route('admin.jadwal-praktik.index'))
            ->assertSessionHas('success', 'Jadwal praktik berhasil diperbarui.');

        $this->assertDatabaseHas('jadwal_praktik', [
            'id_jadwal' => $jadwal->id_jadwal,
            'jam_selesai' => '12:00',
        ]);
    }

    public function test_admin_cannot_shorten_schedule_beyond_active_reservation_slot(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-12 08:00:00', 'Asia/Makassar'));
        $admin = User::factory()->create(['role' => 'admin']);
        $layanan = $this->createLayanan();
        $dokter = $this->createDokter();
        $jadwal = $this->createJadwal($layanan, $dokter, '07:00', '13:00', 'sabtu');
        $this->createReservasi($jadwal, '2222222222222222', '2026-12-11', '12:00:00', 1);
        $this->createReservasi($jadwal, '3333333333333333', '2026-12-12', '09:00:00', 2, status: 'selesai');
        $this->createReservasi($jadwal, '4444444444444444', '2026-12-19', '12:00:00', 3);
        $this->createReservasi($jadwal, '5555555555555555', '2026-12-19', '12:30:00', 4, status: 'dibatalkan');

        $this->actingAs($admin)
            ->from(route('admin.jadwal-praktik.edit', $jadwal))
            ->followingRedirects()
            ->put(route('admin.jadwal-praktik.update', $jadwal), [
                ...$this->scheduleData($dokter, $layanan),
                'hari_praktik' => 'sabtu',
                'jam_mulai' => '07:00',
                'jam_selesai' => '12:00',
            ])
            ->assertOk()
            ->assertSee('Perubahan jadwal ditolak: reservasi aktif pada 19 Desember 2026 pukul 12.00 berada di luar jadwal baru.');

        $this->assertDatabaseHas('jadwal_praktik', [
            'id_jadwal' => $jadwal->id_jadwal,
            'jam_selesai' => '13:00',
        ]);
    }

    public function test_completed_reservations_do_not_block_schedule_changes_or_quota_reduction(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-12 08:00:00', 'Asia/Makassar'));
        $admin = User::factory()->create(['role' => 'admin']);
        $layanan = $this->createLayanan();
        $dokter = $this->createDokter();
        $jadwal = $this->createJadwal($layanan, $dokter, '07:00', '13:00', 'sabtu');
        $this->createReservasi($jadwal, '6666666666666666', '2026-12-19', '12:30:00', 1, status: 'selesai');

        $this->actingAs($admin)
            ->put(route('admin.jadwal-praktik.update', $jadwal), [
                ...$this->scheduleData($dokter, $layanan),
                'hari_praktik' => 'sabtu',
                'jam_mulai' => '07:00',
                'jam_selesai' => '12:00',
                'kuota_per_slot' => 0,
            ])
            ->assertRedirect(route('admin.jadwal-praktik.index'))
            ->assertSessionHas('success', 'Jadwal praktik berhasil diperbarui.');

        $this->assertDatabaseHas('jadwal_praktik', [
            'id_jadwal' => $jadwal->id_jadwal,
            'jam_selesai' => '12:00',
            'kuota_per_slot' => 0,
        ]);
    }

    public function test_schedule_change_allows_non_slot_walk_in_time_inside_new_schedule_range(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-12 08:00:00', 'Asia/Makassar'));
        $admin = User::factory()->create(['role' => 'admin']);
        $layanan = $this->createLayanan();
        $dokter = $this->createDokter();
        $jadwal = $this->createJadwal($layanan, $dokter, '07:00', '13:00', 'sabtu');
        $this->createReservasi($jadwal, '1234567890123456', '2026-12-19', '12:15:00', 1, 'walk_in');

        $this->actingAs($admin)
            ->put(route('admin.jadwal-praktik.update', $jadwal), [
                ...$this->scheduleData($dokter, $layanan),
                'hari_praktik' => 'sabtu',
                'jam_mulai' => '07:00',
                'jam_selesai' => '12:30',
            ])
            ->assertRedirect(route('admin.jadwal-praktik.index'))
            ->assertSessionHas('success', 'Jadwal praktik berhasil diperbarui.');

        $this->assertDatabaseHas('jadwal_praktik', [
            'id_jadwal' => $jadwal->id_jadwal,
            'jam_selesai' => '12:30',
        ]);
    }

    public function test_admin_cannot_lower_quota_below_existing_online_reservations_in_a_slot(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-12 08:00:00', 'Asia/Makassar'));
        $admin = User::factory()->create(['role' => 'admin']);
        $layanan = $this->createLayanan();
        $dokter = $this->createDokter();
        $jadwal = $this->createJadwal($layanan, $dokter, '07:00', '13:00', 'sabtu');
        $this->createReservasi($jadwal, '6666666666666666', '2026-12-19', '07:00:00', 1);
        $this->createReservasi($jadwal, '7777777777777777', '2026-12-19', '07:00:00', 2);
        $this->createReservasi($jadwal, '8888888888888888', '2026-12-19', '07:00:00', 3, sumber: 'walk_in');

        $this->actingAs($admin)
            ->from(route('admin.jadwal-praktik.edit', $jadwal))
            ->followingRedirects()
            ->put(route('admin.jadwal-praktik.update', $jadwal), [
                ...$this->scheduleData($dokter, $layanan),
                'hari_praktik' => 'sabtu',
                'jam_mulai' => '07:00',
                'jam_selesai' => '13:00',
                'kuota_per_slot' => 1,
            ])
            ->assertOk()
            ->assertSee('Kuota per slot tidak dapat diturunkan: 2 reservasi online aktif pada 19 Desember 2026 pukul 07.00, melebihi kuota baru 1.');

        $this->assertDatabaseHas('jadwal_praktik', [
            'id_jadwal' => $jadwal->id_jadwal,
            'kuota_per_slot' => 10,
        ]);
    }

    public function test_invalid_practice_schedule_end_time_displays_validation_error(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $layanan = $this->createLayanan();
        $dokter = $this->createDokter();
        $jadwal = $this->createJadwal($layanan, $dokter, '07:00', '10:00', 'sabtu');

        $this->actingAs($admin)
            ->from(route('admin.jadwal-praktik.edit', $jadwal))
            ->followingRedirects()
            ->post(route('admin.jadwal-praktik.update', $jadwal), [
                '_method' => 'PUT',
                ...$this->scheduleData($dokter, $layanan),
                'hari_praktik' => 'sabtu',
                'jam_mulai' => '07:00',
                'jam_selesai' => '11:45',
            ])
            ->assertOk()
            ->assertSee('Jadwal praktik belum dapat disimpan. Periksa kesalahan berikut:')
            ->assertSee('Durasi jadwal harus kelipatan 30 menit.');

        $this->assertDatabaseHas('jadwal_praktik', [
            'id_jadwal' => $jadwal->id_jadwal,
            'jam_selesai' => '10:00',
        ]);
    }

    public function test_practice_schedule_rejects_end_time_before_start_and_overlaps(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $layanan = $this->createLayanan('Layanan Satu');
        $layananLain = $this->createLayanan('Layanan Dua');
        $dokter = $this->createDokter();
        $this->createJadwal($layanan, $dokter, '18:00', '20:00');
        $this->actingAs($admin);

        $this->from(route('admin.jadwal-praktik.create'))
            ->post(route('admin.jadwal-praktik.store'), [
                ...$this->scheduleData($dokter, $layananLain),
                'jam_mulai' => '20:00',
                'jam_selesai' => '19:00',
            ])
            ->assertRedirect(route('admin.jadwal-praktik.create'))
            ->assertSessionHasErrors('jam_selesai');

        $this->from(route('admin.jadwal-praktik.create'))
            ->post(route('admin.jadwal-praktik.store'), [
                ...$this->scheduleData($dokter, $layananLain),
                'jam_mulai' => '19:00',
                'jam_selesai' => '19:00',
            ])
            ->assertRedirect(route('admin.jadwal-praktik.create'))
            ->assertSessionHasErrors('jam_selesai');

        $this->from(route('admin.jadwal-praktik.create'))
            ->post(route('admin.jadwal-praktik.store'), [
                ...$this->scheduleData($dokter, $layananLain),
                'jam_mulai' => '19:00',
                'jam_selesai' => '21:00',
            ])
            ->assertRedirect(route('admin.jadwal-praktik.create'))
            ->assertSessionHasErrors('jam_mulai');

        $this->assertDatabaseCount('jadwal_praktik', 1);
    }

    public function test_practice_schedule_rejects_duration_that_does_not_make_full_slots(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $layanan = $this->createLayanan();
        $dokter = $this->createDokter();

        $this->actingAs($admin)
            ->from(route('admin.jadwal-praktik.create'))
            ->post(route('admin.jadwal-praktik.store'), [
                ...$this->scheduleData($dokter, $layanan),
                'jam_mulai' => '18:00',
                'jam_selesai' => '20:15',
            ])
            ->assertRedirect(route('admin.jadwal-praktik.create'))
            ->assertSessionHasErrors([
                'jam_selesai' => 'Durasi jadwal harus kelipatan 30 menit.',
            ]);

        $this->assertDatabaseCount('jadwal_praktik', 0);
    }

    public function test_practice_schedule_cannot_be_deleted_when_used_by_a_reservation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $layanan = $this->createLayanan();
        $jadwal = $this->createJadwal($layanan);
        $pasien = Pasien::create([
            'nama_lengkap' => 'Pasien Uji',
            'nik' => '1234567890123456',
            'no_whatsapp' => '081234567890',
        ]);
        Reservasi::create([
            'id_pasien' => $pasien->id_pasien,
            'id_jadwal' => $jadwal->id_jadwal,
            'id_layanan' => $layanan->id_layanan,
            'tanggal_kunjungan' => '2026-11-23',
            'jam_kunjungan' => '18:00:00',
            'nomor_antrean' => 1,
            'sumber_pendaftaran' => 'online',
            'status' => 'menunggu',
            'jumlah_dilewati' => 0,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.jadwal-praktik.destroy', $jadwal))
            ->assertRedirect(route('admin.jadwal-praktik.index'))
            ->assertSessionHas('error', 'Jadwal praktik tidak dapat dihapus karena sudah digunakan pada reservasi.');

        $this->assertDatabaseHas('jadwal_praktik', ['id_jadwal' => $jadwal->id_jadwal]);
    }

    public function test_patients_and_doctors_receive_forbidden_for_admin_master_data(): void
    {
        foreach (['pasien', 'dokter'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('admin.layanan.index'))
                ->assertForbidden();
            $this->get(route('admin.jadwal-praktik.index'))->assertForbidden();
        }
    }

    public function test_admin_master_data_pages_render_with_reusable_components(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $layanan = $this->createLayanan();
        $dokter = $this->createDokter();
        $this->createJadwal($layanan, $dokter);

        $this->actingAs($admin)
            ->get(route('admin.layanan.index'))
            ->assertOk()
            ->assertSee('Data Layanan')
            ->assertSee('Konfirmasi penghapusan');
        $this->get(route('admin.jadwal-praktik.index'))
            ->assertOk()
            ->assertSee('18.00–20.00 WITA')
            ->assertSee('4 slot')
            ->assertSee('Semua layanan');
        $this->get(route('admin.jadwal-praktik.create'))
            ->assertOk()
            ->assertSee('Kuota per slot')
            ->assertSee('name="kuota_per_slot"', false)
            ->assertSee('value="1"', false)
            ->assertSee('Durasi setiap slot 30 menit.');
        $this->get(route('admin.jadwal-praktik.edit', $this->createJadwal($layanan, $dokter)))
            ->assertOk()
            ->assertSee('name="kuota_per_slot"', false)
            ->assertSee('value="10"', false);
    }

    private function createLayanan(string $nama = 'Layanan Uji'): Layanan
    {
        return Layanan::create(['nama_layanan' => $nama]);
    }

    private function createDokter(string $nama = 'Dokter Uji'): Dokter
    {
        $user = User::factory()->create(['role' => 'dokter']);

        return Dokter::create([
            'id_user' => $user->id_user,
            'nama_dokter' => $nama,
            'spesialisasi' => 'Umum',
        ]);
    }

    private function createJadwal(
        Layanan $layanan,
        ?Dokter $dokter = null,
        string $mulai = '18:00',
        string $selesai = '20:00',
        string $hariPraktik = 'senin',
    ): JadwalPraktik {
        $dokter ??= $this->createDokter();

        return JadwalPraktik::create([
            'id_dokter' => $dokter->id_dokter,
            'id_layanan' => $layanan->id_layanan,
            'hari_praktik' => $hariPraktik,
            'jam_mulai' => $mulai,
            'jam_selesai' => $selesai,
            'kuota_per_slot' => 10,
        ]);
    }

    private function scheduleData(Dokter $dokter, Layanan $layanan): array
    {
        return [
            'id_dokter' => $dokter->id_dokter,
            'id_layanan' => $layanan->id_layanan,
            'hari_praktik' => 'senin',
            'jam_mulai' => '18:00',
            'jam_selesai' => '20:00',
            'kuota_per_slot' => 3,
        ];
    }

    private function createReservasi(
        JadwalPraktik $jadwal,
        string $nik,
        string $tanggal,
        string $jamKunjungan,
        int $nomorAntrean,
        string $sumber = 'online',
        string $status = 'menunggu',
    ): Reservasi {
        $pasien = Pasien::create([
            'nama_lengkap' => 'Pasien Uji',
            'nik' => $nik,
            'no_whatsapp' => '081234567890',
        ]);

        return Reservasi::create([
            'id_pasien' => $pasien->id_pasien,
            'id_jadwal' => $jadwal->id_jadwal,
            'id_layanan' => $jadwal->id_layanan,
            'tanggal_kunjungan' => $tanggal,
            'jam_kunjungan' => $jamKunjungan,
            'nomor_antrean' => $nomorAntrean,
            'sumber_pendaftaran' => $sumber,
            'status' => $status,
            'jumlah_dilewati' => 0,
        ]);
    }
}
