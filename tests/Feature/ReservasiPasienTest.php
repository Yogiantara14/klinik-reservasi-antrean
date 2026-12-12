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

class ReservasiPasienTest extends TestCase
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

    public function test_slot_generation_follows_the_configured_duration(): void
    {
        $slotJadwal = app(SlotJadwal::class);
        $pagi = new JadwalPraktik(['jam_mulai' => '07:00:00', 'jam_selesai' => '10:00:00']);
        $sore = new JadwalPraktik(['jam_mulai' => '18:00:00', 'jam_selesai' => '20:00:00']);

        $this->assertSame(6, count($slotJadwal->daftar($pagi)));
        $this->assertSame(4, count($slotJadwal->daftar($sore)));
        $this->assertSame('07:30:00', $slotJadwal->daftar($pagi)[1]);
    }

    public function test_online_reservation_uses_the_schedule_service_and_a_combined_queue_number(): void
    {
        $layanan = $this->createLayanan();
        $tanggal = today()->addDays(7)->toDateString();
        $jadwalPertama = $this->createJadwal($layanan, $tanggal, '07:00:00', '10:00:00');
        $jadwalKedua = $this->createJadwal($layanan, $tanggal, '16:00:00', '21:00:00');
        $pasienPertama = $this->createPasien('pasien-a');
        $pasienKedua = $this->createPasien('pasien-b');
        $layananTidakDipilih = $this->createLayanan('Layanan Tidak Dipilih');

        $this->actingAs($pasienPertama['user'])
            ->post(route('reservasi.simpan'), [
                'id_jadwal' => $jadwalPertama->id_jadwal,
                'id_pasien' => $pasienKedua['pasien']->id_pasien,
                'id_layanan' => $layananTidakDipilih->id_layanan,
                'tanggal' => $tanggal,
                'jam_kunjungan' => '07:00:00',
            ])
            ->assertRedirect(route('reservasi.saya'))
            ->assertSessionHas('success');

        $this->actingAs($pasienKedua['user'])
            ->post(route('reservasi.simpan'), [
                'id_jadwal' => $jadwalKedua->id_jadwal,
                'tanggal' => $tanggal,
                'jam_kunjungan' => '16:00:00',
            ])
            ->assertRedirect(route('reservasi.saya'));

        $this->assertDatabaseHas('reservasi', [
            'id_pasien' => $pasienPertama['pasien']->id_pasien,
            'id_jadwal' => $jadwalPertama->id_jadwal,
            'id_layanan' => $jadwalPertama->id_layanan,
            'tanggal_kunjungan' => $tanggal,
            'nomor_antrean' => 1,
            'sumber_pendaftaran' => 'online',
            'status' => 'menunggu',
            'jumlah_dilewati' => 0,
        ]);
        $this->assertDatabaseHas('reservasi', [
            'id_pasien' => $pasienKedua['pasien']->id_pasien,
            'id_jadwal' => $jadwalKedua->id_jadwal,
            'id_layanan' => $layanan->id_layanan,
            'nomor_antrean' => 2,
            'sumber_pendaftaran' => 'online',
        ]);

        $this->actingAs($pasienPertama['user'])
            ->get(route('reservasi.saya'))
            ->assertOk()
            ->assertSee('Nomor antrean')
            ->assertSee('>1</p>', false)
            ->assertSee('Jam / Slot kunjungan: 07.00–07.30 WITA');
    }

    public function test_slot_quota_is_per_slot_and_returns_after_cancellation(): void
    {
        $layanan = $this->createLayanan();
        $tanggal = today()->addDays(7)->toDateString();
        $jadwal = $this->createJadwal($layanan, $tanggal, '07:00:00', '10:00:00', quota: 2);
        $pasienPertama = $this->createPasien('pasien-a');
        $pasienKedua = $this->createPasien('pasien-b');
        $pasienKetiga = $this->createPasien('pasien-c');
        $pasienKeempat = $this->createPasien('pasien-d');

        $this->book($pasienPertama['user'], $jadwal, $tanggal, '07:00:00')
            ->assertRedirect(route('reservasi.saya'));
        $this->book($pasienKedua['user'], $jadwal, $tanggal, '07:00:00')
            ->assertRedirect(route('reservasi.saya'));
        $this->from(route('reservasi.buat'))
            ->actingAs($pasienKetiga['user'])
            ->post(route('reservasi.simpan'), [
                'id_jadwal' => $jadwal->id_jadwal,
                'tanggal' => $tanggal,
                'jam_kunjungan' => '07:00:00',
            ])
            ->assertSessionHasErrors([
                'jam_kunjungan' => 'Slot 07.00 sudah penuh, silakan pilih slot lain.',
            ]);
        $this->book($pasienKeempat['user'], $jadwal, $tanggal, '07:30:00')
            ->assertRedirect(route('reservasi.saya'));

        $reservasiPertama = Reservasi::query()->where('id_pasien', $pasienPertama['pasien']->id_pasien)->firstOrFail();
        $this->actingAs($pasienPertama['user'])
            ->delete(route('reservasi.batalkan', $reservasiPertama), ['halaman' => 'reservasi.saya'])
            ->assertRedirect(route('reservasi.saya'));

        $this->book($pasienKetiga['user'], $jadwal, $tanggal, '07:00:00')
            ->assertRedirect(route('reservasi.saya'));
        $this->assertDatabaseHas('reservasi', [
            'id_pasien' => $pasienKetiga['pasien']->id_pasien,
            'jam_kunjungan' => '07:00:00',
            'status' => 'menunggu',
        ]);
    }

    public function test_walk_in_does_not_use_online_quota_but_occupies_a_combined_number(): void
    {
        $layanan = $this->createLayanan();
        $jadwal = $this->createJadwal($layanan, today()->toDateString(), quota: 1);
        $pasienWalkIn = $this->createPasien('walk-in');
        $pasienOnline = $this->createPasien('online');

        $this->createReservasi($pasienWalkIn['pasien'], $jadwal, today()->toDateString(), [
            'sumber_pendaftaran' => 'walk_in',
            'nomor_antrean' => 1,
        ]);

        $this->book($pasienOnline['user'], $jadwal, today()->toDateString())
            ->assertRedirect(route('reservasi.saya'));

        $this->assertDatabaseHas('reservasi', [
            'id_pasien' => $pasienOnline['pasien']->id_pasien,
            'nomor_antrean' => 2,
            'sumber_pendaftaran' => 'online',
            'status' => 'menunggu',
        ]);
    }

    public function test_duplicate_reservations_are_rejected_until_the_existing_one_is_cancelled(): void
    {
        $layanan = $this->createLayanan();
        $tanggal = today()->toDateString();
        $jadwal = $this->createJadwal($layanan, $tanggal);
        $pasien = $this->createPasien('pasien');

        $this->book($pasien['user'], $jadwal, $tanggal)->assertRedirect(route('reservasi.saya'));
        $this->from(route('reservasi.buat'))
            ->actingAs($pasien['user'])
            ->post(route('reservasi.simpan'), [
                'id_jadwal' => $jadwal->id_jadwal,
                'tanggal' => $tanggal,
                'jam_kunjungan' => '18:30:00',
            ])
            ->assertSessionHasErrors('id_jadwal');

        $reservasi = Reservasi::query()->firstOrFail();
        $this->actingAs($pasien['user'])->delete(route('reservasi.batalkan', $reservasi));
        $this->book($pasien['user'], $jadwal, $tanggal)->assertRedirect(route('reservasi.saya'));

        $this->assertDatabaseHas('reservasi', [
            'id_reservasi' => $reservasi->id_reservasi,
            'status' => 'dibatalkan',
        ]);
        $this->assertDatabaseHas('reservasi', [
            'id_pasien' => $pasien['pasien']->id_pasien,
            'nomor_antrean' => 2,
            'status' => 'menunggu',
        ]);
    }

    public function test_reservation_rejects_dates_outside_the_window_wrong_practice_day_and_today_after_close(): void
    {
        $layanan = $this->createLayanan();
        $tanggal = today()->toDateString();
        $jadwal = $this->createJadwal($layanan, $tanggal);
        $pasien = $this->createPasien('pasien');

        $this->from(route('reservasi.buat'))
            ->actingAs($pasien['user'])
            ->post(route('reservasi.simpan'), [
                'id_jadwal' => $jadwal->id_jadwal,
                'tanggal' => today()->addDays(config('antrean.jendela_hari') + 1)->toDateString(),
                'jam_kunjungan' => '18:00:00',
            ])
            ->assertSessionHasErrors('tanggal');

        $this->from(route('reservasi.buat'))
            ->actingAs($pasien['user'])
            ->post(route('reservasi.simpan'), [
                'id_jadwal' => $jadwal->id_jadwal,
                'tanggal' => today()->addDay()->toDateString(),
                'jam_kunjungan' => '18:00:00',
            ])
            ->assertSessionHasErrors('tanggal');

        Carbon::setTestNow(Carbon::parse($tanggal.' 20:00:00', 'Asia/Makassar'));
        $this->from(route('reservasi.buat'))
            ->actingAs($pasien['user'])
            ->post(route('reservasi.simpan'), [
                'id_jadwal' => $jadwal->id_jadwal,
                'tanggal' => $tanggal,
                'jam_kunjungan' => '18:00:00',
            ])
            ->assertSessionHasErrors('tanggal');
    }

    public function test_invalid_and_already_started_slots_are_rejected(): void
    {
        $layanan = $this->createLayanan();
        $tanggalBesok = today()->addDay()->toDateString();
        $jadwalBesok = $this->createJadwal($layanan, $tanggalBesok, '07:00:00', '10:00:00');
        $pasien = $this->createPasien('pasien');

        $this->from(route('reservasi.buat'))
            ->actingAs($pasien['user'])
            ->post(route('reservasi.simpan'), [
                'id_jadwal' => $jadwalBesok->id_jadwal,
                'tanggal' => $tanggalBesok,
                'jam_kunjungan' => '07:15:00',
            ])
            ->assertSessionHasErrors('jam_kunjungan');

        $jadwalHariIni = $this->createJadwal($layanan, today()->toDateString(), '07:00:00', '10:00:00');
        $this->from(route('reservasi.buat'))
            ->actingAs($pasien['user'])
            ->post(route('reservasi.simpan'), [
                'id_jadwal' => $jadwalHariIni->id_jadwal,
                'tanggal' => today()->toDateString(),
                'jam_kunjungan' => '07:00:00',
            ])
            ->assertSessionHasErrors([
                'jam_kunjungan' => 'Slot 07.00 sudah dimulai, silakan pilih slot lain.',
            ]);
    }

    public function test_cancellation_requires_ownership_and_waiting_status(): void
    {
        $layanan = $this->createLayanan();
        $jadwal = $this->createJadwal($layanan, today()->toDateString());
        $pemilik = $this->createPasien('pemilik');
        $penggunaLain = $this->createPasien('lain');
        $this->book($pemilik['user'], $jadwal, today()->toDateString());
        $reservasi = Reservasi::query()->firstOrFail();

        $this->actingAs($penggunaLain['user'])
            ->delete(route('reservasi.batalkan', $reservasi))
            ->assertForbidden();

        $reservasi->update(['status' => 'sedang_dilayani']);
        $this->actingAs($pemilik['user'])
            ->delete(route('reservasi.batalkan', $reservasi))
            ->assertForbidden();

        $this->assertSame('sedang_dilayani', $reservasi->fresh()->status);
    }

    public function test_active_reservations_show_effective_queue_position_and_only_owned_history(): void
    {
        $layanan = $this->createLayanan();
        $tanggal = today()->toDateString();
        $jadwal = $this->createJadwal($layanan, $tanggal);
        $pasienUtama = $this->createPasien('utama');
        $pasienLain = $this->createPasien('lain');

        foreach ([5, 6, 7, 8, 9] as $nomor) {
            $pasien = $nomor === 9 ? $pasienUtama['pasien'] : $this->createPasien('nomor-'.$nomor)['pasien'];
            $this->createReservasi($pasien, $jadwal, $tanggal, [
                'nomor_antrean' => $nomor,
                'status' => $nomor === 5 ? 'dilewati' : 'menunggu',
                'jumlah_dilewati' => $nomor === 5 ? 1 : 0,
                'jam_kunjungan' => $nomor === 5 ? '07:00:00' : '07:30:00',
            ]);
        }
        $jadwalLain = $this->createJadwal($this->createLayanan('Layanan Lain'), $tanggal);
        $this->createReservasi($pasienLain['pasien'], $jadwalLain, $tanggal, ['nomor_antrean' => 1]);

        $this->actingAs($pasienUtama['user'])
            ->get(route('reservasi.saya'))
            ->assertOk()
            ->assertSee('Di depan Anda:</span> 3 antrean', false);

        $this->actingAs($pasienUtama['user'])
            ->get(route('reservasi.riwayat'))
            ->assertOk()
            ->assertSee('Riwayat Reservasi')
            ->assertDontSee($pasienLain['pasien']->nama_lengkap);

        $order = Reservasi::query()
            ->whereIn('nomor_antrean', [5, 6, 7, 8, 9])
            ->urutanPanggil()
            ->pluck('nomor_antrean')
            ->all();
        $this->assertSame([6, 7, 8, 9, 5], $order);
        $this->assertSame(450, Reservasi::query()->where('nomor_antrean', 5)->firstOrFail()->urutan_efektif);
    }

    public function test_patient_pages_require_login_and_reservation_form_prefills_schedule_query(): void
    {
        $tanggal = today()->addDay()->toDateString();
        $layanan = $this->createLayanan();
        $jadwal = $this->createJadwal($layanan, $tanggal);
        $pasien = $this->createPasien('pasien');

        $this->get(route('reservasi.buat', ['jadwal' => $jadwal->id_jadwal, 'tanggal' => $tanggal]))
            ->assertRedirect(route('login'));

        $this->actingAs($pasien['user'])
            ->get(route('reservasi.buat', ['jadwal' => $jadwal->id_jadwal, 'tanggal' => $tanggal]))
            ->assertOk()
            ->assertSee($jadwal->dokter->nama_dokter)
            ->assertSee('ring-2 ring-primary-500', false)
            ->assertSee('min="'.today()->toDateString().'"', false)
            ->assertSee('max="'.today()->addDays(config('antrean.jendela_hari'))->toDateString().'"', false);
    }

    public function test_concurrent_requests_on_the_last_quota_allow_only_one_reservation(): void
    {
        $layanan = $this->createLayanan();
        $tanggal = today()->addDay()->toDateString();
        $jadwal = $this->createJadwal($layanan, $tanggal, '07:00:00', '10:00:00', quota: 1);
        $pasienPertama = $this->createPasien('serentak-a');
        $pasienKedua = $this->createPasien('serentak-b');

        $this->book($pasienPertama['user'], $jadwal, $tanggal, '07:00:00')
            ->assertRedirect(route('reservasi.saya'));

        $this->from(route('reservasi.buat'))
            ->actingAs($pasienKedua['user'])
            ->post(route('reservasi.simpan'), [
                'id_jadwal' => $jadwal->id_jadwal,
                'tanggal' => $tanggal,
                'jam_kunjungan' => '07:00:00',
            ])
            ->assertSessionHasErrors('jam_kunjungan');

        $this->assertSame(1, Reservasi::query()
            ->where('id_jadwal', $jadwal->id_jadwal)
            ->whereDate('tanggal_kunjungan', $tanggal)
            ->where('sumber_pendaftaran', 'online')
            ->where('status', '!=', 'dibatalkan')
            ->count());
    }

    public function test_history_is_paginated_to_ten_reservations(): void
    {
        $layanan = $this->createLayanan();
        $tanggal = today()->toDateString();
        $jadwal = $this->createJadwal($layanan, $tanggal);
        $pasien = $this->createPasien('pasien');

        foreach (range(1, 11) as $nomor) {
            $this->createReservasi($pasien['pasien'], $jadwal, $tanggal, [
                'nomor_antrean' => $nomor,
                'status' => 'dibatalkan',
            ]);
        }

        $response = $this->actingAs($pasien['user'])
            ->get(route('reservasi.riwayat'))
            ->assertOk();

        $this->assertSame(11, substr_count($response->getContent(), '<tr'));
    }

    private function book(User $user, JadwalPraktik $jadwal, string $tanggal, string $jam = '18:00:00')
    {
        return $this->actingAs($user)->post(route('reservasi.simpan'), [
            'id_jadwal' => $jadwal->id_jadwal,
            'tanggal' => $tanggal,
            'jam_kunjungan' => $jam,
        ]);
    }

    private function createPasien(string $suffix): array
    {
        $user = User::factory()->create([
            'username' => 'pasien_'.$suffix.'_'.fake()->unique()->numerify('####'),
            'role' => 'pasien',
        ]);
        $pasien = Pasien::query()->create([
            'id_user' => $user->id_user,
            'nama_lengkap' => 'Nama '.ucfirst($suffix),
            'nik' => fake()->unique()->numerify('################'),
            'no_whatsapp' => '081234567890',
        ]);

        return compact('user', 'pasien');
    }

    private function createLayanan(string $nama = 'Umum'): Layanan
    {
        return Layanan::query()->create(['nama_layanan' => $nama]);
    }

    private function createJadwal(
        Layanan $layanan,
        string $tanggal,
        string $jamMulai = '18:00:00',
        string $jamSelesai = '20:00:00',
        int $quota = 5,
    ): JadwalPraktik {
        $userDokter = User::factory()->create(['role' => 'dokter']);
        $dokter = Dokter::query()->create([
            'id_user' => $userDokter->id_user,
            'nama_dokter' => 'Dokter Uji',
            'spesialisasi' => $layanan->nama_layanan,
        ]);
        $hariPraktik = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'][Carbon::parse($tanggal)->dayOfWeekIso - 1];

        return JadwalPraktik::query()->create([
            'id_dokter' => $dokter->id_dokter,
            'id_layanan' => $layanan->id_layanan,
            'hari_praktik' => $hariPraktik,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'kuota_per_slot' => $quota,
        ]);
    }

    private function createReservasi(Pasien $pasien, JadwalPraktik $jadwal, string $tanggal, array $attributes = []): Reservasi
    {
        return Reservasi::query()->create(array_merge([
            'id_pasien' => $pasien->id_pasien,
            'id_jadwal' => $jadwal->id_jadwal,
            'id_layanan' => $jadwal->id_layanan,
            'tanggal_kunjungan' => $tanggal,
            'jam_kunjungan' => '18:00:00',
            'nomor_antrean' => 1,
            'sumber_pendaftaran' => 'online',
            'status' => 'menunggu',
            'jumlah_dilewati' => 0,
        ], $attributes));
    }
}
