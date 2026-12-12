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

class AdminAntreanTest extends TestCase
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

    public function test_only_admin_can_open_the_queue_page_and_run_its_actions(): void
    {
        $layanan = Layanan::create(['nama_layanan' => 'Umum']);
        $pasien = $this->createPasien('Akses');
        $reservasi = $this->createReservasi($layanan, $pasien, '07:00:00', 1);
        $data = [
            'id_layanan' => $layanan->id_layanan,
            'tanggal' => '2026-11-20',
            'id_reservasi' => $reservasi->id_reservasi,
        ];

        $this->get(route('admin.antrean.index'))->assertRedirect(route('login'));
        $this->post(route('admin.antrean.hadir'), $data)->assertRedirect(route('login'));

        foreach (['pasien', 'dokter'] as $role) {
            $pengguna = User::factory()->create(['role' => $role]);

            $this->actingAs($pengguna)->get(route('admin.antrean.index'))->assertForbidden();
            $this->post(route('admin.antrean.hadir'), $data)->assertForbidden();
            $this->post(route('admin.antrean.tunda'), $data)->assertForbidden();
            $this->post(route('admin.antrean.panggil-berikutnya'), $data)->assertForbidden();
            $this->post(route('admin.antrean.selesai-dilayani'), $data)->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.antrean.index'))
            ->assertOk()
            ->assertSee('Kelola Antrean');
    }

    public function test_queue_page_combines_sources_and_schedules_by_effective_order_and_separates_history(): void
    {
        $layanan = Layanan::create(['nama_layanan' => 'Umum']);
        $pasienTertunda = $this->createPasien('Tertunda');
        $pasienWalkIn = $this->createPasien('WalkIn');
        $pasienOnline = $this->createPasien('Online');
        $pasienSelesai = $this->createPasien('Selesai');
        $pasienBatal = $this->createPasien('Batal');
        $tertunda = $this->createReservasi($layanan, $pasienTertunda, '07:00:00', 1, 'dilewati', 1);
        $walkIn = $this->createReservasi($layanan, $pasienWalkIn, '07:30:00', 2, 'menunggu', 0, 'walk_in');
        $online = $this->createReservasi($layanan, $pasienOnline, '07:30:00', 3);
        $selesai = $this->createReservasi($layanan, $pasienSelesai, '08:00:00', 4, 'selesai');
        $batal = $this->createReservasi($layanan, $pasienBatal, '08:30:00', 5, 'dibatalkan');

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.antrean.index'))
            ->assertOk()
            ->assertViewHas('reservasi', function ($antrean) use ($walkIn, $online, $tertunda, $selesai, $batal): bool {
                return $antrean->modelKeys() === [
                    $walkIn->id_reservasi,
                    $online->id_reservasi,
                    $tertunda->id_reservasi,
                ] && ! $antrean->contains('id_reservasi', $selesai->id_reservasi)
                    && ! $antrean->contains('id_reservasi', $batal->id_reservasi);
            })
            ->assertViewHas('riwayat', fn ($riwayat): bool => $riwayat->modelKeys() === [$selesai->id_reservasi, $batal->id_reservasi])
            ->assertSee('Walk-in')
            ->assertSee('Online')
            ->assertSee('Riwayat hari ini');
    }

    public function test_queue_page_formats_online_slot_ranges_and_exact_walk_in_times(): void
    {
        $layanan = Layanan::create(['nama_layanan' => 'Umum']);
        $this->createReservasi($layanan, $this->createPasien('Online'), '08:30:00', 1);
        $this->createReservasi($layanan, $this->createPasien('WalkIn'), '08:40:00', 2, 'menunggu', 0, 'walk_in');

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.antrean.index'))
            ->assertOk()
            ->assertSee('Jam / Slot kunjungan')
            ->assertSee('08.30–09.00 WITA')
            ->assertSee('08.40 WITA');
    }

    public function test_filter_defaults_to_first_service_and_non_today_queue_is_read_only(): void
    {
        $layananPertama = Layanan::create(['nama_layanan' => 'Umum']);
        $layananKedua = Layanan::create(['nama_layanan' => 'Gigi']);
        $reservasi = $this->createReservasi($layananKedua, $this->createPasien('Besok'), '07:00:00', 1);
        $reservasi->update(['tanggal_kunjungan' => '2026-11-21']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.antrean.index'))
            ->assertOk()
            ->assertViewHas('layananTerpilih', fn ($pilihan): bool => $pilihan->id_layanan === $layananPertama->id_layanan)
            ->assertViewHas('tanggal', '2026-11-20');

        $this->get(route('admin.antrean.index', [
            'id_layanan' => $layananKedua->id_layanan,
            'tanggal' => '2026-11-21',
        ]))
            ->assertOk()
            ->assertViewHas('reservasi', fn ($antrean): bool => $antrean->modelKeys() === [$reservasi->id_reservasi])
            ->assertSee('Antrean hanya dapat dilihat dan tidak dapat diubah.')
            ->assertDontSee('admin/antrean/hadir')
            ->assertDontSee('admin/antrean/tunda')
            ->assertDontSee('admin/antrean/panggil-berikutnya')
            ->assertDontSee('admin/antrean/selesai-dilayani');
    }

    public function test_calling_next_completes_the_current_patient_and_empty_queue_is_a_successful_result(): void
    {
        $layanan = Layanan::create(['nama_layanan' => 'Umum']);
        $sedang = $this->createReservasi($layanan, $this->createPasien('Sedang'), '07:00:00', 1, 'sedang_dilayani');
        $berikutnya = $this->createReservasi($layanan, $this->createPasien('Berikut'), '07:30:00', 2);

        $this->bertindakSebagaiAdmin()
            ->post(route('admin.antrean.panggil-berikutnya'), $this->dataAksi($layanan, $berikutnya))
            ->assertRedirect(route('admin.antrean.index', ['id_layanan' => $layanan->id_layanan, 'tanggal' => '2026-11-20']))
            ->assertSessionHas('success', 'Pasien nomor 2 dipanggil berikutnya.');
        $this->assertSame('selesai', $sedang->fresh()->status);
        $this->assertSame('menunggu', $berikutnya->fresh()->status);
        $this->get(route('admin.antrean.index', ['id_layanan' => $layanan->id_layanan, 'tanggal' => '2026-11-20']))->assertOk();

        $kosong = Layanan::create(['nama_layanan' => 'Gigi']);
        $this->post(route('admin.antrean.panggil-berikutnya'), [
            'id_layanan' => $kosong->id_layanan,
            'tanggal' => '2026-11-20',
        ])->assertRedirect()
            ->assertSessionHas('success', 'Tidak ada antrean berikutnya.');

        $pasienTerakhir = $this->createReservasi($kosong, $this->createPasien('Terakhir'), '07:00:00', 3, 'sedang_dilayani');
        $this->post(route('admin.antrean.panggil-berikutnya'), [
            'id_layanan' => $kosong->id_layanan,
            'tanggal' => '2026-11-20',
        ])->assertSessionHas('success', 'Tidak ada antrean berikutnya.');
        $this->assertSame('selesai', $pasienTerakhir->fresh()->status);
    }

    public function test_hadir_changes_the_top_patient_and_rejects_another_patient_while_one_is_served(): void
    {
        $layanan = Layanan::create(['nama_layanan' => 'Umum']);
        $teratas = $this->createReservasi($layanan, $this->createPasien('Teratas'), '07:00:00', 1);
        $kedua = $this->createReservasi($layanan, $this->createPasien('Kedua'), '07:30:00', 2);

        $this->bertindakSebagaiAdmin()
            ->post(route('admin.antrean.hadir'), $this->dataAksi($layanan, $teratas))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame('sedang_dilayani', $teratas->fresh()->status);
        $this->get(route('admin.antrean.index'))->assertOk()->assertSee('Teratas');

        $this->post(route('admin.antrean.hadir'), $this->dataAksi($layanan, $kedua))
            ->assertRedirect()
            ->assertSessionHas('error', 'Masih ada pasien yang sedang dilayani. Tekan Panggil Berikutnya atau Selesai Dilayani lebih dahulu.');
        $this->assertSame('menunggu', $kedua->fresh()->status);
    }

    public function test_hadir_and_defer_reject_a_reservation_that_is_not_the_current_top(): void
    {
        $layanan = Layanan::create(['nama_layanan' => 'Umum']);
        $teratas = $this->createReservasi($layanan, $this->createPasien('Teratas'), '07:00:00', 1);
        $kedua = $this->createReservasi($layanan, $this->createPasien('Kedua'), '07:30:00', 2);

        $this->bertindakSebagaiAdmin()
            ->post(route('admin.antrean.hadir'), $this->dataAksi($layanan, $kedua))
            ->assertRedirect()
            ->assertSessionHas('error', 'Antrean telah berubah. Muat ulang halaman dan pilih pasien teratas yang terbaru.');
        $this->post(route('admin.antrean.tunda'), $this->dataAksi($layanan, $kedua))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->post(route('admin.antrean.panggil-berikutnya'), $this->dataAksi($layanan, $kedua))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('menunggu', $teratas->fresh()->status);
        $this->assertSame('menunggu', $kedua->fresh()->status);
    }

    public function test_deferral_preserves_queue_number_shifts_one_slot_and_can_be_repeated_without_cancellation(): void
    {
        $layanan = Layanan::create(['nama_layanan' => 'Umum']);
        $pertama = $this->createReservasi($layanan, $this->createPasien('Pertama'), '07:00:00', 1);
        $kedua = $this->createReservasi($layanan, $this->createPasien('Kedua'), '07:30:00', 2);

        $this->bertindakSebagaiAdmin()
            ->post(route('admin.antrean.tunda'), $this->dataAksi($layanan, $pertama))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('dilewati', $pertama->fresh()->status);
        $this->assertSame(1, $pertama->fresh()->jumlah_dilewati);
        $this->assertSame(1, $pertama->fresh()->nomor_antrean);
        $this->get(route('admin.antrean.index'))->assertViewHas('reservasi', fn ($antrean): bool => $antrean->first()?->id_reservasi === $kedua->id_reservasi);

        $this->post(route('admin.antrean.tunda'), $this->dataAksi($layanan, $kedua));
        $this->post(route('admin.antrean.tunda'), $this->dataAksi($layanan, $pertama))
            ->assertSessionHas('success');

        $this->assertSame('dilewati', $pertama->fresh()->status);
        $this->assertSame(2, $pertama->fresh()->jumlah_dilewati);
        $this->assertSame(1, $pertama->fresh()->nomor_antrean);
        $this->assertDatabaseMissing('reservasi', [
            'id_reservasi' => $pertama->id_reservasi,
            'status' => 'dibatalkan',
        ]);
    }

    public function test_finish_is_only_allowed_for_the_currently_served_reservation(): void
    {
        $layanan = Layanan::create(['nama_layanan' => 'Umum']);
        $menunggu = $this->createReservasi($layanan, $this->createPasien('Menunggu'), '07:00:00', 1);

        $this->bertindakSebagaiAdmin()
            ->post(route('admin.antrean.selesai-dilayani'), $this->dataAksi($layanan, $menunggu))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('menunggu', $menunggu->fresh()->status);

        $menunggu->update(['status' => 'sedang_dilayani']);
        $lain = $this->createReservasi($layanan, $this->createPasien('Lain'), '07:30:00', 2);
        $this->post(route('admin.antrean.selesai-dilayani'), $this->dataAksi($layanan, $lain))
            ->assertSessionHas('error');
        $this->assertSame('sedang_dilayani', $menunggu->fresh()->status);

        $this->post(route('admin.antrean.selesai-dilayani'), $this->dataAksi($layanan, $menunggu))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame('selesai', $menunggu->fresh()->status);
    }

    public function test_all_actions_reject_a_date_other_than_today_without_changing_the_queue(): void
    {
        $layanan = Layanan::create(['nama_layanan' => 'Umum']);
        $reservasi = $this->createReservasi($layanan, $this->createPasien('Tanggal'), '07:00:00', 1);
        $data = $this->dataAksi($layanan, $reservasi);
        $data['tanggal'] = '2026-11-21';

        $this->bertindakSebagaiAdmin()->post(route('admin.antrean.panggil-berikutnya'), $data)->assertSessionHas('error');
        $this->post(route('admin.antrean.hadir'), $data)->assertSessionHas('error');
        $this->post(route('admin.antrean.tunda'), $data)->assertSessionHas('error');
        $this->post(route('admin.antrean.selesai-dilayani'), $data)->assertSessionHas('error');
        $this->assertSame('menunggu', $reservasi->fresh()->status);
    }

    public function test_complete_queue_workflow_defers_then_calls_and_finishes_three_online_and_walk_in_patients(): void
    {
        $layanan = Layanan::create(['nama_layanan' => 'Umum']);
        $pertama = $this->createReservasi($layanan, $this->createPasien('Online Pertama'), '07:00:00', 1);
        $kedua = $this->createReservasi($layanan, $this->createPasien('Walk-in'), '07:30:00', 2, 'menunggu', 0, 'walk_in');
        $ketiga = $this->createReservasi($layanan, $this->createPasien('Online Ketiga'), '08:00:00', 3);

        $this->bertindakSebagaiAdmin()->post(route('admin.antrean.panggil-berikutnya'), $this->dataAksi($layanan, $pertama))->assertSessionHas('success');
        $this->get(route('admin.antrean.index'))->assertOk();
        $this->post(route('admin.antrean.hadir'), $this->dataAksi($layanan, $pertama))->assertSessionHas('success');

        $this->post(route('admin.antrean.panggil-berikutnya'), $this->dataAksi($layanan, $kedua))->assertSessionHas('success');
        $this->post(route('admin.antrean.tunda'), $this->dataAksi($layanan, $kedua))->assertSessionHas('success');
        $this->get(route('admin.antrean.index'))->assertOk();

        $this->post(route('admin.antrean.panggil-berikutnya'), $this->dataAksi($layanan, $ketiga))->assertSessionHas('success');
        $this->post(route('admin.antrean.hadir'), $this->dataAksi($layanan, $ketiga))->assertSessionHas('success');
        $this->post(route('admin.antrean.selesai-dilayani'), $this->dataAksi($layanan, $ketiga))->assertSessionHas('success');
        $this->get(route('admin.antrean.index'))->assertOk();

        $this->post(route('admin.antrean.hadir'), $this->dataAksi($layanan, $kedua))->assertSessionHas('success');
        $this->post(route('admin.antrean.selesai-dilayani'), $this->dataAksi($layanan, $kedua))->assertSessionHas('success');
        $this->get(route('admin.antrean.index'))->assertOk();

        $this->assertSame('selesai', $pertama->fresh()->status);
        $this->assertSame('selesai', $kedua->fresh()->status);
        $this->assertSame(1, $kedua->fresh()->jumlah_dilewati);
        $this->assertSame(2, $kedua->fresh()->nomor_antrean);
        $this->assertSame('selesai', $ketiga->fresh()->status);
    }

    private function bertindakSebagaiAdmin(): self
    {
        return $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    private function dataAksi(Layanan $layanan, Reservasi $reservasi): array
    {
        return [
            'id_layanan' => $layanan->id_layanan,
            'tanggal' => '2026-11-20',
            'id_reservasi' => $reservasi->id_reservasi,
        ];
    }

    private function createPasien(string $nama): Pasien
    {
        static $nomor = 0;
        $nomor++;

        return Pasien::create([
            'nama_lengkap' => $nama,
            'nik' => str_pad((string) $nomor, 16, '0', STR_PAD_LEFT),
            'no_whatsapp' => '081234567890',
        ]);
    }

    private function createReservasi(
        Layanan $layanan,
        Pasien $pasien,
        string $jam,
        int $nomor,
        string $status = 'menunggu',
        int $dilewati = 0,
        string $sumber = 'online',
    ): Reservasi {
        $dokterUser = User::factory()->create(['role' => 'dokter']);
        $dokter = Dokter::create([
            'id_user' => $dokterUser->id_user,
            'nama_dokter' => 'Dokter '.$nomor,
            'spesialisasi' => 'Umum',
        ]);
        $jadwal = JadwalPraktik::create([
            'id_dokter' => $dokter->id_dokter,
            'id_layanan' => $layanan->id_layanan,
            'hari_praktik' => 'jumat',
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '09:00:00',
            'kuota_per_slot' => 3,
        ]);

        return Reservasi::create([
            'id_pasien' => $pasien->id_pasien,
            'id_jadwal' => $jadwal->id_jadwal,
            'id_layanan' => $layanan->id_layanan,
            'tanggal_kunjungan' => '2026-11-20',
            'jam_kunjungan' => $jam,
            'nomor_antrean' => $nomor,
            'sumber_pendaftaran' => $sumber,
            'status' => $status,
            'jumlah_dilewati' => $dilewati,
        ]);
    }
}
