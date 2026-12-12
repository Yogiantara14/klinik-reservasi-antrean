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

class InformasiReservasiDokterTest extends TestCase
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

    public function test_admin_and_doctor_pages_are_restricted_by_role_and_require_login(): void
    {
        $jadwal = $this->createJadwal($this->createDokter('Dokter A'), $this->createLayanan());
        $reservasi = $this->createReservasi($jadwal, $this->createPasien('Pasien Uji'));

        $this->get(route('admin.informasi-reservasi.index'))->assertRedirect(route('login'));
        $this->get(route('admin.informasi-reservasi.show', $reservasi))->assertRedirect(route('login'));
        $this->get(route('dokter.jadwal-saya'))->assertRedirect(route('login'));
        $this->get(route('dokter.daftar-pasien'))->assertRedirect(route('login'));

        foreach (['pasien', 'dokter'] as $role) {
            $pengguna = User::factory()->create(['role' => $role]);

            $this->actingAs($pengguna)->get(route('admin.informasi-reservasi.index'))->assertForbidden();
            $this->get(route('admin.informasi-reservasi.show', $reservasi))->assertForbidden();
        }

        foreach (['admin', 'pasien'] as $role) {
            $pengguna = User::factory()->create(['role' => $role]);

            $this->actingAs($pengguna)->get(route('dokter.jadwal-saya'))->assertForbidden();
            $this->get(route('dokter.daftar-pasien'))->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.informasi-reservasi.index'))
            ->assertOk();
        $this->actingAs($this->createDokter('Dokter A')->user)
            ->get(route('dokter.jadwal-saya'))
            ->assertOk();
    }

    public function test_admin_reservation_filters_cover_dates_service_status_source_and_patient_name_or_nik(): void
    {
        $dokter = $this->createDokter('Dokter A');
        $layanan = $this->createLayanan('Umum');
        $layananLain = $this->createLayanan('Gigi');
        $jadwal = $this->createJadwal($dokter, $layanan);
        $jadwalLain = $this->createJadwal($dokter, $layananLain);
        $pasien = $this->createPasien('Budi Cahya', '1234567890123456');
        $target = $this->createReservasi($jadwal, $pasien, ['nomor_antrean' => 1]);
        $bedaTanggal = $this->createReservasi($jadwal, $this->createPasien('Tanggal Lain'), [
            'tanggal_kunjungan' => '2026-11-21',
            'nomor_antrean' => 2,
        ]);
        $bedaLayanan = $this->createReservasi($jadwalLain, $this->createPasien('Layanan Lain'), ['nomor_antrean' => 3]);
        $bedaStatus = $this->createReservasi($jadwal, $this->createPasien('Status Lain'), [
            'status' => 'selesai',
            'nomor_antrean' => 4,
        ]);
        $bedaSumber = $this->createReservasi($jadwal, $this->createPasien('Sumber Lain'), [
            'sumber_pendaftaran' => 'walk_in',
            'nomor_antrean' => 5,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $filters = [
            'tanggal_mulai' => '2026-11-20',
            'tanggal_selesai' => '2026-11-20',
            'id_layanan' => $layanan->id_layanan,
            'status' => 'menunggu',
            'sumber' => 'online',
        ];

        $this->actingAs($admin)
            ->get(route('admin.informasi-reservasi.index', $filters + ['cari' => 'Budi']))
            ->assertOk()
            ->assertSee('Jam / Slot kunjungan')
            ->assertSee('07.00–07.30 WITA')
            ->assertViewHas('reservasi', fn ($hasil): bool => $hasil->total() === 1 && $hasil->first()->is($target));

        $this->get(route('admin.informasi-reservasi.index', $filters + ['cari' => '1234567890123456']))
            ->assertOk()
            ->assertViewHas('reservasi', fn ($hasil): bool => $hasil->total() === 1 && $hasil->first()->is($target));

        foreach ([
            ['tanggal_mulai' => '2026-11-21', 'tanggal_selesai' => '2026-11-21', 'expected' => $bedaTanggal],
            ['id_layanan' => $layananLain->id_layanan, 'expected' => $bedaLayanan],
            ['status' => 'selesai', 'expected' => $bedaStatus],
            ['sumber' => 'walk_in', 'expected' => $bedaSumber],
        ] as $case) {
            $expected = $case['expected'];
            unset($case['expected']);

            $this->get(route('admin.informasi-reservasi.index', $case))
                ->assertOk()
                ->assertViewHas('reservasi', fn ($hasil): bool => $hasil->total() === 1 && $hasil->first()->is($expected));
        }
    }

    public function test_admin_pagination_keeps_the_current_filters(): void
    {
        $jadwal = $this->createJadwal($this->createDokter('Dokter A'), $this->createLayanan());

        foreach (range(1, 16) as $nomor) {
            $this->createReservasi($jadwal, $this->createPasien('Pasien '.$nomor), ['nomor_antrean' => $nomor]);
        }

        $filters = [
            'tanggal_mulai' => '2026-11-20',
            'tanggal_selesai' => '2026-11-20',
            'id_layanan' => $jadwal->id_layanan,
            'status' => 'menunggu',
            'sumber' => 'online',
            'cari' => 'Pasien',
        ];
        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.informasi-reservasi.index', $filters + ['page' => 2]))
            ->assertOk()
            ->assertViewHas('reservasi', fn ($hasil): bool => $hasil->currentPage() === 2 && $hasil->total() === 16);

        foreach ($filters as $key => $value) {
            $response->assertSee($key.'='.$value, false);
        }
    }

    public function test_admin_reservation_detail_shows_patient_schedule_and_visit_information_without_actions(): void
    {
        $jadwal = $this->createJadwal($this->createDokter('Dokter Detail'), $this->createLayanan('Umum'), [
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
        ]);
        $reservasi = $this->createReservasi($jadwal, $this->createPasien('Pasien Detail', '9876543210123456'), [
            'jam_kunjungan' => '08:40:00',
            'nomor_antrean' => 7,
            'sumber_pendaftaran' => 'walk_in',
            'jumlah_dilewati' => 2,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.informasi-reservasi.show', $reservasi))
            ->assertOk()
            ->assertSee('Pasien Detail')
            ->assertSee('9876543210123456')
            ->assertSee('081234567890')
            ->assertSee('Dokter Detail')
            ->assertSee('Jumat')
            ->assertSee('08.00–10.00 WITA')
            ->assertSee('08.40 WITA')
            ->assertSee('Jam / Slot kunjungan')
            ->assertSee('Walk-in')
            ->assertSee('Menunggu')
            ->assertSee('2')
            ->assertDontSee('Batalkan')
            ->assertDontSee('Ubah')
            ->assertDontSee('Hapus');
    }

    public function test_quota_monitor_uses_online_reservations_excludes_walk_ins_and_cancellations_and_marks_full_slots(): void
    {
        $jadwal = $this->createJadwal($this->createDokter('Dokter Kuota'), $this->createLayanan(), [
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '08:00:00',
            'kuota_per_slot' => 2,
        ]);
        $this->createReservasi($jadwal, $this->createPasien('Online A'), ['nomor_antrean' => 1]);
        $this->createReservasi($jadwal, $this->createPasien('Online B'), ['nomor_antrean' => 2]);
        $this->createReservasi($jadwal, $this->createPasien('Walk-in'), [
            'nomor_antrean' => 3,
            'sumber_pendaftaran' => 'walk_in',
        ]);
        $this->createReservasi($jadwal, $this->createPasien('Dibatalkan'), [
            'nomor_antrean' => 4,
            'status' => 'dibatalkan',
        ]);
        $this->createReservasi($jadwal, $this->createPasien('Walk-in Slot Kedua'), [
            'nomor_antrean' => 5,
            'jam_kunjungan' => '07:30:00',
            'sumber_pendaftaran' => 'walk_in',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.informasi-reservasi.index', ['tanggal_kuota' => '2026-11-20']))
            ->assertOk()
            ->assertSee('2 / 2 terpakai')
            ->assertSee('0 / 2 terpakai')
            ->assertSee('Penuh')
            ->assertViewHas('pemantauanKuota', fn ($jadwalKuota): bool => $jadwalKuota->first()->slot_jam[0]['terpakai'] === 2
                && $jadwalKuota->first()->slot_jam[1]['terpakai'] === 0);
    }

    public function test_doctor_only_sees_owned_schedules_and_patients_in_visit_time_and_queue_order(): void
    {
        $layanan = $this->createLayanan();
        $dokterA = $this->createDokter('Dokter A');
        $dokterB = $this->createDokter('Dokter B');
        $jadwalA = $this->createJadwal($dokterA, $layanan);
        $jadwalB = $this->createJadwal($dokterB, $layanan);
        $reservasiWalkIn = $this->createReservasi($jadwalA, $this->createPasien('Pasien Walk-in'), [
            'jam_kunjungan' => '07:30:00',
            'nomor_antrean' => 1,
            'sumber_pendaftaran' => 'walk_in',
        ]);
        $reservasiOnline = $this->createReservasi($jadwalA, $this->createPasien('Pasien Online'), [
            'jam_kunjungan' => '07:30:00',
            'nomor_antrean' => 2,
        ]);
        $reservasiBatal = $this->createReservasi($jadwalA, $this->createPasien('Pasien Batal'), [
            'jam_kunjungan' => '08:00:00',
            'nomor_antrean' => 3,
            'status' => 'dibatalkan',
        ]);
        $this->createReservasi($jadwalB, $this->createPasien('Pasien Dokter B'), ['nomor_antrean' => 4]);
        $penggunaDokter = $dokterA->user;

        $this->actingAs($penggunaDokter)
            ->get(route('dokter.jadwal-saya'))
            ->assertOk()
            ->assertSee('Jadwal Saya')
            ->assertSee('Umum')
            ->assertDontSee('Dokter B');

        $this->get(route('dokter.daftar-pasien', [
            'tanggal' => '2026-11-20',
            'id_jadwal' => $jadwalA->id_jadwal,
        ]))
            ->assertOk()
            ->assertViewHas('reservasi', fn ($hasil): bool => $hasil->modelKeys() === [
                $reservasiWalkIn->id_reservasi,
                $reservasiOnline->id_reservasi,
                $reservasiBatal->id_reservasi,
            ])
            ->assertSee('Pasien Walk-in')
            ->assertSee('Pasien Online')
            ->assertSee('Pasien Batal')
            ->assertSee('Dibatalkan')
            ->assertDontSee('Pasien Dokter B')
            ->assertDontSee('Batalkan')
            ->assertDontSee('Ubah')
            ->assertDontSee('Hapus')
            ->assertDontSee('Panggil Berikutnya');

        $this->get(route('dokter.daftar-pasien', ['id_jadwal' => $jadwalB->id_jadwal]))
            ->assertNotFound();
    }

    public function test_doctor_without_a_schedule_sees_friendly_empty_states(): void
    {
        $dokter = $this->createDokter('Dokter Tanpa Jadwal');

        $this->actingAs($dokter->user)
            ->get(route('dokter.jadwal-saya'))
            ->assertOk()
            ->assertSee('Belum ada jadwal praktik yang ditetapkan untuk Anda.')
            ->assertDontSee('Ubah')
            ->assertDontSee('Hapus');

        $this->get(route('dokter.daftar-pasien'))
            ->assertOk()
            ->assertSee('Belum ada jadwal praktik yang ditetapkan untuk Anda.')
            ->assertDontSee('Batalkan')
            ->assertDontSee('Ubah')
            ->assertDontSee('Hapus');
    }

    private function createDokter(string $nama): Dokter
    {
        $user = User::factory()->create([
            'username' => 'dokter_'.strtolower(str_replace(' ', '_', $nama)).'_'.fake()->unique()->numerify('####'),
            'role' => 'dokter',
        ]);

        return Dokter::query()->create([
            'id_user' => $user->id_user,
            'nama_dokter' => $nama,
            'spesialisasi' => 'Umum',
        ]);
    }

    private function createLayanan(string $nama = 'Umum'): Layanan
    {
        return Layanan::query()->create(['nama_layanan' => $nama]);
    }

    private function createJadwal(Dokter $dokter, Layanan $layanan, array $attributes = []): JadwalPraktik
    {
        return JadwalPraktik::query()->create(array_merge([
            'id_dokter' => $dokter->id_dokter,
            'id_layanan' => $layanan->id_layanan,
            'hari_praktik' => 'jumat',
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '09:00:00',
            'kuota_per_slot' => 3,
        ], $attributes));
    }

    private function createPasien(string $nama, ?string $nik = null): Pasien
    {
        static $nomor = 0;
        $nomor++;

        return Pasien::query()->create([
            'nama_lengkap' => $nama,
            'nik' => $nik ?? str_pad((string) $nomor, 16, '0', STR_PAD_LEFT),
            'no_whatsapp' => '081234567890',
        ]);
    }

    private function createReservasi(JadwalPraktik $jadwal, Pasien $pasien, array $attributes = []): Reservasi
    {
        return Reservasi::query()->create(array_merge([
            'id_pasien' => $pasien->id_pasien,
            'id_jadwal' => $jadwal->id_jadwal,
            'id_layanan' => $jadwal->id_layanan,
            'tanggal_kunjungan' => '2026-11-20',
            'jam_kunjungan' => '07:00:00',
            'nomor_antrean' => $pasien->id_pasien,
            'sumber_pendaftaran' => 'online',
            'status' => 'menunggu',
            'jumlah_dilewati' => 0,
        ], $attributes));
    }
}
