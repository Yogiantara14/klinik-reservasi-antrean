<?php

namespace Tests\Feature;

use App\Models\Dokter;
use App\Models\JadwalPraktik;
use App\Models\Layanan;
use App\Models\Pasien;
use App\Models\Reservasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMasterDataTest extends TestCase
{
    use RefreshDatabase;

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
        string $selesai = '20:00'
    ): JadwalPraktik {
        $dokter ??= $this->createDokter();

        return JadwalPraktik::create([
            'id_dokter' => $dokter->id_dokter,
            'id_layanan' => $layanan->id_layanan,
            'hari_praktik' => 'senin',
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
}
